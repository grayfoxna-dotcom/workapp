@extends('layouts.app', ['title' => 'Tài chính', 'eyebrow' => 'Thu chi & ngân sách'])

@section('content')
    <section class="finance-summary">
        <article><span>Thu trong kỳ</span><strong class="money-income">＋{{ number_format($income) }} ₫</strong></article>
        <article><span>Chi trong kỳ</span><strong class="money-expense">−{{ number_format($expense) }} ₫</strong></article>
        <article><span>Số dư</span><strong>{{ number_format($income - $expense) }} ₫</strong></article>
    </section>
    <div class="page-actions"><form class="compact-filter" method="GET"><input type="month" name="month" value="{{ $month }}"><button class="button button-secondary">Xem kỳ</button></form>@if($canManage)<button class="button button-primary" data-dialog-open="create-transaction">＋ Thêm giao dịch</button>@endif</div>
    <section class="panel table-panel"><div class="table-wrap"><table class="data-table">
        <thead><tr><th>Ngày</th><th>Loại</th><th>Danh mục</th><th>Nội dung</th><th>Tham chiếu</th><th>Số tiền</th></tr></thead>
        <tbody>@forelse($transactions as $item)<tr><td>{{ $item->transaction_date->format('d/m/Y') }}</td><td><span class="state-chip state-{{ $item->type }}">{{ $item->type === 'income' ? 'Thu' : 'Chi' }}</span></td><td>{{ $item->category }}</td><td>{{ $item->description }}</td><td>{{ $item->reference ?? '—' }}</td><td class="{{ $item->type === 'income' ? 'money-income' : 'money-expense' }}"><strong>{{ $item->type === 'income' ? '+' : '-' }}{{ number_format($item->amount) }} ₫</strong></td></tr>@empty<tr><td colspan="6"><div class="module-empty">Chưa có giao dịch trong kỳ.</div></td></tr>@endforelse</tbody>
    </table></div></section>
    @if($canManage)<dialog class="modal" id="create-transaction"><form method="POST" action="{{ route('finance.store') }}">@csrf
        <header class="modal-heading"><div><p class="eyebrow">Giao dịch mới</p><h2>Ghi nhận thu chi</h2></div><button type="button" class="modal-close" data-dialog-close>×</button></header>
        <div class="form-grid"><label class="field"><span>Loại</span><select name="type"><option value="income">Khoản thu</option><option value="expense">Khoản chi</option></select></label><label class="field"><span>Ngày</span><input type="date" name="transaction_date" value="{{ today()->format('Y-m-d') }}" required></label><label class="field"><span>Danh mục</span><input name="category" maxlength="100" required placeholder="Doanh thu, vận hành..."></label><label class="field"><span>Số tiền</span><input type="number" name="amount" min="1" required></label><label class="field span-full"><span>Nội dung</span><input name="description" maxlength="255" required></label><label class="field span-full"><span>Mã tham chiếu</span><input name="reference" maxlength="100"></label></div>
        <footer class="modal-actions"><button type="button" class="button button-secondary" data-dialog-close>Hủy</button><button class="button button-primary">Lưu giao dịch</button></footer>
    </form></dialog>@endif
@endsection
