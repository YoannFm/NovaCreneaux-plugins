<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Texte reecrit par l'administration pour une astuce declaree par le site ou une extension (1.1.0). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_astuces_texts', function (Blueprint $table) {
            $table->string('tip_id', 100)->primary();
            $table->string('text', 300);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_astuces_texts');
    }
};
