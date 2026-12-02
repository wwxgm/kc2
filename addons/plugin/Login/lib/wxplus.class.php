<?php

namespace Plugin\Login\lib;

/**
 * 微信app第三方登录
 */
class wxplus
{
    private $wx_config;
    private $is_weixin = 0;

    //https://api.weixin.qq.com/sns/oauth2/access_token?appid=APPID&secret=SECRET&code=CODE&grant_type=authorization_code
    private $url = 'https://api.weixin.qq.com/sns/oauth2/access_token';

    /**
     * 初始化方法
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-22
     */
    public function __construct()
    {
        // 检测是否微信浏览器
        if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false) {
            $this->is_weixin = 1;
            // 获取公众号配置
            $this->wx_config = model('Xdata')->get('admin_Config:weixin');
        } else {
            // 获取开放平台配置
            $config = model('Xdata')->lget('login');
            $this->wx_config = [
                'app_id' => $config['wx_app_id'],
                'secret' => $config['wx_app_secret']
            ];
        }

        $this->wx_config = [
            'app_id' => 'wx8c0ce766178b08cc',
            'secret' => 'dd8c0e2708a2a4076861d2e7ddb47391'
        ];

    }

    /**
     * 获取登录授权跳转地址
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-22
     * @param  string $callback [description]
     * @return [type] [description]
     */
    public function getUrl($callback = '')
    {

    }

    /**
     * 验证微信用户授权
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-22
     * @return [type] [description]
     */
    public function checkUser()
    {
        return true;
    }

    /**
     * 返回用户信息
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-22
     * @return [type] [description]
     */
    public function userInfo()
    {
        if (session('wxplus_user')) {
            //return session('wxplus_user');
        }

        $ch = curl_init();
        //https://api.weixin.qq.com/sns/oauth2/access_token?appid=APPID&secret=SECRET&code=CODE&grant_type=authorization_code
        $param = [
            'appid' => $this->wx_config['app_id'],
            'secret' => $this->wx_config['secret'],
            'code' => (string)$_GET['code'],
            'grant_type' => 'authorization_code'
        ];
        curl_setopt($ch, CURLOPT_URL, $this->url . '?' . http_build_query($param));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $info = curl_exec($ch);
        curl_close($ch);
        $userInfo = json_decode($info, true);

        $user = [];
        $user['id'] = $userInfo['unionid'];
        $user['uname'] = $userInfo['openid'];
        session('wxplus_user', $user);
        return $user;
    }
}
