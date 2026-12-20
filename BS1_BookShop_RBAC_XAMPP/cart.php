<?php
require_once __DIR__.'/app.php';$u=current_user();
if($u && (!role_is($u,'customer')||!can('cart.manage'))){http_response_code(403);require __DIR__.'/403.php';exit;}
$uid=$u?(int)$u['id']:null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 only_post();$action=post_string('action',20);$bookId=value_int($_POST['book_id']??null);$qty=value_int($_POST['quantity']??null,1,20);
 if(!$bookId||!in_array($action,['add','update','remove'],true)||($action!=='remove'&&!$qty)){flash('error','Thao tác giỏ hàng không hợp lệ.');redirect('cart.php');}
 try{
  if(!$uid){
    $st=db()->prepare('SELECT stock,is_active FROM books WHERE id=?');$st->execute([$bookId]);$book=$st->fetch();
    $cart=$_SESSION['guest_cart']??[];if(!is_array($cart))$cart=[];
    if($action==='remove')unset($cart[$bookId]);
    else{if(!$book||(int)$book['is_active']!==1)throw new DomainException('Sách ngừng bán.');$n=$action==='add'?((int)($cart[$bookId]??0)+$qty):$qty;if($n>20||$n>(int)$book['stock'])throw new DomainException('Số lượng vượt quá tồn kho hoặc 20 cuốn.');$cart[$bookId]=$n;}
    $_SESSION['guest_cart']=$cart;
  }else{
    db()->beginTransaction();
    db()->prepare('INSERT IGNORE INTO carts(user_id) VALUES(?)')->execute([$uid]);$st=db()->prepare('SELECT id FROM carts WHERE user_id=? FOR UPDATE');$st->execute([$uid]);$cartId=(int)$st->fetchColumn();
    if($action==='remove')db()->prepare('DELETE FROM cart_items WHERE cart_id=? AND book_id=?')->execute([$cartId,$bookId]);
    else{
      $st=db()->prepare('SELECT stock,is_active FROM books WHERE id=?');$st->execute([$bookId]);$book=$st->fetch();if(!$book||(int)$book['is_active']!==1)throw new DomainException('Sách ngừng bán.');
      $st=db()->prepare('SELECT quantity FROM cart_items WHERE cart_id=? AND book_id=?');$st->execute([$cartId,$bookId]);$old=(int)($st->fetchColumn()?:0);$n=$action==='add'?$old+$qty:$qty;
      if($n>20||$n>(int)$book['stock'])throw new DomainException('Số lượng vượt quá tồn kho hoặc 20 cuốn.');
      db()->prepare('INSERT INTO cart_items(cart_id,book_id,quantity) VALUES(?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)')->execute([$cartId,$bookId,$n]);
    }
    db()->commit();
  }
  flash('success','Đã cập nhật giỏ hàng.');
 }catch(DomainException $e){if(db()->inTransaction())db()->rollBack();flash('error',$e->getMessage());}
 catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
 redirect($action==='add'?'books.php':'cart.php');
}
if(!$uid){
 $cart=$_SESSION['guest_cart']??[];$items=[];
 foreach($cart as $id=>$qty){$id=value_int($id);if($id===null)continue;$st=db()->prepare('SELECT id,title,author,price,stock,is_active FROM books WHERE id=?');$st->execute([$id]);if($item=$st->fetch()){$item['quantity']=(int)$qty;$items[]=$item;}}
}else{$st=db()->prepare('SELECT b.id,b.title,b.author,b.price,b.stock,b.is_active,ci.quantity FROM carts c JOIN cart_items ci ON ci.cart_id=c.id JOIN books b ON b.id=ci.book_id WHERE c.user_id=? ORDER BY b.title');$st->execute([$uid]);$items=$st->fetchAll();}
$total=0;foreach($items as $row)$total+=(float)$row['price']*(int)$row['quantity'];
$pageTitle='Giỏ hàng';require __DIR__.'/partials/header.php';?>
<div class="page-head"><div><div class="eyebrow">SHOPPING CART</div><h1>Giỏ hàng <?=!$uid?'khách vãng lai':'của tôi'?></h1><p>Được thêm sách khi chưa đăng nhập; phải đăng nhập Customer mới được đặt đơn.</p></div><a class="btn outline" href="books.php">← Xem sách</a></div>
<?php if($items):?><div class="cart-layout"><section class="panel"><div class="table-wrap"><table><thead><tr><th>Sách</th><th>Giá</th><th>Số lượng</th><th>Tổng</th><th>Xóa</th></tr></thead><tbody><?php foreach($items as $item):?><tr><td><strong><?=h($item['title'])?></strong></td><td><?=money($item['price'])?></td><td><form method="post" class="inline-form"><?=csrf_field()?><input name="action" type="hidden" value="update"><input name="book_id" type="hidden" value="<?=(int)$item['id']?>"><input name="quantity" class="qty-input" type="number" min="1" max="20" value="<?=(int)$item['quantity']?>"><button class="btn outline btn-small">Lưu</button></form></td><td><?=money((float)$item['price']*(int)$item['quantity'])?></td><td><form method="post"><?=csrf_field()?><input name="action" type="hidden" value="remove"><input name="book_id" type="hidden" value="<?=(int)$item['id']?>"><button class="btn subtle btn-small">✕</button></form></td></tr><?php endforeach;?></tbody></table></div></section><aside class="panel summary-panel"><h2>Giá trị đặt mua</h2><strong><?=money($total)?></strong><p class="muted small">Chưa có tích hợp thanh toán.</p><a class="btn primary wide" href="checkout.php"><?=$uid?'Đặt hàng':'Đăng nhập để đặt hàng'?> →</a></aside></div>
<?php else:?><div class="empty"><h2>Giỏ hàng trống</h2><a class="btn primary" href="books.php">Chọn sách</a></div><?php endif;?>
<?php require __DIR__.'/partials/footer.php';?>
