<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adresse personnelle de l'agenda de chaque compte : empreinte du jeton pour retrouver le compte, jeton chiffre
 * (APP_KEY) pour reafficher l'adresse. Une copie de la base ne donne donc pas les adresses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_agenda_feeds', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('token_hash', 64)->unique();
            $table->text('token');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_agenda_feeds');
    }
};
