<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Astuces ecrites par l'administration, astuces declarees (site, extensions) coupees par l'administration, et comptes
 * qui ont masque les astuces dans Mon profil.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_astuces_custom', function (Blueprint $table) {
            $table->id();
            $table->string('place', 10);
            $table->string('text', 300);
            $table->string('url', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('plugin_astuces_disabled', function (Blueprint $table) {
            $table->string('tip_id', 100)->primary();
        });
        Schema::create('plugin_astuces_hidden', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_astuces_custom');
        Schema::dropIfExists('plugin_astuces_disabled');
        Schema::dropIfExists('plugin_astuces_hidden');
    }
};
