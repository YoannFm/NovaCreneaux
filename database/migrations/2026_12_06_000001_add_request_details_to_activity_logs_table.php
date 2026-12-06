<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Journal d'activite : methode, adresse appelee et navigateur de chaque entree (retrouver le chemin d'un attaquant). */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('method', 10)->nullable()->after('ip_address');
            $table->string('url', 500)->nullable()->after('method');
            $table->string('user_agent', 255)->nullable()->after('url');
            $table->index('ip_address');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['ip_address']);
            $table->dropColumn(['method', 'url', 'user_agent']);
        });
    }
};
