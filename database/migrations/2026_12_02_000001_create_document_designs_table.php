<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modeles personnalises des e-mails et des PDF (Admin > Modeles) : une ligne par document modifie, cle du document
 * (`mail.reservation_confirmed`, `presences.pdf`). Sans ligne, le modele d'origine s'applique. Themes : styles
 * generaux enregistres pour etre reutilises sur d'autres documents.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_designs', function (Blueprint $table) {
            $table->string('type', 100)->primary();
            $table->json('design');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('document_themes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('kind', 10);
            $table->json('style');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_themes');
        Schema::dropIfExists('document_designs');
    }
};
