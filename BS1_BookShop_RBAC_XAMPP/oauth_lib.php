<?php
require_once __DIR__.'/app.php';
$localOAuthConfig = __DIR__.'/oauth_config.php';
require_once is_file($localOAuthConfig) ? $localOAuthConfig : __DIR__.'/oauth_config.sample.php';
function oauth_available(string $provider):bool{return $provider==='google' ? GOOGLE_CLIENT_ID!=='' && GOOGLE_CLIENT_SECRET!=='' : ($provider==='facebook' && FACEBOOK_APP_ID!=='' && FACEBOOK_APP_SECRET!=='');}
function oauth_callback(string $provider):string{return rtrim(APP_URL,'/').'/oauth_'.$provider.'_callback.php';}
function oauth_request(string $url,?array $post=null,array $headers=[]):array{
 if(!function_exists('curl_init'))throw new RuntimeException('PHP cURL chưa được bật trong php.ini.');
 $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>18,CURLOPT_HTTPHEADER=>array_merge(['Accept: application/json'],$headers),CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true]);
 if($post!==null){curl_setopt($ch,CURLOPT_POST,true);curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($post));}
 $raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
 if($raw===false||$status<200||$status>=300)throw new RuntimeException('OAuth HTTP '.(int)$status.': '.mb_cut($error,120));
 $data=json_decode($raw,true);if(!is_array($data))throw new RuntimeException('Phản hồi OAuth không phải JSON.');return $data;
}
function oauth_profile(string $provider,string $code):array{
 if($provider==='google'){
  $token=oauth_request('https://oauth2.googleapis.com/token',['code'=>$code,'client_id'=>GOOGLE_CLIENT_ID,'client_secret'=>GOOGLE_CLIENT_SECRET,'redirect_uri'=>oauth_callback('google'),'grant_type'=>'authorization_code']);
  if(empty($token['access_token']))throw new RuntimeException('Không nhận được access token.');
  $info=oauth_request('https://openidconnect.googleapis.com/v1/userinfo',null,['Authorization: Bearer '.$token['access_token']]);
  if(empty($info['sub']))throw new RuntimeException('Google không trả về định danh.');
  return ['subject'=>(string)$info['sub'],'name'=>(string)($info['name']??'Khách hàng Google'),'email'=>!empty($info['email_verified'])?(string)($info['email']??''):null];
 }
 if($provider==='facebook'){
  $api='https://graph.facebook.com/'.FACEBOOK_GRAPH_VERSION;
  $token=oauth_request($api.'/oauth/access_token?'.http_build_query(['client_id'=>FACEBOOK_APP_ID,'redirect_uri'=>oauth_callback('facebook'),'client_secret'=>FACEBOOK_APP_SECRET,'code'=>$code]));
  if(empty($token['access_token']))throw new RuntimeException('Không nhận được Facebook access token.');
  $proof=hash_hmac('sha256',$token['access_token'],FACEBOOK_APP_SECRET);
  $info=oauth_request($api.'/me?'.http_build_query(['fields'=>'id,name,email','access_token'=>$token['access_token'],'appsecret_proof'=>$proof]));
  if(empty($info['id']))throw new RuntimeException('Facebook không trả về định danh.');
  return ['subject'=>(string)$info['id'],'name'=>(string)($info['name']??'Khách hàng Facebook'),'email'=>isset($info['email'])? (string)$info['email']:null];
 }
 throw new RuntimeException('Provider không hợp lệ.');
}
