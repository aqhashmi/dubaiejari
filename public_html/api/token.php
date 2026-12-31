<?php
declare(strict_types=1);
require __DIR__.'/common.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='GET')fail('Method not allowed.','طريقة غير مسموحة.',405);
$c=form_config();rate_limit($c,'token',60,600);begin_session();
if(empty($_SESSION['csrf'])||time()-($_SESSION['csrf_time']??0)>3500){$_SESSION['csrf']=bin2hex(random_bytes(32));$_SESSION['csrf_time']=time();}
reply(['ok'=>true,'form_release'=>'inquiry-mail-20261231','token'=>$_SESSION['csrf'],'ready_after_ms'=>max(0,(2-(time()-$_SESSION['csrf_time']))*1000)]);
