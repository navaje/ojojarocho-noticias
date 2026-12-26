<?php
/**
 * Plugin Name: Ojo Jarocho TikTok Test RC77
 * Description: Prueba independiente de borradores TikTok; no modifica el ciclo RC82.1.
 * Version: 0.1.0
 * Requires PHP: 7.4
 */
if(!defined('ABSPATH'))exit;
function ojc77_test_notice($message){
    add_action('admin_notices',function()use($message){
        echo '<div class="notice notice-warning"><p>'.esc_html($message).'</p></div>';
    });
}
function ojc77_test_loader(){
    if(function_exists('ojc77_panel'))return;
    if(!function_exists('ojc53_web')||!ojc53_web()||!function_exists('ojc54_media')||!function_exists('ojc55_caption')){
        ojc77_test_notice('TikTok Test RC77 requiere el plugin Ojo Jarocho Informa RC82.1 activo en ojojarocho.online.');
        return;
    }
    $module=WP_PLUGIN_DIR.'/ojojarocho-informa-beta/core/tiktok77.php';
    if(!is_file($module)){
        ojc77_test_notice('Falta ojojarocho-informa-beta/core/tiktok77.php. Sube primero el archivo nuevo del paquete de prueba.');
        return;
    }
    require_once $module;
}
add_action('plugins_loaded','ojc77_test_loader',20);
