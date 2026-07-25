@extends('layouts.app', ['title' => 'Điểm danh chấm công', 'eyebrow' => 'Thời gian làm việc'])

@section('content')
    @php $statusLabels = ['on_time' => 'Đúng giờ', 'late' => 'Đi muộn', 'leave' => 'Nghỉ phép', 'absent' => 'Vắng']; @endphp
    <section class="attendance-hero">
        <div><p class="eyebrow">Hôm nay · {{ now()->format('d/m/Y') }}</p><h2 id="live-clock">{{ now()->format('H:i:s') }}</h2><p>{{ $today?->check_in_at ? 'Đã vào lúc '.$today->check_in_at->format('H:i') : 'Bạn chưa điểm danh vào ca.' }}</p></div>
        @if(auth()->user()->hasPermission('attendance.clock'))
            <form method="POST" action="{{ route('attendance.clock') }}">
                @csrf
                @if(!$today?->check_in_at)<button class="button button-light" name="action" value="check_in">Điểm danh vào</button>
                @elseif(!$today?->check_out_at)<button class="button button-light" name="action" value="check_out">Ghi nhận giờ ra</button>
                @else<span class="attendance-done">✓ Đã hoàn tất ngày công</span>@endif
            </form>
        @endif
    </section>

    <div class="page-actions">
        <div class="page-intro"><h2>Bảng công {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('m/Y') }}</h2><p>{{ $records->count() }} bản ghi trong kỳ.</p></div>
        <form class="compact-filter" method="GET"><input type="month" name="month" value="{{ $month }}"><button class="button button-secondary">Xem kỳ</button></form>
    </div>

    <section class="panel table-panel">
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Ngày</th><th>Nhân viên</th><th>Giờ vào</th><th>Giờ ra</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
            <tbody>
            @forelse($records as $record)
                <tr>
                    <td>{{ $record->work_date->format('d/m/Y') }}</td><td><strong>{{ $record->user->name }}</strong></td>
                    <td>{{ $record->check_in_at?->format('H:i:s') ?? '—' }}</td><td>{{ $record->check_out_at?->format('H:i:s') ?? '—' }}</td>
                    <td><span class="state-chip state-{{ $record->status }}"><i></i>{{ $statusLabels[$record->status] }}</span></td>
                    <td>
                        @if($canManage)
                            <form class="table-inline-form" method="POST" action="{{ route('attendance.update', $record) }}">@csrf @method('PUT')
                                <select name="status">@foreach($statusLabels as $value => $label)<option value="{{ $value }}" @selected($record->status === $value)>{{ $label }}</option>@endforeach</select>
                                <input name="note" value="{{ $record->note }}" placeholder="Ghi chú"><button>Lưu</button>
                            </form>
                        @else {{ $record->note ?? '—' }} @endif
                    </td>
                </tr>
            @empty <tr><td colspan="6"><div class="module-empty">Chưa có dữ liệu chấm công trong kỳ.</div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
@endsection
