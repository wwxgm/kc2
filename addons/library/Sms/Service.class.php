<?php
namespace Library\Sms;

use Library\Sms\interfaces\SmsInterface;
use \Exception;

/**
 * 短信服务入口
 */
class Service
{
    protected static $serviceNames = [
        '0' => 'Yunxin', // 云信SMS
        '1' => 'Aliyun', // 阿里云SMS
        '2' => 'Huawei', // 华为SMS
        '3' => 'Zzhl', // 至臻SMS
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
     */
    protected static function _initService()
    {
        if (!self::isService()) {
            // 获取短信服务商
            $sms           = model('Xdata')->get('admin_Config:sms');
            $service_name  = self::$serviceNames[$sms['sms_option']];
            $service_class = 'Library\\Sms\\services\\' . ucfirst($service_name) . 'Sms';
            if (class_exists($service_class)) {
                $service = new $service_class();
                // 调用短信初始化方法
                $service->initSms();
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
        return self::$service instanceof SmsInterface;
    }

    /**
     * 静态调用方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    string $method 静态调用方法
     * @param    array  $args 调用参数数组
     * @return boolean|\Exception
     */
    public static function __callStatic($method, $args)
    {
        self::_initService();
        if (self::isService() === true) {
            return call_user_func_array([self::$service, $method], $args);
        }

        throw new Exception('调用的接口[' . $method . ']方法不存在');
    }
}
