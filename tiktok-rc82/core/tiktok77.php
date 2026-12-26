<?php
if(!defined('ABSPATH'))exit;

function ojc77_value($key){
    $name='OJ4_WEB_'.$key;
    return defined($name)&&is_string(constant($name))?trim(constant($name)):'';
}
function ojc77_config(){
    $c=get_option('ojc77_tiktok',[]);
    return is_array($c)&&($c['identity']??'')===ojc_identity()?$c:[];
}
function ojc77_tokens(){
    $t=get_option('ojc77_tiktok_tokens',[]);
    return is_array($t)&&($t['identity']??'')===ojc_identity()?$t:[];
}
function ojc77_binding($c){
    return hash('sha256',serialize([ojc_identity(),$c['open_id']??'',ojc77_value('TIKTOK_CLIENT_KEY')]));
}
function ojc77_ready(){
    $c=ojc77_config();$t=ojc77_tokens();
    return ojc53_web()&&!empty($c['enabled'])&&!empty($c['open_id'])&&!empty($c['authorized_at'])&&
        ($c['binding']??'')===ojc77_binding($c)&&!empty($t['access_token'])&&($t['open_id']??'')===$c['open_id'];
}
function ojc77_admin(){
    return ojc53_web()&&current_user_can('manage_options')&&current_user_can('publish_posts');
}
function ojc77_cutoff($cfg){
    $c=ojc77_config();
    return !empty($c['auto'])&&ojc77_ready()?(int)$c['authorized_at']:0;
}
function ojc77_variant($id,$verify=false){
    if(!($file=ojc54_media($id,$verify)))return null;
    $d=dirname($file);$m=json_decode(file_get_contents($d.'/status.json'),true)['media'];$j=json_decode(file_get_contents($d.'/job.json'),true);
    if(isset($m['job55'])&&$m['job55']!==hash_file('sha256',$d.'/job.json'))return null;
    $length=$m['duration']??0;
    if(!is_numeric($length)||$length>180||$length<3||abs((float)($m['fps']??0)-24)>0.1)return null;
    return ['file'=>$file,'job'=>$j,'seconds'=>$length,'bytes'=>filesize($file)];
}
function ojc77_caption($job){
    return ojc55_caption($job,'instagram');
}
function ojc77_slot($edition){
    return 'ojc77_'.hash('sha256',ojc_identity().'|tiktok|'.$edition);
}
function ojc77_sig($key,$r){
    return hash_hmac('sha256',$key.'|'.$r['hash'].'|'.$r['expires'],wp_salt('auth'));
}
function ojc77_log($edition,$state,$http=0,$code='',$details=[]){
    $code=preg_replace('/[^a-z0-9_.-]/i','',substr((string)$code,0,80));
    $line=wp_date('d/m H:i',time(),new DateTimeZone('America/Mexico_City')).' · tiktok · '.$edition.' · '.$state.' · HTTP '.(int)$http.($code?' · '.$code:'');
    foreach($details as $key=>$value){
        $key=preg_replace('/[^a-z0-9_]/i','',(string)$key);$value=preg_replace('/[^a-z0-9_.-]/i','',(string)$value);
        if($key&&$value!=='')$line.=' · '.$key.'='.$value;
    }
    $log=(array)get_option('ojc77_log',[]);array_unshift($log,$line);
    ojc_write('ojc77_log',array_slice($log,0,30));
    return $line;
}
function ojc77_request($path,$token,$data=[],$form=false,$method='POST'){
    $urls=[
        '/v2/oauth/token/'=>'https://open.tiktokapis.com/v2/oauth/token/',
        '/v2/user/info/'=>'https://open.tiktokapis.com/v2/user/info/',
        '/v2/post/publish/inbox/video/init/'=>'https://open.tiktokapis.com/v2/post/publish/inbox/video/init/',
        '/v2/post/publish/status/fetch/'=>'https://open.tiktokapis.com/v2/post/publish/status/fetch/'
    ];
    if(!isset($urls[$path])||!in_array($method,['GET','POST'],true))return [0,[]];
    $url=$urls[$path];
    $args=['method'=>$method,'timeout'=>20,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>65536,'headers'=>[]];
    if($token!=='')$args['headers']['Authorization']='Bearer '.$token;
    if($method==='GET'){
        if($data)$url.='?'.http_build_query($data,'','&',PHP_QUERY_RFC3986);
    }else{
        $args['headers']['Content-Type']=$form?'application/x-www-form-urlencoded':'application/json; charset=UTF-8';
        $args['body']=$form?http_build_query($data,'','&',PHP_QUERY_RFC3986):wp_json_encode($data);
    }
    $response=wp_safe_remote_request($url,$args);
    if(is_wp_error($response))return [0,['error'=>['code'=>'wp_http_error']]];
    $decoded=json_decode(wp_remote_retrieve_body($response),true);
    return [(int)wp_remote_retrieve_response_code($response),is_array($decoded)?$decoded:[]];
}
function ojc77_token_response($r){
    foreach(['access_token','refresh_token','open_id'] as $k){
        if(!isset($r[$k])||!is_string($r[$k])||strlen($r[$k])<1||strlen($r[$k])>4096)return false;
    }
    if(!is_numeric($r['expires_in']??null)||!is_numeric($r['refresh_expires_in']??null))return false;
    return [
        'identity'=>ojc_identity(),'access_token'=>$r['access_token'],'refresh_token'=>$r['refresh_token'],
        'open_id'=>$r['open_id'],'expires_at'=>time()+(int)$r['expires_in'],
        'refresh_expires_at'=>time()+(int)$r['refresh_expires_in'],'scope'=>(string)($r['scope']??'')
    ];
}
function ojc77_refresh(){
    $t=ojc77_tokens();
    if(($t['expires_at']??0)>time()+1800)return $t;
    if(empty($t['refresh_token'])||($t['refresh_expires_at']??0)<=time())return false;
    [$http,$r]=ojc77_request('/v2/oauth/token/','',[
        'client_key'=>ojc77_value('TIKTOK_CLIENT_KEY'),'client_secret'=>ojc77_value('TIKTOK_CLIENT_SECRET'),
        'grant_type'=>'refresh_token','refresh_token'=>$t['refresh_token']
    ],true);
    $new=$http===200?ojc77_token_response($r):false;
    if(!$new||($new['open_id']??'')!==($t['open_id']??''))return false;
    return ojc_write('ojc77_tiktok_tokens',$new)?$new:false;
}
function ojc77_back($message){
    set_transient('ojc77_notice_'.get_current_user_id(),$message,120);
    $url=wp_get_referer()?wp_get_referer():admin_url('admin.php?page=ojc77');
    wp_safe_redirect($url);exit;
}
function ojc77_oauth_start(){
    if(!ojc77_admin())wp_die('Acceso restringido.');
    check_admin_referer('ojc77_oauth_start');
    if(!ojc77_value('TIKTOK_CLIENT_KEY')||!ojc77_value('TIKTOK_CLIENT_SECRET'))wp_die('Faltan las constantes de TikTok en wp-config.php.');
    $state=bin2hex(random_bytes(32));
    set_transient('ojc77_oauth_'.get_current_user_id(),[
        'identity'=>ojc_identity(),'state'=>hash('sha256',$state),'expires'=>time()+600
    ],600);
    $url='https://www.tiktok.com/v2/auth/authorize/?'.http_build_query([
        'client_key'=>ojc77_value('TIKTOK_CLIENT_KEY'),'scope'=>'user.info.basic,video.upload',
        'response_type'=>'code','redirect_uri'=>'https://ojojarocho.online/tiktok-oauth/','state'=>$state
    ],'','&',PHP_QUERY_RFC3986);
    wp_redirect($url,302);exit;
}
function ojc77_oauth_result($title,$message,$status=200){
    status_header($status);nocache_headers();header('X-Robots-Tag: noindex, nofollow');
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.esc_html($title).'</title><body style="font-family:sans-serif;max-width:720px;margin:48px auto;padding:24px"><h1>'.esc_html($title).'</h1><p>'.esc_html($message).'</p><p><a href="'.esc_url(admin_url('admin.php?page=ojc77')).'">Volver a TikTok Drafts RC77</a></p></body></html>';
    exit;
}
function ojc77_oauth_callback(){
    if(!is_page('tiktok-oauth'))return;
    if(!ojc77_admin())ojc77_oauth_result('Acceso restringido','Inicia sesión como administrador y repite la autorización.',403);
    $saved=get_transient('ojc77_oauth_'.get_current_user_id());
    $state=$_GET['state']??'';$code=$_GET['code']??'';
    if(!is_array($saved)||($saved['identity']??'')!==ojc_identity()||($saved['expires']??0)<time()||
       !is_string($state)||!hash_equals((string)($saved['state']??''),hash('sha256',$state))){
        ojc77_oauth_result('Solicitud no válida','El estado OAuth no coincide o expiró. Regresa al panel y repite la autorización.',403);
    }
    delete_transient('ojc77_oauth_'.get_current_user_id());
    if(!is_string($code)||!preg_match('/^[!-~]{1,256}$/D',$code))ojc77_oauth_result('Código no válido','TikTok no devolvió un código de autorización válido.',400);
    [$http,$r]=ojc77_request('/v2/oauth/token/','',[
        'client_key'=>ojc77_value('TIKTOK_CLIENT_KEY'),'client_secret'=>ojc77_value('TIKTOK_CLIENT_SECRET'),
        'code'=>$code,'grant_type'=>'authorization_code','redirect_uri'=>'https://ojojarocho.online/tiktok-oauth/'
    ],true);
    $tokens=$http===200?ojc77_token_response($r):false;
    if(!$tokens)ojc77_oauth_result('No se pudo autorizar','TikTok no confirmó los tokens. Revisa los scopes y repite el proceso.',400);
    $c=['identity'=>ojc_identity(),'enabled'=>false,'auto'=>false,'open_id'=>$tokens['open_id'],
        'display_name'=>'','authorized_at'=>time(),'binding'=>''];
    $c['binding']=ojc77_binding($c);
    if(!ojc_write('ojc77_tiktok_tokens',$tokens)||!ojc_write('ojc77_tiktok',$c))ojc77_oauth_result('Guardado no confirmado','No se pudo guardar la autorización. No se habilitó ningún envío.',500);
    [$info_http,$info]=ojc77_request('/v2/user/info/',$tokens['access_token'],['fields'=>'open_id,display_name,avatar_url'],false,'GET');
    $u=$info['data']['user']??$info['data']??[];
    if($info_http===200&&($u['open_id']??'')===$tokens['open_id']&&isset($u['display_name'])){
        $c['display_name']=sanitize_text_field((string)$u['display_name']);ojc_write('ojc77_tiktok',$c);
    }
    ojc77_oauth_result('TikTok autorizado','La cuenta quedó vinculada. Los borradores permanecen desactivados hasta que los habilites en Ojo Jarocho Web.');
}
function ojc77_settings_action(){
    if(!ojc77_admin())wp_die('Acceso restringido.');
    check_admin_referer('ojc77_settings');
    $c=ojc77_config();$t=ojc77_tokens();
    if(!$c||!$t)ojc77_back('Primero autoriza una cuenta TikTok.');
    $enabled=!empty($_POST['enabled']);$auto=!empty($_POST['auto']);
    if(($enabled||$auto)&&empty($_POST['confirm']))ojc77_back('Falta la confirmación explícita para habilitar borradores.');
    $c['enabled']=$enabled;$c['auto']=$enabled&&$auto;$c['binding']=ojc77_binding($c);
    ojc77_back(ojc_write('ojc77_tiktok',$c)?'Configuración TikTok guardada.':'No se pudo guardar la configuración TikTok.');
}
function ojc77_disconnect(){
    if(!ojc77_admin())wp_die('Acceso restringido.');
    check_admin_referer('ojc77_disconnect');
    delete_option('ojc77_tiktok');delete_option('ojc77_tiktok_tokens');
    ojc77_back('TikTok desconectado. Revoca también el acceso desde la configuración de tu cuenta TikTok.');
}
function ojc77_index(){
    $i=get_option('ojc77_index',[]);
    return is_array($i)&&($i['identity']??'')===ojc_identity()&&isset($i['slots'])&&is_array($i['slots'])?$i:['identity'=>ojc_identity(),'slots'=>[]];
}
function ojc77_track($slot,$edition){
    $i=ojc77_index();$i['slots'][$slot]=$edition;
    if(!ojc_write('ojc77_index',$i))throw new RuntimeException('No se confirmó el índice TikTok');
}
function ojc77_pending_count(){
    $n=0;$now=time();
    foreach(ojc77_index()['slots'] as $slot=>$edition){
        $r=get_option($slot,[]);
        if(($r['identity']??'')===ojc_identity()&&in_array($r['state']??'', ['cargando','pendiente','enviada'],true)&&($r['at']??$r['updated']??0)>=$now-86400)$n++;
    }
    return $n;
}
function ojc77_sample_url(){
    return 'https://sf16-va.tiktokcdn.com/obj/eden-va2/uvpapzpbxjH-aulauvJ-WV%5B%5B/ljhwZthlaukjlkulzlp/3min.mp4';
}
function ojc77_sample_upload(){
    if(!ojc77_ready()||!ojc77_admin())return 'TikTok no está autorizado para esta acción';
    if(ojc77_pending_count()>=5)return 'Límite de 5 borradores pendientes en 24 horas';
    $edition='diagnostico-oficial';$slot=ojc77_slot($edition);$old=get_option($slot,null);
    if(is_array($old)){
        if(($old['identity']??'')!==ojc_identity())return 'Reserva TikTok de otra instalación';
        return 'Diagnóstico oficial ya registrado · '.($old['state']??'error');
    }
    $t=ojc77_refresh();if(!$t)return 'La sesión TikTok expiró; vuelve a autorizar la cuenta';
    $c=ojc77_config();$r=['identity'=>ojc_identity(),'edition'=>$edition,'binding'=>$c['binding'],'state'=>'cargando','sample'=>true,
        'expires'=>time()+3600,'attempts'=>1,'at'=>time(),'updated'=>time()];
    if(!add_option($slot,$r,'',false))return 'No se pudo reservar el diagnóstico';
    ojc77_track($slot,$edition);
    [$http,$reply]=ojc77_request('/v2/post/publish/inbox/video/init/',$t['access_token'],[
        'source_info'=>['source'=>'PULL_FROM_URL','video_url'=>ojc77_sample_url()]
    ]);
    $data=is_array($reply['data']??null)?$reply['data']:[];$error=is_array($reply['error']??null)?$reply['error']:[];
    $publish_id=$data['publish_id']??'';$code=$error['code']??'http_error';
    $ok=$http===200&&($error['code']??'')==='ok'&&is_string($publish_id)&&strpos($publish_id,'v_inbox_')===0&&strlen($publish_id)<=64;
    $r['http']=$http;$r['updated']=time();
    $r['log_id']=isset($error['log_id'])&&is_string($error['log_id'])?preg_replace('/[^a-z0-9]/i','',substr($error['log_id'],0,80)):'';
    if($ok){$r['state']='pendiente';$r['publish_id']=$publish_id;}else{$r['state']='error';$r['code']=is_string($code)?$code:'invalid_response';}
    if(!ojc_write($slot,$r))throw new RuntimeException('No se confirmó el diagnóstico TikTok');
    ojc77_log($edition,$r['state'],$http,$r['code']??'',['log'=>$r['log_id']]);
    $message=$ok?'Diagnóstico oficial iniciado · '.$publish_id:'Diagnóstico oficial · HTTP '.$http.' · '.($r['code']??'invalid_response');
    return $r['log_id']?$message.' · log='.$r['log_id']:$message;
}
function ojc77_sample_action(){
    if(!ojc77_admin())wp_die('Acceso restringido.');
    check_admin_referer('ojc77_sample');
    if(empty($_POST['confirm']))ojc77_back('Debes confirmar la prueba con el video oficial de TikTok.');
    ojc77_back(ojc77_sample_upload());
}
function ojc77_upload($edition,$manual=false){
    if(!preg_match('/^\d{4}-\d{2}-\d{2}-(clima|general|seguridad|vialidad)$/D',(string)$edition))return 'Edición no válida';
    $c=ojc77_config();
    if(!ojc77_ready()||($manual?!ojc77_admin():empty($c['auto'])))return 'TikTok no está autorizado para esta acción';
    if(ojc77_pending_count()>=5)return 'Límite de 5 borradores pendientes en 24 horas';
    $t=ojc77_refresh();if(!$t)return 'La sesión TikTok expiró; vuelve a autorizar la cuenta';
    $v=ojc77_variant($edition,true);
    $caption=$v?ojc77_caption($v['job']):'';
    if(!$v||!$caption)return 'Edición no compatible · se requieren MP4 H.264/AAC vertical de 3 a 180 segundos';
    if(!$manual){
        if(filemtime($v['file'])<=(int)$c['authorized_at'])return 'La edición es anterior a la autorización TikTok';
        foreach($v['job']['items'] as $item){
            $event=ojc_event(get_post_meta((int)$item['id'],'_oj_articulo_key',true));
            if(($event['touched']??0)<=(int)$c['authorized_at'])return 'La edición no es posterior a la autorización TikTok';
        }
    }
    $hash=hash('sha256',hash_file('sha256',$v['file']).'|'.$caption);$slot=ojc77_slot($edition);$old=get_option($slot,null);
    if(is_array($old)&&($old['identity']??'')!==ojc_identity())return 'Reserva TikTok de otra instalación';
    if(is_array($old)&&($old['state']??'')==='cargando'&&($old['updated']??0)<time()-900)$old['state']='error';
    if(is_array($old)&&($old['hash']??'')===$hash&&in_array($old['state']??'', ['cargando','pendiente','enviada','publicado'],true))return 'Edición ya registrada · '.($old['state']??'pendiente');
    if(is_array($old)&&($old['state']??'')!=='error')return 'Reserva TikTok existente';
    if(is_array($old)&&!$manual)return 'El reintento automático está detenido; revisa la edición manualmente';
    $attempts=is_array($old)?(int)($old['attempts']??0)+1:1;
    if($attempts>3)return 'Reintentos agotados para esta edición';
    $r=['identity'=>ojc_identity(),'edition'=>$edition,'binding'=>$c['binding'],'state'=>'cargando','hash'=>$hash,
        'file_bytes'=>$v['bytes'],'expires'=>time()+3600,'attempts'=>$attempts,'at'=>time(),'updated'=>time()];
    $written=is_array($old)?ojc_write($slot,$r):add_option($slot,$r,'',false);
    if(!$written)return 'No se pudo reservar la edición';
    ojc77_track($slot,$edition);
    $url=add_query_arg(['ojc77mp4'=>$slot,'sig'=>ojc77_sig($slot,$r)],'https://ojojarocho.online/wp-content/plugins/ojojarocho-informa-beta/tiktok-media/media.php');
    [$http,$reply]=ojc77_request('/v2/post/publish/inbox/video/init/',$t['access_token'],[
        'source_info'=>['source'=>'PULL_FROM_URL','video_url'=>$url]
    ]);
    $publish_id=$reply['data']['publish_id']??'';$code=$reply['error']['code']??'http_error';
    $ok=$http===200&&($reply['error']['code']??'')==='ok'&&is_string($publish_id)&&strpos($publish_id,'v_inbox_')===0&&strlen($publish_id)<=64;
    $r['http']=$http;$r['updated']=time();
    if($ok){
        $r['state']='pendiente';$r['publish_id']=$publish_id;
    }else{
        $r['state']='error';$r['code']=is_string($code)?$code:'invalid_response';
    }
    if(!ojc_write($slot,$r))throw new RuntimeException('No se confirmó la reserva TikTok');
    ojc77_log($edition,$r['state'],$http,$r['code']??'');
    return $ok?'Borrador iniciado · '.$publish_id:'Error al iniciar borrador · HTTP '.$http.' · '.($r['code']??'invalid_response');
}
function ojc77_upload_action(){
    if(!ojc77_admin())wp_die('Acceso restringido.');
    $edition=$_POST['edition']??'';
    if(!is_string($edition))wp_die('Edición no válida.');
    check_admin_referer('ojc77_upload_'.$edition);
    if(empty($_POST['confirm']))ojc77_back('Debes revisar la edición y marcar la confirmación antes de subirla.');
    ojc77_back(ojc77_upload($edition,true));
}
function ojc77_poll($slot,$r){
    $t=ojc77_refresh();if(!$t)return 'Sesión TikTok expirada';
    [$http,$reply]=ojc77_request('/v2/post/publish/status/fetch/',$t['access_token'],['publish_id'=>$r['publish_id']]);
    $data=is_array($reply['data']??null)?$reply['data']:[];$error=is_array($reply['error']??null)?$reply['error']:[];
    $status=$data['status']??'';$previous=$r['state'];
    if($http>=400&&$http!==429)$r['state']='error';
    elseif($status==='SEND_TO_USER_INBOX')$r['state']='enviada';
    elseif($status==='PUBLISH_COMPLETE')$r['state']='publicado';
    elseif($status==='FAILED')$r['state']='error';
    else $r['state']='pendiente';
    $r['http']=$http;$r['updated']=time();$r['code']=$data['fail_reason']??$error['code']??'';
    $r['status']=is_string($status)?preg_replace('/[^a-z0-9_]/i','',substr($status,0,40)):'';
    $r['downloaded_bytes']=isset($data['downloaded_bytes'])&&is_numeric($data['downloaded_bytes'])?(int)$data['downloaded_bytes']:null;
    $r['log_id']=isset($error['log_id'])&&is_string($error['log_id'])?preg_replace('/[^a-z0-9]/i','',substr($error['log_id'],0,80)):'';
    if(!ojc_write($slot,$r))throw new RuntimeException('No se confirmó el estado TikTok');
    if($previous!==$r['state']||$r['state']==='error')ojc77_log($r['edition'],$r['state'],$http,$r['code'],['descargados'=>$r['downloaded_bytes']??'','log'=>$r['log_id']]);
    $message=$r['edition'].' · '.$r['state'].' · HTTP '.$http;
    if($r['downloaded_bytes']!==null)$message.=' · descargados='.$r['downloaded_bytes'];
    return $message;
}
function ojc77_cycle(){
    if(!ojc53_running())return 'TikTok · motor detenido';
    if(!ojc77_ready())return 'TikTok · pendiente de autorización';
    $start=time();$out=[];$index=ojc77_index();$polled=0;
    foreach($index['slots'] as $slot=>$edition){
        if(time()-$start>=20)break;
        $r=get_option($slot,[]);
        if(($r['state']??'')==='pendiente'&&!empty($r['publish_id'])&&$polled<3){$out[]=ojc77_poll($slot,$r);$polled++;}
    }
    $c=ojc77_config();
    if(!empty($c['auto'])&&ojc77_pending_count()<5&&time()-$start<20){
        [$day,,$cats]=ojc54_schedule(time());
        foreach($cats as $cat=>$label){
            $edition=$day.'-'.$cat;$slot=ojc77_slot($edition);$existing=get_option($slot,null);
            if(is_array($existing))continue;
            $v=ojc77_variant($edition,true);
            if(!$v||!ojc77_caption($v['job']))continue;
            $out[]=ojc77_upload($edition,false);break;
        }
    }
    return $out?implode(' / ',$out):'TikTok · sin borradores pendientes';
}
function ojc77_asset($q){
    if(!is_ssl()||!ojc53_web())return null;
    $key=$q['ojc77mp4']??'';$sig=$q['sig']??'';
    if(!is_string($key)||!is_string($sig)||!preg_match('/^ojc77_[a-f0-9]{64}$/D',$key)||!preg_match('/^[a-f0-9]{64}$/D',$sig))return null;
    $r=get_option($key,[]);$c=ojc77_config();
    if(($r['identity']??'')!==ojc_identity()||!is_string($r['edition']??null)||!is_string($r['hash']??null)||
       !is_numeric($r['expires']??null)||!in_array($r['state']??'', ['cargando','pendiente'],true)||
       ($r['expires']??0)<=time()||!ojc77_ready()||($r['binding']??'')!==($c['binding']??'')||
       !hash_equals(ojc77_sig($key,$r),$sig)||$key!==ojc77_slot($r['edition']??''))return null;
    $v=ojc77_variant($r['edition'],true);$caption=$v?ojc77_caption($v['job']):'';
    if(!$v||!$caption||!hash_equals((string)$r['hash'],hash('sha256',hash_file('sha256',$v['file']).'|'.$caption)))return null;
    return $v['file'];
}
function ojc77_stream(){
    if(!isset($_GET['ojc77mp4']))return;
    if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
    $file=ojc77_asset($_GET);
    if(!$file){status_header(404);exit;}
    while(ob_get_level()>0){if(!ob_end_clean())break;}
    $size=filesize($file);$start=0;$end=$size-1;$status=200;
    $range=$_SERVER['HTTP_RANGE']??'';
    if(is_string($range)&&preg_match('/^bytes=(\d+)-(\d*)$/D',$range,$m)){
        $start=(int)$m[1];$end=$m[2]===''?$size-1:min((int)$m[2],$size-1);
        if($start>=$size||$start>$end){status_header(416);header('Content-Range: bytes */'.$size);exit;}
        $status=206;
    }
    $length=$end-$start+1;status_header($status);nocache_headers();
    header('Content-Type: video/mp4');header('Content-Disposition: inline; filename="ojo-jarocho-'.basename(dirname($file)).'-tiktok.mp4"');
    header('Content-Length: '.$length);header('Accept-Ranges: bytes');header('X-Content-Type-Options: nosniff');
    if($status===206)header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
    $fp=fopen($file,'rb');if(!$fp){status_header(404);exit;}
    fseek($fp,$start);$remaining=$length;
    while($remaining>0&&!feof($fp)){
        $chunk=fread($fp,min(1048576,$remaining));if($chunk===false||$chunk==='')break;
        echo $chunk;$remaining-=strlen($chunk);flush();
    }
    fclose($fp);exit;
}
function ojc77_menu(){
    add_submenu_page('ojc-web','TikTok Drafts RC77','TikTok Drafts RC77','manage_options','ojc77','ojc77_panel');
}
function ojc77_poll_action(){
    if(!ojc77_admin())wp_die('Acceso restringido.');
    check_admin_referer('ojc77_poll');
    $out=[];$n=0;
    foreach(ojc77_index()['slots'] as $slot=>$edition){
        $r=get_option($slot,[]);
        if(in_array($r['state']??'', ['pendiente','error'],true)&&!empty($r['publish_id'])&&$n<3){$out[]=ojc77_poll($slot,$r);$n++;}
    }
    ojc77_back($out?implode(' / ',$out):'TikTok · sin borradores pendientes');
}
function ojc77_panel(){
    if(!ojc77_admin())return;
    $notice=get_transient('ojc77_notice_'.get_current_user_id());
    if($notice){delete_transient('ojc77_notice_'.get_current_user_id());echo '<p><strong>'.esc_html($notice).'</strong></p>';}
    $c=ojc77_config();$t=ojc77_tokens();$ready=ojc77_ready();
    echo '<h2 id="ojc77">TikTok · borradores RC77</h2><p>Sube videos de noticias y clima a tu bandeja de TikTok. Tú los revisas y publicas manualmente; este módulo no usa Direct Post.</p>';
    if(!ojc77_value('TIKTOK_CLIENT_KEY')||!ojc77_value('TIKTOK_CLIENT_SECRET')){
        echo '<p>Faltan <code>OJ4_WEB_TIKTOK_CLIENT_KEY</code> y <code>OJ4_WEB_TIKTOK_CLIENT_SECRET</code> en wp-config.php.</p>';
    }elseif(!$c){
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ojc77_oauth_start">';wp_nonce_field('ojc77_oauth_start');
        echo '<button class="button button-primary">Autorizar cuenta TikTok</button></form>';
    }else{
        echo '<p>Cuenta · <strong>'.esc_html(($c['display_name']??'')?:($c['open_id']??'')).'</strong> · '.($ready?'Autorizada':'Requiere revisión').' · Automática · '.(!empty($c['auto'])?'activada':'desactivada').'</p>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ojc77_settings">';wp_nonce_field('ojc77_settings');
        echo '<p><label><input type="checkbox" name="enabled" '.checked(!empty($c['enabled']),true,false).'> Habilitar borradores TikTok</label></p>';
        echo '<p><label><input type="checkbox" name="auto" '.checked(!empty($c['auto']),true,false).'> Subir automáticamente ediciones nuevas como borradores</label></p>';
        echo '<p><label><input type="checkbox" name="confirm"> Revisé la cuenta y autorizo subir borradores; entiendo que TikTok no los publica automáticamente.</label></p><button class="button">Guardar TikTok</button></form>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" onsubmit="return confirm(\'¿Desconectar TikTok?\')"><input type="hidden" name="action" value="ojc77_disconnect">';wp_nonce_field('ojc77_disconnect');
        echo '<button class="button">Desconectar TikTok</button></form>';
    }
    if($t){
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ojc77_poll">';wp_nonce_field('ojc77_poll');
        echo '<button class="button">Actualizar estados de borradores</button></form>';
    }
    $sampleSlot=ojc77_slot('diagnostico-oficial');$sample=get_option($sampleSlot,[]);
    echo '<h3>Diagnóstico con video oficial de TikTok</h3><p>Prueba PULL_FROM_URL con el MP4 oficial de la guía de TikTok; no utiliza tus ediciones.</p>';
    if($sample)echo '<p>Estado · <strong>'.esc_html($sample['state']??'error').'</strong> · HTTP '.(int)($sample['http']??0).' · '.esc_html($sample['code']??'').(!empty($sample['log_id'])?' · log='.esc_html($sample['log_id']):'').'</p>';
    if($ready&&!$sample){
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ojc77_sample">';wp_nonce_field('ojc77_sample');
        echo '<p><label><input type="checkbox" name="confirm"> Autorizo una prueba como borrador con el video oficial de TikTok.</label></p><button class="button">Probar video oficial de TikTok</button></form>';
    }
    $base=ojc54_root();$jobs=$base?glob($base.'/jobs-web54/????-??-??-*',GLOB_ONLYDIR)?:[]:[];rsort($jobs);
    foreach(array_slice($jobs,0,8) as $job){
        $edition=basename($job);$v=ojc77_variant($edition,true);
        if(!$v)continue;$caption=ojc77_caption($v['job']);if(!$caption)continue;
        $slot=ojc77_slot($edition);$r=get_option($slot,[]);
        echo '<details><summary>'.esc_html($edition.' · '.$v['seconds'].' s · '.$v['bytes'].' bytes · '.($r['state']??'sin enviar')).'</summary>';
        if(isset($r['downloaded_bytes']))echo '<p>TikTok descargó <strong>'.(int)$r['downloaded_bytes'].'</strong> de '.(int)$v['bytes'].' bytes locales.</p>';
        if(!empty($r['log_id']))echo '<p>Log TikTok: <code>'.esc_html($r['log_id']).'</code></p>';
        echo '<pre style="white-space:pre-wrap">'.esc_html($caption).'</pre>';
        $url=wp_nonce_url(admin_url('admin-post.php?action=ojc54_download&edition='.$edition),'ojc54_'.$edition);
        echo '<p><a href="'.esc_url($url).'">Descargar MP4 para revisar</a></p>';
        if($ready&&(!$r||($r['state']??'')==='error')){
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ojc77_upload"><input type="hidden" name="edition" value="'.esc_attr($edition).'">';wp_nonce_field('ojc77_upload_'.$edition);
            echo '<p><label><input type="checkbox" name="confirm"> Revisé este video y autorizo subirlo como borrador a TikTok.</label></p><button class="button">Enviar edición a bandeja TikTok</button></form>';
        }
        echo '</details>';
    }
    $log=(array)get_option('ojc77_log',[]);if($log)echo '<h3>Historial TikTok</h3><p>'.implode('<br>',array_map('esc_html',array_slice($log,0,20))).'</p>';
}

add_action('admin_menu','ojc77_menu',20);
add_action('admin_post_ojc77_oauth_start','ojc77_oauth_start');
add_action('admin_post_ojc77_poll','ojc77_poll_action');
add_action('admin_post_ojc77_sample','ojc77_sample_action');
add_action('admin_post_ojc77_settings','ojc77_settings_action');
add_action('admin_post_ojc77_upload','ojc77_upload_action');
add_action('admin_post_ojc77_disconnect','ojc77_disconnect');
add_action('template_redirect','ojc77_oauth_callback',-104);
add_action('template_redirect','ojc77_stream',-103);
