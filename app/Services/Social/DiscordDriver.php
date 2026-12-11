<?php

namespace App\Services\Social;

use Illuminate\Http\Client\PendingRequest;

/** Discord (OAuth2). */
class DiscordDriver extends Oauth2Driver
{
    public function key(): string { return 'discord'; }

    protected function authorizeUrl(): string { return 'https://discord.com/oauth2/authorize'; }

    protected function tokenUrl(): string { return 'https://discord.com/api/oauth2/token'; }

    protected function userUrl(): string { return 'https://discord.com/api/users/@me'; }

    protected function scope(): string { return 'identify email'; }

    protected function extractIdentity(array $profile, PendingRequest $authenticated): SocialIdentity
    {
        $name = $profile['global_name'] ?? $profile['username'] ?? null;

        return new SocialIdentity(
            $this->key(),
            (string) ($profile['id'] ?? ''),
            (string) ($profile['email'] ?? ''),
            filter_var($profile['verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            filled($name) ? (string) $name : null,
        );
    }
}
