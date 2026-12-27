<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'backlog_item_id',
    'user_id',
    'from_status',
    'to_status',
    'started_at',
    'done_at',
    'reopened_count',
])]
class BoardMoveHistory extends Model
{
    use HasFactory;

    protected $casts = [
        'started_at' => 'datetime',
        'done_at' => 'datetime',
        'reopened_count' => 'integer',
    ];

    public $timestamps = true;

    public function backlogItem(): BelongsTo
    {
        return $this->belongsTo(BacklogItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
