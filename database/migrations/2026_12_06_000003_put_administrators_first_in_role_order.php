<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La liste des roles va du plus eleve au plus bas (rang `power` decroissant). Une installation donnait au rang le
 * numero du role : Utilisateur (2) passait au-dessus d'Administrateur (1). Tant que cet ordre d'origine n'a pas ete
 * change dans Admin > Roles, il est remis d'aplomb : administrateurs en haut, role par defaut en bas, les autres entre
 * les deux dans leur ordre actuel.
 */
return new class extends Migration {
    public function up(): void
    {
        $admin = DB::table('roles')->where('name', 'admin')->first();
        $user = DB::table('roles')->where('name', 'user')->first();
        if ($admin === null || $user === null || (int) $admin->power !== 1 || (int) $user->power !== 2) {
            return; // ordre deja choisi par l'etablissement (un classement enregistre numerote a partir de 0)
        }

        $ordered = DB::table('roles')->orderByDesc('power')->orderBy('id')->get()
            ->sortBy(fn ($role) => $role->is_admin ? 0 : ($role->name === 'user' ? 2 : 1))
            ->values();
        foreach ($ordered as $index => $role) {
            DB::table('roles')->where('id', $role->id)->update(['power' => $ordered->count() - 1 - $index]);
        }
    }

    public function down(): void
    {
        // Rien a defaire : seul l'ordre d'affichage change
    }
};
