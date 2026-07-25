<?php

namespace App\Http\Controllers;

use App\Models\StickyNote;
use App\Services\StickyNoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DesktopStickyNoteController extends Controller
{
    public function __construct(private readonly StickyNoteService $notes) {}

    public function feed(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('notes.view'), 403);

        $notes = StickyNote::query()
            ->whereBelongsTo($request->user())
            ->where(function ($query) {
                $query->where('pinned_desktop', true)
                    ->orWhere(function ($due) {
                        $due->whereIn('reminder_status', ['pending', 'snoozed'])
                            ->whereNotNull('remind_at')
                            ->where('remind_at', '<=', now());
                    });
            })
            ->get();

        return response()->json([
            'pinned' => $notes->where('pinned_desktop', true)->map(fn (StickyNote $note) => $this->payload($note))->values(),
            'due' => $notes->filter->isDue()->map(fn (StickyNote $note) => $this->payload($note))->values(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function action(Request $request, StickyNote $stickyNote): JsonResponse
    {
        $this->authorize('update', $stickyNote);

        $data = $request->validate([
            'action' => ['required', Rule::in(['complete', 'snooze', 'dismiss', 'unpin', 'position'])],
            'minutes' => ['nullable', 'integer', Rule::in([5, 10, 30, 60, 120, 1440])],
            'result' => ['nullable', 'string', 'max:10000'],
            'position_x' => ['nullable', 'integer', 'between:-10000,10000'],
            'position_y' => ['nullable', 'integer', 'between:-10000,10000'],
            'window_width' => ['nullable', 'integer', 'between:260,700'],
            'window_height' => ['nullable', 'integer', 'between:190,700'],
        ]);

        $note = $this->notes->performAction($stickyNote, $data['action'], $data);

        return response()->json(['data' => $this->payload($note)]);
    }

    private function payload(StickyNote $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'content' => $note->content,
            'color' => $note->color,
            'remind_at' => $note->remind_at?->toIso8601String(),
            'remind_at_label' => $note->remind_at?->format('H:i · d/m/Y'),
            'reminder_status' => $note->reminder_status,
            'result' => $note->result,
            'pinned_desktop' => $note->pinned_desktop,
            'position_x' => $note->position_x,
            'position_y' => $note->position_y,
            'window_width' => $note->window_width,
            'window_height' => $note->window_height,
        ];
    }
}
