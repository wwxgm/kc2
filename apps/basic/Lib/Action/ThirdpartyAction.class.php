<?php
namespace App\basic\Lib\Action;

use EasyWeChat\Foundation\Application;
use Eduline\Action;
use Eduline\Response;

/**
 * 第三方POST回调控制器
 * @author liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.0
 */
class ThirdpartyAction extends Action
{

    //阿里支付回调-课程（点、直、套餐、线下）
    public function alinu()
    {
        return A('PayVideo', 'course')->alinu();
    }

    //微信支付回调-课程（点、直、套餐、线下）
    public function wxpaySuccess()
    {
        return A('PayVideo', 'course')->wxpaySuccess();
    }

    /**
     * 微信支付APP回调-课程（点、直、套餐、线下）
     * app与网站支付调用的密钥等参数不一样
     * 分开写用于区别
     * @return mixed
     */
    public function appWxpaySuccess()
    {
        return A('PayVideo', 'course')->appWxpaySuccess();
    }

    /**
     * 微信支付小程序回调-课程
     * @return mixed
     */
    public function xcxWxpaySuccess()
    {
        return A('PayVideo', 'course')->xcxWxpaySuccess();
    }

    //微吼链接加密回调
    public function authWhLiveKey()
    {
        return A('Index', 'live')->authWhLiveKey();
    }

    //阿里支付回调-会员、余额充值
    public function alinu_()
    {
        return A('Pay', 'classroom')->alinu();
    }

    //微信支付回调-会员、余额充值
    public function wxpaySuccess_()
    {
        return A('Pay', 'classroom')->wxpaySuccess();
    }

    /**
     * 微信支付APP回调-会员、余额充值
     * app与网站支付调用的密钥等参数不一样
     * 分开写用于区别
     * @return mixed
     */
    public function appWxpaySuccess_()
    {
        return A('Pay', 'classroom')->appWxpaySuccess();
    }

    /**
     * 微信消息验证接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-10
     * @return   [type]                         [description]
     */
    public function wxValid()
    {

        $config  = model('Xdata')->get('admin_Config:weixin');
        $options = [
            'debug'  => false,
            'app_id' => $config['app_id'],
            'secret' => $config['secret'],
            'token'  => $config['token'],
        ];
        // 安全模式
        if ($config['aes_key']) {
            $options['aes_key'] = $config['aes_key'];
        }

        $app = new Application($options);

        $app->server->setMessageHandler(function ($message) use ($app) {
            return model('WxMessage')->setApp($app)->setMessage($message)->haddle();

        });

        $response = $app->server->serve();

        // 将响应输出
        $response->send();
        exit;
    }

    /**
     * 获取微信授权URL
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-21
     * @return   [type]                         [description]
     */
    public function getWxAuthQrcode()
    {
        $this->assign('url', U('basic/Thirdparty/wxmpLogin', ['params_str' => jiami(json_encode(['uid' => $this->mid]))]));
        $html     = $this->fetch('wxauth');
        $data     = ['status' => 1, 'data' => ['html' => $html]];
        $response = Response::create($data, 'json')->code(200);
        $response->send();
    }

    /**
     * 引导用户前往微信公众号登陆
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-20
     * @return   [type]                         [description]
     */
    public function wxmpLogin()
    {
        $config   = model('Xdata')->get('admin_Config:weixin');
        $callback = isset($_GET['callback']) ? urldecode($_GET['callback']) : U('basic/Thirdparty/wxmpCallback', ['params_str' => $_GET['params_str']]);
        $options  = [
            'app_id' => $config['app_id'],
            'secret' => $config['secret'],
            'oauth'  => [
                'scopes'   => ['snsapi_userinfo'],
                'callback' => $callback,
            ],
        ];
        $app   = new Application($options);
        $oauth = $app->oauth;
        return $oauth->redirect()->send();
    }

    /**
     * 微信公众号回调
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-20
     * @return   [type]                         [description]
     */
    public function wxmpCallback()
    {
        $config  = model('Xdata')->get('admin_Config:weixin');
        $options = [
            'app_id' => $config['app_id'],
            'secret' => $config['secret'],
        ];
        $app      = new Application($options);
        $user     = $app->oauth->user();
        $userInfo = $user->toArray();
        $params   = json_decode(jiemi($_GET['params_str']), true);
        $cache    = model('Cache');
        $cache->set('weixin_mpuser_' . $params['uid'], $userInfo);
        $jsconfig = $app->js->config(['closeWindow']);
        $this->assign('wxconfig', $jsconfig);
        $this->display('wxmp_callback');
    }

    /**
     * 获取微信公众号用户信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-20
     * @return   [type]                         [description]
     */
    public function getWxmpUserInfo()
    {
        $uid   = $_GET['uid'];
        $key   = 'weixin_mpuser_' . $uid;
        $cache = model('Cache');

        $user  = [];
        $sleep = 0;
        // while ($sleep < 10) {
        $user = $cache->get($key);
        //     if ($user) {
        //         break;
        //     }
        //     sleep(1);
        //     $sleep += 1;
        // }
        if ($user) {
            $data = [
                'status' => 1,
                'data'   => [
                    'nickname' => $user['nickname'],
                    'avatar'   => $user['avatar'],
                ],
            ];
            // 将数据存入session
            session('weixin_mpuser', $user);
            $cache->rm($key);
        } else {
            $data = ['status' => 0];
        }

        $response = Response::create($data, 'json')->code(200);
        $response->send();
    }
}
