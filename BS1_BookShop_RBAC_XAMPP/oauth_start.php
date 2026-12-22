<?php
require_once __DIR__.'/oauth_lib.php';
$provider=$_GET['provider']??'';
if(!is_string($provider)||!in_array($provider,['google','facebook'],true)){http_response_code(400);exit('Nhà cung cấp không hợp lệ.');}
if(!installation_has_users()){flash('error','Hãy thiết lập tài khoản demo trước khi đăng nhập.');redirect('login.php');}
if(!oauth_available($provider)){flash('error','Chưa cấu hình OAuth '.$provider.'. Xem README và oauth_config.php.');redirect('login.php');}
$link=isset($_GET['link']) && $_GET['link']==='1';
if($link&&!current_user())redirect('login.php');
if(!$link && current_user())redirect('profile.php');
$state=bin2hex(random_bytes(32));
$_SESSION['oauth_pending']=['state'=>$state,'provider'=>$provider,'link_uid'=>$link?(int)current_user()['id']:null,'created'=>time()];
if($provider==='google'){
 $url='https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id'=>GOOGLE_CLIENT_ID,'redirect_uri'=>oauth_callback('google'),'response_type'=>'code','scope'=>'openid email profile','state'=>$state,'prompt'=>'select_account']);
}else{
 $url='https://www.facebook.com/'.FACEBOOK_GRAPH_VERSION.'/dialog/oauth?'.http_build_query(['client_id'=>FACEBOOK_APP_ID,'redirect_uri'=>oauth_callback('facebook'),'response_type'=>'code','scope'=>'public_profile,email','state'=>$state]);
}
header('Location: '.$url,true,302);exit;
