<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lien choisi par l'administration pour une astuce declaree (1.2.0) : texte et lien se changent chacun seul. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugin_astuces_texts', function (Blueprint $table) {
            $table->string('text', 300)->nullable()->change();
            $table->string('url', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('plugin_astuces_texts', function (Blueprint $table) {
            $table->dropColumn('url');
        });
    }
};
