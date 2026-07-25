<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('reports.view'), 403);

        return view('admin.reports', [
            'taskCount' => Task::query()->count(),
            'completedTasks' => Task::query()->where('status', 'done')->count(),
            'activeProjects' => Project::query()->where('status', 'active')->count(),
            'attendanceCount' => Attendance::query()->whereMonth('work_date', now()->month)->count(),
            'income' => FinancialTransaction::query()->where('type', 'income')->sum('amount'),
            'expense' => FinancialTransaction::query()->where('type', 'expense')->sum('amount'),
        ]);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        abort_unless($request->user()->hasPermission('reports.export'), 403);
        validator(['type' => $type], ['type' => [Rule::in(['tasks', 'attendance', 'projects', 'finance'])]])->validate();

        [$headers, $rows] = $this->reportData($type);
        $filename = "appwork-{$type}-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers);
            foreach ($rows as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function reportData(string $type): array
    {
        return match ($type) {
            'tasks' => [
                ['ID', 'Công việc', 'Trạng thái', 'Ưu tiên', 'Người thực hiện', 'Hạn'],
                Task::query()->with('assignee:id,name')->get()->map(fn ($item) => [
                    $item->id, $item->title, $item->status, $item->priority,
                    $item->assignee?->name, $item->due_at?->format('d/m/Y H:i'),
                ]),
            ],
            'attendance' => [
                ['Ngày', 'Nhân viên', 'Giờ vào', 'Giờ ra', 'Trạng thái', 'Ghi chú'],
                Attendance::query()->with('user:id,name')->latest('work_date')->get()->map(fn ($item) => [
                    $item->work_date->format('d/m/Y'), $item->user->name,
                    $item->check_in_at?->format('H:i'), $item->check_out_at?->format('H:i'),
                    $item->status, $item->note,
                ]),
            ],
            'projects' => [
                ['Mã', 'Dự án', 'Trạng thái', 'Tiến độ', 'Ngân sách', 'Quản lý'],
                Project::query()->with('manager:id,name')->get()->map(fn ($item) => [
                    $item->code, $item->name, $item->status, "{$item->progress}%",
                    $item->budget, $item->manager?->name,
                ]),
            ],
            'finance' => [
                ['Ngày', 'Loại', 'Danh mục', 'Nội dung', 'Số tiền', 'Tham chiếu'],
                FinancialTransaction::query()->latest('transaction_date')->get()->map(fn ($item) => [
                    $item->transaction_date->format('d/m/Y'), $item->type, $item->category,
                    $item->description, $item->amount, $item->reference,
                ]),
            ],
            default => [[], new Collection],
        };
    }
}
