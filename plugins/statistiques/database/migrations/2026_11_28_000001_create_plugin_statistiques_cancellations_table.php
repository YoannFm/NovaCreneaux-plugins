<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Annulations : une reservation annulee est supprimee par le site, l'extension en garde une trace sans donnee
 * personnelle (ni compte ni nom), pour les compter. Prefixe plugin_statistiques_ : les tables de l'extension ne
 * peuvent pas rencontrer celles du site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_statistiques_cancellations', function (Blueprint $table) {
            $table->id();
            $table->date('reservation_date')->index();
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->string('cancelled_by', 10);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_statistiques_cancellations');
    }
};
