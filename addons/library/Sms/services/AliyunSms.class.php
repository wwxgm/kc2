<?php
namespace Library\Sms\services;

use AlibabaCloud\Client\AlibabaCloud;
use AlibabaCloud\Client\Exception\ClientException;
use AlibabaCloud\Client\Exception\ServerException;
use Library\Sms\resolver\SmsResolver;

/**
 * 阿里云短信服务
 */
class AliyunSms extends SmsResolver
{
    /**
     * 初始化配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @return   [type]                         [description]
     */
    public function initSms()
    {
        $this->config = model('Xdata')->get('admin_Config:alisms');
        AlibabaCloud::accessKeyClient($this->getConfig('accessKeyId'), $this->getConfig('accessKeySecret'))
            ->regionId('cn-hangzhou')
            ->asDefaultClient();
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
        $phoneNumbers = $this->getPhoneNumbers($phoneNumbers);
        if (!$phoneNumbers) {
            return false;
        }
        $templateParam = $this->getTemplateParam($templateParam);
        // 参数定义
        $postParams = [
            'RegionId'      => "cn-hangzhou",
            'PhoneNumbers'  => $phoneNumbers,
            'SignName'      => $this->getConfig('SignName'),
            'TemplateCode'  => $this->getConfig('TemplateCode'),
            'TemplateParam' => $templateParam,
        ];

        $config = $this->getSendConfig($config);

        $postParams = array_merge($postParams, $config);

        try {
            $result = AlibabaCloud::rpc()
                ->product('Dysmsapi')
            // ->scheme('https') // https | http
                ->version('2017-05-25')
                ->action('SendSms')
                ->method('POST')
                ->options([
                    'query' => $postParams,
                ])
                ->request();
            $result = $result->toArray();
            if ($result['Code'] == 'OK') {
                return true;
            }
        } catch (ClientException $e) {
            // echo $e->getErrorMessage() . PHP_EOL;
        } catch (ServerException $e) {
            // echo $e->getErrorMessage() . PHP_EOL;
        }

        return false;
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
            $template = $this->getConfig(parse_name($sendConfig, true) . 'TemplateCode', $this->getConfig('TemplateCode'));
            return ['TemplateCode' => $template];
        }

        return $sendConfig ?: [];
    }
}
