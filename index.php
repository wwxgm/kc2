<?php
header('Content-type:text/html;charset=UTF-8;');
/**/
error_reporting(E_ALL ^ E_NOTICE);
// error_reporting(E_ALL ^ E_DEPRECATED);
/**/
/**/
//ini_set('session.cookie_path', '/');
ini_set('session.cookie_lifetime', '0');
// 检测是否为IP访问
if (!preg_match('/^(?:(?:2[0-4][0-9]\.)|(?:25[0-5]\.)|(?:1[0-9][0-9]\.)|(?:[1-9][0-9]\.)|(?:[0-9]\.)){3}(?:(?:2[0-5][0-5])|(?:25[0-5])|(?:1[0-9][0-9])|(?:[1-9][0-9])|(?:[0-9]))$/', $_SERVER['HTTP_HOST'])) {
    // ini_set('session.cookie_domain', stristr($_SERVER['HTTP_HOST'], '.'));
}
//网站根路径设置
define('SITE_PATH', dirname(__FILE__));
// 设置头信息
header('Access-Control-Allow-Origin:'.$_SERVER['HTTP_ORIGIN'] ?:'*');
header('Access-Control-Allow-Credentials:'.'true');
header('Access-Control-Allow-Methods:'.'POST, GET, OPTIONS, DELETE');
header('Access-Control-Max-Age:'.'3600');
header('Access-Control-Allow-Headers:'.'x-requested-with');

$time_run_start = microtime(true);
$mem_run_start  = memory_get_usage();

//载入核心文件
require SITE_PATH . '/core/core.php';
ini_set('display_errors', C('APP_DEBUG') ? 1 : 0);
Eduline\Think::start();

$mem_run_end  = memory_get_usage();
$time_run_end = microtime(true);

if (C('APP_PAGE_LOG')) {
    //数据库查询信息
    echo '<div align="left">';
    //缓存使用情况
    //print_r(Cache::$log);
    echo '<hr>';
    echo ' Memories: ' . "<br/>";
    echo 'ToTal: ', number_format(($mem_run_end - $mem_include_start) / 1024), 'k', "<br/>";
    echo 'Include:', number_format(($mem_run_start - $mem_include_start) / 1024), 'k', "<br/>";
    echo 'Run:', number_format(($mem_run_end - $mem_run_start) / 1024), 'k<br/><hr/>';
    echo 'Time:<br/>';
    echo 'ToTal: ', $time_run_end - $time_include_start, "s<br/>";
    echo 'Include:', $time_run_start - $time_include_start, 's', "<br/>";
    echo 'Run:', $time_run_end - $time_run_start, 's<br/><br/>';
    echo '<hr>';
    $log = Eduline\Log::$log;
    foreach ($log as $l) {
        $l = explode('SQL:', $l);
        $l = $l[1];
        $l = str_replace(array('RunTime:', 's SQL ='), ' ', $l);
        echo $l . '<br/>';
    }
    $files = get_included_files();
    dump($files);
    echo '</div>';
}
