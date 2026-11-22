# Giải thích 11 yêu cầu bảo trì OSPOS

Tóm tắt thay đổi thực tế trong mã nguồn hiện tại, đối chiếu với bản gốc `baseline-ospos-3.4.3`. Mỗi mục nêu nguyên nhân, phần đã sửa, vị trí và cơ chế bên trong. Đường dẫn tính từ thư mục gốc Project 2.

## CR-001 — Tax 2 tùy chọn và thứ tự dòng thuế (Hiệu chỉnh lỗi)

- **Trước thay đổi:** Dòng Tax 2 trống vẫn đi qua quy tắc bắt buộc. Dữ liệu thuế chưa lưu vị trí nên mở lại có thể đảo Tax 1 và Tax 2.
- **Đã làm/sửa gì:** Bỏ cặp Tax 2 khi cả hai ô trống, báo thiếu nếu chỉ điền một ô, chấp nhận tỷ lệ 0. Thêm tax_position và đọc thuế theo vị trí biểu mẫu.
- **Ở đâu:** [Items.php](Code/ospos/app/Controllers/Items.php#L695) — `validateItemFields(), postSave()`; [Item_taxes.php](Code/ospos/app/Models/Item_taxes.php#L24) — `get_info()`; [AddItemTaxPosition.php](Code/ospos/app/Database/Migrations/20261121000000_AddItemTaxPosition.php#L9) — `up(), thêm cột items_taxes.tax_position`.
- **Bản chất bên trong:** Đồng bộ quy tắc xác thực với dữ liệu lưu, đồng thời giữ đúng vị trí Tax 1 và Tax 2.

## CR-002 — Lưu đúng thuế khi Bulk Edit (Hiệu chỉnh lỗi)

- **Trước thay đổi:** Bulk Edit dùng tỷ lệ thuế làm chỉ số mảng và bỏ qua kết quả lưu, nên có thể báo thành công dù thuế không đổi.
- **Đã làm/sửa gì:** Ghép tên và tỷ lệ theo chỉ số từng dòng, kiểm tra đủ cặp. Gói cập nhật hàng và thuế trong giao dịch, chỉ báo thành công sau commit, lỗi thì rollback.
- **Ở đâu:** [Items.php](Code/ospos/app/Controllers/Items.php#L1101) — `postBulkUpdate(), validateBulkUpdateTaxes()`; [Item_taxes.php](Code/ospos/app/Models/Item_taxes.php#L78) — `tái sử dụng save_multiple()`.
- **Bản chất bên trong:** Bảo đảm cập nhật hàng loạt trọn vẹn và phản hồi đúng kết quả ghi cơ sở dữ liệu.

## CR-003 — Nạp phiếu nhập vào giỏ trả hàng (Hiệu chỉnh lỗi)

- **Trước thay đổi:** Controller truyền chuỗi như RECV 1 vào hàm yêu cầu int, gây TypeError trước khi nạp giỏ.
- **Đã làm/sửa gì:** Thêm findReceiptId() để tra mã in hoặc mã tham chiếu thành ID số. Controller truyền ID cho thư viện, thư viện nạp dòng với số lượng đổi dấu và giữ giá gốc.
- **Ở đâu:** [Receivings.php](Code/ospos/app/Controllers/Receivings.php#L167) — `postAdd()`; [Receiving.php](Code/ospos/app/Models/Receiving.php#L55) — `findReceiptId()`; [Receiving_lib.php](Code/ospos/app/Libraries/Receiving_lib.php#L405) — `return_entire_receiving()`.
- **Bản chất bên trong:** Sửa hợp đồng kiểu dữ liệu giữa controller, model và thư viện xử lý phiếu.

## CR-004 — CSV có dấu phẩy hoặc dấu chấm phẩy (Thích ứng)

- **Trước thay đổi:** Bộ đọc mặc định dùng dấu phẩy, nên tệp dùng dấu chấm phẩy có cùng các cột bị hiểu sai định dạng.
- **Đã làm/sửa gì:** Đọc thử tiêu đề theo hai dấu phân cách, chọn cách khớp nhiều tên cột chuẩn hơn. Dùng dấu đó cho toàn tệp, xử lý BOM và từ chối dòng sai số cột.
- **Ở đâu:** [importfile_helper.php](Code/ospos/app/Helpers/importfile_helper.php#L49) — `get_csv_file()`.
- **Bản chất bên trong:** Thay đổi thuật toán phân tích đầu vào để thích ứng định dạng CSV của nguồn dữ liệu.

## CR-005 — Mã Code 128 có định danh AIM (Thích ứng)

- **Trước thay đổi:** Chuỗi máy quét mô phỏng có tiền tố ]C0 không khớp mã vạch được lưu trong cơ sở dữ liệu.
- **Đã làm/sửa gì:** Giữ ưu tiên tra nguyên mã. Khi chưa khớp và có ]C0, tra phần sau tiền tố theo trường mã vạch, giữ số 0 đầu. Truyền tùy chọn này qua luồng thêm hàng.
- **Ở đâu:** [Item.php](Code/ospos/app/Models/Item.php#L645) — `get_info_by_id_or_number()`; [Sales.php](Code/ospos/app/Controllers/Sales.php#L560) — `postAdd()`; [Receivings.php](Code/ospos/app/Controllers/Receivings.php#L167) — `postAdd()`; [Sale_lib.php](Code/ospos/app/Libraries/Sale_lib.php#L1044) — `add_item(), truyền allowCode128Prefix`; [Receiving_lib.php](Code/ospos/app/Libraries/Receiving_lib.php#L273) — `add_item(), truyền allowCode128Prefix`.
- **Bản chất bên trong:** Chuẩn hóa dữ liệu thiết bị khi tra cứu, đồng thời giữ cách tra chính xác của mã đã lưu.

## CR-006 — Kết xuất biên lai khổ 58 mm (Thích ứng)

- **Trước thay đổi:** Mẫu biên lai hiện có chưa có lựa chọn riêng với bố cục dành cho giấy cuộn 58 mm.
- **Đã làm/sửa gì:** Thêm mã template 58 mm và kiểm tra cấu hình. Dùng lại receipt_short, đổi tỷ lệ cột, giới hạn vùng nội dung 52 mm, cho tên dài xuống dòng và co mã vạch.
- **Ở đâu:** [Sale_lib.php](Code/ospos/app/Libraries/Sale_lib.php#L111) — `RECEIPT_TEMPLATE_58_MM, danh sách mẫu hợp lệ`; [Config.php](Code/ospos/app/Controllers/Config.php#L1005) — `postSaveReceipt()`; [receipt_config.php](Code/ospos/app/Views/configs/receipt_config.php#L24) — `lựa chọn mẫu`; [receipt.php](Code/ospos/app/Views/sales/receipt.php#L13) — `chọn nhánh kết xuất`; [receipt_short.php](Code/ospos/app/Views/sales/receipt_short.php#L20) — `bố cục và tỷ lệ cột`; [receipt.css](Code/ospos/public/css/receipt.css#L66) — `giới hạn kích thước và quy tắc in`.
- **Bản chất bên trong:** Thích ứng tầng kết xuất và đường chọn template với khổ giấy. Nghiệp vụ tính tiền dùng lại.
- **Phạm vi cần nói đúng:** Dockerfile.dev còn cập nhật timestamp template sau build để tránh tham chiếu CSS cũ trong image Docker. Đã kiểm chứng bằng mô phỏng và bản xem trước PDF, chưa in trên máy 58 mm thực tế.

## CR-007 — Lọc đúng danh mục mặt hàng (Hoàn thiện)

- **Trước thay đổi:** Search tìm chuỗi một phần, nên HT-VanPhong cũng trả về HT-VanPhong-CaoCap.
- **Đã làm/sửa gì:** Controller nhận và kiểm tra category. Model thêm điều kiện so sánh bằng vào truy vấn chung cho cả lấy dòng và đếm tổng. View gửi bộ lọc cùng yêu cầu AJAX.
- **Ở đâu:** [Items.php](Code/ospos/app/Controllers/Items.php#L75) — `getIndex(), getSearch()`; [Item.php](Code/ospos/app/Models/Item.php#L425) — `search(), điều kiện category; get_categories()`; [manage.php](Code/ospos/app/Views/items/manage.php#L1) — `bộ chọn và tham số AJAX`.
- **Bản chất bên trong:** Thay đổi điều kiện truy vấn phía máy chủ để dữ liệu và phân trang cùng khớp danh mục.
- **Phạm vi cần nói đúng:** Phép so sánh bằng tuân theo collation cơ sở dữ liệu hiện có. Không tuyên bố đây là so sánh nhị phân phân biệt mọi chữ hoa/chữ thường.

## CR-008 — Gợi ý số lượng cần nhập bổ sung (Hoàn thiện)

- **Trước thay đổi:** Low Inventory chỉ đưa tồn và ngưỡng, người quản lý phải tự tính phần thiếu.
- **Đã làm/sửa gì:** Thêm biểu thức GREATEST(0, reorder_level - quantity) trong SQL theo từng hàng và kho. Reports nhận trường mới, định dạng số và đưa vào bảng báo cáo.
- **Ở đâu:** [Inventory_low.php](Code/ospos/app/Models/Reports/Inventory_low.php#L18) — `getDataColumns(), getData()`; [Reports.php](Code/ospos/app/Controllers/Reports.php#L2098) — `inventory_low()`.
- **Bản chất bên trong:** Bổ sung dữ liệu suy ra trong truy vấn báo cáo, hỗ trợ cả tồn âm và số lượng thập phân.
- **Phạm vi cần nói đúng:** Báo cáo chỉ đọc dữ liệu. Gợi ý 7 khi tồn 3 và ngưỡng 10 không tự tạo phiếu nhập hay tự cộng tồn.

## CR-009 — Xem trước dữ liệu CSV trước khi nhập (Hoàn thiện)

- **Trước thay đổi:** Người dùng chỉ thấy tên tệp trước Submit, chưa đối chiếu được nội dung trong cửa sổ nhập.
- **Đã làm/sửa gì:** Thêm endpoint đọc tệp, kiểm tra tiêu đề và trả tối đa 10 dòng xem trước cùng tổng số dòng. View dựng bảng bằng text() và bỏ phản hồi cũ khi đổi tệp.
- **Ở đâu:** [Items.php](Code/ospos/app/Controllers/Items.php#L1197) — `postPreviewCsvFile()`; [form_csv_import.php](Code/ospos/app/Views/items/form_csv_import.php#L38) — `Preview, previewVersion và dựng bảng`; [importfile_helper.php](Code/ospos/app/Helpers/importfile_helper.php#L49) — `tái sử dụng bộ đọc và kiểm tra tiêu đề`.
- **Bản chất bên trong:** Tách bước xem trước chỉ đọc khỏi bước nhập ghi dữ liệu. Tái sử dụng bộ đọc CSV hiện có.
- **Phạm vi cần nói đúng:** Tệp được phân tích để biết tổng số dòng, phản hồi chỉ giới hạn 10 dòng. Không mô tả nhầm rằng server chỉ đọc 10 dòng của tệp. Trường hợp phản hồi cũ được rà soát mã nguồn, chưa có thử nghiệm giao diện điều khiển độ trễ.

## CR-010 — Đồng bộ tồn kho và nhật ký điều chỉnh (Dự phòng)

- **Trước thay đổi:** Ghi nhật ký và tồn riêng dễ lệch khi một lần ghi thất bại. Tính tồn mới từ giá trị vừa đọc còn có thể ghi đè lượt cập nhật đồng thời.
- **Đã làm/sửa gì:** Thêm adjustQuantity() ghi nhật ký và cộng tồn trong một giao dịch, dùng cùng kết nối. Tái sử dụng changeQuantity() với upsert cộng nguyên tử, lỗi thì rollback.
- **Ở đâu:** [Inventory.php](Code/ospos/app/Models/Inventory.php#L30) — `adjustQuantity(), phương thức mới`; [Items.php](Code/ospos/app/Controllers/Items.php#L1064) — `postSaveInventory()`; [Item_quantity.php](Code/ospos/app/Models/Item_quantity.php#L93) — `tái sử dụng changeQuantity(), không viết mới phương thức này`.
- **Bản chất bên trong:** Hai lần ghi cùng thành công hoặc cùng hoàn tác, đồng thời tránh mất lượt cộng tồn.

## CR-011 — Sao lưu cơ sở dữ liệu và khôi phục thử (Dự phòng)

- **Trước thay đổi:** Trang System Info chưa có luồng tải bản sao lưu cơ sở dữ liệu cho người có quyền cấu hình.
- **Đã làm/sửa gì:** Thêm DatabaseBackup gọi mariadb-dump với snapshot InnoDB, nén luồng thành gzip, kiểm tra lỗi và dọn tệp tạm. Endpoint POST dùng quyền và CSRF hiện có để tải tệp.
- **Ở đâu:** [DatabaseBackup.php](Code/ospos/app/Libraries/DatabaseBackup.php#L18) — `create(), lớp mới`; [Config.php](Code/ospos/app/Controllers/Config.php#L76) — `postBackupDatabase(), endpoint mới`; [system_info.php](Code/ospos/app/Views/configs/system_info.php#L12) — `biểu mẫu tải và trạng thái`; [Dockerfile.dev](Dockerfile.dev#L10) — `bổ sung mariadb-client`.
- **Bản chất bên trong:** Bổ sung khả năng phục hồi dữ liệu. Chỉ trả bản sao lưu sau khi xuất và nén thành công.
- **Phạm vi cần nói đúng:** Đã khôi phục thử vào cơ sở dữ liệu riêng. Phạm vi là cơ sở dữ liệu, không gồm mã nguồn, .env hay uploads. Cần tránh thay đổi cấu trúc bảng trong lúc xuất. Trong học phần, đây là biện pháp dự phòng hỗ trợ phục hồi dữ liệu.

## Cách trình bày trước lớp

Với mỗi CR, trình bày theo thứ tự: vấn đề ban đầu, thay đổi mã/hàm hoặc dữ liệu, cơ chế giúp đạt yêu cầu, rồi mới đến ảnh và kết quả kiểm thử. Kiểm thử xác nhận thay đổi, không thay thế phần giải thích bảo trì.

CR-006 chủ yếu tác động tầng kết xuất biên lai. CR-011 bổ sung cơ chế sao lưu để hỗ trợ phục hồi. Không mô tả hai yêu cầu này thành thay đổi thuật toán tính tiền. Các chi tiết thiết kế và kết quả đã chạy nằm trong [hồ sơ CR-001 đến CR-011](docs/maintenance/README.md).
