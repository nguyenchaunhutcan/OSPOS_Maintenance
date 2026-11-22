# Kiểm tra tích hợp trước khi push ngày 22/11/2026

Phạm vi: mã nguồn CR-001 đến CR-011, hồ sơ, minh chứng và tài liệu báo cáo hiện tại. Đây là kiểm chứng kỹ thuật cục bộ, không thay thế phê duyệt của nhóm.

| Kiểm tra | Kết quả thực tế |
|---|---|
| `pwsh -File ./scripts/check-repository.ps1` | PASS; cấu trúc và cây mã nguồn tại tag `baseline-ospos-3.4.3` đúng mốc gốc. |
| `git diff --cached --check` | PASS. |
| Docker build từ `Dockerfile.dev` | PASS, image `ospos-project2:push-20261122`; Composer install, npm ci và npm run build hoàn tất. |
| PHP lint các tệp PHP thay đổi/thêm mới | PASS. |
| PHPUnit toàn ứng dụng | Exit 0; 1.608 tests, 2.963 assertions; 0 errors, 0 failures; 4 skipped và 1 PHPUnit deprecation. Log tại [phpunit.txt](phpunit.txt). |
| Liên kết tệp cục bộ trong Markdown thay đổi | PASS. |
| Danh sách stage | Không có cấu hình `.env` cục bộ, `.local/`, dependency hoặc bản sao lưu cơ sở dữ liệu. |

## Môi trường và lệnh kiểm thử

- PHP 8.2.35, PHPUnit 11.5.57, MariaDB 10.11; dependencies theo lockfile.
- Cơ sở dữ liệu thử nghiệm `ospos_diagnostic_test` và cơ sở dữ liệu khôi phục `ospos_restore` nằm trên hai container riêng trong network tạm `ospos-push-check`.
- Chạy `vendor/bin/phpunit --no-coverage --display-phpunit-deprecations` trong image build mới. Cấu hình kết nối được truyền qua biến môi trường `MYSQL_HOST_NAME`, `MYSQL_DB_NAME`, `MYSQL_USERNAME`, `MYSQL_PASSWORD`; `ENCRYPTION_KEY` dùng khóa tạm riêng cho kiểm thử; `BACKUP_RESTORE_HOST` trỏ tới server khôi phục rỗng.
- Không chạy test trên dữ liệu demo 8080 hoặc 8081. Không sửa mã ứng dụng trong đợt chuẩn bị push này; cập nhật README và bổ sung kết quả kiểm tra tích hợp.

Lượt chạy đầu trong image sạch chưa truyền khóa mã hóa, kết thúc với 39 lỗi `Encrypter needs a starter key`. Sau khi xác định nguyên nhân cấu hình, kiểm tra riêng 6 ca CSV khách hàng đạt 23 assertions; chạy lại toàn bộ với khóa tạm cho kết quả ở bảng trên. Không ghi lượt đầu là PASS.

## Giới hạn kiểm tra

- Bốn ca kiểm tra tệp/thư mục không ghi được bị bỏ qua khi chạy container bằng quyền root. Một cảnh báo deprecation có sẵn ở metadata doc-comment của `OSPOSRulesTest::testValidPathStrict()`.
- PHP-CS-Fixer chạy ở chế độ `--dry-run`: 158/160 tệp ứng dụng trong danh sách thay đổi còn lệch định dạng. Đối chiếu đúng 158 tệp đã tồn tại ở HEAD trước bảo trì cũng báo 158/158 lệch định dạng. Vì vậy không ghi kiểm tra định dạng là PASS và không thực hiện định dạng lại hàng loạt trong đợt push này.
- Build có cảnh báo dependency cũ từ npm; không nâng dependency ngoài phạm vi 11 CR.
- Chưa kiểm tra máy quét hoặc máy in 58 mm thực tế. Việc tải mã lên GitHub không bao gồm cơ sở dữ liệu, thư viện cài đặt, các cấu hình riêng hoặc bản sao lưu.
