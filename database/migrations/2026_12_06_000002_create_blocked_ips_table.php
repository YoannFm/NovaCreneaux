<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Adresses IP bloquees sur les pages de connexion apres trop d'echecs, `strikes` = blocages successifs (Services\Security\IpBlocker). */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('blocked_ips', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45)->unique();
            $table->string('reason', 255);
            $table->timestamp('blocked_until')->index();
            $table->unsignedSmallInteger('strikes')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_ips');
    }
};
