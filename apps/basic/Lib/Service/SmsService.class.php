<?php
namespace App\basic\Lib\Service;

use Eduline\Service;
use Library\Sms\Service as SmsServiceLib;

/**
 * api接口-短信发送
 */
class SmsService extends Service
{

    /**
     * 初始化检测方法
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-03-22
     * @return   [type]                         [description]
     */
    protected function _initialize()
    {
        // 加密算法验证
        $ctime = hexdec($this->hextime);
        // 收到请求的时间不能大于60s
        if (time() - 60 > $ctime) {
            $this->exitResponse(['error_code' => 401], 0, '口令已经失效', 401);
        }
        $key        = C('SECURE_CODE');
        $key_length = strlen($key);
        if ($key_length < 16) {
            $key = str_pad($key, 16, "0", STR_PAD_LEFT);
        } elseif ($key_length > 16) {
            $key = substr($key, 0, 16);
        }

        // 加密获取token
        $_token = md5($ctime . $key . $this->type);
        if ($this->token != $_token) {
            $this->exitResponse(['error_code' => 401], 0, '口令非法', 401);
        }
    }

    //获取手机验证码
    public function getRegphoneCode()
    {
        $phone = t($this->data['phone']); //获取手机号
        if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
            return $this->parseToData(array('error_code' => 400), 0, '手机号格式错误', 200);
        }
        $res = M('user')->where(array('login' => $phone, 'phone' => $phone, '_logic' => 'or'))->find();
        if ($res) {
            return $this->parseToData(array('error_code' => 400), 0, '手机已被注册', 200);
        }

        $stime = M('ResphoneCode')->where(array('phone' => $phone))->order('stime desc')->getField('stime');

        if ($stime != "") {
            $stime = time() - $stime;
            if ($stime < 60) {
                return $this->parseToData(array('error_code' => 400), 0, '请勿频繁请求,请稍候后再试', 200);
            }
        }

        //发送手机验证码
        $rnum    = rand(100000, 999999);
        $sendres = SmsServiceLib::send($phone, $rnum);

        //先删除原来数据库保存的字段
        //$dres=M('ResphoneCode')->where(array('phone'=>$phone))->delete();
        $code_data['phone'] = $phone;
        $code_data['code']  = $rnum;
        $code_data['stime'] = time();

        if ($sendres) {
            M('ResphoneCode')->add($code_data);
            return $this->parseToData(array('status' => 1), 1, "短信发送成功,请注意查收", 200);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, "短信发送失败", 200);
        }
    }

    //通过手机找回密码
    public function phoneGetPwd()
    {
        $phone = t($this->data['phone']);
        if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
            return $this->parseToData(array('error_code' => 400), 0, "手机号格式不正确", 200);
        }
        //根据用户电话查询用户信息
        $user = model('User')->where(array('phone' => $phone))->find();

        if (empty($user)) {
            return $this->parseToData(array('error_code' => 400), 0, "手机未绑定", 200);
        }

        $stime = M('ResphoneCode')->where(array('phone' => $phone))->order('stime desc')->getField('stime');
        if ($stime != "") {
            $stime = time() - $stime;
            if ($stime < 60) {
                return $this->parseToData(array('error_code' => 400), 0, "请勿频繁请求,请稍候再试", 200);
            }
        }
        //如果存在那么先删除之前的验证码
        $code = rand(100000, 999999); //手机验证码
        //M('ResphoneCode')->where(array('phone'=>$phone))->delete();
        $sendres = SmsServiceLib::send($phone, $code);

        if ($sendres) {
            $map['phone'] = $phone;
            $map['code']  = $code;
            $map['stime'] = time();
            M('ResphoneCode')->add($map);

            return $this->parseToData(array('status' => 1), 1, "验证码发送成功", 200);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '验证码发送失败', 200);
        }
    }

}
