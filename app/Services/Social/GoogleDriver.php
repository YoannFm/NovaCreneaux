<?php

namespace App\Services\Social;

use Illuminate\Http\Client\PendingRequest;

/** Google (OpenID Connect). */
class GoogleDriver extends Oauth2Driver
{
    public function key(): string { return 'google'; }

    protected function authorizeUrl(): string { return 'https://accounts.google.com/o/oauth2/v2/auth'; }

    protected function tokenUrl(): string { return 'https://oauth2.googleapis.com/token'; }

    protected function userUrl(): string { return 'https://openidconnect.googleapis.com/v1/userinfo'; }

    protected function scope(): string { return 'openid email profile'; }

    protected function usesPkce(): bool { return true; }

    protected function extractIdentity(array $profile, PendingRequest $authenticated): SocialIdentity
    {
        $name = $profile['name'] ?? trim(($profile['given_name'] ?? '') . ' ' . ($profile['family_name'] ?? ''));

        return new SocialIdentity(
            $this->key(),
            (string) ($profile['sub'] ?? ''),
            (string) ($profile['email'] ?? ''),
            filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            $name !== '' ? (string) $name : null,
        );
    }
}
