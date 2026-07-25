@extends('layouts.app', ['title' => 'Trang tĩnh', 'eyebrow' => 'Cấu trúc website'])

@section('content')
    <section class="page-blueprint-hero">
        <div>
            <span class="page-blueprint-symbol">▤</span>
            <div>
                <small>WEBSITE ARCHITECTURE</small>
                <h2>Hệ thống trang tĩnh</h2>
                <p>Quản lý các trang cố định, đường dẫn và khối nội dung cấu thành website KBTECH.</p>
            </div>
        </div>
        @if($canManage)
            <a class="button button-primary" href="{{ route('pages.create') }}">＋ Tạo trang mới</a>
        @endif
    </section>

    <section class="page-structure-stats">
        <article><span>01</span><div><small>Tổng số trang</small><strong>{{ $pages->total() }}</strong></div></article>
        <article><span>02</span><div><small>Đang hiển thị</small><strong>{{ $visibleCount }}</strong></div></article>
        <article><span>03</span><div><small>Khối cấu trúc</small><strong>{{ $totalBlocks }}</strong></div></article>
        <article><span>04</span><div><small>Ẩn đầu trang</small><strong>{{ $hiddenHeaderCount }}</strong></div></article>
    </section>

    <section class="page-manager-panel">
        <header class="page-manager-head">
            <div>
                <small>SƠ ĐỒ TRANG</small>
                <h3>Danh sách trang website</h3>
            </div>
            <form method="GET" action="{{ route('pages.index') }}" class="page-manager-filter">
                <label>
                    <span>⌕</span>
                    <input name="q" value="{{ request('q') }}" placeholder="Tìm tên hoặc đường dẫn trang">
                </label>
                <select name="status" aria-label="Trạng thái">
                    <option value="">Mọi trạng thái</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="visibility" aria-label="Hiển thị">
                    <option value="">Mọi hiển thị</option>
                    <option value="visible" @selected(request('visibility') === 'visible')>Đang hiển thị</option>
                    <option value="hidden" @selected(request('visibility') === 'hidden')>Đang ẩn</option>
                </select>
                <button class="page-filter-submit" type="submit">Lọc</button>
                @if(request()->hasAny(['q', 'status', 'visibility']))
                    <a href="{{ route('pages.index') }}">Đặt lại</a>
                @endif
            </form>
        </header>

        <div class="static-page-grid">
            @forelse($pages as $index => $page)
                <article class="static-page-card {{ $page->is_active ? '' : 'is-hidden' }}">
                    <header>
                        <div class="static-page-number">{{ str_pad((string) ($pages->firstItem() + $index), 2, '0', STR_PAD_LEFT) }}</div>
                        <div class="static-page-state">
                            <span class="state-chip state-{{ $page->status }}">{{ $statuses[$page->status] ?? $page->status }}</span>
                            <i class="{{ $page->is_active ? 'is-visible' : '' }}">{{ $page->is_active ? 'Hiển thị' : 'Đang ẩn' }}</i>
                        </div>
                    </header>
                    <div class="static-page-body">
                        <span class="static-page-icon">▤</span>
                        <h3><a href="{{ route('pages.edit', $page) }}">{{ $page->title }}</a></h3>
                        <code>/{{ $page->slug }}</code>
                    </div>
                    <div class="static-page-specs">
                        <span><small>Khối nội dung</small><strong>{{ $page->blocks_count }}</strong></span>
                        <span><small>Đầu trang</small><strong>{{ $page->is_header_hidden ? 'Ẩn' : 'Hiện' }}</strong></span>
                        <span><small>Cập nhật</small><strong>{{ $page->updated_at->format('d/m/Y') }}</strong></span>
                    </div>
                    <footer>
                        <span>{{ $page->author?->name ?? 'Quản trị' }}</span>
                        @if($canManage)
                            <a href="{{ route('pages.edit', $page) }}">Mở cấu trúc <b>→</b></a>
                        @endif
                    </footer>
                </article>
            @empty
                <div class="page-manager-empty">
                    <span>▤</span>
                    <h3>Chưa có trang tĩnh</h3>
                    <p>Hãy tạo trang đầu tiên hoặc thay đổi điều kiện lọc.</p>
                </div>
            @endforelse
        </div>

        @if($pages->hasPages())
            <div class="pagination">{{ $pages->links() }}</div>
        @endif
    </section>
@endsection
