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
        Schema::create('approval_flows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('flow_name', 100);
            $table->string('module', 50);
            $table->json('levels');
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('approvable_type', 50);
            $table->uuid('approvable_id');
            $table->foreignUuid('flow_id')->constrained('approval_flows')->restrictOnDelete();
            $table->unsignedTinyInteger('current_level')->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            $table->index(['approvable_type', 'approvable_id']);
            $table->unique(['approvable_type', 'approvable_id']);
        });

        Schema::create('approval_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('approval_id')->constrained('approvals')->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->foreignUuid('approver_user_id')->constrained('users')->restrictOnDelete();
            $table->enum('action', ['approved', 'rejected', 'delegated']);
            $table->timestamp('action_at');
            $table->text('comments')->nullable();

            $table->index('approval_id');
            $table->index('approver_user_id');
            $table->index(['approval_id', 'level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_history');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('approval_flows');
    }
};
