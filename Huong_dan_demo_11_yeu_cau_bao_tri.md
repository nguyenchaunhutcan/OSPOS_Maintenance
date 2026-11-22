# Hướng dẫn demo 11 yêu cầu bảo trì OSPOS

Tài liệu dành cho người thuyết trình tự thao tác trên giao diện. Các kết quả dưới đây là **kết quả cần quan sát khi diễn tập**, không phải xác nhận rằng mọi bước vừa được chạy lại. Kết quả đã kiểm chứng và ảnh trước/sau nằm trong [hồ sơ 11 CR](docs/maintenance/README.md).

## 1. Chuẩn bị trước buổi demo

1. Chuẩn bị bản đã bảo trì tại [localhost:8080](http://localhost:8080). Khi muốn đối chiếu, yêu cầu mở thêm bản gốc tại [localhost:8081](http://localhost:8081). Tài liệu này không tự khởi động ứng dụng.
2. Đăng nhập bằng tài khoản thực hành có quyền Items, Sales, Receivings, Reports và Configuration. Dùng cửa sổ trình duyệt thường cho 8080 và cửa sổ ẩn danh hoặc hồ sơ khác cho 8081 để tách phiên đăng nhập.
3. Hai bản có cơ sở dữ liệu riêng. Chuẩn bị dữ liệu tương đương trên từng bản; ID mặt hàng, mã phiếu và số giao dịch có thể khác nhau. Không mặc định rằng `RECV 1` hay `POS 1` tồn tại ở cả hai bên.
4. Dùng tên dữ liệu bắt đầu bằng `Demo-`. Mỗi lần diễn tập lại, dùng hậu tố mới như `-02` nếu cần tạo mới, tránh nhập trùng mã vạch hoặc lẫn với dữ liệu cũ.
5. Mở sẵn [file giải thích thay đổi bên trong](Giai_thich_11_yeu_cau_bao_tri.md), PowerPoint báo cáo và ảnh minh chứng để giải thích sau mỗi thao tác.
6. Ghi lại Receipt Template đang dùng trước CR-006 để khôi phục sau buổi trình bày. Chuẩn bị hai CSV của CR-004 trước khi lên lớp.

Thứ tự đề xuất: CR-001 → CR-002 → CR-003 → CR-004 → CR-005 → CR-006 → CR-007 → CR-008 → CR-009 → CR-010 → CR-011. Có thể demo chính trên 8080; mở 8081 hoặc ảnh khảo sát để đối chiếu hành vi trước thay đổi.

### Các thao tác dùng chung

- **Tạo mặt hàng:** từ trang chính chọn **Items → New Item**. Nhập tên, Category, Wholesale Price, Retail Price, Tax 1, Quantity stock và Reorder Level theo từng kịch bản; cuộn trong cửa sổ để thấy các ô bên dưới, rồi **Submit**. Chọn Stock Type **Stock**, Item Type **Standard**, Receiving Quantity `1`.
- **Giá và thuế mặc định cho dữ liệu demo:** giá vốn `10000`, giá bán `15000`, Tax 1 tên `VAT`, tỷ lệ `0`. Nhập số không có dấu phân nhóm để tránh nhầm `15000` thành `150001`. Trên bản đã sửa, để cả hai ô Tax 2 trống. Trên bản gốc, khi chuẩn bị dữ liệu cho các CR khác, có thể nhập `OTHER / 0` để vượt lỗi Tax 2; riêng CR-001 phải để trống để tái hiện lỗi.
- **Sửa mặt hàng:** vào **Items**, tìm tên ở **Search**, bấm biểu tượng cây bút ở cuối đúng dòng; sửa dữ liệu rồi **Submit**. Không bấm nhầm ghim điều chỉnh tồn hoặc biểu tượng lịch sử.
- **Mở cấu hình từ trang chính:** **Office → Configuration**. Chọn tab cần thiết; muốn quay lại các module bán hàng thì chọn **Home** trên thanh menu.
- **Tìm dữ liệu cũ:** nếu danh sách không có giao dịch cần tìm, mở bộ chọn khoảng ngày, chọn **All Time**. Với khoảng tùy chỉnh, chọn ngày đầu rồi ngày cuối để khoảng hợp lệ trước khi **Apply**. Đối chiếu ngày ghi trên giao dịch, vì cấu hình múi giờ có thể khác giờ máy.
- **Kết thúc ca chỉ xem giỏ:** dùng **Cancel**, xác nhận nếu được hỏi. Bấm **Finish/Complete** sẽ ghi giao dịch thật vào dữ liệu demo.

## 2. CR-001 — Tax 2 tùy chọn và giữ đúng thứ tự thuế

**Loại:** Hiệu chỉnh lỗi. **Chuẩn bị:** tên mới `Demo-Thue-01`, danh mục `Demo`, tồn `0`.

1. Trên 8081, vào **Items → New Item**, điền dữ liệu chung, Tax 1 `VAT / 0`, để trống cả hai ô Tax 2; bấm **Submit**.
2. Quan sát lỗi từ chối lưu trên bản gốc, rồi đóng cửa sổ. Có thể dùng [ảnh KS-001](evidence/KS-001/) nếu không chạy bản gốc.
3. Trên 8080, làm lại cùng dữ liệu. Kết quả cần có: tạo thành công, danh sách chỉ có một mức thuế `0%`.
4. Bấm cây bút mở lại mặt hàng; kiểm tra Tax 1 vẫn là `VAT / 0`, Tax 2 trống.
5. Điền Tax 2 `OTHER / 0`, **Submit**, mở lại: `VAT` ở dòng 1, `OTHER` ở dòng 2.
6. Thử xóa riêng tỷ lệ của Tax 2 rồi **Submit**: phải báo thiếu tỷ lệ, không lưu thay đổi thiếu cặp. Điền lại `0` hoặc xóa cả hai ô rồi lưu; xóa cả cặp phải được chấp nhận.

**Câu thuyết trình:** “Em sửa xác thực theo cặp tên–tỷ lệ và lưu vị trí dòng thuế; dòng Tax 2 trống được bỏ qua, mức 0% vẫn hợp lệ.”

**Minh chứng cần chụp:** biểu mẫu Tax 2 trống và thông báo thành công; biểu mẫu mở lại có đúng thứ tự. [Chi tiết và vị trí sửa](docs/maintenance/CR-001.md).

## 3. CR-002 — Bulk Edit thực sự cập nhật thuế

**Loại:** Hiệu chỉnh lỗi. **Chuẩn bị trên từng bản:** hai mặt hàng `Demo-Bulk-A-01`, `Demo-Bulk-B-01`, danh mục `Demo-Bulk`, thuế ban đầu `VAT / 0`. Nếu bản gốc cần Tax 2 để tạo hàng thì dùng `OTHER / 0`.

1. Vào **Items**, Search `Demo-Bulk`, tích ô vuông bên trái đúng hai mặt hàng.
2. Bấm **Bulk Edit**. Để trống các trường không cần sửa; nhập Tax 1 `VAT / 5`, Tax 2 `OTHER / 7`, rồi **Submit**.
3. Trên 8081: đối chiếu hành vi cũ có thể báo thành công nhưng tỷ lệ không đổi; ảnh đã khảo sát nằm ở [KS-002](evidence/KS-002/).
4. Trên 8080: tải lại danh sách, kiểm tra cả hai mặt hàng có đủ `5%` và `7%`. Danh sách có thể hiển thị `7.00%, 5.00%`; mở bằng cây bút để kiểm tra đúng tên và thứ tự từng dòng.
5. Nếu có thời gian, chọn lại hai hàng, thử chỉ nhập tên thuế mà thiếu tỷ lệ: phải báo lỗi và giữ dữ liệu đã lưu.

**Câu thuyết trình:** “Em sửa cách ghép tên và tỷ lệ theo chỉ số dòng, đồng thời đưa cập nhật hàng và thuế vào cùng giao dịch; chỉ báo thành công sau khi ghi trọn vẹn.”

**Minh chứng cần chụp:** hai ô được chọn, dữ liệu Bulk Edit, kết quả thuế của cả hai dòng. [Chi tiết và vị trí sửa](docs/maintenance/CR-002.md).

## 4. CR-003 — Nhấn Enter nạp phiếu nhập vào giỏ trả

**Loại:** Hiệu chỉnh lỗi. **Chuẩn bị trên từng bản:** một phiếu nhập có thật, một mặt hàng, số lượng `2`, giá nhập `10000`.

**Nếu chưa có phiếu:** tạo mặt hàng mới `Demo-Phieu-01` với tồn `0`; vào **Receivings**, chọn Receiving Mode **Receive**, tìm và chọn mặt hàng, đặt Qty `2`, Cost `10000`, bấm biểu tượng cập nhật nếu vừa sửa dòng. Kiểm tra tổng `20000`, chọn Cash rồi **Finish**, xác nhận nếu được hỏi. Ghi lại mã `RECV …` trên biên lai. Dùng mã của chính bản đang mở.

1. Vào **Receivings**, chọn Receiving Mode **Return**.
2. Nhập mã phiếu vừa ghi, ví dụ `RECV 3`, vào ô **Find or Scan Item or Receipt**, nhấn **Enter**.
3. Bản gốc: lỗi `TypeError` do truyền chuỗi vào tham số `int`. Có thể đối chiếu [ảnh lỗi KS-003](evidence/KS-003/).
4. Bản 8080: giỏ nạp đúng mặt hàng, số lượng `-2`, giá nhập `10000`, tổng `-20000`; không còn trang lỗi.
5. Dừng ở giỏ để giải thích. Bấm **Cancel** khi kết thúc để giữ phiếu nhập cho lần demo tiếp theo. Nếu muốn lập phiếu trả thật bằng **Finish**, thực hiện một lần và ghi nhận tồn kho thay đổi; không lặp lại rồi coi dữ liệu vẫn như ban đầu.

**Câu thuyết trình:** “Em bổ sung bước tra mã phiếu thành ID số trong model, rồi truyền đúng kiểu vào thư viện. Việc nạp giỏ chỉ chuẩn bị trả hàng, chưa ghi giảm tồn.”

**Minh chứng cần chụp:** mã phiếu nguồn và giỏ trả sau Enter. [Chi tiết và vị trí sửa](docs/maintenance/CR-003.md).

## 5. CR-004 — Nhập được CSV dấu phẩy và chấm phẩy

**Loại:** Thích ứng. **Chuẩn bị:** hai tệp UTF-8 có cùng cấu trúc, tên hàng khác nhau để phân biệt kết quả.

1. Vào **Items → CSV Import → Download Import CSV Template (CSV)** để lấy mẫu theo cấu hình hiện tại.
2. Tạo bản dấu phẩy tên `Demo-CSV-dau-phay.csv` và bản dấu chấm phẩy tên `Demo-CSV-cham-phay.csv`. Giữ đầy đủ các cột kho/thuộc tính của mẫu. Không chỉ đổi đuôi tệp thành `.csv`.
3. Với cấu hình chỉ có kho `stock` và chưa thêm thuộc tính, có thể lưu hai ví dụ sau bằng trình soạn thảo văn bản. Nếu mẫu vừa tải có cột khác, dùng mẫu vừa tải thay cho việc chép nguyên ví dụ.

`Demo-CSV-dau-phay.csv`:

```csv
Id,Barcode,Item Name,Category,Supplier ID,Cost Price,Unit Price,Tax 1 Name,Tax 1 Percent,Tax 2 Name,Tax 2 Percent,Reorder Level,Description,Allow Alt Description,Item has Serial Number,Image,HSN,location_stock
0,,Demo-CSV-Phay-01,Demo-CSV,,10000,15000,VAT,0,,,1,Hang demo dau phay,,,,,0
```

`Demo-CSV-cham-phay.csv`:

```csv
Id;Barcode;Item Name;Category;Supplier ID;Cost Price;Unit Price;Tax 1 Name;Tax 1 Percent;Tax 2 Name;Tax 2 Percent;Reorder Level;Description;Allow Alt Description;Item has Serial Number;Image;HSN;location_stock
0;;Demo-CSV-ChamPhay-01;Demo-CSV;;10000;15000;VAT;0;;;1;Hang demo cham phay;;;;;0
```

4. Trên 8081, chọn tệp dấu chấm phẩy trong **CSV Import**, bấm **Submit**: đối chiếu thông báo tệp không có dữ liệu hoặc sai định dạng.
5. Trên 8080, nhập lần lượt hai tệp qua **CSV Import → Select file → Submit**. Kết quả cần có: mỗi lượt báo `Item CSV import successful.`.
6. Search `Demo-CSV` trong Items, kiểm tra đủ hai tên hàng, giá vốn `10000`, giá bán `15000`, tồn `0`. Không nhập lại tệp `Id = 0` nhiều lần rồi coi các dòng trùng tên là một mặt hàng.

**Câu thuyết trình:** “Em thay đổi bộ phân tích CSV để nhận dấu phân cách từ tiêu đề, rồi đọc toàn tệp theo dấu đã nhận; đây là thích ứng đầu vào từ nguồn xuất dữ liệu khác.”

**Minh chứng cần chụp:** lỗi trên bản gốc, thông báo thành công và hai mặt hàng sau nhập. [Chi tiết và vị trí sửa](docs/maintenance/CR-004.md).

## 6. CR-005 — Nhận mã máy quét có tiền tố AIM

**Loại:** Thích ứng. **Chuẩn bị:** một mặt hàng có Barcode `00012345`. Nếu `KhaoSat-MayQuet` đã mang mã này thì dùng lại; nếu chưa có, tạo `Demo-MayQuet-01` với mã trên và tồn `5`. Không tạo hai mặt hàng trùng Barcode.

1. Vào **Sales**, Register Mode **Sales Receipt**; bảo đảm giỏ trống.
2. Nhập mã gốc `00012345` vào ô tìm/quét, nhấn **Enter**: mặt hàng phải được tìm thấy. Bấm **Cancel** để bỏ giỏ đối chứng.
3. Nhập đúng chuỗi `]C000012345`, nhấn **Enter**. Chuỗi này là tiền tố `]C0` nối với mã `00012345`, giữ đủ các số 0.
4. Bản gốc: đối chiếu thông báo `Item add to Sale failed`. Bản 8080: giỏ phải có đúng mặt hàng với mã hiển thị `00012345`, Qty `1`.
5. Nếu mặt hàng cũ đang tồn `0`, cảnh báo thiếu tồn kho là cảnh báo nghiệp vụ riêng; ca này quan sát việc nhận đúng mã. Bấm **Cancel** sau demo, không thanh toán.
6. Có thể kiểm tra thêm ở **Receivings → Receive** bằng cùng chuỗi; dừng ở giỏ và **Cancel**.

**Câu thuyết trình:** “Em giữ ưu tiên tra nguyên mã; chỉ khi chưa tìm thấy mới bỏ tiền tố AIM để tra trường mã vạch, không làm mất số 0 đầu.”

**Minh chứng cần chụp:** chuỗi đã nhập và dòng hàng được tìm đúng. Đây là **mô phỏng bằng bàn phím**, chưa phải kiểm tra máy quét thực tế. [Chi tiết và vị trí sửa](docs/maintenance/CR-005.md).

## 7. CR-006 — Biên lai Short (58 mm) và xem trước khi in

**Loại:** Thích ứng. **Chuẩn bị:** một giao dịch đã hoàn tất có tên hàng dài; có thể dùng giao dịch đã khảo sát hoặc tạo mới trước buổi demo.

**Nếu cần tạo giao dịch:** tạo hàng `Demo-58mm-Vo-hoc-sinh-200-trang-bia-cung-ke-ngang`, giá bán `15000`, VAT `0`, tồn `1`. Vào **Sales**, thêm hàng, Qty `1`, Cash, Amount Tendered `15000`, **Add Payment → Complete**. Ghi lại Sale ID `POS …`. Thao tác này ghi giao dịch và giảm tồn demo.

1. Từ trang chính vào **Office → Configuration → Receipt**. Chọn Receipt Template **Default**, cuộn xuống cuối trang bấm **Submit**, chờ thông báo lưu thành công.
2. Chọn **Home → Sales → Daily Sales**. Mở khoảng ngày **All Time**, tìm giao dịch đã ghi. Bấm biểu tượng **$** ở cuối dòng, có nhãn khi rê chuột **Show receipt**, để mở biên lai. Không tìm “biên lai 1” trong tab cấu hình Receipt.
3. Quan sát bố cục Default và ghi nhớ mã phiếu, tên hàng, số lượng, tổng tiền.
4. Quay lại **Office → Configuration → Receipt**, chọn **Short (58 mm)**, cuộn xuống **Submit**. Mở lại cùng biên lai qua **Sales → Daily Sales** như bước 2.
5. Quan sát nội dung thu hẹp, tên hàng dài xuống dòng, tổng tiền và mã vạch nằm trong vùng biên lai; số liệu phải khớp mẫu Default.
6. Bấm **Print**, chọn **Save as PDF / Lưu dưới dạng PDF** để xem trước. Nếu trình duyệt hỗ trợ, mở cài đặt khác và bỏ **Headers and footers / Đầu trang và chân trang** để bỏ ngày/URL do trình duyệt tự thêm. Bấm **Cancel / Hủy** nếu chỉ cần xem trước.
7. Trên 8081, vào cùng tab Receipt để chỉ ra bản gốc chưa có lựa chọn **Short (58 mm)**. Sau buổi demo, khôi phục Receipt Template ban đầu nếu cần.

**Câu thuyết trình:** “Em thêm lựa chọn template và điều chỉnh tầng kết xuất: vùng nội dung tối đa 52 mm, tỷ lệ cột, xuống dòng và co mã vạch. Dữ liệu và công thức tính tiền dùng lại.”

**Giới hạn phải nói rõ:** xem trước PDF trên giấy A4 không chứng minh đã in thành công trên cuộn 58 mm. Dự án đã có mô phỏng khổ hẹp và xem trước PDF; chưa kiểm tra máy in 58 mm thực tế. [Chi tiết, ảnh và vị trí sửa](docs/maintenance/CR-006.md).

## 8. CR-007 — Lọc đúng một danh mục

**Loại:** Hoàn thiện. **Chuẩn bị trên từng bản:** `Demo-HT-A-01` thuộc `HT-VanPhong`; `Demo-HT-B-01` thuộc `HT-VanPhong-CaoCap`. Có thể dùng lại hai mặt hàng KhaoSat tương ứng nếu đã đúng danh mục.

1. Vào **Items**, Search `HT-VanPhong`: quan sát tìm chuỗi một phần có thể trả cả hai danh mục.
2. Trên 8080, tại bộ chọn **Category** trên thanh công cụ, chọn **All**: cả hai dòng còn xuất hiện.
3. Chọn **HT-VanPhong**: chỉ còn hàng thuộc đúng danh mục này; số dòng hiển thị phải khớp.
4. Chọn **HT-VanPhong-CaoCap**: chỉ còn hàng thuộc danh mục thứ hai.
5. Trên 8081, chỉ ra tìm chuỗi và việc chưa có bộ lọc Category mới. Kết thúc bằng cách trả Category về **All** và xóa Search để không ảnh hưởng ca sau.

**Câu thuyết trình:** “Em bổ sung điều kiện bằng cho Category trong truy vấn chung của dữ liệu và đếm tổng; vì vậy lọc và phân trang cùng dùng một điều kiện.”

**Minh chứng cần chụp:** All, danh mục thứ nhất và danh mục thứ hai. So sánh bằng vẫn theo collation hiện có của cơ sở dữ liệu. [Chi tiết và vị trí sửa](docs/maintenance/CR-007.md).

## 9. CR-008 — Báo cáo gợi ý số lượng cần nhập

**Loại:** Hoàn thiện. **Chuẩn bị:** `Demo-TonThap-01`, Stock Type **Stock**, Quantity stock `3`, Reorder Level `10`, kho `stock`. Có thể dùng `KhaoSat-HT-TonThap` nếu dữ liệu vẫn là `3 / 10`.

1. Từ trang chính chọn **Reports**.
2. Trong nhóm **Inventory Reports**, bấm **Low Inventory**.
3. Search đúng tên mặt hàng. Kiểm tra Quantity `3`, Reorder Level `10`, Stock Location `stock`.
4. Trên 8080, chỉ cột mới **Quantity to Replenish** có giá trị `7`. Trên 8081, đối chiếu cùng báo cáo chỉ có tồn và ngưỡng, chưa có cột gợi ý mới.
5. Quay lại Items nếu cần xác nhận tồn vẫn là `3`: xem báo cáo không tự cộng tồn hay tạo phiếu nhập.

**Câu thuyết trình:** “Em bổ sung dữ liệu suy ra `max(0, ngưỡng − tồn)` trong SQL theo từng mặt hàng và kho, rồi đưa trường mới qua controller ra báo cáo.”

**Minh chứng cần chụp:** một dòng báo cáo có `3`, `10`, `7` và kho. [Chi tiết và vị trí sửa](docs/maintenance/CR-008.md).

## 10. CR-009 — Preview CSV trước khi Submit

**Loại:** Hoàn thiện. **Chuẩn bị:** CSV đúng mẫu của CR-004 nhưng dùng tên **chưa tồn tại**, ví dụ `Demo-Preview-01`. Không dùng tên đã nhập ở CR-004 để kết luận việc xem trước có ghi dữ liệu hay không.

1. Vào **Items**, Search tên mới để xác nhận chưa có mặt hàng; sau đó xóa Search.
2. Bấm **CSV Import → Select file**, chọn tệp, rồi **Preview**.
3. Quan sát thông báo tổng số dòng và bảng có tiêu đề, tên hàng, giá vốn, giá bán. Cuộn ngang trong bảng để xem các cột bên phải.
4. Bấm **Remove**: tên tệp, bảng và thông báo xem trước phải được xóa. Đóng cửa sổ, Search lại tên mới: vẫn chưa có mặt hàng vì chưa Submit.
5. Mở CSV Import, chọn lại tệp, **Preview**, đối chiếu dữ liệu rồi **Submit**. Chờ báo thành công; Search lại tên để xác nhận chỉ bước này mới nhập hàng.
6. Trên 8081, đối chiếu cửa sổ CSV Import chưa có nút Preview và bảng xem trước. Nếu muốn diễn tập giới hạn 10 dòng, chuẩn bị tệp 12 dòng: bảng chỉ hiển thị 10 dòng đầu nhưng thông báo tổng là 12.

**Câu thuyết trình:** “Em tách endpoint xem trước chỉ đọc khỏi bước nhập ghi dữ liệu, trả tối đa 10 dòng để hiển thị. Preview kiểm tra cấu trúc, chưa thay cho mọi kiểm tra nghiệp vụ khi Submit.”

**Minh chứng cần chụp:** bảng Preview, trạng thái sau Remove, mặt hàng chỉ xuất hiện sau Submit. Không tuyên bố server chỉ đọc 10 dòng của tệp; bộ đọc vẫn phân tích tệp để biết tổng số dòng. [Chi tiết và vị trí sửa](docs/maintenance/CR-009.md).

## 11. CR-010 — Điều chỉnh tồn kho cùng nhật ký

**Loại:** Dự phòng. **Chuẩn bị:** một mặt hàng **mới** `Demo-DuPhong-01`, tồn `5`, kho `stock`. Không mặc định `KhaoSat-DP-TonKho` vẫn tồn 5: dữ liệu học trước đã được điều chỉnh lên 10.

1. Vào **Items**, Search mặt hàng, bấm biểu tượng **ghim** ở cuối dòng để mở **Update Inventory**.
2. Kiểm tra Current Quantity `5`, Stock location `stock`. Trong **Inventory to add or subtract**, nhập `2`, Comments `Demo-CR010-cong-2`, rồi **Submit**. Đây là số cộng thêm, không phải tồn đích.
3. Kiểm tra Quantity ở danh sách thành `7`.
4. Bấm biểu tượng **danh sách/lịch sử** cạnh ghim để mở **Inventory Count Details**. Kiểm tra Current Quantity `7` và có đúng một dòng mới `2`, đúng ghi chú và nhân viên.
5. Có thể cộng tiếp `3`, ghi chú `Demo-CR010-cong-3`: tồn thành `10`, lịch sử có thêm đúng một dòng `3`. Khi diễn tập lại trên cùng hàng, phải tính từ tồn hiện tại hoặc tạo hàng demo mới.
6. Giải thích rằng thao tác bình thường trên 8081 cũng có thể cho kết quả đúng. Để chứng minh phần dự phòng, mở [hồ sơ CR-010](docs/maintenance/CR-010.md), chỉ kết quả tạo lỗi tại từng lần ghi và hai tiến trình đồng thời; mở [InventoryTest.php](Code/ospos/tests/Models/InventoryTest.php) để chỉ các ca thực hiện.

**Câu thuyết trình:** “Em đưa ghi lịch sử và cộng tồn vào cùng transaction, dùng cùng kết nối và tái sử dụng phép cộng nguyên tử. Một lần ghi lỗi thì hoàn tác cả hai; hai lượt đồng thời không làm mất lượt cộng.”

**Phần kỹ thuật nếu giảng viên yêu cầu chạy lại:** chỉ chạy trong môi trường PHPUnit đã cấu hình cơ sở dữ liệu thử nghiệm riêng, có chữ `test` trong tên. Từ thư mục ứng dụng trong môi trường đó, dùng:

```sh
vendor/bin/phpunit --no-coverage tests/Models/InventoryTest.php
```

Lệnh kiểm tra cập nhật đồng thời và rollback khi có exception; các ca lỗi từng lần ghi qua endpoint còn nằm trong [ItemsControllerTest.php](Code/ospos/tests/Controllers/ItemsControllerTest.php). Không chạy lệnh với kết nối dữ liệu demo 8080/8081. Phần đối chứng tạo lỗi trước CR-010 đã dùng bản tích hợp CR-001–CR-009 trên cơ sở dữ liệu riêng, không được mô tả thành một phép thử vừa chạy trên 8081.

**Minh chứng cần chụp:** tồn trước/sau, ô ghi chú và dòng lịch sử; dùng kết quả kiểm thử để chứng minh rollback/đồng thời, vì ảnh cộng tồn bình thường chưa chứng minh được hai tính chất này.

## 12. CR-011 — Tải bản sao lưu và trình bày khôi phục thử

**Loại:** Dự phòng. **Chuẩn bị:** tài khoản có quyền Configuration; vị trí lưu backup riêng ngoài repository.

1. Từ trang chính chọn **Office → Configuration → Setup & Conf → System Info**.
2. Bấm **Backup Database**. Chờ trạng thái xuất dữ liệu rồi thông báo `Database backup download started.`.
3. Khi Chrome mở **Save As**, chọn thư mục riêng, giữ tên `ospos-backup-…sql.gz`, bấm **Save / Lưu**. Nếu trình duyệt tự tải thì mở **Ctrl+J** để tìm lượt tải.
4. Trong nhật ký tải xuống, kiểm tra tệp đã hoàn tất, có tên và nguồn từ `localhost:8080`. Mở thư mục chứa để kiểm tra tệp có kích thước lớn hơn 0.
5. Trên 8081, mở cùng trang để chỉ ra bản gốc chưa có nút Backup Database mới.
6. Mở [minh chứng khôi phục kỹ thuật](evidence/CR-011/after/verification.txt) và [DatabaseBackupTest.php](Code/ospos/tests/Libraries/DatabaseBackupTest.php). Trình bày việc đã khôi phục một bản tải qua HTTP vào cơ sở dữ liệu riêng và đối chiếu cấu trúc, dữ liệu, tồn cùng lịch sử; không khôi phục đè lên dữ liệu đang demo.

**Câu thuyết trình:** “Em bổ sung luồng xuất snapshot InnoDB bằng mariadb-dump, nén gzip, kiểm tra kết quả và dọn tệp tạm. Endpoint dùng quyền cấu hình và CSRF; bản sao lưu đã được kiểm tra khôi phục ở cơ sở dữ liệu riêng.”

**Phần kỹ thuật nếu cần chạy lại:** môi trường thử phải có `mariadb-dump`, client `mariadb`, kết nối test riêng và biến `BACKUP_RESTORE_HOST` trỏ tới server khôi phục có cơ sở dữ liệu `ospos_restore` rỗng. Sau khi chuẩn bị đủ, từ thư mục ứng dụng trong môi trường thử chạy:

```sh
vendor/bin/phpunit --no-coverage tests/Libraries/DatabaseBackupTest.php --filter testCreate_RestoresAllTablesAndInventoryIntoSeparateDatabase
```

Nếu chưa cấu hình server khôi phục, ca này có thể bị **Skipped**; không trình bày Skip là khôi phục thành công. Việc tải tệp thành công hoặc tệp lớn hơn 0 cũng chưa chứng minh tệp khôi phục được. Không gán kết quả khôi phục cũ cho tệp vừa tải nếu chưa kiểm tra chính tệp đó.

**Giới hạn:** backup này chỉ gồm cơ sở dữ liệu, không gồm source, `.env` hoặc uploads; chưa có lịch sao lưu tự động. Tệp chứa dữ liệu tài khoản/cấu hình, phải bảo quản riêng và không push lên GitHub. [Chi tiết và vị trí sửa](docs/maintenance/CR-011.md).

## 13. Chốt bài và ghi minh chứng

Mỗi CR nói theo bốn ý: **vấn đề trước thay đổi → sửa cơ chế nào, ở đâu → thao tác minh họa → kết quả và giới hạn**. Dùng file [giải thích 11 yêu cầu](Giai_thich_11_yeu_cau_bao_tri.md) để chỉ mã nguồn; thao tác và kiểm thử là bằng chứng xác nhận phần bảo trì.

| Nhóm | CR | Điểm cần chỉ ra |
|---|---|---|
| Hiệu chỉnh lỗi | 001–003 | Quy tắc Tax 2, ghép/lưu thuế Bulk Edit, hợp đồng kiểu dữ liệu của phiếu trả. |
| Thích ứng | 004–006 | Bộ đọc CSV, dữ liệu máy quét AIM, tầng kết xuất biên lai khổ hẹp. |
| Hoàn thiện | 007–009 | Truy vấn lọc Category, trường gợi ý nhập, luồng Preview chỉ đọc. |
| Dự phòng | 010–011 | Transaction và cộng tồn nguyên tử; sao lưu hỗ trợ phục hồi dữ liệu. |

Sau diễn tập: ghi lại kết quả thực tế, chụp đúng dữ liệu vừa thao tác; không ghi “đạt” cho bước chưa chạy. Hủy giỏ còn dang dở, trả bộ lọc về All, khôi phục mẫu biên lai nếu đã đổi và bảo quản backup riêng. Dữ liệu đã ghi bằng Submit/Finish/Complete vẫn còn trong cơ sở dữ liệu; dùng tên mới cho lần tiếp theo thay vì coi ứng dụng tự đặt lại.

[Kết quả kiểm tra tích hợp ngày 22/11/2026](evidence/integration/2026-11-22/verification.md) và [log PHPUnit](evidence/integration/2026-11-22/phpunit.txt) là minh chứng kỹ thuật đã lưu, không phải kết quả tự sinh từ việc đọc kịch bản này.
