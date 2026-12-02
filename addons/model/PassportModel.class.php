<?php
namespace Model;

use Eduline\Model;
use Helpers\Str;
use Library\Mcrypt\McryptECB;

/**
 * 通行证模型 - 业务逻辑模型
 * @author liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.0
 */
class PassportModel extends Model
{

    protected $error     = null; // 错误信息
    protected $success   = null; // 成功信息
    protected $rel       = array(); // 判断是否是第一次登录
    protected $is_weixin = 0; // 是否微信浏览器
    public function __construct($name = '')
    {
        parent::__construct($name = '');
        $this->is_weixin = strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false;
    }

    /**
     * 返回最后的错误信息
     * @return string 最后的错误信息
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * 返回最后的错误信息
     * @return string 最后的错误信息
     */
    public function getSuccess()
    {
        return $this->success;
    }

    /**
     * 验证后台登录
     * @return boolean 是否已经登录后台
     */
    public function checkAdminLogin()
    {
        if ($_SESSION['adminLogin'] || $_SESSION['mid']) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 登录后台
     * @return boolean 登录后台是否成功
     */
    public function adminLogin()
    {
        $login = t($_POST['email']);

        if (is_numeric($_POST['uid'])) {
            $map['uid'] = intval($_POST['uid']);
        } else if ($this->isValidEmail($login)) {
            $map = " (login='{$login}' OR email='{$login}' ) AND is_del=0 ";
        } else if ($this->isValidPhone($login)) {
            $map = " (login='{$login}' OR phone='{$login}' ) AND is_del=0 ";
        } else {
            $map = " (login='{$login}' OR uname='{$login}' ) AND is_del=0 ";
        }

        $login = M('User')->where($map)->find();

        if (!$login) {
            $this->error = "帐号不存在";
            return false;
        }       

        if ($this->loginLocal($login['login'], $_POST['password'])) {
            $GLOBALS['ts']['mid'] = $_SESSION['adminLogin'] = intval($_SESSION['mid']);
            return true;
        } else {
            $this->error = "帐号或密码不正确";
            return false;
        }
    }

    /**
     * 退出后台
     * @return void
     */
    public function adminLogout()
    {
        $this->logoutLocal();
    }

    /**
     * 验证用户是否需要登录
     * @return boolean 登录成功是返回true, 否则返回false
     */
    public function needLogin()
    {
        // 验证本地系统登录
        if ($this->isLogged()) {
            return false;
        } else {
            // $acl = S('system_access');
            // if (empty($acl)) {
            // 匿名访问控制
            $acl = C('access');
            // public下的访问控制
            // $publicAccess = include APPS_PATH . '/home/Conf/access.inc.php';
            // $publicAccess = $publicAccess['access'];
            // $publicAccess && $acl = array_merge($acl, $publicAccess);
            // 应用的访问控制
            // $guestaccess = model('Xdata')->get('guestConfig');
            // if (!$guestaccess) {
            //     $guestaccess = model('App')->getAccess();
            // }
            // $guestaccess && $acl = array_merge($acl, $guestaccess);
            // S('system_access', $acl);
            // }
            return !($acl[APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME] === true
                || $acl[APP_NAME . '/' . MODULE_NAME . '/*'] === true
                || $acl[APP_NAME . '/*/*'] === true);

            //ACL判断
            // if (MODULE_CODE != 'home/Passport' && MODULE_CODE != 'home/Register') {
            //     return true;
            // } else {
            //     return false;
            // }
        }
    }

    /**
     * 验证用户是否已登录
     * 按照session -> cookie的顺序检查是否登录
     * @return boolean 登录成功是返回true, 否则返回false
     */
    public function isLogged()
    {
        // 验证本地系统登录
        if (intval($_SESSION['mid']) > 0 && $_SESSION['SITE_KEY'] == getSiteKey()) {
            return true;
        } else if ($uid = $this->getCookieUid()) {
            return $this->_recordLogin($uid, false, 'web', true);
        } else {
            unset($_SESSION['mid']);
            unset($_SESSION['SITE_KEY']);
            return false;
        }
    }

    /**
     * 根据标示符（email或uid）和未加密的密码获取本地用户（密码为null时不参与验证）
     * @param string $login 标示符内容（为数字时：标示符类型为uid，其他：标示符类型为email）
     * @param string|boolean $password 未加密的密码
     * @return array|boolean 成功获取用户数据时返回用户信息数组，否则返回false
     */
    public function getLocalUser($login, $password, $is_service = false)
    {

        $login    = addslashes($login);
        $password = addslashes($password);

        if (!$login || !$password) {
            $this->error = "帐号或密码不能为空";
            return false;
        }

        if ($this->isValidEmail($login)) {
            $map = "(login = '{$login}' or email='{$login}') AND is_del=0";
        } elseif ($this->isValidPhone($login)) {
            $map = "(login = '{$login}' or phone='{$login}') AND is_del=0";
        } elseif(preg_match('/^[1-9]\d{5}(18|19|20|(3\d))\d{2}((0[1-9])|(1[0-2]))(([0-2][1-9])|10|20|30|31)\d{3}[0-9Xx]$/', $login)){
        	$map = "(login = '{$login}' or idcard='{$login}') AND is_del=0";
        } else {
            $map = "(login = '{$login}' or uname='{$login}') AND is_del=0";
        }
        $user = model('User')->where($map)->find();

        if (!$user) {
            $this->error = "帐号不存在";
            return false;
        }

        $uid = $user['uid'];

        // 记录登录日志，首次登录判断
        $this->rel = D('LoginRecord')->where("uid = " . $uid)->field('locktime')->find();

        //$login_error_time = cookie('login_error_time');
        $login_error_time = $user['login_error_num'];

        if ($this->rel['locktime'] > time()) {
            $this->error = "您的帐号已经被锁定，请稍后再登录";
            return false;
        }
        if ($is_service !== true) {
            $password = md5(md5($password) . $user['login_salt']);
        }

        if ($password && ($password != $user['password'])) {
            $login_error_time = intval($login_error_time) + 1;
            //cookie('login_error_time', $login_error_time);
            model('User')->where("uid = " . $uid)->save(['login_error_num'=>$login_error_time]);

            $this->error = '密码输入错误，您还可以输入' . (6 - $login_error_time) . '次'; // 密码错误

            if ($login_error_time >= 6) {
                // 记录锁定帐号时间
                $save['locktime'] = time() + 60 * 60;
                $save['ip']       = get_client_ip();
                $save['ctime']    = time();
                $m['uid']         = $save['uid']         = $uid;

                $this->error = "您输入的密码错误次数过多，帐号将被锁定1小时";
                // 发送锁定通知
                model('Notify')->sendNotify($uid, 'user_lock');

                //cookie('login_error_time', null);
                model('User')->where("uid = " . $uid)->save(['login_error_num'=>0]);

                D('')->table(C('DB_PREFIX') . 'login_record')->add($save);
                // if (empty($this->rel)) {
                //     D('')->table(C('DB_PREFIX') . 'login_record')->add($save);
                // } else {
                //     D('')->table(C('DB_PREFIX') . 'login_record')->where($m)->save($save);
                // }
            }

            return false;
        } else {
            $logData['uid']   = $uid;
            $logData['ip']    = get_client_ip();
            $logData['ctime'] = time();

            return $user;
        }
    }

    /**
     * 使用本地帐号登录，无密码
     * @param string $login 登录名称，邮箱或用户名
     * @param boolean $is_remember_me 是否记录登录状态，默认为false
     * @return boolean 是否登录成功
     */
    public function loginLocalWithoutPassword($login, $is_remeber_me = false)
    {
        $login = addslashes($login);

        if (empty($login)) {
            $this->error = "帐号不能为空";
            return false;
        }

        if ($this->isValidEmail($login)) {
            $map = "(login = '{$login}' or email='{$login}') AND is_del=0";
        } elseif ($this->isValidPhone($login)) {
            $map = "(login = '{$login}' or phone='{$login}') AND is_del=0";
        } else {
            $map = "(login = '{$login}' or uname='{$login}') AND is_del=0";
        }

        $user = M('User')->where($map)->find();

        if (!$user) {
            $this->error = "账号或密码错误";
            return false;
        }

        return $user['uid'] > 0 ? $this->_recordLogin($user['uid'], $is_remeber_me) : false;
    }

    //兼容旧版错误
    public function loginLocalWhitoutPassword($login, $is_remember_me = false)
    {
        return $this->loginLocalWithoutPassword($login, $is_remember_me);
    }

    /**
     * 设置登录状态、记录登录日志
     * @param integer $uid 用户ID
     * @param boolean $is_remember_me 是否记录登录状态，默认为false
     * @return boolean 操作是否成功
     */
    private function _recordLogin($uid, $is_remember_me = false, $form = 'web', $relogin = false)
    {
        // 指定uid进行登录
        if (!$uid) {
            return false;
        }

        if ($relogin == false && $this->isLogged()) {
            return true;
        }
        /** 以下代码,处理登录过程,并储存数据库数据 */
        // 获取配置
        $config = model('Xdata')->get('admin_Config:sysConfig');
        
        // 获取旧的登录数据
        $last_login_data = model('User')->where(['uid' => $uid])->getField('only_login_key');
        $last_login_data = @json_decode(McryptECB::decrypt($last_login_data), true) ?: [];
        // 如果是强制使用cookie登录,则检测账号是否在其他端登录
        if ($relogin === true) {
            $last_login_cookie = @json_decode(McryptECB::decrypt($this->cookie('EDUV4_ONLY_LOGIN_KEY')), true);
            if ($last_login_cookie['ol_' . $form . '_key'] != $last_login_data['ol_' . $form . '_key']) {
                $this->error = '你的账号在已其他端登录,请重新登录';
                return false;
            }
        }
        $new_login_data = [];
        // 生成永久登录口令
        $new_login_data['ol_token'] = uniqid(Str::random(18), true);

        //如果唯一登录开启
        if ((int)$config['only_login_switch']) {
            // 定义登录的端
            $map = ['app', 'web'];
            //如果允许web&app同时在线
            if ((int)$config['only_login_wa_switch']) {
                $new_login_data['ol_' . $form . '_key'] = md5(McryptECB::encrypt(Str::random(18)));
            } else {
                array_walk($map, function ($value) use (&$new_login_data) {
                    $new_login_data['ol_' . $value . '_key'] = md5(McryptECB::encrypt(Str::random(18)));
                });
            }
        }

        $user_model                    = model('User');
        $new_login_data['ol_identity'] = McryptECB::encrypt($uid);
        // 组装新的数据
        $login_data = array_merge($last_login_data, $new_login_data);
        // 加密信息
        $only_login_str = McryptECB::encrypt(json_encode($login_data));
        // 存储信息
        $res = $user_model->where(['uid' => $uid])->save(['only_login_key' => $only_login_str]);
        if (!$res) {
            $this->error = '请重新登录';
            return false;
        }

        // 更新登录时间
        model('User')->setField('last_login_time', $_SERVER['REQUEST_TIME'], 'uid=' . $uid);

        // 记录登录日志，首次登录判断
        empty($this->rel) && $this->rel = D('')->table(C('DB_PREFIX') . 'login_record')->where("uid = " . $uid)->getField('login_record_id');

        $credit_map['uid']   = $uid;
        $credit_map['ctime'] = array('EGT', strtotime(date('Y-m-d', time())));
        $firstTime           = D('')->table(C('DB_PREFIX') . 'login_record')->where($credit_map)->count();
        if ($firstTime == 0) {
            //添加积分
            model('Credit')->setUserCredit($uid, 'user_login');
        }  

        $credit = M('credit_setting')->where(array('id' => 1, 'is_open' => 1))->field('id,name,score,count')->find();
        if ($credit['score'] > 0) {
            $ltype = 6;
            $note  = '每日登录签到获得的积分';
        }
        model('Credit')->addUserCreditRule($uid, $ltype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

        // 检测是否有邀请码，没有就添加
        $invite_code = $user_model->where(['uid' => $uid])->getField('invite_code');
        if(!$invite_code){
            $invite_code = substr(md5(time()),0,6);
            $user_model->where(['uid' => $uid])->save(['invite_code' => $invite_code]);
        }

        $this->success = '登录成功，努力加载中。。';

        $lr_data['uid']         = $uid;
        $lr_data['ip']          = get_client_ip();
        $lr_data['ctime']       = time();
        $lr_data['browser']     = getBrowser();
        $lr_data['browser_ver'] = getBrowserVer();
        $lr_data['os']          = getOs();
        $lr_data['place']       = getRegion();
        $lr_data['locktime']    = 0;
        M('login_record')->add($lr_data);
            
        // if ($this->rel) {
        //     D('')->table(C('DB_PREFIX') . 'login_record')->where("uid = " . $uid)->save($map);
        // } else {
        //     $map['uid'] = $uid;
        //     D('')->table(C('DB_PREFIX') . 'login_record')->add($map);
        // }

        if ($form == 'app') {
            model('User')->where("uid = " . $uid)->save(['login_error_num'=>0]);
            return $only_login_str;
        }
        //永久登录天数 后台无设置默认7天
        $timeout = is_numeric($config['only_login_timeout']) ? $config['only_login_timeout'] : 7;
        // 刷新缓存信息
        $this->cookie('EDUV4_ONLY_LOGIN_KEY', $only_login_str, time() + 86400 * $timeout);
        // 本地登录
        //cookie('login_error_time', null);
        model('User')->where("uid = " . $uid)->save(['login_error_num'=>0]);
        // 注册session
        $_SESSION['mid']      = intval($uid);
        $_SESSION['SITE_KEY'] = getSiteKey();
        return true;
    }

    /**
     * 使用本地帐号登录（密码为null时不参与验证）
     * @param string $login 登录名称，邮箱或用户名
     * @param string $password 密码
     * @param boolean $is_remember_me 是否记录登录状态，默认为false
     * @param boolean $getinfo 返回会员信息 新增,默认false
     * @param booelan $is_service 是否为服务器登录,如果为服务器登录,此处的密码为加密的密码
     * @return boolean 是否登录成功
     */
    public function loginLocal($login, $password = null, $is_remember_me = false, $getinfo = false, $is_service = false)
    {
        $user = $this->getLocalUser($login, $password, $is_service);
        // APP登录接口改
        if ($getinfo && $user) {
            unset($user['password'],$user['login_salt']);
            $user['userface']                          = getUserFace($user['uid'], 'm');
            $token                                     = M('login')->where(array('type'=>'location', 'uid' => $user['uid']))->find();
            $user['oauth_token']                       = $token['oauth_token'];
            $user['oauth_token_secret']                = $token['oauth_token_secret'];
            $user['only_login_key'] = $this->_recordLogin($user['uid'], false, 'app');

            return $user;
        } else {
            return $user['uid'] > 0 ? $this->_recordLogin($user['uid'], $is_remember_me) : false;
        }
    }

    /**
     * 注销本地登录
     * @return void
     */
    public function logoutLocal()
    {
        unset($_SESSION['mid'], $_SESSION['SITE_KEY'], $_SESSION['is_teacher'], $_SESSION['adminLogin'],$_SESSION['invite_user']); // 注销session
        $this->cookie('EDUV4_ONLY_LOGIN_KEY', 'null', time() - 60);
        // 清空所有session
        // session(null, '');
        //UC同步退出
        if (UC_SYNC) {
            echo $this->ucLogout();
        }
    }

    /**
     * 获取cookie中记录的用户ID
     * @return integer cookie中记录的用户ID
     */
    public function getCookieUid()
    {
        static $cookie_uid = null;
        if (isset($cookie_uid) && $cookie_uid !== null) {
            return $cookie_uid;
        }

        //$cookie = cookie('TSV3_LOGGED_USER');
        $cookie = @json_decode(McryptECB::decrypt($this->cookie('EDUV4_ONLY_LOGIN_KEY')), true);
        if (!$cookie) {
            return 0;
        }
        // 检测token是否一致
        $cookie_uid = McryptECB::decrypt($cookie['ol_identity']);
        if (!$cookie_uid) {
            return 0;
        }

        return $cookie_uid;
    }

    /**
     * 判断email地址是否合法
     * @param string $email 邮件地址
     * @return boolean 邮件地址是否合法
     */
    public function isValidEmail($email)
    {
        return preg_match("/[_a-zA-Z\d\-\.]+@[_a-zA-Z\d\-]+(\.[_a-zA-Z\d\-]+)+$/i", $email) !== 0;
    }

    /**
     * 判断手机号是否合法
     * @param string $phone 手机
     * @return boolean
     */
    public function isValidPhone($phone)
    {
        $mobilephone = trim($phone);
        return \Model\ValidateModel::is('phone', $mobilephone);
    }

    /**
     * 加密函数
     * @param string $txt 需加密的字符串
     * @param string $key 加密密钥，默认读取SECURE_CODE配置
     * @return string 加密后的字符串
     */
    private function jiami($txt, $key = null)
    {
        empty($key) && $key = C('SECURE_CODE');
        //有mcrypt扩展时
        if (function_exists('mcrypt_module_open')) {
            return desencrypt($txt, $key);
        }
        //无mcrypt扩展时
        $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-=_";
        $nh    = rand(0, 64);
        $ch    = $chars[$nh];
        $mdKey = md5($key . $ch);
        $mdKey = substr($mdKey, $nh % 8, $nh % 8 + 7);
        $txt   = base64_encode($txt);
        $tmp   = '';
        $i     = 0;
        $j     = 0;
        $k     = 0;
        for ($i = 0; $i < strlen($txt); $i++) {
            $k = $k == strlen($mdKey) ? 0 : $k;
            $j = ($nh + strpos($chars, $txt[$i]) + ord($mdKey[$k++])) % 64;
            $tmp .= $chars[$j];
        }

        return $ch . $tmp;
    }

    /**
     * 解密函数
     * @param string $txt 待解密的字符串
     * @param string $key 解密密钥，默认读取SECURE_CODE配置
     * @return string 解密后的字符串
     */
    private function jiemi($txt, $key = null)
    {
        empty($key) && $key = C('SECURE_CODE');
        //有mcrypt扩展时
        if (function_exists('mcrypt_module_open')) {
            return desdecrypt($txt, $key);
        }
        //无mcrypt扩展时
        $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-=_";
        $ch    = $txt[0];
        $nh    = strpos($chars, $ch);
        $mdKey = md5($key . $ch);
        $mdKey = substr($mdKey, $nh % 8, $nh % 8 + 7);
        $txt   = substr($txt, 1);
        $tmp   = '';
        $i     = 0;
        $j     = 0;
        $k     = 0;
        for ($i = 0; $i < strlen($txt); $i++) {
            $k = $k == strlen($mdKey) ? 0 : $k;
            $j = strpos($chars, $txt[$i]) - $nh - ord($mdKey[$k++]);
            while ($j < 0) {
                $j += 64;
            }
            $tmp .= $chars[$j];
        }

        return base64_decode($tmp);
    }

    private function cookie($name, $value = false, $timeout = null)
    {
        if ($this->is_weixin) {
            if ($value !== false) {
                $_SESSION[$name] = $value;
            } else {
                return isset($_SESSION[$name]) ? $_SESSION[$name] : null;
            }
        } else {
            if ($value !== false) {
                $_COOKIE[$name] = $value;
                setcookie($name, $value, $timeout ?: time() + 7200);
            } else {
                return isset($_COOKIE[$name]) ? $_COOKIE[$name] : null;
            }
        }
    }

    public function checkOnlyLogin($from = 'web', $cookie)
    {
        $fun = $from . 'OnlyLogin';
        return $this->$fun($cookie);
    }

    /**
     * 检测是否继续登录、唯一登录 web
     * @return bool
     *
     */
    private function webOnlyLogin()
    {
        $config = model('Xdata')->get('admin_Config:sysConfig');
        $cookie = @json_decode(McryptECB::decrypt($this->cookie('EDUV4_ONLY_LOGIN_KEY')), true);
        // 解密身份标识
        $uid = McryptECB::decrypt($cookie['ol_identity']);

        $only_login_key = model('User')->where(['uid' => $uid])->getField('only_login_key');
        $only_login_key = @json_decode(McryptECB::decrypt($only_login_key), true);
        //如果唯一登录开启
        if ($config['only_login_switch']) {
            // 已在本机登录过,且没有在其他端登录
            if ($cookie['ol_web_key'] && $cookie['ol_web_key'] == $only_login_key['ol_web_key']) {
                // 使用token进行永久登录
                return $this->keepLogin($cookie, $only_login_key);
            } else {
                // 退出
                $this->logoutLocal();
            }
        } else {
            //未开启唯一登录，则尝试永久登录
            return $this->keepLogin($cookie, $only_login_key);
        }
    }
    /**
     * 持续在线 -- 永久登录方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-19
     * @return   [type]                         [description]
     */
    private function keepLogin($last_login_cookie = [], $last_login_data = null)
    {
        $last_login_cookie = $last_login_cookie ?: @json_decode(McryptECB::decrypt($this->cookie('EDUV4_ONLY_LOGIN_KEY')), true);
        if (!$last_login_cookie) {
            $this->error = '';
            return false;
        }
        $uid = McryptECB::decrypt($last_login_cookie['ol_identity']);
        if (!$uid) {
            // 登录失效
            $this->error = '请重新登录';
            return false;
        }
        // 登录数据
        if (!$last_login_data) {
            $last_login_data = model('User')->where(['uid' => $uid])->getField('only_login_key');
            // 解密数据
            $last_login_data = @json_decode(McryptECB::decrypt($last_login_data), true);
        }
        // 比对token是否一致
        if ($last_login_data && $last_login_data['ol_token'] == $last_login_cookie['ol_token']) {
            // 执行登录
            return $this->_recordLogin($uid);
        }
        $this->error = '请重新登录';
        return false;
    }

    /**
     * 校验APP唯一登陆
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-11-15
     * @param    [type]                         $cookie [description]
     * @return   [type]                                 [description]
     */
    private function appOnlyLogin($cookie)
    {
        $config = model('Xdata')->get('admin_Config:sysConfig');
        //如果唯一登录开启
        if ($config['only_login_switch']) {
            $cookie = @json_decode(McryptECB::decrypt($cookie), true);
            // 解密身份标识
            $uid = McryptECB::decrypt($cookie['ol_identity']);

            $only_login_key = model('User')->where(['uid' => $uid])->getField('only_login_key');
            $only_login_key = @json_decode(McryptECB::decrypt($only_login_key), true);
            // 已在本机登录过,且没有在其他端登录
            if ($cookie['ol_app_key'] && $cookie['ol_app_key'] == $only_login_key['ol_app_key']) {
                // 校验通过
                return true;
            } else {
                // 退出
                return false;
            }
        } else {
            // 未开启唯一登录，返回默认通过
            return true;
        }
    }

    /**
     * 记录APP登陆状态
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-11-15
     * @param    [type]                         $uid [description]
     */
    public function AppRecordLogin($uid){
        return $this->_recordLogin($uid, false, 'app');
    }

}
