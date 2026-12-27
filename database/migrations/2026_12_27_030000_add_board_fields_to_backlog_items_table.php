<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('backlog_items', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('status');
            $table->timestamp('done_at')->nullable()->after('started_at');
            $table->unsignedInteger('reopened_count')->default(0)->after('done_at');
            $table->text('blocked_reason')->nullable()->after('reopened_count');
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete()->after('blocked_reason');
            $table->timestamp('blocked_at')->nullable()->after('blocked_by');
            $table->index('blocked_by');
        });
    }

    public function down(): void
    {
        Schema::table('backlog_items', function (Blueprint $table) {
            $table->dropIndex(['blocked_by']);
            $table->dropColumn([
                'started_at',
                'done_at',
                'reopened_count',
                'blocked_reason',
                'blocked_by',
                'blocked_at',
            ]);
        });
    }
};
