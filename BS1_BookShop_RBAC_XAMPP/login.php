<?php
require_once __DIR__.'/oauth_lib.php';if(current_user())redirect('dashboard.php');
$needsSetup = !installation_has_users();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();$identifier=post_string('identifier',190);$password=$_POST['password']??'';
 if(!is_string($password))$password='';
 $phone=normalize_phone($identifier);
 $st=db()->prepare($phone?'SELECT id,password_hash,is_active FROM users WHERE phone=? LIMIT 1':'SELECT id,password_hash,is_active FROM users WHERE email=? LIMIT 1');
 $st->execute([$phone??strtolower($identifier)]);$u=$st->fetch();
 if($u&&(int)$u['is_active']===1 && is_string($u['password_hash']) && password_verify($password,$u['password_hash']))complete_login((int)$u['id']);
 $error='Số điện thoại/email hoặc mật khẩu không hợp lệ, hoặc tài khoản bị khóa.';
}
$pageTitle='Đăng nhập';require __DIR__.'/partials/header.php';?>
<section class="auth-card"><div class="auth-brand"><span class="brand-icon">B<span>.</span></span><strong>BOOK SHOP · BS1</strong></div><div class="eyebrow">LOGIN</div><h1>Đăng nhập</h1><p class="muted">Số điện thoại + mật khẩu; tài khoản demo có thể dùng email.</p>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<form method="post" class="stack"><?=csrf_field()?><label>Số điện thoại hoặc email<input name="identifier" maxlength="190" required autocomplete="username" value="<?=old('identifier')?>" placeholder="0912345678"></label><label>Mật khẩu<input name="password" type="password" required autocomplete="current-password"></label><button class="btn primary wide">Đăng nhập →</button></form>
<?php if($needsSetup): ?>
<p class="notice">Cơ sở dữ liệu chưa có tài khoản.
<?php if(setup_is_local() && is_file(__DIR__.'/setup.php')): ?><a href="setup.php">Thiết lập lần đầu</a><?php endif; ?></p>
<?php else: ?>
<div class="oauth-buttons">
<?php foreach(['google'=>'Google','facebook'=>'Facebook'] as $provider=>$label): ?>
    <?php if(oauth_available($provider)): ?>
        <a class="btn outline wide" href="oauth_start.php?provider=<?=h($provider)?>">Tiếp tục với <?=h($label)?></a>
    <?php else: ?>
        <button class="btn outline wide" type="button" disabled><?=h($label)?> chưa được cấu hình</button>
    <?php endif; ?>
<?php endforeach; ?>
</div>
<p class="small muted">Chưa có tài khoản? <a href="register.php">Đăng ký Customer</a></p>
<?php endif; ?></section>
<?php require __DIR__.'/partials/footer.php';?>
