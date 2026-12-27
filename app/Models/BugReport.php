<?php

namespace App\Models;

use App\Enums\BugSeverity;
use App\Enums\BugWhereFound;
use Database\Factories\BugReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'title',
    'severity',
    'where_found',
    'steps',
    'expected_result',
    'actual_result',
    'related_item_id',
    'reporter_id',
])]
class BugReport extends Model
{
    /** @use HasFactory<BugReportFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'severity' => BugSeverity::class,
            'where_found' => BugWhereFound::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function relatedItem(): BelongsTo
    {
        return $this->belongsTo(BacklogItem::class, 'related_item_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function isS1(): bool
    {
        return $this->severity === BugSeverity::S1;
    }

    public function isS2(): bool
    {
        return $this->severity === BugSeverity::S2;
    }

    public function isS3OrS4(): bool
    {
        return in_array($this->severity, [BugSeverity::S3, BugSeverity::S4], true);
    }
}
