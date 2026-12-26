<?php
define('ABSPATH',__DIR__);
define('OJ4_WEB_TIKTOK_CLIENT_KEY','client-key-test');
define('OJ4_WEB_TIKTOK_CLIENT_SECRET','client-secret-test');
$options=[];$transients=[];$httpQueue=[];$httpCalls=[];$assertions=0;
function get_option($k,$default=false){global $options;return array_key_exists($k,$options)?$options[$k]:$default;}
function add_option($k,$v,$deprecated='',$autoload=true){global $options;if(array_key_exists($k,$options))return false;$options[$k]=$v;return true;}
function delete_option($k){global $options;unset($options[$k]);return true;}
function ojc_write($k,$v){global $options;$options[$k]=$v;return get_option($k,null)===$v;}
function ojc_identity(){return 'test-identity';}
function ojc53_web(){return true;}
function ojc53_running(){return true;}
function current_user_can($cap){return true;}
function get_current_user_id(){return 1;}
function wp_salt($scheme){return 'test-salt';}
function wp_date($format,$timestamp,$timezone){return gmdate($format,$timestamp);}
function set_transient($k,$v,$ttl){global $transients;$transients[$k]=$v;return true;}
function get_transient($k){global $transients;return $transients[$k]??false;}
function delete_transient($k){global $transients;unset($transients[$k]);return true;}
function add_action(){return true;}
function check_admin_referer($action){return true;}
function wp_die($message){throw new RuntimeException($message);}
function admin_url($path=''){return 'https://ojojarocho.online/wp-admin/'.$path;}
function wp_get_referer(){return false;}
function wp_safe_redirect($url){throw new RuntimeException('redirect');}
function wp_redirect($url,$status=302){throw new RuntimeException('redirect');}
function add_query_arg($args,$url){return $url.(strpos($url,'?')===false?'?':'&').http_build_query($args,'','&',PHP_QUERY_RFC3986);}
function wp_json_encode($value){return json_encode($value);}
function is_wp_error($value){return false;}
function wp_remote_retrieve_body($response){return $response['body'];}
function wp_remote_retrieve_response_code($response){return $response['code'];}
function wp_safe_remote_request($url,$args){
    global $httpQueue,$httpCalls;
    $httpCalls[]=['url'=>$url,'args'=>$args];
    if(!$httpQueue)throw new RuntimeException('HTTP inesperado: '.$url);
    return array_shift($httpQueue);
}
function is_ssl(){return true;}
function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function esc_url($value){return $value;}
function esc_attr($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function sanitize_text_field($value){return trim((string)$value);}
function wp_nonce_url($url,$action){return $url.'&nonce=test';}
function checked($value,$current=true,$echo=true){return $value===$current?'checked':'';}
function status_header($code){return true;}
function nocache_headers(){return true;}
function ojc54_root(){return false;}
function ojc54_schedule($now){return ['2026-12-25',0,['clima'=>'Clima']];}
function ojc_event($key){return ['touched'=>time()];}
function get_post_meta($id,$key,$single){return 'key';}
function ojc54_media($id,$verify=false){global $mediaFile;return $mediaFile;}
function ojc55_caption($job,$channel){return $channel==='instagram'?'Caption de prueba':'';}
function ok($condition,$message){global $assertions;if(!$condition)throw new RuntimeException($message);$assertions++;}
function response($code,$data){return ['code'=>$code,'body'=>json_encode($data)];}
$mediaDir=sys_get_temp_dir().'/ojc77-'.bin2hex(random_bytes(4));mkdir($mediaDir,0700,true);
$mediaFile=$mediaDir.'/reel.mp4';file_put_contents($mediaFile,'mp4-test');
file_put_contents($mediaDir.'/status.json',json_encode(['media'=>['duration'=>10,'fps'=>24]]));
file_put_contents($mediaDir.'/job.json',json_encode(['profile'=>'web54','date'=>'2026-12-25','key'=>'clima','items'=>[]]));
require dirname(__DIR__).'/core/tiktok77.php';
$validToken=['access_token'=>'access-test','refresh_token'=>'refresh-test','open_id'=>'open-test','expires_in'=>86400,'refresh_expires_in'=>31536000,'scope'=>'user.info.basic,video.upload'];
$tokens=ojc77_token_response($validToken);
ok(is_array($tokens)&&$tokens['open_id']==='open-test','Token válido rechazado');
ok(ojc77_token_response(['access_token'=>'x'])===false,'Token incompleto aceptado');
$options['ojc77_tiktok_tokens']=$tokens;
ok(strpos(ojc77_upload('2026-12-25-clima',true),'no está autorizado')!==false,'Carga sin configuración permitida');
$c=['identity'=>ojc_identity(),'enabled'=>true,'auto'=>false,'open_id'=>'open-test','display_name'=>'Cuenta','authorized_at'=>time()-10,'binding'=>''];
$c['binding']=ojc77_binding($c);$options['ojc77_tiktok']=$c;
$httpQueue[]=response(200,['data'=>['publish_id'=>'v_inbox_url~v2.test'],'error'=>['code'=>'ok']]);
$result=ojc77_upload('2026-12-25-clima',true);
ok(strpos($result,'v_inbox_url~v2.test')!==false,'Inicio de borrador fallido: '.$result);
ok(count($httpCalls)===1,'La carga realizó llamadas HTTP inesperadas');
$call=$httpCalls[0];
ok($call['url']==='https://open.tiktokapis.com/v2/post/publish/inbox/video/init/','Endpoint incorrecto');
$payload=json_decode($call['args']['body'],true);
ok($payload['source_info']['source']==='PULL_FROM_URL','Origen incorrecto');
ok(strpos($payload['source_info']['video_url'],'ojc77mp4=')!==false&&strpos($payload['source_info']['video_url'],'sig=')!==false,'URL sin firma');
ok(!isset($payload['post_info'])&&!isset($payload['privacy_level']),'Payload de publicación directa');
$httpQueue[]=response(200,['data'=>['publish_id'=>'v_inbox_url~v2.sample'],'error'=>['code'=>'ok','log_id'=>'202612261210']]);
$result=ojc77_sample_upload();
ok(strpos($result,'Diagnóstico oficial iniciado')!==false&&strpos($result,'log=202612261210')!==false,'Diagnóstico oficial fallido: '.$result);
$sample=get_option(ojc77_slot('diagnostico-oficial'));
ok($sample['state']==='pendiente'&&$sample['publish_id']==='v_inbox_url~v2.sample','Estado del diagnóstico incorrecto');
$call=$httpCalls[count($httpCalls)-1];$payload=json_decode($call['args']['body'],true);
ok($payload['source_info']['source']==='PULL_FROM_URL'&&$payload['source_info']['video_url']===ojc77_sample_url(),'URL oficial incorrecta');
$before=count($httpCalls);$result=ojc77_sample_upload();
ok(strpos($result,'ya registrado')!==false&&count($httpCalls)===$before,'Diagnóstico oficial repetido');
$slot=ojc77_slot('2026-12-25-clima');$record=get_option($slot);
ok($record['state']==='pendiente','Estado inicial incorrecto');
$httpQueue[]=response(200,['data'=>['status'=>'SEND_TO_USER_INBOX'],'error'=>['code'=>'ok']]);
$message=ojc77_poll($slot,$record);$record=get_option($slot);
ok($record['state']==='enviada','Estado de bandeja incorrecto: '.$message);
$httpQueue[]=response(200,['data'=>['status'=>'PUBLISH_COMPLETE'],'error'=>['code'=>'ok']]);
$message=ojc77_poll($slot,$record);$record=get_option($slot);
ok($record['state']==='publicado','Estado publicado incorrecto: '.$message);
$diagSlot='ojc77_'.hash('sha256','diagnostic');
$options[$diagSlot]=['identity'=>ojc_identity(),'edition'=>'2026-12-25-general','state'=>'error','publish_id'=>'v_inbox_url~v2.diagnostic','code'=>'internal'];
$httpQueue[]=response(200,['data'=>['status'=>'FAILED','fail_reason'=>'internal','downloaded_bytes'=>1234],'error'=>['code'=>'ok','log_id'=>'202612252030']]);
$message=ojc77_poll($diagSlot,$options[$diagSlot]);$diag=get_option($diagSlot);
ok($diag['state']==='error'&&$diag['downloaded_bytes']===1234&&$diag['log_id']==='202612252030','Diagnóstico TikTok incompleto');
ok(strpos($message,'descargados=1234')!==false,'Bytes descargados ausentes del resultado');
$log=(array)get_option('ojc77_log',[]);
ok(strpos($log[0],'descargados=1234')!==false&&strpos($log[0],'log=202612252030')!==false,'Diagnóstico ausente del historial');
$record['state']='pendiente';$record['hash']=hash('sha256',hash_file('sha256',$mediaFile).'|Caption de prueba');$record['expires']=time()+3600;$record['binding']=$c['binding'];$options[$slot]=$record;
$signature=ojc77_sig($slot,$record);
ok(ojc77_asset(['ojc77mp4'=>$slot,'sig'=>$signature])===$mediaFile,'Asset válido rechazado');
ok(ojc77_asset(['ojc77mp4'=>$slot,'sig'=>str_repeat('0',64)])===null,'Firma inválida aceptada');
$record['expires']=time()-1;$options[$slot]=$record;
ok(ojc77_asset(['ojc77mp4'=>$slot,'sig'=>$signature])===null,'Asset expirado aceptado');
$record['expires']=time()+3600;$record['state']='error';$options[$slot]=$record;
$c['auto']=true;$options['ojc77_tiktok']=$c;$before=count($httpCalls);
$result=ojc77_upload('2026-12-25-clima',false);
ok(strpos($result,'reintento automático está detenido')!==false,'Reintento automático no bloqueado');
ok(count($httpCalls)===$before,'Reintento automático realizó HTTP');
$options['ojc77_index']['slots']=[];
for($i=0;$i<5;$i++){
    $pendingSlot='ojc77_'.hash('sha256','pending-'.$i);
    $options[$pendingSlot]=['identity'=>ojc_identity(),'edition'=>'2026-12-25-general','state'=>'enviada','updated'=>time()];
    $options['ojc77_index']['slots'][$pendingSlot]='2026-12-25-general';
}
ok(ojc77_pending_count()===5,'Conteo de pendientes incorrecto');
$before=count($httpCalls);$result=ojc77_upload('2026-12-25-general',true);
ok(strpos($result,'Límite de 5')!==false&&count($httpCalls)===$before,'Límite de pendientes no aplicado');
unlink($mediaFile);unlink($mediaDir.'/status.json');unlink($mediaDir.'/job.json');rmdir($mediaDir);
echo 'OK '.$assertions." aserciones\n";
