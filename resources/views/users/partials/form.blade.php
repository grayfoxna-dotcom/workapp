<div class="form-grid">
    <label class="field span-full">
        <span>Họ và tên <b>*</b></span>
        <input name="name" required maxlength="100" autocomplete="name">
    </label>
    <label class="field span-full">
        <span>Email <b>*</b></span>
        <input type="email" name="email" required maxlength="150" autocomplete="email">
    </label>
    <label class="field">
        <span>Vai trò <b>*</b></span>
        <select name="role_id" required>
            @foreach($roles as $role)
                <option value="{{ $role->id }}">{{ $role->label }}</option>
            @endforeach
        </select>
    </label>
    <label class="field switch-field">
        <span>Trạng thái</span>
        <span class="switch-row"><input type="checkbox" name="is_active" value="1" checked><i></i><em>Được phép đăng nhập</em></span>
    </label>
    <label class="field">
        <span>{{ $editing ? 'Mật khẩu mới' : 'Mật khẩu *' }}</span>
        <input type="password" name="password" minlength="10" autocomplete="new-password" @required(!$editing)>
        <small>{{ $editing ? 'Để trống nếu không thay đổi.' : 'Tối thiểu 10 ký tự.' }}</small>
    </label>
    <label class="field">
        <span>Xác nhận mật khẩu</span>
        <input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" @required(!$editing)>
    </label>
</div>
