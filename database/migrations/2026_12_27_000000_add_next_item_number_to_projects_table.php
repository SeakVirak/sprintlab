<?php

use App\Models\BacklogItem;
use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations. */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedInteger('next_item_number')->default(1)->after('key');
        });

        // Backfill next_item_number from existing backlog items so keys never collide.
        foreach (Project::all() as $project) {
            $max = BacklogItem::where('project_id', $project->id)
                ->max('order');
            $project->next_item_number = ($max ?? 0) + 1;
            $project->save();
        }
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('next_item_number');
        });
    }
};
