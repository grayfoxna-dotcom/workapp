@extends('layouts.app', ['title' => 'Nhân sự', 'eyebrow' => 'Hồ sơ & tổ chức'])

@section('content')
    <div class="page-actions align-end"><div class="page-intro"><h2>{{ $users->count() }} hồ sơ nhân sự</h2><p>Thông tin phòng ban, chức danh, ngày vào làm và quản lý trực tiếp.</p></div><a class="button button-secondary" href="{{ route('users.index') }}">Quản lý tài khoản →</a></div>
    <section class="hr-grid">
        @foreach($users as $user)
            @php $profile = $user->employeeProfile; @endphp
            <article class="employee-card">
                <header><span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><span><strong>{{ $user->name }}</strong><small>{{ $profile?->employee_code ?? 'Chưa có mã NV' }} · {{ $user->role?->label }}</small></span><i class="{{ $user->is_active ? 'online' : '' }}"></i></header>
                <dl><div><dt>Phòng ban</dt><dd>{{ $profile?->department ?? '—' }}</dd></div><div><dt>Chức danh</dt><dd>{{ $profile?->position ?? '—' }}</dd></div><div><dt>Điện thoại</dt><dd>{{ $profile?->phone ?? '—' }}</dd></div><div><dt>Ngày vào làm</dt><dd>{{ $profile?->hire_date?->format('d/m/Y') ?? '—' }}</dd></div></dl>
                @if($canManage)<details class="inline-editor"><summary>Cập nhật hồ sơ</summary><form method="POST" action="{{ route('hr.update', $user) }}">@csrf @method('PUT')
                    <div class="form-grid compact-form">
                        <label class="field"><span>Mã nhân viên</span><input name="employee_code" required value="{{ $profile?->employee_code ?? 'NV'.str_pad($user->id, 4, '0', STR_PAD_LEFT) }}"></label>
                        <label class="field"><span>Phòng ban</span><input name="department" value="{{ $profile?->department }}"></label>
                        <label class="field"><span>Chức danh</span><input name="position" value="{{ $profile?->position }}"></label>
                        <label class="field"><span>Điện thoại</span><input name="phone" value="{{ $profile?->phone }}"></label>
                        <label class="field"><span>Ngày vào làm</span><input type="date" name="hire_date" value="{{ $profile?->hire_date?->format('Y-m-d') }}"></label>
                        <label class="field"><span>Lương cơ bản</span><input type="number" name="salary" min="0" value="{{ $profile?->salary }}"></label>
                        <label class="field span-full"><span>Quản lý trực tiếp</span><select name="manager_id"><option value="">Không có</option>@foreach($managers->where('id', '!=', $user->id) as $manager)<option value="{{ $manager->id }}" @selected($profile?->manager_id === $manager->id)>{{ $manager->name }}</option>@endforeach</select></label>
                        <label class="field span-full"><span>Địa chỉ</span><input name="address" value="{{ $profile?->address }}"></label>
                        <label class="field span-full"><span>Liên hệ khẩn cấp</span><input name="emergency_contact" value="{{ $profile?->emergency_contact }}"></label>
                    </div><button class="button button-primary">Lưu hồ sơ</button>
                </form></details>@endif
            </article>
        @endforeach
    </section>
@endsection
