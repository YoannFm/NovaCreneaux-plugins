<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Le bilan n'est plus forcement hebdomadaire : chaque ligne est l'envoi prevu (jour et heure) deja fait. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugin_statistiques_reports', fn (Blueprint $table) => $table->renameColumn('week_start', 'scheduled_for'));
    }

    public function down(): void
    {
        Schema::table('plugin_statistiques_reports', fn (Blueprint $table) => $table->renameColumn('scheduled_for', 'week_start'));
    }
};
