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
        Schema::create('bloc_vaccin', function (Blueprint $table) {
            $table->foreignId('bloc_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vaccin_id')->constrained()->cascadeOnDelete();
            $table->primary(['bloc_id', 'vaccin_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bloc_vaccin');
    }
};
