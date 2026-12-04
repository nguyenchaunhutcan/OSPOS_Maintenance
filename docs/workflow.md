# Quy trình đóng góp

## Làm việc trên một nhánh riêng

`main` là nhánh tích hợp của dự án. Tạo nhánh từ `main` cho từng thay đổi và liên kết issue hoặc mã yêu cầu tương ứng trong pull request. Dùng [mẫu yêu cầu thay đổi](../.github/ISSUE_TEMPLATE/change-request.yml) để mô tả hành vi hiện tại và kết quả mong muốn.

```powershell
git switch main
git switch -c fix/CR-012-short-description
```

Dùng tiền tố như `fix`, `feat` hoặc `docs` để mô tả mục đích commit. Giữ nguyên tag `baseline-ospos-3.4.3` và phần ghi nguồn OSPOS trong ứng dụng.

## Rà soát trước khi mở pull request

```powershell
git diff --check
pwsh -File ./scripts/check-repository.ps1
```

`git diff --check` phát hiện lỗi khoảng trắng trong bản sửa. Script PowerShell kiểm tra cấu trúc repo và đối chiếu cây nguồn trong tag với định danh upstream.

Với thay đổi ứng dụng, dùng [bộ kiểm thử OSPOS](../Code/ospos/tests/) trên cơ sở dữ liệu thử nghiệm riêng. Ghi lệnh đã chạy, kết quả thực tế và giới hạn kiểm chứng vào [mẫu pull request](../.github/PULL_REQUEST_TEMPLATE.md).
