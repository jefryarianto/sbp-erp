<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_payables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('document_number', 50)->unique();
            $table->uuid('purchase_invoice_id');
            $table->uuid('vendor_id');
            $table->uuid('project_id');
            $table->decimal('original_amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('outstanding_amount', 15, 2);
            $table->enum('status', ['open', 'partially_paid', 'paid', 'void'])->default('open');
            $table->date('due_date');
            $table->dateTime('posted_at')->nullable();
            $table->dateTime('voided_at')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by');
            $table->timestamps();

            $table->foreign('purchase_invoice_id')->references('id')->on('purchase_invoices')->onDelete('restrict');
            $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('restrict');
            $table->foreign('project_id')->references('id')->on('projects')->onDelete('restrict');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');

            $table->index('vendor_id');
            $table->index('project_id');
            $table->index('status');
            $table->index('due_date');
            $table->index(['project_id', 'vendor_id']);
            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_payables');
    }
};