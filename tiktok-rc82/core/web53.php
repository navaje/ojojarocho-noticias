<?php
if(!defined('ABSPATH'))exit;

// Production has its own user, source list, switch, CLI entry and post marker.
function ojc53_web(){
    if(!defined('OJ4_WEB_PRODUCTION')||OJ4_WEB_PRODUCTION!==true||defined('OJ4_BETA_SANDBOX')||
       is_multisite()||!function_exists('wp_get_environment_type')||wp_get_environment_type()!=='production')return false;
    foreach(['home','siteurl'] as $k)if(!in_array(get_option($k),['https://ojojarocho.online','https://ojojarocho.online/'],true))return false;
    foreach((array)get_option('active_plugins',[]) as $p)
        if(in_array(basename($p),['ojojarocho-noticias.php','ojojarocho-reels.php'],true))return false;
    return !function_exists('ojn_run_bot')&&!function_exists('ojr_engine')&&!get_option('ojc_config',[]);
}
function ojc53_settings(){
    $c=get_option('ojc53_web',[]);
    return is_array($c)&&($c['identity']??'')===ojc_identity()?$c:[];
}
function ojc53_running(){
    if(PHP_SAPI!=='cli'||!defined('OJC53_WEB_CLI')||OJC53_WEB_CLI!==true||!ojc53_web())return false;
    wp_cache_delete('ojc53_web','options');
    $c=ojc53_settings();
    return !empty($c['enabled'])&&!empty($c['user'])&&!empty($c['sources'])&&
        defined('OJC53_RUN_ID')&&hash_equals(OJC53_RUN_ID,hash('sha256',serialize($c)));
}
function ojc53_allowed($host){
    $rights=(array)get_option('ojn_rights_registry',[]);
    if(ojc56_paused($host)||ojc_denied($host))return false;
    foreach($rights as $h=>$r)if(($r['status']??'')==='blocked'&&($host===$h||substr($host,-strlen($h)-1)==='.'.$h))return false;
    return true;
}
function ojc53_catalog(){
    $catalog=ojc_defaults();$catalog['www.nmas.com.mx']=$catalog['nmas.com.mx'];$catalog['www.notiver.com']=$catalog['notiver.com'];
    return $catalog;
}
function ojc53_sources($rows){
    $out=[];$catalog=ojc53_catalog();
    if(!is_array($rows)||count($rows)>50)return [];
    foreach($rows as $h=>$row){
        if(!isset($catalog[$h])||!ojc53_allowed($h)||!is_array($row)||
            !ojc_url($row['feed']??'',$h)||parse_url($row['feed'],PHP_URL_QUERY)!==null||
            !is_bool($row['article']??null))continue;
        $out[$h]=['name'=>$catalog[$h]['name'],'feed'=>$row['feed'],'active'=>true,'reviewed'=>true,
            'article'=>$row['article'],'mode'=>'facts','tier'=>$catalog[$h]['tier']];
    }
    return $out;
}
function ojc53_manifest($dir){
    $out=[];
    foreach($dir as $h=>$p){
        if(empty($p['active'])||empty($p['reviewed'])||empty($p['feed'])||!in_array($p['mode']??'',['facts','ai'],true))continue;
        $out[$h]=['feed'=>$p['feed'],'article'=>!empty($p['article'])];
    }
    return array_intersect_key($out,ojc53_sources($out));
}
function ojc53_new_post($data,$v,$d,$body62=''){
    $brief=isset($d['incident']);
    if(!ojc53_running()||!current_user_can('publish_posts')||!ojc53_allowed($v['host']))return 0;
    $cfg=ojc53_settings();$m=$data['meta_input'];$wx=isset($m['_oj_wx_day']);
    if((int)$data['post_author']!==(int)$cfg['user']||!ojc_url($v['url'],$v['host'])||
        $v['stamp']>time()||$v['stamp']<time()-86400)return 0;
    if($wx){
        if($brief||empty($cfg['clima'])||$v['url']!==ojc_wx_source()||$v['key']!==ojc_wx_key($m['_oj_wx_day'])||
           $m['_oj_wx_day']!==wp_date('Y-m-d',time(),new DateTimeZone('America/Mexico_City')))return 0;
    }else{
        $reg=ojc53_sources($cfg['sources']);
        if(!isset($reg[$v['host']])||$reg[$v['host']]['name']!==$v['source']||$v['key']!==ojc_article_key($v['url'])||ojc_existing($v))return 0;
        if($brief){
            if(($m['_ojc_prudente']??'')!=='1'||$v['cat']!==$d['incident']||$data['post_title']!==$d['title']||
               $data['post_excerpt']!==$d['summary']||!ojc_validate_draft($d,$v['title'],$body62,$v['place']))return 0;
            $data['meta_input']['_ojc62_web']='1';
        }elseif(($m['_ojc_prudente']??'')!=='0'||(empty($d['aggregator'])&&(ojc_block_reason($v['title'])||ojc_risk($d['title'].' '.$d['summary']))))return 0;
    }
    unset($data['meta_input']['_ojc_test'],$data['meta_input']['_ojc_private50']);
    $data['meta_input']['_ojc53_web']='1';
    $data['meta_input']['_ojc54_text']=ojc54_fingerprint($data['post_title'],$data['post_excerpt'],$data['meta_input']);
    $data['post_status']='draft';
    $id=wp_insert_post($data,true);
    if(is_wp_error($id)||!$id)return 0;
    $post=get_post($id);
    if(!$post||$post->post_status!=='draft'||$post->post_type!=='post'||$post->post_title!==$data['post_title']||
       $post->post_excerpt!==$data['post_excerpt']||$post->post_content!==$data['post_content']||
       get_post_meta($id,'_ojc_test',true)||($brief?!ojc62_verified($id,$post):get_post_meta($id,'_ojc_prudente',true)==='1')||
       get_post_meta($id,'_ojc53_web',true)!=='1'||get_post_meta($id,'_oj_articulo_key',true)!==$v['key']||
       get_post_meta($id,'_oj_url_fuente',true)!==$v['url']||
       get_post_meta($id,'_oj_fuente',true)!==($wx?'SMN / CONAGUA':$v['source'])||
       get_post_meta($id,'_oj_resumen',true)!==$data['post_excerpt']||
       (int)get_post_meta($id,'_oj_fecha_fuente',true)!==(int)$v['stamp']||!ojc53_running()||!ojc53_allowed($v['host']))
        throw new RuntimeException('Borrador #'.(int)$id.' pendiente de verificar. Se detuvo el alta.');
    $ok=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
    if(is_wp_error($ok)||!$ok||get_post_status($id)!=='publish')throw new RuntimeException('Publicación #'.(int)$id.' sin confirmar.');
    return (int)$id;
}
function ojc53_news($atts=[],$content=null,$tag='noticias_hoy'){
    if(!ojc53_web())return '';
    $a=shortcode_atts(['limite'=>12,'n'=>5],$atts);
    if($tag==='noticias_recientes')$a['limite']=$a['n'];
    $posts=get_posts(['post_type'=>'post','post_status'=>'publish','numberposts'=>max(1,min(50,(int)$a['limite'])),
        'meta_key'=>'_ojc53_web','meta_value'=>'1','has_password'=>false]);
    $s='';
    foreach($posts as $p){
        $id=$p->ID;
        if($p->post_status!=='publish'||get_post_meta($id,'_ojc_test',true)||
           ((get_post_meta($id,'_ojc_prudente',true)==='1'||get_post_meta($id,'_ojc62_web',true))&&!ojc62_verified($id,$p))||
           get_post_meta($id,'_ojc53_web',true)!=='1')continue;
        $url=get_post_meta($id,'_oj_url_fuente',true);$host=(string)parse_url($url,PHP_URL_HOST);
        if(!ojc_url($url,$host)||!ojc53_allowed($host))continue;
        $s.=ojc61_card(ojc65_view($p),$url);
    }
    wp_enqueue_style('oj-news61',plugins_url('news61.css',dirname(__DIR__).'/ojojarocho-informa-beta.php'),[],'4.0.0-rc.82');
    return '<section class="oj61"><h2>Ojo Jarocho Informa</h2><p>Noticias de Veracruz y la región · Hora local</p><div class="oj61-grid">'.($s?:'<p>Aún no hay publicaciones de esta edición.</p>').'</div></section>';
}
function ojc53_panel(){
    if(!ojc53_web()||!current_user_can('manage_options')||!current_user_can('publish_posts'))return;
    $msg='';
    $verified=['messages'=>[],'proofs'=>[]];
    if(($_SERVER['REQUEST_METHOD']??'')==='POST'&&($_POST['op']??'')==='verify60'){
        check_admin_referer('ojc60_verify');
        $verified=ojc60_verify();
    }elseif(($_SERVER['REQUEST_METHOD']??'')==='POST'&&($_POST['op']??'')==='ai61'){
        check_admin_referer('ojc61_ai');
        $msg=ojc61_ai_save(wp_unslash($_POST));
    }elseif(($_SERVER['REQUEST_METHOD']??'')==='POST'){
        check_admin_referer('ojc53_save');
        $p=wp_unslash($_POST);
        update_option('ojc_agregador',empty($p['agregador'])?'off':'on');
        $previous=ojc53_settings();$c=$previous;$c['enabled']=false;
        if(($p['op']??'')==='enable'){
            $rows=json_decode((string)($p['sources']??''),true,6);
            $rows=is_array($rows)?$rows:[];
            $valid=ojc53_sources($rows);
            $official=ojc56_save($p,$previous);
            $ai57=array_intersect_key($previous,array_flip(['ai','ai_hosts','limit','model']))+['ai'=>false,'ai_hosts'=>[],'limit'=>3,'model'=>''];
            foreach($ai57['ai_hosts'] as $h=>$row){
                if(!isset($valid[$h])||$row!==[$valid[$h]['feed'],$valid[$h]['article']])unset($ai57['ai_hosts'][$h]);
            }
            if(!$ai57['ai_hosts'])$ai57['ai']=false;
            if(!$valid){
                $msg='No se guardó: ninguna fuente pasó la validación. Cada clave debe ser el dominio exacto y el feed debe ser https del mismo dominio, sin parámetros.';
            }else{
                // Se guardan las fuentes válidas aunque otras fallen o la distribución no se autorice.
                $c=$ai57+['official'=>is_array($official)?$official:[],'identity'=>ojc_identity(),'user'=>get_current_user_id(),'sources'=>ojc53_manifest($valid),'reels'=>!empty($p['reels']),'clima'=>!empty($p['clima']),'at'=>time()];
                $c['enabled']=!empty($p['confirmed']);
                $msg=ojc_write('ojc53_web',$c)
                    ?($c['enabled']?'Publicación habilitada con '.count($valid).' fuente(s).':'Fuentes guardadas ('.count($valid).'), pero NO habilitado: falta marcar la casilla de confirmación final.')
                    :'Error al guardar la configuración.';
                $rejected=array_diff_key($rows,$valid);
                if($rejected)$msg.=' Descartadas (inválidas, vetadas o en pausa): '.implode(', ',array_keys($rejected)).'.';
                if($official===false)$msg.=' Distribución oficial NO autorizada: comprueba las cuentas de Meta y marca «Autorizo los envíos reales». El resto ya quedó guardado.';
            }
        }
        if(!in_array($p['op']??'',['enable','stop'],true))$msg='Acción desconocida. No se aplicaron cambios.';
        if(!$msg)$msg=ojc_write('ojc53_web',$c)?'Configuración guardada.':'Error de guardado.';
    }
    $c=ojc53_settings();$last=get_option('ojc53_last',[]);
    echo '<div class="wrap"><h1>Ojo Jarocho V4 RC82 · Web</h1><p>'.esc_html($msg).'</p><p>Publicación automática · '.(!empty($c['enabled'])?'Habilitada':'Detenida').'</p>';
    echo '<p>Usa [noticias_hoy] en /noticias-de-hoy/. Los plugins externos podrían reaccionar a nuevas publicaciones. Verifica sus automatizaciones antes de habilitar.</p>';
    ojc61_form($c);
    if(!empty($last['end']))ojc63_panel();
    ojc60_panel($verified);
    echo '<form method="post">';wp_nonce_field('ojc53_save');
    echo '<button class="button" name="op" value="stop">Detener publicación y envíos</button><h2>Fuentes con redacción local</h2><textarea rows="12" class="large-text code" name="sources">'.esc_textarea(wp_json_encode($c['sources']??[],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)).'</textarea>';
    echo '<p><label><input type="checkbox" name="clima" '.checked(!empty($c['clima']),true,false).'> Habilitar el pronóstico diario desde las 06:00 de Veracruz para los cuatro municipios configurados. Ante HTTP 500 de robots, se admite una consulta a la API municipal oficial si no hay restricciones explícitas. Confirmo la revisión de las condiciones del SMN.</label></p>';
    echo '<p><label><input type="checkbox" name="reels" '.checked(!empty($c["reels"]),true,false).'> Generar Reels de notas publicadas con locución RC17. Envío opcional por canal. Motor web · '.(ojc54_root()?"carpeta accesible":"ruta pendiente")."</label></p>";
    ojc59_report();ojc58_panel();
    ojc56_panel($c,$verified['proofs']);
    echo '<p><label><input type="checkbox" name="agregador" '.checked(ojc_aggregator(),true,false).'> Modo agregador: publicar TODAS las noticias locales (incluida la nota roja) con su titular original, resumen y enlace a la fuente. Sin fotos de terceros.</label></p>';
    echo '<p><label><input type="checkbox" name="confirmed"> Confirmo la revisión de las fuentes, los permisos de consulta y publicación, el respaldo y la detención del cron anterior. Autorizo la publicación pública automática.</label></p><button class="button button-primary" name="op" value="enable">Habilitar web y canales seleccionados</button></form>';
    ojc77_panel();
    ojc54_panel();
    echo '<h2>Último cron web</h2><pre style="white-space:pre-wrap">'.esc_html(wp_json_encode($last,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).'</pre></div>';
}
