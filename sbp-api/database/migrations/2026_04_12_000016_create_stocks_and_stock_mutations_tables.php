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
        Schema::create('stocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('location_type', ['quarry', 'project', 'warehouse']);
            $table->uuid('location_id');
            $table->foreignUuid('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('quantity', 14, 4)->default(0);
            $table->decimal('unit_cost_avg', 12, 2)->default(0);

            $table->index(['location_type', 'location_id']);
            $table->index('material_id');
            $table->unique(['location_type', 'location_id', 'material_id'], 'stocks_location_material_unique');
        });

        Schema::create('stock_mutations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('mutation_code', 30)->unique();
            $table->timestamp('mutation_date');
            $table->string('source_type', 50);
            $table->string('destination_type', 50);
            $table->foreignUuid('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('quantity', 14, 4);
            $table->string('reference_type', 50);
            $table->uuid('reference_id');
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index('mutation_date');
            $table->index(['reference_type', 'reference_id']);
            $table->index(['source_type', 'destination_type']);
            $table->index('material_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
        Schema::dropIfExists('stocks');
    }
};
