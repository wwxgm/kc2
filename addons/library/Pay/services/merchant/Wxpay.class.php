<?php
namespace Library\Pay\services\merchant;

use EasyWeChat\Foundation\Application;
use Library\Pay\resolver\PayResolver;

/**
 * 阿里云短信服务
 */
class Wxpay extends PayResolver
{
    private $app;
    private $request;
    /**
     * 初始化配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @return   [type]                         [description]
     */
    public function init($from = 'web')
    {
        // 初始化配置
        $this->app     = new Application($this->getWxpayConfig($from));
        $this->request = $this->app->merchant_pay;
    }
    /**
     * 发送接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    [type]                         $phoneNumbers [description]
     * @param    string                         $code         [description]
     * @param    [type]                         $config       [description]
     * @return   [type]                                       [description]
     */
    public function pay(array $post_data)
    {
        // $wx_config = model('Xdata')->get('admin_Config:weixin');

        // 获取转账测试开关
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if ($tpay_switch['swn_switch']) {
            $post_data['amount'] = 30; //单位为分
        }
        $post_data['spbill_create_ip'] = get_client_ip();
        try {
            $result = $this->request->send($post_data);
            $result = $result->toArray();
            if ($result['result_code'] == 'SUCCESS') {
                return $result;
            }

        } catch (\Exception $e) {
        }

        return false;
    }

    /**
     * 获取微信支付配置
     */
    private function getWxpayConfig($from)
    {
        $pageKeyData = model('Xdata')->get('admin_Config:wxpay');

        // 非web类型,使用APP商户信息
        if ($from == 'app') {
            $pageKeyData['apiclient_cert'] = array_filter(explode('|', $pageKeyData['apiclient_cert_ids']))[1];
            $pageKeyData['apiclient_key']  = array_filter(explode('|', $pageKeyData['apiclient_key_ids']))[1];
            $apiclient_cert                = model('Attach')->getFilePath($pageKeyData['apiclient_cert']);
            $apiclient_key                 = model('Attach')->getFilePath($pageKeyData['apiclient_key']);

            $options = [
                'app_id'  => "{$pageKeyData['APPID']}",
                // ...
                // payment
                'payment' => [
                    'merchant_id' => $pageKeyData['MCHID'], //商户号
                    'key'         => $pageKeyData['KEY'], //md5加密key
                    'cert_path'   => $apiclient_cert, // 私钥: 绝对路径！！！！
                    'key_path'    => $apiclient_key, // 公钥: 绝对路径！！！！
                ],
            ];
        } else {
            $pageKeyData['mp_apiclient_cert'] = array_filter(explode('|', $pageKeyData['mp_apiclient_cert_ids']))[1];
            $pageKeyData['mp_apiclient_key']  = array_filter(explode('|', $pageKeyData['mp_apiclient_key_ids']))[1];
            $mp_apiclient_cert                = model('Attach')->getFilePath($pageKeyData['mp_apiclient_cert']);
            $mp_apiclient_key                 = model('Attach')->getFilePath($pageKeyData['mp_apiclient_key']);
            $options                          = [
                'app_id'  => "{$pageKeyData['mp_appid']}",
                // ...
                // payment
                'payment' => [
                    'merchant_id' => $pageKeyData['mp_mchid'], //商户号
                    'key'         => $pageKeyData['mp_api_key'], //md5加密key
                    'cert_path'   => $mp_apiclient_cert, // 私钥: 绝对路径！！！！
                    'key_path'    => $mp_apiclient_key, // 公钥: 绝对路径！！！！
                ],
            ];
        }
        
        return $options;
    }

}
