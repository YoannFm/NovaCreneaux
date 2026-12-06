<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/**
 * Chaque route qui a un parametre, appelee par un administrateur avec un identifiant trop grand pour un entier PHP
 * puis avec des lettres : aucune erreur 500 (un parametre `int` du controleur levait une TypeError). L'API repond
 * un 404 en JSON. Une nouvelle route est couverte d'office.
 */
class RouteParameterTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private const VALUES = ['99999999999999999999', 'abc'];

    public function test_no_route_fails_on_an_oversized_or_non_numeric_parameter(): void
    {
        Mail::fake();
        Http::fake();
        $admin = $this->admin();
        $failures = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! preg_match('/\{\w+\??\}/', $uri) || preg_match('#^(install|sanctum|storage)#', $uri)) {
                continue;
            }
            foreach (self::VALUES as $value) {
                $path = '/' . preg_replace('/\{\w+\??\}/', $value, $uri);
                foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                    $this->flushSession();
                    auth()->logout();
                    $this->actingAs($admin);
                    $status = $this->call($method, $path)->getStatusCode();
                    if ($status >= 500) {
                        $failures[] = "$method $path -> $status";
                    }
                }
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_the_api_answers_a_json_404_for_an_oversized_identifier(): void
    {
        $token = $this->student()->createToken('t', ['resources:read', 'reservations:read', 'reservations:write'])->plainTextToken;

        foreach (['GET resources/%s', 'GET resources/%s/slots', 'GET reservations/%s', 'DELETE reservations/%s'] as $request) {
            [$method, $path] = explode(' ', $request);
            foreach (self::VALUES as $value) {
                $this->withToken($token)->json($method, '/api/v1/' . sprintf($path, $value))
                    ->assertNotFound()
                    ->assertJsonStructure(['error' => ['code']]);
            }
        }
    }
}
