<?php

namespace App\Services;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\UserRole;
use App\Models\BacklogItem;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;
use App\Notifications\BugS1Notification;
use App\Notifications\BugS2Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BugReportService
{
    public function report(Project $project, array $data, User $reporter): BugReport
    {
        return DB::transaction(function () use ($project, $data, $reporter) {
            $bug = BugReport::create([
                'project_id' => $project->id,
                'title' => $data['title'],
                'severity' => $data['severity'],
                'where_found' => $data['where_found'],
                'steps' => $data['steps'],
                'expected_result' => $data['expected_result'],
                'actual_result' => $data['actual_result'],
                'related_item_id' => $data['related_item_id'] ?? null,
                'reporter_id' => $reporter->id,
            ]);

            $this->routeBySeverity($bug, $project, $reporter);

            return $bug->fresh();
        });
    }

    /**
     * Route the report by severity:
     *  S1 -> add to the active sprint, notify PM, PO and the related item's developer.
     *  S2 -> flag for PM and PO ("plan within 1 working day").
     *  S3/S4 -> top of the backlog, label "Needs triage".
     */
    private function routeBySeverity(BugReport $bug, Project $project, User $reporter): void
    {
        $severity = $bug->severity;

        if ($severity->goesToActiveSprint()) {
            $this->routeS1($bug, $project, $reporter);

            return;
        }

        if ($severity->requiresPmPoFlag()) {
            $this->routeS2($bug, $project);

            return;
        }

        $this->routeS3OrS4($bug, $project, $reporter);
    }

    private function routeS1(BugReport $bug, Project $project, User $reporter): void
    {
        $activeSprint = $project->activeSprint();

        if (! $activeSprint) {
            throw ValidationException::withMessages([
                'severity' => 'S1 bugs require an active sprint on this project.',
            ]);
        }

        $item = $this->createBacklogItemFromBug($bug, $project, ItemPriority::High, false, $reporter);

        $activeSprint->items()->attach($item->id, ['order' => $activeSprint->items->count()]);

        $this->notifyS1($bug, $project);
    }

    private function routeS2(BugReport $bug, Project $project): void
    {
        // S2 is flagged for PM and PO ("plan within 1 working day"); no backlog item is created.
        $this->notifyS2($bug, $project);
    }

    private function routeS3OrS4(BugReport $bug, Project $project, User $reporter): void
    {
        $this->createBacklogItemFromBug($bug, $project, ItemPriority::Low, true, $reporter);

        // S3/S4 are not notified; they are labeled "Needs triage" and placed at the backlog top.
    }

    private function createBacklogItemFromBug(
        BugReport $bug,
        Project $project,
        ItemPriority $priority,
        bool $needsTriage = false,
        ?User $reporter = null,
    ): BacklogItem {
        $suggested = app(BacklogItemService::class)->suggestKey($project);

        $order = $needsTriage
            ? (BacklogItem::query()->forProject($project)->min('order') ?? 0) - 1
            : $suggested['order'];

        $title = $needsTriage ? '[Needs triage] '.$bug->title : $bug->title;

        $description = implode("\n\n", array_filter([
            'Steps: '.$bug->steps,
            'Expected: '.$bug->expected_result,
            'Actual: '.$bug->actual_result,
            'Source: '.$bug->where_found->label(),
        ]));

        return BacklogItem::query()->create([
            'project_id' => $project->id,
            'key' => $suggested['key'],
            'type' => ItemType::Bug->value,
            'title' => $title,
            'description' => $description,
            'acceptance_criteria' => null,
            'story_points' => null,
            'priority' => $priority,
            'status' => ItemStatus::Todo->value,
            'assignee_id' => null,
            'parent_id' => null,
            'order' => $order,
            'created_by' => $reporter?->id,
        ]);
    }

    private function notifyS1(BugReport $bug, Project $project): void
    {
        $recipients = $this->pmPoMembers($project);

        if ($relatedItem = $bug->relatedItem) {
            if ($developer = $relatedItem->assignee) {
                $recipients = $recipients->push($developer)->unique('id');
            }
        }

        foreach ($recipients as $user) {
            $user->notify(new BugS1Notification($bug));
        }
    }

    private function notifyS2(BugReport $bug, Project $project): void
    {
        foreach ($this->pmPoMembers($project) as $user) {
            $user->notify(new BugS2Notification($bug));
        }
    }

    /** Members of the project with role PM or Product Owner. */
    private function pmPoMembers(Project $project): Collection
    {
        return $project->members()
            ->whereIn('role', [UserRole::PM->value, UserRole::ProductOwner->value])
            ->get();
    }
}
