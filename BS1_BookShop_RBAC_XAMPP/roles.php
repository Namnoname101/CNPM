<?php
require_once __DIR__.'/app.php';$u=require_permission('roles.manage');
$roles=db()->query('SELECT id,code,name FROM roles ORDER BY id')->fetchAll();
$perms=db()->query("SELECT id,code,name,section FROM permissions WHERE code IN ('catalog.view','catalog.manage','inventory.adjust','cart.manage','orders.place','orders.own','orders.view_all','orders.process','orders.assign','reports.view','customers.history','users.manage','roles.manage') ORDER BY id")->fetchAll();
$error='';$matrix=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 only_post();$code=post_string('role_code',30);
 $role=array_values(array_filter($roles,fn($r)=>$r['code']===$code))[0]??null;
 if(!$role || $code==='admin')$error='Không được thay đổi hai quyền quản trị cố định của Admin.';
 else{
  $requested=$_POST['permissions']??[];
  if(!is_array($requested))$requested=[];
  $validIds=[];foreach($perms as $p)if(in_array($p['code'],role_caps($code),true))$validIds[(int)$p['id']]=true;
  $selected=[];foreach($requested as $val){$id=value_int($val);if(!$id||!isset($validIds[$id])){$error='Quyền không hợp lệ hoặc không được cấp cho vai trò này.';break;}$selected[$id]=true;}
  if(!$error){db()->beginTransaction();try{db()->prepare('DELETE FROM role_permissions WHERE role_id=?')->execute([$role['id']]);$st=db()->prepare('INSERT INTO role_permissions(role_id,permission_id) VALUES(?,?)');foreach(array_keys($selected) as $id)$st->execute([$role['id'],$id]);db()->commit();flash('success','Đã cập nhật quyền của '.$code.'. Có hiệu lực ngay ở lần tải trang tiếp theo.');redirect('roles.php');}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}}
 }
}
foreach(db()->query('SELECT rp.role_id,r.code role_code,rp.permission_id FROM role_permissions rp JOIN roles r ON r.id=rp.role_id') as $r)$matrix[$r['role_code']][(int)$r['permission_id']]=true;
$pageTitle='Ma trận quyền';require __DIR__.'/partials/header.php';?>
<div class="page-head"><div><div class="eyebrow">BS1 · RBAC</div><h1>Ma trận phân quyền</h1><p>Admin cấp/thu hồi quyền theo vai trò. Quyền kinh doanh không được cấp cho Admin.</p></div></div>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<section class="panel"><div class="panel-head"><h2>Quyền đang áp dụng</h2><span class="muted small">✓ Được phép · — Không</span></div><div class="table-wrap"><table class="matrix"><thead><tr><th>Quyền</th><?php foreach($roles as $r):?><th><?=h(ucfirst($r['code']))?></th><?php endforeach;?></tr></thead><tbody><?php foreach($perms as $p):?><tr><td><strong><?=h($p['name'])?></strong><div class="small muted"><?=h($p['code'])?></div></td><?php foreach($roles as $r):$enabled=in_array($p['code'],role_caps($r['code']),true)&&isset($matrix[$r['code']][(int)$p['id']]);?><td><span class="<?= $enabled?'text-green':'muted' ?>"><?= $enabled?'✓':'—' ?></span></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div></section>
<div class="page-head"><div><h2>Chỉnh sửa quyền theo vai trò</h2><p>Các chức năng không thuộc nhiệm vụ của vai trò bị khóa để đảm bảo phân tách trách nhiệm.</p></div></div>
<div class="role-editor-grid"><?php foreach($roles as $r): if($r['code']==='admin')continue;?><section class="panel"><div class="panel-head"><h2><?=h(ucfirst($r['code']))?></h2><span class="badge blue">ROLE_RIGHT</span></div><form method="post" class="stack"><?=csrf_field()?><input type="hidden" name="role_code" value="<?=h($r['code'])?>">
<?php foreach($perms as $p):if(!in_array($p['code'],role_caps($r['code']),true))continue;?><label class="permission-row"><input type="checkbox" name="permissions[]" value="<?=(int)$p['id']?>" <?=isset($matrix[$r['code']][(int)$p['id']])?'checked':''?>><span><?=h($p['name'])?><small><?=h($p['code'])?></small></span></label><?php endforeach;?><button class="btn primary wide">Lưu quyền <?=h($r['code'])?></button></form></section><?php endforeach;?></div>
<div class="notice"><strong>Demo:</strong> bỏ chọn <code>reports.view</code> của Manager → Manager truy cập <code>reports.php</code> bị 403; bật lại → truy cập được. Tài khoản có nhiều role chỉ dùng quyền của role đang hoạt động.</div>
<?php require __DIR__.'/partials/footer.php';?>
