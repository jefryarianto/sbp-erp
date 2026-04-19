<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('document_number', 50)->unique();
            $table->foreignUuid('purchase_requisition_id')->constrained('purchase_requisitions')->restrictOnDelete();
            $table->foreignUuid('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignUuid('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignUuid('ordered_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'issued', 'partially_received', 'received', 'cancelled'])->default('draft');
            $table->date('order_date');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status'], 'idx_purchase_orders_project_status');
            $table->index(['vendor_id', 'status'], 'idx_purchase_orders_vendor_status');
            $table->index('purchase_requisition_id', 'idx_purchase_orders_requisition_id');
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignUuid('purchase_requisition_item_id')->constrained('purchase_requisition_items')->restrictOnDelete();
            $table->foreignUuid('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('quantity_ordered', 18, 4);
            $table->decimal('quantity_received', 18, 4)->default(0);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('line_total', 18, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['purchase_order_id', 'material_id'], 'idx_purchase_order_items_parent_material');
            $table->index('purchase_requisition_item_id', 'idx_purchase_order_items_requisition_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
