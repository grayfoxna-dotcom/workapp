# AppWork

Hệ thống quản lý công việc gồm ứng dụng web Laravel và ứng dụng Windows, dùng
chung MySQL `appwork` và đồng bộ thay đổi qua Laravel Reverb.

## Trung tâm quản trị

Trang tổng quan cung cấp 13 phân hệ theo quyền của từng tài khoản:

- Dashboard điều hành.
- Gửi, theo dõi và duyệt đề xuất.
- Quản lý công việc Kanban.
- Điểm danh, ghi giờ vào/ra và quản lý bảng công.
- Quản lý dự án, tiến độ, ngân sách và người phụ trách.
- Stick note, nhắc việc và ghi kết quả.
- Soạn thảo, xuất bản bài viết nội bộ.
- Quản lý trang tĩnh, nội dung khối và metadata SEO của website.
- Quản lý giao dịch thu chi.
- Xuất báo cáo công việc, chấm công, dự án và tài chính dưới dạng CSV.
- Hồ sơ nhân sự, phòng ban, chức danh và quản lý trực tiếp.
- Tài khoản, vai trò và ma trận phân quyền.
- Cấu hình hệ thống và nhật ký kiểm toán.

## Stick note và nhắc việc

- Mỗi tài khoản có bàn stick note riêng, hỗ trợ màu, nội dung, giờ nhắc, trạng
  thái và ghi kết quả.
- Bật **Ghim trên màn hình** để ứng dụng Windows tạo cửa sổ luôn nổi. Có thể kéo,
  thay đổi kích thước; vị trí được lưu vào MySQL và khôi phục sau khi mở lại.
- Khi đến giờ, AppWork bật cửa sổ nhắc nổi với các lựa chọn hoàn thành, ghi kết
  quả, nhắc lại 10 phút hoặc bỏ qua.
- Nút đóng cửa sổ chính sẽ thu AppWork xuống khay hệ thống để nhắc việc tiếp tục
  chạy. Chọn **Thoát hoàn toàn** từ biểu tượng AppWork ở khay hệ thống để dừng.
- Bản cài đặt tự khởi động nền cùng Windows để các lịch nhắc không bị bỏ lỡ.

## Chạy hệ thống

1. Mở Laragon và bật **Start All** để MySQL hoạt động.
2. Chạy `start-appwork.bat` để mở bản web tại `http://127.0.0.1:8000`.
3. Hoặc mở ứng dụng AppWork trên Windows; ứng dụng sẽ tự bật Laravel và
   real-time nếu hai dịch vụ này chưa chạy.

Nếu dùng virtual host của Laragon, có thể mở `http://workapp.test` và chỉ cần
chạy `start-realtime.bat`.

Tài khoản khởi tạo:

- Email: `admin@appwork.local`
- Mật khẩu: `Appwork@123`

Hãy đổi mật khẩu quản trị ngay sau khi bàn giao hệ thống.

## Lệnh phát triển

```powershell
composer install
npm install
php artisan migrate --seed
npm run dev
php artisan reverb:start
```

## Dữ liệu website KBTECH cũ

Ba phân hệ được giữ lại từ `kbtechwebcu` là **Bài viết**, **Trang tĩnh** và **Dự án**. Dữ liệu
được nhập vào database AppWork hiện tại bằng mã nguồn legacy, không nhập các bảng công việc
hoặc stick note:

```powershell
php artisan legacy:import-content --source=kbtech_db --assets
```

Lệnh import có thể chạy lại an toàn nhờ `legacy_source_id`; dữ liệu đã nhập sẽ không bị tạo trùng.

## Build ứng dụng Windows

```powershell
cd desktop
npm install
npm run build
```

Bộ cài được tạo trong `desktop/dist`. Trình khởi động tự tìm `php.exe` trong
Laragon, nên không yêu cầu thêm PHP vào biến môi trường `PATH`.

## Kiến trúc bảo mật

- Web dùng session mã hóa, CSRF và rate limit đăng nhập.
- API dùng token Laravel Sanctum theo quyền của tài khoản.
- WebSocket dùng private channel, xác thực qua phiên đăng nhập.
- Vai trò và quyền được lưu riêng, kiểm tra ở cả route và policy.
- Cập nhật công việc dùng `lock_version` để tránh ghi đè dữ liệu đồng thời.
- Electron bật context isolation, sandbox, tắt Node.js trong giao diện và chặn
  quyền hệ thống không cần thiết.
