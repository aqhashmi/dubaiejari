<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function reply(array $a, int $code=200): never {http_response_code($code);echo json_encode($a, JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function fail(string $en,string $ar,int $code=400): never {reply(['ok'=>false,'message'=>$en,'message_ar'=>$ar],$code);}
function unavailable(): never {fail('Online service is temporarily unavailable. Please contact us on WhatsApp.','الخدمة الإلكترونية غير متاحة مؤقتاً. يرجى التواصل عبر واتساب.',503);}
function config(): array {
  static $c=null;if(is_array($c))return $c;
  $p=dirname(__DIR__,2).'/private/config.php';
  if(!is_file($p))unavailable();
  $c=require $p;if(!is_array($c)||!filter_var($c['base_url']??'',FILTER_VALIDATE_URL)||!str_starts_with($c['base_url'],'https://'))unavailable();
  return $c;
}
// Form-specific configuration is independent of Stripe activation.
// Private settings may override the original SMTP setup without changing checkout secrets.
function form_config(): array {
  $private=dirname(__DIR__,2).'/private';
  $c=['base_url'=>'https://dubaiejariservices.com','storage'=>$private.'/storage'];
  $legacy=$private.'/config.php';
  if(is_file($legacy)) {
    try{$saved=require $legacy;if(is_array($saved))$c=array_replace($c,$saved);else error_log('DES-F01: invalid private configuration');}
    catch(Throwable $x){error_log('DES-F01: private configuration could not be read');}
  }
  $overrides=$private.'/form-mail.php';
  if(is_file($overrides)){
    try{
      $mail=require $overrides;
      if(is_array($mail))foreach(['smtp_host','smtp_port','smtp_security','smtp_user','smtp_password','recipient'] as $k){
        if(array_key_exists($k,$mail))$c[$k]=$mail[$k];
      }
    }catch(Throwable $x){error_log('DES-F01: private mail configuration could not be read');}
  }
  // Form traffic is permitted only from the confirmed public website.
  $c['base_url']='https://dubaiejariservices.com';
  $c['allowed_origins']=['https://dubaiejariservices.com','https://www.dubaiejariservices.com'];
  // Storage cannot be publicly accessible. Require a real document root and resolve symlinks.
  $documentRoot=$_SERVER['DOCUMENT_ROOT']??'';
  if(!is_string($documentRoot)||$documentRoot==='')form_error('DES-F02');
  $root=realpath($documentRoot);
  if(!$root||$root===DIRECTORY_SEPARATOR)form_error('DES-F02');
  $dir=$c['storage']??'';
  if(!is_string($dir)||$dir===''||!str_starts_with($dir,DIRECTORY_SEPARATOR))form_error('DES-F02');
  // Require the existing parent (or nearest existing ancestor) to be outside the web root.
  $ancestor=$dir;
  while(!file_exists($ancestor)&&dirname($ancestor)!==$ancestor)$ancestor=dirname($ancestor);
  $parent=realpath($ancestor);
  if(!$parent||path_within($parent,$root))form_error('DES-F02');
  if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))form_error('DES-F02');
  $resolved=realpath($dir);
  if(!$resolved||path_within($resolved,$root)||!is_writable($resolved))form_error('DES-F02');
  $c['storage']=$resolved;
  return $c;
}
function path_within(string $path,string $root): bool {
  $root=rtrim($root,DIRECTORY_SEPARATOR);
  return $path===$root||str_starts_with($path,$root.DIRECTORY_SEPARATOR);
}
function form_error(string $code): never {
  error_log('DES form incident '.$code);
  fail('Online service is temporarily unavailable. Please contact us on WhatsApp. Support code: '.$code,
       'الخدمة الإلكترونية غير متاحة مؤقتاً. يرجى التواصل عبر واتساب. رمز الدعم: '.$code,503);
}
function storage(array $c): string {
  $d=$c['storage']??'';if(!$d||(!is_dir($d)&&!mkdir($d,0700,true)))unavailable();return $d;
}
function begin_session(): void {
  if(session_status()===PHP_SESSION_ACTIVE)return;
  ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
  session_name('DES_SESSION');
  session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
  if(!session_start())form_error('DES-F03');
}
function input_json(): array {
  if(($_SERVER['REQUEST_METHOD']??'')!=='POST')fail('Method not allowed.','طريقة غير مسموحة.',405);
  if((int)($_SERVER['CONTENT_LENGTH']??0)>22000)fail('Request too large.','الطلب كبير جداً.',413);
  $raw=file_get_contents('php://input',false,null,0,22001);
  if($raw===false||strlen($raw)>22000)fail('Request too large.','الطلب كبير جداً.',413);
  $data=json_decode($raw,true);
  if(!is_array($data))fail('Invalid request.','طلب غير صالح.');
  return $data;
}
function csrf(array $d,array $c): void {
  begin_session();
  $origin=$_SERVER['HTTP_ORIGIN']??'';
  $origins=$c['allowed_origins']??[rtrim($c['base_url'],'/')];
  if($origin!==''&&!in_array(rtrim($origin,'/'),$origins,true))fail('Invalid request origin.','مصدر الطلب غير صالح.',403);
  if(!is_string($d['csrf']??null)||empty($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$d['csrf'])||time()-($_SESSION['csrf_time']??0)>3600)fail('Your form session expired. Please try again.','انتهت جلسة النموذج. يرجى المحاولة مجدداً.',403);
  if(time()-($_SESSION['csrf_time']??0)<2)fail('Please wait two seconds and try again.','يرجى الانتظار ثانيتين والمحاولة مجدداً.',429);
}
function rate_limit(array $c,string $scope,int $n=6,int $window=600): void {
  $f=storage($c).'/rate-'.hash('sha256',$scope.'|'.($_SERVER['REMOTE_ADDR']??'unknown')).'.json';
  $h=fopen($f,'c+');if(!$h||!flock($h,LOCK_EX))unavailable();
  $old=json_decode(stream_get_contents($h),true);$now=time();$times=array_values(array_filter(is_array($old)?$old:[],fn($x)=>is_int($x)&&$x>$now-$window));
  if(count($times)>=$n){flock($h,LOCK_UN);fclose($h);fail('Too many requests. Try again later.','طلبات كثيرة. حاول لاحقاً.',429);}
  $times[]=$now;rewind($h);ftruncate($h,0);fwrite($h,json_encode($times));fflush($h);flock($h,LOCK_UN);fclose($h);
}
function field(array $d,string $key,int $max,bool $required=true): string {
  $v=$d[$key]??'';if(!is_string($v))fail('Invalid field.','حقل غير صالح.');
  $v=trim($v);if(strlen($v)>$max*4||!preg_match('//u',$v)||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v)||($required&&$v===''))fail('Please check the required fields.','يرجى التحقق من الحقول المطلوبة.');
  if(function_exists('mb_strlen')&&mb_strlen($v,'UTF-8')>$max)fail('A field is too long.','أحد الحقول طويل جداً.');
  return $v;
}
function stripe_request(array $c,string $endpoint,?array $data=null,?string $idempotency=null): array {
  $key=$c['stripe_secret']??'';if(!$key||!function_exists('curl_init'))throw new RuntimeException('Stripe not configured');
  $ch=curl_init('https://api.stripe.com/v1/'.$endpoint);$headers=['Authorization: Bearer '.$key];
  if($idempotency)$headers[]='Idempotency-Key: '.$idempotency;
  if($data!==null){$headers[]='Content-Type: application/x-www-form-urlencoded';curl_setopt($ch,CURLOPT_POST,true);curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($data));}
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
  $raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);$out=is_string($raw)?json_decode($raw,true):null;
  if($status<200||$status>=300||!is_array($out))throw new RuntimeException('Stripe request failed');return $out;
}
function quote_data(array $c,string $ref): ?array {
  $p=$c['quote_file']??'';if(!is_file($p))return null;
  $all=json_decode(file_get_contents($p),true);$q=is_array($all)?($all[$ref]??null):null;
  if(!is_array($q)||!is_int($q['amount_fils']??null)||$q['amount_fils']<100||$q['amount_fils']>99999999||!is_string($q['description']??null)||!is_string($q['expires_at']??null)||strtotime($q['expires_at'])<time()||($q['eligible']??false)!==true)return null;
  return $q;
}
function state_lock(array $c,string $hash){
  if(!preg_match('/^[a-f0-9]{64}$/',$hash))throw new RuntimeException('Invalid state key');
  $h=fopen(storage($c).'/checkout-'.$hash.'.json','c+');if(!$h||!flock($h,LOCK_EX))throw new RuntimeException('State unavailable');return $h;
}
function state_read($h): array {rewind($h);$a=json_decode(stream_get_contents($h),true);return is_array($a)?$a:[];}
function state_write($h,array $a): void {rewind($h);ftruncate($h,0);$s=json_encode($a,JSON_THROW_ON_ERROR);if(fwrite($h,$s)!==strlen($s)||!fflush($h))throw new RuntimeException('State write failed');}
function verified_session(array $s,array $state,string $hash): bool {
 return ($s['id']??null)===($state['session_id']??null)&&($s['mode']??'')==='payment'&&($s['status']??'')==='complete'&&($s['payment_status']??'')==='paid'&&($s['currency']??'')==='aed'&&($s['amount_total']??null)===($state['amount_fils']??null)&&($s['metadata']['quote_hash']??'')===$hash;
}
