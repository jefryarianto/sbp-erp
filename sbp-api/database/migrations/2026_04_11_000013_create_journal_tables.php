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
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('journal_code', 20)->unique();
            $table->date('journal_date');
            $table->text('description')->nullable();
            $table->string('reference_type', 50)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->enum('source', ['auto', 'manual']);
            $table->boolean('posted')->default(false);
            $table->unsignedTinyInteger('fiscal_month');
            $table->unsignedSmallInteger('fiscal_year');
            $table->timestamps();

            $table->index(['journal_date', 'source']);
            $table->index(['reference_type', 'reference_id']);
            $table->unique(['reference_type', 'reference_id', 'source'], 'journal_entries_reference_source_unique');
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignUuid('coa_id')->constrained('coa')->restrictOnDelete();
            $table->decimal('dr_amount', 16, 2)->default(0);
            $table->decimal('cr_amount', 16, 2)->default(0);
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->uuid('quarry_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('journal_entry_id');
            $table->index('coa_id');
            $table->index('project_id');
            $table->index('quarry_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
    }
};
