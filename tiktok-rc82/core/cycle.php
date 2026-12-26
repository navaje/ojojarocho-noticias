<?php
if(!defined('ABSPATH'))exit;
function ojc_article_limit($remaining,$later,$waiting,$age=0,$depth=0){
    // Keep three slots per later article-enabled source. Give unused capacity to an existing queue.
    return min($waiting?(($age>=7200||($age>=3600&&$depth>=20))?8:6):4,max(0,$remaining-3*$later));
}
function ojc_cycle(){global $wpdb;if(PHP_SAPI!=='cli'||!ojc_on())return 'Automatización deshabilitada o entorno bloqueado.';$web=defined('OJC53_WEB_CLI');if($web&&!ojc53_running())return 'Perfil web inactivo.';$cfg=$web?ojc53_settings():ojc_config();
 $healthKey=$web?'ojc53_health':'ojc_health';$lastKey=$web?'ojc53_last':'ojc_last';
 wp_set_current_user((int)$cfg['user']);if(!current_user_can('manage_options')||!current_user_can('publish_posts'))return 'Administrador del motor no válido.';
 $lock='ojc_'.substr(ojc_identity(),0,48);if((string)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)',$lock))!=='1')return 'Otro ciclo activo o bloqueo de base no disponible.';
 ojc57_stats('reset');$run=array('version'=>'RC82','flujo69'=>['fuente_hoy'=>0,'fuente_anterior'=>0,'recuperadas'=>0],'revision63'=>[],'breves62'=>['seguridad'=>0,'vialidad'=>0],'priorities'=>['ordinaria'=>0,'importante'=>0,'urgente'=>0],'profile'=>$web?'web':'pruebas','at'=>time(),'end'=>0,'messages'=>array(),'new'=>0);$status=(array)get_option($healthKey,array());try{if(!ojc_install()||!ojc_write($lastKey,$run))throw new RuntimeException('Almacenamiento no confirmado.');$dir=$web?ojc57_web_dir($cfg):ojc_directory();if($web&&!$dir)throw new RuntimeException('Sin fuentes autorizadas.');$ready=array_filter($dir,function($p)use($status){return $p['active']&&$p['reviewed']&&$p['feed'];});uksort($ready,function($a,$b)use($status){return ($status[$a]['last']??0)<=>($status[$b]['last']??0);});$count=0;
 $planned=array_slice(array_filter($ready,function($h)use($status){return ($status[$h]['next']??0)<=time();},ARRAY_FILTER_USE_KEY),0,4,true);
 $later=count(array_filter($planned,function($p){return !empty($p['article'])&&$p['mode']!=='metadata';}));
 foreach($planned as $h=>$p){if(!ojc_on()||$count>=4||time()-$run['at']>=90)break;if(($status[$h]['next']??0)>time())continue;$count++;if(!empty($p['article'])&&$p['mode']!=='metadata')$later--;
 $backlog=ojc_query_history($status[$h]['article_waiting']??[],time());
 $run['source_limit']=ojc_article_limit(12-($run['article_queries']??0),$later,!empty($backlog),$backlog?time()-min($backlog):0,count($backlog));
 $run['limits'][$h]=$run['source_limit'];
 $status[$h]=array_merge((array)($status[$h]??array()),array('last'=>time(),'next'=>time()+900,'result'=>'Reservado'));if(!ojc_write($healthKey,$status))throw new RuntimeException('Reserva de fuente no confirmada.');try{$msg=ojc_source_cycle($h,$p,$cfg,$run,$status[$h]);}catch(RuntimeException $e){throw $e;}catch(Throwable $e){$run['error']=true;$msg='Fallo interno de etapa ('.get_class($e).').';}$status[$h]['result']=$msg;if(!ojc_write($healthKey,$status))throw new RuntimeException('Resultado de fuente no confirmado.');$run['messages'][]=$p['name'].': '.$msg;}
 if(!$count)$run['messages'][]='No hay canales revisados disponibles en este intervalo.';if(!$web&&ojc_on())$run['messages'][]=ojc_discovery($dir);
 $pr=$run['priorities'];
 $run['messages'][]='Prioridad web · urgentes='.$pr['urgente'].' · importantes='.$pr['importante'].' · ordinarias='.$pr['ordinaria'].' · OneSignal '.(ojc58_daytime(time())?'horario diurno':'solo urgencias').' · hora de Veracruz';
 if($web)$run['redaccion61']=ojc61_stats($cfg,$dir);
 $run['messages'][]=ojc57_report($cfg,$dir);
 unset($run['source_limit']);
 }catch(Throwable $e){$run['error']=true;$run['messages'][]='Captación interrumpida: '.$e->getMessage();}finally{if(ojc_on()){foreach(($web?['Clima'=>'ojc_wx_cycle','Reels web'=>'ojc54_cycle','Tarjetas web'=>'ojc72_cards_cycle','Distribución oficial'=>'ojc56_cycle','TikTok'=>'ojc77_cycle']:array('Clima'=>'ojc_wx_cycle','Distribución'=>'ojc_outbox_cycle','Tarjetas'=>'ojc_cards_cycle','Reels'=>'ojc_reel_cycle','Reels privados RC51'=>'ojc50_cycle','Conexiones de prueba'=>'ojc_delivery_test_cycle','Noticias a destinos de ensayo'=>'ojc_nd_cycle','Redes locales'=>'ojc_sim_cycle','Titulares de medios'=>'ojc_link_status','Selección privada Meta'=>'ojc38_cycle','Meta oficial RC39'=>'ojc39_cycle','Enlaces Meta RC46'=>'ojc46_cycle')) as $name=>$fn){try{if(!ojc_on())break;if(!ojc_install())throw new RuntimeException('Tabla editorial no disponible');$result=$name==='Clima'?$fn($cfg):$fn();}catch(Throwable $e){$run['error']=true;$result='Etapa no confirmada: '.$e->getMessage();}$run['messages'][]=$name.': '.$result;if($name==='Clima')ojc_write($web?'ojc53_wx_last':'ojc_wx_last',array('at'=>time(),'result'=>$result));}}$run['end']=time();if(!ojc_write($lastKey,$run))$run['error']=true;$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock));}return wp_json_encode($run,JSON_UNESCAPED_UNICODE);}
// Retain timestamps only, not fetched article content. Least-recently consulted first.
function ojc_query_history($raw,$now){$out=array();foreach((array)$raw as $k=>$t)if(preg_match('/^[a-f0-9]{64}$/D',(string)$k)&&is_numeric($t)&&(int)$t>$now-86400&&(int)$t<=$now)$out[$k]=(int)$t;arsort($out,SORT_NUMERIC);return array_slice($out,0,150,true);}
function ojc_needs_description($title,$desc,$place,$h=''){
    if(ojc_block_reason($title.' '.$desc)||ojc_incident($title,$desc,ojc_incident_place($title,$desc)?:$place))return false;
    if(!$place)return true;
    $reason='';
    $draft=ojc_compose($title,$desc,$place,$reason,$h);
    return !$draft&&strpos($reason,'Pronóstico externo')!==0;
}
function ojc_order_items($items,$p,$h,$hp,$history,$waiting=[]){
    $ranked=[];$clock=time();
    foreach($items as $i){
        $title=ojc_plain($i['title']??'');
        $d=$p['mode']!=='metadata'&&$hp['allow']?ojc_excerpt($i['body']??''):'';
        $place=ojc_incident_place($title,$d)?:ojc_geo_context($title,$d,$h);
        $reason='';
        $ready=ojc_incident($title,$d,ojc_incident_place($title,$d)?:$place)?:ojc_compose($title,$d,$place,$reason,$h);
        $query=!$ready&&strpos($reason,'Pronóstico externo')!==0&&!ojc_block_reason($title.' '.$d)&&$p['mode']!=='metadata'&&$hp['allow']&&!empty($p['article']);
        $key=$query?ojc_article_key(trim($i['url']??'')):'';
        $last=$history[$key]??0;
        if($query&&isset($waiting[$key]))$last=$waiting[$key]-$clock-1;
        $stamp=ojc_date($i['published']??'',$i['date_kind']??'');
        // Earlier publication dates win ties within the same waiting batch.
        $priority=ojc58_level($ready,$stamp,$clock);
        $ranked[]=[[$ready?0:($query?($place?1:2):3),-$priority,$last,$last<0?$stamp:-$stamp],$i];
    }
    usort($ranked,function($a,$b){return $a[0]<=>$b[0];});
    $groups=[[],[],[],[]];
    foreach($ranked as $row)$groups[$row[0][0]][]=$row[1];
    // Promote at most one unqueried regional hint. Preserve the other FIFO slots.
    // URL text cannot establish location or qualify a story for publication.
    if(count($groups[2])>1){
        foreach($groups[2] as $i=>$item){
            $url=trim($item['url']??'');
            $published=ojc_date($item['published']??'',$item['date_kind']??'');
            if(!$published||$published<$clock-86400||$published>$clock||!ojc_url($url,$h)||isset($history[ojc_article_key($url)]))continue;
            $path=rawurldecode((string)parse_url($url,PHP_URL_PATH));
            if(!preg_match('~(?:^|[/_-])(?:veracruz|xalapa|coatzacoalcos|boca-del-rio|cardel|orizaba|minatitlan|las-choapas|poza-rica)(?:[/_.-]|$)~i',$path))continue;
            // Keep the oldest candidate first, even under sustained regional traffic.
            if($i>1){array_splice($groups[2],$i,1);array_splice($groups[2],1,0,[$item]);}
            break;
        }
    }
    return $groups;
}
// Split first reads and repeat reads within each geographic group.
// Re-check the actual counter after yield: a skipped URL does not spend a turn.
function ojc40_lanes($rows,$history){
    $lanes=[[],[]];
    foreach($rows as $row){
        $key=is_array($row)?ojc_article_key(trim($row['url']??'')):'';
        $lanes[isset($history[$key])?1:0][]=$row;
    }
    return $lanes;
}
function ojc_query_order($groups,&$used,$quota=4,$history=[]){
    foreach($groups[0] as $i)yield $i;
    $slot=min(4,max(2,$quota));
    $lanes=[1=>ojc40_lanes($groups[1],$history),2=>ojc40_lanes($groups[2],$history)];
    $next=[1=>[0,0],2=>[0,0]];
    $turns=[1=>0,2=>0];
    $left=[1=>count($groups[1]),2=>count($groups[2])];
    while($left[1]||$left[2]){
        $g=$left[2]&&(!$left[1]||$used+1===$slot)?2:1;
        $lane=$turns[$g]%3===2?1:0;
        if(!isset($lanes[$g][$lane][$next[$g][$lane]]))$lane=1-$lane;
        $before=$used;
        $left[$g]--;
        yield $lanes[$g][$lane][$next[$g][$lane]++];
        if($used>$before)$turns[$g]++;
    }
    foreach($groups[3] as $i)yield $i;
}
function ojc_excerpt($raw){
    $text=ojc_plain($raw);
    return strlen($text)>3000?preg_replace('/[\x80-\xBF]*[\xC0-\xFF]?[\x80-\xBF]*$/','',substr($text,0,3000)):$text;
}
function ojc_recheck_service($old,$prefix,$title,$desc,$place,$h=''){
 if(defined('OJC53_WEB_CLI')&&($old['state']??'')==='review'&&in_array($old['reason']??'',[$prefix.'Ficha prudente excluida de la web',$prefix.'Sin relación clara entre acción, tema y lugar',$prefix.'Titular sin acción, tema y lugar suficientes',$prefix.'Negación, duda o cambio de estado'],true)){
    $safe=ojc_incident($title,$desc,$place);
    if($safe&&ojc_validate_draft($safe,$title,$desc,$place))return true;
 }
 if(($old['state']??'')==='review'&&($old['reason']??'')===$prefix.'Caso sensible o datos personales'){
    $safe=ojc_incident($title,$desc,$place);
    return $safe&&ojc_validate_draft($safe,$title,$desc,$place);
 }
 if($h==='veracruzmunicipio.gob.mx'&&($old['state']??'')==='review'&&($old['reason']??'')===$prefix.'Tiempo del hecho por confirmar'){
    $notice=ojc_community_brief($title,$desc,$place,$h);
    return $notice&&strpos($notice['title'],'Aviso municipal por el frente frío ')===0&&ojc_validate_draft($notice,$title,$desc,$place);
 }
 if(($old['state']??'')!=='review'||!in_array($old['reason']??'',[$prefix.'Titular sin acción, tema y lugar suficientes',$prefix.'Sin relación clara entre acción, tema y lugar'],true))return false;
 $why='';$new=ojc_compose($title,$desc,$place,$why,$h);
 return isset($new['service_category'])&&ojc_validate_draft($new,$title,$desc,$place);
}
function ojc_pause_review($old,$prefix,$now,&$counts,&$next){
 if(($old['state']??'')!=='review'||strpos($old['reason']??'',$prefix)!==0)return false;
 $why=preg_replace('/ · entrada #[0-9]+$/u','',substr($old['reason'],strlen($prefix)));
 // Modo agregador: las noticias antes retenidas por el filtro sensible o por no
 // encajar en una plantilla se reintentan de inmediato con titular original.
 if(ojc_aggregator()&&in_array($why,array('Caso sensible o datos personales','Hechos insuficientes','Titular sin acción, tema y lugar suficientes','Sin relación clara entre acción, tema y lugar','Negación, duda o cambio de estado','Ficha prudente excluida de la web','Falló validación de texto, lugar o cifras','Texto sensible sin ficha validada'),true))return false;
 // Only a missing article description can benefit from an earlier metadata refresh.
 $until=(int)($old['touched']??0)+($why==='Sin descripción utilizable'?7200:21600);
 if($until<=$now)return false;
 if(!in_array($why,['Sin descripción utilizable','Metadatos restringidos','DOM no disponible','Acceso a descripción restringido','Posible duplicado entre fuentes','Posible duplicado del mismo medio','Caso sensible o datos personales','Sin relación clara entre acción, tema y lugar','Falló validación de texto, lugar o cifras','Hechos insuficientes','Titular sin acción, tema y lugar suficientes'],true))$why='Otros motivos editoriales';
 $counts[$why]=1+($counts[$why]??0);$next=$next?min($next,$until):$until;
 return true;
}
function ojc_source_cycle($h,$p,$cfg,&$run,&$health,$fetch=null,$parse=null){$fetch=$fetch??'ojc_fetch';$parse=$parse??'ojc_parse_feed';
 list($rc,$robots,$rh)=$fetch('https://'.$h.'/robots.txt',$h,65536);if($rc!==200)return 'Robots HTTP '.$rc.ojc_redirect_note($rh).'; se mantiene pendiente.';$policy=ojc_robots($robots,$p['feed']);if(!$policy['allow'])return 'Política de acceso o uso requiere revisión.';$delay=$policy['delay'];if($delay>0){$health['next']=time()+max(900,$delay*3);if($delay>10)return 'Intervalo de rastreo superior al presupuesto del ciclo; fuente pendiente.';sleep($delay);}
 if(!ojc_on())return 'Deshabilitado.';list($code,$body,$headers)=ojc_fetch_policy($fetch,$p['feed'],$h,1048576,$robots);if($code!==200)return 'Canal HTTP '.$code.ojc_redirect_note($headers).'; los demás continúan.';$hp=ojc_headers_policy($headers);$items=$parse($body);unset($body);if($items===null)return 'XML inválido o formato aún no compatible.';$history=ojc_query_history($health['article_history']??array(),time());$health['article_history']=$history;$waiting=ojc_query_history($health['article_waiting']??[],time());
 $health['article_waiting']=[];
 $health['unlocated50']=array_filter((array)($health['unlocated50']??[]),function($until){return is_int($until)&&$until>time();});
 $items=ojc_order_items($items,$p,$h,$hp,$history,$waiting);$n=0;$recovered=0;$hold=0;$meta=0;$new=0;$article=0;$skip=array("fecha"=>0,"fuente_enlace"=>0,"exclusion"=>0,"ubicacion"=>0,"duplicado"=>0,"pausa_editorial"=>0,"pendiente_presupuesto"=>0,"pausa_consulta"=>0);$scanned=0;
 $total=array_sum(array_map("count",$items));$regional=0;$unlocated=0;$waitLocal=0;$waitOther=0;$reasons=[];$fromQueue=0;$repeatReads=0;$unchanged52=0;$cool52=0;$http52=0;$httpCodes56=[];$pauses=[];$nextReview=0;
 foreach(ojc_query_order($items,$article,$run['source_limit']??4,$history) as $i){if(!ojc_on()||time()-($run['at']??time())>=90)break;$scanned++;$title=ojc_plain($i['title']??'');$url=trim($i['url']??'');$stamp=ojc_date($i['published']??'',$i['date_kind']??'');
 if(!$title||strlen($title)>900||!ojc_url($url,$h)||(!empty($i['source'])&&ojc_norm($i['source'])!==ojc_norm($p['name']))){$skip['fuente_enlace']++;continue;}
 if(!$stamp||$stamp>time()||$stamp<time()-86400){$skip['fecha']++;continue;}if(ojc_excluded($title,$url)){$skip['exclusion']++;continue;}
 $desc=$p['mode']!=='metadata'&&$hp['allow']?ojc_excerpt($i['body']??''):'';
 $place=ojc_incident_place($title,$desc)?:ojc_geo_context($title,$desc,$h);$key=ojc_article_key($url);if(($run['priorities']['ordinaria']??$run['new'])>=6){
    $check58='';$ready58=ojc_compose($title,$desc,$place,$check58,$h);
    if(!ojc58_level($ready58,$stamp,time())){$skip['cupo_ordinario']=($skip['cupo_ordinario']??0)+1;continue;}
 }
 $legacy=(array)get_option('oj4_c152_private',array());if(isset($legacy['archive176'][$key])){$skip['duplicado']++;continue;}$old=ojc_event($key);if(in_array($old['state']??'',array('published','duplicate'),true)){$skip['duplicado']++;continue;}
 $prefix=ojc_review_prefix($p,$title,$desc,$hp);
 $retry=ojc_recheck_service($old,$prefix,$title,$desc,$place,$h);
 if(!$retry&&ojc_pause_review($old,$prefix,time(),$pauses,$nextReview)){ojc63_diag($run,$key,$h,$old['reason'],$title,$desc,true);$skip['pausa_editorial']++;continue;}
 if(!$place&&$h!=='veracruzmunicipio.gob.mx'&&($p['mode']==='metadata'||empty($p['article']))){$skip['ubicacion']++;continue;}
 $article_ai=true;$xml_desc=$desc;$detail='';
 $needs=$p['mode']!=='metadata'&&$hp['allow']&&!empty($p['article'])&&ojc_needs_description($title,$desc,$place,$h);
 // A previously fetched description may have contradicted the headline.
 $verify69=defined('OJC53_WEB_CLI')&&$retry&&isset($history[$key])&&!empty($p['article'])&&$hp['allow']&&$p['mode']!=='metadata';
 if($verify69)$needs=true;
 $fp50=hash('sha256',$key.'|'.$prefix.'|'.$stamp);
 if($needs&&!$place&&!empty($health['unlocated50'][$fp50])){$cool52++;$skip['pausa_consulta']++;continue;}
 if($needs&&($history[$key]??0)>time()-3600){$skip['pausa_consulta']++;continue;}
 if($needs&&($article>=($run['source_limit']??4)||($run['article_queries']??0)>=12||time()-($run['at']??time())>=90)){if($place)$waitLocal++;else $waitOther++;
 $health['article_waiting'][$key]=$waiting[$key]??time();$skip['pendiente_presupuesto']++;continue;}
 // Optional metadata description only, never full article body. Redirects stay within reviewed host and robots policy.
 if($needs){unset($health['article_waiting'][$key]);$detail='Acceso a descripción restringido';$ap=ojc_robots($robots,$url);if($ap['allow']&&max($ap['delay'],$delay)<=10){if(max($ap['delay'],$delay))sleep(max($ap['delay'],$delay));if($place)$regional++;else $unlocated++;
 if(isset($waiting[$key]))$fromQueue++;if(isset($history[$key]))$repeatReads++;
 $article++;$run['article_queries']=($run['article_queries']??0)+1;$history[$key]=time();$health['article_history']=ojc_query_history($history,time());list($ac,$html,$ah)=ojc_fetch_policy($fetch,$url,$h,524288,$robots);if($ac!==200){$http52++;$httpCodes56[(int)$ac]=($httpCodes56[(int)$ac]??0)+1;}$aph=ojc_headers_policy($ah);$article_ai=$ap['ai']&&$aph['ai'];$detail=$ac!==200?'Descripción HTTP '.$ac:(!$aph['allow']?'Metadatos restringidos':(!class_exists('DOMDocument')?'DOM no disponible':'Sin descripción utilizable'));if($ac===200&&$html!==''&&$aph['allow']&&class_exists('DOMDocument')){$doc=new DOMDocument();$prev=libxml_use_internal_errors(true);$parsed52=$doc->loadHTML((preg_match('//u',$html)?'<?xml encoding="UTF-8">':'').$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($prev);if(!$parsed52)$detail='HTML no interpretable';else foreach($doc->getElementsByTagName('meta') as $m){$name=strtolower($m->getAttribute('name'));$property=strtolower($m->getAttribute('property'));$val=$m->getAttribute('content');if(in_array($name,array('robots','ojojarochoinforma'),true)){$mp=ojc_headers_policy(array('x-robots-tag'=>$val));if(!$mp['allow']){$desc='';$detail='Metadatos restringidos';$article_ai=false;break;}$article_ai=$article_ai&&$mp['ai'];}if(in_array($name,array('description'),true)||$property==='og:description'){$candidate=ojc_excerpt($val);if($candidate!==''&&($detail!==''||strlen($candidate)>strlen($desc))){$desc=$candidate;$detail='';}}}}unset($html);}}
 if($verify69&&$detail!==''){$skip['revision_sin_descripcion']=1+($skip['revision_sin_descripcion']??0);continue;}
 if($desc!==$xml_desc&&$xml_desc!=='')$desc=trim($desc.' '.$xml_desc);
 $place=ojc_incident_place($title,$desc)?:ojc_geo_context($title,$desc,$h);if(!$place){
    // Only a parsed, permitted HTTP 200 with no regional match earns the extended pause.
    if($needs&&($detail===''||$detail==='Sin descripción utilizable')&&($history[$key]??0)>time()-3600){
       if($desc===$xml_desc)$unchanged52++;
       $health['unlocated50'][$fp50]=time()+10800;
       $health['unlocated50']=array_slice($health['unlocated50'],-400,null,true);
    }
    $skip['ubicacion']++;continue;
 }$v=array('key'=>$key,'host'=>$h,'url'=>$url,'title'=>$title,'stamp'=>$stamp,'source'=>$p['name'],'cat'=>ojc_category_context($title,$desc),'place'=>$place);$n++;
 if($id=ojc_existing($v)){if(!ojc_record($v,'duplicate','Referencia ya existe',$id))throw new RuntimeException('No se guardó huella');$skip['duplicado']++;continue;}
 if($p['mode']==='metadata'||!$hp['allow']){if(!ojc_record($v,'metadata','Canal sin uso factual revisado o directiva restrictiva'))throw new RuntimeException('No se guardó referencia');$meta++;continue;}

 // Modo agregador: no se reescriben las noticias sensibles; se publican con su titular original.
 $incident=ojc_aggregator()?null:ojc_incident($title,$desc,$place);
 $reason=$incident?'':(ojc_aggregator()?'':ojc_block_reason($title.' '.$desc));
 $draft=null;
 if(!$reason&&ojc_similar($v,$match)){
    $reason=($match['source_host']??'')===$h?'Posible duplicado del mismo medio':'Posible duplicado entre fuentes';
    if(!empty($match['post_id']))$reason.=' · entrada #'.(int)$match['post_id'];
 }
 if(!$reason){
    $draft=$incident?:ojc_compose($title,$desc,$place,$reason,$h);
    if($incident)$v['cat']=$incident['incident'];
    elseif(isset($draft['service_category']))$v['cat']=$draft['service_category'];
    // Modo agregador: si la redacción por plantillas no aplica (o el tema es sensible),
    // se publica la noticia tal cual: titular original + resumen + enlace a la fuente.
    if(!$draft&&ojc_aggregator()&&strpos((string)$reason,'Pronóstico')===false){
        $draft=ojc_aggregator_draft($title,$desc,$place);
        if($draft)$reason='';
    }
    if(!$draft&&$detail)$reason=$detail;
    if($draft&&!$reason&&!$incident&&!$detail&&empty($draft['aggregator'])){
        $draft=ojc42_refine($draft,$title,$desc,$place,$cfg,$p,$policy['ai']&&$hp['ai']&&$article_ai);
    }
    if($draft&&empty($draft['aggregator'])&&!ojc_validate_draft($draft,$title,$desc,$place))$reason='Falló validación de texto, lugar o cifras';
    if(!$draft&&!$reason)$reason='Hechos insuficientes';
 }
 if(defined('OJC53_WEB_CLI')&&!$reason&&!$incident&&empty($draft['aggregator'])&&ojc_risk($draft['title'].' '.$draft['summary']))$reason='Texto sensible sin ficha validada';
 if($reason){ojc63_diag($run,$key,$h,$reason,$title,$desc);$reasons[$reason]=($reasons[$reason]??0)+1;if(!ojc_record($v,'review',($detail&&strpos($detail,'HTTP')!==false?'HTTP temporal ':$prefix).$reason))throw new RuntimeException('No se guardó excepción');$hold++;continue;}
 $level58=ojc58_level($draft,$stamp,time());
 if(($draft['priority58']??0)===2&&$level58!==2){if(!ojc_record($v,'review','Aviso urgente fuera de vigencia'))throw new RuntimeException('No se guardó excepción');$hold++;$reasons['Aviso urgente fuera de vigencia']=($reasons['Aviso urgente fuera de vigencia']??0)+1;continue;}
 if(!$level58&&($run['priorities']['ordinaria']??$run['new'])>=6){$skip['cupo_ordinario']=($skip['cupo_ordinario']??0)+1;continue;}
 $v['priority58']=$level58;
 if(!ojc_record($v,'reserved','Reserva antes de publicación'))throw new RuntimeException('No se guardó reserva');$id=ojc_publish($v,$draft,$cfg,$desc);if(!$id){if(defined('OJC53_WEB_CLI'))$run['error']=true;ojc_record($v,'review','WordPress no confirmó publicación');$hold++;continue;}$web53=defined('OJC53_WEB_CLI');
 if(get_post_status($id)!==($web53?'publish':'private')||get_post_meta($id,$web53?'_ojc53_web':'_ojc_test',true)!=='1'||get_post_meta($id,'_oj_articulo_key',true)!==$key){ojc_record($v,'review','Estado o identidad sin confirmar',$id);$hold++;continue;}if(!ojc_record($v,'published',$web53?'Entrada web':'Entrada privada',$id))throw new RuntimeException('Entrada creada, registro no confirmado');$new++;
 if($web53){
    $tz69=new DateTimeZone('America/Mexico_City');
    $bucket=wp_date('Y-m-d',$stamp,$tz69)===wp_date('Y-m-d',time(),$tz69)?'fuente_hoy':'fuente_anterior';
    $run['flujo69'][$bucket]=1+($run['flujo69'][$bucket]??0);
    if($retry)$run['flujo69']['recuperadas']=1+($run['flujo69']['recuperadas']??0);
 }
 if($web53&&$incident)$run['breves62'][$incident['incident']]++;if(!$incident&&ojc57_evidence($title,$desc,$place))ojc57_stats('recuperadas');if($retry)$recovered++;if(!isset($run['priorities']))$run['priorities']=['ordinaria'=>$run['new'],'importante'=>0,'urgente'=>0];
 $run['priorities']=$run['priorities']??['ordinaria'=>$run['new'],'importante'=>0,'urgente'=>0];
 $run['priorities'][ojc58_name($level58)]++;$run['new']++;
 }
 if($scanned<$total)$health['article_waiting']+=array_diff_key($waiting,array_filter($history,function($at){return $at>time()-3600;}));
 $health['article_waiting']=ojc_query_history($health['article_waiting'],time());
 $backlog=$health['article_waiting'];
 $age=$backlog?' · espera más antigua '.(int)floor(max(0,time()-min($backlog))/60).' min':'';
 $explain=[];foreach($reasons as $why=>$qty)$explain[]=$why.' ('.$qty.')';
 $summary=[];
 foreach($pauses as $why=>$count)$summary[]=$why.' ('.$count.')';
 $paused=$summary?' · pausas por motivo: '.implode(' / ',$summary).' · primera pausa vence '.wp_date('d/m H:i',$nextReview,new DateTimeZone('America/Mexico_City')):'';
 $tail=$scanned<$total?' · sin examinar='.($total-$scanned).' ('.((!ojc_on()?'deshabilitado':'tiempo')).')':'';
 return $total.' referencias XML · '.$scanned.' examinadas · '.$n.' vigentes regionales · '.$new.(defined('OJC53_WEB_CLI')?' entradas web · ':' entradas privadas · ').$recovered.' recuperadas de revisión · '.$hold.' excepciones'.($explain?' ['.implode(' / ',$explain).']':'').' · '.$meta.' metadatos · consultas descripción: '.$article.' (con ubicación='.$regional.', por ubicar='.$unlocated.', de cola anterior='.$fromQueue.', repetidas 24 h='.$repeatReads.', sin aporte por ubicar='.$unchanged52.', pausas por ficha sin ubicación='.$cool52.', HTTP fallido='.$http52.($httpCodes56?' ['.implode(', ',array_map(function($code,$qty){return $code.' × '.$qty;},array_keys($httpCodes56),$httpCodes56)).']':'').') · pendientes con ubicación='.$waitLocal.', por ubicar='.$waitOther.$age.' · descartes: '.implode(', ',array_map(function($k,$v){return $k.'='.$v;},array_keys($skip),$skip)).$paused.$tail;}
