@extends('layouts.app', ['title' => 'Stick note', 'eyebrow' => 'Ghi chú & nhắc việc cá nhân'])

@section('content')
    @php
        $colorLabels = [
            'yellow' => 'Vàng nắng',
            'rose' => 'Hồng san hô',
            'blue' => 'Xanh trời',
            'green' => 'Xanh bạc hà',
            'violet' => 'Tím nhạt',
        ];
        $statusLabels = [
            'pending' => 'Đang chờ',
            'snoozed' => 'Đã hoãn',
            'completed' => 'Hoàn thành',
            'dismissed' => 'Đã bỏ qua',
        ];
    @endphp

    <section class="notes-hero">
        <div>
            <p class="hero-kicker">Bàn ghi chú của riêng bạn</p>
            <h2>Đừng để ý tưởng trôi mất.</h2>
            <p>Ghim ghi chú lên màn hình, đặt giờ nhắc và lưu lại kết quả sau khi hoàn thành.</p>
        </div>
        @can('create', App\Models\StickyNote::class)
            <button class="button button-light" type="button" data-dialog-open="create-note">＋ Viết stick note</button>
        @endcan
        <div class="notes-hero-stats">
            <span><strong>{{ $notes->count() }}</strong> ghi chú</span>
            <span><strong>{{ $pinnedCount }}</strong> đang ghim</span>
            <span class="{{ $dueCount ? 'has-due' : '' }}"><strong>{{ $dueCount }}</strong> đến hạn</span>
        </div>
    </section>

    <div class="page-actions notes-toolbar">
        <div class="desktop-feature">
            <span class="desktop-feature-icon">▣</span>
            <span><strong>Ghim nổi trên Windows</strong><small>Mở AppWork để ghi chú luôn hiện trên màn hình.</small></span>
        </div>
        <form class="filter-bar notes-filter" method="GET">
            <select name="status" onchange="this.form.submit()" aria-label="Lọc trạng thái">
                <option value="">Mọi trạng thái</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @if(request('status'))
                <a class="clear-filter" href="{{ route('sticky-notes.index') }}">Xóa lọc</a>
            @endif
        </form>
    </div>

    <section class="notes-grid">
        @forelse($notes as $note)
            <article class="note-card note-{{ $note->color }} {{ $note->isDue() ? 'note-due' : '' }}">
                <header class="note-card-header">
                    <span class="note-status">
                        @if($note->isDue()) ⏰ Đến giờ
                        @elseif($note->reminder_status === 'completed') ✓ Hoàn thành
                        @elseif($note->reminder_status === 'snoozed') ◷ Đã hoãn
                        @else Ghi chú
                        @endif
                    </span>
                    <span class="note-card-actions">
                        @if($note->pinned_desktop)
                            <span class="pin-badge" title="Đang ghim trên màn hình">● Ghim</span>
                        @endif
                        @can('update', $note)
                            <button class="icon-button" type="button" data-note-edit="{{ $note->id }}" aria-label="Sửa stick note">•••</button>
                        @endcan
                    </span>
                </header>

                <h3>{{ $note->title }}</h3>
                @if($note->content)
                    <p class="note-content">{{ $note->content }}</p>
                @endif

                @if($note->result)
                    <div class="note-result">
                        <span>Kết quả</span>
                        <p>{{ $note->result }}</p>
                    </div>
                @endif

                <footer>
                    <time class="{{ $note->isDue() ? 'due-overdue' : '' }}">
                        @if($note->remind_at)
                            ◷ {{ $note->remind_at->format('H:i · d/m/Y') }}
                        @else
                            Chưa đặt nhắc
                        @endif
                    </time>
                    <span>{{ $note->updated_at->diffForHumans() }}</span>
                </footer>
            </article>
            <script type="application/json" id="note-data-{{ $note->id }}">{!! json_encode([
                'id' => $note->id,
                'title' => $note->title,
                'content' => $note->content,
                'color' => $note->color,
                'remind_at' => $note->remind_at?->format('Y-m-d\TH:i'),
                'reminder_status' => $note->reminder_status,
                'result' => $note->result,
                'pinned_desktop' => $note->pinned_desktop,
                'update_url' => route('sticky-notes.update', $note),
                'delete_url' => route('sticky-notes.destroy', $note),
                'can_delete' => auth()->user()->can('delete', $note),
            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
        @empty
            <div class="notes-empty">
                <span>▧</span>
                <h2>Bàn ghi chú đang trống</h2>
                <p>Tạo stick note đầu tiên, đặt giờ nhắc hoặc ghim nó lên màn hình Windows.</p>
                @can('create', App\Models\StickyNote::class)
                    <button class="button button-primary" type="button" data-dialog-open="create-note">Tạo stick note</button>
                @endcan
            </div>
        @endforelse
    </section>

    @can('create', App\Models\StickyNote::class)
        <dialog class="modal note-modal" id="create-note">
            <form method="POST" action="{{ route('sticky-notes.store') }}">
                @csrf
                <header class="modal-heading">
                    <div><p class="eyebrow">Ghi nhanh điều quan trọng</p><h2>Stick note mới</h2></div>
                    <button type="button" class="modal-close" data-dialog-close>×</button>
                </header>
                @include('sticky-notes.partials.form', ['editing' => false])
                <footer class="modal-actions">
                    <button type="button" class="button button-secondary" data-dialog-close>Hủy</button>
                    <button type="submit" class="button button-primary">Lưu stick note</button>
                </footer>
            </form>
        </dialog>
    @endcan

    <dialog class="modal note-modal" id="edit-note">
        <form method="POST" action="" data-note-edit-form>
            @csrf
            @method('PUT')
            <header class="modal-heading">
                <div><p class="eyebrow">Cập nhật ghi chú</p><h2>Chỉnh sửa stick note</h2></div>
                <button type="button" class="modal-close" data-dialog-close>×</button>
            </header>
            @include('sticky-notes.partials.form', ['editing' => true])
            <footer class="modal-actions modal-actions-split">
                <button type="button" class="button button-danger-soft" data-note-delete>Xóa</button>
                <span>
                    <button type="button" class="button button-secondary" data-dialog-close>Hủy</button>
                    <button type="submit" class="button button-primary">Lưu thay đổi</button>
                </span>
            </footer>
        </form>
        <form method="POST" action="" data-note-delete-form class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </dialog>
@endsection
