<?php

namespace Tests\Feature;

use App\Services\SiteCensus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Recensement : adresse et version du site, une fois par jour, rien d'autre, et rien du tout si l'administrateur le coupe. */
class SiteCensusTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private const URL = 'https://recensement.exemple.fr/';

    protected function setUp(): void
    {
        parent::setUp();
        config(['nova.census_url' => self::URL, 'app.url' => 'https://reservations.exemple.fr', 'app.name' => 'CDI']);
    }

    /** Http::fake garde la premiere reponse declaree pour une adresse : chaque test declare la sienne. */
    private function receiverAccepts(): void
    {
        Http::fake([self::URL => Http::response(status: 204)]);
    }

    public function test_the_site_sends_only_its_address_name_and_versions_once_a_day(): void
    {
        $this->receiverAccepts();
        $census = app(SiteCensus::class);
        $census->sendIfDue();
        $census->sendIfDue();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::URL && $request->method() === 'POST'
            && array_keys($request->data()) === ['id', 'url', 'name', 'version', 'php']
            && $request['url'] === 'https://reservations.exemple.fr' && $request['name'] === 'CDI'
            && $request['version'] === config('nova.version') && preg_match('/^[0-9a-f]{32}$/', $request['id']));

        $this->travel(1)->days();
        $census->sendIfDue();
        Http::assertSentCount(2);
        // Le meme site garde le meme identifiant
        $this->assertSame(1, collect(Http::recorded())->map(fn ($pair) => $pair[0]['id'])->unique()->count());
    }

    public function test_a_failed_send_is_retried_at_the_next_hour(): void
    {
        Http::fake([self::URL => Http::sequence()->push(status: 500)->push(status: 204)]);
        $census = app(SiteCensus::class);

        $census->sendIfDue();
        $census->sendIfDue();
        $census->sendIfDue();

        Http::assertSentCount(2);
    }

    public function test_nothing_is_sent_when_the_administrator_turns_it_off(): void
    {
        $this->receiverAccepts();
        $this->actingAs($this->admin())->get(route('admin.settings.security'))->assertOk()->assertSee('site_census');
        $this->post(route('admin.settings.security.update'), ['force_email_verification' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('0', setting('site_census'));

        app(SiteCensus::class)->sendIfDue();
        $this->artisan('census:send')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_nothing_is_sent_without_an_https_receiving_address(): void
    {
        $this->receiverAccepts();
        foreach (['', 'http://recensement.exemple.fr/'] as $url) {
            config(['nova.census_url' => $url]);
            app(SiteCensus::class)->sendIfDue();
        }

        Http::assertNothingSent();
    }

    public function test_the_command_shows_what_is_sent_and_sends_it(): void
    {
        $this->receiverAccepts();
        $this->artisan('census:send')->expectsOutputToContain('url : https://reservations.exemple.fr')->expectsOutput('Envoyé.')->assertSuccessful();

        Http::assertSentCount(1);
    }
}
