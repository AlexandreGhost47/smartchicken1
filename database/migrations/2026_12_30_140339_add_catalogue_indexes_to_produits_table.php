<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            $table->index(['type_produit', 'prix_produit'], 'produits_type_prix_index');
            $table->index(['bloc_id', 'created_at'], 'produits_bloc_created_index');
            $table->index(['created_at', 'id'], 'produits_created_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            $table->dropIndex('produits_type_prix_index');
            $table->dropIndex('produits_bloc_created_index');
            $table->dropIndex('produits_created_id_index');
        });
    }
};
