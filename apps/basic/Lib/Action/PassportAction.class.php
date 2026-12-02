<?php
namespace App\basic\Lib\Action;

use App\classroom\Lib\Action\CommonAction;
use Library\Sms\Service as SmsService;
use Library\BaiduAiFace\Service as BaiduAiFace;

/**
 * 通行证模块
 * @author   Martinsun<syh@sunyonghong.com>
 * @version Eduline4.0
 */
class PassportAction extends CommonAction
{

    private $passport;
    private $_user_model;
    private $_register_model; // 注册模型字段
    private $_config;
    private $wx_config;

    /**
     * 初始化
     * @return void
     */
    public function _initialize()
    {
        $this->passport        = model('Passport');
        $this->_user_model     = model('User');
        $this->_config         = model('Xdata')->get('admin_Config:register');
        $this->_register_model = model('Register');
        $this->wx_config       = model('Xdata')->lget('login');

        parent::_initialize();
    }

    /**
     * 通行证首页
     * @return void
     */
    public function index()
    {
        // 如果设置了登录前的默认应用
        // U('welcome','',true);
        // 如果没设置
        $this->login();
    }

    /**
     * 登录页
     * @return void
     */
    public function login()
    {
        $this_mhm_id = $_GET['this_mhm_id'];
        // 添加样式
        $this->appCssList[] = 'login.css';
        if (model('Passport')->isLogged()) {
            U('classroom/Index/index', '', true); //dengjb 个人中心
        }

        // 获取邮箱后缀
        $registerConf = model('Xdata')->get('admin_Config:register');
        $this->assign('emailSuffix', explode(',', $registerConf['email_suffix']));
        $this->assign('register_type', $registerConf['register_type']);
        $data = model('Xdata')->get("admin_Config:seo_login");
        !empty($data['title']) && $this->setTitle($data['title']);
        !empty($data['keywords']) && $this->setKeywords($data['keywords']);
        !empty($data['des']) && $this->setDescription($data['des']);

        // $login_bg = getImageUrlByAttachId($this->site['login_bg']);
        // if (empty($login_bg)) {
        //     $login_bg = APP_PUBLIC_URL . '/image/body-bg2.jpg';
        // }

        $reurl = $_SERVER['HTTP_REFERER'];
        $this->assign('reurl', $reurl);
        if(!$this->mid){
            $_SESSION['return_uri'] = $_SERVER['HTTP_REFERER'];
        }

        // $this->assign('login_bg', $login_bg);
        $this->assign('this_mhm_id', $this_mhm_id);

        //判断是否存在第三方登录
        $addonData = model('AddonData')->lget('login');
        $this->assign('login_type', count($addonData['open']));

        $this->display();
    }
    /**
     * 快速登录
     */
    public function quickLogin()
    {
        $registerConf = model('Xdata')->get('admin_Config:register');
        $this->assign('register_type', $registerConf['register_type']);
        $this->display();
    }

    /**
     * 用户登录
     * @return void
     */
    public function doLogin()
    {
        $login    = addslashes($_POST['login_email']);
        $password = trim($_POST['login_password']);
        $remember = intval($_POST['login_remember']);
        $result   = $this->passport->loginLocal($login, $password, $remember);
        if (!$result) {
            $status = 0;
            $info   = $this->passport->getError();
            $data   = 0;
        } else {
            $status = 1;
            $info   = $this->passport->getSuccess();
            //$data     = ($GLOBALS['ts']['site']['home_url'])?$GLOBALS['ts']['site']['home_url']:0;
            $data = U('classroom/Index/index');
        }

        $this->ajaxReturn($data, $info, $status);
    }

    /**
     * 注销登录
     * @return void
     */
    public function logout()
    {
        $this->passport->logoutLocal();
        $this->mzSuccess("退出成功！");
    }

    /**
     * 找回密码页面
     * @return void
     */
    public function findPassword()
    {

        // 添加样式
        $this->appCssList[] = 'login.css';

        $this->display();
    }

    /**
     * 通过安全问题找回密码
     * @return void
     */
    public function doFindPasswordByQuestions()
    {
        $this->display();
    }

    /**
     * 通过Email找回密码
     */
    public function doFindPasswordByEmail()
    {
        unset($_SESSION['setpwduser']);
        $_POST["email"] = t($_POST["email"]);
        $verify         = t($_POST["everify"]);
        if (!$this->_isEmailString($_POST['email'])) {
            $this->error('邮箱格式不正确');
        }
        $user = model("User")->where('`email`="' . $_POST["email"] . '"')->find();
        if (!$user) {
            $this->mzError('找不到该邮箱注册信息!');
        }
        /* if($user['mail_activate']==0){
        $this->mzError('此邮箱未通过验证，无法使用！');
        } */
        //检查验证码
        if (!captcha_check($verify, 'resetPwd')) {
            $this->mzError('验证码错误！');
        }
        $result = $this->_sendPasswordEmail($user);
        if ($result) {
            $_SESSION['setpwduser'] = $user; //将找回密码的邮箱放入session
            $nowtime                = time();
            $_SESSION['setpwdtime'] = $nowtime + 60; //找回密码限制时间
            $this->mzSuccess('发送成功，请注意查收邮件');
        } else {
            $this->mzError('操作失败，请重试');
        }
    }
    /**
     * 找回密码邮件发送成功页面
     */
    public function okemailadd()
    {
        if ($this->mid) {
            U('classroom/Index/index', '', true); //dengjb 个人中心
        }

        $email = $_SESSION['setpwduser']; //取出邮箱

        if (empty($email)) {
            $this->error("非法操作！");
        }
        $emaildata = explode("@", $email['email']);
        $emailhr   = $emaildata[1];
        $time      = $_SESSION['setpwdtime'];
        $this->assign("time", $time - time());
        $this->assign("email", $email['email']);
        $this->assign("emailhr", $emailhr);
        $this->display();

    }
    /**
     * 重新发送邮件
     */
    public function fasemail()
    {
        $email = $_SESSION['setpwduser'];

        $time    = $_SESSION['setpwdtime'];
        $nowtime = time();
        if (empty($email)) {
            $this->redirect($GLOBALS['ts']['site']['home_url']);
        }
        if ($time > $nowtime) {
            $this->mzError("请" . $time - $nowtime . "秒后重试！");
        }
        $result = $this->_sendPasswordEmail($email);
        if ($result) {
            $nowtime += 60;
            $_SESSION['setpwdtime'] = $nowtime;
            $this->success("发送成功，请注意查收！");
        } else {
            $this->mzError('操作失败，请重试');
        }
    }

    /**
     * 找回密码页面
     */
    private function _sendPasswordEmail($user)
    {
        if ($user['uid']) {
            $this->appCssList[] = 'login.css'; // 添加样式
            $code               = md5($user["uid"] . '+' . $user["password"] . '+' . rand(1111, 9999));
            $config['reseturl'] = U('basic/Passport/resetPassword', array('code' => $code));
            //设置旧的code过期
            D('FindPassword')->where('uid=' . $user["uid"])->setField('is_used', 1);
            //添加新的修改密码code
            $add['uid']     = $user['uid'];
            $add['email']   = $user['email'];
            $add['code']    = $code;
            $add['is_used'] = 0;
            $result         = D('FindPassword')->add($add);
            if ($result) {
                model('Notify')->sendNotify($user['uid'], 'password_reset', $config);
                return true;
            } else {
                return false;
            }
        }
    }

    public function doFindPasswordByEmailAgain()
    {
        $_POST["email"] = t($_POST["email"]);
        $user           = model("User")->where('`email`="' . $_POST["email"] . '"')->find();
        if (!$user) {
            $this->error('找不到该邮箱注册信息');
        }

        $result = $this->_sendPasswordEmail($user);
        if ($result) {
            $this->success('发送成功，请注意查收邮件');
        } else {
            $this->error('操作失败，请重试');
        }
    }

    /**
     * 通过手机短信找回密码
     * @return void
     */
    public function doFindPasswordBySMS()
    {
        $this->display();
    }

    /**
     * 重置密码页面
     * @return void
     */
    public function resetPassword()
    {
        $code = t($_GET['code']);
        $this->_checkResetPasswordCode($code);
        $this->assign('code', $code);
        $this->display();
    }

    /**
     * 执行重置密码操作
     * @return void
     */
    public function doResetPassword()
    {
        $code      = t($_POST['code']);
        $user_info = $this->_checkResetPasswordCode($code);

        $password   = trim($_POST['password']);
        $repassword = trim($_POST['repassword']);

        if (!model('Register')->isValidPassword($password, $repassword)) {
            $this->mzError(model('Register')->getLastError());
        }
        /* echo $repassword.'<br>'.$password;
        die(); */
        $map['uid']         = $user_info['uid'];
        $data['login_salt'] = rand(10000, 99999);
        $data['password']   = md5(md5($password) . $data['login_salt']);
        $res                = model('User')->where($map)->save($data);
        if ($res) {
            D('find_password')->where('uid=' . $user_info['uid'])->setField('is_used', 1);
            model('User')->cleanCache($user_info['uid']);
            $this->assign('jumpUrl', U('basic/Passport/login'));
            //邮件中会包含明文密码，很不安全，改为密文的
            $config['newpass'] = $this->_markPassword($password); //密码加星号处理
            model('Notify')->sendNotify($user_info['uid'], 'password_setok', $config);
            $_SESSION['setpwduser'];
            $this->mzSuccess('密码重置成功');
        } else {
            $this->mzError('密码重置失败');
        }
    }

    /**
     * 检查重置密码的验证码操作
     * @return void
     */
    private function _checkResetPasswordCode($code)
    {
        $map['code']    = $code;
        $map['is_used'] = 0;
        $uid            = D('find_password')->where($map)->getField('uid');
        if (!$uid) {
            $this->assign('jumpUrl', U('basic/Passport/findPassword'));
            $this->error('重置密码链接已失效，请重新找回');
        }
        $user_info = model('User')->where("`uid`={$uid}")->find();

        if (!$user_info) {
            $this->redirect = U('basic/Passport/login');
        }

        return $user_info;
    }

    /*
     * 验证安全邮箱
     * @return void
     */
    public function doCheckEmail()
    {
        $email = t($_POST['email']);
        if ($this->_isEmailString($email)) {
            die(1);
        } else {
            die(0);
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
     * 替换密码为星号
     * @return integer 1=成功 ""=失败
     */
    private function _markPassword($str)
    {
        $c = strlen($str) / 2;
        return preg_replace('|(?<=.{' . (ceil($c / 2)) . '})(.{' . floor($c) . '}).*?|', str_pad('', floor($c), '*'), $str, 1);
    }

    /**
     * 登录或注册页面
     */
    public function regLogin()
    {
        $data = $this->fetch("reg_login");
        exit(json_encode($data));
    }

    /**
     * 登录或注册页面
     */
    public function reg()
    {
        if ($this->mid) {
            header("Location: " . U('classroom/Index/index'));
        }
        $registerConf = model('Xdata')->get('admin_Config:register');
        $this_mhm_id  = 0;
        if ($this->open_school) {
            $school       = D('School', 'school')->findALL();
            $school_title = array_column($school, 'title', 'id');
            $this_mhm_id  = explode('H', $_GET['this_mhm_id']);
            $this_mhm_id  = $this_mhm_id[0];
        }

        if (!$this_mhm_id) {
            //获取默认机构
            $this_mhm_id = $this->open_school ? D('School', 'school')->getDefaultSchol('id') : $this->school_id;
        }
        $this->assign('register_type', $registerConf['account_type']);
        $this->assign('school_title', $school_title);
        $this->assign('this_mhm_id', $this_mhm_id);
        $this->display();
    }

    /**
     * 验证邮箱是否唯一
     * 异步方法
     */
    public function clickEmail()
    {
        $email = t($_POST['email']);
        $res   = M('user')->where(array('login' => $email))->find();
        if ($res) {
            echo 0;
            exit;
        } else {

            echo 1;
            exit;
        }
    }
    /**
     * 验证验证码是否正确
     * 异步方法
     */
    public function clickVerify()
    {
        $verify = t($_POST['verify']);
        if (md5(strtoupper($verify)) != $_SESSION['verify']) {
            echo 0;
            exit;
        } else {
            echo 1;
            exit;
        }
    }
    /**
     *验证用户名是否唯一
     * 异步方法
     */
    public function clickUname()
    {
        $uname = t($_POST['uname']);
        $res   = $this->_register_model->isValidName($uname);
        if ($res) {
            $this->mzSuccess($res);
        } else {
            $this->mzError($this->_register_model->getError());
        }
    }
    /**
     *验证手机是否唯一
     * 异步方法
     */
    public function clickPhone()
    {
        $phone = $_POST['phone'];

        $res = M('user')->where(array('phone' => $phone))->find();
        if ($res) {
            echo 0;
            exit;
        } else {
            cookie('phone_'.$phone , md5( $phone ) ,120);
            echo 1;
            exit;
        }
    }

    /**
     * 获取验证码
     */
    public function getVerify()
    {
        $phone = $_POST['phone'];
        if( cookie('phone_'.$phone) != md5($phone) ){
            http_response_code(418);
            exit;
        }
        // 检测是否在本站内打开
        preg_match('/http(s)?:\/\/(.*)\.(.*\..*)/', SITE_URL, $matchs);
        if (stripos($_SERVER['HTTP_REFERER'], '.' . $matchs[3]) === false) {
            http_response_code(418);
            exit;
        }
        $verifytime = $_SESSION['verifytime'];
        $nowtime    = time();
        if ($nowtime < $verifytime) {
            $xctime = $verifytime - $nowtime;
            $this->mzError("请" . $xctime . "秒后重新获取！");
        }
        $res   = M('user')->where(array('phone' => $phone))->find();
        if ($res) {
            $this->mzError('此手机号已被注册,请更换！');
        }
        $rnum    = rand(100000, 999900);
        $sendres = SmsService::send($phone,$rnum);
        if ($sendres) {
            //将验证码存入session
            $_SESSION['phoneverify'] = $rnum;
            //将号码存入session
            $_SESSION['getverphone'] = $phone;
            $nowtime += 60;
            $_SESSION['verifytime'] = $nowtime;

            //验证码入库
            $map['phone'] = $phone;
            $map['code']  = $rnum;
            $map['stime'] = time();
            M('ResphoneCode')->add($map);
            $this->mzSuccess("发送成功，请注意查收！");
        } else {
            $this->mzError('发送失败');
        }

    }
    //手机注册下一步
    public function clickPhoneVer()
    {
        $phone    = $_POST['phone'];
        $verify   = intval($_POST['verify']);
        $verphone = $_SESSION['getverphone']; //取得获取验证码的手机
        $verifys  = $_SESSION['phoneverify']; //取得验证码
        if ($phone != $verphone || $verify != $verifys) {
            $this->mzError("验证码错误，请重试！");
        } else {
            $this->mzSuccess();
        }
    }
    /**
     * 异步注册
     */
    public function ajaxReg()
    {
        if ($this->mid) {
            header("Location: " . U('classroom/Index/index'));
        }
        $phone      = $_POST['phone'];
        $email      = t($_POST['email']);
        $uname      = t($_POST['uname']);
        $sex        = 1 == $_POST['sex'] ? 1 : 2;
        $password   = trim($_POST['password']);
        $profession = t($_POST['profession']);
        $intro      = t($_POST['intro']);
        $interest   = intval($_POST['interest']);
        if ($this->open_school) {
            //获取默认机构
            $default_school = D('School', 'school')->getDefaultSchol('id');
            $mhm_id         = intval($_POST['mhm_id']) ?: $default_school;  // 分享用户机构ID或默认机构ID
            $map['mhm_id']  = $mhm_id;
        }
        $type = 1 == $_POST['type'] ? 1 : 2;
        //邀请码
        $invite_code      = t($_POST['invite_code']);

        /* $repassword = trim($_POST['repassword']); */
        if (!$this->_register_model->isValidName($uname)) {
            $this->mzError($this->_register_model->getError());
        }
        if ($type == 1) {
            if (!$this->_register_model->isValidEmail($email)) {
                $this->mzError($this->_register_model->getError());
            }
            //检查验证码
            if (!captcha_check($_POST['verify'], 'register')) {
                $this->mzError('验证码错误');
            }
            $map['login'] = $email;
            $map['email'] = $email;
        } else {
            if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
                $this->mzError("手机号格式错误");
            }
            $phonedata = M('ResphoneCode')->where(['phone'=>$phone,'stime'=>['gt',time()-300]])->order('stime desc')->field('phone,code')->find();
            if ($phone != $phonedata['phone'] || $_POST['verify'] != $phonedata['code']) {
                $this->mzError("验证码错误");
            }

            $map['phone'] = $phone;
            $map['login'] = $phone;
        }

        if ($password == "" || strlen($password) < 6 || strlen($password) > 20) {
            $this->mzError("密码长度为6-20位");
        }
        $login_salt = rand(11111, 99999);

        $map['uname']      = $uname;
        $map['sex']        = $sex;
        $map['profession'] = $profession;
        $map['intro']      = $intro;
        $map['interest']   = $interest;

        $map['login_salt'] = $login_salt;
        $map['password']   = md5(md5($password) . $login_salt);
        $map['reg_ip']     = get_client_ip();
        $map['ctime']      = time();
        $map['invite_code'] = substr(md5(time()),0,6);

        //验证是否通过邀请注册
        if(!empty($invite_code)){
            $binding_uid = $this->_user_model->where(['invite_code'=>$invite_code])->getField('uid');
            $map['binding_uid'] = $binding_uid ? $binding_uid : 0;
        }

        // 添加地区信息
        $map['location']                       = t($_POST['city_names']);
        $cityIds                               = t($_POST['city_ids']);
        $cityIds                               = explode(',', $cityIds);
        isset($cityIds[0]) && $map['province'] = intval($cityIds[0]);
        isset($cityIds[1]) && $map['city']     = intval($cityIds[1]);
        isset($cityIds[2]) && $map['area']     = intval($cityIds[2]);
        // 审核状态： 0-需要审核；1-通过审核
        $map['is_audit'] = $this->_config['register_audit'] ? 0 : 1;
        // 需求添加 - 若后台没有填写邮件配置，将直接过滤掉激活操作
        $isActive = $this->_config['need_active'] ? 0 : 1;
        if ($isActive == 0) {
            $emailConf = model('Xdata')->get('admin_Config:email');
            if (empty($emailConf['email_host']) || empty($emailConf['email_account']) || empty($emailConf['email_password'])) {
                $isActive = 1;
            }
        }
        $map['is_active']    = $isActive;
        $map['first_letter'] = getFirstLetter($uname);
        //如果包含中文将中文翻译成拼音
        if (preg_match('/[\x7f-\xff]+/', $map['uname'])) {
            //昵称和呢称拼音保存到搜索字段
            $map['search_key'] = $map['uname'] . ' ' . model('PinYin')->Pinyin($map['uname']);
        } else {
            $map['search_key'] = $map['uname'];
        }
        $map['login_num'] = 1;

        $uid = $this->_user_model->add($map);

        if ($uid) {
            // 添加至默认的用户组
            $userGroup = model('Xdata')->get('admin_Config:register');
            $userGroup = empty($userGroup['default_user_group']) ? C('DEFAULT_GROUP_ID') : $userGroup['default_user_group'];
            model('UserGroupLink')->domoveUsergroup($uid, implode(',', $userGroup));
            $data['oauth_token']        = getOAuthToken($uid); //添加app认证
            $data['oauth_token_secret'] = getOAuthTokenSecret();
            $data['uid']                = $uid;
            $savedata                   = $data;
            D('')->table(C('DB_PREFIX') . 'ZyLoginsync')->add($savedata);

            if ($type == 2) {
                $email = $phone;
            }

            model('Passport')->loginLocal($email, $password);
            model('Register')->overUserInit($uid);
            // M('user')->where(array('uid'=> $_SESSION['mid']))->setField('login_num','1');

            model('Notify')->sendNotify($_SESSION['mid'], 'public_account_Register');
            // 检查是否有指定跳转
            if ( session('url_after_reg') ) {
                $url = session('url_after_reg');
                session('url_after_reg', null);
            // } elseif(session('url_after_wxlogin')) {
            //     $url = session('url_after_wxlogin');
            //     session('url_after_wxlogin', null);
            } else {
                // 检测是否配置开启
                $youtuscene = model('Xdata')->get('admin_Config:youtuscene');
                if ($this->face_status === 1 && $youtuscene && (isset($youtuscene['login_force_verify']) && $youtuscene['login_force_verify'] == 1)) {
                    $url = U('basic/Passport/loginFaceVerify', ['verified_module' => 'check_face', 'redirect_url' => urlencode(U('classroom/Index/index'))]);
                } else {
                    $url = U('classroom/Index/index');
                }
            }
            $this->ajaxReturn($url, '注册成功', 1);
        } else {
            $this->mzError('注册失败');
        }
    }
    /**
     * 回调用户头像设置
     */
    public function setUserFace()
    {
        $data = model("User")->getUserInfo($this->mid);
        $this->assign("data", $data);
        $this->display();
    }

    /**
     * 异步登录
     */
    public function ajaxLogin()
    {
        $login    = addslashes($_POST['log_username']);
        $password = trim($_POST['log_pwd']);
        $remember = intval($_POST['login_remember']);
        $result   = $this->passport->loginLocal($login, $password, $remember);
        if (!$result) {
            $this->mzError($this->passport->getError());
            exit;
        } else {
            $login_num = M('user')->where(array('uid' => $_SESSION['mid']))->setInc('login_num');
            $this->mzSuccess("登录成功，努力加载中。。");
            exit;
        }

    }

    /**
     * 单点登录
     */
    public function syncLogin()
    {
        $params = array(
            'u' => $_GET['u'],
            'e' => $_GET['e'],
        );
        $date      = date('Ymd');
        $key       = 'Z^#Yu&hWx6*AoqRj';
        $mk_string = $key . '|' . $date . '|' . $_GET['u'];
        $en_value  = strtolower(md5($mk_string));
        if ($en_value == strtolower($_GET['e'])) {
            //获取配置的接口地址
            $config = model('Xdata')->get('user:getUser');
            if ($config['url']) {
                $url = $config['url'];
            } else {
                //默认地址
                $url = 'http://59.110.20.120:8181/thirdparty/eduline/getUser';
            }
            //发送请求
            $data = $this->request('get', $params, $url);
            $data = json_decode($data['body'], true);

            try {
                if (!$data) {
                    throw new Exception("提示:请检查获取用户信息接口返回数据格式");
                }
            } catch (Exception $e) {
                echo $e->getMessage();exit;
            }
            if ($data['success'] != true) {
                exit;
            }

            $data = current($data['result']);
            if ($data['gender'] == '男') {
                $sex = 1;
            } else {
                $sex = 2;
            }
            //验证成功,检测本地是否存在用户
            $userInfo = M('user')->where(['sync_uid' => $params['u']])->find();
            if ($userInfo) {
                //账号登录过
                $this->passport->loginLocal($userInfo['sync_uid'], $userInfo['password'], false, false, true);
                $save = [
                    'login_num'       => array('exp', 'login_num+1'),
                    'last_login_time' => time(),
                    'realName'        => $data['realName'],
                    'schoolName'      => $data['schoolName'],
                    'gradeName'       => $data['gradeName'],
                    'className'       => $data['className'],
                    'subjectName'     => $data['subjectName'],
                    //'title'     => $data['title'],
                    //'education' => $data['education'],
                    'cityName'        => $data['cityName'],
                    'v'               => $data['v'],
                    'sex'             => $sex,
                ];
                $this->_user_model->where(array('sync_uid' => $data['userId']))->save($save);
                $this->_user_model->cleanCache(array('uid' => $userInfo['uid']));
            } else {

                //未登录过
                $login_salt = rand(11111, 99999);
                $password   = '123456';
                // 需求添加 - 若后台没有填写邮件配置，将直接过滤掉激活操作
                $isActive = $this->_config['need_active'] ? 0 : 1;
                if ($isActive == 0) {
                    $emailConf = model('Xdata')->get('admin_Config:email');
                    if (empty($emailConf['email_host']) || empty($emailConf['email_account']) || empty($emailConf['email_password'])) {
                        $isActive = 1;
                    }
                }

                $user = [
                    'sync_uid'    => $data['userId'],
                    'realName'    => $data['realName'],
                    'schoolName'  => $data['schoolName'],
                    'gradeName'   => $data['gradeName'],
                    'className'   => $data['className'],
                    'subjectName' => $data['subjectName'],
                    'title'       => $data['title'],
                    'education'   => $data['education'],
                    'cityName'    => $data['cityName'],
                    'v'           => $data['v'],
                    'sex'         => $sex,
                    'password'    => md5(md5($password) . $login_salt),
                    'reg_ip'      => get_client_ip(),
                    'ctime'       => time(),
                    'update_time' => time(),
                    'is_audit'    => $this->_config['register_audit'] ? 0 : 1,
                    'is_active'   => $isActive,
                    'is_init'     => 1,
                    'login_salt'  => $login_salt,

                ];
                $uid = $this->_user_model->add($user);
                if ($uid) {
                    // 添加积分
                    model('Credit')->setUserCredit($uid, 'init_default');
                    // 添加至默认的用户组
                    $userGroup = model('Xdata')->get('admin_Config:register');
                    $userGroup = empty($userGroup['default_user_group']) ? C('DEFAULT_GROUP_ID') : $userGroup['default_user_group'];
                    model('UserGroupLink')->domoveUsergroup($uid, implode(',', $userGroup));
                    $data['oauth_token']        = getOAuthToken($uid); //添加app认证
                    $data['oauth_token_secret'] = getOAuthTokenSecret();
                    $data['uid']                = $uid;
                    $savedata                   = $data;
                    D('')->table(C('DB_PREFIX') . 'ZyLoginsync')->add($savedata);
                    $this->passport->loginLocal($user['sync_uid'], $user['password'], false, false, true);
                    M('user')->where(array('uid' => $_SESSION['mid']))->setField('login_num', '1');
                }
            }
            if ($_SESSION['goto_url']) {
                $url = $_SESSION['goto_url'];
                unset($_SESSION['goto_url']);
            } else {
                $url = U('classroom/Index/index');
            }
            redirect($url);
        } else {
            echo '验证失败';
            exit;
        }
    }

    /**
     * 人脸登录
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-23
     * @return   [type]                         [description]
     */
    public function faceLogin()
    {
        $facescene = model('Xdata')->get('admin_Config:facescene');
        if (!$facescene || ($facescene && !in_array('login', $facescene['scene']))) {
            $this->error('未开启扫脸脸登录功能');
        }
        $this->display('face_login');
    }

    /**
     * 人脸验证
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-25
     * @return   [type]                         [description]
     */
    public function faceVerify()
    {
        if (!$this->mid) {
            $this->error('请先登录');
        }
        $this->display('face_verify');
    }

    /**
     * 使用手机拍照上传人脸
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @return   [type]                         [description]
     */
    public function faceUpload()
    {
        if($this->is_pc){
            $this->error('请使用手机访问');exit;
        }

        $this->display('face_upload');
    }

    /**
     * 登录人脸验证
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2018-01-09
     * @return   [type]                         [description]
     */
    public function loginFaceVerify()
    {
        $url = isset($_GET['redirect_url']) ? urldecode($_GET['redirect_url']) : U('classroom/Index/index');
        // 检测是否配置开启
        $facescene = model('Xdata')->get('admin_Config:facescene');
        if (!$facescene || (isset($facescene['login_force_verify']) && $facescene['login_force_verify'] != 1)) {
            redirect($url);
            return;
        }

        if (session('face_check_face_verify')) {
            redirect($url);
            return;
        }

        // 检测是否已经绑定
        $status = BaiduAiFace::getUserIdFaceStatus($this->mid);
        if ($status === 0) {
            // 没有绑定,跳转到绑定
            $redirect_params = $_GET;
            unset($redirect_params['app'], $redirect_params['mod'], $redirect_params['act']);
            isset($redirect_params['redirect_url']) && $redirect_params['redirect_url'] = urlencode($redirect_params['redirect_url']);
            redirect(U('home/User/face', $redirect_params));
            return;
        }

        $this->display('face_verify');
    }


    //绑定手机号
    public function binding()
    {
        $this->display();
    }

    /**
     * 异步绑定手机号
     */
    public function ajaxBind()
    {
        $phone      = $_POST['phone'];
        $password   = trim($_POST['password']);
        if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
            $this->mzError("手机号格式错误");
        }
        if ($phone != $_SESSION['getverphone'] || $_POST['verify'] != $_SESSION['phoneverify']) {
            $this->mzError("验证码错误");
        }
        if ($password == "" || strlen($password) < 6 || strlen($password) > 20) {
            $this->mzError("密码长度为6-20位");
        }
        $login_salt = rand(11111, 99999);

        $map['phone']      = $phone;
        $map['login']      = $phone;
        $map['login_salt'] = $login_salt;
        $map['password']   = md5(md5($password) . $login_salt);
        $map['reg_ip']     = get_client_ip();
        $map['ctime']      = time();

        $uid = model('User')->where(['uid'=>$this->mid])->save($map);
        unset($map);
        model('User')->cleanCache($uid);

        if($uid){
            $url = U('home/User/index');
            $this->ajaxReturn($url, '注册成功', 1);
        } else {
            $this->mzError('注册失败');
        }
    }

}
