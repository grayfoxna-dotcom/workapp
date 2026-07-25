<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('system.manage'), 403);

        return view('admin.system', [
            'settings' => SystemSetting::query()->orderBy('group')->orderBy('id')->get()->groupBy('group'),
            'audits' => AuditLog::query()->with('user:id,name')->latest()->limit(50)->get(),
            'health' => [
                'php' => PHP_VERSION,
                'laravel' => app()->version(),
                'database' => config('database.default'),
                'environment' => app()->environment(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('system.manage'), 403);

        $allowed = SystemSetting::query()->pluck('key')->all();
        $values = $request->validate(['settings' => ['array']])['settings'] ?? [];
        foreach ($values as $key => $value) {
            if (in_array($key, $allowed, true)) {
                SystemSetting::query()->where('key', $key)->update(['value' => is_scalar($value) ? (string) $value : null]);
            }
        }
        $this->audit->log($request, 'system.settings.updated', null, ['keys' => array_keys($values)]);

        return back()->with('success', 'Đã lưu cấu hình hệ thống.');
    }
}
