<?php
require_once __DIR__.'/app.php';$u=require_login();$role=$u['role_code'];$pageTitle='Tổng quan';$metrics=[];$recent=[];
if($role==='admin'){
 $metrics=[['Tài khoản',db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),'Người sử dụng','blue'],['Vai trò',db()->query('SELECT COUNT(*) FROM roles')->fetchColumn(),'RBAC','purple'],['Quyền',db()->query('SELECT COUNT(*) FROM permissions')->fetchColumn(),'Right','green'],['Gán vai trò',db()->query('SELECT COUNT(*) FROM user_roles')->fetchColumn(),'User_Role','amber']];
}elseif($role==='manager'){
 if(can('reports.view')){
  $metrics=[['Tổng đơn',db()->query('SELECT COUNT(*) FROM orders')->fetchColumn(),'Toàn cửa hàng','blue'],['Đang xử lý',db()->query("SELECT COUNT(*) FROM orders WHERE status IN ('placed','confirmed','packing','shipped')")->fetchColumn(),'Chưa hoàn tất','amber'],['Giá trị đã đặt',money(db()->query('SELECT COALESCE(SUM(total_amount),0) FROM orders')->fetchColumn()),'Chưa phải tiền đã thu','purple'],['Giá trị đơn hoàn thành',money(db()->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='delivered'")->fetchColumn()),'Chưa có xác thực thanh toán','green']];
 }elseif(can('orders.view_all')){$metrics=[['Tổng đơn',db()->query('SELECT COUNT(*) FROM orders')->fetchColumn(),'Toàn cửa hàng','blue']];}
 if(can('orders.view_all'))$recent=db()->query('SELECT o.id,o.status,o.total_amount,o.created_at,u.full_name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 6')->fetchAll();
}elseif($role==='employee'){
 if(can('orders.view_all')){
  $st=db()->prepare("SELECT COUNT(*) FROM orders WHERE assigned_to=? AND status='placed'");$st->execute([$u['id']]);$pending=$st->fetchColumn();
  $st=db()->prepare("SELECT COUNT(*) FROM orders WHERE assigned_to=? AND status='packing'");$st->execute([$u['id']]);$packing=$st->fetchColumn();
  $metrics=[['Chờ tôi xác nhận',$pending,'Đơn được giao','amber'],['Đang chuẩn bị',$packing,'Đơn được giao','blue']];
  $st=db()->prepare('SELECT o.id,o.status,o.total_amount,o.created_at,c.full_name FROM orders o JOIN users c ON c.id=o.user_id WHERE o.assigned_to=? ORDER BY o.id DESC LIMIT 6');$st->execute([$u['id']]);$recent=$st->fetchAll();
 }
}elseif($role==='customer'){
 if(can('orders.own')){$st=db()->prepare('SELECT COUNT(*) FROM orders WHERE user_id=?');$st->execute([$u['id']]);$metrics[]=['Đơn của tôi',$st->fetchColumn(),'Lịch sử đặt hàng','blue'];}
 if(can('cart.manage')){$st=db()->prepare('SELECT COALESCE(SUM(ci.quantity),0) FROM carts c JOIN cart_items ci ON ci.cart_id=c.id WHERE c.user_id=?');$st->execute([$u['id']]);$metrics[]=['Trong giỏ',$st->fetchColumn(),'Đầu sách đã chọn','purple'];}
}
require __DIR__.'/partials/header.php';?>
<div class="page-head"><div><div class="eyebrow"><?=h(strtoupper($role))?> WORKSPACE</div><h1>Xin chào, <?=h($u['full_name'])?></h1><p><?=h(['admin'=>'Chỉ quản lý tài khoản và phân quyền.','manager'=>'Quản lý sách, phân công nhân viên, theo dõi báo cáo.','employee'=>'Chỉ xử lý đơn được phân công và xem sách.','customer'=>'Khám phá sách, đặt hàng và theo dõi đơn của mình.'][$role])?></p></div><?php if(can('catalog.view')):?><a class="btn outline" href="books.php">Xem sách ↗</a><?php endif;?></div>
<?php if($metrics):?><div class="metric-grid"><?php foreach($metrics as $m):?><div class="metric-card"><div class="metric-accent <?=h($m[3])?>"></div><span class="metric-label"><?=h($m[0])?></span><strong><?=h($m[1])?></strong><small><?=h($m[2])?></small></div><?php endforeach;?></div><?php endif;?>
<section class="panel"><div class="panel-head"><h2>Chức năng của vai trò đang dùng</h2></div><div class="actions">
<?php foreach([['users.manage','users.php','Tài khoản'],['roles.manage','roles.php','Phân quyền'],['catalog.view','books.php','Kho sách'],['catalog.manage','book_form.php','Thêm sách'],['inventory.adjust','stock.php','Tồn kho'],['orders.view_all','orders.php','Quản lý đơn'],['reports.view','reports.php','Thống kê'],['customers.history','customers.php','Lịch sử khách'],['cart.manage','cart.php','Giỏ hàng'],['orders.own','my_orders.php','Đơn của tôi']] as [$perm,$href,$label]):if(!can($perm))continue;?><a class="action" href="<?=h($href)?>"><span>↗</span><strong><?=h($label)?></strong><small><?=h($perm)?></small></a><?php endforeach;?></div></section>
<?php if($recent):?><section class="panel"><div class="panel-head"><h2>Đơn gần đây trong phạm vi quyền</h2></div><div class="table-wrap"><table><thead><tr><th>Đơn</th><th>Khách</th><th>Giá trị</th><th>Trạng thái</th></tr></thead><tbody><?php foreach($recent as $o):?><tr><td><a href="order_detail.php?id=<?=(int)$o['id']?>">#<?=(int)$o['id']?></a></td><td><?=h($o['full_name'])?></td><td><?=money($o['total_amount'])?></td><td><?=h(status_name($o['status']))?></td></tr><?php endforeach;?></tbody></table></div></section><?php endif;?>
<div class="notice">Tài khoản có nhiều vai trò: đổi ở góc trên bên phải. Chỉ quyền thuộc <strong>vai trò đang chọn</strong> mới có hiệu lực. Truy cập URL trái quyền nhận HTTP 403.</div>
<?php require __DIR__.'/partials/footer.php';?>
