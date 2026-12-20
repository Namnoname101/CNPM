<?php
require_once __DIR__.'/app.php';$actor=require_permission('users.manage');$error='';
$choices=['admin','manager','employee','customer'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 only_post();$action=post_string('action',20);$targetId=value_int($_POST['user_id']??null);
 try{
  if($action==='create'){
   $name=post_string('full_name',120);$phone=normalize_phone(post_string('phone',25));$email=strtolower(post_string('email',190));$pass=$_POST['password']??'';
   $role=post_string('role',30);
   if(strlen($name)<2||!is_string($pass)||strlen($pass)<8||!in_array($role,$choices,true)||(!$phone&&!filter_var($email,FILTER_VALIDATE_EMAIL)))throw new DomainException('Cần tên, số điện thoại hoặc email, mật khẩu ít nhất 8 ký tự và vai trò hợp lệ.');
   db()->beginTransaction();$st=db()->prepare('INSERT INTO users(role_id,full_name,email,phone,password_hash) VALUES(?,?,?,?,?)');$st->execute([role_id($role),$name,$email?:null,$phone,password_hash($pass,PASSWORD_DEFAULT)]);$id=(int)db()->lastInsertId();add_user_role($id,$role);db()->commit();flash('success','Đã tạo tài khoản #'.$id);redirect('users.php');
  }
  if(!$targetId)throw new DomainException('Chưa chọn tài khoản.');
  $st=db()->prepare('SELECT id,is_active FROM users WHERE id=?');$st->execute([$targetId]);$target=$st->fetch();if(!$target)throw new DomainException('Không thấy tài khoản.');
  if($action==='roles'){
   $codes=$_POST['roles']??[];if(!is_array($codes)||!$codes||count(array_filter($codes,'is_string'))!==count($codes)||array_diff($codes,$choices))throw new DomainException('Phải chọn ít nhất một vai trò hợp lệ.');$codes=array_values(array_unique($codes));
   if($targetId===(int)$actor['id']&&!in_array('admin',$codes,true))throw new DomainException('Không thể tự bỏ quyền Admin của chính mình.');
   db()->beginTransaction();
   $s=db()->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$s->execute([$targetId]);$s->fetch();
   if(!in_array('admin',$codes,true)){
    $st=db()->query("SELECT COUNT(DISTINCT u.id) FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE r.code='admin' AND u.is_active=1");
    $activeAdmins=(int)$st->fetchColumn();$currentRoles=role_memberships($targetId);
    if(in_array('admin',$currentRoles,true)&&(int)$target['is_active']===1 && $activeAdmins<=1)throw new DomainException('Phải giữ lại ít nhất một Admin hoạt động.');
   }
   db()->prepare('DELETE FROM user_roles WHERE user_id=?')->execute([$targetId]);foreach($codes as $code)add_user_role($targetId,$code);
   db()->prepare('UPDATE users SET role_id=? WHERE id=?')->execute([role_id($codes[0]),$targetId]);db()->commit();flash('success','Đã cập nhật các vai trò.');redirect('users.php');
  }
  if($action==='toggle'){
   if($targetId===(int)$actor['id'])throw new DomainException('Không thể tự khóa tài khoản.');
   if((int)$target['is_active']===1&&in_array('admin',role_memberships($targetId),true)){
    $n=(int)db()->query("SELECT COUNT(DISTINCT u.id) FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE r.code='admin' AND u.is_active=1")->fetchColumn();
    if($n<=1)throw new DomainException('Không thể khóa Admin hoạt động cuối cùng.');
   }
   db()->prepare('UPDATE users SET is_active=1-is_active WHERE id=?')->execute([$targetId]);flash('success','Đã cập nhật trạng thái.');redirect('users.php');
  }
  if($action==='reset'){
   $pass=$_POST['new_password']??'';if(!is_string($pass)||strlen($pass)<8)throw new DomainException('Mật khẩu ít nhất 8 ký tự.');
   db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass,PASSWORD_DEFAULT),$targetId]);flash('success','Đã đặt mật khẩu đăng nhập điện thoại/email.');redirect('users.php');
  }
  throw new DomainException('Thao tác không hợp lệ.');
 }catch(DomainException $e){if(db()->inTransaction())db()->rollBack();$error=$e->getMessage();}
 catch(PDOException $e){if(db()->inTransaction())db()->rollBack();if($e->getCode()==='23000')$error='Email hoặc số điện thoại đã tồn tại.';else throw $e;}
}
$users=db()->query("SELECT u.id,u.full_name,u.email,u.phone,u.is_active,u.created_at,GROUP_CONCAT(r.code ORDER BY r.id SEPARATOR ', ') role_codes FROM users u LEFT JOIN user_roles ur ON ur.user_id=u.id LEFT JOIN roles r ON r.id=ur.role_id GROUP BY u.id,u.full_name,u.email,u.phone,u.is_active,u.created_at ORDER BY u.id")->fetchAll();
$pageTitle='Tài khoản và vai trò';require __DIR__.'/partials/header.php';?>
<div class="page-head"><div><div class="eyebrow">USER ↔ USER_ROLE ↔ ROLE</div><h1>Quản lý tài khoản</h1><p>Admin tạo, khóa, đặt lại mật khẩu và gán nhiều vai trò cho một tài khoản.</p></div></div>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<div class="two-col admin-layout"><section class="panel"><div class="panel-head"><h2>Tạo tài khoản nhân sự / khách hàng</h2></div><form method="post" class="stack"><?=csrf_field()?><input type="hidden" name="action" value="create"><label>Họ tên<input name="full_name" maxlength="120" required></label><label>Số điện thoại<input name="phone" maxlength="25" placeholder="0912345678"></label><label>Email (không bắt buộc)<input name="email" type="email" maxlength="190"></label><label>Mật khẩu<input name="password" type="password" minlength="8" required></label><label>Vai trò ban đầu<select name="role"><?php foreach($choices as $code):?><option value="<?=h($code)?>"><?=h(ucfirst($code))?></option><?php endforeach;?></select></label><button class="btn primary">Tạo tài khoản</button></form></section>
<section class="panel"><div class="panel-head"><h2>Mô hình phân quyền</h2></div><div class="guide-steps"><div><span>01</span><p><strong>User_Role</strong><br>Một tài khoản có nhiều vai trò.</p></div><div><span>02</span><p><strong>Chuyển vai trò</strong><br>Chỉ vai trò đang chọn có hiệu lực.</p></div><div><span>03</span><p><strong>Role_Right</strong><br>Admin điều chỉnh quyền theo vai trò.</p></div><div><span>04</span><p><strong>Server-side check</strong><br>PHP chặn URL hoặc POST trái quyền.</p></div></div></section></div>
<section class="panel"><div class="panel-head"><h2>Danh sách tài khoản (<?=count($users)?>)</h2></div><div class="table-wrap"><table><thead><tr><th>Tài khoản</th><th>Vai trò đang có</th><th>Gán/thu hồi vai trò</th><th>Trạng thái</th><th>Mật khẩu</th></tr></thead><tbody>
<?php foreach($users as $item):$codes=array_map('trim',explode(',',$item['role_codes']??''));?><tr><td><strong><?=h($item['full_name'])?></strong><div class="small muted"><?=h($item['phone']?:$item['email']?:'Không có thông tin')?></div></td><td><?=h($item['role_codes'])?></td><td><form method="post" class="stack" style="gap:6px"><?=csrf_field()?><input name="action" type="hidden" value="roles"><input name="user_id" type="hidden" value="<?=(int)$item['id']?>"><div class="role-checks"><?php foreach($choices as $code):?><label class="small"><input type="checkbox" name="roles[]" value="<?=h($code)?>" <?=in_array($code,$codes,true)?'checked':''?>><?=h(ucfirst($code))?></label><?php endforeach;?></div><button class="btn outline btn-small">Lưu vai trò</button></form></td>
<td><form method="post"><?=csrf_field()?><input name="action" type="hidden" value="toggle"><input name="user_id" type="hidden" value="<?=(int)$item['id']?>"><button class="btn outline btn-small" <?=(int)$item['id']===(int)$actor['id']?'disabled':''?>><?=(int)$item['is_active']?'Khóa':'Mở'?></button></form></td>
<td><form method="post" class="inline-form"><?=csrf_field()?><input name="action" type="hidden" value="reset"><input name="user_id" type="hidden" value="<?=(int)$item['id']?>"><input name="new_password" class="reset-input" type="password" minlength="8" required placeholder="Mật khẩu mới"><button class="btn outline btn-small">Đổi</button></form></td></tr><?php endforeach;?></tbody></table></div></section>
<?php require __DIR__.'/partials/footer.php';?>
