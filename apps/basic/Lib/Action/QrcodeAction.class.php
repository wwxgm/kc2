<?php
namespace App\basic\Lib\Action;

/**
 * 二维码管理控制器
 */
class QrcodeAction
{

    /**
     * 显示二维码
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-26
     * @return   [type]                         [description]
     */
    public function index()
    {
        $_config = [
            'content'  => '',
            'size'     => 4,
            'print'    => true,
            'logo'     => false,
            'savefile' => false,
            'level'    => 'L',
            'margin'   => 4,
        ];

        $config  = isset($_GET['config']) ? (array) $_GET['config'] : [];
        $config  = array_merge($_config, $config);
        $content = $config['content'] ? urldecode($config['content']): '';
        unset($config['content']);
        return qrcode($content, $config);
    }
}
