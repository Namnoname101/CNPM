<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('bs1_rbac_session');
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')]);
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
function db(): PDO {
 static $pdo=null;
 if ($pdo instanceof PDO) return $pdo;
 try {return $pdo=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}
 catch(PDOException $e){http_response_code(503);exit('<meta charset="utf-8"><h2>Không kết nối MySQL</h2><p>Khởi động MySQL, import sql/bookshop.sql và kiểm tra config.php.</p>');}
}
function h(mixed $v):string{return htmlspecialchars((string)($v??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function redirect(string $target):never{header('Location: '.$target,true,303);exit;}
function csrf_token():string{return $_SESSION['_csrf']??=bin2hex(random_bytes(32));}
function csrf_field():string{return '<input type="hidden" name="_csrf" value="'.h(csrf_token()).'">';}
function check_csrf():void{if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['_csrf']??null)||!hash_equals(csrf_token(),$_POST['_csrf'])){http_response_code(403);exit('CSRF: Tải lại trang và thử lại.');}}
function only_post():void{if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method Not Allowed');}check_csrf();}
function flash(string $type,string $message):void{$_SESSION['flash']=['type'=>$type,'message'=>$message];}
function old(string $key):string{return h($_POST[$key]??'');}
function mb_cut(string $s,int $n):string{return function_exists('mb_substr')?mb_substr($s,0,$n):substr($s,0,$n);}
function post_string(string $key,int $max=200):string{$v=$_POST[$key]??'';return is_string($v)?trim(mb_cut($v,$max)):'';}
function value_int(mixed $v,int $min=1,int $max=1000000):?int{if(!is_scalar($v)||!preg_match('/^[0-9]+$/D',(string)$v))return null;$n=filter_var((string)$v,FILTER_VALIDATE_INT);return $n!==false && $n>=$min && $n<=$max?$n:null;}
function amount(mixed $v):?string{if(!is_scalar($v)||!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',trim((string)$v)))return null;$s=number_format((float)$v,2,'.','');return (float)$s>=0&&(float)$s<=9999999999?$s:null;}
function money(mixed $value): string {
    $formatted = number_format((float) $value, 2, ',', '.');
    return (str_ends_with($formatted, ',00') ? substr($formatted, 0, -3) : $formatted).' đ';
}
function setting(string $key,string $fallback=''):string{static $cache=[];if(!array_key_exists($key,$cache)){$st=db()->prepare('SELECT `value` FROM app_settings WHERE `key`=?');$st->execute([$key]);$v=$st->fetchColumn();$cache[$key]=$v===false?$fallback:(string)$v;}return $cache[$key];}
function role_caps(string $role):array{return [
 'admin'=>['users.manage','roles.manage'],
 'manager'=>['catalog.view','catalog.manage','inventory.adjust','orders.view_all','orders.process','orders.assign','reports.view','customers.history'],
 'employee'=>['catalog.view','orders.view_all','orders.process'],
 'customer'=>['catalog.view','cart.manage','orders.place','orders.own'],
][$role]??[];}
function role_memberships(int $userId):array{$st=db()->prepare('SELECT r.code FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? ORDER BY r.id');$st->execute([$userId]);return $st->fetchAll(PDO::FETCH_COLUMN);}
function current_user(bool $refresh=false):?array{
 static $cached=null;
 if(empty($_SESSION['uid']))return null;
 if($cached!==null && !$refresh)return $cached;
 $st=db()->prepare('SELECT id,full_name,email,phone,is_active FROM users WHERE id=?');$st->execute([(int)$_SESSION['uid']]);$u=$st->fetch();
 if(!$u || !(int)$u['is_active']){unset($_SESSION['uid'],$_SESSION['active_role']);$cached=null;return null;}
 $roles=role_memberships((int)$u['id']);
 if(!$roles){unset($_SESSION['uid'],$_SESSION['active_role']);$cached=null;return null;}
 if(!in_array($_SESSION['active_role']??'', $roles,true))$_SESSION['active_role']=$roles[0];
 $u['roles']=$roles;$u['role_code']=$_SESSION['active_role'];$u['role_name']=ucfirst($u['role_code']);
 return $cached=$u;
}
function require_login():array{$u=current_user();if(!$u){flash('error','Vui lòng đăng nhập.');$_SESSION['after_login']='dashboard.php';redirect('login.php');}return $u;}
function can(string $permission):bool{
 $u=current_user();
 if(!$u)return $permission==='catalog.view';
 $role=$u['role_code'];if(!in_array($permission,role_caps($role),true))return false;
 $st=db()->prepare('SELECT 1 FROM role_permissions rp JOIN roles r ON r.id=rp.role_id JOIN permissions p ON p.id=rp.permission_id WHERE r.code=? AND p.code=? LIMIT 1');
 $st->execute([$role,$permission]);return (bool)$st->fetchColumn();
}
function require_permission(string $permission):array{$u=require_login();if(!can($permission)){http_response_code(403);require __DIR__.'/403.php';exit;}return $u;}
function role_is(array $user,string ...$roles):bool{return in_array($user['role_code'],$roles,true);}
function shop_manager(array $user):bool{return role_is($user,'manager');}
function assigned_employee(array $order,array $user):bool{return role_is($user,'employee')&&(int)($order['assigned_to']??0)>0&&(int)$order['assigned_to']===(int)$user['id'];}
function order_scope_allows(array $order,array $user):bool{
 if(role_is($user,'manager') && can('orders.view_all'))return true;
 if(role_is($user,'employee') && can('orders.view_all'))return assigned_employee($order,$user);
 return role_is($user,'customer') && can('orders.own') && (int)$order['user_id']===(int)$user['id'];
}
function active_employee(int $id, bool $lock = false): bool {
    if ($id < 1) return false;
    $sql = "SELECT 1 FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.id=? AND u.is_active=1 AND r.code='employee'";
    $st = db()->prepare($sql.($lock ? ' FOR UPDATE' : ''));
    $st->execute([$id]);
    return (bool) $st->fetchColumn();
}

function may_process_order(array $order, array $user, bool $lockAssignment = false): bool {
    return (shop_manager($user) || assigned_employee($order, $user))
        && can('orders.process')
        && can('orders.view_all')
        && active_employee((int) ($order['assigned_to'] ?? 0), $lockAssignment);
}

function installation_has_users(): bool {
    return (bool) db()->query('SELECT EXISTS (SELECT 1 FROM users)')->fetchColumn();
}

function setup_is_local(): bool {
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}
function status_name(string $s):string{return ['placed'=>'Chờ xử lý','confirmed'=>'Đã xác nhận','packing'=>'Đang chuẩn bị','shipped'=>'Đang giao','delivered'=>'Hoàn thành'][$s]??$s;}
function status_class(string $s):string{return ['placed'=>'amber','confirmed'=>'blue','packing'=>'blue','shipped'=>'purple','delivered'=>'green'][$s]??'gray';}
function allowed_transition(string $now,string $next,bool $customer=false):bool{
 if($customer)return false;
 return in_array($next,['placed'=>['confirmed'],'confirmed'=>['packing'],'packing'=>['shipped'],'shipped'=>['delivered'],'delivered'=>[]][$now]??[],true);
}
function order_event(int $orderId,?int $actorId,string $from,string $to,string $note=''):void{db()->prepare('INSERT INTO order_events(order_id,actor_id,old_status,new_status,note) VALUES(?,?,?,?,?)')->execute([$orderId,$actorId,$from,$to,mb_cut($note,200)]);}
function log_stock(int $bookId,int $delta,?int $actorId,string $reason,?int $orderId=null):void{db()->prepare('INSERT INTO stock_logs(book_id,actor_id,order_id,delta,reason) VALUES(?,?,?,?,?)')->execute([$bookId,$actorId,$orderId,$delta,$reason]);}
function normalize_phone(string $s):?string{$s=preg_replace('/[\s.\-]/','',$s);if(preg_match('/^\+84[0-9]{9}$/D',$s))$s='0'.substr($s,3);return preg_match('/^0[0-9]{9}$/D',$s)?$s:null;}
function role_id(string $code):int{$st=db()->prepare('SELECT id FROM roles WHERE code=?');$st->execute([$code]);return (int)$st->fetchColumn();}
function add_user_role(int $uid,string $role):void{
 db()->prepare('INSERT IGNORE INTO user_roles(user_id,role_id) VALUES(?,?)')->execute([$uid,role_id($role)]);
 if($role==='customer')db()->prepare('INSERT IGNORE INTO customer_profiles(user_id) VALUES(?)')->execute([$uid]);
 if($role==='employee')db()->prepare('INSERT IGNORE INTO employee_profiles(user_id) VALUES(?)')->execute([$uid]);
}
function merge_guest_cart(int $uid):void{
 $guest=$_SESSION['guest_cart']??[];
 if(!is_array($guest)||!$guest)return;
 db()->beginTransaction();
 try{db()->prepare('INSERT IGNORE INTO carts(user_id) VALUES(?)')->execute([$uid]);$st=db()->prepare('SELECT id FROM carts WHERE user_id=? FOR UPDATE');$st->execute([$uid]);$cartId=(int)$st->fetchColumn();
 foreach($guest as $id=>$qty){$id=value_int($id);$qty=value_int($qty,1,20);if(!$id||!$qty)continue;
 $st=db()->prepare('SELECT stock,is_active FROM books WHERE id=?');$st->execute([$id]);$book=$st->fetch();if(!$book||(int)$book['is_active']!==1||(int)$book['stock']<=0)continue;
 $st=db()->prepare('SELECT quantity FROM cart_items WHERE cart_id=? AND book_id=?');$st->execute([$cartId,$id]);$old=(int)($st->fetchColumn()?:0);$new=min(20,(int)$book['stock'],$old+$qty);
 db()->prepare('INSERT INTO cart_items(cart_id,book_id,quantity) VALUES(?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)')->execute([$cartId,$id,$new]);}
 db()->commit();unset($_SESSION['guest_cart']);}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function complete_login(int $uid):never{session_regenerate_id(true);$_SESSION['uid']=$uid;unset($_SESSION['active_role']);$roles=role_memberships($uid);$_SESSION['active_role']=in_array('customer',$roles,true)?'customer':($roles[0]??'');if($_SESSION['active_role']==='customer' && can('cart.manage'))merge_guest_cart($uid);$to=$_SESSION['after_login']??'dashboard.php';unset($_SESSION['after_login']);if(($_SESSION['active_role']!=='customer' && $to!=='dashboard.php') || !in_array($to,['checkout.php','cart.php','dashboard.php'],true))$to='dashboard.php';redirect($to);}
