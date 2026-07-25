<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $permissions = collect([
            ['key' => 'dashboard.view', 'label' => 'Xem tổng quan', 'group' => 'Tổng quan'],
            ['key' => 'tasks.view', 'label' => 'Xem công việc', 'group' => 'Công việc'],
            ['key' => 'tasks.create', 'label' => 'Tạo công việc', 'group' => 'Công việc'],
            ['key' => 'tasks.update', 'label' => 'Cập nhật công việc', 'group' => 'Công việc'],
            ['key' => 'tasks.delete', 'label' => 'Xóa công việc', 'group' => 'Công việc'],
            ['key' => 'notes.view', 'label' => 'Xem stick note', 'group' => 'Stick note'],
            ['key' => 'notes.create', 'label' => 'Tạo stick note', 'group' => 'Stick note'],
            ['key' => 'notes.update', 'label' => 'Cập nhật và ghim stick note', 'group' => 'Stick note'],
            ['key' => 'notes.delete', 'label' => 'Xóa stick note', 'group' => 'Stick note'],
            ['key' => 'proposals.view', 'label' => 'Xem đề xuất', 'group' => 'Đề xuất'],
            ['key' => 'proposals.submit', 'label' => 'Gửi đề xuất', 'group' => 'Đề xuất'],
            ['key' => 'proposals.manage', 'label' => 'Duyệt và quản lý đề xuất', 'group' => 'Đề xuất'],
            ['key' => 'attendance.view', 'label' => 'Xem chấm công', 'group' => 'Chấm công'],
            ['key' => 'attendance.clock', 'label' => 'Điểm danh vào/ra', 'group' => 'Chấm công'],
            ['key' => 'attendance.manage', 'label' => 'Quản lý chấm công', 'group' => 'Chấm công'],
            ['key' => 'projects.view', 'label' => 'Xem dự án', 'group' => 'Dự án'],
            ['key' => 'projects.manage', 'label' => 'Quản lý dự án', 'group' => 'Dự án'],
            ['key' => 'posts.view', 'label' => 'Xem bài viết', 'group' => 'Bài viết'],
            ['key' => 'posts.manage', 'label' => 'Quản lý bài viết', 'group' => 'Bài viết'],
            ['key' => 'finance.view', 'label' => 'Xem tài chính', 'group' => 'Tài chính'],
            ['key' => 'finance.manage', 'label' => 'Quản lý thu chi', 'group' => 'Tài chính'],
            ['key' => 'reports.view', 'label' => 'Xem báo cáo', 'group' => 'Báo cáo'],
            ['key' => 'reports.export', 'label' => 'Xuất báo cáo', 'group' => 'Báo cáo'],
            ['key' => 'hr.view', 'label' => 'Xem hồ sơ nhân sự', 'group' => 'Nhân sự'],
            ['key' => 'hr.manage', 'label' => 'Quản lý hồ sơ nhân sự', 'group' => 'Nhân sự'],
            ['key' => 'system.manage', 'label' => 'Quản trị hệ thống', 'group' => 'Hệ thống'],
            ['key' => 'users.view', 'label' => 'Xem tài khoản', 'group' => 'Tài khoản'],
            ['key' => 'users.create', 'label' => 'Tạo tài khoản', 'group' => 'Tài khoản'],
            ['key' => 'users.update', 'label' => 'Cập nhật tài khoản', 'group' => 'Tài khoản'],
            ['key' => 'users.delete', 'label' => 'Xóa tài khoản', 'group' => 'Tài khoản'],
            ['key' => 'roles.manage', 'label' => 'Quản lý phân quyền', 'group' => 'Phân quyền'],
        ])->map(fn (array $permission) => Permission::query()->updateOrCreate(
            ['key' => $permission['key']],
            $permission,
        ));

        $admin = Role::query()->updateOrCreate(
            ['name' => 'admin'],
            ['label' => 'Quản trị viên', 'description' => 'Toàn quyền hệ thống', 'is_system' => true],
        );
        $manager = Role::query()->updateOrCreate(
            ['name' => 'manager'],
            ['label' => 'Quản lý', 'description' => 'Quản lý công việc và tài khoản', 'is_system' => true],
        );
        $member = Role::query()->updateOrCreate(
            ['name' => 'member'],
            ['label' => 'Nhân viên', 'description' => 'Thực hiện và cập nhật công việc', 'is_system' => true],
        );

        $admin->permissions()->sync($permissions->pluck('id'));
        $manager->permissions()->sync($permissions
            ->whereIn('key', [
                'dashboard.view',
                'tasks.view',
                'tasks.create',
                'tasks.update',
                'notes.view',
                'notes.create',
                'notes.update',
                'notes.delete',
                'proposals.view',
                'proposals.submit',
                'proposals.manage',
                'attendance.view',
                'attendance.clock',
                'attendance.manage',
                'projects.view',
                'projects.manage',
                'posts.view',
                'posts.manage',
                'finance.view',
                'reports.view',
                'reports.export',
                'hr.view',
                'hr.manage',
                'users.view',
            ])
            ->pluck('id'));
        $member->permissions()->sync($permissions
            ->whereIn('key', [
                'dashboard.view',
                'tasks.view',
                'tasks.update',
                'notes.view',
                'notes.create',
                'notes.update',
                'notes.delete',
                'proposals.view',
                'proposals.submit',
                'attendance.view',
                'attendance.clock',
                'projects.view',
                'posts.view',
            ])
            ->pluck('id'));

        $adminUser = User::query()->updateOrCreate([
            'email' => 'admin@appwork.local',
        ], [
            'name' => 'Quản trị AppWork',
            'password' => 'Appwork@123',
            'role_id' => $admin->id,
            'is_active' => true,
        ]);

        $adminUser->employeeProfile()->updateOrCreate([], [
            'employee_code' => 'ADMIN001',
            'department' => 'Ban điều hành',
            'position' => 'Quản trị hệ thống',
            'hire_date' => today(),
        ]);

        collect([
            ['key' => 'company_name', 'value' => 'KBTECH', 'label' => 'Tên doanh nghiệp', 'group' => 'Doanh nghiệp', 'type' => 'text'],
            ['key' => 'work_start_time', 'value' => '08:00', 'label' => 'Giờ bắt đầu làm việc', 'group' => 'Chấm công', 'type' => 'time'],
            ['key' => 'work_end_time', 'value' => '17:30', 'label' => 'Giờ kết thúc làm việc', 'group' => 'Chấm công', 'type' => 'time'],
            ['key' => 'currency', 'value' => 'VND', 'label' => 'Đơn vị tiền tệ', 'group' => 'Tài chính', 'type' => 'text'],
            ['key' => 'allow_desktop_autostart', 'value' => '1', 'label' => 'Cho phép AppWork tự khởi động', 'group' => 'Ứng dụng', 'type' => 'boolean'],
        ])->each(fn (array $setting) => SystemSetting::query()->updateOrCreate(
            ['key' => $setting['key']],
            $setting,
        ));
    }
}
