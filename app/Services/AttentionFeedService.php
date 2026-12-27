<?php

namespace App\Services;

use App\Enums\BugSeverity;
use App\Enums\ItemStatus;
use App\Models\BacklogItem;
use App\Models\BugReport;
use App\Models\Project;
use Illuminate\Support\Collection;

class AttentionFeedService
{
    /**
     * Build the attention feed for a project: a list of warnings that need
     * the team's attention.
     *
     * - Blocked cards blocked for more than 3 working days.
     * - Board columns over their WIP limit.
     * - Open S1 bugs.
     *
     * @return Collection<int, array{type: string, title: string, message: string, url: string, ...}>
     */
    public function feedForProject(Project $project): Collection
    {
        $warnings = collect();

        $warnings = $warnings->merge($this->blockedCardWarnings($project));
        $warnings = $warnings->merge($this->wipExceededWarnings($project));
        $warnings = $warnings->merge($this->openS1BugWarnings($project));

        return $warnings->values();
    }

    /** Warnings for cards blocked for more than 3 working days. */
    private function blockedCardWarnings(Project $project): Collection
    {
        $warnings = collect();

        foreach (BacklogItem::query()
            ->forProject($project)
            ->blocked()
            ->with('creator')
            ->get() as $item) {

            if ($item->daysBlockedInWorkingDays() <= 3) {
                continue;
            }

            $warnings->push([
                'type' => 'blocked',
                'title' => 'Card blocked for over 3 working days',
                'message' => "{$item->key} {$item->title} has been blocked for {$item->daysBlockedInWorkingDays()} working days: {$item->blocked_reason}",
                'url' => route('projects.board', $project),
                'item' => $item,
                'severity' => 'high',
            ]);
        }

        return $warnings;
    }

    /** Warnings for board columns over their WIP limit. */
    private function wipExceededWarnings(Project $project): Collection
    {
        $warnings = collect();

        foreach (ItemStatus::cases() as $status) {
            if (! app(BoardService::class)->isColumnOverLimit($project, $status->value)) {
                continue;
            }

            $limit = $project->wipLimit($status->value);
            $count = BacklogItem::query()
                ->forProject($project)
                ->inStatus($status->value)
                ->count();

            $warnings->push([
                'type' => 'wip_exceeded',
                'title' => "WIP limit exceeded: {$status->label()}",
                'message' => "{$count} items in {$status->label()} exceeds the limit of {$limit}.",
                'url' => route('projects.board', $project),
                'status' => $status->value,
                'severity' => 'medium',
            ]);
        }

        return $warnings;
    }

    /** Warnings for open S1 bugs. */
    private function openS1BugWarnings(Project $project): Collection
    {
        $warnings = collect();

        foreach (BugReport::query()
            ->where('project_id', $project->id)
            ->where('severity', BugSeverity::S1)
            ->with('reporter')
            ->get() as $bug) {

            $warnings->push([
                'type' => 'open_s1_bug',
                'title' => 'Open S1 bug',
                'message' => "S1 bug '{$bug->title}' is open and needs immediate attention.",
                'url' => route('projects.bug_reports.show', [$project, $bug]),
                'bug' => $bug,
                'severity' => 'critical',
            ]);
        }

        return $warnings;
    }
}
