<?php
namespace Library\Sms\services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7;
use Library\Sms\resolver\SmsResolver;

class HuaweiSms extends SmsResolver
{
    protected $api_url = '';
    protected $sender  = '';
    /**
     * 初始化配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @return   [type]                         [description]
     */
    public function initSms()
    {
        $this->config  = model('Xdata')->get('admin_Config:huaweisms');
        $this->api_url = $this->getConfig('Api_Url', 'https://api.rtc.huaweicloud.com:10443') . '/sms/batchSendSms/v1';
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
    public function send($phoneNumbers, $templateParam = [], $config = [])
    {
        //必填,全局号码格式(包含国家码),示例:+8615123456789,多个号码之间用英文逗号分隔
        $receiver = $this->getPhoneNumbers($phoneNumbers); //短信接收人号码
        if (!$receiver) {
            return false;
        }
        //必填,请参考"开发准备"获取如下数据,替换为实际值
        $url          = $this->api_url; //APP接入地址+接口访问URI
        $APP_KEY      = $this->getConfig('APP_Key'); //APP_Key
        $APP_SECRET   = $this->getConfig('APP_Secret'); //APP_Secret
        $this->sender = $this->getConfig('Sender');

        //条件必填,国内短信关注,当templateId指定的模板类型为通用模板时生效且必填,必须是已审核通过的,与模板类型一致的签名名称
        //国际/港澳台短信不用关注该参数
        $signature = $this->getConfig('SignName'); //签名名称

        //选填,短信状态报告接收地址,推荐使用域名,为空或者不填表示不接收状态报告
        $statusCallback = '';

        /**
         * 选填,使用无变量模板时请赋空值 $TEMPLATE_PARAS = '';
         * 单变量模板示例:模板内容为"您的验证码是${NUM_6}"时,$TEMPLATE_PARAS可填写为 '["369751"]'
         * 双变量模板示例:模板内容为"您有${NUM_2}件快递请到${TXT_32}领取"时,$TEMPLATE_PARAS可填写为'["3","人民公园正门"]'
         * 查看更多模板格式规范:常见问题>业务规则>短信模板内容审核标准
         * @var string $TEMPLATE_PARAS
         */
        $TEMPLATE_PARAS = $this->getTemplateParam($templateParam, $config); //模板变量

        $postParams = [
            'from'           => $this->sender, //国内短信签名通道号或国际/港澳台短信通道号
            'to'             => $receiver,
            'templateId'     => $this->getConfig('Template'),
            'templateParas'  => $TEMPLATE_PARAS,
            'statusCallback' => $statusCallback,
            'signature'      => $signature, //使用国内短信通用模板时,必须填写签名名称
        ];

        // 获取自定义配置
        $config = $this->getSendConfig($config);
        // 合并配置
        $postParams = array_merge($postParams, $config);
        // 发送短信
        $client = new Client();
        try {
            $response = $client->request('POST', $url, [
                'form_params' => $postParams,
                'headers'     => [
                    'Authorization' => 'WSSE realm="SDP",profile="UsernameToken",type="Appkey"',
                    'X-WSSE'        => $this->buildWsseHeader($APP_KEY, $APP_SECRET),
                ],
                'verify'      => false, //为防止因HTTPS证书认证失败造成API调用失败，需要先忽略证书信任问题
            ]);
            $result = $response->getBody()->getContents();
            $result = json_decode($result);
            if ($result->code == '000000') {
                return true;
            }

            return false;
        } catch (RequestException $e) {
            return false;
            // echo $e;
            // echo Psr7\str($e->getRequest()), "\n";
            // if ($e->hasResponse()) {
            //     echo Psr7\str($e->getResponse());
            // }
        }
    }

    /**
     * 获取发送的手机号
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-03
     * @param    [type]                         $phoneNumbers [description]
     * @return   [type]                                       [description]
     */
    private function getPhoneNumbers($phoneNumbers)
    {
        $phoneNumbers = !is_array($phoneNumbers) ? explode(',', $phoneNumbers) : $phoneNumbers;
        foreach ($phoneNumbers as $k => $phone) {
            // 检测手机号是否+86
            if (!preg_match('/^\+86/', $phone)) {
                $phoneNumbers[$k] = '+86' . $phone;
            }
        }

        return implode(',', $phoneNumbers);
    }

    /**
     * 获取发送的模板参数
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-03
     * @param    string|array $templateParam 数据
     * @return   [type]                                        [description]
     */
    private function getTemplateParam($templateParam, $config = '')
    {
        $config = $config ?: '';
        if (!is_array($templateParam)) {
            // 默认短信验证码
            $params = [
                $templateParam,
            ];
        } elseif (is_string($config)) {
            switch ($config) {
                case 'notify':
                    $value_keys   = ['title'];
                    $this->sender = $this->getConfig('Sender_Notify');
                    break;
                case 'goods_notify':
                    $value_keys   = ['order_code'];
                    $this->sender = $this->getConfig('Sender_Notify');
                    break;
                default:
                    $value_keys = ['code'];
                    break;
            }

            $params = [];

            array_walk($value_keys, function ($v) use (&$params, $templateParam) {
                $params[] = $templateParam[$v];
            });
        }

        return json_encode($params, JSON_UNESCAPED_UNICODE);
    }

    /**
     * 获取发送短信配置数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    [type]                         $sendConfig [description]
     * @return   [type]                                     [description]
     */
    protected function getSendConfig($sendConfig)
    {
        if (is_string($sendConfig) && $sendConfig) {
            $template   = $this->getConfig(parse_name($sendConfig, true) . '_Template', $this->getConfig('Template'));
            $sendConfig = ['templateId' => $template];
        }

        return $sendConfig ?: [];
    }

    /**
     * 构造X-WSSE参数值
     * @param string $appKey
     * @param string $appSecret
     * @return string
     */
    public function buildWsseHeader(string $appKey, string $appSecret)
    {
        $now    = date('Y-m-d\TH:i:s\Z'); //Created
        $nonce  = uniqid(); //Nonce
        $base64 = base64_encode(hash('sha256', ($nonce . $now . $appSecret))); //PasswordDigest
        return sprintf("UsernameToken Username=\"%s\",PasswordDigest=\"%s\",Nonce=\"%s\",Created=\"%s\"",
            $appKey, $base64, $nonce, $now);
    }
}
