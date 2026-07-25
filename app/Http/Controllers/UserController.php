<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::query()->with('role')->orderBy('name')->paginate(20),
            'roles' => Role::query()->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'role_id' => ['required', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::create([
            ...$data,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Đã tạo tài khoản.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'password' => ['nullable', 'string', 'min:10', 'confirmed'],
            'role_id' => ['required', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newRole = Role::query()->findOrFail($data['role_id']);
        $isActive = $request->boolean('is_active');

        if ($request->user()->is($user) && (! $isActive || $newRole->name !== 'admin')) {
            return back()->withErrors(['account' => 'Bạn không thể tự khóa hoặc hạ quyền tài khoản đang đăng nhập.']);
        }

        if ($user->isAdmin() && (! $isActive || $newRole->name !== 'admin')) {
            $otherAdmins = User::query()
                ->whereKeyNot($user->id)
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('name', 'admin'))
                ->exists();

            if (! $otherAdmins) {
                return back()->withErrors(['account' => 'Hệ thống phải luôn có ít nhất một quản trị viên đang hoạt động.']);
            }
        }

        DB::transaction(function () use ($user, $data, $isActive) {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role_id' => $data['role_id'],
                'is_active' => $isActive,
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            if (! $isActive) {
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        return back()->with('success', 'Đã cập nhật tài khoản.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['account' => 'Bạn không thể xóa tài khoản đang đăng nhập.']);
        }

        if ($user->createdTasks()->exists()) {
            return back()->withErrors(['account' => 'Tài khoản đã tạo công việc; hãy vô hiệu hóa thay vì xóa để giữ lịch sử.']);
        }

        $user->delete();

        return back()->with('success', 'Đã xóa tài khoản.');
    }
}
