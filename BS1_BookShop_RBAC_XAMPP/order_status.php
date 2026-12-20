<?php
require_once __DIR__.'/app.php';$u=require_permission('orders.process');only_post();
$orderId=value_int($_POST['order_id']??null);$next=post_string('status',20);$note=post_string('note',200);
if(!$orderId||!in_array($next,['confirmed','packing','shipped','delivered'],true)){flash('error','Trạng thái không hợp lệ.');redirect('orders.php');}
try{
 db()->beginTransaction();$st=db()->prepare('SELECT id,user_id,status,assigned_to FROM orders WHERE id=? FOR UPDATE');$st->execute([$orderId]);$order=$st->fetch();
 if(!$order)throw new DomainException('Đơn không tồn tại.');
 if(!order_scope_allows($order,$u)){db()->rollBack();http_response_code(403);require __DIR__.'/403.php';exit;}
 if(!may_process_order($order,$u,true))throw new DomainException('Đơn cần được giao cho Employee đang hoạt động trước khi cập nhật trạng thái.');
 if(!allowed_transition($order['status'],$next))throw new DomainException('Chuyển trạng thái không đúng quy trình.');
 db()->prepare('UPDATE orders SET status=?,handled_by=? WHERE id=?')->execute([$next,$u['id'],$orderId]);
 order_event($orderId,(int)$u['id'],$order['status'],$next,$note);
 db()->commit();flash('success','Đơn #'.$orderId.' → '.status_name($next));
}catch(DomainException $e){if(db()->inTransaction())db()->rollBack();flash('error',$e->getMessage());}
catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
redirect('order_detail.php?id='.$orderId);
