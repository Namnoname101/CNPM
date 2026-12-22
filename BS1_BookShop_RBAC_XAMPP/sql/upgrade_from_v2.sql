-- Chạy CHỈ trên database bookshop_mini từ phiên bản V2; sao lưu trước.
-- Import file này một lần. Nó KHÔNG xóa dữ liệu mua hàng.
USE bookshop_mini;
ALTER TABLE users MODIFY COLUMN email VARCHAR(190) NULL;
ALTER TABLE users MODIFY COLUMN password_hash VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN phone VARCHAR(20) NULL UNIQUE AFTER email;
ALTER TABLE books ADD COLUMN publisher VARCHAR(160) NOT NULL DEFAULT '' AFTER author;
ALTER TABLE books ADD COLUMN cover_path VARCHAR(255) NULL AFTER publisher;
CREATE TABLE user_roles (
 user_id INT UNSIGNED NOT NULL,role_id INT UNSIGNED NOT NULL,
 PRIMARY KEY(user_id,role_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE auth_identities (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,
 provider VARCHAR(20) NOT NULL,provider_subject VARCHAR(190) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY auth_provider_subject(provider,provider_subject),
 UNIQUE KEY user_provider(user_id,provider),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT IGNORE INTO user_roles(user_id,role_id) SELECT id,role_id FROM users;
DELETE FROM role_permissions WHERE role_id=(SELECT id FROM roles WHERE code='admin');
INSERT INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r JOIN permissions p ON p.code IN ('users.manage','roles.manage') WHERE r.code='admin';
DELETE FROM role_permissions WHERE role_id=(SELECT id FROM roles WHERE code='employee') AND permission_id IN (SELECT id FROM permissions WHERE code='inventory.adjust');

CREATE TABLE employee_profiles (
 user_id INT UNSIGNED PRIMARY KEY,staff_code VARCHAR(30) NULL UNIQUE,note VARCHAR(255) NOT NULL DEFAULT '',
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE customer_profiles (
 user_id INT UNSIGNED PRIMARY KEY,default_address VARCHAR(300) NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT IGNORE INTO employee_profiles(user_id) SELECT ur.user_id FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE r.code='employee';
INSERT IGNORE INTO customer_profiles(user_id) SELECT ur.user_id FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE r.code='customer';
