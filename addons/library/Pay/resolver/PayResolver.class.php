<?php
namespace Library\Pay\resolver;

use Library\Pay\interfaces\PayInterface;

/**
 * 短信接口类
 */
abstract class PayResolver implements PayInterface
{
    /**
     * 配置信息
     * @var array
     */
    protected $config = [];

    /**
     * 获取配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    string $name 配置名称
     * @param    any $default 默认值
     * @return   string|null
     */
    public function getConfig($name = null,$default = null)
    {
        if ($name !== null) {
            return isset($this->config[$name]) ? $this->config[$name] : $default;
        }

        return $this->config;
    }

    /**
     * 设置配置信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    string|array  $name  配置名称或数组批量配置
     */
    public function setConfig($name, $value = null)
    {
        if (is_array($name)) {
            $this->config = array_merge($this->config, $name);
        } else {
            $this->config[$name] = $value;
        }
    }
}
