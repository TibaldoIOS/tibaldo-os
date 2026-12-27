<?php
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
function stopNow($n){http_response_code($n);exit;}
$base=dirname(__DIR__,2).'/.univers-owner-v3';
if(!is_dir($base)&&!mkdir($base,0700))stopNow(500);
umask(0077);
$lock=fopen($base.'/lock','c');
if(!$lock||!flock($lock,LOCK_EX))stopNow(500);
$file=$base.'/private.pem';
if(!file_exists($file)){
 $rsa=openssl_pkey_new(['private_key_bits'=>3072,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
 if(!$rsa||!openssl_pkey_export_to_file($rsa,$file))stopNow(500);
}
$key=openssl_pkey_get_private(file_get_contents($file));
flock($lock,LOCK_UN);
if(!$key)stopNow(500);
if(isset($_GET['public'])){header('Content-Type: text/plain');echo openssl_pkey_get_details($key)['key'];exit;}
$token=$_SERVER['HTTP_X_SESSION']??'';
if(!preg_match('/^[a-zA-Z0-9._-]{30,6000}$/D',$token))stopNow(401);
$js=file_get_contents(dirname(__DIR__).'/assets/index-DIDA2ZeP.js');
preg_match_all('/eyJ[A-Za-z0-9_-]+\.eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+/',$js,$keys);
foreach($keys[0] as $k){
 $p=json_decode(base64_decode(strtr(explode('.',$k)[1],'-_','+/')),true);
 if(($p['role']??'')==='anon'&&($p['ref']??'')==='gwptzcneymjocsorxlfk'){$anon=$k;break;}
}
if(empty($anon))stopNow(502);
$c=curl_init('https://gwptzcneymjocsorxlfk.supabase.co/auth/v1/user');
curl_setopt_array($c,[CURLOPT_HTTPHEADER=>['apikey: '.$anon,'Authorization: Bearer '.$token],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);
$user=json_decode(curl_exec($c),true);
if(curl_getinfo($c,CURLINFO_HTTP_CODE)!==200||empty($user['email_confirmed_at'])||hash('sha256',strtolower($user['email']??''))!=='3b6c580592ce679e896e257b5c39412a3951ee09ab1e68466e9a18f49b01fca8')stopNow(403);
if(isset($_GET['sync'])){
 header('Content-Type: application/json');
 if($_SERVER['REQUEST_METHOD']!=='POST')stopNow(405);
 $req=json_decode(file_get_contents('php://input',false,null,0,2000001),true);
 if(!is_array($req)||!is_int($req['revision']??null))stopNow(400);
 $path=$base.'/week53.enc';
 $sk=hash_hmac('sha256','univers-week53-v1',file_get_contents($file),true);
 if(!flock($lock,LOCK_EX))stopNow(500);
 $state=['revision'=>0,'items'=>null];
 if(is_file($path)){
  $bytes=file_get_contents($path);
  $plain=openssl_decrypt(substr($bytes,28),'aes-256-gcm',$sk,OPENSSL_RAW_DATA,substr($bytes,0,12),substr($bytes,12,16));
  if(!$plain||!is_array($state=json_decode($plain,true)))stopNow(500);
 }
 if($req['revision']!==$state['revision']){
  echo json_encode($state);exit;
 }
 if(array_key_exists('items',$req)){
  if(!is_array($req['items'])||count($req['items'])>3000)stopNow(422);
  $ids=[];
  foreach($req['items'] as $x){
   if(!is_array($x)||!is_string($x['id']??null)||isset($ids[$x['id']])||!is_string($x['t']??null)||!is_int($x['u']??null)||$x['u']< -1||$x['u']>8||!is_int($x['d']??null)||$x['d']< -1||$x['d']>6||!is_numeric($x['a']??null)||!is_numeric($x['b']??null))stopNow(422);
   $ids[$x['id']]=1;
  }
  $state=['revision'=>$state['revision']+1,'items'=>array_values($req['items'])];
  $iv=random_bytes(12);
  $blob=openssl_encrypt(json_encode($state),'aes-256-gcm',$sk,OPENSSL_RAW_DATA,$iv,$tag);
  if(!$blob)stopNow(500);
  $tmp=$path.'.tmp';
  if(file_put_contents($tmp,$iv.$tag.$blob)!==28+strlen($blob)||!rename($tmp,$path))stopNow(500);
 }
 echo json_encode(['revision'=>$state['revision'],'ok'=>true]);exit;
}

if(!file_exists(__DIR__.'/data.bin'))stopNow(503);
$d=json_decode(file_get_contents(__DIR__.'/data.bin'),true);
if(!openssl_private_decrypt(base64_decode($d['k']),$secret,$key,OPENSSL_PKCS1_OAEP_PADDING))stopNow(500);
$page=openssl_decrypt(base64_decode($d['body']),'aes-256-gcm',$secret,OPENSSL_RAW_DATA,base64_decode($d['iv']),base64_decode($d['tag']));
if(!$page)stopNow(500);
header('X-Univers: private');
header('Content-Type: text/html; charset=utf-8');
echo $page;
