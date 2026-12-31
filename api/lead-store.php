<?php
declare(strict_types=1);
// All enquiry data stays in the validated private directory. No public retrieval endpoint.
function enquiry_json(array $record): string {
  return json_encode($record,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n";
}
function save_enquiry(array $c,string $ref,array $record): string {
  if(!preg_match('/^DES-[A-F0-9]{10}$/D',$ref))form_error('DES-F04');
  $dir=$c['storage'].DIRECTORY_SEPARATOR.'enquiries';
  if(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir))form_error('DES-F04');
  $resolved=realpath($dir);
  // Disallow symlinked enquiry directories, even inside private storage.
  if(!$resolved||$resolved!==$dir||!is_writable($resolved))form_error('DES-F04');
  $path=$dir.DIRECTORY_SEPARATOR.$ref.'.json';
  $old=umask(0077);
  $fp=@fopen($path,'xb');
  umask($old);
  if(!$fp)form_error('DES-F04');
  $ok=false;
  try {
    $json=enquiry_json($record);
    $ok=chmod($path,0600)&&fwrite($fp,$json)===strlen($json)&&fflush($fp);
    if($ok&&function_exists('fsync'))$ok=fsync($fp);
  }catch(Throwable $x){$ok=false;}
  finally{fclose($fp);}
  if(!$ok){@unlink($path);form_error('DES-F04');}
  return $path;
}
function update_enquiry(string $path,array $record): void {
  // A failed notification-status update must not remove the original enquiry.
  $temp=@tempnam(dirname($path),'tmp-');
  if($temp===false){error_log('DES enquiry notification status update failed');return;}
  try{
    $json=enquiry_json($record);
    if(!chmod($temp,0600)||file_put_contents($temp,$json,LOCK_EX)!==strlen($json)||!@rename($temp,$path))error_log('DES enquiry notification status update failed');
  }catch(Throwable $x){error_log('DES enquiry notification status update failed');}
  finally{if(is_file($temp))@unlink($temp);}
}
