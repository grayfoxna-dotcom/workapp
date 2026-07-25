@extends('layouts.app', ['title' => 'Quản trị hệ thống', 'eyebrow' => 'Cấu hình & kiểm toán'])

@section('content')
    <section class="system-health">
        @foreach($health as $label => $value)<article><span>{{ ucfirst($label) }}</span><strong>{{ $value }}</strong><i></i></article>@endforeach
    </section>
    <section class="dashboard-grid system-grid">
        <article class="panel">
            <header class="panel-heading"><div><p class="eyebrow">Thiết lập chung</p><h2>Cấu hình hệ thống</h2></div></header>
            <form class="settings-form" method="POST" action="{{ route('system.update') }}">@csrf @method('PUT')
                @foreach($settings as $group => $groupSettings)<fieldset><legend>{{ $group }}</legend>
                    @foreach($groupSettings as $setting)<label class="field"><span>{{ $setting->label }}</span>
                        @if($setting->type === 'boolean')<select name="settings[{{ $setting->key }}]"><option value="1" @selected($setting->value === '1')>Bật</option><option value="0" @selected($setting->value === '0')>Tắt</option></select>
                        @else<input type="{{ $setting->type === 'time' ? 'time' : ($setting->type === 'number' ? 'number' : 'text') }}" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}">@endif
                    </label>@endforeach
                </fieldset>@endforeach
                <button class="button button-primary">Lưu cấu hình</button>
            </form>
        </article>
        <article class="panel span-2">
            <header class="panel-heading"><div><p class="eyebrow">Nhật ký bảo mật</p><h2>Hoạt động quản trị gần đây</h2></div><span class="live-label"><i></i> Audit</span></header>
            <div class="audit-list">@forelse($audits as $audit)<div><span class="avatar avatar-small">{{ mb_strtoupper(mb_substr($audit->user?->name ?? 'H', 0, 1)) }}</span><p><strong>{{ $audit->user?->name ?? 'Hệ thống' }}</strong><b>{{ $audit->action }}</b><small>{{ $audit->ip_address }} · {{ $audit->created_at->diffForHumans() }}</small></p><code>#{{ $audit->subject_id ?? '—' }}</code></div>@empty<div class="module-empty">Chưa có hoạt động kiểm toán.</div>@endforelse</div>
        </article>
    </section>
@endsection
