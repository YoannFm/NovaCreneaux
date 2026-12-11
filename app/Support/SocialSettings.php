<?php

namespace App\Support;

use App\Services\SettingService;

/**
 * Connexion / inscription avec un fournisseur externe (Parametres > Connexions externes) : Google, Microsoft,
 * Discord, GitHub. Chaque fournisseur est desactive par defaut et s'active separement, une fois son identifiant
 * et son secret renseignes. La connexion par mot de passe et par l'etablissement restent toujours possibles.
 *
 * Le flux OAuth2 est fait a la main (Services\Social), sans dependance externe, comme le fournisseur OpenID Connect.
 */
final class SocialSettings
{
    /** Fournisseurs reconnus : libelle, icone Bootstrap et couleur de marque du bouton. */
    public const PROVIDERS = [
        'google'    => ['label' => 'Google',    'icon' => 'bi-google',    'color' => '#ea4335'],
        'microsoft' => ['label' => 'Microsoft', 'icon' => 'bi-microsoft', 'color' => '#00a4ef'],
        'discord'   => ['label' => 'Discord',   'icon' => 'bi-discord',   'color' => '#5865f2'],
        // GitHub : marque monochrome ; on suit la couleur du texte pour rester lisible en clair comme en sombre
        'github'    => ['label' => 'GitHub',    'icon' => 'bi-github',     'color' => 'currentColor'],
    ];

    public static function isProvider(string $provider): bool
    {
        return array_key_exists($provider, self::PROVIDERS);
    }

    public static function label(string $provider): string
    {
        return self::PROVIDERS[$provider]['label'] ?? $provider;
    }

    public static function icon(string $provider): string
    {
        return self::PROVIDERS[$provider]['icon'] ?? 'bi-box-arrow-in-right';
    }

    public static function color(string $provider): string
    {
        return self::PROVIDERS[$provider]['color'] ?? '#6c757d';
    }

    public static function clientId(string $provider): string
    {
        return (string) setting("social_{$provider}_client_id", '');
    }

    public static function clientSecret(string $provider): string
    {
        return (string) setting("social_{$provider}_client_secret", '');
    }

    /** Un fournisseur n'est actif que coche ET entierement renseigne (identifiant et secret). */
    public static function enabled(string $provider): bool
    {
        return self::isProvider($provider)
            && setting("social_{$provider}_enabled") === '1'
            && filled(self::clientId($provider))
            && filled(self::clientSecret($provider));
    }

    /** @return list<string> */
    public static function enabledProviders(): array
    {
        return array_values(array_filter(array_keys(self::PROVIDERS), self::enabled(...)));
    }

    public static function anyEnabled(): bool
    {
        return self::enabledProviders() !== [];
    }

    /** Cles des secrets (une par fournisseur) ; doit rester aligne avec SettingService::SECRET_KEYS. */
    public static function secretKeys(): array
    {
        return array_map(fn (string $provider) => "social_{$provider}_client_secret", array_keys(self::PROVIDERS));
    }

    /** Regles du formulaire d'administration (un bloc par fournisseur). */
    public static function rules(): array
    {
        $rules = ['clear_secrets' => 'nullable|array', 'clear_secrets.*' => 'in:' . implode(',', SettingService::SECRET_KEYS)];
        foreach (array_keys(self::PROVIDERS) as $provider) {
            $rules["social_{$provider}_enabled"] = 'nullable|in:0,1';
            $rules["social_{$provider}_client_id"] = 'nullable|string|max:255';
            $rules["social_{$provider}_client_secret"] = 'nullable|string|max:500';
        }

        return $rules;
    }
}
