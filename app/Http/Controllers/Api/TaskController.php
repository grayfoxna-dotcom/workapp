<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveTaskRequest;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Task::class);

        $tasks = Task::query()
            ->with(['assignee:id,name', 'creator:id,name'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest('updated_at')
            ->limit(250)
            ->get();

        return response()->json(['data' => $tasks]);
    }

    public function store(SaveTaskRequest $request): JsonResponse
    {
        $task = $this->tasks->create($request->validated(), $request->user());

        return response()->json(['data' => $task], 201);
    }

    public function update(SaveTaskRequest $request, Task $task): JsonResponse
    {
        return response()->json([
            'data' => $this->tasks->update($task, $request->validated(), $request->user()),
        ]);
    }

    public function destroy(Request $request, Task $task): JsonResponse
    {
        $this->authorize('delete', $task);
        $this->tasks->delete($task, $request->user());

        return response()->json([], 204);
    }
}
