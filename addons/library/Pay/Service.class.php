<?php
namespace Library\Pay;

use Library\Pay\interfaces\PayInterface;

class Service
{
    protected static $serviceNames = [
        'wxpay'  => 'Wx',
        'alipay' => 'Ali',
    ];
    /**
     * 储存当前服务接口
     * @var null
     */
    protected static $service = null;

    /**
     * 初始化实例
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    string     $service_type 类型
     * @param    string     $service_name 服务商名称
     */
    protected static function _initService($service_type, $service_name,$from ='web')
    {
        if (!self::isService() && array_key_exists($service_name, self::$serviceNames)) {
            $service_class = 'Library\\Pay\\services\\' . strtolower($service_type) . '\\' . ucfirst(self::$serviceNames[$service_name]) . 'pay';
            if (class_exists($service_class)) {
                $service = new $service_class();
                // 调用短信初始化方法
                $service->init($from);
                self::$service = $service;
            } else {
                self::$service = null;
            }
        }

    }

    /**
     * 检测当前接口服务类是否可用
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @return   boolean                        [description]
     */
    public static function isService()
    {
        return self::$service instanceof PayInterface;
    }

    /**
     * 获取服务
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-17
     * @param    string     $service_type 类型
     * @param    string     $service_name 服务商名称
     * @return
     */
    public static function getService($service_type, $service_name,$from = 'web')
    {
        if (!self::isService()) {
            self::_initService($service_type, $service_name,$from);
        }

        return self::$service;
    }

    /**
     * 提交请求
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-17
     * @param    array      $post_data    提交数据
     * @param    string     $service_type 类型
     * @param    string     $service_name 服务商名称
     * @param    string     $from         来源,可选'web':使用公众平台商户,'app':使用APP商户
     * @return   boolean|response object
     */
    public static function send($post_data, $service_type, $service_name,$from = 'web')
    {
        if (!$service_type || !$service_name) {
            return false;
        }

        try {
            $service = self::getService($service_type, $service_name,$from);
            return $service->pay($post_data);
        } catch (\Exception $e) {
            return false;
        }
    }
}
