<?php
if(!defined('ABSPATH'))exit;
require_once __DIR__.'/brief65.php';
function ojc54_root(){
    if(!ojc53_web()||!defined('OJ4_WEB_ENGINE_PATH')||!is_string(OJ4_WEB_ENGINE_PATH))return '';
    $base=rtrim(OJ4_WEB_ENGINE_PATH,'/');
    if(basename($base)!=='ojo-jarocho-reels-engine-web'||realpath($base)!==$base||
       !is_dir($base)||!is_writable($base)||preg_match('~/(public_html|www|htdocs)(/|$)~i',$base))return '';
    foreach([ABSPATH,WP_CONTENT_DIR,$_SERVER['DOCUMENT_ROOT']??''] as $path){
        if(!$path||!($r=realpath($path)))continue;
        if($base===$r||strpos($base,$r.'/')===0||strpos($r,$base.'/')===0)return '';
    }
    return $base;
}
function ojc54_fingerprint($title,$summary,$meta){
    $fields=[$title,$summary];
    foreach(['_oj_tipo','_oj_url_fuente','_oj_fuente','_oj_fecha_fuente','_oj_articulo_key'] as $k)$fields[]=(string)($meta[$k]??'');
    return hash('sha256',serialize($fields));
}
function ojc54_item($id,$cat,$start,$now,$dir,&$why=null){
    $why='Entrada no pública o ajena al motor';
    $p=get_post($id);
    if(!$p||$p->post_status!=='publish'||$p->post_type!=='post'||!empty($p->post_password)||
       get_post_meta($id,'_ojc_test',true)||get_post_meta($id,'_ojc53_web',true)!=='1')return null;
    $why='Solo web · sensible';
    $flag=get_post_meta($id,'_ojc_prudente',true);
    $brief=get_post_meta($id,'_ojc62_web',true);
    if($brief&&($brief!=='1'||$flag!=='1'||!in_array($cat,['seguridad','vialidad'],true)))return null;
    $why='Marca editorial no válida';
    if(!$brief&&$flag!=='0'&&!($cat==='clima'&&$flag===''))return null;
    $m=[];
    foreach(['_oj_tipo','_oj_url_fuente','_oj_fuente','_oj_fecha_fuente','_oj_articulo_key'] as $k)$m[$k]=get_post_meta($id,$k,true);
    $t=(int)$m['_oj_fecha_fuente'];$url=$m['_oj_url_fuente'];$source=$m['_oj_fuente'];$key=$m['_oj_articulo_key'];
    $title=$p->post_title;$summary=$p->post_excerpt;
    $why='Fecha de fuente fuera de 24 h o futura';
    if($t<$start||$t>$now)return null;
    $why='Datos incompletos o categoría distinta';
    if($cat!==$m['_oj_tipo']||!$key||!$source||!$title||!$summary)return null;
    $why='Texto o metadatos modificados';
    if(get_post_meta($id,'_ojc54_text',true)!==ojc54_fingerprint($title,$summary,$m))return null;
    $why='Enlace o fuente no permitidos';
    $h=(string)parse_url($url,PHP_URL_HOST);
    if(!ojc_url($url,$h)||!ojc53_allowed($h))return null;
    $why='Fuente, clave o contenido sin validar';
    if($cat==='clima'){
        $day=wp_date('Y-m-d',$now,new DateTimeZone('America/Mexico_City'));
        if(empty(ojc53_settings()['clima'])||$url!==ojc_wx_source()||$key!==ojc_wx_key($day)||$source!=='SMN / CONAGUA')return null;
    }elseif(($dir[$h]['name']??'')!==$source||$key!==ojc_article_key($url)||(!$brief&&ojc_risk($title.' '.$summary)))return null;
    $why='Registro editorial no coincide';
    $ev=ojc_event($key);
    if(($ev['state']??'')!=='published'||(int)($ev['post_id']??0)!==$id||($ev['source_url']??'')!==$url||
       ($ev['source_host']??'')!==$h||(int)($ev['stamp']??0)!==$t)return null;
    if($brief){
        $why='Resumen sensible sin revalidar';
        $safe=ojc65_checked($id,$p,$ev);
        if(!$safe)return null;
        $title=$safe['title'];$summary=$safe['summary'];
    }
    $why='';
    return compact('id','title','summary','source');
}
function ojc54_schedule($now){
    $tz=new DateTimeZone('America/Mexico_City');
    $day=wp_date('Y-m-d',$now,$tz);$hour=(int)wp_date('G',$now,$tz);
    $cats=$hour>=7?['clima'=>'Clima']:[];
    if($hour>=18)$cats+=['seguridad'=>'Seguridad','vialidad'=>'Vialidad','general'=>'Locales'];
    return [$day,(new DateTimeImmutable($day,$tz))->getTimestamp(),$cats];
}
function ojc54_queue($q,$day,$cat,$label,$items){
    if(!$items||count($items)>5||!ojc53_running()||empty(ojc53_settings()['reels']))return 'sin fichas aptas';
    $dest=$q.'/'.$day.'-'.$cat;
    if(file_exists($dest)||is_link($dest))return 'edición existente';
    $job=['profile'=>'web54','date'=>$day,'key'=>$cat,'label'=>$label,'items'=>array_reverse(array_values($items))];
    $json=wp_json_encode($job,JSON_UNESCAPED_UNICODE);
    $tmp=$q.'/.tmp-'.bin2hex(random_bytes(10));
    if(!$json||!mkdir($tmp,0700))throw new RuntimeException('No se pudo preparar la edición.');
    if(file_put_contents($tmp.'/job.json',$json,LOCK_EX)!==strlen($json)||!chmod($tmp.'/job.json',0600)||
       !ojc53_running()||!rename($tmp,$dest)){
        @unlink($tmp.'/job.json');@rmdir($tmp);throw new RuntimeException('No se pudo confirmar la cola web.');
    }
    return 'en cola ('.count($items).')';
}
// One shared video must qualify for every enabled Reel destination.
// Keep the channel-specific checks at publication time for later changes.
function ojc67_cutoff($cfg){
    $since=0;
    foreach(['facebook','instagram'] as $ch){
        if(ojc56_enabled($ch))$since=max($since,(int)$cfg['official'][$ch]['since']);
    }
    if(function_exists('ojc77_cutoff'))$since=max($since,ojc77_cutoff($cfg));
    return $since;
}
function ojc67_items($ids,$cat,$start,$now,$dir,$since,&$skipped){
    $items=[];$skipped=0;
    foreach($ids as $id){
        $x=ojc54_item((int)$id,$cat,$start,$now,$dir);
        if(!$x)continue;
        if($since){
            $ev=ojc_event(get_post_meta($id,'_oj_articulo_key',true));
            if((int)($ev['touched']??0)<=$since){$skipped++;continue;}
        }
        $k=ojc_norm($x['summary']);
        if(!isset($items[$k]))$items[$k]=$x;
        if(count($items)===5)break;
    }
    return $items;
}
function ojc54_cycle(){
    $c=ojc53_settings();
    if(!ojc53_running()||empty($c['reels']))return 'Generación web desactivada.';
    $base=ojc54_root();
    if(!$base||!is_executable($base.'/venv/bin/python3')||!is_executable($base.'/venv-voz/bin/python3')||
       !is_readable($base.'/voces/es_MX-ald-medium.onnx')||!is_readable($base.'/voces/es_MX-ald-medium.onnx.json'))
        throw new RuntimeException('Revisar carpeta web, Piper y voz es_MX.');
    $q=$base.'/jobs-web54';
    if((!is_dir($q)&&!mkdir($q,0700))||realpath($q)!==$q||!is_writable($q))throw new RuntimeException('Cola web inaccesible.');
    $now=time();[$day,$start,$cats]=ojc54_schedule($now);$out=[];$dir=ojc53_sources($c['sources']);
    $since=ojc67_cutoff($c);
    foreach($cats as $cat=>$label){
        $d=$q.'/'.$day.'-'.$cat;
        if(is_link($d))throw new RuntimeException('Carpeta de edición inválida.');
        if(is_dir($d)){
            $s=$d.'/status.json';$state='en cola';
            if(is_file($s)&&!is_link($s)&&filesize($s)<16384){
                $info=json_decode(file_get_contents($s),true);$state=$info['state']??'revisar';
                if(!in_array($state,['listo','procesando','error'],true))$state='revisar';
                if($state==='error'&&is_string($info['message']??null)&&strpos($info['message'],' · señal 9 · ')!==false)
                    $state.=' · señal 9'.(is_file($d.'/retry68.json')?' · reintento agotado':'');
                if($state==='listo'&&(!is_file($d.'/reel.mp4')||is_link($d.'/reel.mp4')||filesize($d.'/reel.mp4')!==($info['media']['bytes']??0)))$state='revisar MP4';
            }
            $out[]=$label.' '.$state;continue;
        }
        $ids=get_posts(['post_type'=>'post','post_status'=>'publish','fields'=>'ids','numberposts'=>30,'has_password'=>false,
            'meta_query'=>[['key'=>'_ojc53_web','value'=>'1'],['key'=>'_oj_tipo','value'=>$cat],['key'=>'_oj_fecha_fuente','compare'=>'>=','type'=>'NUMERIC','value'=>$start]]]);
        $items=ojc67_items($ids,$cat,$start,$now,$dir,$since,$skipped);
        $out[]=$label.' '.ojc54_queue($q,$day,$cat,$label,$items).
            ($skipped?' · anteriores o simultáneas a autorización de Reels='.$skipped:'');
    }
    return ($out?implode(' · ',$out):'Antes de las 07:00').' · generación local';
}
function ojc54_media($id,$verify=false){
    if(!is_string($id)||!preg_match('/^\d{4}-\d{2}-\d{2}-(clima|general|seguridad|vialidad)$/D',$id,$m)||!($root=ojc54_root()))return false;
    $d=$root.'/jobs-web54/'.$id;
    if(realpath($d)!==$d)return false;
    foreach(['status.json','job.json','reel.mp4'] as $n)if(!is_file($d.'/'.$n)||is_link($d.'/'.$n))return false;
    if(filesize($d.'/job.json')>262144||filesize($d.'/status.json')>16384)return false;
    $job=json_decode(file_get_contents($d.'/job.json'),true);
    $s=json_decode(file_get_contents($d.'/status.json'),true);
    $media=$s['media']??[];$file=$d.'/reel.mp4';
    if(($job['profile']??'')!=='web54'||($job['date']??'')!==substr($id,0,10)||($job['key']??'')!==$m[1]||
       ($s['state']??'')!=='listo'||($media['bytes']??0)!==filesize($file)||empty($media['h264'])||empty($media['aac'])||
       ($media['width']??0)!==1080||($media['height']??0)!==1920||empty($media['sha256'])||
       ($verify&&hash_file('sha256',$file)!==$media['sha256']))return false;
    return $file;
}
function ojc54_download(){
    if(!current_user_can('manage_options')||!current_user_can('publish_posts')||!ojc53_web())wp_die('Acceso restringido.');
    $id=$_GET['edition']??'';
    if(!is_string($id))wp_die('Solicitud inválida.');
    $ch=$_GET['channel']??'';
    if(!in_array($ch,['','facebook','instagram','tiktok'],true))wp_die('Canal inválido.');
    check_admin_referer('ojc54_'.$id.($ch?'_'.$ch:''));
    if($ch){
        $v=ojc55_variant($id,$ch,true);
        if(!$v||!ojc55_caption($v['job'],$ch))wp_die('Edición no verificada.');
        $f=$v['file'];
    }elseif(!($f=ojc54_media($id,true)))wp_die('Edición no verificada.');
    nocache_headers();
    header('Content-Type: video/mp4');
    header('Content-Disposition: attachment; filename="ojo-jarocho-'.$id.($ch?'-'.$ch:'').'.mp4"');
    header('Content-Length: '.filesize($f));
    readfile($f);exit;
}
function ojc54_panel(){
    if(!($base=ojc54_root()))return;
    echo '<h2>Reels web · archivos locales</h2><p>Comando del motor en cPanel</p><code>'.esc_html(escapeshellarg($base.'/venv/bin/python3').' '.escapeshellarg(dirname(__DIR__).'/reels/worker_web.py').' '.escapeshellarg($base)).'</code>';
    $q=$base.'/jobs-web54';
    if(realpath($q)!==$q)return;
    $jobs=glob($q.'/????-??-??-*',GLOB_ONLYDIR)?:[];rsort($jobs);
    foreach(array_slice($jobs,0,16) as $job){
        $id=basename($job);
        if(!ojc54_media($id))continue;
        $url=wp_nonce_url(admin_url('admin-post.php?action=ojc54_download&edition='.$id),'ojc54_'.$id);
        echo '<p><a href="'.esc_url($url).'">Descargar MP4 · '.esc_html($id).'</a></p>';
        ojc55_texts($id);
    }
}

// Text is derived from the exact rendered items. No credentials or outbound requests.
function ojc55_caption($job,$channel){
    $labels=['general'=>'Locales','seguridad'=>'Seguridad','vialidad'=>'Vialidad','clima'=>'Clima'];
    $cat=$job['key']??'';$day=$job['date']??'';$items=$job['items']??[];
    if(!in_array($channel,['facebook','instagram','tiktok'],true)||($job['profile']??'')!=='web54'||
       !isset($labels[$cat])||!is_array($items)||!$items||count($items)>5||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))return '';
    $dir=ojc53_sources(ojc53_settings()['sources']??[]);
    $tz=new DateTimeZone('America/Mexico_City');$start=(new DateTimeImmutable($day,$tz))->getTimestamp();
    $lines=['Ojo Jarocho Informa · '.$labels[$cat].' · '.wp_date('d/m/Y',$start,$tz)];
    $seen=[];
    foreach($items as $item){
        $id=(int)($item['id']??0);
        if(!$id||isset($seen[$id])||ojc54_item($id,$cat,$start,min(time(),$start+86399),$dir)!==$item)return '';
        $seen[$id]=true;
        $lines[]=count($seen).'. '.$item['title'].' · '.$item['source'].
            ($channel==='facebook'?"\nhttps://ojojarocho.online/?p=".$id:'');
    }
    $lines[]=in_array($channel,['instagram','tiktok'],true)?'Notas y fuentes originales en ojojarocho.online/noticias-de-hoy/':'Cada nota incluye el enlace al medio original.';
    return implode("\n\n",$lines);
}
function ojc55_variant($id,$channel,$verify=false){
    if(!in_array($channel,['facebook','instagram','tiktok'],true)||!($file=ojc54_media($id,$verify)))return null;
    $d=dirname($file);
    $m=json_decode(file_get_contents($d.'/status.json'),true)['media'];
    $j=json_decode(file_get_contents($d.'/job.json'),true);
    if(isset($m['job55'])&&$m['job55']!==hash_file('sha256',$d.'/job.json'))return null;
    $length=$m['duration']??0;$max=$channel==='tiktok'?180:900;
    if(!is_numeric($length)||$length>$max||$length<($channel==='facebook'?4:3)||abs((float)($m['fps']??0)-24)>0.1)return null;
    if($channel==='facebook'&&$length>60){
        $b=$d.'/facebook55';
        if(realpath($b)!==$b)return null;
        foreach(['job.json','status.json','reel.mp4'] as $n)if(is_link($b.'/'.$n)||!is_file($b.'/'.$n))return null;
        if(filesize($b.'/job.json')>262144||filesize($b.'/status.json')>16384)return null;
        $short=json_decode(file_get_contents($b.'/job.json'),true);
        $status=json_decode(file_get_contents($b.'/status.json'),true);
        $sm=$status['media']??[];$file=$b.'/reel.mp4';
        $n=is_array($short['items']??null)?count($short['items']):0;
        if(($sm['job55']??'')!==hash_file('sha256',$b.'/job.json'))return null;
        if(!$n||$n>2||!is_array($j['items']??null)||count($j['items'])<=$n||($short['parent55']??'')!==$m['sha256']||
           ($status['state']??'')!=='listo'||empty($sm['h264'])||empty($sm['aac'])||($sm['width']??0)!==720||
           ($sm['height']??0)!==1280||abs((float)($sm['fps']??0)-24)>0.1||($sm['duration']??0)<4||$sm['duration']>60||
           filesize($file)!==($sm['bytes']??0)||empty($sm['sha256'])||($verify&&hash_file('sha256',$file)!==$sm['sha256']))return null;
        $j['items']=array_slice($j['items'],0,$n);
        unset($short['parent55']);
        if($j!=$short||$j['items']!==$short['items'])return null;
        $length=$sm['duration'];
    }
    return ['file'=>$file,'job'=>$j,'seconds'=>$length];
}
function ojc55_texts($id){
    foreach(['facebook'=>'Facebook','instagram'=>'Instagram','tiktok'=>'TikTok'] as $ch=>$label){
        $v=ojc55_variant($id,$ch);
        if(!$v){echo '<p>'.esc_html($label).' · Sin edición compatible disponible.</p>';continue;}
        $text=ojc55_caption($v['job'],$ch);
        if(!$text){echo '<p>'.esc_html($label).' · Revisar vigencia y correspondencia de las fichas.</p>';continue;}
        $url=wp_nonce_url(admin_url('admin-post.php?action=ojc54_download&edition='.$id.'&channel='.$ch),'ojc54_'.$id.'_'.$ch);
        echo '<details><summary>'.esc_html($label.' · '.count($v['job']['items']).' nota(s) · '.$v['seconds'].' s · vista previa').'</summary><pre style="white-space:pre-wrap">'.esc_html($text).'</pre><a href="'.esc_url($url).'">Descargar esta edición</a></details>';
    }
}
