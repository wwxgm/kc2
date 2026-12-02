<?php
namespace Library\Pay\interfaces;

/**
 * 短信接口类
 */
interface PayInterface
{
    /**
     * 初始化方法 用于初始化配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-14
     * @return   [type]                         [description]
     */
    public function init();
    public function pay(array $post_data);
}
