<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('projects.view'), 403);

        return view('admin.projects', [
            'projects' => Project::query()->with('manager:id,name')->latest()->get(),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canManage' => $request->user()->hasPermission('projects.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('projects.manage'), 403);
        $project = Project::create($this->validated($request));
        $this->audit->log($request, 'project.created', $project, ['name' => $project->name]);

        return back()->with('success', 'Đã tạo dự án.');
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('projects.manage'), 403);
        $project->update($this->validated($request, $project));
        $this->audit->log($request, 'project.updated', $project);

        return back()->with('success', 'Đã cập nhật dự án.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('projects.manage'), 403);
        $this->audit->log($request, 'project.deleted', $project, ['name' => $project->name]);
        $project->delete();

        return back()->with('success', 'Đã xóa dự án.');
    }

    private function validated(Request $request, ?Project $project = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('projects')->ignore($project)],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', 'string', 'max:500'],
            'duration' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['planning', 'active', 'on_hold', 'completed'])],
            'is_approved' => ['nullable', 'boolean'],
            'progress' => ['required', 'integer', 'between:0,100'],
            'project_group' => ['nullable', 'string', 'max:50'],
            'construction_type' => ['nullable', 'string', 'max:255'],
            'construction_level' => ['nullable', 'string', 'max:255'],
            'investment_type' => ['nullable', 'string', 'max:255'],
            'province_id' => ['nullable', 'string', 'max:50'],
            'ward_id' => ['nullable', 'string', 'max:50'],
            'street_address' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'total_investment' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'disbursed_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'project_date' => ['nullable', 'date'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ]);

        $data['is_approved'] = $request->boolean('is_approved');
        $data['total_investment'] = $data['total_investment'] ?? $data['budget'] ?? 0;
        $data['budget'] = $data['budget'] ?? $data['total_investment'];

        return $data;
    }
}
