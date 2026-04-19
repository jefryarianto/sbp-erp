<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requisitions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('document_number', 50)->unique();
            $table->foreignUuid('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignUuid('requested_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected', 'converted'])->default('draft');
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status'], 'idx_purchase_requisitions_project_status');
            $table->index('requested_by', 'idx_purchase_requisitions_requested_by');
        });

        Schema::create('purchase_requisition_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('purchase_requisition_id')->constrained('purchase_requisitions')->cascadeOnDelete();
            $table->foreignUuid('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('quantity_requested', 18, 4);
            $table->decimal('quantity_ordered', 18, 4)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['purchase_requisition_id', 'material_id'], 'uq_purchase_requisition_item_material');
            $table->index('material_id', 'idx_purchase_requisition_items_material_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_requisition_items');
        Schema::dropIfExists('purchase_requisitions');
    }
};
