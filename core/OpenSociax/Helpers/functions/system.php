<?php
/**
 * Cookie 设置、获取、清除 (支持数组或对象直接设置) 2009-07-9
 * 1 获取cookie: cookie('name')
 * 2 清空当前设置前缀的所有cookie: cookie(null)
 * 3 删除指定前缀所有cookie: cookie(null,'think_') | 注：前缀将不区分大小写
 * 4 设置cookie: cookie('name','value') | 指定保存时间: cookie('name','value',3600)
 * 5 删除cookie: cookie('name',null)
 * $option 可用设置prefix,expire,path,domain
 * 支持数组形式:cookie('name','value',array('expire'=>1,'prefix'=>'think_'))
 * 支持query形式字符串:cookie('name','value','prefix=tp_&expire=10000')
 * 2010-1-17 去掉自动序列化操作，兼容其他语言程序。
 */
function cookie($name, $value = '', $option = null)
{
    // 默认设置
    $config = array(
        'prefix' => C('COOKIE_PREFIX'), // cookie 名称前缀
        'expire' => C('COOKIE_EXPIRE'), // cookie 保存时间
        'path'   => C('COOKIE_PATH'), // cookie 保存路径
        'domain' => C('COOKIE_DOMAIN'), // cookie 有效域名
    );

    // 参数设置(会覆盖黙认设置)
    if (!empty($option)) {
        if (is_numeric($option)) {
            $option = array('expire' => $option);
        } else if (is_string($option)) {
            parse_str($option, $option);
        }
        $config = array_merge($config, array_change_key_case($option));
    }

    // 清除指定前缀的所有cookie
    if (is_null($name)) {
        if (empty($_COOKIE)) {
            return;
        }

        // 要删除的cookie前缀，不指定则删除config设置的指定前缀
        $prefix = empty($value) ? $config['prefix'] : $value;
        if (!empty($prefix)) // 如果前缀为空字符串将不作处理直接返回
        {
            foreach ($_COOKIE as $key => $val) {
                if (0 === stripos($key, $prefix)) {
                    //todo:https判断
                    setcookie($_COOKIE[$key], '', time() - 3600, $config['path'], $config['domain'], false, true);
                    unset($_COOKIE[$key]);
                }
            }
        }
        return;
    }

    $name = $config['prefix'] . $name;

    if ('' === $value) {
        //return isset($_COOKIE[$name]) ? unserialize($_COOKIE[$name]) : null;// 获取指定Cookie
        return isset($_COOKIE[$name]) ? ($_COOKIE[$name]) : null; // 获取指定Cookie
    } else {
        if (is_null($value)) {
            setcookie($name, '', time() - 3600, $config['path'], $config['domain']);
            unset($_COOKIE[$name]); // 删除指定cookie
        } else {
            // 设置cookie
            $expire = !empty($config['expire']) ? time() + intval($config['expire']) : 0;
            //setcookie($name,serialize($value),$expire,$config['path'],$config['domain']);
            setcookie($name, ($value), $expire, $config['path'], $config['domain']);
            //$_COOKIE[$name] = ($value);
        }
    }
}

/**
 * session管理函数
 * @param string|array $name session名称 如果为数组则表示进行session设置
 * @param mixed $value session值
 * @return mixed
 */
function session($name, $value = '')
{
    $prefix = C('SESSION_PREFIX');
    if (is_array($name)) {
        // session初始化 在session_start之前调用
        if (isset($name['prefix'])) {
            C('SESSION_PREFIX', $name['prefix']);
        }
        if (C('VAR_SESSION_ID') && isset($_REQUEST[C('VAR_SESSION_ID')])) {
            session_id($_REQUEST[C('VAR_SESSION_ID')]);
        } else if (isset($name['id'])) {
            session_id($name['id']);
        }
        ini_set('session.auto_start', 0);
        if (isset($name['name'])) {
            session_name($name['name']);
        }
        if (isset($name['path'])) {
            session_save_path($name['path']);
        }
        if (isset($name['domain'])) {
            ini_set('session.cookie_domain', $name['domain']);
        }
        if (isset($name['expire'])) {
            ini_set('session.gc_maxlifetime', $name['expire']);
        }
        if (isset($name['use_trans_sid'])) {
            ini_set('session.use_trans_sid', $name['use_trans_sid'] ? 1 : 0);
        }
        if (isset($name['use_cookies'])) {
            ini_set('session.use_cookies', $name['use_cookies'] ? 1 : 0);
        }
        if (isset($name['cache_limiter'])) {
            session_cache_limiter($name['cache_limiter']);
        }
        if (isset($name['cache_expire'])) {
            session_cache_expire($name['cache_expire']);
        }
        if (isset($name['type'])) {
            C('SESSION_TYPE', $name['type']);
        }
        if (C('SESSION_TYPE')) {
            // 读取session驱动
            $class = 'Session' . ucwords(strtolower(C('SESSION_TYPE')));
            // 检查驱动类
            if (require_once (CORE_LIB_PATH . '/Session/' . $class . '.class.php')) {
                $hander = new $class();
                $hander->execute();
            } else {
                // 类没有定义
                throw_exception("类不存在" . ': ' . $class);
            }
        }
        // 启动session
        if (C('SESSION_AUTO_START')) {
            session_start();
        }
    } else if ('' === $value) {
        if (0 === strpos($name, '[')) {
            // session 操作
            if ('[pause]' == $name) {
                // 暂停session
                session_write_close();
            } else if ('[start]' == $name) {
                // 启动session
                session_start();
            } else if ('[destroy]' == $name) {
                // 销毁session
                $_SESSION = array();
                session_unset();
                session_destroy();
            } else if ('[regenerate]' == $name) {
                // 重新生成id
                session_regenerate_id();
            }
        } else if (0 === strpos($name, '?')) {
            // 检查session
            $name = substr($name, 1);
            if (strpos($name, '.')) {
                // 支持数组
                list($name1, $name2) = explode('.', $name);
                return $prefix ? isset($_SESSION[$prefix][$name1][$name2]) : isset($_SESSION[$name1][$name2]);
            } else {
                return $prefix ? isset($_SESSION[$prefix][$name]) : isset($_SESSION[$name]);
            }
        } else if (is_null($name)) {
            // 清空session
            if ($prefix) {
                unset($_SESSION[$prefix]);
            } else {
                $_SESSION = array();
            }
        } else if ($prefix) {
            // 获取session
            if (strpos($name, '.')) {
                list($name1, $name2) = explode('.', $name);
                return isset($_SESSION[$prefix][$name1][$name2]) ? $_SESSION[$prefix][$name1][$name2] : null;
            } else {
                return isset($_SESSION[$prefix][$name]) ? $_SESSION[$prefix][$name] : null;
            }
        } else {
            if (strpos($name, '.')) {
                list($name1, $name2) = explode('.', $name);
                return isset($_SESSION[$name1][$name2]) ? $_SESSION[$name1][$name2] : null;
            } else {
                return isset($_SESSION[$name]) ? $_SESSION[$name] : null;
            }
        }
    } else if (is_null($value)) {
        // 删除session
        if ($prefix) {
            unset($_SESSION[$prefix][$name]);
        } else {
            unset($_SESSION[$name]);
        }
    } else {
        // 设置session
        if ($prefix) {
            if (!is_array($_SESSION[$prefix])) {
                $_SESSION[$prefix] = array();
            }
            $_SESSION[$prefix][$name] = $value;
        } else {
            $_SESSION[$name] = $value;
        }
    }
}

/**
 * 字符串命名风格转换
 * type
 * =0 将Java风格转换为C的风格
 * =1 将C风格转换为Java的风格
 * @param string $name 字符串
 * @param integer $type 转换类型
 * @return string
 */
function parse_name($name, $type = 0)
{
    if ($type) {
        return ucfirst(preg_replace("/_([a-zA-Z])/e", "strtoupper('\\1')", $name));
    } else {
        $name = preg_replace("/[A-Z]/", "_\\0", $name);
        return strtolower(trim($name, "_"));
    }
}

/**
 * 优化格式的打印输出
 * @param string $var 变量
 * @param bool $return 是否return
 * @return mixed
 */
function dump($var, $return = false)
{
    ob_start();
    var_dump($var);
    $output = ob_get_clean();
    if (!extension_loaded('xdebug')) {
        $output = preg_replace("/\]\=\>\n(\s+)/m", "] => ", $output);
        $output = '<pre style="text-align:left">' . htmlspecialchars($output, ENT_QUOTES) . '</pre>';
    }
    if (!$return) {
        echo '<pre style="text-align:left">';
        echo ($output);
        echo '</pre>';
    } else {
        return $output;
    }
}

/**
 * 自定义异常处理
 * @param string $msg 异常消息
 * @param string $type 异常类型
 * @return string
 */
function throw_exception($msg, $type = '')
{
    header("Content-Type:text/html; charset=UTF8");
    if (!APP_DEBUG) {
        page404();
    }
    if (defined('IS_CGI') && IS_CGI) {
        exit($msg);
    }

    if (class_exists($type, false)) {
        throw new $type($msg, $code, true);
    } else {
        die($msg);
    }
    exit;
    // 异常类型不存在则输出错误信息字串
}

// *
//  * 系统自动加载ThinkPHP基类库和当前项目的model和Action对象
//  * 并且支持配置自动加载路径
//  * @param string $name 对象类名
//  * @return void

// function halt($text)
// {
//     return dump($text);
// }

/**
 * 取得对象实例 支持调用类的静态方法
 * @param string $name 类名
 * @param string $method 方法
 * @param string $args 参数
 * @return object 对象实例
 */
function get_instance_of($name, $method = '', $args = array())
{
    static $_instance = array();
    $identify         = empty($args) ? $name . $method : $name . $method . to_guid_string($args);
    if (!isset($_instance[$identify])) {
        if (class_exists($name)) {
            $o = new $name();
            if (method_exists($o, $method)) {
                if (!empty($args)) {
                    $_instance[$identify] = call_user_func_array(array(&$o, $method), $args);
                } else {
                    $_instance[$identify] = $o->$method();
                }
            } else {
                $_instance[$identify] = $o;
            }

        } else {
            dump("类不存在" . ':' . $name);
        }

    }
    return $_instance[$identify];
}

/**
 * C函数用于读取/设置系统配置
 * @param string name 配置名称
 * @param string value 值
 * @return mixed 配置值|设置状态
 */
function C($name = null, $value = null)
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

//D函数的别名
function M($name = '', $app = '@')
{
    return D($name, $app);
}

/**
 * D函数用于实例化Model
 * @param string name Model名称
 * @param string app Model所在项目
 * @return object
 */
function D($name = '', $app = '@', $inclueCommonFunction = true)
{
    static $_model = array();

    if (empty($name)) {
        return new Eduline\Model;
    }

    if (empty($app) || $app == '@') {
        $app = APP_NAME;
    }

    $name = ucfirst($name);

    if (isset($_model[$app . $name])) {
        return $_model[$app . $name];
    }

    $OriClassName   = $name;
    $classNamespace = 'App\\' . $app . '\\Lib\\Model\\' . $name . 'Model';

    //优先载入核心的 所以不要和核心的model重名
    if (class_exists($classNamespace)) {
        // $common = APPS_PATH . '/' . $app . '/Common/common.php';
        // if (file_exists($common) && $inclueCommonFunction) {
        //     require_cache($common);
        // }
        $model = new $classNamespace();
    } else {
        $model = new Eduline\Model($name);
    }
    $_model[$app . $OriClassName] = $model;
    return $model;
}

/**
 * A函数用于实例化Action
 * @param string name Action名称
 * @param string app Model所在项目
 * @return object
 */
function A($name, $app = '@')
{
    static $_action = array();

    if (empty($app) || $app == '@') {
        $app = APP_NAME;
    }

    if (isset($_action[$app . $name])) {
        return $_action[$app . $name];
    }

    $OriClassName   = $name;
    $classNamespace = 'App\\' . $app . '\\Lib\\Action\\' . $name . 'Action';

    if (class_exists($classNamespace)) {
        $action                        = new $classNamespace();
        $_action[$app . $OriClassName] = $action;
        return $action;
    } else {
        return false;
    }
}

/**
 * 记录和统计时间（微秒）和内存使用情况
 * 使用方法:
 * <code>
 * G('begin'); // 记录开始标记位
 * // ... 区间运行代码
 * G('end'); // 记录结束标签位
 * echo G('begin','end',6); // 统计区间运行时间 精确到小数后6位
 * echo G('begin','end','m'); // 统计区间内存使用情况
 * 如果end标记位没有定义，则会自动以当前作为标记位
 * 其中统计内存使用需要 MEMORY_LIMIT_ON 常量为true才有效
 * </code>
 * @param string $start 开始标签
 * @param string $end 结束标签
 * @param integer|string $dec 小数位或者m
 * @return mixed
 */
function G($start, $end = '', $dec = 4)
{
    static $_info = array();
    static $_mem  = array();
    if (is_float($end)) {
        // 记录时间
        $_info[$start] = $end;
    } elseif (!empty($end)) {
        // 统计时间和内存使用
        if (!isset($_info[$end])) {
            $_info[$end] = microtime(true);
        }

        if (MEMORY_LIMIT_ON && $dec == 'm') {
            if (!isset($_mem[$end])) {
                $_mem[$end] = memory_get_usage();
            }

            return number_format(($_mem[$end] - $_mem[$start]) / 1024);
        } else {
            return number_format(($_info[$end] - $_info[$start]), $dec);
        }

    } else {
        // 记录时间和内存使用
        $_info[$start] = microtime(true);
        if (MEMORY_LIMIT_ON) {
            $_mem[$start] = memory_get_usage();
        }

    }
}

/**
 * 设置和获取统计数据
 * 使用方法:
 * <code>
 * N('db',1); // 记录数据库操作次数
 * N('read',1); // 记录读取次数
 * echo N('db'); // 获取当前页面数据库的所有操作次数
 * echo N('read'); // 获取当前页面读取次数
 * </code>
 * @param string $key 标识位置
 * @param integer $step 步进值
 * @return mixed
 */
function N($key, $step = 0, $save = false)
{
    static $_num = array();
    if (!isset($_num[$key])) {
        $_num[$key] = (false !== $save) ? S('N_' . $key) : 0;
    }
    if (empty($step)) {
        return $_num[$key];
    } else {
        $_num[$key] = $_num[$key] + (int) $step;
    }

    if (false !== $save) {
        // 保存结果
        S('N_' . $key, $_num[$key], $save);
    }
}

/**
 * U函数用于生成URL地址
 * @param string $url ThinkSNS特有URL标识符
 * @param array $params URL附加参数
 * @param bool $redirect 是否自动跳转到生成的URL
 * @return string 输出URL
 */
function U($url, $params = array(), $redirect = false)
{

    //普通模式
    if (false == strpos($url, '/')) {
        $url .= '//';
    }

    //填充默认参数
    $urls = explode('/', $url);
    $app  = isset($urls[0]) && !empty($urls[0]) ? $urls[0] : APP_NAME;
    $mod  = isset($urls[1]) && !empty($urls[1]) ? ucfirst($urls[1]) : 'Index';
    $act  = isset($urls[2]) && !empty($urls[2]) ? $urls[2] : 'index';
    $host = '';
    //处理泛域名
    if (isset($_SERVER['HTTP_X_HOST'])) {
        // // 是否设置了转发
        // if (isset($_SERVER['HTTP_REFERER'])) {
        //     // 分析地址
        //     $_res = parse_url($_SERVER['HTTP_REFERER']);
        //     if ($_res && $_SERVER['HTTP_X_HOST'] != $_res['host']) {
        //         $host = $_res['scheme'] . '://' . $_res['host'];
        //     }
        // }
        // if (!$host) {
        // 拼接地址
        $config = model('Xdata')->get("school_AdminDomaiName:domainConfig");
        if (!$config) {
            // 默认
            $config = ['openHttps' => 0, 'domainConfig' => 1];
        }
        $host = ($config['openHttps'] ? 'https://' : 'http://') . $_SERVER['HTTP_X_HOST'];
        // }

    } else {
        $host = SITE_URL;
    }
    //组合默认路径
    $site_url = $host . '/index.php?app=' . $app . '&mod=' . $mod . '&act=' . $act;

    //填充附加参数
    if ($params) {
        if (is_array($params)) {
            $params = http_build_query($params);
            $params = urldecode($params);
        }
        $params = str_replace('&amp;', '&', $params);
        $site_url .= '&' . $params;
    }

    //开启路由和Rewrite
    if (C('URL_ROUTER_ON')) {

        //载入路由
        $router_ruler = C('router');
        $router_key   = $app . '/' . $mod . '/' . $act;

        //路由命中
        if (isset($router_ruler[$router_key])) {

            //填充路由参数
            if (false == strpos($router_ruler[$router_key], '://')) {
                $site_url = $host . '/' . $router_ruler[$router_key];
            } else {
                $site_url = str_replace(SITE_URL, $host, $router_ruler[$router_key]);
            }

            //填充附加参数
            if ($params) {

                //解析替换URL中的参数
                parse_str($params, $r);
                foreach ($r as $k => $v) {
                    if (strpos($site_url, '[' . $k . ']')) {
                        $site_url = str_replace('[' . $k . ']', $v, $site_url);
                    } else {
                        $lr[$k] = $v;
                    }
                }
                //填充剩余参数
                if (isset($lr) && is_array($lr) && count($lr) > 0) {
                    $site_url .= '?' . http_build_query($lr);
                }

            }
        }
    }

    //输出地址或跳转
    if ($redirect) {
        redirect($site_url);
    } else {
        return $site_url;
    }
}

/**
 * URL跳转函数
 * @param string $url ThinkSNS特有URL标识符
 * @param integer $time 跳转延时(秒)
 * @param string $msg 提示语
 * @return void
 */
function redirect($url, $time = 0, $msg = '')
{
    //多行URL地址支持
    $url = str_replace(array("\n", "\r"), '', $url);
    if (empty($msg)) {
        $msg = "系统将在{$time}秒之后自动跳转到{$url}！";
    }

    if (!headers_sent()) {
        // redirect
        if (0 === $time) {
            header("Location: " . $url);
        } else {
            header("Content-type: text/html; charset=utf-8");
            header("refresh:{$time};url={$url}");
            echo ($msg);
        }
        exit();
    } else {
        $str = "<meta http-equiv='Refresh' content='{$time};URL={$url}'>";
        if ($time != 0) {
            $str .= $msg;
        }

        exit($str);
    }
}

/**
 * 用来对应用缓存信息的读、写、删除
 *
 * $expire = null/0 表示永久缓存，否则为缓存有效期
 */
function S($name, $value = '', $expire = null)
{

    static $_cache = array(); //减少缓存读取

    $cache = model('Cache');

    //$name = C('DATA_CACHE_PREFIX').$name;

    if ('' !== $value) {

        if (is_null($value)) {
            // 删除缓存
            $result = $cache->rm($name);
            if ($result) {
                unset($_cache[$name]);
            }

            return $result;
        } else {
            // 缓存数据
            $cache->set($name, $value, $expire);
            $_cache[$name] = $value;
        }
        return true;
    }
    if (isset($_cache[$name])) {
        return $_cache[$name];
    }

    // 获取缓存数据
    $value         = $cache->get($name);
    $_cache[$name] = $value;
    return $value;
}

/**
 * 文件缓存,多用来缓存配置信息
 *
 */
function F($name, $value = '', $path = false)
{
    static $_cache = array();
    if (!$path) {
        $path = C('F_CACHE_PATH');
    }
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }
    $filename = $path . '/' . $name . '.php';
    if ('' !== $value) {
        if (is_null($value)) {
            // 删除缓存
            return unlink($filename);
        } else {
            // 缓存数据
            $dir = dirname($filename);
            // 目录不存在则创建
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            return @file_put_contents($filename, "<?php\nreturn " . var_export($value, true) . ";\n?>");
        }
    }
    if (isset($_cache[$name])) {
        return $_cache[$name];
    }

    // 获取缓存数据
    if (is_file($filename)) {
        $value         = include $filename;
        $_cache[$name] = $value;
    } else {
        $value = false;
    }
    return $value;
}

function W($name, $data = array(), $return = false)
{

    $classNamespace = 'App\\' . APP_NAME . '\\Lib\Widget\\' . $name . 'Widget\\' . $name . 'Widget';
    $widget         = null;
    // 加载应用内的widget
    if (class_exists($classNamespace)) {
        $widget = new $classNamespace();
    } else {
        // 加载公共widget
        $classNamespace = 'Widget\\' . $name . 'Widget\\' . $name . 'Widget';
        if (class_exists($classNamespace)) {
            $widget = new $classNamespace();
        }
    }
    if (!$widget) {
        throw_exception("Widget类不存在" . ':' . $name);
    }

    $content = $widget->render($data);
    if ($return) {
        return $content;
    } else {
        echo $content;
    }

}

// // 实例化服务
// function api($name, $params = array())
// {
//     static $_api = array();
//     if (isset($_api[$name])) {
//         return $_api[$name];
//     }
//     $OriClassName = $name;
//     $className    = $name . 'Api';
//     require_once ADDON_PATH . '/api/' . $name . 'Api.class.php';
//     if (class_exists($className)) {
//         $api                 = new $className(true);
//         $_api[$OriClassName] = $api;
//         return $api;
//     } else {
//         return false;
//     }
// }

// // 实例化服务
// function service($name, $params = array())
// {
//     return X($name, $params, 'service');
// }

// // 实例化服务
// function widget($name, $params = array(), $return = false)
// {
//     return X($name, $params, 'widget');
// }

// 实例化model
function model($name, $params = array())
{
    //return X($name, $params, 'model');
    $classname = 'Model\\' . ucfirst($name) . 'Model';
    return new $classname($params);
}

// 渲染模板
//$charset 不能是UTF8 否则IE下会乱码
function fetch($templateFile = '', $tvar = array(), $charset = 'utf-8', $contentType = 'text/html', $display = false)
{
    //注入全局变量ts
    global $ts;
    $tvar['ts'] = $ts;
    //$GLOBALS['_viewStartTime'] = microtime(TRUE);

    // 使用null参数作为模版名直接返回不做任何输出
    if (null === $templateFile) {
        return;
    }

    if (empty($charset)) {
        $charset = C('DEFAULT_CHARSET');
    }

    // 网页字符编码
    header("Content-Type:" . $contentType . "; charset=" . $charset);

    header("Cache-control: private"); //支持页面回跳

    //页面缓存
    ob_start();
    ob_implicit_flush(0);

    // 模版名为空.
    if ('' == $templateFile) {
        $templateFile = APP_TPL_PATH . '/' . MODULE_NAME . '/' . ACTION_NAME . '.html';
        // 模版名为ACTION_NAME
    } elseif (file_exists(APP_TPL_PATH . '/' . MODULE_NAME . '/' . $templateFile . '.html')) {
        $templateFile = APP_TPL_PATH . '/' . MODULE_NAME . '/' . $templateFile . '.html';
        // 模版是绝对路径
    } elseif (file_exists($templateFile)) {
        // 模版不存在
    } else {
        throw_exception("模板不存在" . '[' . $templateFile . ']');
    }

    //模版缓存文件
    $templateCacheFile = C('TMPL_CACHE_PATH') . '/' . APP_NAME . '_' . tsmd5($templateFile) . '.php';

    //载入模版缓存
    if (!$ts['_debug'] && file_exists($templateCacheFile)) {
        //if(1==2){ //TODO  开发
        extract($tvar, EXTR_OVERWRITE);

        //载入模版缓存文件
        include $templateCacheFile;

        //重新编译
    } else {

        tshook('tpl_compile', array('templateFile', $templateFile));

        // 缓存无效 重新编译
        $tpl = Eduline\Template::getInstance();
        // 编译并加载模板文件
        $tpl->load($templateFile, $tvar, $charset);
    }

    // 获取并清空缓存
    $content = ob_get_clean();

    // 模板内容替换
    $replace = array(
        '__ROOT__'     => SITE_URL, // 当前网站地址
        '__UPLOAD__'   => UPLOAD_URL, // 上传文件地址
        '__ADMIN__'    => APP_ADMIN_PATH, // 后台静态地址
        '__PUBLIC__'   => SITE_PUBLIC_PATH, // 公共静态地址
        '__THEME__'    => THEME_PUBLIC_URL, // 主题静态地址
        '__THEMEW3G__' => THEME_PUBLIC_W3G_URL, // 3G版文件静态地址
        '__APP__'      => APP_PUBLIC_URL, // 应用静态地址
        '__URL__'      => __ROOT__ . '/index.php?app=' . APP_NAME . '&mod=' . MODULE_NAME,
    );

    if (C('TOKEN_ON')) {
        if (strpos($content, '{__TOKEN__}')) {
            // 指定表单令牌隐藏域位置
            $replace['{__TOKEN__}'] = $this->buildFormToken();
        } elseif (strpos($content, '{__NOTOKEN__}')) {
            // 标记为不需要令牌验证
            $replace['{__NOTOKEN__}'] = '';
        } elseif (preg_match('/<\/form(\s*)>/is', $content, $match)) {
            // 智能生成表单令牌隐藏域
            $replace[$match[0]] = $this->buildFormToken() . $match[0];
        }
    }

    // 允许用户自定义模板的字符串替换
    if (is_array(C('TMPL_PARSE_STRING'))) {
        $replace = array_merge($replace, C('TMPL_PARSE_STRING'));
    }

    $content = str_replace(array_keys($replace), array_values($replace), $content);

    // 布局模板解析
    //$content = $this->layout($content,$charset,$contentType);
    // 输出模板文件
    if ($display) {
        echo $content;
    } else {
        return $content;
    }

}

// 输出模版
function display($templateFile = '', $tvar = array(), $charset = 'UTF8', $contentType = 'text/html')
{
    fetch($templateFile, $tvar, $charset, $contentType, true);
}

/**
 * 获取站点唯一密钥，用于区分同域名下的多个站点
 * @return string
 */
function getSiteKey()
{
    return md5(C('SECURE_KEY') . C('SECURE_CODE') . C('COOKIE_PREFIX'));
}

/**
 * 传统形式显示无限极分类树
 * @param array $data 树形结构数据
 * @param string $stable 所操作的数据表
 * @param integer $left 样式偏移
 * @param array $delParam 删除关联信息参数，app、module、method
 * @param integer $level 添加子分类层级，默认为0，则可以添加无限子分类
 * @param integer $times 用于记录递归层级的次数，默认为1，调用函数时，不需要传入值。
 * @param integer $limit 分类限制字数。
 * @return string 树形结构的HTML数据
 */
function showTreeCategory($data, $stable, $left, $delParam, $level = 0, $ext = '', $times = 1, $limit = 0, $type = 1)
{
    $html = '<ul class="sort">';
    foreach ($data as $val) {
        // 判断是否有符号
        $isFold = empty($val['child']) ? false : true;
        $html .= '<li id="' . $stable . '_' . $val['id'] . '" class="underline" style="padding-left:' . $left . 'px;"><div class="c1">' . $val['id'] . '</div><div class="c1">';
        if ($isFold) {
            $html .= '<a href="javascript:;" onclick="admin.foldCategory(' . $val['id'] . ')"><img id="img_' . $val['id'] . '" src="' . __THEME__ . '/images/admin/off.png" /></a>';
        }
        $html .= '<span>' . $val['title'] . '</span></div><div class="c2">';
        if ($level == 0 || $times < $level) {
            $html .= '<a href="javascript:;" onclick="admin.addTreeCategory(' . $val['id'] . ', \'' . $stable . '\', ' . $limit . ', \'' . $type . '\');">添加子分类</a>&nbsp;-&nbsp;';
        }
        $html .= '<a href="javascript:;" onclick="admin.upTreeCategory(' . $val['id'] . ', \'' . $stable . '\', ' . $limit . ', \'' . $type . '\');">编辑</a>&nbsp;-&nbsp;';
        if (empty($delParam)) {
            $html .= '<a href="javascript:;" onclick="admin.rmTreeCategory(' . $val['id'] . ', \'' . $stable . '\');">删除</a>';
        } else {
            $html .= '<a href="javascript:;" onclick="admin.rmTreeCategory(' . $val['id'] . ', \'' . $stable . '\', \'' . $delParam['app'] . '\', \'' . $delParam['module'] . '\', \'' . $delParam['method'] . '\');">删除</a>';
        }
        $ext !== '' && $html .= '&nbsp;-&nbsp;<a href="' . U('admin/Public/setCategoryConf', array('cid' => $val['id'], 'stable' => $stable)) . '&' . $ext . '">分类配置</a>';
        $html .= '</div><div class="c3">';
        $html .= '<a href="javascript:;" onclick="admin.moveTreeCategory(' . $val['id'] . ', \'up\', \'' . $stable . '\')" class="ico_top mr5"></a>';
        $html .= '<a href="javascript:;" onclick="admin.moveTreeCategory(' . $val['id'] . ', \'down\', \'' . $stable . '\')" class="ico_btm"></a>';
        $html .= '</div></li>';
        if (!empty($val['child'])) {
            $html .= '<li id="sub_' . $val['id'] . '" style="display:list-item;">';
            $html .= showTreeCategory($val['child'], $stable, $left + 15, $delParam, $level, $ext, $times + 1, $limit, $type);
            $html .= '</li>';
        }
    }
    $html .= '</ul>';

    return $html;
}

/**
 * 权限节点无限极分类树
 * @param array $data 树形结构数据
 * @param string $stable 所操作的数据表
 * @param integer $left 样式偏移
 * @param array $delParam 删除关联信息参数，app、module、method
 * @param integer $level 添加子分类层级，默认为0，则可以添加无限子分类
 * @param integer $times 用于记录递归层级的次数，默认为1，调用函数时，不需要传入值。
 * @param integer $limit 分类限制字数。
 * @return string 树形结构的HTML数据
 */
function showPermTreeCategory($data, $left, $delParam, $level = 0, $ext = '', $times = 1, $limit = 0, $type = 1)
{
    $html = '<ul class="sort">';
    foreach ($data as $val) {
        // 判断是否有符号
        $isFold = empty($val['child']) ? false : true;
        $html .= "<li id='{$val['id']}' class='underline' style='padding-left:{$left}px;'>" .
            "<div class='c1'>";
        if ($isFold) {
            $html .= "<a href='javascript:;' onclick='admin.foldCategory({$val['id']})'><img id='img_{$val['id']}' src='" . __THEME__ . "/images/admin/off.png' /></a>";
        }
        $html .= "<span>{$val['title']}</span>
            </div>
            <div class='l1'>
                <span>{$val['appname']}</span>
            </div>
            <div class='l1'>
                <span>{$val['rule']}</span>
            </div>
            <div class='l1'>
                <span>{$val['note']}</span>
            </div>";

        $rulename = M('permission_node')->where('id=' . $val['id'])->getField('rulename');

        $html .= "<div class='c2'>";
        if ($val['is_autocephaly'] == 0) {
            if ($level == 0 || $times < $level) {
                $html .= "<a href='javascript:;' onclick='admin.addTreeCategory({$val['id']},{$limit},\"{$rulename}—添加子菜单\");'>添加子菜单</a>&nbsp;-&nbsp;";
            }
        }

        $html .= "<a href='javascript:;' onclick='admin.upTreeCategory({$val['id']},{$limit},\"{$rulename}—编辑\");'>编辑</a>";
        if (empty($delParam)) {
            if ($val['id'] != 10 && $val['id'] != 11) {
                $is_child = M('permission_node')->where('pid=' . $val['id'])->getField('id');
                if ($is_child) {
                    $html .= "&nbsp;-&nbsp;<a href='javascript:;' onclick='admin.rmTreeCategory({$val['id']},9);'>删除</a>";
                } else {
                    $html .= "&nbsp;-&nbsp;<a href='javascript:;' onclick='admin.rmTreeCategory({$val['id']},0);'>删除</a>";
                }
            }
        } else {
            $html .= "&nbsp;-&nbsp;<a href='javascript:;' onclick='admin.rmTreeCategory({$val['id']},{$delParam['app']},{$delParam['module']},{$delParam['method']});'>删除</a>";
        }
        $ext !== "" && $html .= "&nbsp;-&nbsp;<a href='" . U('admin/Public/setCategoryConf', array('cid' => $val['id'])) . "& {$ext}>菜单配置</a>";
        $html .= "</div>";
        $html .= "</li>";

        if (!empty($val['child'])) {
            $html .= "<li id='sub_{$val['id']}' style='display:list-item;'>";
            $html .= showPermTreeCategory($val['child'], $left + 15, $delParam, $level, $ext, $times + 1, $limit, $type);
            $html .= "</li>";
        }
    }
    $html .= "</ul>";

    return $html;
}

/**
 * 用户组显示无限极分类树
 * @param array $data 树形结构数据
 * @param string $stable 所操作的数据表
 * @param integer $left 样式偏移
 * @param array $delParam 删除关联信息参数，app、module、method
 * @param integer $level 添加子分类层级，默认为0，则可以添加无限子分类
 * @param integer $times 用于记录递归层级的次数，默认为1，调用函数时，不需要传入值。
 * @param integer $limit 分类限制字数。
 * @return string 树形结构的HTML数据
 */
function showUserGroupTree($data, $left, $delParam, $level = 0, $ext = '', $times = 1, $limit = 0, $type = 1)
{
    $mhm_id = is_school( $_SESSION['mid'] );
    $html = '<ul class="sort">';
    foreach ($data as $key => $val) {
        // 判断是否有符号
        $isFold = empty($val['child']) ? false : true;
        $html .= "<li id='{$val['id']}' class='underline' style='padding-left:{$left}px;'>" .
            "<div class='c1'>";
        if ($isFold) {
            $html .= "<a href='javascript:;' onclick='admin.foldCategory({$val['id']})'><img id='img_{$val['id']}' src='" . __THEME__ . "/images/admin/off.png' /></a>";
        }
        $html .= "<span>{$val['title']}</span>
            </div>
            <div class='l1'>
                <span>{$val['app_name']}</span>
            </div>
            <div class='l1'>
                <span>{$val['user_group_type']}</span>
            </div>
            <div class='l1'>
                <span>{$val['user_group_icon']}</span>
            </div>
            <div class='l1'>
                <span>{$val['is_authenticate']}</span>
            </div>";

        $user_group_name = M('user_group')->where('user_group_id=' . $val['id'])->getField('user_group_name');

        if ($val['id'] == 1) {
            $html .= "<div class='c2'>";
            if ($level == 0 || $times < $level) {
                $html .= "<a href='javascript:;'class='disabled'>添加子角色</a>&nbsp;-&nbsp;";
            }
            $html .= "<a href='javascript:;'class='disabled'>权限设置</a>&nbsp;-&nbsp
                        <a href='javascript:;'class='disabled'>编辑</a>
                        </div>";
        } else {
            $html .= "<div class='c2'>";
            if( !$mhm_id ) {
                if ($val['is_autocephaly'] == 0) {
                    if ($level == 0 || $times < $level) {
                        $html .= "<a href='javascript:;' onclick='admin.addUserGroupTreeCategory({$val['id']},{$limit},\"{$user_group_name}—添加子角色\");'>添加子角色</a>&nbsp;-&nbsp;";
                    }
                }
                $html .= "<a href='javascript:;' onclick='admin.upUserGroupListTreeCategory({$val['id']},\"{$user_group_name}—权限设置\");'>权限设置&nbsp;-&nbsp;</a>";
            }
            $html .= "<a href='javascript:;' onclick='admin.upUserGroupTreeCategory({$val['id']},{$limit},\"{$user_group_name}—编辑\");'>编辑</a>";
            if (empty($delParam)) {
                if ($val['id'] > 5) {
                    $is_child = M('permission_node')->where('pid=' . $val['id'])->getField('id');
                    if ($is_child) {
                        $html .= "&nbsp;-&nbsp;<a href='javascript:;' onclick='admin.rmUserGroupTreeCategory({$val['id']},9);'>删除</a>";
                    } else {
                        $html .= "&nbsp;-&nbsp;<a href='javascript:;' onclick='admin.rmUserGroupTreeCategory({$val['id']},0);'>删除</a>";
                    }
                }
            } else {
                $html .= "<a href='javascript:;' onclick='admin.rmTreeCategory({$val['id']},{$delParam['app']},{$delParam['module']},{$delParam['method']});'>删除</a>";
            }
            $ext !== "" && $html .= "&nbsp;-&nbsp;<a href='" . U('admin/Public/setCategoryConf', array('cid' => $val['id'])) . "& {$ext}>菜单配置</a>";
            $html .= "</div>";
        }
        $html .= "</li>";

        if ($val['child']) {
            $html .= "<li id='sub_{$val['id']}' style='display:list-item;'>";
            $html .= showUserGroupTree($val['child'], $left + 15, $delParam, $level, $ext, $times + 1, $limit, $type);
            $html .= "</li>";
        }
    }
    $html .= "</ul>";

    return $html;
}

/**
 * 字节格式化 把字节数格式为 B K M G T 描述的大小
 * @return string
 */
function byte_format($size, $dec = 2)
{
    $a   = array("B", "KB", "MB", "GB", "TB", "PB");
    $pos = 0;
    while ($size >= 1024) {
        $size /= 1024;
        $pos++;
    }
    return round($size, $dec) . " " . $a[$pos];
}

/**
 * 返回解析空间地址
 * @param integer $uid 用户ID
 * @param string $class 样式类
 * @param string $target 是否进行跳转
 * @param string $text 标签内的相关内容
 * @param boolen $icon 是否显示用户组图标，默认为true
 * @return string 解析空间地址HTML
 */
function getUserSpace($uid, $class, $target, $text, $icon = true)
{
    // 2.8转移
    // 静态变量
    static $_userinfo = array();
    // 判断是否有缓存
    if (!isset($_userinfo[$uid])) {
        $_userinfo[$uid] = model('User')->getUserInfo($uid);
    }
    // 配置相关参数
    empty($target) && $target = '_self';
    empty($text) && $text     = $_userinfo[$uid]['uname'];
    // 判断是否存在替换信息
    preg_match('|{(.*?)}|isU', $text, $match);
    if ($match) {
        if ($match[1] == 'uname') {
            $text = str_replace('{uname}', $_userinfo[$uid]['uname'], $text);
            //empty($class) && $class = 'username';  //2013/2/28  wanghaiquan
            empty($class) && $class = 'name';
        } else {
            preg_match("/{uavatar}|{uavatar\\=(.*?)}/e", $text, $face_type);
            switch ($face_type[1]) {
                case 'b':
                    $userface = 'big';
                    break;
                case 'm':
                    $userface = 'middle';
                    break;
                default:
                    $userface = 'small';
                    break;
            }
            $face                   = $_userinfo[$uid]['avatar_' . $userface];
            $text                   = '<img src="' . $face . '" />';
            empty($class) && $class = 'userface';
            $icon                   = false;
        }
    }
    // 组装返回信息
    $user_space_info = '<a event-node="face_card" uid="' . $uid . '" href="' . $_userinfo[$uid]['space_url'] . '" class="' . $class . '" target="' . $target . '">' . $text . '</a>';
    return $user_space_info;
}

/**
 * 记录日志
 * Enter description here ...
 * @param unknown_type $app_group
 * @param unknown_type $action
 * @param unknown_type $data
 * @param unknown_type $isAdmin 是否管理员日志
 */
function LogRecord($app_group, $action, $data, $isAdmin = false)
{
    static $log = null;
    if ($log == null) {
        $log = model('Logs');
    }
    return $log->load($app_group)->action($action)->record($data, $isAdmin);
}

/**
 * 验证权限方法
 * @param string $load 应用 - 模块 字段
 * @param string $action 权限节点字段
 * @param unknown_type $group 是否指定应用内部用户组
 */
function CheckPermission($action = '')
{
    if (empty($action)) {
        return false;
    }
    //TODO临时解决方案
    if (!M('user_group_link')->where('uid=' . $_SESSION['mid'])->getField('id')) {
        return false;
    }

    // 检查是否配置权限
    if (M('permission_node')->where(['rule' => $action])->count() < 1) {
        return true;
    }

    $Permission = model('Permission')->load();

    return $Permission->check($action);
}

/**
 * 检查字符串是否是UTF8编码
 * @param string $string 字符串
 * @return Boolean
 */
if (!function_exists('is_utf8')) {
    function is_utf8($string)
    {
        return preg_match('%^(?:
             [\x09\x0A\x0D\x20-\x7E]            # ASCII
           | [\xC2-\xDF][\x80-\xBF]             # non-overlong 2-byte
           |  \xE0[\xA0-\xBF][\x80-\xBF]        # excluding overlongs
           | [\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}  # straight 3-byte
           |  \xED[\x80-\x9F][\x80-\xBF]        # excluding surrogates
           |  \xF0[\x90-\xBF][\x80-\xBF]{2}     # planes 1-3
           | [\xF1-\xF3][\x80-\xBF]{3}          # planes 4-15
           |  \xF4[\x80-\x8F][\x80-\xBF]{2}     # plane 16
       )*$%xs', $string);
    }
}

// 自动转换字符集 支持数组转换
function auto_charset($fContents, $from, $to)
{
    $from = strtoupper($from) == 'UTF8' ? 'utf-8' : $from;
    $to   = strtoupper($to) == 'UTF8' ? 'utf-8' : $to;
    if (strtoupper($from) === strtoupper($to) || empty($fContents) || (is_scalar($fContents) && !is_string($fContents))) {
        //如果编码相同或者非字符串标量则不转换
        return $fContents;
    }
    if (is_string($fContents)) {
        if (function_exists('iconv')) {
            return iconv($from, $to, $fContents);
        } else {
            return $fContents;
        }
    } elseif (is_array($fContents)) {
        foreach ($fContents as $key => $val) {
            $_key             = auto_charset($key, $from, $to);
            $fContents[$_key] = auto_charset($val, $from, $to);
            if ($key != $_key) {
                unset($fContents[$key]);
            }

        }
        return $fContents;
    } else {
        return $fContents;
    }
}

/**
 * 根据PHP各种类型变量生成唯一标识号
 * @param mixed $mix 输入变量
 * @return string 输出唯一编号
 */
function to_guid_string($mix)
{
    if (is_object($mix) && function_exists('spl_object_hash')) {
        return spl_object_hash($mix);
    } elseif (is_resource($mix)) {
        $mix = get_resource_type($mix) . strval($mix);
    } else {
        $mix = serialize($mix);
    }
    return md5($mix);
}

function getSiteLogo($logoid = '')
{
    if (empty($logoid)) {
        $logoid = $GLOBALS['ts']['site']['site_logo'];
    }
    if ($logoInfo = model('Attach')->getAttachById($logoid)) {
        $logo = getImageUrl($logoInfo['save_path'] . $logoInfo['save_name']);
    } else {
        $logo = THEME_PUBLIC_URL . '/' . C('site_logo');
    }
    return $logo;
}

if (!function_exists('request')) {
    /**
     * 获取当前Request对象实例
     * @return Request
     */
    function request()
    {
        return Eduline\Request::instance();
    }
}

//判断当前用户是否是管理员
function is_admin($uid)
{
    return model('UserGroup')->isAdmin($uid);
}

//判断当前用户是否是机构
function is_school($uid)
{
    return model('UserGroup')->isSchool($uid);
}

//判断当前用户是否是讲师
function is_teacher($uid)
{
    return model('UserGroup')->isTeacher($uid);
}

/**
 * 对域名进行处理变成顶级域名
 * @param $domain 需要处理的域名前缀
 * @return string
 */
function getDomain($domain = null, $id = null)
{
    if (!$domain || $domain == 'www') {
        $new_domain = U('school/School/index', ['id' => $id]);
    } else if (\Model\ValidateModel::isUrl($domain)) {
        $new_domain = $domain;
    } else {
        $config = model('Xdata')->get("school_AdminDomaiName:domainConfig");
        if (!$config) {
            // 默认
            $config = ['openHttps' => 0, 'domainConfig' => 1];
        }
        if ($config['domainConfig'] == 1) {
            $uri = preg_replace('/^[^\.]*/is', '', $_SERVER['HTTP_HOST']);
        } else {
            $uri = '.' . $_SERVER['HTTP_HOST'];
        }
        $new_domain = ($config['openHttps'] ? 'https://' : 'http://') . $domain . $uri; //二级域名
    }

    return $new_domain;
}

/**
 * 取得一个课程的实际价格
 * @param array   $rs       一行记录集
 * @param integer $uid      获取价格的用户UID
 * @param boolean $autoInt  是自动去掉价格小数点后面的多余的0，默认去掉
 * @param boolean $detail   是否返回详细的价格数组。
 * @param integer $type     类型 默认为点播，（1点播，2直播可不写 为默认） 4线下课
 *  数组包含，实际价格，包含原价，vip优惠价，限时优惠价，折扣，折扣类型(0无，1vip，2限时)。
 * @return mixed 返回实际价格或包含细节的数组[ePrice活动价]
 * ->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,is_charge,
 * ,is_tlimit,endtime,starttime,limit_discount")
 */
function getPrice($rs, $uid, $autoInt = true, $detail = false, $type = 1)
{

    // 如果是班级课,调用班级课
    if ($type == 3) {
        return getAlbumPrice($rs['id'], $uid, $autoInt, $detail);
    }

    if($type == 6){
        return getClassesPrice($rs['id'],$uid,$autoInt,$detail);
    }

    //价格细节
    $prices = array(
        'oriPrice' => $rs['v_price'],
        'vipPrice' => $rs['t_price'],
        'user_vip' => false,
        'disPrice' => 0,
        'discount' => 0,
        'dis_type' => 0,
        'selPrice' => $rs['t_price'],
        'price'    => $rs['t_price'],
    );

    if ($type != 4) {//是VIP则计算VIP折扣价
        $is_vip_course = D('ZyVideo', 'course')->isUserVipCourse($uid, $rs['id']);
        $type          = M('zy_video')->where('id=' . $rs['id'])->getField('type');
        $vip_price     = 0;
        // 会员模式下修改
        // $vip_price     = D('ZyVideo', 'course')->getUserVipPrice();
        if($is_vip_course){
            $prices['price']    = $prices['vipPrice'] = $vip_price;
            $prices['user_vip'] = true;
        }
    }
    // 获取当前课程的讲师ID
    $teacher_id = D('ZyTeacher', 'classroom')->getTeacherStrByMap((array('uid' => $uid)), 'id');
    //如果上传者是自己、讲师是自己或者为管理员/机构管理员 则免费
    if (($uid || $rs['uid']) && $uid == $rs['uid']) {
        $prices['price'] = 0;
    } elseif (($teacher_id || $rs['teacher_id']) && $teacher_id == $rs['teacher_id']) {
        $prices['price'] = 0;
    } elseif (is_admin($uid) || $rs['is_charge'] == 1) {
        $prices['price'] = 0;
    } elseif (is_school($uid) !== false && is_school($uid) == $rs['mhm_id']) {
        $prices['price'] = 0;
    }

    // 重定义销售价格
    $prices['selPrice'] = $prices['price'];
    // 如果价格大于0,除了线下课,检测是否有活动
    if ($prices['price'] > 0 && $type != 4) {
        // 获取活动
        $event           = D('ZyCourseEvents', 'classroom')->getEventInfo(['course_type' => $type, 'course_id' => $rs['id']], $prices['price'], true);
        $prices['price'] = ($event && $event['is_start'] == 1) ? $event['event_price'] : $prices['price'];
        // 有活动，设置活动价
        if($event){
            $prices['eprice']  = $event['event_price'];
            $prices['eoPrice'] = $event['event_price_other'];
        }
    }
    $prices['price'] = $prices['price'] ?: 0;
    //如果小数点后面是0，则去掉
    if ($autoInt) {
        foreach ($prices as $k => $v) {
            if (is_numeric($v)) {
                $parts = explode('.', $v);
                $v     = $parts[0];
                if (isset($parts[1])) {
                    $parts[1] = rtrim($parts[1], '0');
                    if ($parts[1] && $parts[1] > 0) {
                        $v .= '.' . $parts[1];
                    }
                }
                $prices[$k] = $v;
            }
        }
    }

    return $detail ? $prices : $prices['price'];
}

/**
 * @param integer $album_id 班级ID
 * @param integer $uid      获取价格的用户UID
 * @param boolean $autoInt  是自动去掉价格小数点后面的多余的0，默认去掉
 * @param boolean $detail   是否返回详细的价格数组。
 * @return [ePrice活动价]
 */
function getAlbumPrice($album_id, $uid, $autoInt = true, $detail = true)
{
    $album      = D("Album", 'course')->where(['id' => $album_id])->field('id,price,mhm_id')->find();
    $video_ids  = trim(D("Album", 'course')->getVideoId($album_id), ',');
    $album_info = M("zy_video")->where(['id'=> ['in', $video_ids]])->getField("id,t_price");

    //计算课程原价之和
    $oprice = 0;
    $album_info && $oprice = array_sum($album_info);

    $price = $album['price'];
    //如果是超级管理员
    if (is_admin($uid)) {
        $price = 0;
    }

    //如果是班级机构管理员
    if ($album['mhm_id'] && ($album['mhm_id'] == is_school($uid))) {
        $price = 0;
    }

    //价格细节 disPrice优惠
    $prices = array(
        'oriPrice' => $oprice,
        'price'    => $price,
        'selPrice' => $price,
        'disPrice' => ($oprice - $price) > 0 ? ($oprice - $price) : 0.00,
    );

    // 如果价格大于0,检测是否有活动
    if ($prices['price'] > 0) {
        // 获取活动
        $event              = D('ZyCourseEvents', 'classroom')->getEventInfo(['start_time' => time(), 'course_type' => 3, 'course_id' => $album_id], $prices['price'], true);
        $prices['price']    = ($event && $event['is_start'] == 1) ? $event['event_price'] : $prices['price'];
        
        if($event){
            $prices['eprice']  = $event['event_price'];
            $prices['eoPrice'] = $event['event_price_other'];
        }
        
        $prices['disPrice'] = ($oprice - $prices['price']) > 0 ? ($oprice - $prices['price']) : 0.00;

    }
    //如果小数点后面是0，则去掉
    if ($autoInt) {
        foreach ($prices as $k => $v) {
            if (is_numeric($v)) {
                $parts = explode('.', $v);
                $v     = $parts[0];
                if (isset($parts[1])) {
                    $parts[1] = rtrim($parts[1], '0');
                    if ($parts[1] && $parts[1] > 0) {
                        $v .= '.' . $parts[1];
                    }
                }
                $prices[$k] = $v;
            }
        }
    }

    return $detail ? $prices : $prices['price'];
}

/**
 * @param integer $classes_id 班级ID
 * @param integer $uid      获取价格的用户UID
 * @param boolean $autoInt  是自动去掉价格小数点后面的多余的0，默认去掉
 * @param boolean $detail   是否返回详细的价格数组。
 * @return [ePrice活动价]
 */
function getClassesPrice($classes_id, $uid, $autoInt = true, $detail = true)
{
    

    $classes      = D("ZyVideo", 'course')->where(['id' => $classes_id])->field('id,v_price,is_charge,t_price,mhm_id')->find();
    //价格细节
    $prices = array(
        'oriPrice' => $classes['v_price'],
        'vipPrice' => $classes['t_price'],
        'disPrice' => 0,
        'discount' => 0,
        'dis_type' => 0,
        'selPrice' => $classes['t_price'],
        'price'    => $classes['t_price'],
    );
    if($classes['is_charge'] == 1){
        $price = 0;
    }else{
        $is_vip_course = D('ZyVideo', 'course')->isUserVipCourse($uid, $classes_id);
        $price = $classes['t_price'];
        $is_vip_course && $price = $prices['vipPrice'] = 0;
    }
    
    if($price > 0){
        //如果是超级管理员
        if (is_admin($uid)) {
            $price = 0;
        }

        //如果是班级机构管理员
        if ($classes['mhm_id'] && ($classes['mhm_id'] == is_school($uid))) {
            $price = 0;
        }
    }

    //价格细节 disPrice优惠
    $prices['price'] = $price;
    $prices['disPrice'] = ($classes['t_price'] - $price) > 0 ? ($classes['t_price'] - $price) : 0.00;

    // 如果价格大于0,检测是否有活动
    if ($prices['price'] > 0) {
        // 获取活动
        $event              = D('ZyCourseEvents', 'classroom')->getEventInfo(['start_time' => time(), 'course_type' => 6, 'course_id' => $album_id], $prices['price'], true);
        $prices['price']    = ($event && $event['is_start'] == 1) ? $event['event_price'] : $prices['price'];
        
        if($event){
            $prices['eprice']  = $event['event_price'];
            $prices['eoPrice'] = $event['event_price_other'];
        }
        
        $prices['disPrice'] = ($oprice - $prices['price']) > 0 ? ($oprice - $prices['price']) : 0.00;

    }
    //如果小数点后面是0，则去掉
    if ($autoInt) {
        foreach ($prices as $k => $v) {
            if (is_numeric($v)) {
                $parts = explode('.', $v);
                $v     = $parts[0];
                if (isset($parts[1])) {
                    $parts[1] = rtrim($parts[1], '0');
                    if ($parts[1] && $parts[1] > 0) {
                        $v .= '.' . $parts[1];
                    }
                }
                $prices[$k] = $v;
            }
        }
    }

    return $detail ? $prices : $prices['price'];
}

/**
 * 取得应用配置信息
 * @param string $name 配置项名称，为null时取得$type的数组
 * @param string $type 配置项类型，为null时取得完整的配置数组
 * @param string $default 默认值，如果找不到配置项将返回次值
 * @return mixed 如果有相应的配置则取得配置，否则取得默认值
 */

function getAppConfig($name = null, $type = 'basic', $default = null)
{
    //使用静态变量，暂留缓存提高速度
    static $appConfigs = null;
    if ($appConfigs === null) {
        $appConfigs = model('Xdata')->lget('classroom_AdminConfig');
    }
    if (is_null($type)) {
        return $appConfigs;
    }

    if (isset($appConfigs[$type])) {
        if (is_null($name)) {
            return $appConfigs[$type];
        } elseif (isset($appConfigs[$type][$name])) {
            return $appConfigs[$type][$name];
        }
    }
    return $default;
}

/**
 * 获取客服QQ
 */
function getConnectQQ()
{
    $qqlist = explode("\n", getAppConfig('qqlist', 'page'));
    foreach ($qqlist as $key => $qq) {
        $qqlist[$key] = preg_replace('/\r|\n/', '', $qq);
        $qqlist[$key] = explode(' ', $qqlist[$key]);
    }
    return $qqlist;
}

function getUserFace($uid, $size)
{
    $userinfo = model('User')->getUserInfo($uid);
    switch ($size) {
        case 'b':
            $userface = $userinfo['avatar_big'];
            break;
        case 'm':
            $userface = $userinfo['avatar_middle'];
            break;
        default:
            $userface = $userinfo['avatar_small'];
            break;
    }
    return $userface;
}

function getUserName($uid)
{
    $uname = model('User')->where(['uid' => $uid])->getField('uname');
    return $uname;
}

function isTeacher($uid, $class)
{
    $info = M('zy_teacher')->where(['uid' => $uid])->count();
    return $info ? $class : null;
}

//获取讲师title
function get_teacher_title($uid)
{
    $info = M('zy_teacher')->where(['uid' => $uid])->find();
    return M('zy_teacher_title_category')->where(['zy_teacher_title_category_id' => $info['title_category']])->getField('title');
}

function getOAuthToken($uid)
{
    return md5($uid . uniqid());
}

function getOAuthTokenSecret()
{
    return md5(time() . uniqid());
}

/**
 * 取得课程或班级的分类名字
 * @param $id
 * @return string
 */
function getCategoryName($id, $isTop = false)
{
    static $names = array();
    if (!isset($names[$id])) {
        $names[$id] = model('VideoCategory')->getCategoryName($id, $isTop);
    }
    return $names[$id];
}

function replaceUrl($content)
{
    //$content = preg_replace_callback('/((?:https?|ftp):\/\/(?:[a-zA-Z0-9][a-zA-Z0-9\-]*)*(?:\/[^\x{2e80}-\x{9fff}\s<\'\"“”‘’,，。]*)?)/u', '_parse_url', $content);
    $content = str_replace('[SITE_URL]', SITE_URL, $content);
    $content = preg_replace_callback('/((?:https?|mailto|ftp):\/\/([^\x{2e80}-\x{9fff}\s<\'\"“”‘’，。}]*)?)/u', '_parse_url', $content);
    return $content;
}

function format($content, $url = false)
{
    $content = stripslashes($content);
    return $content;
}

/**
 * 分析筛选条件
 */
function parse_params_map($param_name = '')
{
    $reg    = '#([a-zA-Z]+)(\d+)#';
    $string = $_GET['squery'];
    preg_match_all($reg, $string, $data);
    $map = array();
    if ($data[1]) {
        foreach ($data[1] as $k => $v) {
            $map[$v] = array_key_exists($v, $map) ? $map[$v] . ',' . $data[2][$k] : $data[2][$k];
        }
    }
    return ($param_name != '' && isset($map[$param_name])) ? $map[$param_name] : $map;
}

/**
 * 显示多级分类
 * $config
 *  type string course|live|exam|wenda
 *  params array ['a','b','c']
 */
function showCatetreeForHtml($data, $config, $id = 'id', $selected_id = 0)
{
    $level   = 0;
    $checked = array_merge(array_keys($data), [$selected_id]);
    foreach ($data as $pid => $menu) {
        // 顶级
        $html .= ($level == 0) ? '<ul class="select-list pb20">' : '<div class="subs"><ul class="sub-course">';
        $p        = $config['params'][$level] ?: $config['params'][0];
        $selected = $selected_id == $pid ? 'class="selected"' : '';
        $html .= '<li ' . $selected . '><a href="/' . $config['type'] . '/' . get_params_url($p . $pid, true) . '">全部</a></li>';

        is_array($menu) && $html .= call_user_func(function () use ($menu, $id, $config, $checked, $p) {
            foreach ($menu as $v) {
                $active = in_array($v[$id], $checked) ? 'class="selected"' : '';
                $html .= '<li ' . $active . '><a href="/' . $config['type'] . '/' . get_params_url($p . $v[$id], true, '', array_diff($config['params'], array($p))) . '">' . $v['title'] . '</a></li>';
            }
            return $html . '</ul>';
        });
        count($config['params']) > 1 && array_shift($config['params']);
        $level++;
    }
    for ($i = 1; $i < $level; $i++) {
        $html .= '</div>';
    }
    return $html;

}

/**
 * 获取筛选条件的参数值
 * @param string $param 参数
 * @param boolean $replace 是否替换参数
 * @return string 筛选条件参数值
 */
function get_params_url($param = '', $replace = false, $change_value = '', $delete_params = array())
{
    $url        = $_GET['squery'];
    $ext_params = $_GET;
    unset($ext_params['app'], $ext_params['mod'], $ext_params['act'], $ext_params['squery']);
    if (!$url) {
        $url = (stripos($param, '.html') !== false) ? $param : $param . '.html';
        return (stripos($url, '?') !== false) ? $url . '&' . http_build_query($ext_params) : $url . '?' . http_build_query($ext_params);
    }
    // 交换值不为空
    if ($change_value != '') {

        // 检测参数是否存在
        preg_match('/([a-zA-Z]+)(\d+)/', $param, $parName);
        if (!check_in_params($parName[1])) {
            $url .= $param;
            $url = (stripos($url, '.html') !== false) ? $url : $url . '.html';
            return (stripos($url, '?') !== false) ? $url . '&' . http_build_query($ext_params) : $url . '?' . http_build_query($ext_params);
        }
        // 参数存在时,替换值
        if (preg_match('/(^|\d)' . $param . '$|(^|\d)' . $param . '[a-zA-Z]/', $url)) {
            // 与参数值一相等
            //$url = preg_replace('/(^|\d)'.$param.'$|(^|\d)'.$param.'([a-zA-Z])/','$1'.$change_value.'$2',$url);
            $url = preg_replace('/(?<![a-zA-Z])' . $param . '/', $change_value, $url, 1);
        } elseif (preg_match('/(^|\d)' . $change_value . '$|(^|\d)' . $change_value . '[a-zA-Z]/', $url)) {
            // 与参数值二相等
            //$url = preg_replace('/(^|\d)'.$change_value.'$|(^|\d)'.$change_value.'([a-zA-Z])/','$1'.$param.'$2',$url);
            $url = preg_replace('/(?<![a-zA-Z])' . $change_value . '/', $param, $url, 1);
        } else {
            // 只是存在参数,值替换
            $url = preg_replace('/(?<![a-zA-Z])' . $parName[1] . '\d+/', $param, $url, 1);
        }

    } else {
        // 不存在交换值,只是执行替换
        if ($replace) {
            preg_match('/([a-zA-Z]+)(\d+)/', $param, $parName);
            $url = preg_replace('/(^|\d)' . $parName[1] . '\d+/', '$1' . $param, $url, 1);
        }
        if (!empty($delete_params)) {
            $par = implode('|', $delete_params);
            $url = preg_replace('/(^|\d)(' . $par . ')\d+/', '$1', $url);
        }
        // 如果参数不存在,拼接参数
        !check_in_params($parName[1]) && $url .= $param;
    }

    $url = (stripos($url, '.html') !== false) ? $url : $url . '.html';
    return (stripos($url, '?') !== false) ? $url . '&' . http_build_query($ext_params) : $url . '?' . http_build_query($ext_params);
}

/**
 * 是否AJAX请求
 * @return bool
 */
function isAjax()
{
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        if ('xmlhttprequest' == strtolower($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            return true;
        }

    }
    if (!empty($_POST[C('VAR_AJAX_SUBMIT')]) || !empty($_GET[C('VAR_AJAX_SUBMIT')])) {
        return true;
    }

    return false;
}

function CheckTaskSwitch()
{
    $taskswitch                 = model('Xdata')->get('task_config:task_switch');
    !$taskswitch && $taskswitch = 1;

    return $taskswitch == 1;
}

/**
 * 检测某个参数是否存在
 */
function check_in_params($param_name = '', $param_value = '', $get_value = false)
{
    $re = explode(',', parse_params_map($param_name));
    if ($get_value === true) {
        return $re;
    }

    if ($param_value !== '') {
        return in_array($param_value, $re);
    }
    return $re;
}

/**
 * 课程章节无限极分类
 * @param array $data 树形结构数据
 * @param string $stable 所操作的数据表
 * @param integer $left 样式偏移
 * @param array $delParam 删除关联信息参数，app、module、method
 * @param integer $level 添加子分类层级，默认为0，则可以添加无限子分类
 * @param integer $times 用于记录递归层级的次数，默认为1，调用函数时，不需要传入值。
 * @param integer $limit 分类限制字数。
 * @return string 树形结构的HTML数据
 */
function showTreeVideoSection($data, $stable, $left, $delParam, $level = 0, $times = 1)
{
    $html = '<ul class="sort">';
    foreach ($data as $val) {
        // 判断是否有符号
        $isFold = empty($val['child']) ? false : true;
        $html .= '<li id="' . $stable . '_' . $val['id'] . '" class="underline" style="padding-left:' . $left . 'px;"><div class="c1">';
        if ($isFold) {
            $html .= '<a href="javascript:;" onclick="admin.foldCategory(' . $val['id'] . ')"><img id="img_' . $val['id'] . '" src="' . __THEME__ . '/images/admin/off.png" /></a>';
        }
        $html .= '<span>' . $val['title'] . '</span></div><div class="c2">';
        if ($level == 0 || $times < $level) {
            $html .= '<a href="javascript:;" onclick="admin.addTreeCategory(' . $val['id'] . ', \'' . $stable . '\',\'' . $val['vid'] . '\', 1);">添加课时</a>&nbsp;-&nbsp;';
        }
        $html .= '<a href="javascript:;" onclick="admin.upTreeCategory(' . $val['id'] . ', \'' . $stable . '\');">编辑</a>&nbsp;-&nbsp;';

        if ($val['video_type'] == 1) {
            $html .= '<a href="javascript:;" onclick="admin.popupProblem(' . $val['id'] . ', \'' . $stable . '\');">视频弹题</a>&nbsp;-&nbsp;';
        }
        if (empty($delParam)) {
            $html .= '<a href="javascript:;" onclick="admin.rmTreeCategory(' . $val['id'] . ', \'' . $stable . '\');">删除</a>';
        } else {
            $html .= '<a href="javascript:;" onclick="admin.rmTreeCategory(' . $val['id'] . ', \'' . $stable . '\', \'' . $delParam['app'] . '\', \'' . $delParam['module'] . '\', \'' . $delParam['method'] . '\');">删除</a>';
        }

        $html .= '</div><div class="c3">';
        $html .= '<a href="javascript:;" onclick="admin.moveTreeCategory(' . $val['id'] . ', \'up\', \'' . $stable . '\')" class="ico_top mr5"></a>';
        $html .= '<a href="javascript:;" onclick="admin.moveTreeCategory(' . $val['id'] . ', \'down\', \'' . $stable . '\')" class="ico_btm"></a>';

        $html .= '</div><div class="c3">';
        $html .= '<span>' . $val['v_title'] . '</span>';
        $html .= '</div></li>';

        if (!empty($val['child'])) {
            $html .= '<li id="sub_' . $val['id'] . '" style="display:list-item;">';
            $html .= showTreeVideoSection($val['child'], $stable, $left + 15, $delParam, $level, $times + 1);
            $html .= '</li>';
        }
    }
    $html .= '</ul>';

    return $html;
}

/**
 * 检查一个用户VIP的类型
 * @param $uid 要查询的用户ID
 * @return integer 返回VIP状态，0不是，1月费，2年费
 */
function vipUserType($uid)
{
    static $vips = array();
    if (!isset($vips[$uid])) {
        $vips[$uid] = intval(D('ZyLearnc', 'classroom')->getVip($uid));
    }
    return $vips[$uid];
}

/**
 * 根据课程ID获取名称
 */
function getVideoNameForID($vid)
{
    if ($vid) {
        $course_title = D('ZyVideo', 'course')->where(array('id' => $vid))->getField('video_title');
    }
    return $course_title;
}

/**
 * 锁定表单
 *
 * @param int $life_time 表单锁的有效时间(秒). 如果有效时间内未解锁, 表单锁自动失效.
 * @return boolean 成功锁定时返回true, 表单锁已存在时返回false
 */
function lockSubmit($life_time = null)
{
    if (isset($_SESSION['LOCK_SUBMIT_TIME']) && intval($_SESSION['LOCK_SUBMIT_TIME']) > time()) {
        return false;
    } else {
        $life_time                    = $life_time ? $life_time : 5;
        $_SESSION['LOCK_SUBMIT_TIME'] = time() + intval($life_time);
        return true;
    }
}

/**
 * 检查表单是否已锁定
 *
 * @return boolean 表单已锁定时返回true, 否则返回false
 */
function isSubmitLocked()
{
    return isset($_SESSION['LOCK_SUBMIT_TIME']) && intval($_SESSION['LOCK_SUBMIT_TIME']) > time();
}

/**
 * 表单解锁
 *
 * @return void
 */
function unlockSubmit()
{
    unset($_SESSION['LOCK_SUBMIT_TIME']);
}

/****
 * 微吼直播加密sign
 * 本示例代码是webinar_start_url接口的sign计算。
 * 其他接口所签参数依据该接口专有参数确定。
 */
function createSignQueryString($params)
{
    $secret_key = model('Xdata')->get('live_AdminConfig:whConfig')['secretKey'];

    ksort($params);

    array_walk($params, function (&$value, $key) {
        $value = $key . $value;
    });

    // 拼接,在首尾各加上$secret_key,计算MD5值
    $sign = md5($secret_key . implode('', $params) . $secret_key);

    return $sign;
}

/**
 * 话题替换 [格式化微博专用]
 * @param array $data
 * @return string
 */
function _parse_theme($data)
{
    //如果话题被锁定，则不带链接
    if (!model('FeedTopic')->where(array('name' => $data[1]))->getField('lock')) {
        return "<a href=" . U('news/Topic/index', array('k' => urlencode($data[1]))) . ">" . $data[0] . "</a>";
    } else {
        return $data[0];
    }
}

/**
 * 表情替换 [格式化微博与格式化评论专用]
 * @param array $data
 */
function _parse_expression($data)
{
    if (preg_match("/#.+#/i", $data[0])) {
        return $data[0];
    }
    $allexpression = model('Expression')->getAllExpression();
    $info          = $allexpression[$data[0]];
    if ($info) {
        return preg_replace("/\[.+?\]/i", "<img src='" . __THEME__ . "/images/expression/miniblog/" . $info['filename'] . "' />", $data[0]);
    } else {
        return $data[0];
    }
}

/**
 * 敏感词过滤
 */
function filter_keyword($html)
{
    static $audit    = null;
    static $auditSet = null;
    if ($audit == null) {
        //第一次
        $audit    = model('Xdata')->get('keywordConfig');
        $audit    = explode(',', $audit);
        $auditSet = model('Xdata')->get('keyword_replaceConfig');
        $open     = model('Xdata')->get('keyword_openConfig');
    }
    // 不需要替换
    if (empty($audit) || $open == '0') {
        return $html;
    }
    return str_replace($audit, $auditSet, $html);
}

function page404($message = '')
{
    echo fetch(THEME_PATH . '/page404.html', ['message' => $message], 'utf-8', 'text/html', true);
    exit;
}

/**
 * 获取跑马灯信息
 */
function getMarquee()
{
    $marquee            = model('Xdata')->get('admin_Config:marquee');
    $uname              = $marquee['is_uname'] ? getUserName($_SESSION['mid']) : '';
    $domain             = $marquee['is_domain'] ? SITE_DOMAIN : '';
    $marquee['content'] = $marquee['content'] . " " . $uname . " " . $domain;
    $marquee['times']   = intval($marquee['times'] * 1000);
    $marquee['show']    = intval($marquee['show'] * 1000);
    return $marquee;
}

/**
 * 生成短字符
 */
function shortStr($str)
{
    $code = floatval(sprintf('%u', crc32($str)));
    $sstr = '';
    while($code){
        $mod = fmod($code, 62);
        if($mod>9 && $mod<=35){
            $mod = chr($mod + 55);
        }elseif($mod>35){
            $mod = chr($mod + 61);
        }
        $sstr .= $mod;
        $code = floor($code/62);
    }
    return $sstr;
}

/**
 * sql条件添加前缀
 * @param string $param 参数
 * @param boolean $replace 是否替换参数
 * @return string 筛选条件参数值
 */
function addMapPrefix($map, $pre)
{
    $new = [];
    foreach ($map as $k => $v) {
        if($k != '_string'){
            $new[$pre.'.'.$k] = $v;
        }else{
            $new[$k] = $v;
        }
    }
    return $new;
}

/**
 * 向数组递归添加第一个元素
 */
function arrayUnshiftRecursion($array, $var = ['id'=>'0', 'title'=>'请选择'])
{
    $new_array = [];
    if(is_array($array)){
        foreach ($array as $key => $val) {
            $new_val = $val;
            if($val['child']){
                array_unshift($new_val['child'], $var);
                $new_val['child'] = arrayUnshiftRecursion($new_val['child']);
            }
            $new_array[$key] = $new_val;
        }
    }
    return $new_array;
}

/**
 * 递归array_values
 */
function arrayValuesRecursion($array)
{
    $array = array_values($array);
    foreach ($array as $k => &$v) {
        // unset($v['level']);
        if(is_array($v['sub'])){
            $a = arrayValuesRecursion($v['sub']);
            $array[$k]['sub'] = $a;
        // }else{
        //     unset($v['sub']);
        }
        unset($v);
    }
    return $array;

    // 示例
    // $asdf = model('area')->getNetworkList();
    // $asdf = arrayValuesRecursion($asdf);
    // // dump($asdf[0]['sub'][0]);
    // file_put_contents('./aa.js', json_encode(array_values($asdf),JSON_UNESCAPED_UNICODE));

}