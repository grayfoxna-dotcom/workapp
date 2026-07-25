<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Task::class);

        $query = Task::query()->with(['assignee:id,name', 'creator:id,name']);

        $query
            ->when($request->filled('q'), function ($builder) use ($request) {
                $term = '%'.addcslashes($request->string('q')->trim()->value(), '%_\\').'%';
                $builder->where(function ($nested) use ($term) {
                    $nested->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when($request->filled('priority'), fn ($builder) => $builder->where('priority', $request->string('priority')))
            ->when($request->filled('assignee'), fn ($builder) => $builder->where('assignee_id', $request->integer('assignee')));

        $tasks = $query
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderByRaw('due_at IS NULL, due_at ASC')
            ->latest('updated_at')
            ->limit(250)
            ->get()
            ->groupBy('status');

        return view('tasks.index', [
            'tasks' => $tasks,
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(SaveTaskRequest $request): RedirectResponse
    {
        $this->tasks->create($request->validated(), $request->user());

        return back()->with('success', 'Đã tạo công việc.');
    }

    public function update(SaveTaskRequest $request, Task $task): RedirectResponse
    {
        $this->tasks->update($task, $request->validated(), $request->user());

        return back()->with('success', 'Đã cập nhật công việc.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);
        $this->tasks->delete($task, $request->user());

        return back()->with('success', 'Đã xóa công việc.');
    }
}
