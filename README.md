# Bảo trì Open Source POS

[![Repository checks](https://github.com/nguyenchaunhutcan/BaoTriPhanMem/actions/workflows/repository-checks.yml/badge.svg?branch=main)](https://github.com/nguyenchaunhutcan/BaoTriPhanMem/actions/workflows/repository-checks.yml)

Dự án bảo trì [Open Source Point of Sale (OSPOS)](https://github.com/opensourcepos/opensourcepos) 3.4.3 trong học phần CT244H tại Đại học Cần Thơ. Ứng dụng hỗ trợ bán hàng, nhập hàng và quản lý tồn kho trên PHP, CodeIgniter 4 và MariaDB/MySQL.

[Chạy cục bộ](docs/setup.md) · [Mã nguồn](Code/ospos/) · [Kiểm thử](Code/ospos/tests/) · [Quy trình đóng góp](docs/workflow.md)

## Phạm vi bảo trì

| Nhóm | Thay đổi trong ứng dụng |
| --- | --- |
| Hiệu chỉnh lỗi | Lưu Tax 2 khi tạo, sửa và cập nhật hàng loạt mặt hàng. Nạp lại phiếu nhập khi trả hàng. |
| Thích ứng | Nhập CSV dùng dấu phẩy hoặc chấm phẩy, nhận mã vạch Code 128 có tiền tố AIM và thêm bố cục biên lai 58 mm. |
| Hoàn thiện | Lọc theo danh mục, gợi ý số lượng nhập bổ sung theo từng kho và xem trước dữ liệu CSV. |
| Dự phòng | Đồng bộ số lượng tồn với nhật ký điều chỉnh và tải bản sao lưu cơ sở dữ liệu. |

## Bắt đầu

```bash
git clone https://github.com/nguyenchaunhutcan/BaoTriPhanMem.git
cd BaoTriPhanMem
```

Xem [hướng dẫn Docker Compose](docs/setup.md) để cấu hình, build và chạy ứng dụng từ mã nguồn tại `localhost:8080`.

## Cấu trúc

| Đường dẫn | Nội dung |
| --- | --- |
| [`Code/ospos/app/`](Code/ospos/app/) | Mã ứng dụng và các thay đổi bảo trì |
| [`Code/ospos/tests/`](Code/ospos/tests/) | Kiểm thử tự động của ứng dụng |
| [`docs/`](docs/) | Hướng dẫn môi trường, quy trình Git và thông tin bản gốc |
| [`scripts/`](scripts/) · [`.github/`](.github/) | Kiểm tra cấu trúc repo và mẫu đóng góp |

## Phiên bản gốc và giấy phép

Tag `baseline-ospos-3.4.3` lưu cây mã nguồn của [bản phát hành OSPOS 3.4.3](https://github.com/opensourcepos/opensourcepos/releases/tag/3.4.3). Dùng lệnh sau để xem các thay đổi trên nhánh hiện tại kể từ bản gốc.

```bash
git diff baseline-ospos-3.4.3..HEAD -- Code/ospos
```

Xem [thông tin nguồn gốc](docs/baseline.json), [ghi nhận bản quyền](THIRD_PARTY_NOTICES.md) và [giấy phép OSPOS](Code/ospos/LICENSE).
