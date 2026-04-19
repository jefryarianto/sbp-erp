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
        Schema::create('daily_report_labor', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('daily_report_id')->constrained('daily_reports')->cascadeOnDelete();
            $table->foreignUuid('labor_type_id')->constrained('labor_types')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->index('daily_report_id');
            $table->index('labor_type_id');
            $table->unique(['daily_report_id', 'labor_type_id']);
        });

        Schema::create('daily_report_material_usage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('daily_report_id')->constrained('daily_reports')->cascadeOnDelete();
            $table->foreignUuid('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('quantity', 14, 4);
            $table->timestamps();

            $table->index('daily_report_id');
            $table->index('material_id');
            $table->unique(['daily_report_id', 'material_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_report_material_usage');
        Schema::dropIfExists('daily_report_labor');
    }
};
