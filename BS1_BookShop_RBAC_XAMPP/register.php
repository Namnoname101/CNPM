<?php
require_once __DIR__.'/app.php';if(current_user())redirect('dashboard.php');
if(!installation_has_users()){flash('error','Hãy thiết lập tài khoản demo trước khi mở đăng ký.');redirect('login.php');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();$name=post_string('name',120);$phone=normalize_phone(post_string('phone',25));$password=$_POST['password']??'';
 if(setting('registration_enabled','1')!=='1')$error='Đăng ký tạm thời chưa hoạt động.';
 elseif(strlen($name)<2||!$phone||!is_string($password)||strlen($password)<8)$error='Nhập họ tên, số điện thoại Việt Nam 10 chữ số và mật khẩu ít nhất 8 ký tự.';
 else try{
  db()->beginTransaction();$customerId=role_id('customer');$st=db()->prepare('INSERT INTO users(role_id,full_name,phone,password_hash) VALUES(?,?,?,?)');$st->execute([$customerId,$name,$phone,password_hash($password,PASSWORD_DEFAULT)]);$uid=(int)db()->lastInsertId();add_user_role($uid,'customer');db()->commit();complete_login($uid);
 }catch(PDOException $e){if(db()->inTransaction())db()->rollBack();if($e->getCode()==='23000')$error='Số điện thoại đã được dùng.';else throw $e;}
}
$pageTitle='Đăng ký';require __DIR__.'/partials/header.php';?>
<section class="auth-card"><div class="auth-brand"><span class="brand-icon">B<span>.</span></span><strong>BOOK SHOP · BS1</strong></div><div class="eyebrow">CUSTOMER ACCOUNT</div><h1>Tạo tài khoản</h1><p class="muted">Tự đăng ký chỉ được vai trò Customer. Không cần OTP theo yêu cầu bài tập.</p>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<form class="stack" method="post"><?=csrf_field()?><label>Họ và tên<input name="name" required maxlength="120" value="<?=old('name')?>"></label><label>Số điện thoại<input name="phone" required maxlength="25" inputmode="tel" placeholder="0912345678" value="<?=old('phone')?>"></label><label>Mật khẩu (ít nhất 8 ký tự)<input name="password" type="password" required minlength="8" autocomplete="new-password"></label><button class="btn primary wide">Đăng ký</button></form>
<p class="muted small">Lưu ý: không xác thực OTP nghĩa là hệ thống chưa chứng minh số điện thoại thuộc về người đăng ký.</p><p class="small muted">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p></section>
<?php require __DIR__.'/partials/footer.php';?>
