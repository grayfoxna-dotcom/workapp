@extends('layouts.app', ['title' => 'Phân quyền', 'eyebrow' => 'Kiểm soát quyền truy cập'])

@section('content')
    <div class="page-intro role-intro">
        <h2>Ma trận phân quyền</h2>
        <p>Quyền thay đổi có hiệu lực ngay ở lần tải trang tiếp theo. Quản trị viên luôn có toàn quyền.</p>
    </div>

    <div class="role-grid">
        @foreach($roles as $role)
            <form class="role-card" method="POST" action="{{ route('roles.update', $role) }}">
                @csrf
                @method('PUT')
                <header>
                    <span class="role-symbol">{{ ['admin' => 'A', 'manager' => 'M', 'member' => 'N'][$role->name] ?? mb_substr($role->label, 0, 1) }}</span>
                    <div>
                        <h2>{{ $role->label }}</h2>
                        <p>{{ $role->description }}</p>
                    </div>
                    <span class="member-count">{{ $role->users()->count() }} người</span>
                </header>

                <div class="permission-groups">
                    @foreach($permissions as $group => $groupPermissions)
                        <fieldset>
                            <legend>{{ $group }}</legend>
                            @foreach($groupPermissions as $permission)
                                <label class="permission-row">
                                    <span>{{ $permission->label }}</span>
                                    <input
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $permission->id }}"
                                        @checked($role->name === 'admin' || $role->permissions->contains($permission))
                                        @disabled($role->name === 'admin')
                                    >
                                    <i></i>
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>

                <footer>
                    @if($role->name === 'admin')
                        <span class="protected-label">⌾ Vai trò được bảo vệ</span>
                    @else
                        <button class="button button-primary button-block" type="submit">Lưu quyền {{ $role->label }}</button>
                    @endif
                </footer>
            </form>
        @endforeach
    </div>
@endsection
