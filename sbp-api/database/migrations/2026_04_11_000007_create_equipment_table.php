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
        Schema::create('equipment', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->foreignUuid('category_id')->constrained('equipment_categories')->restrictOnDelete();
            $table->string('type', 50);
            $table->enum('ownership', ['own', 'rent'])->default('own');
            $table->decimal('hourly_rate', 12, 2);
            $table->decimal('fuel_rate', 10, 2);
            $table->enum('status', ['available', 'in-use', 'maintenance', 'broken']);

            $table->index('name');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
