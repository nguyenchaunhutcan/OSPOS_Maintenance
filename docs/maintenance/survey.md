# Nhật ký khảo sát hiện trạng OSPOS

## KS-001 Kiểm tra dòng thuế thứ hai khi tạo mặt hàng

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 18/11/2026 |
| Phiên bản khảo sát | OSPOS 3.4.3, mốc Git `baseline-ospos-3.4.3` |
| Chức năng | Items → New Item |
| Trạng thái | Đã tái hiện và có ca đối chứng. Đây là ứng viên bảo trì hiệu chỉnh đang chờ xác nhận quy tắc nghiệp vụ. |

### Dữ liệu và thao tác

Cả hai lần thử dùng mặt hàng `KhaoSat-Thue-02` với giá vốn `10000`, giá bán `15000` và tồn kho `0`. Ở Tax 1, nhập tên `VAT` và tỷ lệ `0`.

1. Để trống cả tên lẫn tỷ lệ ở Tax 2, rồi nhấn **Submit**.
2. Giữ nguyên các dữ liệu khác, nhập tên `OTHER` và tỷ lệ `0` ở Tax 2, rồi nhấn **Submit**.

### Kết quả thực tế trên bản gốc

| Lần thử | Tên Tax 2 | Tỷ lệ Tax 2 | Kết quả quan sát |
| --- | --- | --- | --- |
| 1 | Trống | Trống | Hệ thống từ chối lưu và báo “Tax Name contains disallowed characters.” |
| 2 (đối chứng) | `OTHER` | `0` | Hệ thống lưu thành công. Mặt hàng xuất hiện trong danh sách với ID `2`, tồn kho `0` và hai mức thuế `0%`. |

### Nguyên nhân qua đọc mã nguồn

Biểu mẫu gửi tên và tỷ lệ thuế qua hai mảng `tax_names` và `tax_percents`. Hàm `validateItemFields()` dùng quy tắc `required` cho `tax_names.*`, nên tên ở mỗi dòng đều bị kiểm tra, kể cả khi cả hai ô Tax 2 đều trống. [Biểu mẫu tạo mặt hàng](../../Code/ospos/app/Views/items/form.php#L221) · [Quy tắc kiểm tra trong Items.php](../../Code/ospos/app/Controllers/Items.php#L702)

Lỗi thiếu tên và lỗi tên chứa ký tự không hợp lệ cùng dùng thông báo `Items.tax_name_invalid`. Vì vậy, thông báo trả về khiến người dùng khó biết cần điền gì. [Nội dung thông báo](../../Code/ospos/app/Language/en/Items.php#L111)

### Nhận xét và hướng đề xuất

Nhóm cần xác nhận Tax 2 có phải là dòng tùy chọn hay không. Nếu có, đề xuất kiểm tra theo từng cặp tên và tỷ lệ thuế. Dòng trống hoàn toàn được bỏ qua. Dòng nhập thiếu một ô cần thông báo đúng ô còn thiếu.

### Tiêu chí chấp nhận đề xuất

Các tiêu chí dưới đây áp dụng nếu nhóm thống nhất Tax 2 là tùy chọn. Đây là kết quả mong đợi cho bản sửa.

| Dữ liệu Tax 2 | Kết quả mong đợi |
| --- | --- |
| Tên và tỷ lệ đều trống | Lưu mặt hàng và bỏ qua dòng Tax 2. |
| Chỉ điền tên hoặc tỷ lệ | Từ chối lưu và báo rõ ô còn thiếu. |
| Tên là `OTHER`, tỷ lệ là `0` | Lưu mặt hàng và giữ mức thuế `0%`. |

### Minh chứng

1. [Biểu mẫu với Tax 2 để trống](../../evidence/KS-001/01-tax2-empty-input.png)
2. [Thông báo lỗi sau khi nhấn Submit](../../evidence/KS-001/02-tax2-empty-error.png)
3. [Đối chứng lưu thành công với Tax 2 đã điền](../../evidence/KS-001/03-tax2-filled-success.png)

## KS-002 Chỉnh sửa hàng loạt báo thành công nhưng thuế không đổi

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 21/11/2026 |
| Phiên bản khảo sát | OSPOS 3.4.3 cục bộ, đã áp dụng CR-001 cho biểu mẫu từng mặt hàng. Luồng Bulk Edit vẫn dùng mã gốc. |
| Chức năng | Items → Bulk Edit |
| Yêu cầu bảo trì | [CR-002](CR-002.md) |

### Dữ liệu và thao tác

Chọn `KhaoSat-Bulk-A` (ID `4`) và `KhaoSat-Bulk-B` (ID `5`). Cột **Tax Percent(s)** của mỗi mặt hàng ban đầu hiển thị `0.00%`. Mở **Bulk Edit**, nhập Tax 1 là `VAT / 5`, Tax 2 là `OTHER / 7`, giữ nguyên các trường còn lại rồi nhấn **Submit**.

| Kết quả mong đợi | Kết quả quan sát trước sửa |
| --- | --- |
| Lưu hai dòng thuế cho cả hai mặt hàng. Danh sách hiển thị hai tỷ lệ `5.00%` và `7.00%` ở mỗi dòng. | Hệ thống báo “You have successfully updated the selected item(s)”, nhưng cột **Tax Percent(s)** vẫn hiển thị `0.00%` ở cả hai dòng. |

Trong mã gốc, `postBulkUpdate()` dùng tỷ lệ thuế làm chỉ số để lấy tên và tỷ lệ. Hai giá trị `5` và `7` không khớp với vị trí dòng `0` và `1`, nên danh sách thuế cần lưu bị bỏ trống trong ca này.

### Minh chứng KS-002

1. [Biểu mẫu Bulk Edit với VAT 5% và OTHER 7%](../../evidence/KS-002/01-bulk-edit-thue-5-va-7.png)
2. [Thông báo cập nhật thành công](../../evidence/KS-002/02-bao-cap-nhat-thanh-cong.png)
3. [Danh sách vẫn hiển thị 0.00% ở cả hai mặt hàng](../../evidence/KS-002/03-hai-mat-hang-van-0-phan-tram.png)

Ca khảo sát đã được chạy lại sau khi sửa. Cả hai mặt hàng hiển thị đủ hai mức thuế và cơ sở dữ liệu xác nhận đúng tên, tỷ lệ. [Đối chiếu trước và sau sửa](CR-002.md#đối-chiếu-trước-và-sau-sửa)

## KS-003 Lỗi khi nạp phiếu nhập vào giỏ trả hàng

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 21/11/2026 |
| Phiên bản khảo sát | OSPOS 3.4.3 cục bộ, đã áp dụng CR-001 và CR-002. Luồng Receivings vẫn dùng mã gốc. |
| Chức năng | Receivings → Return |
| Yêu cầu bảo trì | [CR-003](CR-003.md) |

### Dữ liệu và thao tác

1. Hoàn tất phiếu nhập `RECV 1` cho mặt hàng thử `KhaoSat-Bulk-B`, số lượng `1`, quy cách đóng gói `x1`, giá nhập `$10,000.00` và để trống nhà cung cấp.
2. Quay lại **Receivings**, chuyển sang **Return**, nhập `RECV 1` và nhấn **Enter**.

| Kết quả mong đợi | Kết quả trước sửa |
| --- | --- |
| Nạp mặt hàng từ phiếu nhập vào giỏ trả với số lượng `-1`, giữ giá nhập và quy cách đóng gói. | Trang `/receivings/add` hiển thị `TypeError`. Hàm nạp phiếu nhận mã dạng chuỗi trong khi tham số khai báo là số nguyên. |

### Minh chứng KS-003

1. [Phiếu nhập RECV 1](../../evidence/KS-003/01-phieu-nhap-recv-1.png)
2. [Mã phiếu trong biểu mẫu Return](../../evidence/KS-003/02-nhap-ma-phieu-o-che-do-return.png)
3. [Lỗi TypeError sau khi nhấn Enter](../../evidence/KS-003/03-type-error-khi-nap-phieu-tra.png)

Sau khi sửa, cùng mã `RECV 1` nạp đúng mặt hàng vào giỏ trả. Hệ thống đã lưu phiếu trả `RECV 2` và cập nhật tồn kho từ `1` về `0` khi hoàn tất. [Đối chiếu trước và sau sửa](CR-003.md#đối-chiếu-trước-và-sau-sửa)

## KS-004 Nhập danh mục CSV phân cách bằng dấu chấm phẩy

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 21/11/2026 |
| Phiên bản khảo sát | OSPOS 3.4.3 cục bộ với CR-001 đến CR-003, trên cổng `8080` |
| Chức năng | Items → CSV Import |
| Yêu cầu bảo trì | [CR-004](CR-004.md) |

Hai tệp UTF-8 có BOM dùng cùng cấu trúc cột của OSPOS, gồm cột tồn kho `location_stock`. Tên mặt hàng khác nhau để theo dõi riêng kết quả nhập.

| Tệp thử | Mặt hàng | Kết quả trước khi thích ứng |
| --- | --- | --- |
| `KS-004-dau-phay.csv` | `KhaoSat-CSV-Phay` | OSPOS báo “Item CSV import successful.” Cơ sở dữ liệu có mặt hàng. |
| `KS-004-cham-phay.csv` | `KhaoSat-CSV-ChamPhay` | OSPOS báo “The uploaded CSV file has no data or is formatted incorrectly.” Cơ sở dữ liệu không có mặt hàng. |

### Minh chứng KS-004

1. [Tệp dấu phẩy nhập thành công](../../evidence/KS-004/01-nhap-csv-dau-phay-thanh-cong.png)
2. [Tệp dấu chấm phẩy bị báo sai định dạng](../../evidence/KS-004/02-csv-cham-phay-bao-sai-dinh-dang.png)

Sau khi thích ứng, cùng tệp dấu chấm phẩy nhập thành công và tạo mặt hàng `KhaoSat-CSV-ChamPhay` (ID `7`). [Đối chiếu trước và sau thích ứng](CR-004.md#đối-chiếu-trước-và-sau-thích-ứng)

## KS-005 Quét mã Code 128 có tiền tố AIM

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 21/11/2026 |
| Môi trường | OSPOS 3.4.3 cục bộ với CR-001 đến CR-004, trên cổng `8080` |
| Chức năng | Sales → Sales Receipt |
| Yêu cầu bảo trì | [CR-005](CR-005.md) |

Mặt hàng thử `KhaoSat-MayQuet` (ID `8`) có mã `00012345`, giá vốn `10000.00`, giá bán `150001.00` và tồn kho `0`. Hai ca dùng cùng mặt hàng và thử từ giỏ trống. Chuỗi có tiền tố được nhập bằng bàn phím để mô phỏng máy quét gửi định danh AIM. [Định danh AIM Code 128 theo Zebra](https://docs.zebra.com/us/en/scanners/general/sm72-ig/c-param-desc-programming-reference/r-param-desc-aim-code-identifiers.html)

| Dữ liệu nhập | Kết quả quan sát trước thích ứng |
| --- | --- |
| `00012345` | Giỏ có một dòng `KhaoSat-MayQuet`, số lượng `1`. OSPOS cảnh báo thiếu tồn kho. |
| `]C000012345` | OSPOS báo “Item add to Sale failed” và giỏ vẫn trống. |

### Minh chứng KS-005

1. [Biểu mẫu khai báo mã hàng](../../evidence/KS-005/01-bieu-mau-mat-hang-va-ma-vach.png)
2. [Thông báo tạo thành công](../../evidence/KS-005/02-tao-mat-hang-thanh-cong.png)
3. [Mặt hàng thử trong danh sách](../../evidence/KS-005/03-ban-ghi-mat-hang-thu.png)
4. [Mã gốc thêm được mặt hàng vào giỏ](../../evidence/KS-005/04-ma-vach-goc-them-duoc-vao-gio.png)
5. [Kết quả sau khi nhập mã có tiền tố](../../evidence/KS-005/05-ma-co-tien-to-khong-vao-gio.png)

Sau khi thích ứng, chuỗi mô phỏng `]C000012345` thêm đúng mặt hàng vào giỏ Sales, giữ nguyên số 0 đầu mã và số lượng `1`. [Đối chiếu trước và sau thích ứng](CR-005.md#đối-chiếu-trước-và-sau-thích-ứng)

## KS-006 Biên lai cho máy in giấy cuộn 58 mm

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 21/11/2026 |
| Môi trường | OSPOS 3.4.3 cục bộ với CR-001 đến CR-005, cổng `8080` |
| Chức năng | Configuration → Receipt và Sales → Daily Sales → Show Receipt |
| Yêu cầu bảo trì | [CR-006](CR-006.md) |

**Receipt Template** đang dùng **Default**. Đối chiếu mã nguồn cho thấy các lựa chọn có sẵn là **Default** và **Short**. Biên lai `POS 1` hiển thị **Vở kiểm thử**, đơn giá `$15,000.00`, số lượng `2` và tổng `$30,000.00`. Bố cục trước thích ứng trải ngang vùng nội dung trang.

Máy in giấy cuộn có vùng in nhỏ hơn khổ giấy. Ví dụ Epson TM-T20III có vùng in khoảng `52.6 mm` với cuộn khổ `58 mm`. Ca khảo sát dùng ảnh giao diện và tài liệu thiết bị. [Thông số Epson](https://files.support.epson.com/pdf/pos/bulk/tm-t20iii_trg_en_reva.pdf#page=81)

### Minh chứng KS-006

1. [Tab Receipt với mẫu Default](../../evidence/KS-006/01-cau-hinh-receipt-mac-dinh.png)
2. [Biên lai POS 1 trước thích ứng](../../evidence/KS-006/02-bien-lai-pos-1-truoc-thich-ung.png)

## KS-007 Tìm mặt hàng theo danh mục

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 22/11/2026 |
| Môi trường | OSPOS cục bộ với CR-001 đến CR-006, cổng `8080` |
| Chức năng | Items → Search |
| Yêu cầu bảo trì | [CR-007](CR-007.md), loại hoàn thiện |

Người dùng tạo hai mặt hàng và sửa danh mục của B để có hai giá trị khác nhau.

| ID | Tên mặt hàng | Danh mục |
| --- | --- | --- |
| 10 | KhaoSat-HT-A | HT-VanPhong |
| 11 | KhaoSat-HT-B | HT-VanPhong-CaoCap |

Sau khi nhập `HT-VanPhong` vào Search, bảng vẫn có cả A và B, tổng cộng 2 dòng. Thanh công cụ chưa có bộ chọn danh mục. Đối chiếu mã nguồn xác nhận Search dùng điều kiện khớp một phần chuỗi trên nhiều trường, gồm danh mục.

Nhu cầu hoàn thiện là bổ sung bộ chọn danh mục chính xác, kết hợp với Search và các bộ lọc hiện có, để người quản lý tìm trong từng nhóm hàng.

### Minh chứng KS-007

1. [Tìm HT-VanPhong trả về hai danh mục khác nhau](../../evidence/KS-007/01-tim-kiem-tra-ve-hai-danh-muc.png)

## KS-008 Số lượng cần nhập bổ sung cho hàng tồn thấp

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 22/11/2026 |
| Môi trường | OSPOS cục bộ trên cổng `8080` |
| Chức năng | Items và Reports → Inventory Reports → Low Inventory |
| Yêu cầu bảo trì | [CR-008](CR-008.md), loại hoàn thiện |

Người dùng khai báo mặt hàng `KhaoSat-HT-TonThap`, ID `12`, danh mục `HT-VanPhong`, tồn kho `3` và Reorder Level `10`. Ảnh biểu mẫu cập nhật cho thấy các giá trị trên. Sau khi mở Low Inventory và tìm đúng tên, bảng hiển thị một dòng với Quantity `3`, Reorder Level `10`, Stock Location `stock`.

Báo cáo hiện có năm cột tên hàng, mã vạch, số lượng, ngưỡng đặt hàng và vị trí kho. Người quản lý cần tự tính `10 - 3 = 7` khi chuẩn bị nhập bổ sung. Nhu cầu hoàn thiện là bổ sung cột tính sẵn số lượng cần nhập để đạt ngưỡng, theo từng mặt hàng tại từng kho.

### Minh chứng KS-008

1. [Biểu mẫu mặt hàng tồn 3 và ngưỡng 10](../../evidence/KS-008/01-mat-hang-ton-3-nguong-10.png)
2. [Báo cáo tồn kho thấp trước hoàn thiện](../../evidence/KS-008/02-bao-cao-truoc-hoan-thien.png)

## KS-009 Xem dữ liệu CSV trước khi nhập

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 22/11/2026 |
| Môi trường | OSPOS cục bộ trên cổng `8080` |
| Chức năng | Items → CSV Import |
| Yêu cầu bảo trì | [CR-009](CR-009.md), loại hoàn thiện |

Người dùng mở cửa sổ **Item Import from CSV**, chọn tệp `KS-004-dau-phay.csv`. Ảnh ghi nhận tên tệp, liên kết tải mẫu, các nút Change, Remove và Submit. Cửa sổ chưa có bước hiển thị tên cột, dữ liệu hoặc tổng số dòng từ tệp đã chọn.

Nhu cầu hoàn thiện là bổ sung bước xem trước để đối chiếu nội dung trước khi Submit, tái sử dụng bộ đọc CSV hiện có.

### Minh chứng KS-009

1. [CSV Import chỉ hiển thị tên tệp đã chọn](../../evidence/KS-009/01-csv-import-chi-hien-thi-ten-tep.png)

## KS-010 Tính nhất quán khi điều chỉnh tồn kho

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 22/11/2026 |
| Môi trường | OSPOS cục bộ trên cổng `8080` |
| Chức năng | Items → Update Inventory và Inventory Count Details |
| Yêu cầu bảo trì | [CR-010](CR-010.md), loại dự phòng |

Người dùng tạo mặt hàng `KhaoSat-DP-TonKho`, ID `13`, danh mục `KhaoSat-DuPhong`, tồn ban đầu `5`. Biểu mẫu Update Inventory ghi nhận Current Quantity `5`, số điều chỉnh `2` và Comments để trống. Sau Submit, danh sách hiển thị tồn `7`. Inventory Count Details có Current Quantity `7`, dòng khởi tạo `5` và dòng điều chỉnh `2`.

Luồng thao tác bình thường có kết quả phù hợp. Rà soát mã nguồn thấy controller ghi nhật ký và cập nhật tồn bằng hai thao tác riêng, đồng thời tính tồn mới từ giá trị vừa đọc. Nhu cầu bảo trì dự phòng là bảo đảm cả hai lần ghi cùng thành công hoặc cùng hoàn tác, kết hợp phép cộng nguyên tử cho các lượt điều chỉnh đồng thời.

Sau khảo sát giao diện, hai ca tạo lỗi từng lần ghi đã được chạy trên cơ sở dữ liệu thử nghiệm riêng. Bản trước CR-010 cho phép tăng tồn khi ghi nhật ký thất bại và giữ lại nhật ký khi ghi tồn thất bại. [Kết quả mô phỏng có kiểm soát](CR-010.md#kiểm-tra-có-chủ-đích-trên-bản-trước-cr-010)

### Minh chứng KS-010

1. [Biểu mẫu tạo mặt hàng với tồn 5](../../evidence/KS-010/01-tao-mat-hang-ton-5.png)
2. [Điều chỉnh cộng 2 từ tồn 5](../../evidence/KS-010/02-dieu-chinh-cong-2-tu-ton-5.png)
3. [Tồn kho sau điều chỉnh là 7](../../evidence/KS-010/03-ton-kho-sau-dieu-chinh-7.png)
4. [Lịch sử có dòng khởi tạo 5 và điều chỉnh 2](../../evidence/KS-010/04-lich-su-co-dong-cong-2.png)

## KS-011 Sao lưu cơ sở dữ liệu

| Thông tin | Chi tiết |
| --- | --- |
| Ngày khảo sát | 22/11/2026 |
| Môi trường | OSPOS cục bộ trên cổng 8080 |
| Chức năng | Office → Configuration → Setup & Conf → System Info |
| Yêu cầu bảo trì | [CR-011](CR-011.md), loại dự phòng |

Ảnh người dùng gửi cho thấy thông tin phiên bản, múi giờ, PHP, cơ sở dữ liệu và quyền thư mục. Trang System Info chưa có nút tải bản sao lưu cơ sở dữ liệu. Chưa có minh chứng sự cố mất dữ liệu thực tế. Nhu cầu dự phòng là bổ sung thao tác tạo tệp sao lưu, đồng thời kiểm chứng khả năng khôi phục vào cơ sở dữ liệu thử nghiệm riêng.

### Minh chứng KS-011

1. [System Info trước khi bổ sung nút sao lưu](../../evidence/KS-011/01-system-info-truoc-sao-luu.png)
