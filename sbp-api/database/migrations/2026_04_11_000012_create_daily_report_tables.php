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
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->date('report_date');
            $table->enum('shift', ['day', 'night'])->default('day');
            $table->enum('weather', ['clear', 'cloudy', 'rain', 'heavy_rain']);
            $table->enum('weather_impact', ['none', 'minor', 'major'])->default('none');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected'])->default('draft');
            $table->unsignedTinyInteger('approval_level')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'report_date']);
            $table->index(['project_id', 'status']);
            $table->index('created_by');
        });

        Schema::create('daily_report_work_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('daily_report_id')->constrained('daily_reports')->cascadeOnDelete();
            $table->foreignUuid('rap_item_id')->constrained('rap_items')->restrictOnDelete();
            $table->decimal('volume_planned', 14, 4)->default(0);
            $table->decimal('volume_actual', 14, 4)->default(0);
            $table->decimal('deviation', 14, 4)->default(0);
            $table->decimal('cumulative_volume', 14, 4)->default(0);
            $table->json('labor_count')->nullable();
            $table->json('calculation_result')->nullable();
            $table->timestamps();

            $table->index('daily_report_id');
            $table->index('rap_item_id');
            $table->unique(['daily_report_id', 'rap_item_id']);
        });

        Schema::create('daily_report_equipment', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('daily_report_id')->constrained('daily_reports')->cascadeOnDelete();
            $table->foreignUuid('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->decimal('hm_start', 10, 2);
            $table->decimal('hm_end', 10, 2);
            $table->decimal('hm_used', 10, 2);
            $table->enum('condition', ['normal', 'warning', 'critical'])->default('normal');
            $table->string('operator_name', 100)->nullable();
            $table->decimal('fuel_filled', 10, 2)->default(0);
            $table->timestamps();

            $table->index('daily_report_id');
            $table->index('equipment_id');
            $table->index(['daily_report_id', 'equipment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_report_equipment');
        Schema::dropIfExists('daily_report_work_items');
        Schema::dropIfExists('daily_reports');
    }
};
