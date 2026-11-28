<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Destinataires du bilan choisis par l'administrateur : pour un compte, ne rien lui envoyer (`skip`) ou envoyer a une
 * autre adresse (`redirect`) ; sans compte, une adresse en plus (`extra`). Un compte absent de la table recoit le
 * bilan a son adresse.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_statistiques_recipients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->unique();
            $table->string('mode', 10);
            $table->string('email')->nullable();
            $table->string('label', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_statistiques_recipients');
    }
};
