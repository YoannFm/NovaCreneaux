<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vote d'un compte sur une astuce (« Le saviez-vous ? »). Table centrale du site : la cle est celle de l'astuce
 * (`{extension}.{cle}`), si bien que le vote vaut pour les astuces de toutes les extensions, pas seulement Astuces.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('tip_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tip_key', 191);
            // 1 = pouce en haut, -1 = pouce en bas (un seul vote par compte, modifiable)
            $table->tinyInteger('value');
            $table->timestamps();

            $table->unique(['user_id', 'tip_key']);
            $table->index('tip_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tip_votes');
    }
};
