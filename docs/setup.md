# Chạy OSPOS cục bộ bằng Docker

Cần Docker Engine và Docker Compose v2. Các lệnh dưới đây dùng PowerShell 7 và chạy từ gốc repository.

## 1. Tạo cấu hình cục bộ

Tạo `Code/ospos/.env` từ cấu hình mẫu nếu tệp chưa tồn tại.

```powershell
if (-not (Test-Path -LiteralPath './Code/ospos/.env')) {
    Copy-Item './Code/ospos/.env.example' './Code/ospos/.env'
}
```

Để dùng MariaDB đi kèm Compose, đặt `database.default.hostname` thành `mysql`, đặt `app.allowedHostnames` thành `localhost` và giữ `CI_ENVIRONMENT=production`. Các giá trị `database.default.database`, `database.default.username` và `database.default.password` cần khớp với cấu hình dịch vụ `mysql` trong [compose.dev.yml](../compose.dev.yml).

Trên môi trường mới, chạy lệnh sau hai lần để tạo hai khóa riêng. Lưu chúng vào `encryption.key` và `throttle.key` trong `.env`. Giữ các khóa hiện có khi sử dụng lại cơ sở dữ liệu.

```powershell
[Convert]::ToHexString([System.Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLowerInvariant()
```

## 2. Build và khởi động

Lệnh đầu tạo image từ mã nguồn trong checkout hiện tại với tên mà Compose sử dụng. Lệnh sau khởi động ứng dụng và MariaDB.

```powershell
docker build -f Dockerfile.dev -t ospos-project2:3.4.3 .
docker compose -f compose.dev.yml up -d
```

Mở `http://localhost:8080`. Nếu MariaDB dùng volume mới, chọn nút khởi tạo cơ sở dữ liệu trên màn hình đăng nhập. Tài khoản mặc định được ghi trong [hướng dẫn cài đặt OSPOS](../Code/ospos/docs/INSTALL.md#local-install).

## 3. Xem trạng thái và dừng

```powershell
docker compose -f compose.dev.yml ps
docker compose -f compose.dev.yml down
```

`ps` hiển thị trạng thái dịch vụ. `down` dừng môi trường và giữ các volume dữ liệu.
