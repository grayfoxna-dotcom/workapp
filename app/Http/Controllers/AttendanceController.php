<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('attendance.view'), 403);

        $month = $request->date('month', 'Y-m')?->format('Y-m') ?? now()->format('Y-m');
        $start = now()->createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $canManage = $request->user()->hasPermission('attendance.manage');

        $records = Attendance::query()
            ->with('user:id,name')
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->when(! $canManage, fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest('work_date')
            ->latest('check_in_at')
            ->get();

        return view('admin.attendance', [
            'records' => $records,
            'today' => Attendance::query()
                ->where('user_id', $request->user()->id)
                ->whereDate('work_date', today())
                ->first(),
            'users' => $canManage ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'canManage' => $canManage,
            'month' => $month,
        ]);
    }

    public function clock(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('attendance.clock'), 403);

        $action = $request->validate(['action' => ['required', Rule::in(['check_in', 'check_out'])]])['action'];
        $record = Attendance::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'work_date' => today()->toDateString(),
        ]);

        if ($action === 'check_in' && ! $record->check_in_at) {
            $workStart = SystemSetting::value('work_start_time', '08:00');
            $lateAfter = today()->setTimeFromTimeString($workStart)->addMinutes(15);
            $record->update([
                'check_in_at' => now(),
                'status' => now()->greaterThan($lateAfter) ? 'late' : 'on_time',
            ]);
        }

        if ($action === 'check_out' && $record->check_in_at && ! $record->check_out_at) {
            $record->update(['check_out_at' => now()]);
        }

        $this->audit->log($request, "attendance.{$action}", $record);

        return back()->with('success', $action === 'check_in' ? 'Đã ghi nhận giờ vào.' : 'Đã ghi nhận giờ ra.');
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('attendance.manage'), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['on_time', 'late', 'leave', 'absent'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $attendance->update([...$data, 'approved_by' => $request->user()->id]);
        $this->audit->log($request, 'attendance.updated', $attendance, $data);

        return back()->with('success', 'Đã cập nhật chấm công.');
    }
}
