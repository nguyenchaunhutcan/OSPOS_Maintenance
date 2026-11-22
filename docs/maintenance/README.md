# Hồ sơ bảo trì

Mỗi yêu cầu có mã duy nhất theo dạng `CR-001`. Nhóm lập hồ sơ sau khi khảo sát ứng dụng, không điền lỗi hoặc kết quả giả để đủ số lượng.

## Số lượng theo đề bài

| Loại bảo trì | Số yêu cầu đề xuất tối thiểu |
|---|---:|
| Hiệu chỉnh lỗi | 3 |
| Thích ứng | 3 |
| Hoàn thiện | 3 |
| Dự phòng | 2 |

## Nội dung hồ sơ

Mỗi yêu cầu cần có phiếu đề xuất, tiếp nhận, phân tích tác động và phê duyệt theo mẫu giảng viên. Phân tích nêu các mục tài liệu, module và tập tin bị ảnh hưởng; so sánh ít nhất hai giải pháp về cách làm, nhân lực, công cụ, thời gian và chi phí dự kiến.

Đặc tả và thiết kế phải phân biệt phần gốc với phần thêm, xóa, sửa. Test case ghi dữ liệu vào, đầu ra mong đợi, đầu ra thực tế và kết quả. Kết quả thực tế chỉ được điền sau khi chạy kiểm thử.

Có thể dùng issue template của repo để theo dõi yêu cầu. Biểu mẫu GitHub hỗ trợ quản lý công việc, không thay thế các tài liệu cần nộp.

## Bảng truy vết

| Mã CR | Loại bảo trì | Đặc tả | Thiết kế | File/commit | Test case | Minh chứng | Trạng thái |
|---|---|---|---|---|---|---|---|
| [CR-001](CR-001.md) | Hiệu chỉnh lỗi | [Quy tắc Tax 2](CR-001.md#yêu-cầu-thay-đổi) | [Kiểm tra và lưu từng dòng thuế](CR-001.md#phân-tích-tác-động) | [Items.php](../../Code/ospos/app/Controllers/Items.php) | [TC-001 đến TC-008](CR-001.md#kết-quả-kiểm-thử-sau-bảo-trì) | [Trước sửa](survey.md#minh-chứng) · [Sau sửa](../../evidence/CR-001/after/) | Đã sửa và kiểm chứng |
| [CR-002](CR-002.md) | Hiệu chỉnh lỗi | [Quy tắc Bulk Edit](CR-002.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Ghép dòng và lưu trong giao dịch](CR-002.md#phân-tích-tác-động-và-thiết-kế) | [Items.php](../../Code/ospos/app/Controllers/Items.php) | [CR-002-TC-01 đến TC-05](CR-002.md#kết-quả-kiểm-thử-và-phê-duyệt) | [Trước sửa](survey.md#minh-chứng-ks-002) · [Sau sửa](../../evidence/CR-002/after/) | Đã sửa và kiểm chứng |
| [CR-003](CR-003.md) | Hiệu chỉnh lỗi | [Quy tắc nạp phiếu trả](CR-003.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Tra mã phiếu rồi nạp giỏ](CR-003.md#phân-tích-tác-động-và-thiết-kế) | [Receivings.php](../../Code/ospos/app/Controllers/Receivings.php) · [Receiving_lib.php](../../Code/ospos/app/Libraries/Receiving_lib.php) · [Receiving.php](../../Code/ospos/app/Models/Receiving.php) | [CR-003-TC-01 đến TC-03](CR-003.md#kết-quả-kiểm-thử-và-phê-duyệt) | [Trước sửa](survey.md#minh-chứng-ks-003) · [Sau sửa](../../evidence/CR-003/after/) | Đã sửa và kiểm chứng |
| [CR-004](CR-004.md) | Thích ứng | [Nhập CSV theo hai dấu phân cách](CR-004.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Nhận diện từ hàng tiêu đề](CR-004.md#phân-tích-tác-động-và-thiết-kế) | [importfile_helper.php](../../Code/ospos/app/Helpers/importfile_helper.php) | [CR-004-TC-01 đến TC-03](CR-004.md#kết-quả-kiểm-thử-và-phê-duyệt) | [Trước thích ứng](survey.md#minh-chứng-ks-004) · [Sau thích ứng](../../evidence/CR-004/after/) | Đã triển khai và kiểm chứng |
| [CR-005](CR-005.md) | Thích ứng | [Mã Code 128 từ máy quét](CR-005.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Tra mã vạch theo định danh AIM](CR-005.md#phân-tích-tác-động-và-thiết-kế) | [Item.php](../../Code/ospos/app/Models/Item.php) · [Sales.php](../../Code/ospos/app/Controllers/Sales.php) · [Receivings.php](../../Code/ospos/app/Controllers/Receivings.php) | [CR-005-TC-01 đến TC-04](CR-005.md#kết-quả-kiểm-thử-và-phê-duyệt) | [Trước thích ứng](survey.md#minh-chứng-ks-005) · [Sau thích ứng](../../evidence/CR-005/after/) | Đã triển khai và kiểm chứng |
| [CR-006](CR-006.md) | Thích ứng | [Biên lai giấy cuộn 58 mm](CR-006.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Bố cục hẹp dựa trên Short](CR-006.md#phân-tích-tác-động-và-thiết-kế) | [receipt.php](../../Code/ospos/app/Views/sales/receipt.php) · [receipt.css](../../Code/ospos/public/css/receipt.css) | [CR-006-TC-01 đến TC-03](CR-006.md#kết-quả-kiểm-thử-và-phê-duyệt) | [Trước thích ứng](survey.md#minh-chứng-ks-006) · [Sau thích ứng](../../evidence/CR-006/after/) | Đã triển khai và kiểm chứng cục bộ qua mô phỏng và bản xem trước khi in. Chưa kiểm tra máy in thực tế |
| [CR-007](CR-007.md) | Hoàn thiện | [Lọc đúng danh mục](CR-007.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Lọc trên truy vấn chung](CR-007.md#phân-tích-tác-động-và-thiết-kế) | [Items.php](../../Code/ospos/app/Controllers/Items.php) · [Item.php](../../Code/ospos/app/Models/Item.php) · [manage.php](../../Code/ospos/app/Views/items/manage.php) | [CR-007-TC-01 đến TC-06](CR-007.md#tiêu-chí-chấp-nhận) | [Trước hoàn thiện](survey.md#minh-chứng-ks-007) · [Sau hoàn thiện](../../evidence/CR-007/after/) | Đã triển khai và kiểm chứng cục bộ bằng kiểm thử tự động và ảnh giao diện |
| [CR-008](CR-008.md) | Hoàn thiện | [Gợi ý nhập bổ sung](CR-008.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Tính chênh lệch theo từng kho](CR-008.md#phân-tích-tác-động-và-thiết-kế) | [Inventory_low.php](../../Code/ospos/app/Models/Reports/Inventory_low.php) · [Reports.php](../../Code/ospos/app/Controllers/Reports.php) | [CR-008-TC-01 đến TC-06](CR-008.md#tiêu-chí-chấp-nhận) | [Trước hoàn thiện](survey.md#minh-chứng-ks-008) · [Sau hoàn thiện](../../evidence/CR-008/after/) | Đã triển khai và kiểm chứng cục bộ bằng kiểm thử tự động và ảnh giao diện |
| [CR-009](CR-009.md) | Hoàn thiện | [Xem trước CSV](CR-009.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Endpoint chỉ đọc và bảng xem trước](CR-009.md#phân-tích-tác-động-và-thiết-kế) | [Items.php](../../Code/ospos/app/Controllers/Items.php) · [form_csv_import.php](../../Code/ospos/app/Views/items/form_csv_import.php) | [CR-009-TC-01 đến TC-06](CR-009.md#tiêu-chí-chấp-nhận) | [Trước hoàn thiện](survey.md#minh-chứng-ks-009) · [Sau hoàn thiện](../../evidence/CR-009/after/) | Đã triển khai và kiểm chứng cục bộ bằng kiểm thử tự động và thao tác Preview, Remove trên giao diện |
| [CR-010](CR-010.md) | Dự phòng | [Đồng bộ tồn và nhật ký](CR-010.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Giao dịch và cộng nguyên tử](CR-010.md#phân-tích-tác-động-và-thiết-kế) | [Items.php](../../Code/ospos/app/Controllers/Items.php) · [Inventory.php](../../Code/ospos/app/Models/Inventory.php) | [CR-010-TC-01 đến TC-06](CR-010.md#tiêu-chí-chấp-nhận) | [Khảo sát và lỗi mô phỏng](survey.md#minh-chứng-ks-010) · [Sau dự phòng](../../evidence/CR-010/after/) | Đã triển khai và kiểm chứng cục bộ qua kiểm thử tạo lỗi, chạy đồng thời và ảnh giao diện |
| [CR-011](CR-011.md) | Dự phòng | [Sao lưu và khôi phục thử](CR-011.md#hiện-trạng-và-yêu-cầu-thay-đổi) | [Xuất snapshot và nén SQL](CR-011.md#phân-tích-tác-động-và-thiết-kế) | [DatabaseBackup.php](../../Code/ospos/app/Libraries/DatabaseBackup.php) · [Config.php](../../Code/ospos/app/Controllers/Config.php) | [CR-011-TC-01 đến TC-06](CR-011.md#tiêu-chí-chấp-nhận) | [Trước thay đổi](survey.md#minh-chứng-ks-011) · [Sau dự phòng](../../evidence/CR-011/after/) | Đã triển khai và kiểm chứng cục bộ qua kiểm thử tự động, HTTP, khôi phục riêng và ảnh người dùng tải tệp |

Ba yêu cầu hiệu chỉnh lỗi và ba yêu cầu thích ứng đã được triển khai, kiểm chứng trên bản cục bộ. CR-006 đã có minh chứng bản xem trước khi in với tên hàng dài, kết quả khổ 58 mm được kiểm tra qua mô phỏng. Kiểm tra trên máy in thực tế chưa được thực hiện. Kết quả và thông tin phê duyệt được ghi trong từng hồ sơ.

CR-007 đã triển khai trên cổng 8080, đạt kiểm thử tự động và được người dùng kiểm chứng ba trường hợp chọn danh mục. Nhóm hoàn thiện hiện có 3 trong 3 yêu cầu đã triển khai và kiểm chứng cục bộ.

CR-008 đã triển khai trên cổng 8080, đạt kiểm thử tự động và được người dùng kiểm chứng trường hợp tồn 3, ngưỡng 10, gợi ý nhập bổ sung 7 trên giao diện.

CR-009 đã triển khai trên cổng 8080, đạt kiểm thử tự động và được người dùng kiểm chứng thao tác Preview cùng Remove trên giao diện. Phạm vi kiểm tra và các tình huống được rà soát ở mức mã nguồn được ghi trong hồ sơ CR-009.

CR-010 đã triển khai trên cổng 8080. Kiểm thử ghi lỗi có kiểm soát, rollback, gửi lại và hai tiến trình đồng thời đều đạt trong cơ sở dữ liệu thử nghiệm riêng. Người dùng đã xác nhận trên giao diện lượt cộng 3 từ tồn 7 thành 10 với đúng một dòng lịch sử mới.

CR-011 đã triển khai trên cổng 8080, đạt 34 ca kiểm thử, lượt tải HTTP và khôi phục vào cơ sở dữ liệu riêng. Bản tải qua kiểm tra HTTP khôi phục được 39 cấu trúc bảng, đối chiếu dữ liệu 38 bảng nghiệp vụ, tồn của mặt hàng 13 là 10 với 3 dòng lịch sử. Người dùng đã thực hành tải và gửi ảnh nhật ký Chrome ghi nhận tệp sao lưu từ cổng 8080. Nhóm dự phòng đã triển khai đủ 2 yêu cầu và có minh chứng kiểm chứng cục bộ.
