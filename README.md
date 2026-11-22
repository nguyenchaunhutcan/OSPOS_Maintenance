# Bảo trì phần mềm với Open Source POS

Project 2 của học phần CT244H Bảo trì phần mềm, Đại học Cần Thơ. Nhóm khảo sát một sản phẩm có sẵn, đề xuất thay đổi, thực hiện bảo trì và lưu bằng chứng kiểm thử.

**Sản phẩm được chọn:** Open Source Point of Sale (OSPOS) 3.4.3, viết bằng PHP và CodeIgniter 4, sử dụng MySQL/MariaDB.

**Trạng thái:** đã triển khai và kiểm chứng cục bộ 11 yêu cầu: 3 hiệu chỉnh lỗi, 3 thích ứng, 3 hoàn thiện và 2 dự phòng. Hồ sơ, mã nguồn, kiểm thử, minh chứng và slide đã được bổ sung. Thông tin thành viên, giảng viên và phê duyệt chính thức do nhóm hoàn thiện.

- [Giải thích ngắn 11 yêu cầu: đã làm gì, sửa gì, ở đâu](Giai_thich_11_yeu_cau_bao_tri.md)
- [Hướng dẫn thao tác và kịch bản demo 11 yêu cầu](Huong_dan_demo_11_yeu_cau_bao_tri.md)
- [PowerPoint báo cáo CT244H, 36 slide](CT244H%20%E2%80%93%20B%C3%A1o%20c%C3%A1o%20b%E1%BA%A3o%20tr%C3%AC%20OSPOS.pptx)
- [Bảng truy vết và kết quả từng CR](docs/maintenance/README.md)
- [Kiểm tra tích hợp trước khi push ngày 22/11/2026](evidence/integration/2026-11-22/verification.md): build đạt, PHPUnit 1.608 ca/2.963 assertions, không lỗi; 4 ca bỏ qua và 1 cảnh báo deprecation.

CR-005 được kiểm tra bằng dữ liệu máy quét mô phỏng. CR-006 có mô phỏng và bản xem trước PDF, chưa thử trên máy in 58 mm thực tế. CR-011 có kiểm tra khôi phục cơ sở dữ liệu riêng; chưa bao gồm khôi phục toàn bộ môi trường, tệp tải lên hay lịch sao lưu tự động.

## Cấu trúc

```text
.
├── Code/
│   └── ospos/                # Mã nguồn OSPOS, thay đổi bảo trì và kiểm thử
├── Yêu cầu/                  # Đề bài và biểu mẫu giảng viên cung cấp
├── Báo cáo/                  # Hướng dẫn hồ sơ bàn giao
├── CT244H – Báo cáo bảo trì OSPOS.pptx  # Slide báo cáo ở gốc dự án
├── Giai_thich_11_yeu_cau_bao_tri.md    # Tóm tắt thay đổi trong sản phẩm
├── docs/
│   ├── baseline.json         # Nguồn gốc và định danh phiên bản gốc
│   ├── setup.md              # Nhật ký và hướng dẫn chuẩn bị môi trường
│   ├── workflow.md           # Quy ước Git và quy trình làm việc
│   └── maintenance/          # Yêu cầu thay đổi và bảng truy vết
├── evidence/                 # Minh chứng trước và sau bảo trì
├── scripts/                  # Công cụ hỗ trợ repository
└── .github/                  # Mẫu issue, pull request và kiểm tra cấu trúc
```

Giữ tên ba thư mục ban đầu để nhóm thuận tiện đối chiếu với tài liệu học phần. Repository này chứa trực tiếp mã nguồn, không sử dụng submodule và chỉ cần clone một lần.

## Bắt đầu

```powershell
git clone https://github.com/nguyenchaunhutcan/BaoTriPhanMem.git
cd BaoTriPhanMem
git status
git tag --list
pwsh -File ./scripts/check-repository.ps1
```

Đọc [chuẩn bị môi trường](docs/setup.md) để xem nhật ký cài đặt ban đầu. Các lệnh Composer và npm chạy trong `Code/ospos`; lệnh Docker build và quản lý Git chạy ở gốc repository. Cấu hình `.env`, dữ liệu chạy thử, bản sao lưu SQL, thư viện cài đặt và cấu hình demo riêng trong `.local/` không được đưa lên GitHub.

Build mã nguồn hiện tại bằng một tên image riêng để giữ image dùng cho demo bản gốc:

```powershell
docker build -f Dockerfile.dev -t ospos-project2:maintenance .
```

`compose.dev.yml` ghi lại cấu hình cài đặt ban đầu và tên image `ospos-project2:3.4.3`; khi chạy bản bảo trì, cần cấu hình override image tương ứng. Bản demo gốc ở 8081 sử dụng môi trường và dữ liệu riêng trên máy thực hành, không tự khởi động khi clone repository.

## Phiên bản gốc

- Upstream: <https://github.com/opensourcepos/opensourcepos>
- Release: [3.4.3](https://github.com/opensourcepos/opensourcepos/releases/tag/3.4.3)
- Commit upstream: `35b68245a00bb66b40aea53e2be3478e4558854d`
- Mốc cục bộ: `baseline-ospos-3.4.3`

Tag baseline chứa ảnh chụp nguyên vẹn mã nguồn upstream dưới `Code/ospos`. Lịch sử làm bài bắt đầu bằng commit nhập bản gốc, tiếp theo là commit thiết lập repository. Thông tin máy đọc được nằm trong [baseline.json](docs/baseline.json).

```powershell
git diff baseline-ospos-3.4.3 -- Code/ospos
```

Lệnh trên cho biết mã nguồn đã thay đổi thế nào kể từ phiên bản gốc.

## Phạm vi học phần

Đề bài yêu cầu đề xuất tối thiểu 3 yêu cầu hiệu chỉnh lỗi, 3 thích ứng, 3 hoàn thiện và 2 dự phòng. Các yêu cầu CR-001 đến CR-011, phân tích tác động và kết quả thực tế được ghi trong `docs/maintenance/`; minh chứng trước và sau nằm trong `evidence/`.

Nội dung báo cáo gồm kế hoạch bảo trì, phân tích tác động, đặc tả, thiết kế và kiểm thử. Hồ sơ nộp gồm báo cáo Word, slide PowerPoint và kịch bản demo. Đọc đề bài gốc trong `Yêu cầu/` khi cần đối chiếu.

## Làm việc và kiểm tra

- [Quy trình Git](docs/workflow.md)
- [Hồ sơ và truy vết yêu cầu](docs/maintenance/README.md)
- [Quy ước lưu minh chứng](evidence/README.md)
- [Chuẩn bị báo cáo](Báo%20cáo/README.md)
- [Nguồn và giấy phép](THIRD_PARTY_NOTICES.md)

CI ở gốc repo chỉ kiểm tra cấu trúc và mốc bản gốc. Kiểm thử PHP của ứng dụng nằm trong `Code/ospos/tests/`. Kết quả từng đợt kiểm tra được ghi trong hồ sơ CR; các đợt có thể trùng ca kiểm thử, không cộng số lượng thành tổng ca độc lập. Kiểm thử có reset dữ liệu phải chạy trên cơ sở dữ liệu thử nghiệm riêng, không dùng dữ liệu demo ở 8080 hoặc 8081.
