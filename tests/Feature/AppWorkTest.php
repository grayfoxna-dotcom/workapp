<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Post;
use App\Models\StickyNote;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppWorkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_login_and_view_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@appwork.local',
            'password' => 'Appwork@123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('Tổng quan');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $role = Role::query()->where('name', 'member')->firstOrFail();
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_create_and_update_a_task(): void
    {
        $admin = User::query()->where('email', 'admin@appwork.local')->firstOrFail();

        $this->actingAs($admin)->post('/tasks', [
            'title' => 'Kiểm thử đồng bộ',
            'description' => 'Công việc dùng trong kiểm thử.',
            'status' => 'todo',
            'priority' => 'high',
            'assignee_id' => $admin->id,
        ])->assertRedirect();

        $task = Task::query()->firstOrFail();
        $this->assertSame(1, $task->lock_version);

        $this->actingAs($admin)->put("/tasks/{$task->id}", [
            'title' => 'Kiểm thử đồng bộ hoàn tất',
            'description' => $task->description,
            'status' => 'done',
            'priority' => 'high',
            'assignee_id' => $admin->id,
            'lock_version' => 1,
        ])->assertRedirect();

        $task->refresh();
        $this->assertSame('done', $task->status);
        $this->assertSame(2, $task->lock_version);
        $this->assertNotNull($task->completed_at);
    }

    public function test_member_cannot_create_tasks_or_manage_users(): void
    {
        $role = Role::query()->where('name', 'member')->firstOrFail();
        $member = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($member)->post('/tasks', [
            'title' => 'Không được phép',
            'status' => 'todo',
            'priority' => 'normal',
        ])->assertForbidden();

        $this->actingAs($member)->get('/users')->assertForbidden();
    }

    public function test_api_login_issues_a_sanctum_token(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'admin@appwork.local',
            'password' => 'Appwork@123',
            'device_name' => 'Automated test',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role', 'permissions']]);
    }

    public function test_user_can_create_a_pinned_sticky_note_with_reminder(): void
    {
        $admin = User::query()->where('email', 'admin@appwork.local')->firstOrFail();

        $this->actingAs($admin)->post('/sticky-notes', [
            'title' => 'Gọi khách hàng',
            'content' => 'Xác nhận lịch bàn giao.',
            'color' => 'yellow',
            'remind_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'pinned_desktop' => '1',
        ])->assertRedirect();

        $note = StickyNote::query()->firstOrFail();
        $this->assertTrue($note->pinned_desktop);
        $this->assertSame('pending', $note->reminder_status);
        $this->assertSame($admin->id, $note->user_id);
    }

    public function test_sticky_notes_are_private_to_their_owner(): void
    {
        $admin = User::query()->where('email', 'admin@appwork.local')->firstOrFail();
        $memberRole = Role::query()->where('name', 'member')->firstOrFail();
        $member = User::factory()->create([
            'role_id' => $memberRole->id,
            'is_active' => true,
        ]);
        $note = StickyNote::create([
            'user_id' => $admin->id,
            'title' => 'Ghi chú riêng',
            'color' => 'rose',
        ]);

        $this->actingAs($member)->put("/sticky-notes/{$note->id}", [
            'title' => 'Không được sửa',
            'color' => 'blue',
        ])->assertForbidden();
    }

    public function test_desktop_feed_returns_due_notes_and_records_result(): void
    {
        $admin = User::query()->where('email', 'admin@appwork.local')->firstOrFail();
        $note = StickyNote::create([
            'user_id' => $admin->id,
            'title' => 'Nhắc việc đến hạn',
            'content' => 'Hoàn thành báo cáo.',
            'color' => 'green',
            'remind_at' => now()->subMinute(),
            'reminder_status' => 'pending',
            'pinned_desktop' => true,
        ]);

        $this->actingAs($admin)
            ->getJson('/desktop/sticky-notes/feed')
            ->assertOk()
            ->assertJsonPath('due.0.id', $note->id)
            ->assertJsonPath('pinned.0.id', $note->id);

        $this->actingAs($admin)
            ->postJson("/desktop/sticky-notes/{$note->id}/action", [
                'action' => 'complete',
                'result' => 'Đã gửi báo cáo cho quản lý.',
            ])
            ->assertOk()
            ->assertJsonPath('data.reminder_status', 'completed')
            ->assertJsonPath('data.result', 'Đã gửi báo cáo cho quản lý.');

        $this->assertDatabaseHas('sticky_notes', [
            'id' => $note->id,
            'reminder_status' => 'completed',
            'result' => 'Đã gửi báo cáo cho quản lý.',
        ]);
    }

    public function test_admin_dashboard_exposes_the_administration_modules(): void
    {
        $admin = User::query()->where('email', 'admin@appwork.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Images/kbtech-logo.png')
            ->assertSee('Các phân hệ quản trị')
            ->assertSee('Đề xuất')
            ->assertSee('Chấm công')
            ->assertSee('Tài chính')
            ->assertSee('Hệ thống');

        $this->assertFileExists(public_path('Images/kbtech-logo.png'));
        $this->assertFileExists(public_path('Images/kbtech-icon.png'));
    }

    public function test_ui_kit_is_not_exposed_as_a_product_module(): void
    {
        $admin = User::query()->where('email', 'admin@appwork.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/ui-kit')
            ->assertNotFound();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('UI/UX Kit');
    }

    public function test_admin_can_manage_static_pages_and_legacy_project_fields_without_touching_work_modules(): void
    {
        $admin = User::query()->where('email', 'admin@appwork.local')->firstOrFail();
        $taskCount = Task::query()->count();
        $noteCount = StickyNote::query()->count();

        $this->actingAs($admin)->post('/pages', [
            'title' => 'Giới thiệu KBTECH',
            'slug' => 'gioi-thieu-kbtech',
            'excerpt' => 'Trang giới thiệu doanh nghiệp.',
            'content' => '<p>Nội dung trang giới thiệu.</p>',
            'status' => 'published',
            'is_active' => true,
            'is_header_hidden' => false,
            'seo_title' => 'Giới thiệu KBTECH',
        ])->assertRedirect();

        $this->assertDatabaseHas('posts', [
            'type' => 'page',
            'slug' => 'gioi-thieu-kbtech',
            'status' => 'published',
        ]);

        $page = Post::query()->where('slug', 'gioi-thieu-kbtech')->firstOrFail();
        $this->actingAs($admin)->get('/posts')->assertOk()->assertSee('Kho nội dung truyền thông');
        $this->actingAs($admin)->get('/posts/create')->assertOk()->assertSee('EDITORIAL');
        $this->actingAs($admin)->get('/pages')->assertOk()->assertSee('Hệ thống trang tĩnh');
        $this->actingAs($admin)->get("/pages/{$page->id}/edit")
            ->assertOk()
            ->assertSee('Giới thiệu KBTECH')
            ->assertSee('PAGE IDENTITY');
        $article = Post::create([
            'author_id' => $admin->id,
            'type' => 'article',
            'title' => 'Bài viết kiểm tra tách module',
            'slug' => 'bai-viet-kiem-tra-tach-module',
            'content' => '<p>Nội dung kiểm tra.</p>',
            'status' => 'draft',
            'is_active' => true,
        ]);
        $this->actingAs($admin)->get("/pages/{$article->id}/edit")->assertNotFound();
        $this->actingAs($admin)->get("/posts/{$page->id}/edit")->assertNotFound();

        $this->actingAs($admin)->post('/projects', [
            'code' => 'DA-LEGACY-01',
            'name' => 'Dự án chuyển đổi dữ liệu',
            'status' => 'active',
            'progress' => 25,
            'duration' => '2 tháng',
            'is_approved' => true,
            'project_group' => 'C',
            'construction_type' => 'Công nghệ',
            'street_address' => 'Vinh, Nghệ An',
            'total_investment' => 120000000,
            'disbursed_amount' => 30000000,
            'project_date' => '2026-07-23',
            'manager_id' => $admin->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('projects', [
            'code' => 'DA-LEGACY-01',
            'is_approved' => true,
            'total_investment' => 120000000,
            'disbursed_amount' => 30000000,
        ]);
        $this->assertSame($taskCount, Task::query()->count());
        $this->assertSame($noteCount, StickyNote::query()->count());
    }

    public function test_member_can_submit_proposal_and_clock_in(): void
    {
        $role = Role::query()->where('name', 'member')->firstOrFail();
        $member = User::factory()->create(['role_id' => $role->id, 'is_active' => true]);

        $this->actingAs($member)->post('/proposals', [
            'title' => 'Tối ưu quy trình kiểm tra',
            'description' => 'Rút gọn bước kiểm tra lặp lại.',
            'category' => 'process',
            'priority' => 'normal',
        ])->assertRedirect();

        $this->actingAs($member)->post('/attendance/clock', [
            'action' => 'check_in',
        ])->assertRedirect();

        $this->assertDatabaseHas('proposals', ['creator_id' => $member->id]);
        $this->assertDatabaseHas('attendances', ['user_id' => $member->id]);
    }

    public function test_administrator_can_manage_projects_finance_and_export_reports(): void
    {
        $admin = User::query()->where('email', 'admin@appwork.local')->firstOrFail();

        $this->actingAs($admin)->post('/projects', [
            'code' => 'KB-001',
            'name' => 'Triển khai AppWork',
            'status' => 'active',
            'progress' => 35,
            'budget' => 150000000,
            'manager_id' => $admin->id,
        ])->assertRedirect();

        $this->actingAs($admin)->post('/finance', [
            'type' => 'expense',
            'category' => 'Phần mềm',
            'description' => 'Chi phí triển khai',
            'amount' => 5000000,
            'transaction_date' => today()->format('Y-m-d'),
        ])->assertRedirect();

        $this->actingAs($admin)
            ->get('/reports/export/projects')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

}
