<?php
declare(strict_types=1);
require __DIR__.'/common.php';require __DIR__.'/smtp.php';require __DIR__.'/lead-store.php';
$d=input_json();$c=form_config();csrf($d,$c);rate_limit($c,'submit',5,600);
if(!empty($d['website']))fail('Invalid request.','طلب غير صالح.');
if(($d['consent']??'')!=='yes')fail('Consent is required.','الموافقة مطلوبة.');
$kind=field($d,'kind',20);if(!in_array($kind,['contact','apply'],true))fail('Invalid request.','طلب غير صالح.');
$name=field($d,'name',160);$email=field($d,'email',254);$phone=field($d,'phone',40);$message=field($d,'message',3000);$service=field($d,'service',40);
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!preg_match('/^\+?[0-9() .-]{7,40}$/',$phone)||preg_match('/[\r\n]/',$name)||preg_match('/[\r\n]/',$email))fail('Please enter valid contact details.','يرجى إدخال بيانات اتصال صحيحة.');
$services=['virtual-ejari','ejari-registration','ejari-renewal','ejari-cancellation','commercial-ejari','residential-ejari','virtual-office','office-rental','business-centres','business-setup','trade-license-renewal','pro-services','other'];
if(!in_array($service,$services,true))fail('Choose a valid service.','اختر خدمة صالحة.');
$customer=$kind==='apply'?field($d,'customer',20):'';
if($kind==='apply'&&!in_array($customer,['new','existing','residential','partner','other'],true))fail('Choose a customer type.','اختر نوع العميل.');
$reference='DES-'.strtoupper(bin2hex(random_bytes(5)));
$body="Reference: $reference\nRequest: $kind\nService: $service\nCustomer: $customer\nName: $name\nEmail: $email\nPhone: $phone\n\nMessage:\n$message";
// Persist the enquiry BEFORE attempting optional outbound email.
// The customer receives success only after a private file has been written.
$record=['reference'=>$reference,'received_at'=>gmdate(DATE_ATOM),'kind'=>$kind,'service'=>$service,'customer_type'=>$customer,'name'=>$name,'email'=>$email,'phone'=>$phone,'message'=>$message,'consent'=>true,'email_notification'=>'pending'];
$path=save_enquiry($c,$reference,$record);
// The owner expressly requested all website inquiries go to this mailbox.
$recipient='info@dubaiejariservices.com';
$subject='Website request '.$reference;
$notification='failed';
$transport='none';
if(filter_var($c['smtp_user']??'',FILTER_VALIDATE_EMAIL)&&!empty($c['smtp_password'])){
  try{
    send_mail($c,$recipient,$subject,$body,$email);
    $notification='sent';$transport='smtp';
  }catch(Throwable $x){error_log('DES SMTP enquiry notification failed for '.$reference);}
}
// Hostinger's built-in mail transport is a best-effort fallback. Never use the
// visitor's email as From or recipient; use only a validated Reply-To header.
if($notification!=='sent'&&function_exists('mail')){
  try{
    $headers=[
      'From'=>'Dubai Ejari Services <info@dubaiejariservices.com>',
      'Reply-To'=>$email,
      'MIME-Version'=>'1.0',
      'Content-Type'=>'text/plain; charset=UTF-8',
      'Content-Transfer-Encoding'=>'base64',
    ];
    if(mail($recipient,$subject,chunk_split(base64_encode($body),76,"\r\n"),$headers)){
      $notification='sent';$transport='hostinger_mail';
    }
  }catch(Throwable $x){error_log('DES Hostinger mail fallback failed for '.$reference);}
}
if($notification!=='sent')error_log('DES enquiry '.$reference.' saved privately; email notification not accepted');
$record['email_transport']=$transport;
$record['email_notification']=$notification;
update_enquiry($path,$record);
unset($_SESSION['csrf'],$_SESSION['csrf_time']);
reply(['ok'=>true,'reference'=>$reference]);
