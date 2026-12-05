<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogues de livres par ressource : reglages du catalogue, livres, exemplaires (gestion exemplaire par exemplaire),
 * prets et reservations, limites par role.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_livres_catalogs', function (Blueprint $table) {
            $table->unsignedBigInteger('resource_id')->primary();
            $table->boolean('is_active')->default(true);
            $table->string('stock_mode', 20);
            $table->string('loan_mode', 20);
            $table->unsignedSmallInteger('pickup_days');
            $table->unsignedSmallInteger('loan_days');
            $table->timestamps();
        });

        Schema::create('plugin_livres_books', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resource_id')->index();
            $table->string('title');
            $table->string('author')->nullable();
            $table->string('isbn', 13)->nullable();
            $table->string('publisher')->nullable();
            $table->string('edition', 100)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            // Couverture gardee sur le serveur (`BookCovers`) ; derniere recherche par l'ISBN, reussie ou non
            $table->string('cover', 40)->nullable();
            $table->timestamp('cover_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['resource_id', 'isbn']);
        });

        Schema::create('plugin_livres_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('plugin_livres_books')->cascadeOnDelete();
            $table->string('code', 50);
            $table->timestamps();
            $table->unique(['book_id', 'code']);
        });

        Schema::create('plugin_livres_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('plugin_livres_books')->cascadeOnDelete();
            $table->foreignId('copy_id')->nullable()->constrained('plugin_livres_copies')->nullOnDelete();
            // Vide quand le compte a ete supprime avec un livre encore en main : le livre reste a rendre
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('status', 20)->index();
            $table->date('pickup_until')->nullable();
            $table->timestamp('borrowed_at')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamp('overdue_mailed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plugin_livres_role_limits', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->primary();
            $table->unsignedSmallInteger('max_books');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_livres_role_limits');
        Schema::dropIfExists('plugin_livres_loans');
        Schema::dropIfExists('plugin_livres_copies');
        Schema::dropIfExists('plugin_livres_books');
        Schema::dropIfExists('plugin_livres_catalogs');
    }
};
