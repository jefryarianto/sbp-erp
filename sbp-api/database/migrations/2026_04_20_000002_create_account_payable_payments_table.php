<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_payable_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_payable_id');
            $table->string('document_number', 50);
            $table->date('payment_date');
            $table->decimal('payment_amount', 15, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'cheque', 'credit_note']);
            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by');
            $table->timestamps();

            $table->foreign('account_payable_id')->references('id')->on('account_payables')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');

            $table->index('account_payable_id');
            $table->index('payment_date');
            $table->index('document_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_payable_payments');
    }
};
