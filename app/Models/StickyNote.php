<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'content',
    'color',
    'remind_at',
    'reminder_status',
    'result',
    'pinned_desktop',
    'position_x',
    'position_y',
    'window_width',
    'window_height',
    'completed_at',
])]
class StickyNote extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'remind_at' => 'datetime',
            'completed_at' => 'datetime',
            'pinned_desktop' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDue(): bool
    {
        return in_array($this->reminder_status, ['pending', 'snoozed'], true)
            && $this->remind_at?->isPast() === true;
    }
}
