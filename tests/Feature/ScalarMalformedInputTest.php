<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/**
 * Complement de MalformedInputTest (valeurs en tableau) et de RouteParameterTest (identifiants d'adresse) : ici chaque
 * champ susceptible d'etre compare a une colonne entiere ou a une date recoit une valeur SCALAIRE mal typee (nombre
 * trop grand pour un entier, texte, date impossible, metacaractere SQL, nombre negatif). Une telle valeur, lue sans
 * validation puis comparee a une colonne entiere, fait une erreur 500 sur MySQL 8 (strict sur les types) la ou SQLite
 * ne dit rien : c'est la classe de faille que le projet corrige au fil des versions (identifiants d'adresse en 1.10.14).
 *
 * Chaque appel est isole dans une transaction annulee ensuite (plus le cache des reglages vide) : une route qui modifie
 * l'etat (suppression du compte connecte, passage en maintenance...) ne fausse pas les appels suivants. Une nouvelle
 * route est couverte d'office ; aucune ne doit repondre 500.
 */
class ScalarMalformedInputTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    /** Valeurs scalaires hostiles essayees sur chaque champ sensible. */
    private const BAD_VALUES = ['99999999999999999999', 'abc', '2026-13-45', "1' OR '1'='1", '-1'];

    /** Champs souvent lus puis compares a une colonne entiere ou a une date. */
    private const SENSITIVE_KEYS = ['role', 'user', 'user_id', 'slot_id', 'resource_id', 'id', 'sanction', 'notification',
        'token', 'webhook', 'delivery', 'role_id', 'banned_until', 'date', 'from', 'to', 'reservation_date', 'expires',
        'days', 'position', 'max_capacity', 'backup_keep', 'password_min_length', 'advance_days', 'per_page'];

    public function test_no_route_fails_with_a_scalar_malformed_value(): void
    {
        Mail::fake();
        Http::fake();
        $admin = $this->admin();
        $student = $this->student();
        $res = Resource::create(['name' => 'CDI', 'is_active' => true, 'open_time' => '00:00', 'close_time' => '23:59', 'closed_days' => []]);
        $slot = $res->slots()->create(['name' => 'M', 'start_time' => '08:00', 'end_time' => '09:00', 'max_capacity' => 5, 'is_active' => true]);
        $resa = Reservation::create(['user_id' => $student->id, 'slot_id' => $slot->id, 'reservation_date' => now()->addDay()->toDateString()]);
        $page = Page::create(['title' => 'P', 'slug' => 'p', 'content' => 'x', 'is_enabled' => true]);

        $pathParams = ['resource' => $res->id, 'slot' => $slot->id, 'user' => $student->id, 'reservation' => $resa->id,
            'role' => Role::defaultUser()->id, 'page' => $page->id, 'slug' => 'p', 'id' => 1, 'nav' => 1, 'sanction' => 1,
            'notification' => 1, 'token' => 1, 'webhook' => 1, 'name' => 'x', 'template' => 'cdi', 'plugin' => 'x',
            'credentialId' => 'x', 'theme' => 'x', 'delivery' => 1, 'log' => 1, 'hash' => 'x', 'blockedIp' => 1,
            'address' => 'img_0000000000000000', 'document' => 'mail.reservation_confirmed', 'image' => 1];

        $failures = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (str_starts_with($uri, '_') || str_starts_with($uri, 'install') || str_contains($uri, 'logout')
                || str_contains($uri, 'update/') || str_starts_with($uri, 'sanctum') || str_starts_with($uri, 'storage')) {
                continue;
            }
            $path = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $pathParams[$m[1]] ?? 1, $uri);
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                foreach (self::BAD_VALUES as $value) {
                    $data = array_fill_keys(self::SENSITIVE_KEYS, $value);
                    foreach ([$admin, $student, null] as $who) {
                        $failure = $this->isolated(function () use ($method, $path, $data, $who, $value) {
                            $this->flushSession();
                            auth()->logout();
                            if ($who) {
                                $this->actingAs($who);
                            }
                            $response = $method === 'GET'
                                ? $this->get('/' . ltrim($path, '/') . '?' . http_build_query($data))
                                : $this->call($method, '/' . ltrim($path, '/'), $data);
                            if ($response->getStatusCode() >= 500) {
                                $e = $response->exception ?? null;
                                return "$method /$path [$value] (" . ($who?->email ?? 'invite') . ') ' . $response->status()
                                    . ' ' . ($e ? get_class($e) . ': ' . mb_substr($e->getMessage(), 0, 120) : '');
                            }

                            return null;
                        });
                        if ($failure !== null) {
                            $failures[] = $failure;
                        }
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($failures)));
    }

    /** Execute un appel puis annule ses effets (transaction + cache des reglages) : pas de bavure entre les routes. */
    private function isolated(callable $call): ?string
    {
        // On annule UNIQUEMENT ce qui est ouvert ici, jamais la transaction de RefreshDatabase (qui porte les
        // fixtures) : sinon les routes suivantes travailleraient sur une base vide (le compte connecte disparait).
        $base = DB::transactionLevel();
        DB::beginTransaction();
        try {
            return $call();
        } finally {
            while (DB::transactionLevel() > $base) {
                DB::rollBack();
            }
            Cache::flush();
        }
    }
}
