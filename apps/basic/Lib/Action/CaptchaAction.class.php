<?php
namespace App\basic\Lib\Action;

/**
 * 验证码管理控制器
 */
class CaptchaAction
{

	/**
	 * 显示验证码
	 * @Author   Martinsun<syh@sunyonghong.com>
	 * @DateTime 2018-05-26
	 * @return   [type]                         [description]
	 */
    public function index()
    {
        $id        = isset($_GET['id']) ? $_GET['id'] : '';
        $_config   = (array) C('CAPTCHA');
        $config    = isset($_GET['config']) ? (array) $_GET['config'] : [];
        $config = array_merge($_config, $config);
        return captcha($id, $config);
    }
}
