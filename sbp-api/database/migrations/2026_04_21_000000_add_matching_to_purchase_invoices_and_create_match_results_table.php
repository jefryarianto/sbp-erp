<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->string('matching_status', 20)->default('pending')->after('status');
            $table->timestamp('matched_at')->nullable()->after('matching_status');
            $table->foreignUuid('mismatch_approved_by')->nullable()->after('matched_at')->constrained('users')->nullOnDelete();
            $table->timestamp('mismatch_approved_at')->nullable()->after('mismatch_approved_by');
            $table->text('mismatch_reason')->nullable()->after('mismatch_approved_at');
            $table->foreignUuid('mismatch_rejected_by')->nullable()->after('mismatch_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('mismatch_rejected_at')->nullable()->after('mismatch_rejected_by');
            $table->text('mismatch_reject_reason')->nullable()->after('mismatch_rejected_at');

            $table->index(['project_id', 'matching_status'], 'idx_purchase_invoices_project_matching_status');
        });

        Schema::create('purchase_invoice_match_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('purchase_invoice_id')->constrained('purchase_invoices')->cascadeOnDelete();
            $table->foreignUuid('purchase_invoice_item_id')->nullable()->constrained('purchase_invoice_items')->nullOnDelete();
            $table->uuid('evaluation_batch_id');
            $table->foreignUuid('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('ordered_qty', 18, 4)->default(0);
            $table->decimal('received_qty', 18, 4)->default(0);
            $table->decimal('invoiced_qty', 18, 4)->default(0);
            $table->decimal('qty_variance', 18, 4)->default(0);
            $table->decimal('ordered_price', 18, 2)->default(0);
            $table->decimal('invoiced_price', 18, 2)->default(0);
            $table->decimal('price_variance', 18, 2)->default(0);
            $table->decimal('tolerance_qty', 18, 4)->default(0);
            $table->decimal('tolerance_price', 18, 2)->default(0);
            $table->string('status_item', 20);
            $table->string('reason_code', 50)->nullable();
            $table->text('reason_note')->nullable();
            $table->timestamp('evaluated_at');
            $table->timestamps();

            $table->index(['purchase_invoice_id', 'evaluated_at'], 'idx_invoice_match_results_invoice_evaluated');
            $table->index(['purchase_invoice_id', 'evaluation_batch_id'], 'idx_invoice_match_results_invoice_batch');
            $table->index(['status_item'], 'idx_invoice_match_results_status_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_invoice_match_results');

        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropIndex('idx_purchase_invoices_project_matching_status');
            $table->dropConstrainedForeignId('mismatch_approved_by');
            $table->dropConstrainedForeignId('mismatch_rejected_by');
            $table->dropColumn([
                'matching_status',
                'matched_at',
                'mismatch_approved_at',
                'mismatch_reason',
                'mismatch_rejected_at',
                'mismatch_reject_reason',
            ]);
        });
    }
};
