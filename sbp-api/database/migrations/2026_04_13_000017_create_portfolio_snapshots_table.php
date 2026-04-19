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
        Schema::create('portfolio_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->date('snapshot_date')->unique();
            $table->unsignedInteger('total_projects')->default(0);
            $table->unsignedInteger('active_projects')->default(0);
            $table->unsignedInteger('completed_projects')->default(0);
            $table->unsignedInteger('not_started')->default(0);
            $table->unsignedInteger('excellent')->default(0);
            $table->unsignedInteger('warning')->default(0);
            $table->unsignedInteger('danger')->default(0);
            $table->decimal('avg_spi', 10, 4)->default(0);
            $table->decimal('avg_cpi', 10, 4)->nullable();
            $table->decimal('avg_progress', 10, 2)->default(0);
            $table->timestamps();

            $table->index('snapshot_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portfolio_snapshots');
    }
};
