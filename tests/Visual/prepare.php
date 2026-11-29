<?php

/**
 * Base du test visuel : SQLite neuve (VISUAL_DATABASE), memes donnees a chaque passage, a l'heure figee (VISUAL_NOW).
 * Comptes : admin@exemple.fr, perso@exemple.fr (personnel delegue), eleve@exemple.fr ; mot de passe « motdepasse1 ».
 */

use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

$root = dirname(__DIR__, 2);
$database = getenv('VISUAL_DATABASE');
if (!$database) {
    fwrite(STDERR, "VISUAL_DATABASE manquant (chemin du fichier SQLite du test visuel).\n");
    exit(1);
}
if (!is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "Dependances PHP absentes : lancer « composer install » (voir tests/Visual/README.md).\n");
    exit(1);
}
if (!preg_match('/^APP_KEY=\S+/m', (string) @file_get_contents($root . '/.env'))) {
    fwrite(STDERR, "Fichier .env sans APP_KEY : copier .env.example en .env puis « php artisan key:generate » (voir tests/Visual/README.md).\n");
    exit(1);
}
@mkdir(dirname($database), 0777, true);
file_put_contents($database, '');

require $root . '/vendor/autoload.php';
Carbon::setTestNow(getenv('VISUAL_NOW') ?: '2026-11-25 10:00:00');
$app = require $root . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Artisan::call('migrate', ['--force' => true]);
Artisan::call('db:seed', ['--force' => true]);

$password = Hash::make('motdepasse1');
$staffRole = Role::create(['name' => 'personnel', 'label' => 'Personnel', 'color' => 'info', 'is_admin' => false, 'permissions' => ['pages.manage', 'reservations.manage']]);
User::create(['name' => 'Admin Test', 'email' => 'admin@exemple.fr', 'password' => $password, 'is_active' => true, 'is_admin' => true, 'role_id' => Role::where('name', 'admin')->value('id')]);
User::create(['name' => 'Perso Test', 'email' => 'perso@exemple.fr', 'password' => $password, 'is_active' => true, 'role_id' => $staffRole->id]);
$student = User::create(['name' => 'Léa Dubois', 'email' => 'eleve@exemple.fr', 'classe' => '2nde 3', 'password' => $password, 'is_active' => true, 'role_id' => Role::defaultUser()->id]);

$cdi = Resource::create(['name' => 'CDI', 'description' => 'Centre de documentation', 'is_active' => true, 'open_time' => '00:00', 'close_time' => '23:59', 'closed_days' => []]);
$noon = $cdi->slots()->create(['name' => 'Midi', 'start_time' => '12:00', 'end_time' => '13:00', 'max_capacity' => 20, 'is_active' => true]);
$cdi->slots()->create(['name' => 'Soir', 'start_time' => '17:00', 'end_time' => '18:00', 'max_capacity' => 20, 'is_active' => true]);
Reservation::create(['user_id' => $student->id, 'slot_id' => $noon->id, 'reservation_date' => Carbon::tomorrow()->toDateString()]);

echo "Base du test visuel prete : {$database}\n";
