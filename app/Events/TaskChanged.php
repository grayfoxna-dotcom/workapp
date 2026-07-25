<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $taskId,
        public readonly string $action,
        public readonly string $message,
        public readonly ?int $actorId,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('work')];
    }

    public function broadcastAs(): string
    {
        return 'task.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'task_id' => $this->taskId,
            'action' => $this->action,
            'message' => $this->message,
            'actor_id' => $this->actorId,
            'occurred_at' => now()->toIso8601String(),
        ];
    }
}
