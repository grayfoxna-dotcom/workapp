@extends('layouts.app', ['title' => 'Đề xuất', 'eyebrow' => 'Sáng kiến & cải tiến'])

@section('content')
    @php
        $statuses = ['new' => 'Mới', 'reviewing' => 'Đang xem xét', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối'];
        $categories = ['process' => 'Quy trình', 'product' => 'Sản phẩm', 'cost' => 'Chi phí', 'workplace' => 'Môi trường làm việc', 'other' => 'Khác'];
    @endphp
    <div class="page-actions align-end">
        <div class="page-intro"><h2>Ý tưởng cải tiến</h2><p>Gửi sáng kiến và theo dõi toàn bộ quá trình phản hồi.</p></div>
        @if(auth()->user()->hasPermission('proposals.submit'))
            <button class="button button-primary" type="button" data-dialog-open="create-proposal">＋ Gửi đề xuất</button>
        @endif
    </div>

    <form class="compact-filter" method="GET">
        <select name="status" onchange="this.form.submit()">
            <option value="">Mọi trạng thái</option>
            @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
        </select>
    </form>

    <section class="record-grid">
        @forelse($proposals as $proposal)
            <article class="record-card">
                <header>
                    <span class="state-chip state-{{ $proposal->status }}">{{ $statuses[$proposal->status] }}</span>
                    <span class="priority priority-{{ $proposal->priority }}">{{ ['low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao'][$proposal->priority] }}</span>
                </header>
                <h3>{{ $proposal->title }}</h3>
                <p>{{ Str::limit($proposal->description, 180) }}</p>
                <div class="record-meta"><span>{{ $categories[$proposal->category] }}</span><span>{{ $proposal->creator->name }}</span><time>{{ $proposal->created_at->format('d/m/Y') }}</time></div>
                @if($proposal->review_note)<div class="review-note"><strong>Phản hồi</strong><p>{{ $proposal->review_note }}</p></div>@endif
                @if($canManage)
                    <details class="inline-editor">
                        <summary>Xử lý đề xuất</summary>
                        <form method="POST" action="{{ route('proposals.update', $proposal) }}">
                            @csrf @method('PUT')
                            <select name="status">@foreach($statuses as $value => $label)<option value="{{ $value }}" @selected($proposal->status === $value)>{{ $label }}</option>@endforeach</select>
                            <textarea name="review_note" rows="3" placeholder="Ý kiến phản hồi...">{{ $proposal->review_note }}</textarea>
                            <button class="button button-primary" type="submit">Lưu phản hồi</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <div class="module-empty">Chưa có đề xuất nào.</div>
        @endforelse
    </section>
    <div class="pagination">{{ $proposals->links() }}</div>

    <dialog class="modal" id="create-proposal">
        <form method="POST" action="{{ route('proposals.store') }}">
            @csrf
            <header class="modal-heading"><div><p class="eyebrow">Sáng kiến mới</p><h2>Gửi đề xuất</h2></div><button type="button" class="modal-close" data-dialog-close>×</button></header>
            <div class="form-grid">
                <label class="field span-full"><span>Tiêu đề <b>*</b></span><input name="title" maxlength="200" required></label>
                <label class="field span-full"><span>Nội dung <b>*</b></span><textarea name="description" rows="6" maxlength="10000" required></textarea></label>
                <label class="field"><span>Nhóm đề xuất</span><select name="category">@foreach($categories as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                <label class="field"><span>Mức ưu tiên</span><select name="priority"><option value="low">Thấp</option><option value="normal" selected>Bình thường</option><option value="high">Cao</option></select></label>
            </div>
            <footer class="modal-actions"><button type="button" class="button button-secondary" data-dialog-close>Hủy</button><button class="button button-primary" type="submit">Gửi đề xuất</button></footer>
        </form>
    </dialog>
@endsection
