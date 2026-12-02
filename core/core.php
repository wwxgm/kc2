<?php
/*
 * OpenSociax 核心入口文件
 * @author  liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version ST1.0
 */

if (!defined('SITE_PATH')) {
    exit();
}

ini_set('magic_quotes_runtime', 0);
date_default_timezone_set('UTC');

$time_include_start = microtime(true);
$mem_include_start  = memory_get_usage();

//设置全局变量ts
$ts['_define'] = array(); //全局常量
$ts['_config'] = array(); //全局配置
$ts['_access'] = array(); //访问配置
$ts['_router'] = array(); //路由配置

tsdefine('IS_CGI', substr(PHP_SAPI, 0, 3) == 'cgi' ? 1 : 0);
tsdefine('IS_WIN', strstr(PHP_OS, 'WIN') ? 1 : 0);
// 检测是否为https。站点在星盾/CDN 后面时，浏览器是 HTTPS，源站收到的是转发头。
$isHttps = false;
if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
    $isHttps = true;
} elseif (isset($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] === 'https') {
    $isHttps = true;
} elseif (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == '443') {
    $isHttps = true;
} elseif (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
    $isHttps = true;
} elseif (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
    $isHttps = true;
} elseif (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false) {
    $isHttps = true;
}
tsdefine('IS_HTTPS', $isHttps ? 1 : 0);
if ($isHttps && !headers_sent()) {
    header('Strict-Transport-Security: max-age=31536000');
}

// 检测是否子域名访问
if (isset($_SERVER['HTTP_X_HOST'])) {
    tsdefine('IS_CHILDS_HOST', 1);
} else {
    tsdefine('IS_CHILDS_HOST', 0);
}

// 当前文件名
if (!defined('_PHP_FILE_')) {
    if (IS_CGI) {
        // CGI/FASTCGI模式下
        $_temp = explode('.php', $_SERVER["PHP_SELF"]);
        define('_PHP_FILE_', rtrim(str_replace($_SERVER["HTTP_HOST"], '', $_temp[0] . '.php'), '/'));
    } else {
        define('_PHP_FILE_', rtrim($_SERVER["SCRIPT_NAME"], '/'));
    }
}

// 网站URL根目录
if (!defined('__ROOT__')) {
    $_root = dirname(_PHP_FILE_);
    define('__ROOT__', (($_root == '/' || $_root == '\\') ? '' : rtrim($_root, '/')));
}

//基本常量定义
tsdefine('CORE_PATH', dirname(__FILE__));
tsdefine('THINK_PATH', CORE_PATH . '/ThinkPHP');

tsdefine('SITE_DOMAIN', strip_tags($_SERVER['HTTP_HOST']));
tsdefine('SITE_URL', (IS_HTTPS ? 'https:' : 'http:') . '//' . SITE_DOMAIN . __ROOT__);

tsdefine('CONF_PATH', SITE_PATH . '/config');

tsdefine('APPS_PATH', SITE_PATH . '/apps');
tsdefine('APPS_URL', SITE_URL . '/apps'); # 应用内部图标 等元素

tsdefine('ADDON_PATH', SITE_PATH . '/addons');
tsdefine('ADDON_URL', SITE_URL . '/addons');

tsdefine('DATA_PATH', SITE_PATH . '/data');
tsdefine('DATA_URL', SITE_URL . '/data');

tsdefine('UPLOAD_PATH', DATA_PATH . '/upload');
tsdefine('UPLOAD_URL', SITE_URL . '/data/upload');

tsdefine('PUBLIC_PATH', SITE_PATH . '/basic');
tsdefine('PUBLIC_URL', SITE_URL . '/basic');

// 环境常量
tsdefine('IS_CLI', PHP_SAPI == 'cli' ? true : false);
tsdefine('IS_WIN', strpos(PHP_OS, 'WIN') !== false);

//载入核心模式: 默认是OpenSociax. 也支持ThinkPHP
if (!defined('CORE_MODE')) {
    tsdefine('CORE_MODE', 'OpenSociax');
}

tsdefine('CORE_LIB_PATH', CORE_PATH . '/' . CORE_MODE);
tsdefine('CORE_RUN_PATH', SITE_PATH . '/_runtime');
tsdefine('LOG_PATH', CORE_RUN_PATH . '/logs/');
@mkdir(CORE_RUN_PATH, 0777, true);
@mkdir(LOG_PATH, 0777, true);
/** 新增 */
// 类文件后缀
tsdefine('EXT', '.class.php');
// 目录分隔符
tsdefine('DS', DIRECTORY_SEPARATOR);
// 是否包含了机构模板
tsdefine('OPEN_SCHOOL', is_dir(APPS_PATH . DS . 'school') ? 1 : 0);
//载入扩展函数库
include CORE_LIB_PATH . '/functions.inc.php';
// 加载核心Think类
require_once implode(DS, [CORE_LIB_PATH, 'Eduline', 'Think' . EXT]);
// 注册AUTOLOAD方法
spl_autoload_register('Eduline\Think::autoload');

$composer_autoload = implode(DS, [SITE_PATH, 'vendor', 'autoload.php']);
if (is_file($composer_autoload)) {
    require_once $composer_autoload;
}
//载入核心运行时文件
include_once CORE_LIB_PATH . '/' . CORE_MODE . '.php';
$ts['_debug']  = C('APP_DEBUG'); //调试模式
/**
 * 定义常量,判断是否未定义.
 *
 * @param string $name 常量名
 * @param string $value 常量值
 * @return string $str 返回常量的值
 */
function tsdefine($name, $value)
{
    global $ts;
    //定义未定义的常量
    if (!defined($name)) {
        //定义新常量
        define($name, $value);
    } else {
        //返回已定义的值
        $value = constant($name);
    }
    //缓存已定义常量列表
    $ts['_define'][$name] = $value;
    return $value;
}

/**
 * 返回16位md5值
 *
 * @param string $str 字符串
 * @return string $str 返回16位的字符串
 */
function tsmd5($str)
{
    return substr(md5($str), 8, 16);
}

/**
 * 载入配置 修改自ThinkPHP:C函数 为了不与tp冲突
 *
 * @param string $name 配置名/文件名.
 * @param string|array|object $value 配置赋值
 * @return void|null
 */
function tsconfig($name = null, $value = null)
{
    global $ts;
    // 无参数时获取所有
    if (empty($name)) {
        return $ts['_config'];
    }

    // 优先执行设置获取或赋值
    if (is_string($name)) {
        if (!strpos($name, '.')) {
            $name = strtolower($name);
            if (is_null($value)) {
                return isset($ts['_config'][$name]) ? $ts['_config'][$name] : null;
            }

            $ts['_config'][$name] = $value;
            return;
        }
        // 二维数组设置和获取支持
        $name    = explode('.', $name);
        $name[0] = strtolower($name[0]);
        if (is_null($value)) {
            return isset($ts['_config'][$name[0]][$name[1]]) ? $ts['_config'][$name[0]][$name[1]] : null;
        }

        $ts['_config'][$name[0]][$name[1]] = $value;
        return;
    }
    // 批量设置
    if (is_array($name)) {
        return $ts['_config'] = array_merge((array) $ts['_config'], array_change_key_case($name));
    }

    return null; // 避免非法参数
}

/**
 * 执行钩子方法
 *
 * @param string $name 钩子方法名.
 * @param array $params 钩子参数数组.
 * @return array|string Stripped array (or string in the callback).
 */
function tshook($name, $params = array())
{
    global $ts;
    $hooks = $ts['_config']['hooks'][$name];
    if ($hooks) {
        foreach ($hooks as $call) {
            if (is_callable($call)) {
                $result = call_user_func_array($call, $params);
            }

        }
        return $result;
    }
    return false;
}

/**
 * Navigates through an array and removes slashes from the values.
 *
 * If an array is passed, the array_map() function causes a callback to pass the
 * value back to the function. The slashes from this value will removed.
 * @param array|string $value The array or string to be striped.
 * @return array|string Stripped array (or string in the callback).
 */
function stripslashes_deep($value)
{
    if (is_array($value)) {
        $value = array_map('stripslashes_deep', $value);
    } elseif (is_object($value)) {
        $vars = get_object_vars($value);
        foreach ($vars as $key => $data) {
            $value->{$key} = stripslashes_deep($data);
        }
    } else {
        $value = stripslashes($value);
    }
    return $value;
}

/**
 * GPC参数过滤
 * @param array|string $value The array or string to be striped.
 * @return array|string Stripped array (or string in the callback).
 */
function check_gpc($value = array())
{
    if (!is_array($value)) {
        return;
    }

    foreach ($value as $key => $data) {
        //对get、post的key值做限制,只允许数字、字母、及部分符号_-[]#@~
        if (!preg_match('/^[a-zA-Z0-9,_\-\/\*\.#!@~\[\]]+$/i', $key)) {
            die('wrong_parameter: not safe get/post/cookie key.');
        }
        //如果key值为app\mod\act,value只允许数字、字母下划线
        if (($key == 'app' || $key == 'mod' || $key == 'act') && !empty($data)) {
            if (!preg_match('/^[a-zA-Z0-9_]+$/i', $data)) {
                die('wrong_parameter: not safe app/mod/act value.');
            }
        }
    }
}

//全站静态缓存,替换之前每个model类中使用的静态缓存
//类似于s和f函数的使用
function static_cache($cache_id, $value = null, $clean = false)
{
    static $cacheHash = array();
    if ($clean) {
        //清空缓存 其实是清不了的 程序执行结束才会自动清理
        unset($cacheHash);
        $cacheHash = array(0);
        return $cacheHash;
    }
    if (empty($cache_id)) {
        return false;
    }
    if ($value === null) {
        //获取缓存数据
        return isset($cacheHash[$cache_id]) ? $cacheHash[$cache_id] : false;
    } else {
        //设置缓存数据
        $cacheHash[$cache_id] = $value;
        return $cacheHash[$cache_id];
    }
}
