# Trình bày BS1 – Phân quyền (dự kiến 5–8 phút)

**Giới thiệu:** Hệ thống bán sách PHP/MySQL dùng RBAC, 4 role Admin/Manager/Employee/Customer.

**Bảng chính:** `users` ⇄ `user_roles` ⇄ `roles` ⇄ `role_permissions` ⇄ `permissions`. `employee_profiles`, `customer_profiles` lưu dữ liệu riêng theo nghiệp vụ; `auth_identities` lưu định danh OAuth. Quyền không được hard-code trong giao diện. Admin chỉ quản lý tài khoản và cấp quyền.

**Demo 1 (trọng tâm):** Đăng nhập Admin → mở ma trận quyền → bỏ `reports.view` của Manager → đăng nhập Manager → xem menu không còn Thống kê → gõ thẳng `/reports.php` cũng bị HTTP 403 → Admin cấp lại quyền → Manager mở báo cáo được.

**Demo 2 (một User nhiều role):** Admin chọn cả Manager + Employee cho một tài khoản → đăng nhập → chọn Manager, thấy báo cáo/đơn của toàn cửa hàng; chọn Employee, chỉ thấy đơn được phân công. Khi role hiện tại là Employee không có quyền quản lý sách hoặc tài khoản.

**Demo 3 (phạm vi dữ liệu):** Customer A mua sách → Manager phân công Employee A → Employee B không mở được đơn của Employee A bằng URL ID. Customer B cũng không xem được đơn của Customer A.

**Demo 4 (nghiệp vụ minh họa):** Guest có thể thêm giỏ → login Customer → đặt hàng (bắt buộc họ tên/điện thoại/địa chỉ) → MySQL trừ tồn kho khi đặt → Manager phân công → Employee chuyển từng trạng thái → Manager xem thống kê/lịch sử khách hàng.

**Demo danh mục:** Manager tạo sách với giá 65.500 đ, lọc theo nhà xuất bản, chỉnh sửa rồi ẩn. Với sách thử có số lượng 0 và chưa phát sinh lịch sử, mở lại trang chỉnh sửa để xóa.

**Google/Facebook:** cần app credentials thật; demo login Google sau khi cấp credentials, Facebook qua HTTPS tunnel nếu localhost bị Meta hạn chế. Không có fake OAuth. Số điện thoại+mật khẩu không OTP theo yêu cầu.

**Câu giảng viên có thể hỏi:**
- Vì sao cần `User_Role`? Vì một User có thể nhiều Role, thay đổi mà không tạo account mới.
- Vì sao có `Role_Right`? Admin chỉnh quyền động mà không sửa PHP code.
- Vì sao chỉ ẩn nút chưa đủ? Người khác vẫn có thể mở URL/gửi POST; server bắt buộc kiểm tra `can()` và quyền sở hữu đơn.
- Vì sao chỉ một vai trò hoạt động? Để phân chia nhiệm vụ rõ và tránh vô tình lấy hợp của nhiều nhóm quyền.
- Admin có toàn quyền không? Không. Chỉ `users.manage`, `roles.manage`; admin muốn thao tác Manager phải được cấp role Manager và chuyển role.
- Google/Facebook có chạy thật không? Có luồng OAuth server-to-server; cần cấu hình app client và HTTPS cho Facebook nếu Meta yêu cầu. Chưa có credentials thì không thể hoàn thành đăng nhập.
