<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** « Toujours afficher » par astuce (1.2.1) remplace par le reglage general `se_cacher` (1.3.0). */
return new class extends Migration
{
    public function up(): void
    {
        // Une ligne qui ne gardait que ce choix ne change plus rien
        DB::table('plugin_astuces_texts')->whereNull('text')->whereNull('url')->delete();
        Schema::table('plugin_astuces_texts', function (Blueprint $table) {
            $table->dropColumn('always');
        });
    }

    public function down(): void
    {
        Schema::table('plugin_astuces_texts', function (Blueprint $table) {
            $table->boolean('always')->default(false);
        });
    }
};
