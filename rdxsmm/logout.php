<?php
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$name=(string)($_SESSION['nirvahaka_hesaru']??'Administrator');
if(!empty($_SESSION['unohs'])){require_once __DIR__.'/conn.php';require_once dirname(__DIR__).'/scripthub/app_core.php';app_install_schema($conn);app_audit($name,'admin.logout','admin');}
$_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();header('Location: index.php?logout=1');exit;
