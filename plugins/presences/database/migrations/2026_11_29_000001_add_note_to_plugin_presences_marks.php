<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Remarque libre sur une ligne de l'appel (justificatif, retard...). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugin_presences_marks', fn (Blueprint $table) => $table->string('note', 255)->nullable()->after('status'));
    }

    public function down(): void
    {
        Schema::table('plugin_presences_marks', fn (Blueprint $table) => $table->dropColumn('note'));
    }
};
