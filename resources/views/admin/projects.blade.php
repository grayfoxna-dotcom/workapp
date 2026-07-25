@extends('layouts.app', ['title' => 'Quản lý dự án', 'eyebrow' => 'Danh mục & tiến độ'])

@section('content')
    @php $statuses = ['planning' => 'Lập kế hoạch', 'active' => 'Đang thực hiện', 'on_hold' => 'Tạm dừng', 'completed' => 'Hoàn thành']; @endphp
    <div class="page-actions align-end"><div class="page-intro"><h2>{{ $projects->count() }} dự án</h2><p>Theo dõi ngân sách, tiến độ và người phụ trách.</p></div>@if($canManage)<button class="button button-primary" data-dialog-open="create-project">＋ Tạo dự án</button>@endif</div>
    <section class="project-grid">
        @forelse($projects as $project)
            <article class="project-card">
                <header><span class="project-code">{{ $project->code }}</span><span class="state-chip state-{{ $project->status }}">{{ $statuses[$project->status] }}</span></header>
                <h3>{{ $project->name }}</h3><p>{{ Str::limit($project->description ?: $project->street_address, 130) ?: 'Chưa có mô tả.' }}</p>
                <div class="project-progress"><span><b>{{ $project->progress }}%</b> hoàn thành</span><i><b style="width:{{ $project->progress }}%"></b></i></div>
                <footer><span>♙ {{ $project->manager?->name ?? 'Chưa giao' }}</span><span>{{ number_format($project->total_investment ?: $project->budget) }} ₫</span><time>{{ $project->project_date?->format('d/m/Y') ?? $project->end_date?->format('d/m/Y') ?? 'Không hạn' }}</time></footer>
                @if($canManage)
                    <details class="inline-editor"><summary>Cập nhật dự án</summary>
                        <form method="POST" action="{{ route('projects.update', $project) }}">@csrf @method('PUT')
                            @include('admin.partials.project-form', ['item' => $project])
                            <button class="button button-primary" type="submit">Lưu dự án</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty <div class="module-empty">Chưa có dự án.</div>@endforelse
    </section>
    @if($canManage)
        <dialog class="modal" id="create-project"><form method="POST" action="{{ route('projects.store') }}">@csrf
            <header class="modal-heading"><div><p class="eyebrow">Dự án mới</p><h2>Khởi tạo dự án</h2></div><button type="button" class="modal-close" data-dialog-close>×</button></header>
            @include('admin.partials.project-form', ['item' => null])
            <footer class="modal-actions"><button type="button" class="button button-secondary" data-dialog-close>Hủy</button><button class="button button-primary">Tạo dự án</button></footer>
        </form></dialog>
    @endif
@endsection
