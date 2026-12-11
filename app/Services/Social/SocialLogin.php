<?php

namespace App\Services\Social;

use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\User;
use App\Rules\AllowedEmailDomain;
use App\Services\ActivityLogger;
use App\Support\Customization;
use App\Support\SocialSettings;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Connexion / inscription par un fournisseur externe. Le compte du site est retrouve en priorite par le lien deja
 * etabli (SocialAccount), puis par l'adresse e-mail - mais seulement si le fournisseur l'a verifiee, pour qu'un
 * fournisseur laxiste ne donne pas acces au compte de quelqu'un d'autre. Une adresse inconnue n'est creee que si les
 * inscriptions sont ouvertes (domaines autorises respectes).
 */
class SocialLogin
{
    /** @throws SocialException */
    public function driver(string $provider): Oauth2Driver
    {
        return match ($provider) {
            'google' => new GoogleDriver,
            'microsoft' => new MicrosoftDriver,
            'discord' => new DiscordDriver,
            'github' => new GithubDriver,
            default => throw new SocialException("Ce fournisseur de connexion n'est pas disponible."),
        };
    }

    /** @throws SocialException */
    public function user(SocialIdentity $identity): User
    {
        $user = $this->resolve($identity);

        if (!$user->is_active) {
            // Pas de lien cree pour une connexion refusee : le controle precede l'ecriture
            throw new SocialException('Votre compte est désactivé.');
        }

        // Lien durable (idempotent) : la personne retrouvera ce compte meme si son e-mail change ensuite
        SocialAccount::firstOrCreate(
            ['provider' => $identity->provider, 'provider_id' => $identity->id],
            ['user_id' => $user->id],
        );

        return $user;
    }

    /** @throws SocialException */
    private function resolve(SocialIdentity $identity): User
    {
        $link = SocialAccount::where('provider', $identity->provider)->where('provider_id', $identity->id)->first();
        if ($link) {
            return $link->user;
        }

        $label = SocialSettings::label($identity->provider);
        if ($identity->email === '') {
            throw new SocialException("{$label} n'a pas transmis d'adresse e-mail.");
        }
        if (!$identity->emailVerified) {
            throw new SocialException("Votre adresse e-mail n'a pas été vérifiée par {$label}. Vérifiez-la chez {$label}, ou connectez-vous avec votre mot de passe.");
        }

        $email = User::normalizeEmail($identity->email);

        return User::where('email', $email)->first() ?? $this->create($email, $identity->name, $label);
    }

    /** @throws SocialException */
    private function create(string $email, ?string $name, string $label): User
    {
        if (setting('registration_open', '0') !== '1') {
            throw new SocialException("Aucun compte ne correspond à l'adresse {$email} et les inscriptions sont fermées. Contactez " . Customization::get('contact_label') . '.');
        }
        if (!AllowedEmailDomain::allows($email)) {
            throw new SocialException("L'adresse {$email} n'est pas autorisée sur ce site.");
        }

        $user = User::create([
            'name' => mb_substr($name ?: Str::before($email, '@'), 0, 255),
            'email' => $email,
            // Mot de passe aleatoire jamais communique : "Mot de passe oublie" permet d'en choisir un
            'password' => Hash::make(Str::random(64)),
            'role_id' => Role::defaultUser()?->id,
            'is_active' => true,
        ]);
        // L'adresse est verifiee par le fournisseur : pas de nouvelle confirmation a demander
        $user->forceFill(['email_verified_at' => now()])->save();
        ActivityLogger::log("Compte créé par une connexion {$label}", $email);

        return $user;
    }
}
