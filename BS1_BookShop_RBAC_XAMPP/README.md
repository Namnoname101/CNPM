# BOOK SHOP BS1 — RBAC 4 vai trò (PHP + MySQL + XAMPP)

**Trọng tâm môn Công nghệ phần mềm:** Phân quyền dựa trên vai trò (RBAC). Đây là dự án thực hành có nghiệp vụ Book Shop đơn giản để chứng minh quyền, không phải hệ thống thu tiền thật.

## 1. Yêu cầu môi trường
- Windows 10/11, XAMPP với Apache + MySQL/MariaDB.
- PHP 8.1+; bật `pdo_mysql`, `curl`, `openssl`, `fileinfo` và `session` trong php.ini.
- Máy có Internet khi dùng Google/Facebook OAuth thật.

## 2. Cài mới — khuyên dùng
1. Giải nén thư mục `BS1_BookShop_RBAC_XAMPP` trong ZIP vào `htdocs` của XAMPP. Ví dụ `C:\xampp\htdocs\BS1_BookShop_RBAC_XAMPP` hoặc `E:\xampp\htdocs\BS1_BookShop_RBAC_XAMPP`. Chỉ có một cấp thư mục dự án bên dưới `htdocs`.
2. Bật **Apache** và **MySQL** trong XAMPP.
3. Truy cập `http://localhost/phpmyadmin` → tab **Import** → chọn `sql/bookshop.sql` → Go. CSDL mới: **`bookshop_bs1_rbac`**.
4. Kiểm tra `config.php`: DB_NAME=`bookshop_bs1_rbac`, DB_USER=`root`, DB_PASS=`''` (tùy máy).
5. Mở `http://localhost/BS1_BookShop_RBAC_XAMPP/setup.php` → tạo dữ liệu tài khoản demo một lần.
6. Mở `http://localhost/BS1_BookShop_RBAC_XAMPP` hoặc `/login.php` để đăng nhập.
7. Chạy thiết lập trực tiếp trên máy XAMPP. Sau khi tạo tài khoản demo, xóa `setup.php` trong bản triển khai. Link thiết lập trên trang đăng nhập tự ẩn sau khi có tài khoản.

### 4 tài khoản demo (login bằng EMAIL + mật khẩu để thử)
| Vai trò | Email demo | Mật khẩu demo |
|---|---|---|
| Admin | admin@bookshop.test | Admin@123456 |
| Manager | manager@bookshop.test | Manager@123456 |
| Employee | employee@bookshop.test | Employee@123456 |
| Customer | customer@bookshop.test | Customer@123456 |

Người đăng ký mới sử dụng **số điện thoại 10 chữ số + mật khẩu** (không OTP), không yêu cầu email; mặc định Customer. Admin có thể tạo tài khoản bằng điện thoại hoặc email; email ở tài khoản demo dùng để tiện thử nghiệm. Không sử dụng các mật khẩu demo ngoài môi trường bài tập.

## 3. Nếu bạn đã dùng Book Shop V2 cũ và muốn giữ dữ liệu
1. Sao lưu database `bookshop_mini` bằng phpMyAdmin → Export. Nên sao lưu cả thư mục mã nguồn.
2. Đổi tên thư mục V2 thành thư mục khác để lưu bản dự phòng. Chép mã nguồn BS1 mới vào `htdocs/BS1_BookShop_RBAC_XAMPP`.
3. Trong phpMyAdmin, chọn database **`bookshop_mini`**, vào **SQL** chạy `sql/upgrade_from_v2.sql` **đúng một lần**. Không chạy `sql/bookshop.sql` lên database cũ.
4. Sửa `config.php`: `DB_NAME = 'bookshop_mini'`.
5. Mở `/login.php` đăng nhập tài khoản V2 cũ. `setup.php` sẽ tự khóa khi database đã có tài khoản.
6. Nếu bảng `user_roles` đã tồn tại do chạy dở migration, không chạy lại toàn bộ; cần khôi phục bản backup hoặc xử lý từng lệnh thiếu.

## 4. Bảng phân quyền áp dụng
| Chức năng (Right) | Admin | Manager | Employee | Customer |
|---|:---:|:---:|:---:|:---:|
| users.manage (tài khoản) | ✓ | | | |
| roles.manage (cấp quyền) | ✓ | | | |
| catalog.view (xem sách) | | ✓ | ✓ | ✓ |
| catalog.manage (thêm/sửa/ẩn/xóa sách đủ điều kiện) | | ✓ | | |
| inventory.adjust (tồn kho thủ công) | | ✓ | | |
| orders.view_all (xem đơn trong phạm vi) | | ✓ | ✓* | |
| orders.assign (phân công) | | ✓ | | |
| orders.process (trạng thái) | | ✓ | ✓* | |
| reports.view (thống kê) | | ✓ | | |
| customers.history (lịch sử Customer) | | ✓ | | |
| cart.manage (giỏ hàng) | | | | ✓ |
| orders.place / orders.own (đặt / theo dõi đơn) | | | | ✓ |

**\* Employee chỉ thấy và xử lý đơn `assigned_to` là ID của mình.** Customer chỉ thấy đơn có `user_id` của chính mình. Guest xem sách và dùng giỏ tạm trong Session, không được đặt hàng.

Admin có **hai quyền quản trị cố định**, không thừa kế toàn bộ quyền kinh doanh. Admin có thể bật/tắt quyền nghiệp vụ hợp lệ của 3 vai trò khác trên `roles.php`. Các quyền ngoài phạm vi nhiệm vụ của vai trò không thể cấp chỉ bằng sửa POST thủ công. Mọi trang và hành động POST đều đối chiếu `can()` tại backend.

**Xóa sách:** Bỏ chọn “Đang hiển thị để bán” để ẩn sách. Hệ thống cho xóa vĩnh viễn từ trang chỉnh sửa khi sách đã ẩn, tồn kho bằng 0 và chưa có lịch sử đơn hàng hoặc nhập/xuất kho. Sách từng phát sinh lịch sử dùng thao tác ẩn.

**Một tài khoản nhiều role:** `user_roles` lưu các role được cấp; thanh chọn role góc phải trên màn hình gọi `switch_role.php` (POST + CSRF). Quyền từ các role không được gộp tự động.

### Liên hệ sơ đồ của cô
- `User` → `users`: tài khoản, tên, email hoặc số điện thoại, password_hash (không lưu plaintext).
- `Role` → `roles`, `Right` → `permissions`.
- `User_Role` → `user_roles` (N:N).
- `Role_Right` → `role_permissions` (N:N).
- `Employee` → `employee_profiles`, `Customer` → `customer_profiles`.
- `auth_identities` lưu Google/Facebook Subject để liên kết nhiều phương thức vào cùng User.
- `users.role_id` tồn tại chỉ để tương thích database V2 cũ, **không dùng quyết định quyền**.

```mermaid
erDiagram
    USERS ||--o{ USER_ROLES : co
    ROLES ||--o{ USER_ROLES : gom
    ROLES ||--o{ ROLE_PERMISSIONS : duoc_cap
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : quy_dinh
    USERS ||--o{ AUTH_IDENTITIES : lien_ket
    USERS ||--o| CARTS : so_huu
    USERS ||--o{ ORDERS : dat
    ORDERS ||--|{ ORDER_ITEMS : gom
    BOOKS o|--o{ ORDER_ITEMS : duoc_dat
```

## 5. Đăng nhập Google/Facebook thật — KHÔNG có chế độ giả lập
Cần **App ID/Secret thật do bạn tự tạo**. Khi dùng bản GitHub, sao chép `oauth_config.sample.php` thành `oauth_config.php` trong thư mục dự án rồi điền thông tin trên máy của bạn. Git bỏ qua file cấu hình riêng này. Không gửi password/secret cho người khác. Trang đăng nhập hiển thị trạng thái “chưa được cấu hình” cho từng nhà cung cấp. Nút đăng nhập hiện khi đã điền cả ID và Secret.

**Google OAuth**
1. Vào [Google Cloud Console](https://console.cloud.google.com/apis/credentials). Tạo OAuth Client ID loại **Web application**. Cấu hình consent screen + test users nếu ứng dụng đang Testing.
2. Điền **Authorized redirect URI** chính xác:
   `http://localhost/BS1_BookShop_RBAC_XAMPP/oauth_google_callback.php`
3. Sao chép Client ID / Client Secret vào `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` trong `oauth_config.php`.
4. Kiểm tra `APP_URL = 'http://localhost/BS1_BookShop_RBAC_XAMPP'`.

**Facebook Login**
1. Tạo ứng dụng trong [Meta for Developers](https://developers.facebook.com/apps/) với use case Facebook Login, lấy App ID + App Secret.
2. **Quan trọng:** Facebook thường cần một URL callback **HTTPS hợp lệ**, `http://localhost` có thể bị Meta từ chối. Dùng HTTPS public tunnel đến Apache/XAMPP (ví dụ ngrok hoặc Cloudflare Tunnel). **Mở trang web bằng chính địa chỉ HTTPS tunnel từ đầu quá trình đăng nhập** để OAuth state/cookie thuộc cùng hostname, không bắt đầu ở localhost rồi trả callback về domain khác. Đặt `APP_URL='https://<dia-chi-tunnel>'` (chính URL dẫn đến gốc dự án; cấu hình tunnel để URL này thực sự đến đúng thư mục).
3. Trong Meta Facebook Login → **Valid OAuth Redirect URIs**, nhập chính xác `APP_URL + '/oauth_facebook_callback.php'`.
4. Điền `FACEBOOK_APP_ID`, `FACEBOOK_APP_SECRET`; chỉnh `FACEBOOK_GRAPH_VERSION` nếu Meta yêu cầu phiên bản Graph mới.
5. Khi Meta app vẫn ở Development mode, chỉ tài khoản được thêm vào vai trò Tester/Developer/Admin mới thử được; muốn người ngoài dùng cần cấu hình và được Meta chấp thuận theo chính sách ứng dụng.

**Không tự gộp tài khoản chỉ bởi email trùng:** Đăng nhập mạng xã hội chưa có liên kết có thể tạo Customer mới, hoặc vào **Hồ sơ → Liên kết Google/Facebook** từ tài khoản hiện tại sau khi đăng nhập đúng. Có thể thêm điện thoại+mật khẩu cho tài khoản Google/Facebook trong `profile.php`.

**Không OTP:** Số điện thoại + mật khẩu là đăng nhập nội bộ, **không có xác minh quyền sở hữu số**, không có khôi phục mật khẩu bằng SMS.

## 6. Luồng demo kiểm tra trước cô
1. **Admin** → `users.php`: tạo account Manager+Employee (cấp hai role trong cùng User), đăng xuất; tài khoản đó có chọn vai trò Manager↔Employee ở góc trên.
2. **Admin** → `roles.php`: bỏ chọn `reports.view` của Manager → thử `reports.php` dưới Manager => HTTP 403; bật lại => truy cập lại được.
3. **Customer/Guest** → `books.php`: xem sách, lọc/tìm kiếm, thêm giỏ. Guest đến Checkout phải login, giỏ tạm nhập vào giỏ account Customer.
4. **Customer** → đặt hàng cần họ tên, số điện thoại, địa chỉ → đơn tạo trong database, sách trừ tồn kho khi đặt trong Transaction, có khóa hàng `FOR UPDATE`.
5. **Manager** → `orders.php`: xem tất cả đơn và phân công cho một Employee đang hoạt động. Thử xác nhận khi đơn chưa phân công. Hệ thống giữ đơn ở trạng thái chờ xử lý. Đơn đang xử lý có thể đổi người phụ trách.
6. **Employee A** → `orders.php`: chỉ thấy đơn được giao A, chuyển `placed→confirmed→packing→shipped→delivered`. Employee B không mở được đơn A qua URL đoán ID.
7. **Manager** → `reports.php`: thấy tổng đơn, giá trị đặt hàng, giá trị đơn hoàn thành, biểu đồ, sách đặt nhiều, cảnh báo tồn kho; `customers.php` xem lịch sử từng khách. Admin không xem được hai trang này.
8. **Customer A** → `my_orders.php`: chỉ có đơn mình, không mở được đơn của Customer B.

**Thanh toán và hủy đơn** đã chủ ý loại khỏi phạm vi phiên bản này. Cột `payment_method` và trạng thái `cancelled` có thể còn trong database để giữ tương thích V2 cũ nhưng không có luồng mua/huỷ/phê duyệt mới.

## 7. Kiểm tra mã nguồn và giới hạn
- Chạy lệnh: `php tests/test_rules.php` (yêu cầu PHP CLI; test quy tắc thuần, không cần MySQL).
- Kiểm tra cú pháp: `php -l app.php` hoặc tất cả file PHP.
- Khi demo, import SQL vào database mới rồi chạy các luồng ở mục 6. Kiểm tra riêng Google và Facebook qua quy trình đăng nhập thật.
- Để xác nhận liên kết, đăng nhập Customer bằng số điện thoại, đặt một đơn thử, thêm một sách mới vào giỏ rồi liên kết từng nhà cung cấp trong **Hồ sơ**. Đăng xuất và đăng nhập lại bằng từng nhà cung cấp. Kiểm tra giỏ và mã đơn trước đó vẫn thuộc cùng tài khoản.
- Bảo mật demo: dùng `password_hash()`, PDO prepared statements, CSRF token, session regenerate, kiểm tra quyền và sở hữu dữ liệu server-side, OAuth state, các bí mật phải ở file cấu hình riêng. Không triển khai production trực tiếp khi chưa làm thêm rate limiting, chống brute force, HTTPS, audit/log và xác thực số điện thoại nếu nghiệp vụ cần.
