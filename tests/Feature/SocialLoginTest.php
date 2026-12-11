<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SettingService;
use App\Support\SocialSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Connexion / inscription par un fournisseur externe (Google, Microsoft, Discord, GitHub), desactivee par defaut. */
class SocialLoginTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private function settings(array $values): void
    {
        foreach ($values as $key => $value) {
            app(SettingService::class)->set($key, $value);
        }
        Cache::flush();
    }

    private function enable(string $provider): void
    {
        $this->settings([
            "social_{$provider}_enabled" => '1',
            "social_{$provider}_client_id" => "client-{$provider}",
            "social_{$provider}_client_secret" => "secret-{$provider}",
        ]);
    }

    private function fakeGoogle(array $claims = []): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok-google']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response($claims + [
                'sub' => 'google-1', 'email' => 'lea.martin@exemple.fr', 'email_verified' => true, 'name' => 'Léa Martin',
            ]),
        ]);
    }

    /** Aller jusqu'au fournisseur (redirection) puis revenir avec le state de la tentative et un code. */
    private function roundTrip(string $provider): \Illuminate\Testing\TestResponse
    {
        $location = $this->get(route('social.redirect', ['provider' => $provider]))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        return $this->get(route('social.callback', ['provider' => $provider, 'state' => $query['state'], 'code' => "code-{$provider}"]));
    }

    public function test_it_is_disabled_by_default_and_password_login_is_unchanged(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('Continuer avec Google')->assertSee('Mot de passe');
        $this->get(route('social.redirect', ['provider' => 'google']))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }

    public function test_redirect_carries_state_and_pkce_and_the_button_appears(): void
    {
        $this->enable('google');
        $this->fakeGoogle();
        $this->get(route('login'))->assertSee('Continuer avec Google');

        $location = $this->get(route('social.redirect', ['provider' => 'google']))->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('client-google', $query['client_id']);
        $this->assertSame(route('social.callback', ['provider' => 'google']), $query['redirect_uri']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame(session('social_attempt.state'), $query['state']);
    }

    public function test_it_logs_in_the_existing_account_by_email_and_links_it(): void
    {
        $this->enable('google');
        $this->fakeGoogle();
        $user = $this->student(['email' => 'lea.martin@exemple.fr']);

        $this->roundTrip('google')->assertRedirect(route('reservations.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'google-1']);
        $this->assertTrue(ActivityLog::where('action', 'Connexion')->where('user_id', $user->id)->exists());
        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://oauth2.googleapis.com/token'
            && $r['client_secret'] === 'secret-google' && $r['code_verifier'] !== null);
    }

    public function test_an_unknown_address_is_refused_unless_registration_is_open(): void
    {
        $this->enable('google');
        $this->fakeGoogle();

        $this->roundTrip('google')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(0, User::where('email', 'lea.martin@exemple.fr')->count());

        $this->settings(['registration_open' => '1']);
        $this->roundTrip('google')->assertRedirect(route('reservations.index'));
        $user = User::where('email', 'lea.martin@exemple.fr')->firstOrFail();
        $this->assertSame('Léa Martin', $user->name);
        $this->assertSame(Role::defaultUser()->id, $user->role_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'google']);
    }

    public function test_account_creation_respects_the_allowed_domains(): void
    {
        $this->enable('google');
        $this->fakeGoogle();
        $this->settings(['registration_open' => '1', 'allowed_email_domain' => 'lycee.exemple.fr']);

        $this->roundTrip('google')->assertSessionHasErrors('email');

        $this->assertSame(0, User::where('email', 'lea.martin@exemple.fr')->count());
    }

    public function test_an_address_not_verified_by_the_provider_is_refused(): void
    {
        $this->enable('google');
        $this->fakeGoogle(['email_verified' => false]);
        $this->student(['email' => 'lea.martin@exemple.fr']);

        $this->roundTrip('google')->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('social_accounts', ['provider' => 'google']);
    }

    public function test_a_returning_account_is_matched_by_its_link_even_if_the_email_changed(): void
    {
        $this->enable('google');
        $user = $this->student(['email' => 'ancienne@exemple.fr']);
        SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'google-1']);
        // Le fournisseur renvoie une adresse qui ne correspond a aucun compte : seul le lien doit compter
        $this->fakeGoogle(['email' => 'nouvelle@exemple.fr']);

        $this->roundTrip('google')->assertRedirect(route('reservations.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, User::where('email', 'nouvelle@exemple.fr')->count());
        $this->assertSame(1, SocialAccount::where('provider', 'google')->count());
    }

    public function test_an_account_with_two_factor_goes_through_the_challenge_and_a_disabled_one_is_refused(): void
    {
        $this->enable('google');
        $this->fakeGoogle();
        $user = $this->student(['email' => 'lea.martin@exemple.fr', 'mfa_email_enabled' => true]);

        $this->roundTrip('google')->assertRedirect(route('mfa.challenge.form'));
        $this->assertGuest();
        $this->assertSame($user->id, session('mfa_user_id'));

        $user->update(['is_active' => false, 'mfa_email_enabled' => false]);
        $this->roundTrip('google')->assertSessionHasErrors(['email' => 'Votre compte est désactivé.']);
        $this->assertGuest();
    }

    public function test_a_disabled_account_without_a_prior_link_is_refused_and_not_linked(): void
    {
        $this->enable('google');
        $this->fakeGoogle();
        $this->student(['email' => 'lea.martin@exemple.fr', 'is_active' => false]);

        $this->roundTrip('google')->assertSessionHasErrors(['email' => 'Votre compte est désactivé.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('social_accounts', ['provider' => 'google']);
    }

    public function test_a_callback_with_a_wrong_state_is_refused_without_exchanging_the_code(): void
    {
        $this->enable('google');
        $this->fakeGoogle();
        $this->student(['email' => 'lea.martin@exemple.fr']);
        $this->get(route('social.redirect', ['provider' => 'google']));

        $this->get(route('social.callback', ['provider' => 'google', 'state' => 'pas-le-bon', 'code' => 'x']))->assertSessionHasErrors('email');

        $this->assertGuest();
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'googleapis.com/token'));
    }

    public function test_github_keeps_the_primary_verified_address(): void
    {
        $this->enable('github');
        $user = $this->student(['email' => 'lea.martin@exemple.fr']);
        Http::fake([
            'https://github.com/login/oauth/access_token' => Http::response(['access_token' => 'tok-gh']),
            'https://api.github.com/user' => Http::response(['id' => 777, 'login' => 'lea', 'name' => 'Léa Martin']),
            'https://api.github.com/user/emails' => Http::response([
                ['email' => 'perso@autre.fr', 'primary' => false, 'verified' => true],
                ['email' => 'lea.martin@exemple.fr', 'primary' => true, 'verified' => true],
            ]),
        ]);

        $this->roundTrip('github')->assertRedirect(route('reservations.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'github', 'provider_id' => '777']);
    }

    public function test_github_without_a_verified_address_is_refused(): void
    {
        $this->enable('github');
        $this->student(['email' => 'lea.martin@exemple.fr']);
        Http::fake([
            'https://github.com/login/oauth/access_token' => Http::response(['access_token' => 'tok-gh']),
            'https://api.github.com/user' => Http::response(['id' => 777, 'login' => 'lea']),
            'https://api.github.com/user/emails' => Http::response([
                ['email' => 'lea.martin@exemple.fr', 'primary' => true, 'verified' => false],
            ]),
        ]);

        $this->roundTrip('github')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_discord_reads_the_verified_flag(): void
    {
        $this->enable('discord');
        $user = $this->student(['email' => 'lea.martin@exemple.fr']);
        Http::fake([
            'https://discord.com/api/oauth2/token' => Http::response(['access_token' => 'tok-dc']),
            'https://discord.com/api/users/@me' => Http::response(['id' => 'dc-9', 'email' => 'lea.martin@exemple.fr', 'verified' => true, 'global_name' => 'Léa']),
        ]);

        $this->roundTrip('discord')->assertRedirect(route('reservations.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'discord', 'provider_id' => 'dc-9']);
    }

    public function test_microsoft_logs_in_the_existing_account(): void
    {
        $this->enable('microsoft');
        $user = $this->student(['email' => 'lea.martin@exemple.fr']);
        Http::fake([
            'https://login.microsoftonline.com/common/oauth2/v2.0/token' => Http::response(['access_token' => 'tok-ms']),
            'https://graph.microsoft.com/oidc/userinfo' => Http::response(['sub' => 'ms-3', 'email' => 'lea.martin@exemple.fr', 'name' => 'Léa Martin']),
        ]);

        $this->roundTrip('microsoft')->assertRedirect(route('reservations.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'microsoft', 'provider_id' => 'ms-3']);
    }

    public function test_the_admin_page_saves_the_settings_and_never_shows_the_secret(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.settings.social.update'), [
            'social_google_enabled' => '1', 'social_google_client_id' => 'client-google', 'social_google_client_secret' => 'secret-google',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(SocialSettings::enabled('google'));
        $this->assertSame('secret-google', setting('social_google_client_secret'));
        $this->get(route('admin.settings.social'))->assertOk()
            ->assertDontSee('secret-google')
            ->assertSee(route('social.callback', ['provider' => 'google']), false);
        $this->assertStringNotContainsString('secret-google', json_encode(ActivityLog::pluck('changes')));
    }
}
