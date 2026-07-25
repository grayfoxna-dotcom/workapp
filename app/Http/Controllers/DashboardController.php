<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\FinancialTransaction;
use App\Models\Post;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Task;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $this->authorize('viewAny', Task::class);

        $counts = Task::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', [
            'counts' => $counts,
            'overdueCount' => Task::query()
                ->where('status', '!=', 'done')
                ->where('due_at', '<', now())
                ->count(),
            'activeUserCount' => User::query()->where('is_active', true)->count(),
            'recentTasks' => Task::query()
                ->with('assignee:id,name')
                ->latest('updated_at')
                ->limit(8)
                ->get(),
            'activities' => ActivityLog::query()
                ->with(['actor:id,name', 'task:id,title'])
                ->latest()
                ->limit(8)
                ->get(),
            'adminStats' => [
                'proposals' => Proposal::query()->whereIn('status', ['new', 'reviewing'])->count(),
                'projects' => Project::query()->where('status', 'active')->count(),
                'attendance' => Attendance::query()->whereDate('work_date', today())->count(),
                'posts' => Post::query()->where('status', 'published')->count(),
                'finance' => FinancialTransaction::query()
                    ->whereMonth('transaction_date', now()->month)
                    ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) AS balance")
                    ->value('balance') ?? 0,
            ],
        ]);
    }
}
