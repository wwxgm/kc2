<?php
namespace Library\Sms\services;

use Library\Sms\resolver\SmsResolver;

/**
 * 云信短信服务
 */
class YunxinSms extends SmsResolver
{
    protected $api = 'http://api.sms.cn/sms/';
    /**
     * 云信初始化方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @return   [type]                         [description]
     */
    public function initSms()
    {
        $this->config = model('Xdata')->get('admin_Config:yxsms');
    }

    /**
     * 发送短信入口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    [type]                         $phoneNumbers  [description]
     * @param    [type]                         $templateParam [description]
     * @param    [type]                         $config        [description]
     * @return   [type]                                        [description]
     */
    public function send($phoneNumbers, $templateParam = [], $config = '')
    {
        $phoneNumbers = $this->getPhoneNumbers($phoneNumbers);
        if (!$phoneNumbers) {
            return false;
        }
        // 获取模板参数
        $templateParam = $this->getTemplateParam($templateParam);
        $postParams    = [
            'uid'      => $this->getConfig('sms_uid'),
            'pwd'      => $this->getPassword(),
            'encode'   => 'utf8',
            'template' => $this->getConfig('sms_tpl'), // 默认短信验证码
            'mobile'   => $phoneNumbers,
            'content'  => $templateParam,
        ];

        // 获取自定义配置
        $config = $this->getSendConfig($config);
        // 合并配置
        $postParams = array_merge($postParams, $config);
        // 发送短信
        $result = $this->request($this->api, array('post' => $postParams));
        $res    = json_decode($result, true);
        if ($res['stat'] == '100') {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 获取加密密码
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-03
     * @return   [type]                         [description]
     */
    protected function getPassword()
    {
        return md5($this->getConfig('sms_pwd') . $this->getConfig('sms_uid'));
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
        $phones       = [];
        foreach ($phoneNumbers as $k => $phone) {
            // 检测手机号是否+86
            if (\Model\ValidateModel::isPhone($phone)) {
                $phones[$k] = $phone;
            }
        }

        return implode(',', $phones);
    }

    /**
     * 获取模板参数
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    [type]                         $templateParam [description]
     * @return   [type]                                        [description]
     */
    protected function getTemplateParam($templateParam)
    {
        if (!is_array($templateParam)) {
            $templateParam = [
                "code" => $templateParam,
            ];
        }

        return json_encode($templateParam, JSON_UNESCAPED_UNICODE);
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
            // 映射模板key
            $templates = [
                'notify'       => 'sms_live_notify_tpl',
                'goods_notify' => 'sms_goods_notify_tpl',
            ];
            $key      = parse_name($sendConfig);
            $key      = isset($templates[$key]) ? $templates[$key] : 'sms_' . $key . '_tpl';
            $template = $this->getConfig($key, $this->getConfig('sms_tpl'));
            return ['template' => $template];
        }

        return $sendConfig ?: [];
    }

    /**
     * 发送方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-03
     * @param    [type]                         $url  [description]
     * @param    array                          $args [description]
     * @return   [type]                               [description]
     */
    protected function request($url, array $args = array())
    {
        $opts = array(
            CURLOPT_URL            => $url,
            CURLOPT_HEADER         => false,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_RETURNTRANSFER => true,
        );
        if (isset($args['post'])) {
            $opts[CURLOPT_POST]       = 1;
            $opts[CURLOPT_POSTFIELDS] = $args['post'];
        }
        if (isset($args['ua'])) {
            $opts[CURLOPT_USERAGENT] = $args['ua'];
        }

        if (isset($args['rf'])) {
            $opts[CURLOPT_REFERER] = $args['rf'];
        }

        if (isset($args['ck'])) {
            $opts[CURLOPT_COOKIE] = $args['ck'];
        }

        $hs = isset($args['hs']) ? $args['hs'] : array();
        if (isset($args['ip'])) {
            $hs[] = 'X-FORWARDED-FOR:' . $args['ip'];
            $hs[] = 'CLIENT-IP:' . $args['ip'];
        }
        if (!empty($hs)) {
            $opts[CURLOPT_HTTPHEADER] = $hs;
        }

        $ch = curl_init();
        curl_setopt_array($ch, $opts);
        $response = @curl_exec($ch);
        if ($response && strtolower(json_encode($response)) == 'null') {
            $response = @mb_convert_encoding($response, 'utf-8', 'gbk');
        }
        return $response;
    }
}
