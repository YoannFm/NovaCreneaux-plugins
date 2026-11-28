<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rappels deja envoyes : un seul par reservation, meme si la tache tourne plusieurs fois. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_rappels_sent', function (Blueprint $table) {
            $table->unsignedBigInteger('reservation_id')->primary();
            $table->timestamp('sent_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_rappels_sent');
    }
};
