<?php
declare(strict_types=1);
// Minimal authenticated SMTP transport; TLS peer and hostname verification remains enabled.
function smtp_read($socket,array $allowed): void {
  $line='';do{$line=fgets($socket,1024);if($line===false)throw new RuntimeException('SMTP response unavailable');}while(isset($line[3])&&$line[3]==='-');
  $code=(int)substr($line,0,3);if(!in_array($code,$allowed,true))throw new RuntimeException('SMTP rejected command (code '.$code.')');
}
function smtp_cmd($socket,string $command,array $allowed): void {
  $data=$command."\r\n";$len=strlen($data);
  for($sent=0;$sent<$len;){$n=fwrite($socket,substr($data,$sent));if($n===false||$n===0)throw new RuntimeException('SMTP write failed');$sent+=$n;}
  smtp_read($socket,$allowed);
}
function send_mail(array $c,string $to,string $subject,string $body,?string $replyTo=null): void {
  $from=$c['smtp_user']??'';$pass=$c['smtp_password']??'';$host=$c['smtp_host']??'';$port=(int)($c['smtp_port']??465);$security=$c['smtp_security']??'ssl';
  if(!filter_var($from,FILTER_VALIDATE_EMAIL)||!filter_var($to,FILTER_VALIDATE_EMAIL)||!$pass||!preg_match('/^[a-z0-9.-]+$/i',$host)||!in_array($port,[465,587],true)||!in_array($security,['ssl','starttls'],true)||($replyTo&&!filter_var($replyTo,FILTER_VALIDATE_EMAIL)))throw new RuntimeException('SMTP not configured');
  $ctx=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$host,'allow_self_signed'=>false]]);
  $socket=stream_socket_client(($security==='ssl'?'tls://':'tcp://').$host.':'.$port,$errno,$errstr,12,STREAM_CLIENT_CONNECT,$ctx);
  if(!$socket)throw new RuntimeException('SMTP unavailable');
  stream_set_timeout($socket,12);
  $stage='greeting';
  try{
    smtp_read($socket,[220]);$stage='EHLO';smtp_cmd($socket,'EHLO dubaiejariservices.com',[250]);
    if($security==='starttls'){$stage='STARTTLS';smtp_cmd($socket,'STARTTLS',[220]);if(!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new RuntimeException('TLS negotiation failed');smtp_cmd($socket,'EHLO dubaiejariservices.com',[250]);}
    $stage='authentication';smtp_cmd($socket,'AUTH LOGIN',[334]);smtp_cmd($socket,base64_encode($from),[334]);smtp_cmd($socket,base64_encode($pass),[235]);
    $stage='sender';smtp_cmd($socket,'MAIL FROM:<'.$from.'>',[250]);$stage='recipient';smtp_cmd($socket,'RCPT TO:<'.$to.'>',[250,251]);$stage='data';smtp_cmd($socket,'DATA',[354]);
    $headers=['From: Dubai Ejari Services <'.$from.'>','To: '.$to,'Subject: =?UTF-8?B?'.base64_encode($subject).'?=','Date: '.date(DATE_RFC2822),'MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8','Content-Transfer-Encoding: base64','Message-ID: <'.bin2hex(random_bytes(16)).'@dubaiejariservices.com>'];
    if($replyTo)$headers[]='Reply-To: '.$replyTo;
    $payload=implode("\r\n",$headers)."\r\n\r\n".chunk_split(base64_encode($body),76,"\r\n");smtp_cmd($socket,$payload.'.',[250]);try{smtp_cmd($socket,'QUIT',[221]);}catch(Throwable $ignored){}
  }catch(Throwable $x){error_log('DES SMTP stage failed: '.$stage);throw new RuntimeException('SMTP delivery failed');}finally{fclose($socket);}
}
