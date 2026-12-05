<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Astuce declaree montree meme quand sa condition est fausse (1.2.1). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugin_astuces_texts', function (Blueprint $table) {
            $table->boolean('always')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('plugin_astuces_texts', function (Blueprint $table) {
            $table->dropColumn('always');
        });
    }
};
