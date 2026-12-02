<?php
namespace Eduline;

use Eduline\ThinkCore;

/**
 * ThinkPHP系统基类
 * @author    liu21st <liu21st@gmail.com>
 * @version   $Id$
 */
class Think extends ThinkCore
{
    // 类映射
    private static $_instance = array();

    /**
     * 自动变量设置
     * @access public
     * @param $name 属性名称
     * @param $value  属性值
     */
    public function __set($name, $value)
    {
        if (property_exists($this, $name)) {
            $this->$name = $value;
        }

    }

    /**
     * 自动变量获取
     * @access public
     * @param $name 属性名称
     * @return mixed
     */
    public function __get($name)
    {
        return isset($this->$name) ? $this->$name : null;
    }

    public static function start()
    {
        App::run();
    }

    /**
     * 取得对象实例 支持调用类的静态方法
     * @param string $class 对象类名
     * @param string $method 类的静态方法名
     * @return object
     */
    public static function instance($class, $method = '')
    {
        $identify = $class . $method;
        if (!isset(self::$_instance[$identify])) {
            if (class_exists($class)) {
                $o = new $class();
                if (!empty($method) && method_exists($o, $method)) {
                    self::$_instance[$identify] = call_user_func_array(array(&$o, $method));
                } else {
                    self::$_instance[$identify] = $o;
                }

            } else {
                halt('找不到该类 = ' . $class . ' = ' . $method);
            }

        }
        return self::$_instance[$identify];
    }

    /**
     * 绑定API参数信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-03-07
     * @return   [type]                                [description]
     */
    public static function bindApi()
    {
        // S('api_info', null);
         // 检测接口状况
        $request = Request::instance();
        $apiList = model('Api')->loadApiList();
        $service_name = $request->param('service_name');
        $info = isset($apiList[$service_name]) ?$apiList[$service_name] : [];

        // 解析接口名称
        @list($_REQUEST['app'], $_REQUEST['mod'], $_REQUEST['act']) = explode('/', $info['service_route']);
    }

}
