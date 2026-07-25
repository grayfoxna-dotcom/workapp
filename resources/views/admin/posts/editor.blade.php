@php
    $isEditing = filled($item);
    $selectedCategories = collect(old('category_ids', $item?->categories?->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id);
    $imageValue = old('image', $item?->image);
    $imageUrl = $imageValue
        ? (Str::startsWith($imageValue, ['http://', 'https://', '/']) ? $imageValue : asset('storage/'.$imageValue))
        : null;
@endphp

@extends('layouts.app', [
    'title' => $isEditing ? 'Biên tập bài viết' : 'Bài viết mới',
    'eyebrow' => 'Tòa soạn nội dung',
])

@section('content')
    <form
        method="POST"
        action="{{ $isEditing ? route('posts.update', $item) : route('posts.store') }}"
        class="content-editor article-editor"
        data-content-editor-form
    >
        @csrf
        @if($isEditing) @method('PUT') @endif

        <header class="article-compose-bar">
            <a href="{{ route('posts.index') }}">← <span>Thư viện bài viết</span></a>
            <div class="article-compose-state">
                <i></i>
                <span data-editor-save-state>{{ $isEditing ? 'Lưu lần cuối '.$item->updated_at->format('H:i, d/m/Y') : 'Bản thảo chưa lưu' }}</span>
            </div>
            <div>
                <button class="button article-preview-button" type="button" data-editor-open-preview>Xem bản đọc</button>
                <button class="button article-publish-button" type="submit">{{ $isEditing ? 'Lưu bài viết' : 'Tạo bản thảo' }}</button>
            </div>
        </header>

        <div class="article-compose-layout">
            <main class="article-compose-main">
                <section class="article-writing-sheet">
                    <div class="article-writing-label"><span>EDITORIAL</span><i></i><small>BÀI VIẾT</small></div>
                    <input
                        class="article-headline-input"
                        name="title"
                        maxlength="200"
                        required
                        value="{{ old('title', $item?->title) }}"
                        placeholder="Nhập tiêu đề thu hút người đọc..."
                        data-editor-title
                    >
                    <label class="article-deck-field">
                        <span>Mở bài / Tóm tắt</span>
                        <textarea name="excerpt" rows="3" maxlength="1000" placeholder="Viết đoạn dẫn ngắn gọn, rõ ý và tạo lý do để người đọc tiếp tục...">{{ old('excerpt', $item?->excerpt) }}</textarea>
                    </label>
                    <div class="article-permalink">
                        <span>kbtech.vn/tin-tuc/</span>
                        <input name="slug" maxlength="220" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="{{ old('slug', $item?->slug) }}" placeholder="duong-dan-bai-viet" data-editor-slug>
                    </div>

                    <div class="article-editor-heading">
                        <div>
                            <h2>Nội dung bài</h2>
                            <p>Soạn thảo như Word, chèn ảnh, liên kết, bảng và chỉnh sửa mã HTML.</p>
                        </div>
                        <span class="full-editor-badge">Trình soạn thảo đầy đủ</span>
                    </div>

                    <textarea
                        id="article-content-editor"
                        class="full-content-editor"
                        name="content"
                        required
                        data-tinymce-editor
                        data-editor-kind="article"
                    >{{ old('content', $item?->content) }}</textarea>
                </section>
            </main>

            <aside class="article-compose-sidebar">
                <section class="article-sidebar-card article-publish-card">
                    <header>
                        <div><span>01</span><h3>Xuất bản</h3></div>
                        <i class="state-chip state-{{ old('status', $item?->status ?? 'draft') }}" data-editor-status-label>{{ $statuses[old('status', $item?->status ?? 'draft')] }}</i>
                    </header>
                    <label class="field">
                        <span>Trạng thái bài viết</span>
                        <select name="status" data-editor-status>
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $item?->status ?? 'draft') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span>Thời gian đọc (phút)</span>
                        <input type="number" name="reading_time" min="0" value="{{ old('reading_time', $item?->reading_time) }}" placeholder="Tự tính">
                    </label>
                    <label class="article-visibility-toggle">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item?->is_active ?? true))>
                        <span><b>Hiển thị trên website</b><small>Tắt để ẩn bài viết khỏi người đọc</small></span>
                    </label>
                </section>

                <section class="article-sidebar-card">
                    <header><div><span>02</span><h3>Phân loại</h3></div></header>
                    <div class="article-category-options">
                        @forelse($categories as $category)
                            <label>
                                <input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked($selectedCategories->contains($category->id))>
                                <span>{{ $category->name }}</span>
                            </label>
                        @empty
                            <p>Chưa có danh mục.</p>
                        @endforelse
                    </div>
                </section>

                <section class="article-sidebar-card">
                    <header><div><span>03</span><h3>Ảnh bìa</h3></div></header>
                    <div class="article-cover-preview {{ $imageUrl ? 'has-image' : '' }}" data-editor-image-preview>
                        @if($imageUrl)
                            <img src="{{ $imageUrl }}" alt="">
                        @else
                            <span>16:9</span><small>Ảnh đại diện bài viết</small>
                        @endif
                    </div>
                    <label class="field"><span>Đường dẫn ảnh</span><input name="image" maxlength="500" value="{{ $imageValue }}" placeholder="/uploads/anh-bai-viet.jpg" data-editor-image></label>
                    <label class="field"><span>Văn bản thay thế</span><input name="image_alt" maxlength="255" value="{{ old('image_alt', $item?->image_alt) }}"></label>
                </section>

                <section class="article-sidebar-card article-seo-panel">
                    <header><div><span>04</span><h3>SEO bài viết</h3></div><b>SEARCH</b></header>
                    <div class="seo-search-preview">
                        <small data-seo-url>{{ config('app.url') }}/{{ old('slug', $item?->slug ?: 'duong-dan') }}</small>
                        <strong data-seo-title>{{ old('seo_title', $item?->seo_title ?: $item?->title ?: 'Tiêu đề bài viết') }}</strong>
                        <p data-seo-description>{{ old('meta_description', $item?->meta_description ?: $item?->excerpt ?: 'Mô tả bài viết sẽ hiển thị tại đây.') }}</p>
                    </div>
                    <label class="field"><span>Tiêu đề SEO</span><input name="seo_title" maxlength="255" value="{{ old('seo_title', $item?->seo_title) }}" data-seo-title-input></label>
                    <label class="field"><span>Mô tả SEO</span><textarea name="meta_description" rows="3" maxlength="500" data-seo-description-input>{{ old('meta_description', $item?->meta_description) }}</textarea></label>
                    <label class="field"><span>Từ khóa</span><input name="meta_keywords" maxlength="255" value="{{ old('meta_keywords', $item?->meta_keywords) }}"></label>
                    <details class="article-social-settings">
                        <summary>Thiết lập chia sẻ mạng xã hội</summary>
                        <label class="field"><span>Tiêu đề chia sẻ</span><input name="og_title" maxlength="255" value="{{ old('og_title', $item?->og_title) }}"></label>
                        <label class="field"><span>Mô tả chia sẻ</span><textarea name="og_description" rows="3" maxlength="2000">{{ old('og_description', $item?->og_description) }}</textarea></label>
                        <label class="field"><span>Ảnh chia sẻ</span><input name="og_image" maxlength="500" value="{{ old('og_image', $item?->og_image) }}"></label>
                    </details>
                </section>
            </aside>
        </div>
    </form>

    @if($isEditing)
        <form id="delete-post-form" method="POST" action="{{ route('posts.destroy', $item) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa bài viết này?')">
            @csrf
            @method('DELETE')
        </form>
        <section class="editor-danger-zone article-danger-zone">
            <div><strong>Xóa bài viết</strong><span>Bài viết và liên kết danh mục sẽ bị xóa vĩnh viễn.</span></div>
            <button class="button button-danger-soft" type="submit" form="delete-post-form">Xóa bài viết</button>
        </section>
    @endif
@endsection
