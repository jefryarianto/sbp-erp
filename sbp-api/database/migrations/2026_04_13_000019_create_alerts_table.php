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
        Schema::create('alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('scope', 20);
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('alert_type', 100);
            $table->string('alert_level', 20);
            $table->string('title');
            $table->text('message');
            $table->json('metadata')->nullable();
            $table->timestamp('detected_at');
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['scope', 'detected_at']);
            $table->index(['project_id', 'detected_at']);
            $table->index(['alert_level', 'detected_at']);
            $table->index('is_read');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
