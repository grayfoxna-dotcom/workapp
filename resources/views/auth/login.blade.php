<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Đăng nhập AppWork · KBTECH</title>
    <link rel="icon" type="image/png" href="{{ asset('Images/kbtech-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-story">
            <div class="brand brand-light">
                <img class="brand-logo brand-logo-login" src="{{ asset('Images/kbtech-logo.png') }}" alt="KBTECH">
            </div>
            <div class="login-story-copy">
                <span class="story-kicker">Một nơi cho mọi công việc</span>
                <h1>Đội ngũ của bạn,<br><em>luôn cùng nhịp.</em></h1>
                <p>Quản lý, giao việc và theo dõi tiến độ tức thời trên cả trình duyệt lẫn ứng dụng Windows.</p>
            </div>
            <div class="sync-card">
                <span class="pulse"><i></i></span>
                <div>
                    <strong>Đồng bộ real-time</strong>
                    <small>Mọi thay đổi được cập nhật ngay lập tức</small>
                </div>
            </div>
        </section>

        <section class="login-panel">
            <form class="login-form" method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="login-heading">
                    <img class="mobile-brand-logo" src="{{ asset('Images/kbtech-logo.png') }}" alt="KBTECH">
                    <p class="eyebrow">Chào mừng trở lại</p>
                    <h2>Đăng nhập AppWork</h2>
                    <p>Sử dụng tài khoản được quản trị viên cấp.</p>
                </div>

                @if($errors->any())
                    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
                @endif

                <label class="field">
                    <span>Email</span>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        placeholder="ten@congty.vn"
                        required
                        autofocus
                    >
                </label>

                <label class="field">
                    <span>Mật khẩu</span>
                    <span class="password-field">
                        <input type="password" name="password" autocomplete="current-password" placeholder="••••••••••" required>
                        <button type="button" data-password-toggle aria-label="Hiện mật khẩu">Hiện</button>
                    </span>
                </label>

                <label class="check-row">
                    <input type="checkbox" name="remember" value="1">
                    <span>Duy trì đăng nhập trên thiết bị này</span>
                </label>

                <button class="button button-primary button-block" type="submit">
                    Đăng nhập <span>→</span>
                </button>

                <p class="login-security">Phiên đăng nhập được mã hóa và bảo vệ chống giả mạo.</p>
            </form>
        </section>
    </main>
</body>
</html>
