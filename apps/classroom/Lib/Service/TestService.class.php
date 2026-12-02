<?php
namespace App\classroom\Lib\Service;

use Eduline\Service;

/**
 * 测试控制器
 */
class TestService extends Service
{
    /**
     * 加密测试
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-04-17
     * @return   [type]                         [description]
     */
    public function encrypt()
    {
        if ($_GET['data']) {
            $data = json_decode($_GET['data'], true);
        } else {
            $data = ['time' => time()];
        }

        return $this->parseToData($data, 1, '加密数据请求成功', 200);
    }

    /**
     * 加密请求
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-04-17
     * @return   [type]                         [description]
     */
    public function decrypt()
    {
        return $this->parseToData($this->decrypt_data, 1, '服务器收到的数据', 200);
    }
}
