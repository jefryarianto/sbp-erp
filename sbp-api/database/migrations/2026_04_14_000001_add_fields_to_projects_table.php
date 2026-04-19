<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('code', 50)->unique()->nullable()->after('name');
            $table->string('location', 255)->nullable()->after('code');
            $table->string('city', 100)->nullable()->after('location');
            $table->string('province', 100)->nullable()->after('city');
            $table->date('start_date')->nullable()->after('province');
            $table->date('end_date')->nullable()->after('start_date');
            $table->decimal('contract_value', 15, 2)->default(0)->after('end_date');
            $table->string('owner_name', 255)->nullable()->after('contract_value');
            $table->text('description')->nullable()->after('owner_name');
            $table->enum('status', ['planning', 'active', 'completed', 'on_hold', 'cancelled'])->default('planning')->after('description');
            $table->date('extended_end_date')->nullable()->after('status');
            $table->decimal('progress_planned', 5, 2)->default(0)->after('extended_end_date');
            $table->decimal('progress_actual', 5, 2)->default(0)->after('progress_planned');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'code', 'location', 'city', 'province', 'start_date', 'end_date',
                'contract_value', 'owner_name', 'description', 'status',
                'extended_end_date', 'progress_planned', 'progress_actual',
            ]);
        });
    }
};
