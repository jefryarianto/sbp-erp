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
        Schema::create('rap_headers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('revision_number')->default(0);
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'revised'])->default('draft');
            $table->decimal('total_value', 18, 2)->default(0);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'version']);
            $table->index('status');
        });

        Schema::create('rap_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rap_header_id')->constrained('rap_headers')->cascadeOnDelete();
            $table->uuid('parent_id')->nullable();
            $table->string('code', 20);
            $table->text('description')->nullable();
            $table->string('unit', 20)->nullable();
            $table->decimal('volume_planned', 14, 4)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('level');
            $table->timestamps();

            $table->unique(['rap_header_id', 'code']);
            $table->index(['rap_header_id', 'parent_id']);
            $table->index(['rap_header_id', 'sort_order']);
        });

        Schema::table('rap_items', function (Blueprint $table) {
            $table->foreign('parent_id')
                ->references('id')
                ->on('rap_items')
                ->nullOnDelete();
        });

        Schema::create('rap_materials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rap_item_id')->constrained('rap_items')->cascadeOnDelete();
            $table->foreignUuid('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('quantity_per_unit', 14, 6);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('total_quantity', 14, 6)->default(0);
            $table->decimal('total_cost', 16, 2)->default(0);
            $table->decimal('waste_factor', 5, 2)->default(0);
            $table->timestamps();

            $table->index('rap_item_id');
            $table->index('material_id');
        });

        Schema::create('rap_equipment', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rap_item_id')->constrained('rap_items')->cascadeOnDelete();
            $table->foreignUuid('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->decimal('hours_per_unit', 10, 4);
            $table->decimal('hourly_rate', 12, 2);
            $table->decimal('total_hours', 14, 4)->default(0);
            $table->decimal('total_cost', 16, 2)->default(0);
            $table->timestamps();

            $table->index('rap_item_id');
            $table->index('equipment_id');
        });

        Schema::create('rap_labor_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rap_item_id')->constrained('rap_items')->cascadeOnDelete();
            $table->foreignUuid('labor_type_id')->constrained('labor_types')->restrictOnDelete();
            $table->decimal('rate_per_unit', 14, 2);
            $table->decimal('total_cost', 16, 2)->default(0);
            $table->timestamps();

            $table->index('rap_item_id');
            $table->index('labor_type_id');
        });

        Schema::create('rap_overheads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rap_item_id')->nullable()->constrained('rap_items')->nullOnDelete();
            $table->string('description', 200);
            $table->enum('type', ['percentage', 'fixed']);
            $table->decimal('value', 10, 4);
            $table->enum('apply_to', ['material', 'labor', 'equipment', 'subtotal']);
            $table->decimal('total_cost', 16, 2)->default(0);
            $table->timestamps();

            $table->index('rap_item_id');
            $table->index(['type', 'apply_to']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rap_overheads');
        Schema::dropIfExists('rap_labor_rates');
        Schema::dropIfExists('rap_equipment');
        Schema::dropIfExists('rap_materials');
        Schema::dropIfExists('rap_items');
        Schema::dropIfExists('rap_headers');
    }
};
