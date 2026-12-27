<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('board_move_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('backlog_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->unsignedInteger('reopened_count')->default(0);
            $table->timestamps();

            $table->index('backlog_item_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('board_move_histories');
    }
};
