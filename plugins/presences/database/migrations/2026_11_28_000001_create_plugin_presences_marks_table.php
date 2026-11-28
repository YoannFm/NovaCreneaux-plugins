<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Appel : present ou absent, une ligne par reservation pointee. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_presences_marks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reservation_id')->unique();
            $table->unsignedBigInteger('user_id')->index();
            $table->date('reservation_date')->index();
            $table->string('status', 10);
            $table->unsignedBigInteger('marked_by')->nullable();
            // Absence deja comptee dans une sanction automatique : elle ne compte plus pour la suivante
            $table->timestamp('sanctioned_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_presences_marks');
    }
};
