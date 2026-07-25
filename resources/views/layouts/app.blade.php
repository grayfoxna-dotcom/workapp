<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'AppWork' }} · KBTECH</title>
    <link rel="icon" type="image/png" href="{{ asset('Images/kbtech-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="app-body"
    data-realtime="true"
    data-user-id="{{ auth()->id() }}"
>
    <aside class="sidebar" id="sidebar" aria-label="Điều hướng chính">
        <div class="brand brand-sidebar">
            <img class="brand-logo" src="{{ asset('Images/kbtech-logo.png') }}" alt="KBTECH">
        </div>

        <nav class="nav-list">
            <span class="nav-section-label">Tổng quan</span>
            @if(auth()->user()->hasPermission('dashboard.view'))
                <a class="nav-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">
                    <span class="nav-icon">⌂</span><span>Tổng quan</span>
                </a>
            @endif
            <span class="nav-section-label">Vận hành</span>
            @if(auth()->user()->hasPermission('proposals.view'))
                <a class="nav-item {{ request()->routeIs('proposals.*') ? 'is-active' : '' }}" href="{{ route('proposals.index') }}">
                    <span class="nav-icon">◇</span><span>Đề xuất</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('tasks.view'))
                <a class="nav-item {{ request()->routeIs('tasks.*') ? 'is-active' : '' }}" href="{{ route('tasks.index') }}">
                    <span class="nav-icon">✓</span><span>Công việc</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('attendance.view'))
                <a class="nav-item {{ request()->routeIs('attendance.*') ? 'is-active' : '' }}" href="{{ route('attendance.index') }}">
                    <span class="nav-icon">◷</span><span>Chấm công</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('projects.view'))
                <a class="nav-item {{ request()->routeIs('projects.*') ? 'is-active' : '' }}" href="{{ route('projects.index') }}">
                    <span class="nav-icon">▦</span><span>Dự án</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('notes.view'))
                <a class="nav-item {{ request()->routeIs('sticky-notes.*') ? 'is-active' : '' }}" href="{{ route('sticky-notes.index') }}">
                    <span class="nav-icon">▧</span><span>Stick note</span>
                </a>
            @endif
            <span class="nav-section-label">Nội dung & dữ liệu</span>
            @if(auth()->user()->hasPermission('posts.view'))
                <a class="nav-item {{ request()->routeIs('posts.*') ? 'is-active' : '' }}" href="{{ route('posts.index') }}">
                    <span class="nav-icon">≡</span><span>Bài viết</span>
                </a>
                <a class="nav-item {{ request()->routeIs('pages.*') ? 'is-active' : '' }}" href="{{ route('pages.index') }}">
                    <span class="nav-icon">▤</span><span>Trang tĩnh</span>
                </a>
            @endif
            <span class="nav-section-label">Quản trị</span>
            @if(auth()->user()->hasPermission('finance.view'))
                <a class="nav-item {{ request()->routeIs('finance.*') ? 'is-active' : '' }}" href="{{ route('finance.index') }}">
                    <span class="nav-icon">₫</span><span>Tài chính</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('reports.view'))
                <a class="nav-item {{ request()->routeIs('reports.*') ? 'is-active' : '' }}" href="{{ route('reports.index') }}">
                    <span class="nav-icon">↧</span><span>Xuất báo cáo</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('hr.view'))
                <a class="nav-item {{ request()->routeIs('hr.*') ? 'is-active' : '' }}" href="{{ route('hr.index') }}">
                    <span class="nav-icon">♙</span><span>Nhân sự</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('users.view'))
                <a class="nav-item {{ request()->routeIs('users.*') ? 'is-active' : '' }}" href="{{ route('users.index') }}">
                    <span class="nav-icon">◎</span><span>Tài khoản</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('roles.manage'))
                <a class="nav-item {{ request()->routeIs('roles.*') ? 'is-active' : '' }}" href="{{ route('roles.index') }}">
                    <span class="nav-icon">⌘</span><span>Phân quyền</span>
                </a>
            @endif
            @if(auth()->user()->hasPermission('system.manage'))
                <a class="nav-item {{ request()->routeIs('system.*') ? 'is-active' : '' }}" href="{{ route('system.index') }}">
                    <span class="nav-icon">⚙</span><span>Hệ thống</span>
                </a>
            @endif
        </nav>

        <div class="sidebar-footer">
            <div class="user-summary">
                <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="user-summary-copy">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->role?->label }}</small>
                </span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout-button" type="submit" title="Đăng xuất" aria-label="Đăng xuất">↗</button>
            </form>
        </div>
    </aside>

    <div class="sidebar-backdrop" data-menu-toggle></div>

    <div class="app-main">
        <header class="topbar">
            <button class="menu-button" type="button" data-menu-toggle aria-label="Mở menu">☰</button>
            <div>
                <p class="eyebrow">{{ $eyebrow ?? now()->locale('vi')->translatedFormat('l, d/m/Y') }}</p>
                <h1>{{ $title ?? 'AppWork' }}</h1>
            </div>
            <div class="connection" id="connection-state" title="Trạng thái đồng bộ">
                <span class="connection-dot"></span>
                <span>Đang kết nối</span>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-error" role="alert">
                    <strong>Chưa thể lưu dữ liệu.</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <div class="toast-stack" id="toast-stack" aria-live="polite"></div>
</body>
</html>
