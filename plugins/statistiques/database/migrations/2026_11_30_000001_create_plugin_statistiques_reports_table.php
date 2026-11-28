<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bilans hebdomadaires deja envoyes : un seul par semaine, meme si la tache tourne chaque heure. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_statistiques_reports', function (Blueprint $table) {
            $table->date('week_start')->primary();
            $table->unsignedInteger('recipients');
            $table->timestamp('sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_statistiques_reports');
    }
};
