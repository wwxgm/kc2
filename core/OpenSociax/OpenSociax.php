<?php
/*
 * OpenSociax 核心流程控制文件
 * @author  liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version ST1.0
 */

if (!defined('SITE_PATH')) {
    exit();
}

/*  全局配置  */

//记录开始运行时间
$GLOBALS['_beginTime'] = microtime(true);

// 记录内存初始使用
define('MEMORY_LIMIT_ON', function_exists('memory_get_usage'));

//session初始化
//兼容swfupload重塑session
if (isset($_POST['PHPSESSID'])) {
    session_id($_POST['PHPSESSID']);
}

//设置session路径到本地
if (strtolower(ini_get("session.save_handler")) == "file") {
    $session_dir = DATA_PATH . '/session';
    if (!is_dir($session_dir)) {
        mkdir($session_dir, 0777, true);
    }

    session_save_path($session_dir);
}
// HTTPS 下禁止会话标识走明文；HttpOnly 避免脚本读到会话标识
ini_set('session.cookie_httponly', '1');
if (defined('IS_HTTPS') && IS_HTTPS) {
    ini_set('session.cookie_secure', '1');
}
session_start();

//参数处理 If already slashed, strip.
if (get_magic_quotes_gpc()) {
    $_GET    = stripslashes_deep($_GET);
    $_POST   = stripslashes_deep($_POST);
    $_COOKIE = stripslashes_deep($_COOKIE);
}

//解析关键参数 todo:参数过滤 preg_match("/^([a-zA-Z_\/0-9]+)$/i", $ts, $url);
$_REQUEST = array_merge($_GET, $_POST);

//参数处理 控制不合规格的参数
check_gpc($_GET);
check_gpc($_REQUEST);
// check_gpc($_POST);
// check_gpc($_COOKIE);
//载入全局配置
tsconfig(include CORE_LIB_PATH . '/convention.php');
tsconfig(include CONF_PATH . '/config.inc.php');

tsconfig(include CONF_PATH . '/router.inc.php');
tsconfig(include CONF_PATH . '/eduline.inc.php');
tsconfig(include CONF_PATH . DS . 'namespace.inc.php');
/** 检测是否为API访问 */
if (strtolower($_REQUEST['app']) == 'service' && isset($_REQUEST['service_name'])) {
    tsdefine('IS_API', 1);
    // 绑定Api参数
    Eduline\Think::bindApi();
} else {
    tsdefine('IS_API', 0);
}
if (!isset($_REQUEST['app']) && !isset($_REQUEST['mod']) && !isset($_REQUEST['act'])) {
    $ts['_app'] = 'public';
    $ts['_mod'] = 'Passport';
    $ts['_act'] = 'login';
} else {
    $ts['_app'] = isset($_REQUEST['app']) && !empty($_REQUEST['app']) ? $_REQUEST['app'] : tsconfig('DEFAULT_APP');
    $ts['_mod'] = isset($_REQUEST['mod']) && !empty($_REQUEST['mod']) ? $_REQUEST['mod'] : tsconfig('DEFAULT_MODULE');
    $ts['_act'] = isset($_REQUEST['act']) && !empty($_REQUEST['act']) ? $_REQUEST['act'] : tsconfig('DEFAULT_ACTION');
}

$ts['_widget_appname'] = isset($_REQUEST['widget_appname']) && !empty($_REQUEST['widget_appname']) ? $_REQUEST['widget_appname'] : '';

//APP的常量定义
tsdefine('APP_NAME', $ts['_app']);
tsdefine('TRUE_APPNAME', !empty($ts['_widget_appname']) ? $ts['_widget_appname'] : APP_NAME);
tsdefine('MODULE_NAME', $ts['_mod']);
tsdefine('ACTION_NAME', $ts['_act']);
//新增一些CODE常量.用于简化判断操作
tsdefine('MODULE_CODE', $ts['_app'] . '/' . $ts['_mod']);
tsdefine('ACTION_CODE', $ts['_app'] . '/' . $ts['_mod'] . '/' . $ts['_act']);
tsdefine('APP_RUN_PATH', CORE_RUN_PATH . '/~' . TRUE_APPNAME);
tsdefine('APP_DEBUG', C('APP_DEBUG'));
// 加载路由白名单配置
$access = include CONF_PATH . '/access.inc.php';

$validate = $access['validate'];
//安全过滤
if (APP_NAME != 'admin' && MODULE_NAME != 'admin' && stripos(MODULE_NAME,'admin') === false && !in_array(ACTION_CODE, $validate) ) {
    require ADDON_PATH . '/library/waf.php';
}

// 是否有独立配置
$appaccess_path = implode(DS, [SITE_PATH, 'apps', APP_NAME, 'Conf', 'access.inc.php']);
if (file_exists($appaccess_path)) {
    $appaccess            = include $appaccess_path;
    $appaccess && $access = array_merge($access['access'], $appaccess['access']);
    tsconfig('access', $access);
} else {
    tsconfig($access);
}

//如果有UC的配置载入配置
include CONF_PATH . '/uc_config.inc.php';
tsdefine('UC_SYNC', 0);

//安全防护功能
// if(file_exists(DATA_PATH.'/iswaf/config.php')){
//    require(DATA_PATH.'/iswaf/config.php');
//    define('iswaf_database',DATA_PATH.'/iswaf/');
//    require(ADDON_PATH.'/library/iswaf/iswaf.php');
// }

/*  应用配置  */
//载入应用配置
tsdefine('APP_PATH', APPS_PATH . '/' . TRUE_APPNAME);
tsdefine('APP_URL', SITE_URL . '/apps/' . TRUE_APPNAME);
tsdefine('APP_COMMON_PATH', APP_PATH . '/Common');
tsdefine('APP_CONFIG_PATH', APP_PATH . '/Conf');
//定义语言缓存文件路径常量
tsdefine('LANG_PATH', DATA_PATH . '/lang');
tsdefine('LANG_URL', DATA_URL . '/lang');

//默认风格包名称
if (C('THEME_NAME')) {
    tsdefine('THEME_NAME', C('THEME_NAME'));
} else {
    tsdefine('THEME_NAME', 'stv1');
}

//默认静态文件、模版文件目录
tsdefine('THEME_PATH', ADDON_PATH . '/theme/' . THEME_NAME);
tsdefine('THEME_URL', ADDON_URL . '/theme/' . THEME_NAME);
tsdefine('THEME_PUBLIC_PATH', THEME_PATH . '/_static');
tsdefine('THEME_PUBLIC_URL', THEME_URL . '/_static');
tsdefine('THEME_PUBLIC_W3G_URL', THEME_URL . '/_static_w3g');
tsdefine('APP_ADMIN_PATH', APPS_URL . '/admin/_static');
tsdefine('SITE_PUBLIC_PATH', APPS_URL . '/basic/_static');
tsdefine('APP_PUBLIC_PATH', APP_PATH . '/_static');
tsdefine('APP_PUBLIC_URL', APP_URL . '/_static');
tsdefine('APP_TPL_PATH', APP_PATH . '/Tpl/default');

//载入应用函数库
if (file_exists(APP_COMMON_PATH . '/common.php')) {
    require_cache(APP_COMMON_PATH . '/common.php');
}

//合并应用配置
if (file_exists(APP_CONFIG_PATH . '/config.php')) {
    tsconfig(include APP_CONFIG_PATH . '/config.php');
}

//根据应用配置重定义以下常量
if (C('THEME_NAME')) {
    tsdefine('THEME_NAME', C('THEME_NAME'));
}

//根据应用配置重定义以下常量
if (C('APP_TPL_PATH')) {
    tsdefine('APP_TPL_PATH', C('APP_TPL_PATH'));
}

//如果是部署模式、则如下定义
if (C('DEPLOY_STATIC')) {
    tsdefine('THEME_PUBLIC_URL', PUBLIC_URL . '/' . THEME_NAME);
    tsdefine('APP_PUBLIC_URL', THEME_PUBLIC_URL . '/' . TRUE_APPNAME);
}
