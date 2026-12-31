<?php
declare(strict_types=1);
require __DIR__.'/common.php';
$d=input_json();$c=config();csrf($d,$c);rate_limit($c,'checkout',8,600);
$ref=field($d,'reference',100);
if(!preg_match('/^[A-Za-z0-9_-]{20,100}$/',$ref))fail('Invalid or expired payment reference. Ask our team for a confirmed quote.','مرجع الدفع غير صالح أو منتهي. اطلب عرضاً مؤكداً من فريقنا.',404);
$q=quote_data($c,$ref);
if(!$q)fail('Invalid or expired payment reference. Ask our team for a confirmed quote.','مرجع الدفع غير صالح أو منتهي. اطلب عرضاً مؤكداً من فريقنا.',404);
$hash=hash('sha256',$ref);$lang=($d['lang']??'')==='ar'?'ar/':'';$url=rtrim($c['base_url'],'/').'/'.$lang;
try{
 $h=state_lock($c,$hash);
 try{
  $state=state_read($h);
  if(!empty($state['session_id'])){
   if($state['amount_fils']!==$q['amount_fils'])throw new RuntimeException('Quote modified');
   $session=stripe_request($c,'checkout/sessions/'.rawurlencode($state['session_id']));
   if(($session['status']??'')!=='open'||($session['payment_status']??'')==='paid')throw new RuntimeException('Quote session closed; issue a new quote');
  }else{
   // Persist the first attempt before contacting Stripe; retries reuse identical parameters.
   if(empty($state['checkout_expires'])){
    $expires=min(strtotime($q['expires_at']),time()+23*3600);
    if($expires<time()+31*60)throw new RuntimeException('Quote expires too soon');
    $state=['amount_fils'=>$q['amount_fils'],'quote_hash'=>$hash,'checkout_expires'=>$expires,'checkout_lang'=>$lang,'created_at'=>date(DATE_ATOM),'paid'=>false];
    state_write($h,$state);
   }
   if($state['amount_fils']!==$q['amount_fils']||$state['checkout_expires']<time()+30*60)throw new RuntimeException('Quote expired or modified');
   $url=rtrim($c['base_url'],'/').'/'.$state['checkout_lang'];
   $session=stripe_request($c,'checkout/sessions',[
     'mode'=>'payment','payment_method_types'=>['card'],'expires_at'=>$state['checkout_expires'],
     'line_items'=>[['price_data'=>['currency'=>'aed','unit_amount'=>$q['amount_fils'],'product_data'=>['name'=>$q['description']]],'quantity'=>1]],
     'success_url'=>$url.'payment-success.html?session_id={CHECKOUT_SESSION_ID}',
     'cancel_url'=>$url.'payment-failed.html','metadata'=>['quote_hash'=>$hash],
     'client_reference_id'=>$hash,
   ],'des-quote-'.$hash);
   $state['session_id']=$session['id'];
   state_write($h,$state);
  }
  if(!is_string($session['url']??null)||parse_url($session['url'],PHP_URL_HOST)!=='checkout.stripe.com'||parse_url($session['url'],PHP_URL_SCHEME)!=='https')throw new RuntimeException('Invalid redirect');
  $_SESSION['checkout'][$session['id']]=$hash;
  reply(['ok'=>true,'url'=>$session['url']]);
 }finally{flock($h,LOCK_UN);fclose($h);}
}catch(Throwable $x){error_log('DES checkout could not start');fail('Checkout is unavailable or this reference has already been used. Contact our team.','الدفع غير متاح أو تم استخدام هذا المرجع. تواصل مع فريقنا.',409);}
