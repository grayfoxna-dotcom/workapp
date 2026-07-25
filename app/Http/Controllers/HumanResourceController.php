<?php

namespace App\Http\Controllers;

use App\Models\EmployeeProfile;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HumanResourceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('hr.view'), 403);

        return view('admin.hr', [
            'users' => User::query()->with(['role', 'employeeProfile.manager:id,name'])->orderBy('name')->get(),
            'managers' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canManage' => $request->user()->hasPermission('hr.manage'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('hr.manage'), 403);

        $profile = $user->employeeProfile;
        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', Rule::unique('employee_profiles')->ignore($profile)],
            'department' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'hire_date' => ['nullable', 'date'],
            'salary' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'manager_id' => ['nullable', 'exists:users,id', Rule::notIn([$user->id])],
            'address' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
        ]);

        $profile = EmployeeProfile::query()->updateOrCreate(['user_id' => $user->id], $data);
        $this->audit->log($request, 'employee.updated', $profile, ['employee' => $user->name]);

        return back()->with('success', 'Đã cập nhật hồ sơ nhân sự.');
    }
}
