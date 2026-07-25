<?php

namespace App\Services;

use App\Events\TaskChanged;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class TaskService
{
    public function create(array $data, User $actor): Task
    {
        return DB::transaction(function () use ($data, $actor) {
            $task = Task::create([
                ...Arr::only($data, ['title', 'description', 'status', 'priority', 'due_at', 'assignee_id']),
                'created_by' => $actor->id,
                'completed_at' => $data['status'] === 'done' ? now() : null,
            ]);

            $this->log($task, $actor, 'created', ['title' => $task->title]);
            DB::afterCommit(fn () => $this->broadcast(
                $task->id,
                'created',
                "{$actor->name} đã tạo công việc “{$task->title}”.",
                $actor->id,
            ));

            return $task->load(['assignee', 'creator']);
        });
    }

    public function update(Task $task, array $data, User $actor): Task
    {
        return DB::transaction(function () use ($task, $data, $actor) {
            $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);
            $clientVersion = (int) ($data['lock_version'] ?? $lockedTask->lock_version);

            if ($clientVersion !== $lockedTask->lock_version) {
                throw ValidationException::withMessages([
                    'lock_version' => 'Công việc vừa được người khác cập nhật. Hãy tải lại và thử lại.',
                ]);
            }

            $before = $lockedTask->only(['title', 'status', 'priority', 'due_at', 'assignee_id']);
            $lockedTask->fill(Arr::only($data, [
                'title',
                'description',
                'status',
                'priority',
                'due_at',
                'assignee_id',
            ]));
            $lockedTask->completed_at = $data['status'] === 'done'
                ? ($lockedTask->completed_at ?? now())
                : null;
            $lockedTask->lock_version++;
            $lockedTask->save();

            $this->log($lockedTask, $actor, 'updated', [
                'before' => $before,
                'after' => $lockedTask->only(['title', 'status', 'priority', 'due_at', 'assignee_id']),
            ]);
            DB::afterCommit(fn () => $this->broadcast(
                $lockedTask->id,
                'updated',
                "{$actor->name} đã cập nhật “{$lockedTask->title}”.",
                $actor->id,
            ));

            return $lockedTask->load(['assignee', 'creator']);
        });
    }

    public function delete(Task $task, User $actor): void
    {
        DB::transaction(function () use ($task, $actor) {
            $taskId = $task->id;
            $title = $task->title;

            $this->log($task, $actor, 'deleted', ['title' => $title]);
            $task->delete();

            DB::afterCommit(fn () => $this->broadcast(
                $taskId,
                'deleted',
                "{$actor->name} đã xóa “{$title}”.",
                $actor->id,
            ));
        });
    }

    private function log(Task $task, User $actor, string $action, array $meta): void
    {
        ActivityLog::create([
            'task_id' => $task->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'meta' => $meta,
        ]);
    }

    private function broadcast(int $taskId, string $action, string $message, ?int $actorId): void
    {
        try {
            TaskChanged::dispatch($taskId, $action, $message, $actorId);
        } catch (Throwable $exception) {
            Log::warning('Không thể phát sự kiện real-time; dữ liệu đã được lưu an toàn.', [
                'task_id' => $taskId,
                'action' => $action,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
