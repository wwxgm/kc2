<?php
namespace Library\Pay\services\merchant;

use Eduline\ThirdService;
use Library\Pay\resolver\PayResolver;

/**
 * 阿里云短信服务
 */
class Alipay extends PayResolver
{
    private $aop;
    private $request;
    /**
     * 初始化配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @return   [type]                         [description]
     */
    public function init()
    {
        // 初始化配置
        $this->setConfig('sign_type', strtoupper('RSA2'));
        $conf = unserialize(M('system_data')->where("`list`='admin_Config' AND `key`='alipay'")->getField('value'));
        $this->setConfig([
            'app_id'              => $conf['app_id'],
            'private_key_path'    => $conf['private_key'],
            'ali_public_key_path' => $conf['public_key'],
        ]);
        //初始化类
        $thirdService = new \Eduline\ThirdService();
        $thirdService->setPath('pay/alipay');
        $thirdService->import('AopClient', ['request.AlipayFundTransToaccountTransferRequest']);
        $aop                     = new \AopClient();
        $aop->appId              = $this->getConfig('app_id');
        $aop->rsaPrivateKey      = $this->getConfig('private_key_path');
        $aop->format             = "json";
        $aop->charset            = "UTF-8";
        $aop->apiVersion         = '1.0';
        $aop->signType           = $this->getConfig('sign_type', strtoupper('RSA2'));
        $aop->alipayrsaPublicKey = $this->getConfig('ali_public_key_path');
        $this->aop               = $aop;
        $this->request           = new \AlipayFundTransToaccountTransferRequest();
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
        // 获取转账测试开关
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if ($tpay_switch['swn_switch']) {
            $post_data['amount'] = '0.1'; //(string)测试转账金额
        }
        try {
            $post_data['subject'] = mStr($post_data['subject'], 20); //防止参数过长
            $post_data['body']    = mStr($post_data['body'], 20); //防止参数过长

            $this->request->setBizContent(json_encode($post_data));
            $result = $this->aop->execute($this->request);
            // 获取返回状态
            $responseNode = 'alipay_fund_trans_toaccount_transfer_response';
            $resultCode   = $result->$responseNode->code;

            if (!empty($resultCode) && $resultCode == 10000) {
                return $result->$responseNode;
            }

        } catch (\Exception $e) {
        }

        return false;
    }

}
