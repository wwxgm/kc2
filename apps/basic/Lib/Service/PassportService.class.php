<?php
namespace App\basic\Lib\Service;

use Eduline\Service;
use EasyWeChat\Foundation\Application;
use Library\Sms\Service as SmsService;

/**
 * 登录/注册api
 * utime : 2016-03-06
 */
class PassportService extends Service
{

    private $passport;
    private $register;
    private $_config; // 注册配置信息字段
    private $_user_model; // 用户模型字段
    private $mini_program;

    public function __construct()
    {
        parent::__construct();

        $this->passport    = model('Passport');
        $this->register    = model('Register');
        $this->_config     = model('Xdata')->get('admin_Config:register');
        $this->_user_model = model('User');
        $this->mini_program= model('Xdata')->get('admin_Config:miniProgram');
    }

    /**
     * Eduline用户登录接口
     * 参数：
     * uname    用户名/邮箱/手机号
     * upwd     密码
     * return   用户数据或者登录错误提示
     */
    public function login()
    {
        $uname = isset($this->data['uname']) ? t(urldecode($this->data['uname'])) : '';
        $upwd  = isset($this->data['upwd']) ? t(urldecode(trim($this->data['upwd']))) : '';

        $result = $this->passport->loginLocal($uname, $upwd, false, true);
        if ($result) {
            //查询有无token
            $token = M('login')->where(array('type'=>'location','uid' => $result['uid']))->find();

            if (!$token) {
                $data['oauth_token']        = getOAuthToken($result['uid']); //添加app认证
                $data['oauth_token_secret'] = getOAuthTokenSecret();
                $data['uid']                = $result['uid'];

                $result['oauth_token']        = $data['oauth_token'];
                $result['oauth_token_secret'] = $data['oauth_token_secret'];
                M('login')->add($data);
            }

            //操作积分
            model('Credit')->getCreditInfo($result['uid'], 1);

            return $this->parseToData($result, 1, '登录成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, $this->passport->getError(), 200);
        }
    }

    /**
     * Eduline用户第三方登录接口
     * 参数：
     * app_token    登录成功后第三方返回的token
     * app_login_type 第三方登录类型
     */
    public function loginSync()
    {
        //获取第三方传过来的token
        $type_uid = t($this->data['app_token']);
        //获取第三方登录类型
        $type         = t($this->data['app_login_type']);
        $data['type'] = $type;
        //$data['oauth_token_secret'] = $type_uid;
        $data['type_uid'] = $type_uid;
        $res              = M('login')->where($data)->find();
        if ($res) {
            $result = M('User')->where(['uid' => $res['uid']])->find();
            unset($result['password'],$result['login_salt']);
            $result['userface']       = getUserFace($result['uid'], 'm');
            //$token  = M('login')->where(array('uid' => $result['uid']))->find();
            //$result['oauth_token']        = $token['oauth_token'];
            //$result['oauth_token_secret'] = $token['oauth_token_secret'];
            $result = $this->tokenSetAndGet($result);
            $result['only_login_key'] = $this->passport->AppRecordLogin($result['uid']);
            return $this->parseToData($result, 1, '登录成功', 200);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '用户尚未绑定', 200);
        }
    }

    /**
     * 小程序获取session_key和open_id
     */
    public function getWxInfo()
    {
        $app_id     = $this->mini_program['app_id'];
        $secret     = $this->mini_program['secret'];
        $js_code    = $this->code;
        $url        = 'https://api.weixin.qq.com/sns/jscode2session?appid=' . $app_id .'&secret=' . $secret .'&js_code=' . $js_code . '&grant_type=authorization_code';

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 500);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, true);
        curl_setopt($curl, CURLOPT_URL, $url);
        $response = curl_exec($curl);

        if( $error = curl_error( $curl ) ){
           return $this->parseToData($error, 0, 'success', 200);
        }
        curl_close($curl);
        $res = json_decode($response, true);
        if($res['errcode']){
            return $this->parseToData($res, 0, 'success', 200);
        }
        // session('miniProgram_data', $res);
        $data['type_uid']   = $res['unionid'];
        $data['sKey']       = jiami($res['session_key']);
        $data['openid']     = jiami($res['openid']);
        return $this->parseToData($data, 1, 'success', 200);
    }

    /**
     * 小程序登录
     */
    public function loginMiniPro()
    {
        // $res    = session('miniProgram_data');
        // $unionid= $res['unionid'];
        // $sKey   = $res['session_key'];

        $unionid= $this->unionid;
        $openid = jiemi($this->openid);
        $sKey   = jiemi($this->sKey);
        $enc    = $this->enc;
        $iv     = $this->iv;
        $src    = $this->src;

        if(!$unionid){
            $re     = model('WxMiniProgram')->decryptData($enc, $iv, $sKey, $data);
            if ( $re === 1 ){
                $data = json_decode($data, true);
                $unionid = $data['unionid']?:$openid;
            }else{
                return $this->parseToData($re, 405, '用户信息解析错误', 200);
            }
        }
        // 检查此微信号是否绑定用户
        $bind_uid = D('login')->where(['type_uid'=>$unionid])->getField('uid');
        // 已绑定
        if($bind_uid){
            model('Avatar')->saveRemoteAvatar($src, $bind_uid);
            $user = D('user')->where(['uid'=>$bind_uid])->find();
            unset($user['password'],$user['login_salt']);
            $user['userface']       = getUserFace($user['uid'], 'm');

            $user = $this->tokenSetAndGet($user);
            //操作积分
            model('Credit')->getCreditInfo($bind_uid, 1);
            $_SESSION['mid'] = $bind_uid;
            return $this->parseToData($user, 1, 'success', 200);
        }else{   // 未绑定 返回进行绑定或注册
            return $this->parseToData($unionid, 0, 'success', 200);
        }
        return $this->parseToData([], 404, 'fail', 200);
    }

    /**
     * 小程序绑定用户
     */
    public function bindWx()
    {
        $name       = $this->uname;
        $upwd       = $this->upwd;
        $type_uid   = $this->type_uid != 'null'?$this->type_uid:jiemi($this->openid);
        $src        = $this->src;

        $map = "(login = '{$name}' or email='{$name}' or phone='{$name}' or uname='{$name}') AND is_del=0";
        $salt = M('user')->where($map)->getField('login_salt');
        $pwd = md5(md5($upwd) . $salt);
        $map = $map . " AND password='{$pwd}'";
        $uid = M('user')->where($map)->getField('uid');

        if($uid && $type_uid){
        	$is_bind_user = M('login')->where(['uid'=>$uid, 'type'=>'weixin', 'type_uid'=>$type_uid])->find();
        	if($is_bind_user){
        		return $this->parseToData([], 0, '该用户已绑定其他微信', 200);
        	}
            model('Avatar')->saveRemoteAvatar($src, $uid);
            $data['type_uid']   = $type_uid;
            $data['uid']        = $uid;
            $data['type']       = 'weixin';
            $re = M('login')->add($data);
            if( $re ){
                $user = D('user')->where(['uid'=>$uid])->find();
                unset($user['password'],$user['login_salt']);
                $user['userface']   = getUserFace($user['uid'], 'm');

                $user = $this->tokenSetAndGet($user);
                return $this->parseToData($user, 1, '绑定成功', 200);
            }
            return $this->parseToData([], 0, '绑定失败', 200);
        }else{
            return $this->parseToData([], 404, '用户信息错误', 200);
        }
    }

    /**
     * 返回token数据
     */
    protected function tokenSetAndGet($user)
    {
        $token = M('login')->where(['type'=>'location','uid' => $user['uid']])->find();
        if (!$token) {
            $login['oauth_token']        = getOAuthToken($user['uid']); //添加app认证
            $login['oauth_token_secret'] = getOAuthTokenSecret();
            $login['uid']                = $user['uid'];
            $login['type']               = 'location';
            $user['oauth_token']        = $login['oauth_token'];
            $user['oauth_token_secret'] = $login['oauth_token_secret'];
            M('login')->add($login);
        }else{
            $user['oauth_token']        = $token['oauth_token'];
            $user['oauth_token_secret'] = $token['oauth_token_secret'];
        }
        return $user;
    }

    /**
     * 小程序注册用户
     */
    public function regWx()
    {
        $uname      = $this->uname;
        $phone      = $this->phone;
        $password   = $this->upwd;
        $type_uid   = $this->type_uid;
        $sex        = $this->sex;
        $unionid    = $this->unionid;
        $src        = $this->src;

        $is_bind = M('login')->where(['type_uid'=>$unionid])->getField('uid');
        if( $is_bind ){
            return $this->parseToData(array('error_code' => 403), 0, '此微信号已绑定用户', 200);
        } 
        //手机注册
        if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
            return $this->parseToData(array('error_code' => 400), 0, '手机号格式错误', 200);
        }
        $checkPhone = "login='{$phone}' OR phone='{$phone}'";
        $resP       = M('user')->where($checkPhone)->find();
        if ($resP) {
            return $this->parseToData(array('error_code' => 401), 0, '手机已被注册', 200);
        }
        $checkUname = "login='{$uname}' OR uname='{$uname}'";
        $resU       = M('user')->where($checkUname)->find();
        if ($resU) {
            return $this->parseToData(array('error_code' => 402), 0, '昵称已被注册', 200);
        }

        $map['login']      = $phone;
        $map['phone']      = $phone;
        $login_salt        = rand(11111, 99999);
        $map['uname']      = $uname;
        $map['sex']        = $sex;
        $map['login_salt'] = $login_salt;
        $map['password']   = md5(md5($password) . $login_salt);
        $map['reg_ip']     = get_client_ip();
        $map['ctime']      = time();
        $map['is_audit']   = 1;
        $map['is_active']    = 1;
        $map['is_init']      = 1;
        $map['first_letter'] = getFirstLetter($uname);
        //如果包含中文将中文翻译成拼音
        if (preg_match('/[\x7f-\xff]+/', $map['uname'])) {
            //昵称和呢称拼音保存到搜索字段
            $map['search_key'] = $map['uname'] . ' ' . model('PinYin')->Pinyin($map['uname']);
        } else {
            $map['search_key'] = $map['uname'];
        }
        if ($this->open_school) {
            //获取默认机构
            $map['mhm_id'] = D('School', 'school')->getDefaultSchol('id');
        }

        $uid = $this->_user_model->add($map);
        if ($uid) {
            // 头像
            model('Avatar')->saveRemoteAvatar($src, $uid);
            // 添加积分
            model('Credit')->setUserCredit($uid, 'init_default');
            // 添加至默认的用户组
            $userGroup = model('Xdata')->get('admin_Config:register');
            $userGroup = empty($userGroup['default_user_group']) ? C('DEFAULT_GROUP_ID') : $userGroup['default_user_group'];
            model('UserGroupLink')->domoveUsergroup($uid, implode(',', $userGroup));
            // 绑定微信
            $data['type']               = 'weixin';
            $data['type_uid']           = $type_uid;
            $data['uid']                = $uid;
            M('login')->add($data);
            // 返回用户信息
            $user = D('user')->where(['uid'=>$uid])->find();
            unset($user['password'],$user['login_salt']);
            $user['userface']   = getUserFace($user['uid'], 'm');

            return $this->parseToData($user, 1, '注册成功', 200);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '注册失败,请重试', 200);
        }
    }

    /**
     * 小程序解密手机号
     */
    public function decryptPhone()
    {   
        $sKey   = jiemi($this->sKey);
        $iv     = $this->iv;
        $enc    = $this->enc;

        $re     = model('WxMiniProgram')->decryptData($enc, $iv, $sKey, $data);
        if ( $re === 1 ){
            $data = json_decode($data, true);
            unset($data['watermark']);
            return $this->parseToData($data, 1, 'success', 200);
        }
        return $this->parseToData($re, 0, 'success', 200);

    }

    /**
     * 小程序解密用户信息
     */
    public function decryptUserInfo()
    {   
        $sKey   = jiemi($this->sKey);
        $iv     = $this->iv;
        $enc    = $this->enc;

        $re     = model('WxMiniProgram')->decryptData($enc, $iv, $sKey, $data);
        if ( $re === 1 ){
            $data = json_decode($data, true);
            unset($data['watermark']);
            return $this->parseToData($data, 1, 'success', 200);
        }
        return $this->parseToData($re, 0, 'success', 200);

    }

    /**
     * Eduline注册接口
     */
    public function regist()
    {
        $email    = t($this->data['login']); //获取email
        $uname    = t($this->data['uname']); //获取用户名
        $password = t($this->data['password']); //获取密码
        $type     = intval($this->data['type']); //获取注册类型
        $code     = intval($this->data['code']); //手机验证码
        $sex      = 1;
        //验证用户名
        if (!$this->register->isValidName($uname)) {
            return $this->parseToData(array('error_code' => 400), 0, $this->register->getLastError(), 200);
        }
        //验证密码
        if ($password == "" || strlen($password) < 6 || strlen($password) > 20) {
            return $this->parseToData(array('error_code' => 400), 0, "密码长度不正确", 200);
        }
        //邮箱注册
        if ($type == 1) {
            //验证邮箱
            if (!$this->register->isValidEmail($email)) {
                return $this->parseToData(array('error_code' => 400), 0, $this->register->getLastError(), 200);
            }
            $checkWhere = "login='{$email}' OR email='{$email}'";
            $r          = M('User')->where($checkWhere)->find();
            if ($r) {
                return $this->parseToData(array('error_code' => 400), 0, '此邮箱已被注册', 200);
            }
            $typeField = 'email';
        } else if ($type == 2) {
            //手机注册
            if (!preg_match(\Model\ValidateModel::get('phone'), $email)) {
                return $this->parseToData(array('error_code' => 400), 0, '手机号格式错误', 200);
            }
            $checkWhere = "login='{$email}' OR phone='{$email}'";
            $res        = M('user')->where($checkWhere)->find();
            if ($res) {
                return $this->parseToData(array('error_code' => 400), 0, '手机已被注册', 200);
            }
            $phone = M('ResphoneCode')->where(array('phone' => $email))->order('stime desc')->find();
            if ($phone['code'] != $code) {
                return $this->parseToData(array('error_code' => 400), 0, '验证码不正确', 200);
            }
            $typeField = 'phone';
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '注册类型错误', 200);
        }

        $map['login']      = $email;
        $map[$typeField]   = $email;
        $login_salt        = rand(11111, 99999);
        $map['uname']      = $uname;
        $map['sex']        = $sex;
        $map['login_salt'] = $login_salt;
        $map['password']   = md5(md5($password) . $login_salt);
        $map['reg_ip']     = get_client_ip();
        $map['ctime']      = time();
        $map['is_audit']   = $this->_config['register_audit'] ? 0 : 1;

        // 需求添加 - 若后台没有填写邮件配置，将直接过滤掉激活操作
        $isActive = $this->_config['need_active'] ? 0 : 1;

        if ($isActive == 0) {
            $emailConf = model('Xdata')->get('admin_Config:email');
            if (empty($emailConf['email_host']) || empty($emailConf['email_account']) || empty($emailConf['email_password'])) {
                $isActive = 1;
            }
        }
        $map['is_active']    = $isActive;
        $map['is_init']      = 1;
        $map['first_letter'] = getFirstLetter($uname);
        //如果包含中文将中文翻译成拼音
        if (preg_match('/[\x7f-\xff]+/', $map['uname'])) {
            //昵称和呢称拼音保存到搜索字段
            $map['search_key'] = $map['uname'] . ' ' . model('PinYin')->Pinyin($map['uname']);
        } else {
            $map['search_key'] = $map['uname'];
        }
        if ($this->open_school) {
            //获取默认机构
            $map['mhm_id'] = D('School', 'school')->getDefaultSchol('id');
        }

        $uid = $this->_user_model->add($map);
        if ($uid) {
            if ($type == 2) {
                //M('ResphoneCode')->where(array('phone'=>$email))->delete();
            }
            // 添加积分
            model('Credit')->setUserCredit($uid, 'init_default');
            // 添加至默认的用户组
            $userGroup = model('Xdata')->get('admin_Config:register');
            $userGroup = empty($userGroup['default_user_group']) ? C('DEFAULT_GROUP_ID') : $userGroup['default_user_group'];
            model('UserGroupLink')->domoveUsergroup($uid, implode(',', $userGroup));
            $data['oauth_token']        = getOAuthToken($uid); //添加app认证
            $data['oauth_token_secret'] = getOAuthTokenSecret();
            $data['type']               = t($this->data['type_oauth']) ?: 'location';
            $data['type_uid']           = t($this->data['type_uid']);
            $data['uid']                = $uid;

            M('login')->add($data);

            return $this->parseToData($data, 1, '注册成功', 200);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '注册失败,请重试', 200);
        }
    }

    //验证手机验证码
    public function clickPhoneCode()
    {
        $phone = t($this->data['login']); //获取phone
        $code  = intval($this->data['code']); //手机验证码
        if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
            return $this->parseToData(array('error_code' => 400), 0, '手机号格式错误', 200);
        }
        $res = M('user')->where(array('login' => $phone))->find();
        if ($res) {
            return $this->parseToData(array('error_code' => 400), 0, '手机已被注册', 200);
        }
        $info = M('ResphoneCode')->where(array('phone' => $phone))->order('stime desc')->find();
        if ($info['code'] != $code) {
            return $this->parseToData(array('error_code' => 400), 0, '验证码不正确', 200);
        }
        return $this->parseToData([], 1, '验证成功', 200);
    }

    //获取手机验证码
    public function getRegphoneCode()
    {
        return $this->parseToData(array('error_code' => 404), 0, "接口失效", 200);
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
        $rnum = rand(100000, 999999);
        $sendres = SmsService::send($phone,$rnum);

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
        return $this->parseToData(array('error_code' => 404), 0, "接口失效", 200);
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
        $sendres = SmsService::send($phone,$code);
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

    //验证验证码是否正确
    public function clickRepwdCode()
    {
        $phone = t($this->data['phone']); //获取phone
        $code  = intval($this->data['code']); //手机验证码
        if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
            return $this->parseToData(array('error_code' => 400), 0, "手机号格式错误！", 200);
        }
        $phone = M('ResphoneCode')->where(array('phone' => $phone))->order('stime desc')->find();
        if ($phone['code'] != $code) {
            return $this->parseToData(array('error_code' => 400), 0, "验证码不正确", 200);
        }
        return $this->parseToData([], 1, "验证通过", 200);
    }

    //重置密码
    public function savePwd()
    {
        $phone = t($this->data['phone']);
        $pwd   = trim($this->data['pwd']);
        $repwd = trim($this->data['repwd']);
        $code  = intval($this->data['code']);

        if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
            return $this->parseToData(array('error_code' => 400), 0, "手机号不正确", 200);
        }
        if (!model('Register')->isValidPassword($pwd, $repwd)) {
            return $this->parseToData(array('error_code' => 400), 0, model('Register')->getLastError(), 200);
        }
        $phone = M('ResphoneCode')->where(array('phone' => $phone))->order('stime desc')->find();
        if ($phone['code'] != $code) {
            return $this->parseToData(array('error_code' => 400), 0, "验证码不正确", 200);
        }
        $salt     = rand(10000, 99999);
        $password = md5(md5($pwd) . $salt);
        $res      = model('User')->where(array('phone' => $this->data['phone']))->save(array(
            'password'   => $password,
            'login_salt' => $salt,
        ));
        //清楚用户的缓存
        $user = M("user")->where("phone=" . $this->data['phone'])->find();
        $res && model('User')->cleancache($user['uid']);
        if ($res !== false) {
            //M('ResphoneCode')->where('phone='.$this->data['phone'])->delete();
            return $this->parseToData([], 1, "修改成功", 200);
        }
        return $this->parseToData(array('error_code' => 409), 0, "修改失败,请重试", 200);
    }

    /**
     * 通过Email找回密码
     */
    public function doFindPasswordByEmail()
    {
        $email = t($this->data["email"]);
        if (!$this->_isEmailString($email)) {
            return $this->parseToData(array('error_code' => 400), 0, "邮箱格式不正确", 200);
        }
        $user = M("User")->where('`login`="' . $email . '" OR `email`="' . $email . '"')->find();
        if (!$user) {
            return $this->parseToData(array('error_code' => 400), 0, "找不到该邮箱注册信息", 200);
        }
        $code               = md5($user["uid"] . '+' . $user["password"] . '+' . rand(1111, 9999));
        $config['reseturl'] = U('basic/Passport/resetPassword', array('code' => $code));
        //设置旧的code过期
        M('FindPassword')->where('uid=' . $user["uid"])->setField('is_used', 1);
        //添加新的修改密码code
        $add['uid']     = $user['uid'];
        $add['email']   = $email;
        $add['code']    = $code;
        $add['is_used'] = 0;
        $result         = M('FindPassword')->add($add);
        if ($result) {
            model('Notify')->sendNotify($user['uid'], 'password_reset', $config);
            return $this->parseToData([], 1, "操作成功", 200);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '操作失败,请重试', 200);
        }
    }

    /**
     * 修改登录用户帐号密码操作
     * @return json 返回操作后的JSON信息数据
     */
    public function doModifyPassword()
    {
        $_POST['oldpassword'] = t($this->data['oldpassword']); //原密码
        $_POST['password']    = t($this->data['password']); //新密码
        $_POST['repassword']  = t($this->data['repassword']); //确认新密码
        // 验证信息
        if ($_POST['oldpassword'] === '') {
            return $this->parseToData(array('error_code' => 400), 0, "请填写原始密码", 200);
        }
        if ($_POST['password'] === '') {
            return $this->parseToData(array('error_code' => 400), 0, "请填写新密码", 200);
        }
        if ($_POST['repassword'] === '') {
            return $this->parseToData(array('error_code' => 400), 0, "请填写确认密码", 200);
        }
        if ($_POST['password'] != $_POST['repassword']) {
            return $this->parseToData(array('error_code' => 400), 0, "新密码与确认密码不一致", 200);
        }
        if (strlen($_POST['password']) < 6 || strlen($_POST['password']) > 15) {
            return $this->parseToData(array('error_code' => 400), 0, "密码需为6-15位", 200);
        }
        if ($_POST['password'] == $_POST['oldpassword']) {
            return $this->parseToData(array('error_code' => 400), 0, "新密码与旧密码相同", 200);
        }

        $user_model = model('User');
        $map['uid'] = $this->mid;
        $user_info  = $user_model->where($map)->find();

        if ($user_info['password'] == $user_model->encryptPassword($_POST['oldpassword'], $user_info['login_salt'])) {
            $data['login_salt'] = rand(11111, 99999);
            $data['password']   = $user_model->encryptPassword($_POST['password'], $data['login_salt']);
            $res                = $user_model->where("`uid`={$this->mid}")->save($data);
            if ($res) {
                return $this->parseToData([], 1, "密码修改成功", 200);
            } else {
                return $this->parseToData(array('error_code' => 409), 0, '密码修改失败', 200);
            }
        } else {
            return $this->parseToData(array('error_code' => 400), 0, '原始密码错误,请重试', 200);
        }
    }

    /*
     * 正则匹配，验证邮箱格式
     * @return integer 1=成功 ""=失败
     */
    private function _isEmailString($email)
    {
        return preg_match("/[_a-zA-Z\d\-\.]+@[_a-zA-Z\d\-]+(\.[_a-zA-Z\d\-]+)+$/i", $email) !== 0;
    }

    /*
     *  获取注册配置
     * @return type phone=手机注册 email=邮箱注册 all=都可以
     */
    public function registerConf()
    {
        $registerConf = model('Xdata')->get('admin_Config:register');
        return $this->parseToData($registerConf, 1, '注册配置获取成功', 200);
    }

}
