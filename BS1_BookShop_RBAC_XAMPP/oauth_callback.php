<?php
require_once __DIR__.'/oauth_lib.php';
$provider=$_GET['provider']??'';$pending=$_SESSION['oauth_pending']??null;unset($_SESSION['oauth_pending']);
if(!is_string($provider)||!in_array($provider,['google','facebook'],true)||!is_array($pending)||($pending['provider']??null)!==$provider||!is_string($_GET['state']??null)||!hash_equals((string)$pending['state'],$_GET['state'])||(time()-(int)$pending['created'])>600){http_response_code(400);exit('OAuth state không hợp lệ hoặc đã hết hạn.');}
if(isset($_GET['error'])){flash('error','Bạn đã từ chối đăng nhập mạng xã hội.');redirect('login.php');}
$code=$_GET['code']??'';if(!is_string($code)||$code===''){http_response_code(400);exit('Thiếu authorization code.');}
try{
 $p=oauth_profile($provider,$code);$subject=$p['subject'];
 db()->beginTransaction();
 $st=db()->prepare('SELECT user_id FROM auth_identities WHERE provider=? AND provider_subject=? FOR UPDATE');$st->execute([$provider,$subject]);$known=$st->fetchColumn();
 $linkUid=$pending['link_uid'];
 if($linkUid!==null){
  $u=current_user(true);if(!$u||(int)$u['id']!==(int)$linkUid)throw new DomainException('Phiên liên kết tài khoản đã thay đổi.');
  if($known!==false && (int)$known!==(int)$linkUid)throw new DomainException('Tài khoản mạng xã hội đang liên kết với người khác.');
  if($known===false){$st=db()->prepare('SELECT 1 FROM auth_identities WHERE user_id=? AND provider=?');$st->execute([$linkUid,$provider]);if($st->fetchColumn())throw new DomainException('Bạn đã liên kết một tài khoản '.$provider.' khác.');
    db()->prepare('INSERT INTO auth_identities(user_id,provider,provider_subject) VALUES(?,?,?)')->execute([$linkUid,$provider,$subject]);}
  db()->commit();flash('success','Đã liên kết '.$provider.' vào tài khoản hiện tại.');redirect('profile.php');
 }
 if($known!==false){$uid=(int)$known;$st=db()->prepare('SELECT is_active FROM users WHERE id=?');$st->execute([$uid]);if((int)$st->fetchColumn()!==1)throw new DomainException('Tài khoản đã bị khóa.');}
 else{
  if(!installation_has_users() || setting('registration_enabled','1')!=='1')throw new DomainException('Đăng ký tài khoản mới hiện đang bị tắt.');
  $email=filter_var($p['email'],FILTER_VALIDATE_EMAIL)?strtolower($p['email']):null;
  if($email){$st=db()->prepare('SELECT id FROM users WHERE email=?');$st->execute([$email]);if($st->fetchColumn())$email=null;} // Không tự gộp tài khoản chỉ vì email trùng.
  $st=db()->prepare('INSERT INTO users(role_id,full_name,email,password_hash) VALUES(?,?,?,NULL)');$st->execute([role_id('customer'),mb_cut($p['name'],120),$email]);$uid=(int)db()->lastInsertId();add_user_role($uid,'customer');
  db()->prepare('INSERT INTO auth_identities(user_id,provider,provider_subject) VALUES(?,?,?)')->execute([$uid,$provider,$subject]);
 }
 db()->commit();complete_login($uid);
}catch(DomainException $e){if(db()->inTransaction())db()->rollBack();flash('error',$e->getMessage());redirect('login.php');}
catch(Throwable $e){if(db()->inTransaction())db()->rollBack();error_log('OAuth error: '.$e->getMessage());flash('error','Không thể đăng nhập mạng xã hội. Kiểm tra App ID/Secret, redirect URI và trạng thái ứng dụng.');redirect('login.php');}
