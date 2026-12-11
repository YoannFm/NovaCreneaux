<?php

namespace App\Services\Social;

use App\Support\RequestText;
use App\Support\SocialSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Flux OAuth2 "authorization code" commun aux fournisseurs externes : redirection vers le fournisseur, puis au
 * retour, echange du code contre un jeton d'acces et lecture du profil. Le `state` (anti-CSRF) est verifie par le
 * controleur ; PKCE (S256) est ajoute pour les fournisseurs qui le gerent. Chaque fournisseur ne fournit que ses
 * adresses et la facon de lire son profil (extractIdentity).
 */
abstract class Oauth2Driver
{
    protected const TIMEOUT = 10;

    /** Cle du fournisseur dans SocialSettings::PROVIDERS. */
    abstract public function key(): string;

    abstract protected function authorizeUrl(): string;

    abstract protected function tokenUrl(): string;

    abstract protected function userUrl(): string;

    abstract protected function scope(): string;

    /** @throws SocialException */
    abstract protected function extractIdentity(array $profile, PendingRequest $authenticated): SocialIdentity;

    /** Ajouter le defi PKCE (S256) : vrai pour les fournisseurs qui le gerent, sinon le `state` seul protege. */
    protected function usesPkce(): bool
    {
        return false;
    }

    public function redirectUrl(string $callback, array $state): string
    {
        $query = [
            'response_type' => 'code',
            'client_id' => SocialSettings::clientId($this->key()),
            'redirect_uri' => $callback,
            'scope' => $this->scope(),
            'state' => $state['state'],
        ];
        if ($this->usesPkce()) {
            $query['code_challenge'] = self::base64Url(hash('sha256', $state['verifier'], true));
            $query['code_challenge_method'] = 'S256';
        }
        $endpoint = $this->authorizeUrl();

        return $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /** @throws SocialException */
    public function identity(Request $request, string $callback, array $state): SocialIdentity
    {
        if ($request->filled('error')) {
            throw new SocialException('Connexion refusée par ' . SocialSettings::label($this->key()) . ' : '
                . mb_substr(RequestText::get($request, 'error_description', RequestText::get($request, 'error')), 0, 200));
        }
        $code = RequestText::get($request, 'code');
        if ($code === '') {
            throw new SocialException('Réponse incomplète de ' . SocialSettings::label($this->key()) . '.');
        }

        $token = $this->exchangeCode($code, $callback, $state['verifier']);
        $accessToken = (string) ($token['access_token'] ?? '');
        if ($accessToken === '') {
            throw $this->failure('jeton d\'accès absent de la réponse');
        }

        $authenticated = $this->authenticated($accessToken);
        $profile = $this->get($authenticated, $this->userUrl())->json() ?? [];

        return $this->extractIdentity($profile, $authenticated);
    }

    /** Echange du code d'autorisation contre un jeton d'acces (identifiant et secret dans le corps de la requete). */
    private function exchangeCode(string $code, string $callback, string $verifier): array
    {
        $form = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $callback,
            'client_id' => SocialSettings::clientId($this->key()),
            'client_secret' => SocialSettings::clientSecret($this->key()),
        ];
        if ($this->usesPkce()) {
            $form['code_verifier'] = $verifier;
        }

        return $this->send(fn () => $this->client()->asForm()->post($this->tokenUrl(), $form))->json() ?? [];
    }

    /** Requete authentifiee par le jeton d'acces (en-tete Bearer). */
    protected function authenticated(string $accessToken): PendingRequest
    {
        return $this->client()->withToken($accessToken);
    }

    /** Client HTTP commun : JSON attendu, nom generique (certaines API, comme GitHub, l'exigent), delai borne. */
    private function client(): PendingRequest
    {
        return Http::acceptJson()->withHeaders(['User-Agent' => 'NovaCreneaux'])->timeout(self::TIMEOUT);
    }

    protected function get(PendingRequest $http, string $url): Response
    {
        return $this->send(fn () => $http->get($url));
    }

    private function send(callable $request): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException $e) {
            throw $this->failure('service injoignable : ' . $e->getMessage());
        }
        if (!$response->successful()) {
            throw $this->failure("réponse HTTP {$response->status()} : " . mb_substr($response->body(), 0, 300));
        }

        return $response;
    }

    /** Le detail technique va dans les logs ; la personne voit un message simple. */
    protected function failure(string $detail): SocialException
    {
        Log::warning('Connexion ' . SocialSettings::label($this->key()) . " : {$detail}");

        return new SocialException('La connexion avec ' . SocialSettings::label($this->key())
            . ' a échoué. Réessayez ou utilisez votre mot de passe.');
    }

    private static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
