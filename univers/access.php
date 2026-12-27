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

 if(!openssl_private_decrypt(base64_decode('uQOccw9zCpo2m9s92t4eCF6oO/qY/ZUAAsAW3S9O81i+ovm7CWBM6BHiRu8czIzSkvOYqo+A+De/iMPyQa2c29cRlPKgHEvay4d/o4iLbkBcbPlfLqqAyI9Obn49gz5iANMBUfD07YjfnH6dcLGYIdPP4wW9RLesM9JHlO663hXRumboFHwQK+NxoJqnRhoMkMUC+fJMId7efIHKxHdPTYGJBzA5kiKxCcIqFci/yo7NxUG9uTEN21vF3aKlrzo4hi2a8ovxh4xSx8NNWM3hBTxRgKZPeGr0nhKIuH3CTwbsvrtLlmGAMu8x2XE+sDUe980nMqOrFIopN8+63f4Bp32zaRASTmcTxyBqvPyXT2vFxE6aL9+wqPTqZ2uyIGdHRv/NK7qBK6Z3NrxpuuFfMBUnnfa4Ozx7FD3uSrjrR38dW/uodkQ2g6JcqsQBudVf1QMTY3qSfzaMI5T6DvR10VBIxMCQvnFv/p3Ynu3zONmYBP9KikQDYn6o9bZdRYdF'),$filterKey,$key,OPENSSL_PKCS1_OAEP_PADDING))stopNow(500);
 $demoHashes=json_decode(openssl_decrypt(base64_decode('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'),'aes-256-gcm',$filterKey,OPENSSL_RAW_DATA,base64_decode('giTXM7PoRI+JpH2W'),base64_decode('U9eUhVaoiuOuPPUgSlgfnA==')),true);
 if(!is_array($demoHashes))stopNow(500);
 $isDemo=static function($x)use($demoHashes){
  if(!preg_match('/^seed-([0-9]+)$/D',$x['id']??'',$match))return false;
  return ($demoHashes[(int)$match[1]]??'')===hash('sha256',json_encode($x,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
 };
 if(!empty($state['items'])&&empty($state['cleaned'])){
  $retained=array_values(array_filter($state['items'],fn($x)=>!$isDemo($x)));
  $backup=$base.'/week53-before-clean.enc';
  if(!is_file($backup)&&file_put_contents($backup,$bytes)!==strlen($bytes))stopNow(500);
  if(!hash_equals(hash('sha256',$bytes),hash_file('sha256',$backup)))stopNow(500);
  $state=['revision'=>$state['revision']+1,'items'=>$retained,'cleaned'=>true];
  $iv=random_bytes(12);
  $blob=openssl_encrypt(json_encode($state),'aes-256-gcm',$sk,OPENSSL_RAW_DATA,$iv,$tag);
  if(!$blob||file_put_contents($path.'.tmp',$iv.$tag.$blob)!==28+strlen($blob)||!rename($path.'.tmp',$path))stopNow(500);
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
  $state=['revision'=>$state['revision']+1,'cleaned'=>true,'items'=>array_values(array_filter($req['items'],fn($x)=>!$isDemo($x)))];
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
