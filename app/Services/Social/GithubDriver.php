<?php

namespace App\Services\Social;

use Illuminate\Http\Client\PendingRequest;

/** GitHub (OAuth2). L'adresse n'est pas dans le profil public : on lit la liste des adresses et on garde la principale vérifiée. */
class GithubDriver extends Oauth2Driver
{
    public function key(): string { return 'github'; }

    protected function authorizeUrl(): string { return 'https://github.com/login/oauth/authorize'; }

    protected function tokenUrl(): string { return 'https://github.com/login/oauth/access_token'; }

    protected function userUrl(): string { return 'https://api.github.com/user'; }

    protected function scope(): string { return 'read:user user:email'; }

    protected function extractIdentity(array $profile, PendingRequest $authenticated): SocialIdentity
    {
        [$email, $verified] = $this->primaryEmail($authenticated);
        $name = $profile['name'] ?? $profile['login'] ?? null;

        return new SocialIdentity(
            $this->key(),
            (string) ($profile['id'] ?? ''),
            $email,
            $verified,
            filled($name) ? (string) $name : null,
        );
    }

    /** Adresse principale et vérifiée du compte GitHub, ou chaîne vide si aucune. */
    private function primaryEmail(PendingRequest $authenticated): array
    {
        $emails = $this->get($authenticated, 'https://api.github.com/user/emails')->json() ?? [];
        foreach ($emails as $entry) {
            if (($entry['primary'] ?? false) && ($entry['verified'] ?? false) && filled($entry['email'] ?? null)) {
                return [(string) $entry['email'], true];
            }
        }

        return ['', false];
    }
}
