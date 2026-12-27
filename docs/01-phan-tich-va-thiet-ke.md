# PhoneStore — Phân tích và thiết kế

## 1. Sản phẩm và vấn đề

Khách khó so sánh giá, cấu hình và không biết máy còn hàng hay không nếu không gọi hoặc đến cửa hàng.
PhoneStore cho khách tìm, so sánh, đặt mua điện thoại (COD) và theo dõi đơn; cửa hàng quản lý sản phẩm,
tồn kho và đơn hàng ở một nơi.

## 2. Vai trò và use case

| Vai trò | Use case chính |
|---|---|
| Khách vãng lai | Xem, tìm, lọc, sắp xếp, so sánh (tối đa 3), thêm vào giỏ, đổi ngôn ngữ |
| Khách hàng (`customer`) | Mọi việc của khách vãng lai; đặt hàng COD, theo dõi/hủy đơn, đánh giá, sửa hồ sơ, đổi mật khẩu |
| Nhân viên (`staff`) | Xử lý đơn hàng, cập nhật tồn kho, xem hàng sắp hết. Không thấy doanh thu |
| Admin (`admin`) | Toàn quyền: sản phẩm, hãng, màu, đánh giá, tài khoản, báo cáo doanh thu, nhật ký |

## 3. Giả định, giới hạn, rủi ro

| # | Giả định | Lý do / cách đổi |
|---|---|---|
| A1 | "Phiên bản" = màu + dung lượng, đúng như yêu cầu. RAM là thông số của điện thoại; máy cùng tên nhưng khác RAM được tạo thành sản phẩm riêng | Đổi thì thêm `ram_gb` vào `product_variants` |
| A2 | Miễn phí vận chuyển; tổng đơn = tổng tiền hàng | Yêu cầu không nhắc đến phí ship |
| A3 | Tiền tệ luôn là VND ở mọi ngôn ngữ, chỉ đổi cách viết số | Thị trường Việt Nam |
| A4 | Giao hàng trong Việt Nam, số điện thoại di động Việt Nam | |
| A5 | Nhân viên/Admin được hủy đơn khi "Chờ xác nhận", "Đã xác nhận" hoặc "Đang giao" (giao thất bại), phải ghi lý do | Khách chỉ hủy được khi "Chờ xác nhận" |
| A6 | Doanh thu = tổng tiền các đơn **Hoàn thành**, tính theo ngày hoàn thành | COD: chỉ thu tiền khi giao xong |
| A7 | "Sắp hết hàng" = phiên bản đang bán có tồn ≤ `LOW_STOCK_THRESHOLD` (mặc định 5) | Sửa trong `.env` |
| A8 | "Mới nhất" = ngày ra mắt mới nhất | |
| A9 | Mỗi khách có một đánh giá cho mỗi sản phẩm và sửa lại được | |
| A10 | Phần K ghi 3 ngôn ngữ, Phần A ghi 5: làm đủ 5 (`vi`, `en`, `ja`, `zh-CN`, `ru`) | Phần A là yêu cầu riêng của dự án |
| A11 | Không bắt xác minh email khi đăng ký | MVP, thanh toán COD |

Rủi ro: hai khách cùng mua chiếc cuối cùng (xử lý bằng khóa dòng trong transaction); gửi mail phụ thuộc SMTP
của người triển khai; ảnh sản phẩm mẫu là hình minh họa tự vẽ, cần thay bằng ảnh thật.

## 4. Đặc tả chức năng

| ID | Chức năng | Vai trò | Mô tả | Đầu vào | Kết quả | Quyền | Tiêu chí nghiệm thu | Mức |
|---|---|---|---|---|---|---|---|---|
| F01 | Danh sách, lọc, sắp xếp | Tất cả | Lọc hãng, khoảng giá, RAM, dung lượng, còn hàng; sắp xếp | Query string | Danh sách phân trang | Công khai | Mọi sản phẩm trả về có ít nhất một phiên bản thỏa **đồng thời** giá + dung lượng + còn hàng | CORE |
| F02 | Tìm kiếm + gợi ý | Tất cả | Theo tên và hãng | Từ khóa | Kết quả / gợi ý JSON | Công khai | `%`, `_`, `'` trong từ khóa không gây lỗi, không khớp tràn | CORE |
| F03 | Chi tiết và phiên bản | Tất cả | Chọn màu, dung lượng | slug, `v` | Giá, tồn, ảnh theo phiên bản | Công khai | Đổi phiên bản thì giá/tồn đổi theo; chạy được cả khi tắt JS | CORE |
| F04 | So sánh | Tất cả | Tối đa 3 máy | product_id | Bảng so sánh | Công khai | Máy thứ 4 bị từ chối kèm thông báo | CORE |
| F05 | Giỏ hàng | Tất cả | Thêm, đổi số lượng, xóa; gộp khi đăng nhập | variant_id, qty | Giỏ cập nhật | Công khai | Số lượng không vượt tồn | CORE |
| F06 | Đặt hàng COD | Đã đăng nhập | Tạo đơn, trừ kho trong một transaction | Người nhận, SĐT, địa chỉ | Đơn "Chờ xác nhận" | `order.place` | Không oversell khi đặt đồng thời; gửi lại form không tạo đơn thứ hai | CORE |
| F07 | Theo dõi / hủy đơn | Đã đăng nhập | Xem đơn của mình, hủy | Mã đơn | Lịch sử; hoàn kho | Chủ đơn | Đơn người khác trả 404; đơn không còn "Chờ xác nhận" thì không hủy được | CORE |
| F08 | Đánh giá | Đã mua | 1–5 sao + nhận xét | rating, comment | Hiện ở trang sản phẩm | Có đơn hoàn thành | Chưa có đơn hoàn thành thì server trả 403 | CORE |
| F09 | Xử lý đơn | Staff, Admin | Tìm, lọc, chuyển trạng thái | Trạng thái, ghi chú | Lịch sử trạng thái | `orders.manage` | Chỉ chuyển đúng luồng; hủy thì hoàn kho đúng một lần | CORE |
| F10 | Tồn kho | Staff, Admin | Nhập thêm / giảm, xem lịch sử | delta, lý do | Tồn mới + bản ghi biến động | `stock.manage` | Tồn không âm; mỗi thay đổi có người thực hiện | CORE |
| F11 | Quản lý sản phẩm | Admin | Sản phẩm, phiên bản, ảnh, mô tả 5 ngôn ngữ | Form | Cập nhật ngay ngoài cửa hàng | `products.manage` | Sản phẩm đã có đơn chỉ ẩn được, không xóa được | CORE |
| F12 | Hãng, màu | Admin | CRUD | Form | | `products.manage` | Đang được dùng thì không xóa được | IMPORTANT |
| F13 | Báo cáo | Admin | Doanh thu theo tháng, bán chạy, sắp hết | Năm | Biểu đồ + bảng | `reports.view` | Số khớp tổng SQL các đơn hoàn thành | CORE |
| F14 | Tài khoản | Admin | Tạo, đổi vai trò, khóa | Form | | `users.manage` | Không tự hạ quyền/khóa mình; khóa thì phiên đang mở mất hiệu lực | CORE |
| F15 | Đăng ký, đăng nhập, quên mật khẩu, hồ sơ | Tất cả | | Form | | Công khai / chủ tài khoản | Không tiết lộ email tồn tại; token dùng một lần | CORE |
| F16 | 5 ngôn ngữ | Tất cả | Chuyển và nhớ ngôn ngữ | locale | | Công khai | Đủ key và đủ biến ở cả 5 ngôn ngữ (test tự động) | CORE |
| F17 | Kiểm duyệt đánh giá | Admin | Ẩn / hiện | | | `reviews.moderate` | Đánh giá ẩn không tính điểm trung bình | IMPORTANT |
| F18 | Nhật ký quản trị | Admin | Ai làm gì, khi nào | | | `audit.view` | Có bản ghi cho thao tác quản trị | IMPORTANT |
| F19 | SEO | Tất cả | title/description riêng, canonical, sitemap, robots | | | Công khai | Trang riêng tư có `noindex` | IMPORTANT |

Không áp dụng (theo yêu cầu): thanh toán online, chat, trả góp, thu cũ đổi mới, ứng dụng di động.

## 5. Luồng chính

```mermaid
stateDiagram-v2
    [*] --> pending: Khách đặt hàng (trừ kho)
    pending --> confirmed: Nhân viên xác nhận
    confirmed --> shipping: Giao hàng
    shipping --> completed: Đã giao, đã thu tiền
    pending --> cancelled: Khách hoặc nhân viên hủy (hoàn kho)
    confirmed --> cancelled: Nhân viên hủy (hoàn kho)
    shipping --> cancelled: Giao thất bại (hoàn kho)
    completed --> [*]
    cancelled --> [*]
```

Đặt hàng: giỏ → đăng nhập nếu chưa (giỏ được gộp) → thông tin nhận hàng → khóa các dòng phiên bản →
kiểm tra còn bán, đủ tồn, giá không đổi → tạo đơn, trừ kho, ghi biến động, xóa giỏ → commit.

## 6. Dữ liệu

```mermaid
erDiagram
    users ||--o{ orders : "đặt"
    users ||--o{ cart_items : "có"
    users ||--o{ reviews : "viết"
    users ||--o{ password_resets : "yêu cầu"
    users ||--o{ audit_logs : "thực hiện"
    brands ||--o{ products : "có"
    products ||--o{ product_translations : "mô tả"
    products ||--o{ product_images : "có"
    products ||--o{ product_variants : "có"
    products ||--o{ reviews : "nhận"
    colors ||--o{ color_translations : "tên"
    colors ||--o{ product_variants : "màu"
    colors ||--o{ product_images : "ảnh theo màu"
    product_variants ||--o{ cart_items : ""
    product_variants ||--o{ order_items : ""
    product_variants ||--o{ stock_movements : "biến động"
    orders ||--|{ order_items : "gồm"
    orders ||--|{ order_status_history : "lịch sử"
```

Kiểu dữ liệu, khóa và index: xem [database/schema.sql](../database/schema.sql).

Quy tắc xóa: đơn hàng, biến động kho, nhật ký không xóa. Sản phẩm/phiên bản đã có đơn thì chuyển "Ngừng bán".
Tài khoản thì khóa, không xóa. Hãng/màu chỉ xóa được khi chưa dùng.

Đa ngôn ngữ cho nội dung: mô tả sản phẩm và tên màu lưu theo từng ngôn ngữ, thiếu thì dùng tiếng Việt.
Đánh giá của khách giữ nguyên ngôn ngữ gốc, không tự dịch.

## 7. Ma trận quyền

| Quyền | Khách vãng lai | customer | staff | admin |
|---|:-:|:-:|:-:|:-:|
| Xem, tìm, so sánh, giỏ hàng | ✓ | ✓ | ✓ | ✓ |
| `order.place` và xem/hủy đơn **của mình** | – | ✓ | ✓ | ✓ |
| Đánh giá (cần đơn hoàn thành) | – | ✓ | ✓ | ✓ |
| `admin.access` | – | – | ✓ | ✓ |
| `orders.manage` | – | – | ✓ | ✓ |
| `stock.manage` | – | – | ✓ | ✓ |
| `products.manage` | – | – | – | ✓ |
| `reviews.moderate` | – | – | – | ✓ |
| `users.manage` | – | – | – | ✓ |
| `reports.view` | – | – | – | ✓ |
| `audit.view` | – | – | – | ✓ |

Nguồn duy nhất trong code: [config/permissions.php](../config/permissions.php).

## 8. Tình huống lỗi

| Tình huống | Xử lý |
|---|---|
| Hết hàng / không đủ khi đặt | Rollback, quay lại giỏ, báo tên máy và số còn lại |
| Giá đổi giữa lúc xem giỏ và lúc đặt | Không tạo đơn, hiện tổng mới để khách xác nhận lại |
| Gửi form đặt hàng hai lần | Khóa `idempotency_key` duy nhất: lần hai chuyển đến đơn đã tạo |
| Hai nhân viên cùng xử lý một đơn | Khóa dòng; người sau nhận thông báo trạng thái đã thay đổi |
| CSRF sai/hết hạn | 400, mời tải lại trang |
| Quá nhiều lần thử | 429 kèm thời gian chờ |
| Lỗi hệ thống | 500 thân thiện kèm mã lỗi; chi tiết chỉ nằm trong `storage/logs` |

## 9. Kiến trúc

`public/index.php → Router → Middleware → Controller → Service → Repository (PDO) → View/JSON`

- Service chỉ có ở nơi có nghiệp vụ nhiều bước (đơn hàng, giỏ, kho, xác thực, upload); CRUD đơn giản gọi thẳng Repository.
- Không dùng thư viện ngoài, không cần Composer.
- Form chạy được khi tắt JavaScript; JavaScript chỉ nâng cao trải nghiệm trên cùng endpoint.

## 10. Design system

Nền trắng, một màu nhấn xanh dương `#1257d6`, chữ `#101828`, ô ảnh sản phẩm nền xám rất nhạt để ảnh là phần nổi bật nhất.
Khoảng cách theo bội số 4px, bo góc 8/14px, đổ bóng chỉ dùng cho lớp nổi. Breakpoint 640 / 900 / 1200px, mobile first.
Token nằm trong `public/assets/css/base.css`.
