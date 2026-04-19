<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('document_number', 50)->unique();
            $table->foreignUuid('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->foreignUuid('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignUuid('received_by')->constrained('users')->restrictOnDelete();
            $table->date('receipt_date');
            $table->enum('status', ['draft', 'received', 'cancelled'])->default('draft');
            $table->timestamp('received_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status'], 'idx_goods_receipts_project_status');
            $table->index(['purchase_order_id', 'status'], 'idx_goods_receipts_po_status');
            $table->index('received_by', 'idx_goods_receipts_received_by');
        });

        Schema::create('goods_receipt_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('goods_receipt_id')->constrained('goods_receipts')->cascadeOnDelete();
            $table->foreignUuid('purchase_order_item_id')->constrained('purchase_order_items')->restrictOnDelete();
            $table->foreignUuid('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('quantity_received', 18, 4);
            $table->string('unit', 20);
            $table->enum('condition', ['good', 'damaged', 'partial'])->default('good');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['goods_receipt_id', 'material_id'], 'idx_goods_receipt_items_receipt_material');
            $table->index('purchase_order_item_id', 'idx_goods_receipt_items_po_item');
            $table->index('material_id', 'idx_goods_receipt_items_material');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_items');
        Schema::dropIfExists('goods_receipts');
    }
};
