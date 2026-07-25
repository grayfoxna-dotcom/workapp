@extends('layouts.app', ['title' => 'Công việc', 'eyebrow' => 'Quản lý luồng công việc'])

@section('content')
    @php
        $columns = [
            'todo' => ['label' => 'Cần làm', 'dot' => 'blue'],
            'progress' => ['label' => 'Đang làm', 'dot' => 'amber'],
            'review' => ['label' => 'Chờ duyệt', 'dot' => 'violet'],
            'done' => ['label' => 'Hoàn thành', 'dot' => 'green'],
        ];
        $priorityLabels = ['low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao', 'urgent' => 'Khẩn'];
    @endphp

    <div class="page-actions">
        <form class="filter-bar" method="GET" action="{{ route('tasks.index') }}">
            <label class="search-field">
                <span>⌕</span>
                <input name="q" value="{{ request('q') }}" placeholder="Tìm công việc..." aria-label="Tìm công việc">
            </label>
            <select name="priority" aria-label="Lọc mức ưu tiên">
                <option value="">Mọi ưu tiên</option>
                @foreach($priorityLabels as $value => $label)
                    <option value="{{ $value }}" @selected(request('priority') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="assignee" aria-label="Lọc người thực hiện">
                <option value="">Mọi thành viên</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" @selected((string) request('assignee') === (string) $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
            <button class="button button-secondary" type="submit">Lọc</button>
            @if(request()->hasAny(['q', 'priority', 'assignee']))
                <a class="clear-filter" href="{{ route('tasks.index') }}">Xóa lọc</a>
            @endif
        </form>

        @can('create', App\Models\Task::class)
            <button class="button button-primary" type="button" data-dialog-open="create-task">＋ Tạo công việc</button>
        @endcan
    </div>

    <div class="kanban">
        @foreach($columns as $status => $column)
            <section class="kanban-column">
                <header class="kanban-heading">
                    <span><i class="column-dot dot-{{ $column['dot'] }}"></i>{{ $column['label'] }}</span>
                    <b>{{ ($tasks[$status] ?? collect())->count() }}</b>
                </header>
                <div class="kanban-stack">
                    @forelse($tasks[$status] ?? [] as $task)
                        <article class="task-card {{ $task->isOverdue() ? 'is-overdue' : '' }}">
                            <div class="task-card-top">
                                <span class="priority priority-{{ $task->priority }}">{{ $priorityLabels[$task->priority] }}</span>
                                @can('update', $task)
                                    <button class="icon-button" type="button" data-task-edit="{{ $task->id }}" aria-label="Sửa công việc">•••</button>
                                @endcan
                            </div>
                            <h3>{{ $task->title }}</h3>
                            @if($task->description)
                                <p>{{ Str::limit($task->description, 105) }}</p>
                            @endif
                            <footer>
                                <span class="assignee-chip">
                                    <i class="avatar avatar-tiny">{{ mb_strtoupper(mb_substr($task->assignee?->name ?? '?', 0, 1)) }}</i>
                                    {{ $task->assignee?->name ?? 'Chưa giao' }}
                                </span>
                                <time class="{{ $task->isOverdue() ? 'due-overdue' : '' }}">
                                    {{ $task->isOverdue() ? '⚠ ' : '◷ ' }}{{ $task->due_at?->format('d/m/Y') ?? 'Không hạn' }}
                                </time>
                            </footer>
                        </article>
                        <script type="application/json" id="task-data-{{ $task->id }}">{!! json_encode([
                            'id' => $task->id,
                            'title' => $task->title,
                            'description' => $task->description,
                            'status' => $task->status,
                            'priority' => $task->priority,
                            'due_at' => $task->due_at?->format('Y-m-d\TH:i'),
                            'assignee_id' => $task->assignee_id,
                            'lock_version' => $task->lock_version,
                            'update_url' => route('tasks.update', $task),
                            'delete_url' => route('tasks.destroy', $task),
                            'can_delete' => auth()->user()->can('delete', $task),
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
                    @empty
                        <div class="kanban-empty">Thả lỏng một chút — chưa có việc.</div>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    @can('create', App\Models\Task::class)
        <dialog class="modal" id="create-task">
            <form method="POST" action="{{ route('tasks.store') }}">
                @csrf
                <header class="modal-heading">
                    <div><p class="eyebrow">Công việc mới</p><h2>Tạo công việc</h2></div>
                    <button type="button" class="modal-close" data-dialog-close aria-label="Đóng">×</button>
                </header>
                @include('tasks.partials.form', ['prefix' => 'create', 'task' => null])
                <footer class="modal-actions">
                    <button type="button" class="button button-secondary" data-dialog-close>Hủy</button>
                    <button type="submit" class="button button-primary">Tạo công việc</button>
                </footer>
            </form>
        </dialog>
    @endcan

    <dialog class="modal" id="edit-task">
        <form method="POST" action="" data-task-edit-form>
            @csrf
            @method('PUT')
            <header class="modal-heading">
                <div><p class="eyebrow">Chi tiết công việc</p><h2>Chỉnh sửa</h2></div>
                <button type="button" class="modal-close" data-dialog-close aria-label="Đóng">×</button>
            </header>
            @include('tasks.partials.form', ['prefix' => 'edit', 'task' => null])
            <footer class="modal-actions modal-actions-split">
                <button type="button" class="button button-danger-soft" data-task-delete>Xóa</button>
                <span>
                    <button type="button" class="button button-secondary" data-dialog-close>Hủy</button>
                    <button type="submit" class="button button-primary">Lưu thay đổi</button>
                </span>
            </footer>
        </form>
        <form method="POST" action="" data-task-delete-form class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </dialog>
@endsection
