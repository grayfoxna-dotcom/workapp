@php
    $isEditing = filled($item);
    $imageValue = old('image', $item?->image);
    $imageUrl = $imageValue
        ? (Str::startsWith($imageValue, ['http://', 'https://', '/']) ? $imageValue : asset('storage/'.$imageValue))
        : null;
@endphp

@extends('layouts.app', [
    'title' => $isEditing ? 'Thiết kế trang tĩnh' : 'Trang tĩnh mới',
    'eyebrow' => 'Page Studio',
])

@section('content')
    <form
        method="POST"
        action="{{ $isEditing ? route('pages.update', $item) : route('pages.store') }}"
        class="content-editor page-studio"
        data-content-editor-form
    >
        @csrf
        @if($isEditing) @method('PUT') @endif

        <header class="page-studio-command">
            <a href="{{ route('pages.index') }}">← Danh sách trang</a>
            <div>
                <span class="page-studio-save-state" data-editor-save-state>{{ $isEditing ? 'Đã lưu '.$item->updated_at->format('H:i, d/m/Y') : 'Trang mới chưa lưu' }}</span>
                <button class="button button-secondary" type="button" data-editor-open-preview>Xem nội dung</button>
                <button class="button button-primary" type="submit">{{ $isEditing ? 'Lưu cấu trúc' : 'Tạo trang' }}</button>
            </div>
        </header>

        <section class="page-studio-identity">
            <div class="page-studio-id-icon">▤</div>
            <div class="page-studio-title-group">
                <span>PAGE IDENTITY</span>
                <input
                    name="title"
                    maxlength="200"
                    required
                    value="{{ old('title', $item?->title) }}"
                    placeholder="Tên trang tĩnh"
                    data-editor-title
                >
                <div class="page-studio-path">
                    <span>{{ config('app.url') }}/</span>
                    <input name="slug" maxlength="220" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="{{ old('slug', $item?->slug) }}" placeholder="duong-dan-trang" data-editor-slug>
                </div>
            </div>
            <div class="page-studio-identity-state">
                <small>Trạng thái hiện tại</small>
                <span class="state-chip state-{{ old('status', $item?->status ?? 'draft') }}" data-editor-status-label>{{ $statuses[old('status', $item?->status ?? 'draft')] }}</span>
            </div>
        </section>

        <div class="page-studio-layout">
            <main class="page-studio-workspace">
                <nav class="page-structure-map" aria-label="Cấu trúc trang">
                    <span><i>01</i><b>Thông tin trang</b><small>Tiêu đề và mô tả</small></span>
                    <span><i>02</i><b>Nội dung chính</b><small>HTML của trang</small></span>
                    <span><i>03</i><b>Khối kế thừa</b><small>{{ $item?->blocks?->count() ?? 0 }} khối website cũ</small></span>
                    <span><i>04</i><b>Tìm kiếm</b><small>SEO và chia sẻ</small></span>
                </nav>

                <section class="page-canvas-section">
                    <header><span>01</span><div><h2>Thông tin đầu trang</h2><p>Nội dung giới thiệu ngắn dùng cho trang và kết quả tìm kiếm.</p></div></header>
                    <label>
                        <span>Mô tả trang</span>
                        <textarea name="excerpt" rows="4" maxlength="1000" placeholder="Mô tả mục đích và nội dung chính của trang...">{{ old('excerpt', $item?->excerpt) }}</textarea>
                    </label>
                </section>

                <section class="page-canvas-section page-content-canvas">
                    <header>
                        <span>02</span>
                        <div><h2>Nội dung chính</h2><p>Soạn thảo đầy đủ, chèn ảnh, liên kết, bảng hoặc chỉnh sửa mã HTML.</p></div>
                        <span class="full-editor-badge">WYSIWYG</span>
                    </header>
                    <textarea
                        id="page-content-editor"
                        class="full-content-editor"
                        name="content"
                        required
                        data-tinymce-editor
                        data-editor-kind="page"
                    >{{ old('content', $item?->content) }}</textarea>
                </section>

                <section class="page-canvas-section legacy-page-structure">
                    <header><span>03</span><div><h2>Khối nội dung kế thừa</h2><p>Cấu trúc được chuyển từ website cũ và tiếp tục bảo toàn trong cơ sở dữ liệu.</p></div></header>
                    @if($item?->blocks?->isNotEmpty())
                        <div class="legacy-page-blocks">
                            @foreach($item->blocks as $block)
                                <article>
                                    <i>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</i>
                                    <div><strong>{{ $block->title ?: Str::headline($block->type) }}</strong><small>{{ Str::headline($block->type) }}</small></div>
                                    <span class="{{ $block->is_active ? 'is-active' : '' }}">{{ $block->is_active ? 'Hoạt động' : 'Đang tắt' }}</span>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="legacy-page-empty"><span>◇</span><p>Trang mới chưa có khối nội dung kế thừa.</p></div>
                    @endif
                </section>
            </main>

            <aside class="page-studio-sidebar">
                <section class="page-setting-card">
                    <header><span>A</span><div><h3>Thiết lập trang</h3><small>Khả năng hiển thị</small></div></header>
                    <label class="field">
                        <span>Trạng thái nội dung</span>
                        <select name="status" data-editor-status>
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $item?->status ?? 'draft') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="page-setting-toggles">
                        <label>
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item?->is_active ?? true))>
                            <span><b>Hiển thị trang</b><small>Cho phép truy cập trên website</small></span>
                        </label>
                        <label>
                            <input type="hidden" name="is_header_hidden" value="0">
                            <input type="checkbox" name="is_header_hidden" value="1" @checked(old('is_header_hidden', $item?->is_header_hidden ?? false))>
                            <span><b>Ẩn đầu trang mặc định</b><small>Dành cho trang có hero riêng</small></span>
                        </label>
                    </div>
                </section>

                <section class="page-setting-card">
                    <header><span>B</span><div><h3>Ảnh đại diện trang</h3><small>Ảnh chia sẻ mặc định</small></div></header>
                    <div class="page-image-preview {{ $imageUrl ? 'has-image' : '' }}" data-editor-image-preview>
                        @if($imageUrl)
                            <img src="{{ $imageUrl }}" alt="">
                        @else
                            <span>▧</span><small>Chưa có ảnh</small>
                        @endif
                    </div>
                    <label class="field"><span>Đường dẫn ảnh</span><input name="image" maxlength="500" value="{{ $imageValue }}" placeholder="/uploads/anh-trang.jpg" data-editor-image></label>
                    <label class="field"><span>Mô tả ảnh</span><input name="image_alt" maxlength="255" value="{{ old('image_alt', $item?->image_alt) }}"></label>
                </section>

                <section class="page-setting-card page-search-settings">
                    <header><span>C</span><div><h3>Tìm kiếm & chia sẻ</h3><small>Metadata của trang</small></div></header>
                    <div class="seo-search-preview">
                        <small data-seo-url>{{ config('app.url') }}/{{ old('slug', $item?->slug ?: 'duong-dan') }}</small>
                        <strong data-seo-title>{{ old('seo_title', $item?->seo_title ?: $item?->title ?: 'Tên trang tĩnh') }}</strong>
                        <p data-seo-description>{{ old('meta_description', $item?->meta_description ?: $item?->excerpt ?: 'Mô tả trang sẽ hiển thị tại đây.') }}</p>
                    </div>
                    <label class="field"><span>Tiêu đề SEO</span><input name="seo_title" maxlength="255" value="{{ old('seo_title', $item?->seo_title) }}" data-seo-title-input></label>
                    <label class="field"><span>Mô tả SEO</span><textarea name="meta_description" rows="3" maxlength="500" data-seo-description-input>{{ old('meta_description', $item?->meta_description) }}</textarea></label>
                    <label class="field"><span>Từ khóa</span><input name="meta_keywords" maxlength="255" value="{{ old('meta_keywords', $item?->meta_keywords) }}"></label>
                    <details>
                        <summary>Open Graph</summary>
                        <label class="field"><span>Tiêu đề chia sẻ</span><input name="og_title" maxlength="255" value="{{ old('og_title', $item?->og_title) }}"></label>
                        <label class="field"><span>Mô tả chia sẻ</span><textarea name="og_description" rows="3" maxlength="2000">{{ old('og_description', $item?->og_description) }}</textarea></label>
                        <label class="field"><span>Ảnh chia sẻ</span><input name="og_image" maxlength="500" value="{{ old('og_image', $item?->og_image) }}"></label>
                    </details>
                </section>
            </aside>
        </div>
    </form>

    @if($isEditing)
        <form id="delete-page-form" method="POST" action="{{ route('pages.destroy', $item) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa trang tĩnh này?')">
            @csrf
            @method('DELETE')
        </form>
        <section class="editor-danger-zone page-danger-zone">
            <div><strong>Xóa trang tĩnh</strong><span>Trang và toàn bộ khối nội dung liên quan sẽ bị xóa vĩnh viễn.</span></div>
            <button class="button button-danger-soft" type="submit" form="delete-page-form">Xóa trang</button>
        </section>
    @endif
@endsection
