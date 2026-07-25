@extends('layouts.app', ['title' => 'Tổng quan'])

@section('content')
    @php
        $statusMeta = [
            'todo' => ['label' => 'Cần làm', 'tone' => 'blue', 'icon' => '○'],
            'progress' => ['label' => 'Đang làm', 'tone' => 'amber', 'icon' => '◐'],
            'review' => ['label' => 'Chờ duyệt', 'tone' => 'violet', 'icon' => '◇'],
            'done' => ['label' => 'Hoàn thành', 'tone' => 'green', 'icon' => '✓'],
        ];
        $total = collect($counts)->sum();
        $done = (int) ($counts['done'] ?? 0);
        $completion = $total > 0 ? round($done / $total * 100) : 0;
    @endphp

    <section class="hero-panel">
        <div>
            <p class="hero-kicker">Nhịp làm việc hôm nay</p>
            <h2>Xin chào, {{ Str::before(auth()->user()->name, ' ') }}.</h2>
            <p>Có <strong>{{ ($counts['progress'] ?? 0) + ($counts['review'] ?? 0) }}</strong> công việc đang được xử lý và <strong>{{ $overdueCount }}</strong> công việc trễ hạn.</p>
        </div>
        @can('create', App\Models\Task::class)
            <a class="button button-light" href="{{ route('tasks.index', ['create' => 1]) }}">＋ Tạo công việc</a>
        @endcan
    </section>

    <section class="admin-modules">
        <header class="section-heading">
            <div><p class="eyebrow">Trung tâm điều hành</p><h2>Các phân hệ quản trị</h2></div>
            <span>Hiển thị theo quyền của tài khoản</span>
        </header>
        <div class="module-grid">
            @php
                $modules = [
                    ['permission' => 'proposals.view', 'route' => 'proposals.index', 'icon' => '◇', 'name' => 'Đề xuất', 'copy' => 'Tiếp nhận và phê duyệt sáng kiến', 'stat' => ($adminStats['proposals'] ?? 0).' chờ xử lý', 'tone' => 'amber'],
                    ['permission' => 'tasks.view', 'route' => 'tasks.index', 'icon' => '✓', 'name' => 'Công việc', 'copy' => 'Theo dõi tiến độ theo Kanban', 'stat' => $total.' công việc', 'tone' => 'blue'],
                    ['permission' => 'attendance.view', 'route' => 'attendance.index', 'icon' => '◷', 'name' => 'Chấm công', 'copy' => 'Điểm danh và quản lý ngày công', 'stat' => ($adminStats['attendance'] ?? 0).' hôm nay', 'tone' => 'green'],
                    ['permission' => 'projects.view', 'route' => 'projects.index', 'icon' => '▦', 'name' => 'Dự án', 'copy' => 'Ngân sách, tiến độ và người phụ trách', 'stat' => ($adminStats['projects'] ?? 0).' đang chạy', 'tone' => 'violet'],
                    ['permission' => 'notes.view', 'route' => 'sticky-notes.index', 'icon' => '▧', 'name' => 'Stick note', 'copy' => 'Ghim nổi và nhắc việc trên Windows', 'stat' => 'Nhắc real-time', 'tone' => 'amber'],
                    ['permission' => 'posts.view', 'route' => 'posts.index', 'icon' => '≡', 'name' => 'Bài viết', 'copy' => 'Quản lý nội dung nội bộ', 'stat' => ($adminStats['posts'] ?? 0).' đã đăng', 'tone' => 'blue'],
                    ['permission' => 'finance.view', 'route' => 'finance.index', 'icon' => '₫', 'name' => 'Tài chính', 'copy' => 'Quản lý thu chi và số dư', 'stat' => number_format($adminStats['finance'] ?? 0).' ₫', 'tone' => 'amber'],
                    ['permission' => 'reports.view', 'route' => 'reports.index', 'icon' => '↧', 'name' => 'Báo cáo', 'copy' => 'Tổng hợp và xuất dữ liệu CSV', 'stat' => '4 loại báo cáo', 'tone' => 'violet'],
                    ['permission' => 'hr.view', 'route' => 'hr.index', 'icon' => '♙', 'name' => 'Nhân sự', 'copy' => 'Hồ sơ, phòng ban và chức danh', 'stat' => $activeUserCount.' nhân sự', 'tone' => 'green'],
                    ['permission' => 'roles.manage', 'route' => 'roles.index', 'icon' => '⌘', 'name' => 'Phân quyền', 'copy' => 'Vai trò và quyền truy cập', 'stat' => 'Theo vai trò', 'tone' => 'blue'],
                    ['permission' => 'system.manage', 'route' => 'system.index', 'icon' => '⚙', 'name' => 'Hệ thống', 'copy' => 'Cấu hình và nhật ký kiểm toán', 'stat' => 'Hoạt động', 'tone' => 'violet'],
                ];
            @endphp
            @foreach($modules as $module)
                @if(auth()->user()->hasPermission($module['permission']))
                    <a class="module-card module-{{ $module['tone'] }}" href="{{ route($module['route']) }}">
                        <span class="module-icon">{{ $module['icon'] }}</span>
                        <span class="module-copy"><strong>{{ $module['name'] }}</strong><small>{{ $module['copy'] }}</small></span>
                        <span class="module-stat">{{ $module['stat'] }}</span>
                        <b>→</b>
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    <section class="metric-grid">
        @foreach($statusMeta as $key => $meta)
            <article class="metric-card tone-{{ $meta['tone'] }}">
                <div class="metric-icon">{{ $meta['icon'] }}</div>
                <div>
                    <span>{{ $meta['label'] }}</span>
                    <strong>{{ $counts[$key] ?? 0 }}</strong>
                </div>
                <small>{{ $total ? round(($counts[$key] ?? 0) / $total * 100) : 0 }}% tổng việc</small>
            </article>
        @endforeach
    </section>

    <section class="dashboard-grid">
        <article class="panel span-2">
            <header class="panel-heading">
                <div>
                    <p class="eyebrow">Tiến độ chung</p>
                    <h2>Công việc gần đây</h2>
                </div>
                <a class="text-link" href="{{ route('tasks.index') }}">Xem tất cả →</a>
            </header>

            <div class="progress-overview">
                <div class="progress-copy">
                    <strong>{{ $completion }}%</strong>
                    <span>đã hoàn thành</span>
                </div>
                <div class="progress-track"><i style="width: {{ $completion }}%"></i></div>
                <span class="progress-count">{{ $done }}/{{ $total }}</span>
            </div>

            <div class="task-list">
                @forelse($recentTasks as $task)
                    <a class="task-row" href="{{ route('tasks.index', ['q' => $task->title]) }}">
                        <span class="status-orb status-{{ $task->status }}"></span>
                        <span class="task-row-copy">
                            <strong>{{ $task->title }}</strong>
                            <small>{{ $task->assignee?->name ?? 'Chưa giao' }}</small>
                        </span>
                        <span class="priority priority-{{ $task->priority }}">{{ [
                            'low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao', 'urgent' => 'Khẩn'
                        ][$task->priority] }}</span>
                        <time>{{ $task->due_at?->format('d/m') ?? '—' }}</time>
                    </a>
                @empty
                    <div class="empty-state"><span>✓</span><p>Chưa có công việc. Hãy tạo việc đầu tiên.</p></div>
                @endforelse
            </div>
        </article>

        <aside class="panel">
            <header class="panel-heading">
                <div><p class="eyebrow">Theo thời gian thực</p><h2>Hoạt động</h2></div>
                <span class="live-label"><i></i> Live</span>
            </header>
            <div class="activity-list">
                @forelse($activities as $activity)
                    <div class="activity-item">
                        <span class="avatar avatar-small">{{ mb_strtoupper(mb_substr($activity->actor?->name ?? 'H', 0, 1)) }}</span>
                        <div>
                            <p><strong>{{ $activity->actor?->name ?? 'Hệ thống' }}</strong>
                                {{ ['created' => 'đã tạo', 'updated' => 'đã cập nhật', 'deleted' => 'đã xóa'][$activity->action] ?? $activity->action }}
                                @if($activity->task)<b>{{ $activity->task->title }}</b>@endif
                            </p>
                            <time>{{ $activity->created_at->diffForHumans() }}</time>
                        </div>
                    </div>
                @empty
                    <div class="empty-state compact"><p>Chưa có hoạt động.</p></div>
                @endforelse
            </div>
            <div class="mini-stat">
                <div><span>Thành viên hoạt động</span><strong>{{ $activeUserCount }}</strong></div>
                <div><span>Việc trễ hạn</span><strong class="{{ $overdueCount ? 'text-danger' : '' }}">{{ $overdueCount }}</strong></div>
            </div>
        </aside>
    </section>
@endsection
