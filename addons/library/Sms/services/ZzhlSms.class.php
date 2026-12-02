<?php
namespace Library\Sms\services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Library\Sms\resolver\SmsResolver;

/**
 * 阿里云短信服务
 */
class ZzhlSms extends SmsResolver
{
    /**
     * 初始化配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-11-18
     * @return   [type]                         [description]
     */
    public function initSms()
    {
        $this->config = model('Xdata')->get('admin_Config:zzhlsms');
    }

    /**
     * 发送接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-11-18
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
        $templateParam = $this->getTemplateParam($templateParam,$config);
        // 参数定义
        $userName = $this->config['zzhl_uid'];
        $userPass = $this->config['zzhl_pwd'];
        $mobile   = rtrim($phoneNumbers, ',');
        $message  = urlencode($templateParam);
        $subid    = "";
        //组装数据
        $params = 'UserName='.$userName.'&UserPass='.$userPass.'&subid='.$subid.'&Mobile='.$mobile.'&Content='.$message;
        // 发送短信
        $url = $this->config['zzhl_url'].'/SendMT/SendMessage';
        try {
            $result = $this->curlGet($url, $params);
            $results = explode(',',$result);
            if($results[0] == '03' || $results[0] == '01'){
                return true;
            }
            return false;
        } catch (RequestException $e) {
            return false;
        }

        return false;
    }

    protected function curlGet($url,$params) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POSTFIELDS,$params);
        curl_setopt($ch, CURLOPT_TIMEOUT,3);
        $data = curl_exec($ch); 
        curl_close ($ch);
        return $data; 
    }

    /**
     * 获取发送的手机号
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-11-18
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
     * @DateTime 2019-11-18
     * @param    [type]                         $config [description]
     * @return   [type]                                 [description]
     */
    protected function getTemplateParam($templateParam,$config = '')
    {
        if (!is_array($templateParam)) {
            $template = $this->config['Template'];
            $templateParam  = str_replace('{code}', $templateParam, $template);
        } elseif (is_string($config)) {
            switch ($config) {
                case 'notify':
                    $template = $this->config['Notify_Template'];
                    $templateParam  = str_replace('{live_title}', $templateParam['title'], $template);
                    break;
                case 'goods_notify':
                    $template = $this->config['GoodsNotify_Template'];
                    $templateParam  = str_replace(['{goods_title}', '{express_company}','{express_code}'],[$templateParam['goods_title'],$templateParam['express_company'],$templateParam['express_code']], $template);
                    break;
                default:
                    $template = $this->config['Template'];
                    $templateParam  = str_replace('{code}', $templateParam, $template);
                    break;
            }
        }
        return $templateParam;
    }
}
