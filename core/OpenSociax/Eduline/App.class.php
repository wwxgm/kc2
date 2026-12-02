<?php
namespace Eduline;

use Eduline\Addons;
use Eduline\Request;
use Library\Mcrypt\McryptECB;
use Eduline\AppCore;

/**
 * ThinkSNS App基类
 * @author  liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.0
 */
class App extends AppCore
{
    /**
     * 运行控制器
     * @access public
     * @return void
     */
    public static function run()
    {
        set_error_handler(["Eduline\\App", "appError"]);
        set_exception_handler(["Eduline\\Appcore", "appException"]);

        if (!session_id()) {
            session_start();
        }

        date_default_timezone_set("PRC");
        //检查服务器是否开启了zlib拓展
        if (C('GZIP_OPEN') && extension_loaded('zlib') && function_exists('ob_gzhandler')) {
            ob_end_clean();
            ob_start('ob_gzhandler');
        }
        parent::run();
        //输出buffer中的内容，即压缩后的css文件
        if (C('GZIP_OPEN') && extension_loaded('zlib') && function_exists('ob_gzhandler')) {
            ob_end_flush();
        }

        if (C('LOG_RECORD')) {
            Log::save();
        }

        return;
    }

    /**
     * 执行App控制器
     * @access public
     * @return void
     */
    public static function execApp()
    {
        //防止CSRF，排出支付异步通知
        if (MODULE_NAME != 'Qiniu' && (APP_NAME != 'basic' && MODULE_NAME != 'Thirdparty')) {
            preg_match('/http(s)?:\/\/(.*)\.(.*\..*)/', SITE_URL, $matchs);
            if (strtoupper($_SERVER['REQUEST_METHOD']) == 'POST' && IS_CHILDS_HOST === 0 && stripos($_SERVER['HTTP_REFERER'], '.' . $matchs[3]) === false && $_SERVER['HTTP_USER_AGENT'] !== 'Shockwave Flash') {
                die('illegal request.');
            }
        }

        // 加载所有插件
        if (C('APP_PLUGIN_ON')) {
            Addons::loadAllValidAddons();
        }
        $module = strtolower(APP_NAME) == 'public' ? 'basic' : strtolower(APP_NAME);
        //创建Action控制器实例
        $className = 'App\\' . $module . '\\Lib\\Action\\' . MODULE_NAME . 'Action';

        if (!class_exists($className)) {

            $className = 'EmptyAction';

            if (!class_exists($className)) {
                throw_exception("控制器不存在 " . MODULE_NAME);
            }
        }

        $module = new $className();

        //异常处理
        if (!$module) {
            // 模块不存在 抛出异常
            throw_exception("控制器不存在 " . MODULE_NAME);
        }

        //获取当前操作名
        $action = ACTION_NAME;

        //执行当前操作
        call_user_func(array(&$module, $action));

        //执行计划任务
        //model('Schedule')->run();
        return;
    }

    /**
     * 执行Api控制器
     * @access public
     * @return void
     */
    public static function execApi()
    {
        // 注册捕获异常
        !C('API_DEBUG') && register_shutdown_function('Eduline\App::apifatalError');

        // 构建Api控制器
        $classNamespace = 'App\\' . APP_NAME . '\\Lib\\Service\\' . MODULE_NAME . 'Service';
        $responseData   = [
            'data'      => [
                'data' => [
                    'error_code' => 500,
                ],
                'code' => 0,
                'msg'  => '服务器错误,请稍后重试',
            ],
            'http_code' => 500,
        ];

        $request = Request::instance();

        $apiList      = model('Api')->loadApiList();
        $service_name = $request->param('service_name');
        $info         = isset($apiList[$service_name]) ? $apiList[$service_name] : [];
        //$info = S('api_info');
        // 是否存在
        if (!$info || !class_exists($classNamespace)) {
            $responseData = Service::error404();
        } elseif (strtoupper($info['method']) != 'ANY' && $request->method() != strtoupper($info['method'])) {
            $responseData['data']['data']['error_code'] = 401;
            $responseData['data']['msg']                = '接口请求方式不正确,请使用【' . strtoupper($info['method']) . '】请求';
            $responseData['http_code']                  = 401;
        } elseif ($info['status'] != '1') {
            $responseData['data']['data']['error_code'] = 403;
            $responseData['http_code']                  = 403;
            switch ($info['status']) {
                case '0':
                    $responseData['data']['msg'] = '接口已废弃';
                    break;
                case '2':
                    $responseData['data']['msg'] = '接口维护中';
                    break;
                case '3':
                    $responseData['data']['msg'] = '接口已暂停使用';
                    break;
            }
        } else {
            $module = new $classNamespace();
            $action = ACTION_NAME;
            if (is_callable([$module, $action])) {
                $responseData = $module->$action();
            } else {
                $responseData = Service::error404();
            }
        }
        if ($responseData['http_code'] < 400 && (isset($responseData['data']['data']) && (!isset($responseData['encrypt']) || $responseData['encrypt'] == true))) {
            $responseData['data']['data'] = McryptECB::encrypt(json_encode($responseData['data']['data']));
        }
        $format = (isset($_REQUEST['format']) && in_array(strtolower($_REQUEST['format']), ['xml', 'json', 'jsonp'])) ? $_REQUEST['format'] : 'json';
        Response::create($responseData['data'], $format)->code($responseData['http_code'])->send();

    }

    /**
     * 执行Widget控制器
     * @access public
     * @return void
     */
    public static function execWidget()
    {

        //防止CSRF
        if (strtoupper($_SERVER['REQUEST_METHOD']) == 'POST' && IS_CHILDS_HOST === 0 && stripos($_SERVER['HTTP_REFERER'], SITE_URL) !== 0 && $_SERVER['HTTP_USER_AGENT'] !== 'Shockwave Flash') {
            die('illegal request.');
        }

        $classNamespace = 'Widget\\' . MODULE_NAME . 'Widget\\' . MODULE_NAME . 'Widget';
        // 加载公共widget
        if (class_exists($classNamespace)) {
            $module = new $classNamespace();
        } else {
            // 加载应用内的widget
            // $classNamespace = 'App\\'.APP_NAME.'\\Lib\Widget\\'.MODULE_NAME.'Widget\\'.MODULE_NAME.'Widget';
            // if (class_exists($classNamespace)) {
            //     $module = new $classNamespace();
            // }
        }

        //异常处理
        if (!$module) {
            // 模块不存在 抛出异常
            throw_exception('widget不存在：' . MODULE_NAME);
        }

        //获取当前操作名
        $action = ACTION_NAME;
        //执行当前操作
        if ($rs = call_user_func(array(&$module, $action))) {
            echo $rs;
        }
        return;
    }

    public static function execPlugin(){}

    /**
     * app异常处理
     * @access public
     * @return void
     */
    public static function appException($e)
    {

        $msg = 'system_error:' . $e->__toString();
        throw_exception($msg);
    }

    /**
     * 自定义错误处理
     * @access public
     * @param int $errno 错误类型
     * @param string $errstr 错误信息
     * @param string $errfile 错误文件
     * @param int $errline 错误行数
     * @return void
     */
    public static function appError($errno, $errstr, $errfile, $errline)
    {
        switch ($errno) {
            case E_ERROR:
            case E_USER_ERROR:
                $errorStr = "[$errno] $errstr " . basename($errfile) . " 第 $errline 行.";
                //if(C('LOG_RECORD')) Log::write($errorStr,Log::ERR);
                echo $errorStr;
                break;
            case E_STRICT:
            case E_USER_WARNING:
            case E_USER_NOTICE:
            default:
                $errorStr = "[$errno] $errstr " . basename($errfile) . " 第 $errline 行.";
                //Log::record($errorStr,Log::NOTICE);
                break;
        }
    }

    /**
     * 自定义捕获API致命级别错误
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-04-17
     * @return   [type]                         [description]
     */
    public static function apifatalError()
    {
        if ($e = error_get_last()) {
            $responseData = [];
            switch ($e['type']) {
                case E_ERROR:
                case E_PARSE:
                case E_CORE_ERROR:
                case E_COMPILE_ERROR:
                case E_USER_ERROR:
                    ob_end_clean();
                    $responseData = [
                        'data' => ['error_code' => 500],
                        'code' => 0,
                        'msg'  => '服务器错误,请稍后重试',
                    ];
                    $format = (isset($_REQUEST['format']) && in_array($_REQUEST['format'], ['xml', 'json', 'jsonp'])) ? $_REQUEST['format'] : 'json';
                    Response::create($responseData, $format)->code(500)->send();
                    break;
            }
        }
    }

}; //类定义结束
