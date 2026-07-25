@extends('layouts.app', ['title' => 'Tài khoản', 'eyebrow' => 'Thành viên & quyền truy cập'])

@section('content')
    <div class="page-actions align-end">
        <div class="page-intro">
            <h2>{{ $users->total() }} thành viên</h2>
            <p>Tài khoản bị khóa sẽ bị đăng xuất khỏi mọi thiết bị.</p>
        </div>
        @if(auth()->user()->hasPermission('users.create'))
            <button class="button button-primary" type="button" data-dialog-open="create-user">＋ Thêm tài khoản</button>
        @endif
    </div>

    <section class="panel table-panel">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Thành viên</th><th>Vai trò</th><th>Trạng thái</th><th>Đăng nhập gần nhất</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td>
                                <div class="person-cell">
                                    <span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    <span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span>
                                </div>
                            </td>
                            <td><span class="role-chip">{{ $user->role?->label ?? 'Chưa phân quyền' }}</span></td>
                            <td>
                                <span class="state-chip {{ $user->is_active ? 'state-active' : 'state-inactive' }}">
                                    <i></i>{{ $user->is_active ? 'Đang hoạt động' : 'Đã khóa' }}
                                </span>
                            </td>
                            <td>{{ $user->last_login_at?->diffForHumans() ?? 'Chưa đăng nhập' }}</td>
                            <td class="table-actions">
                                @if(auth()->user()->hasPermission('users.update'))
                                    <button class="icon-button bordered" type="button" data-user-edit="{{ $user->id }}">Sửa</button>
                                @endif
                            </td>
                        </tr>
                        <script type="application/json" id="user-data-{{ $user->id }}">{!! json_encode([
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'role_id' => $user->role_id,
                            'is_active' => $user->is_active,
                            'update_url' => route('users.update', $user),
                            'delete_url' => route('users.destroy', $user),
                            'can_delete' => auth()->user()->hasPermission('users.delete') && auth()->id() !== $user->id,
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $users->links() }}</div>
    </section>

    @if(auth()->user()->hasPermission('users.create'))
        <dialog class="modal" id="create-user">
            <form method="POST" action="{{ route('users.store') }}">
                @csrf
                <header class="modal-heading">
                    <div><p class="eyebrow">Thành viên mới</p><h2>Tạo tài khoản</h2></div>
                    <button type="button" class="modal-close" data-dialog-close>×</button>
                </header>
                @include('users.partials.form', ['editing' => false])
                <footer class="modal-actions">
                    <button type="button" class="button button-secondary" data-dialog-close>Hủy</button>
                    <button type="submit" class="button button-primary">Tạo tài khoản</button>
                </footer>
            </form>
        </dialog>
    @endif

    <dialog class="modal" id="edit-user">
        <form method="POST" action="" data-user-edit-form>
            @csrf
            @method('PUT')
            <header class="modal-heading">
                <div><p class="eyebrow">Thông tin thành viên</p><h2>Chỉnh sửa tài khoản</h2></div>
                <button type="button" class="modal-close" data-dialog-close>×</button>
            </header>
            @include('users.partials.form', ['editing' => true])
            <footer class="modal-actions modal-actions-split">
                <button type="button" class="button button-danger-soft" data-user-delete>Xóa</button>
                <span>
                    <button type="button" class="button button-secondary" data-dialog-close>Hủy</button>
                    <button type="submit" class="button button-primary">Lưu thay đổi</button>
                </span>
            </footer>
        </form>
        <form method="POST" action="" data-user-delete-form class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </dialog>
@endsection
