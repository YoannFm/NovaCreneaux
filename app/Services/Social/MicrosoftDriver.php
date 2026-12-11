<?php

namespace App\Services\Social;

use Illuminate\Http\Client\PendingRequest;

/** Microsoft (Azure AD / comptes Microsoft, OpenID Connect sur le point de terminaison "common"). */
class MicrosoftDriver extends Oauth2Driver
{
    public function key(): string { return 'microsoft'; }

    protected function authorizeUrl(): string { return 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize'; }

    protected function tokenUrl(): string { return 'https://login.microsoftonline.com/common/oauth2/v2.0/token'; }

    protected function userUrl(): string { return 'https://graph.microsoft.com/oidc/userinfo'; }

    protected function scope(): string { return 'openid email profile'; }

    protected function usesPkce(): bool { return true; }

    protected function extractIdentity(array $profile, PendingRequest $authenticated): SocialIdentity
    {
        // Les adresses d'un annuaire Microsoft sont gerees par le fournisseur : elles sont considerees verifiees.
        return new SocialIdentity(
            $this->key(),
            (string) ($profile['sub'] ?? ''),
            (string) ($profile['email'] ?? ''),
            filled($profile['email'] ?? null),
            filled($profile['name'] ?? null) ? (string) $profile['name'] : null,
        );
    }
}
