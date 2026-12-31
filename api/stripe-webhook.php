<?php
declare(strict_types=1);
require __DIR__.'/common.php';require __DIR__.'/smtp.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')fail('Method not allowed.','طريقة غير مسموحة.',405);
$c=config();$secret=$c['stripe_webhook_secret']??'';if(!$secret)unavailable();
if((int)($_SERVER['CONTENT_LENGTH']??0)>1048576)fail('Request too large.','الطلب كبير جداً.',413);
$raw=file_get_contents('php://input',false,null,0,1048577);if($raw===false||strlen($raw)>1048576)fail('Request too large.','الطلب كبير جداً.',413);
$sig=$_SERVER['HTTP_STRIPE_SIGNATURE']??'';$ts=0;$signatures=[];
foreach(explode(',',$sig) as $part){[$k,$v]=array_pad(explode('=',trim($part),2),2,'');if($k==='t'&&ctype_digit($v))$ts=(int)$v;if($k==='v1')$signatures[]=$v;}
$expected=hash_hmac('sha256',$ts.'.'.$raw,$secret);$valid=false;foreach($signatures as $v)if(hash_equals($expected,$v))$valid=true;
if(!$valid||abs(time()-$ts)>300)fail('Invalid signature.','توقيع غير صالح.',400);
$event=json_decode($raw,true);if(!is_array($event))fail('Invalid event.','حدث غير صالح.');
if(!in_array($event['type']??'',['checkout.session.completed','checkout.session.async_payment_succeeded'],true))reply(['ok'=>true]);
$s=$event['data']['object']??[];$hash=$s['metadata']['quote_hash']??'';
if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/',$hash))reply(['ok'=>true]);
try{
 $h=state_lock($c,$hash);
 try{
  $state=state_read($h);
  if(!$state)throw new RuntimeException('Quote state not present');
  if(!verified_session($s,$state,$hash))reply(['ok'=>true]);
  $state['paid']=true;$state['verified_at']=date(DATE_ATOM);$state['stripe_event']=$event['id']??'';state_write($h,$state);
  if(empty($state['notified'])){send_mail($c,$c['recipient']??'','Verified Stripe payment','Quote hash: '.$hash."\nSession: ".$s['id']."\nAED ".number_format($state['amount_fils']/100,2)."\nVerify in Stripe Dashboard before arranging fulfilment.");$state['notified']=true;state_write($h,$state);}
 }finally{flock($h,LOCK_UN);fclose($h);}
 reply(['ok'=>true]);
}catch(Throwable $x){error_log('DES webhook processing failed');unavailable();}
