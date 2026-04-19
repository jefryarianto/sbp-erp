<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_team', function (Blueprint $table): void {
            $table->uuid('project_id');
            $table->uuid('team_id');
            $table->string('role')->default('member');
            $table->timestamps();

            $table->primary(['project_id', 'team_id']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('team_id')->references('id')->on('teams')->cascadeOnDelete();
            $table->index('team_id');
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_team');
    }
};
