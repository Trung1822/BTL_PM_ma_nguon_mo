# BTL Management System

Hệ thống quản lý đồ án tốt nghiệp/dự án học tập.

## Cài đặt

1. Copy project vào thư mục htdocs của XAMPP
2. Tạo database `btl_management` và import file `doc/database_schema.sql`
3. Truy cập: `http://localhost/BTL_MANAGEMENT/view/login.php`

## Thông tin đăng nhập mặc định

- Email: admin@btl.com
- Mật khẩu: admin123

## Tính năng

- Đăng ký/Đăng nhập
- Quản lý phiên làm việc
- Dashboard với thống kê
- Giao diện responsive

## Cấu trúc

- `function/` - Business logic
- `handle/` - Form handlers
- `view/` - User interface
- `Css/` - Stylesheets
- `js/` - JavaScript
- `doc/` - Documentation