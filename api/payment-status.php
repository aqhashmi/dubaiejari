<?php
declare(strict_types=1);
require __DIR__.'/common.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='GET')fail('Method not allowed.','طريقة غير مسموحة.',405);
$c=config();rate_limit($c,'payment-status',25,600);begin_session();
$id=$_GET['session_id']??'';if(!is_string($id)||!preg_match('/^cs_[A-Za-z0-9_]{8,200}$/',$id)||empty($_SESSION['checkout'][$id]))fail('Payment reference could not be verified in this browser. Contact our team.','تعذر التحقق من مرجع الدفع في هذا المتصفح. تواصل مع فريقنا.',404);
$hash=$_SESSION['checkout'][$id];
try{$h=state_lock($c,$hash);try{$state=state_read($h);$s=stripe_request($c,'checkout/sessions/'.rawurlencode($id));$paid=verified_session($s,$state,$hash);if($paid){$state['paid']=true;$state['verified_at']=date(DATE_ATOM);state_write($h,$state);}}finally{flock($h,LOCK_UN);fclose($h);}reply(['ok'=>true,'paid'=>$paid]);}catch(Throwable $x){error_log('DES payment status verification failed');unavailable();}
