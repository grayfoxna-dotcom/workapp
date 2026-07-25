@extends('layouts.app', ['title' => 'Bài viết', 'eyebrow' => 'Trung tâm xuất bản'])

@section('content')
    <section class="article-hub-hero">
        <div class="article-hub-copy">
            <span class="article-hub-kicker">KBTECH Editorial Desk</span>
            <h2>Kho nội dung truyền thông</h2>
            <p>Quản lý bài viết theo quy trình biên tập, từ bản nháp đến nội dung đã xuất bản.</p>
            @if($canManage)
                <a class="button article-create-button" href="{{ route('posts.create') }}">✦ Viết bài mới</a>
            @endif
        </div>
        <div class="article-hub-stats">
            <article>
                <small>Tổng bài viết</small>
                <strong>{{ $posts->total() }}</strong>
                <span>Trong thư viện</span>
            </article>
            <article>
                <small>Đã xuất bản</small>
                <strong>{{ $statusCounts['published'] ?? 0 }}</strong>
                <span>Sẵn sàng phục vụ</span>
            </article>
            <article>
                <small>Trong tháng</small>
                <strong>{{ $publishedThisMonth }}</strong>
                <span>Bài mới lên sóng</span>
            </article>
        </div>
    </section>

    <section class="article-workbench">
        <header class="article-workbench-head">
            <div>
                <span>THƯ VIỆN</span>
                <h3>Tất cả bài viết</h3>
            </div>
            <div class="article-status-tabs" aria-label="Trạng thái bài viết">
                <a href="{{ route('posts.index') }}" class="{{ request('status') ? '' : 'is-active' }}">Tất cả <b>{{ $posts->total() }}</b></a>
                @foreach($statuses as $value => $label)
                    <a href="{{ route('posts.index', ['status' => $value]) }}" class="{{ request('status') === $value ? 'is-active' : '' }}">
                        {{ $label }} <b>{{ $statusCounts[$value] ?? 0 }}</b>
                    </a>
                @endforeach
            </div>
        </header>

        <form method="GET" action="{{ route('posts.index') }}" class="article-filter-bar">
            <label class="article-search">
                <span aria-hidden="true">⌕</span>
                <input name="q" value="{{ request('q') }}" placeholder="Tìm tiêu đề, đường dẫn hoặc nội dung tóm tắt">
            </label>
            <label>
                <span>Trạng thái</span>
                <select name="status">
                    <option value="">Mọi trạng thái</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Danh mục</span>
                <select name="category">
                    <option value="">Mọi danh mục</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button button-secondary" type="submit">Áp dụng</button>
            @if(request()->hasAny(['q', 'status', 'category']))
                <a class="article-filter-clear" href="{{ route('posts.index') }}">Xóa lọc</a>
            @endif
        </form>

        <div class="article-newsroom-grid">
            @forelse($posts as $post)
                @php
                    $imageUrl = $post->image
                        ? (Str::startsWith($post->image, ['http://', 'https://', '/']) ? $post->image : asset('storage/'.$post->image))
                        : null;
                @endphp
                <article class="article-news-card">
                    <a class="article-news-cover {{ $imageUrl ? 'has-image' : '' }}" href="{{ route('posts.edit', $post) }}">
                        @if($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $post->image_alt ?: $post->title }}" loading="lazy">
                        @else
                            <span>KB</span>
                        @endif
                        <i class="state-chip state-{{ $post->status }}">{{ $statuses[$post->status] ?? $post->status }}</i>
                    </a>
                    <div class="article-news-body">
                        <div class="article-news-taxonomy">
                            @forelse($post->categories as $category)
                                <span>{{ $category->name }}</span>
                            @empty
                                <span>Chưa phân loại</span>
                            @endforelse
                        </div>
                        <h3><a href="{{ route('posts.edit', $post) }}">{{ $post->title }}</a></h3>
                        <p>{{ Str::limit(strip_tags($post->excerpt ?: $post->content), 115) ?: 'Chưa có nội dung tóm tắt.' }}</p>
                        <div class="article-news-meta">
                            <span>{{ $post->author?->name ?? 'Quản trị' }}</span>
                            <i></i>
                            <span>{{ $post->reading_time ?: max(1, (int) ceil(str_word_count(strip_tags($post->content)) / 220)) }} phút đọc</span>
                            <i></i>
                            <time>{{ $post->updated_at->format('d/m/Y') }}</time>
                        </div>
                    </div>
                    <footer>
                        <code>/{{ $post->slug }}</code>
                        @if($canManage)
                            <a href="{{ route('posts.edit', $post) }}">Biên tập <span>↗</span></a>
                        @endif
                    </footer>
                </article>
            @empty
                <div class="article-empty">
                    <span>✦</span>
                    <h3>Chưa có bài viết phù hợp</h3>
                    <p>Thử thay đổi bộ lọc hoặc bắt đầu một bài viết mới.</p>
                </div>
            @endforelse
        </div>

        @if($posts->hasPages())
            <div class="pagination">{{ $posts->links() }}</div>
        @endif
    </section>
@endsection
