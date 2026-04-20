<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_payable_ledger_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_payable_id');
            $table->enum('movement_type', ['created', 'payment', 'adjustment', 'void']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('reference_type', 100);
            $table->uuid('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by');
            $table->timestamps();

            $table->foreign('account_payable_id')->references('id')->on('account_payables')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');

            $table->index('account_payable_id');
            $table->index('movement_type');
            $table->index('created_at');
            $table->index(['account_payable_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_payable_ledger_movements');
    }
};