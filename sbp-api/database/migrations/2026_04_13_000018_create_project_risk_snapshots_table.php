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
        Schema::create('project_risk_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->decimal('progress_percent', 10, 2)->default(0);
            $table->decimal('spi', 10, 4)->default(0);
            $table->decimal('cpi', 10, 4)->nullable();
            $table->unsignedSmallInteger('risk_score')->default(0);
            $table->string('risk_level', 20)->default('low');
            $table->string('status', 20)->default('not_started');
            $table->timestamps();

            $table->unique(['project_id', 'snapshot_date']);
            $table->index(['project_id', 'snapshot_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_risk_snapshots');
    }
};
