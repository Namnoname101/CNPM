<?php
require_once __DIR__.'/oauth_lib.php';$u=require_login();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 only_post();$action=post_string('action',30);
 if($action==='link_phone'){
  $phone=normalize_phone(post_string('phone',25));$pwd=$_POST['password']??'';
  if(!$phone||!is_string($pwd)||strlen($pwd)<8)$error='Số điện thoại hoặc mật khẩu không hợp lệ.';
  else try{db()->prepare('UPDATE users SET phone=?,password_hash=? WHERE id=?')->execute([$phone,password_hash($pwd,PASSWORD_DEFAULT),$u['id']]);flash('success','Đã thêm số điện thoại và mật khẩu.');redirect('profile.php');}
  catch(PDOException $e){if($e->getCode()==='23000')$error='Số điện thoại này đã liên kết với tài khoản khác.';else throw $e;}
 }
}
$st=db()->prepare('SELECT provider,created_at FROM auth_identities WHERE user_id=?');$st->execute([$u['id']]);$providers=$st->fetchAll();$pageTitle='Tài khoản của tôi';require __DIR__.'/partials/header.php';?>
<div class="page-head"><div><h1>Thông tin tài khoản</h1><p>Liên kết nhiều phương thức đăng nhập với cùng một tài khoản.</p></div></div>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<section class="panel form-panel"><h2><?=h($u['full_name'])?></h2><p>Email: <?=h($u['email']?:'Chưa có')?> · SĐT: <?=h($u['phone']?:'Chưa liên kết')?></p><p>Vai trò: <?=h(implode(', ',$u['roles']))?></p><p>Google/Facebook đã liên kết: <?=h(implode(', ',array_column($providers,'provider'))?:'Chưa có')?></p>
<div class="actions">
<?php foreach(['google'=>'Google','facebook'=>'Facebook'] as $provider=>$label): ?>
    <?php if(in_array($provider,array_column($providers,'provider'),true)): ?>
        <span class="badge green">Đã liên kết <?=h($label)?></span>
    <?php elseif(oauth_available($provider)): ?>
        <a class="btn outline" href="oauth_start.php?provider=<?=h($provider)?>&amp;link=1">Liên kết <?=h($label)?></a>
    <?php else: ?>
        <span class="muted small"><?=h($label)?> chưa được cấu hình</span>
    <?php endif; ?>
<?php endforeach; ?>
</div>
<form method="post" class="stack"><?=csrf_field()?><input name="action" type="hidden" value="link_phone"><label>Liên kết/cập nhật số điện thoại<input name="phone" inputmode="tel" maxlength="25" value="<?=h($u['phone'])?>" required></label><label>Đặt mật khẩu đăng nhập qua điện thoại<input name="password" type="password" minlength="8" required></label><button class="btn primary">Lưu phương thức điện thoại</button></form>
<div class="notice">Mọi phương thức liên kết sẽ dùng chung giỏ, đơn và các vai trò. Không tự động gộp tài khoản chỉ vì email trùng.</div></section>
<?php require __DIR__.'/partials/footer.php';?>
