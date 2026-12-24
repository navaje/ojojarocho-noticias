<?php
$GLOBALS['options']=[];
$GLOBALS['activation']=[];
$GLOBALS['deactivation']=[];
$GLOBALS['writes']=0;
define('ABSPATH',__DIR__);
function ojc59_passive(){return false;}
function ojc53_web(){return true;}
function register_activation_hook($file,$callback){$GLOBALS['activation'][]=$callback;}
function register_deactivation_hook($file,$callback){$GLOBALS['deactivation'][]=$callback;}
function add_action(...$args){}
function add_shortcode(...$args){}
function shortcode_exists($tag){return true;}
function ojc65_hooks(){}
function get_option($key,$default=false){return array_key_exists($key,$GLOBALS['options'])?$GLOBALS['options'][$key]:$default;}
function ojc_write($key,$value){$GLOBALS['writes']++;$GLOBALS['options'][$key]=$value;return true;}
function wp_die($message){throw new RuntimeException($message);}
function check($condition,$message){if(!$condition)throw new RuntimeException($message);}
$root=sys_get_temp_dir().'/ojc82-config-'.bin2hex(random_bytes(6));
$core=$root.'/core';
mkdir($core,0700,true);
$modules=['environment','web53','migration59','video54','official56','reused','defaults','sources','transport','editorial','incidents','servicios','regional','facts','storage','weather','cards','cycle'];
foreach($modules as $module)file_put_contents($core.'/'.$module.'.php',"<?php\n");
$main=$root.'/ojojarocho-informa-beta.php';
copy(__DIR__.'/../ojojarocho-informa-beta.php',$main);
require $main;
check(count($GLOBALS['activation'])===1,'Debe registrarse una activación.');
check(count($GLOBALS['deactivation'])===0,'La desactivación no debe registrar borrado.');
$existing=['sources'=>['example'=>['feed'=>'https://example.invalid/feed','article'=>false]],'enabled'=>true];
$GLOBALS['options']['ojc53_web']=$existing;
($GLOBALS['activation'][0])(false);
check($GLOBALS['options']['ojc53_web']===$existing,'La activación alteró una configuración existente.');
check($GLOBALS['writes']===0,'La activación escribió una configuración existente.');
unset($GLOBALS['options']['ojc53_web']);
($GLOBALS['activation'][0])(false);
check($GLOBALS['options']['ojc53_web']===[],'No se inicializó una opción ausente.');
check($GLOBALS['writes']===1,'La inicialización ausente debe escribir una sola vez.');
$GLOBALS['options']['ojc53_web']=$existing;
try{
    ($GLOBALS['activation'][0])(true);
    check(false,'La activación de red debía rechazarse.');
}catch(RuntimeException $e){
    check($e->getMessage()==='No se pudo iniciar el perfil web en pausa.','Error de activación inesperado.');
}
check($GLOBALS['options']['ojc53_web']===$existing,'La activación de red alteró la configuración.');
check(strpos(file_get_contents($main),'Version: 4.0.0-rc.82.1')!==false,'Versión del parche incorrecta.');
foreach($modules as $module)unlink($core.'/'.$module.'.php');
unlink($main);
rmdir($core);
rmdir($root);
echo "OK · configuración preservada y opción ausente inicializada\n";
