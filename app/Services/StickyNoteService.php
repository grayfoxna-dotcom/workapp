<?php

namespace App\Services;

use App\Events\StickyNoteChanged;
use App\Models\StickyNote;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class StickyNoteService
{
    public function create(array $data, User $user): StickyNote
    {
        return DB::transaction(function () use ($data, $user) {
            $note = StickyNote::create([
                ...Arr::only($data, ['title', 'content', 'color', 'remind_at', 'result', 'pinned_desktop']),
                'user_id' => $user->id,
                'reminder_status' => 'pending',
            ]);

            DB::afterCommit(fn () => $this->broadcast($note, 'created'));

            return $note;
        });
    }

    public function update(StickyNote $note, array $data): StickyNote
    {
        return DB::transaction(function () use ($note, $data) {
            $oldRemindAt = $note->remind_at?->toIso8601String();
            $newStatus = $data['reminder_status'] ?? $note->reminder_status;

            $note->fill(Arr::only($data, [
                'title',
                'content',
                'color',
                'remind_at',
                'result',
                'pinned_desktop',
            ]));

            if ($oldRemindAt !== $note->remind_at?->toIso8601String() && $note->remind_at) {
                $newStatus = 'pending';
            }

            $note->reminder_status = $newStatus;
            $note->completed_at = $newStatus === 'completed' ? ($note->completed_at ?? now()) : null;
            $note->save();

            DB::afterCommit(fn () => $this->broadcast($note, 'updated'));

            return $note;
        });
    }

    public function delete(StickyNote $note): void
    {
        DB::transaction(function () use ($note) {
            $userId = $note->user_id;
            $noteId = $note->id;
            $note->delete();

            DB::afterCommit(fn () => $this->broadcastById($userId, $noteId, 'deleted'));
        });
    }

    public function performAction(StickyNote $note, string $action, array $data = []): StickyNote
    {
        return DB::transaction(function () use ($note, $action, $data) {
            match ($action) {
                'complete' => $note->forceFill([
                    'reminder_status' => 'completed',
                    'result' => $data['result'] ?? $note->result,
                    'completed_at' => now(),
                ]),
                'snooze' => $note->forceFill([
                    'reminder_status' => 'snoozed',
                    'remind_at' => now()->addMinutes((int) ($data['minutes'] ?? 10)),
                    'completed_at' => null,
                ]),
                'dismiss' => $note->forceFill(['reminder_status' => 'dismissed']),
                'unpin' => $note->forceFill(['pinned_desktop' => false]),
                'position' => $note->forceFill(Arr::only($data, [
                    'position_x',
                    'position_y',
                    'window_width',
                    'window_height',
                ])),
                default => null,
            };

            $note->save();
            DB::afterCommit(fn () => $this->broadcast($note, $action));

            return $note;
        });
    }

    private function broadcast(StickyNote $note, string $action): void
    {
        $this->broadcastById($note->user_id, $note->id, $action);
    }

    private function broadcastById(int $userId, int $noteId, string $action): void
    {
        try {
            StickyNoteChanged::dispatch($userId, $noteId, $action);
        } catch (Throwable $exception) {
            Log::warning('Không thể phát sự kiện sticky note real-time.', [
                'note_id' => $noteId,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
