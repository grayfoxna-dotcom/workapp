@extends('layouts.app', ['title' => 'Xuất báo cáo', 'eyebrow' => 'Tổng hợp dữ liệu'])

@section('content')
    <section class="report-hero"><div><p class="hero-kicker">Trung tâm báo cáo</p><h2>Dữ liệu sẵn sàng để xuất.</h2><p>Các báo cáo sử dụng định dạng CSV UTF-8, tương thích Excel và giữ nguyên tiếng Việt.</p></div><span class="report-mark">↧</span></section>
    <section class="report-stat-grid">
        <article><span>Công việc hoàn thành</span><strong>{{ $completedTasks }}/{{ $taskCount }}</strong><small>{{ $taskCount ? round($completedTasks / $taskCount * 100) : 0 }}%</small></article>
        <article><span>Dự án đang chạy</span><strong>{{ $activeProjects }}</strong><small>dự án</small></article>
        <article><span>Lượt chấm công tháng</span><strong>{{ $attendanceCount }}</strong><small>bản ghi</small></article>
        <article><span>Số dư tài chính</span><strong>{{ number_format($income - $expense) }}</strong><small>VND</small></article>
    </section>
    <section class="export-grid">
        @php $exports = [
            ['type' => 'tasks', 'icon' => '✓', 'name' => 'Công việc', 'copy' => 'Trạng thái, ưu tiên, người thực hiện và thời hạn'],
            ['type' => 'attendance', 'icon' => '◷', 'name' => 'Chấm công', 'copy' => 'Ngày công, giờ vào/ra và trạng thái chuyên cần'],
            ['type' => 'projects', 'icon' => '▦', 'name' => 'Dự án', 'copy' => 'Tiến độ, ngân sách và quản lý dự án'],
            ['type' => 'finance', 'icon' => '₫', 'name' => 'Tài chính', 'copy' => 'Toàn bộ giao dịch thu chi và mã tham chiếu'],
        ]; @endphp
        @foreach($exports as $export)
            <article class="export-card"><span>{{ $export['icon'] }}</span><div><h3>Báo cáo {{ $export['name'] }}</h3><p>{{ $export['copy'] }}</p></div>
                @if(auth()->user()->hasPermission('reports.export'))<a class="button button-secondary" href="{{ route('reports.export', $export['type']) }}">Tải CSV ↓</a>@endif
            </article>
        @endforeach
    </section>
@endsection
