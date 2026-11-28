<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Inscriptions en liste d'attente : l'ordre d'arrivee (id) fait la file. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_attente_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('slot_id');
            $table->date('reservation_date');
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['slot_id', 'reservation_date', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_attente_entries');
    }
};
