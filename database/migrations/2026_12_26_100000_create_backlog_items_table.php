<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations. */
    public function up(): void
    {
        Schema::create('backlog_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('key', 20);
            $table->string('type', 20);
            $table->string('title', 200);
            $table->text('description');
            $table->text('acceptance_criteria')->nullable();
            $table->unsignedSmallInteger('story_points')->nullable();
            $table->string('priority', 20);
            $table->string('status', 20)->default('todo');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('backlog_items')->nullOnDelete();
            $table->unsignedInteger('order')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'key']);
            $table->index('project_id');
            $table->index('status');
            $table->index('parent_id');
            $table->index('assignee_id');
            $table->index('order');
        });
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        Schema::dropIfExists('backlog_items');
    }
};
