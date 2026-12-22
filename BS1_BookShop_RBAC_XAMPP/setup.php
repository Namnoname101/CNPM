<?php
require_once __DIR__.'/app.php';
if (!setup_is_local()) {http_response_code(403);exit('Chỉ thiết lập trực tiếp trên máy cài XAMPP.');}
$total = installation_has_users();
$error = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
 only_post();if($total>0){http_response_code(403);exit('Setup đã khóa: database đã có tài khoản.');}
 $demo=[['admin','Admin quản trị','admin@bookshop.test','Admin@123456'],['manager','Manager cửa hàng','manager@bookshop.test','Manager@123456'],['employee','Employee bán hàng','employee@bookshop.test','Employee@123456'],['customer','Customer demo','customer@bookshop.test','Customer@123456']];
 try{
  db()->beginTransaction();
  db()->query("SELECT id FROM roles WHERE code='admin' FOR UPDATE")->fetchColumn();
  if (installation_has_users()) {db()->rollBack();http_response_code(403);exit('Setup đã khóa: database đã có tài khoản.');}
  foreach($demo as [$role,$name,$email,$pass]){$st=db()->prepare('INSERT INTO users(role_id,full_name,email,password_hash) VALUES(?,?,?,?)');$st->execute([role_id($role),$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);add_user_role((int)db()->lastInsertId(),$role);}db()->commit();flash('success','Đã tạo 4 tài khoản demo. Xóa hoặc đổi tên setup.php sau khi cài đặt.');redirect('login.php');}
 catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$error='Tạo demo thất bại. Kiểm tra import SQL.';}
}
$pageTitle='Khởi tạo';require __DIR__.'/partials/header.php';?>
<section class="auth-card"><div class="auth-brand"><span class="brand-icon">B<span>.</span></span><strong>BOOK SHOP · BS1</strong></div><h1>Khởi tạo tài khoản</h1><p class="muted">Chỉ dùng khi database chưa có tài khoản. Sau khi chạy, xóa setup.php khỏi htdocs.</p>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<?php if($total):?><div class="notice">Đã có tài khoản, trang này bị khóa.</div><a href="login.php" class="btn primary">Đăng nhập</a><?php else:?>
<div class="setup-accounts"><div>admin@bookshop.test / Admin@123456</div><div>manager@bookshop.test / Manager@123456</div><div>employee@bookshop.test / Employee@123456</div><div>customer@bookshop.test / Customer@123456</div></div><form method="post"><?=csrf_field()?><button class="btn primary wide">Tạo 4 tài khoản demo</button></form><?php endif;?></section>
<?php require __DIR__.'/partials/footer.php';?>
