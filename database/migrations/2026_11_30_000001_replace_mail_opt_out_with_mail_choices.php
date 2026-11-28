<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * E-mails facultatifs : les choix de chacun (oui ou non par e-mail) remplacent la seule liste des refus, pour qu'un
 * e-mail puisse etre coupe par defaut (Parametres > E-mail). Les refus existants deviennent des choix "non".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->json('mail_choices')->nullable());
        foreach (DB::table('users')->whereNotNull('mail_opt_out')->get(['id', 'mail_opt_out']) as $user) {
            $refused = json_decode((string) $user->mail_opt_out, true);
            if (is_array($refused) && $refused !== []) {
                DB::table('users')->where('id', $user->id)->update(['mail_choices' => json_encode(array_fill_keys($refused, false))]);
            }
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('mail_opt_out'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->json('mail_opt_out')->nullable());
        foreach (DB::table('users')->whereNotNull('mail_choices')->get(['id', 'mail_choices']) as $user) {
            $refused = array_keys(array_filter((array) json_decode((string) $user->mail_choices, true), fn ($wanted) => $wanted === false));
            DB::table('users')->where('id', $user->id)->update(['mail_opt_out' => $refused === [] ? null : json_encode($refused)]);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('mail_choices'));
    }
};
