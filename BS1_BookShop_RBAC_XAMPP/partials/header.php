<?php
$pageTitle=$pageTitle??'Book Shop';$u=current_user();$current=basename((string)($_SERVER['SCRIPT_NAME']??''));
$public=!$u && in_array($current,['books.php','book_detail.php','cart.php'],true);
$nav=[];
if($u){
 $nav[]=['dashboard.php','Tổng quan','▦'];
 if(can('catalog.view'))$nav[]=['books.php','Sách','▤'];
 if(can('catalog.manage'))$nav[]=['categories.php','Thể loại','◩'];
 if(can('cart.manage')&&role_is($u,'customer'))$nav[]=['cart.php','Giỏ hàng','◧'];
 if(can('orders.own'))$nav[]=['my_orders.php','Đơn của tôi','▥'];
 if(can('orders.view_all'))$nav[]=['orders.php','Xử lý đơn','▣'];
 if(can('inventory.adjust'))$nav[]=['stock.php','Tồn kho','▥'];
 if(can('reports.view'))$nav[]=['reports.php','Thống kê','▨'];
 if(can('customers.history'))$nav[]=['customers.php','Lịch sử khách mua','♙'];
 if(can('users.manage'))$nav[]=['users.php','Tài khoản','♧'];
 if(can('roles.manage'))$nav[]=['roles.php','Ma trận quyền','⊞'];
 $nav[]=['profile.php','Hồ sơ / Liên kết','☷'];
}
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($pageTitle)?> · Book Shop BS1</title><link rel="stylesheet" href="assets/style.css"></head><body>
<?php if($u):?>
<div class="shell"><aside class="sidebar"><a class="brand" href="dashboard.php"><span class="brand-icon">B<span>.</span></span><span><strong>BOOK SHOP</strong><small>BS1 · RBAC</small></span></a><div class="sidebar-caption">CHỨC NĂNG THEO VAI TRÒ</div><nav class="nav">
<?php foreach($nav as $item):?><a class="nav-link <?=$current===$item[0]?'active':''?>" href="<?=h($item[0])?>"><span class="nav-icon"><?=h($item[2])?></span><?=h($item[1])?></a><?php endforeach;?></nav>
<div class="sidebar-bottom"><div class="user-avatar"><?=h(strtoupper(substr($u['full_name'],0,1)))?></div><div class="user-mini"><strong><?=h($u['full_name'])?></strong><small><?=h(ucfirst($u['role_code']))?></small></div><form action="logout.php" method="post" class="logout-form"><?=csrf_field()?><button class="logout" title="Đăng xuất">↪</button></form></div></aside>
<div class="main-area"><header class="topbar"><span class="top-breadcrumb">BOOK SHOP / <?=h($pageTitle)?></span><div class="top-right"><form method="post" action="switch_role.php" class="inline-form" aria-label="Chuyển vai trò"><?=csrf_field()?><label class="role-switch">Vai trò <select name="role" onchange="this.form.submit()" aria-label="Vai trò đang hoạt động"><?php foreach($u['roles'] as $r):?><option value="<?=h($r)?>" <?=$u['role_code']===$r?'selected':''?>><?=h(ucfirst($r))?></option><?php endforeach;?></select></label></form></div></header><main class="content">
<?php elseif($public):?><div class="main-area guest-area"><header class="topbar"><a href="books.php" class="guest-logo"><strong>BOOK SHOP · BS1</strong></a><div class="top-right"><a href="books.php">Sách</a> <a href="cart.php">Giỏ hàng</a> <a class="btn outline btn-small" href="login.php">Đăng nhập</a><a class="btn primary btn-small" href="register.php">Đăng ký</a></div></header><main class="content">
<?php else:?><div class="auth-layout"><div class="auth-wrap">
<?php endif;?>
<?php if(!empty($_SESSION['flash'])):$f=$_SESSION['flash'];unset($_SESSION['flash']);?><div class="alert <?=h($f['type'])?>"><?=h($f['message'])?></div><?php endif;?>
