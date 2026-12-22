<?php

use App\Enums\ProjectStatus;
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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('key', 10)->unique();
            $table->string('name');
            $table->text('objective');
            $table->unsignedSmallInteger('team_size');
            $table->unsignedSmallInteger('duration_weeks');
            $table->boolean('has_external_customer')->default(false);
            $table->boolean('has_contract')->default(false);
            $table->string('criticality', 20);
            $table->string('suggested_profile', 20);
            $table->string('profile', 20);
            $table->string('status', 20)->default(ProjectStatus::Draft->value);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('profile');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
