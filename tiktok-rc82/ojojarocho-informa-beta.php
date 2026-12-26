<?php
/**
 * Plugin Name: Ojo Jarocho Informa y Reels — V4 Edición Web RC82.1 · TikTok Drafts RC77
 * Description: Pruebas aisladas y perfil web independiente con activación explícita. Edición solo web · Modo agregador RC82 · tarjetas destacadas · Reels IG al feed y borradores TikTok: publica todas las noticias locales con enlace a la fuente.
 * Version: 4.0.0-rc.82.1-tiktok77
 * Requires at least: 5.5
 * Requires PHP: 7.4
 */
if(!defined('ABSPATH'))exit;
require_once __DIR__.'/core/environment.php';
require_once __DIR__.'/core/web53.php';
require_once __DIR__.'/core/migration59.php';
if(ojc59_passive()){
    register_activation_hook(__FILE__,function($network=false){
        if($network||!ojc59_passive())wp_die('Perfil de inventario no disponible.');
    });
    add_action('admin_menu',function(){
        add_management_page('Migración Ojo Jarocho','Migración Ojo Jarocho','manage_options','ojc59-inventory','ojc59_report');
    });
    return;
}
if(ojc53_web()){
    require_once __DIR__.'/core/video54.php';
    require_once __DIR__.'/core/official56.php';
    require_once __DIR__.'/core/tiktok77.php';
    if(isset($_GET['ojc56mp4'])){
        if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
        add_action('template_redirect','ojc56_stream',-102);
    }
    register_activation_hook(__FILE__,function($network=false){
        if($network||!ojc53_web())wp_die('No se pudo iniciar el perfil web en pausa.');
        if(get_option('ojc53_web',null)===null&&!ojc_write('ojc53_web',[]))wp_die('No se pudo iniciar el perfil web en pausa.');
    });
    foreach(['reused','defaults','sources','transport','editorial','incidents','servicios','regional','facts','storage','weather','cards','cycle'] as $m)
        require_once __DIR__.'/core/'.$m.'.php';
    ojc65_hooks();
    add_action('admin_post_ojc54_download','ojc54_download');
    add_action('admin_menu',function(){add_menu_page('Ojo Jarocho Web','Ojo Jarocho Web','manage_options','ojc-web','ojc53_panel','dashicons-megaphone');add_submenu_page('ojc-web','Instagram Verificador','Instagram Verificador','manage_options','ojc-ig75','ojc75_ig_page');});
    if(!shortcode_exists('ojn_notificaciones'))add_shortcode('ojn_notificaciones','ojc59_form');
    foreach(['ojn_clima_regional','ojn_directorio'] as $tag59)if(!shortcode_exists($tag59))add_shortcode($tag59,'ojc59_links');
    add_shortcode('noticias_hoy','ojc53_news');add_shortcode('noticias_recientes','ojc53_news');
    add_action('template_redirect',function(){if(is_page('noticias-de-hoy')||is_page('alertas')){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();}});
    return;
}
if(!ojc53_web()){add_action('admin_notices',function(){echo '<div class="notice notice-info"><p>Ojo Jarocho V4 Edición Web RC82.1 · TikTok RC77: este paquete no incluye el perfil de pruebas. Si necesitas el núcleo completo de staging, instala el RC73.</p></div>';});return;}
