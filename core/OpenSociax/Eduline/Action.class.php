<?php
namespace Eduline;

use Eduline\Request;
use GuzzleHttp\Client;
use Plugin\Login\lib\weixin;
use EasyWeChat\Foundation\Application;

/**
 * ThinkSNS Action控制器基类
 * @author  liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.0
 */
abstract class Action
{
//类定义开始

    // 当前Action名称
    private $name           = '';
    protected $tVar         = array();
    protected $trace        = array();
    protected $templateFile = '';
    protected $appCssList   = array();
    protected $langJsList   = array();

    protected $site         = array();
    protected $user         = array();
    protected $app          = array();
    protected $mid          = 0;
    protected $uid          = 0;
    protected $is_wap       = false;
    protected $is_pc        = true;
    protected $seo          = array();
    protected $face_status = 0;
    protected $request;
    protected $_param;          // 接收所有参数信息
    protected $open_school = 0; // 是否开启机构模块
    protected $mhm_id;
    protected $marketConf;      // 营销数据开关

    /**
     * 架构函数 取得模板对
     * @access public
     */
    public function __construct()
    {
        // 初始化请求信息
        $this->request     = Request::instance();
        $this->_param      = $this->request->param();
        $this->open_school = OPEN_SCHOOL;
        $this->initSite();
        $this->initUser();
        //$this->initApp();

        // 机构配置底部导航栏及悬浮窗
        if( APP_NAME == 'school' && MODULE_NAME == 'School' && $_GET['id']){
            $mhm_id       = $_GET['id'];
            $footNav_conf = model('Xdata')->get('school_AdminSchool:footNav_' . $mhm_id);
            $float_conf   = model('Xdata')->get('school_AdminSchool:float_' . $mhm_id);
            $this->assign('mhm_id_forFootAndFloat', $mhm_id);
            $this->assign('footNav_conf', $footNav_conf);
            $this->assign('float_conf', $float_conf);
            Addons::hook('core_filter_init_action');
        }

        //控制器初始化
        if (method_exists($this, '_initialize')) {
            $this->_initialize();
        }
    }

    /**
     * 站点信息初始化
     * @access private
     * @return void
     */
    private function initSite()
    {
        $path_uri = APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME;
        // 营销数据开关配置
        $this->marketConf = model("Xdata")->get("admin_Config:marketConfig");
        // 搜索开关配置
        $searchConf = model("Xdata")->get("admin_Config:sysConfig");
        //载入站点配置全局变量
        $this->site = model('Xdata')->get('admin_Config:site');
        //检查是否启用rewrite
        if (isset($this->site['site_rewrite_on'])) {
            C('URL_ROUTER_ON', ($this->site['site_rewrite_on'] == 1));
        }
        // 人脸识别配置
        $baiduaiface          = model("Xdata")->get("admin_Config:baiduaiface");
        $this->face_status = (!$baiduaiface || $baiduaiface['is_open'] != 1) ? 0 : 1;
        // 超级管理员和机构管理员登录不验证
        if ($_SESSION['mid'] && $this->face_status && !is_admin($_SESSION['mid']) && !is_school($_SESSION['mid'])) {
            // 人脸验证
            $facescene = model('Xdata')->get('admin_Config:facescene');
            $is_open    = $facescene && isset($facescene['login_force_verify']) && $facescene['login_force_verify'] == 1;
            $notVerify  = ['home/user/face', 'basic/passport/faceupload','basic/passport/loginfaceverify', 'basic/passport/logout'];
            if ($is_open && !session('face_check_face_verify') && !in_array(strtolower($path_uri), $notVerify)) {
                // 如果没有验证
                $redirect_params = $_GET;
                unset($redirect_params['app'], $redirect_params['mod'], $redirect_params['act']);
                // 是否设置了回调地址
                if (isset($redirect_params['redirect_url'])) {
                    $redirect_url = $redirect_params['redirect_url'];
                    unset($redirect_params['redirect_url']);
                } else {
                    $redirect_url = U($path_uri, $redirect_params);
                }
                redirect(U('basic/Passport/loginFaceVerify', ['verified_module' => 'check_face', 'redirect_url' => urlencode($redirect_url)]));
            }
        }
        //设置站点默认seo的title、meta
        $seo_uri = $path_uri;
        $seo     = M('seo')->where(['uri' => $seo_uri])->field('id,title,keywords,description')->find();
        if ($seo) {
            $this->seo['_title']       = t($seo['title'] . " - " . $this->site['site_name']);//t($seo['keywords'] ? $seo['title'] . " - " . $seo['keywords'] : $seo['title'] . " — " . $this->site['site_name']);
            // $this->seo['_bak_title']   = t($seo['title'] ? " — " . $seo['title'] : " — " . $this->site['site_name']);
            $this->seo['_keywords']    = t($seo['keywords'] ?: $this->site['site_header_keywords']);
            $this->seo['_description'] = t($seo['description'] ?: $this->site['site_header_description']);
        } else {
            $this->seo['_title']       = t($this->site['site_name'] . " - " . $this->site['site_slogan']);
            // $this->seo['_bak_title']   = t(" — " . $this->site['site_name']);
            $this->seo['_keywords']    = t($this->site['site_header_keywords']);
            $this->seo['_description'] = t($this->site['site_header_description']);
        }

        // 使用手持设备时, 对用户的访问默认跳转至移动版, 除非用户指定访问普通版 iPad上浏览pc的内容尺寸较小，默认也为3g版
        if ($_SESSION['wap_to_normal'] != '1' && cookie('wap_to_normal') != '1' && $_REQUEST['wap_to_normal'] != '1') {
            // 根据各应用的配置来判断是否存在手机版访问配置文件
            $publicAccess = array('register', 'feed');

            if ((APP_NAME == 'basic' || APP_NAME == 'classroom' || APP_NAME == 'course' || APP_NAME == 'exams' || APP_NAME == 'home' || APP_NAME == 'wenda'
                || APP_NAME == 'live' || APP_NAME == 'mall' || APP_NAME == 'news' || APP_NAME == 'school') && !in_array(strtolower(MODULE_NAME), $publicAccess) &&
                strtolower(ACTION_NAME) != 'message' && isMobile() || isiPad() && in_array('wap', C('DEFAULT_APPS'))) {
                $this->is_pc  = false;
                $this->is_wap = true;
                $this->assign('is_wap', $this->is_wap);
            } else {
                $this->is_pc  = true;
                $this->is_wap = false;
                $this->assign('is_pc', $this->is_pc);
            }
        }

        //处理机构 （泛域名及无独立域名)
        if (IS_CHILDS_HOST || ( APP_NAME == 'school' && MODULE_NAME == 'School' && ACTION_NAME == 'index' && $_GET['id'] ) ) {
            // 拼接地址
            $config = model('Xdata')->get("school_AdminDomaiName:domainConfig");
            if (!$config) {
                // 默认
                $config = ['openHttps' => 0, 'domainConfig' => 1];
            }
            $url                        = ($config['openHttps'] ? 'https://' : 'http://') . $_SERVER['HTTP_X_HOST'];

            $map['status']              = 1;
            $map['is_del']              = 0;

            if(isset($_SERVER['HTTP_X_TOP_HOST'])){
                $domain                 = $_SERVER['HTTP_X_TOP_HOST'];
            }else{
                $domain                 = substr($_SERVER['HTTP_X_HOST'], 0, stripos($_SERVER['HTTP_X_HOST'], '.'));
            }
            if ( IS_CHILDS_HOST && $domain ) {
                $map['doadmin'] = t($domain);
            } else {
                $map['id'] = $_GET['id'];
            }
            $info                       = D('School', 'school')->where($map)->field(['id', 'logo', 'logo_h5', 'title'])->find();

            $this->site['logo_head']    = getCover($info['logo'], 150, 52);
            $this->site['logo_head_h5'] = $info['logo_h5']?getCover($info['logo_h5'], 150, 52):getSiteLogo($this->site['site_logo_head_w3g']);
            $this->site['home_url']     = $this->site['site_url']     = $url;
            $this->site['site_keyword'] = $info['title'];
            $this->mhm_id               = $info['id'];
        } else {
            $this->site['logo_head']     = getSiteLogo($this->site['site_logo_head']);
            $this->site['logo_head_w3g'] = getSiteLogo($this->site['site_logo_head_w3g']);
            $this->mhm_id                = 0;
        }

        //默认登录后首页
        if (intval($this->site['home_page'])) {
            $appInfo                = model('App')->where('app_id=' . intval($this->site['home_page']))->find();
            $this->site['home_url'] = U($appInfo['app_name'] . '/' . $appInfo['app_entry']);
        } else {
            $this->site['home_url'] = U('classroom/Index/index');
        }

        //网站导航
        $GLOBALS['ts']['site_top_nav']          = model('Navi')->getTopNav();
        $GLOBALS['ts']['site_bottom_nav']       = model('Navi')->getBottomNav();
        $GLOBALS['ts']['site_bottom_child_nav'] = model('Navi')->getBottomChildNav($GLOBALS['ts']['site_bottom_nav']);

        $this->assign('site_top_nav', $GLOBALS['ts']['site_top_nav']);
        $this->assign('site_bottom_nav', $GLOBALS['ts']['site_bottom_nav']);
        $this->assign('site_bottom_child_nav', $GLOBALS['ts']['site_bottom_child_nav']);
        //体验手机版地址
        $scheme                  = IS_HTTPS ? 'https' : 'http';
        $this->site['phone_url'] = $scheme . '://' . $_SERVER['HTTP_HOST'];
        //app下载地址
        $this->site['download_url'] = model('Xdata')->get('admin_Config:appConfig')['download_url'];

        //手机号正则表达式
        $GLOBALS['ts']['phone_match'] = model('Xdata')->get('admin_Config:sysConfig')['phone'];

        //课程默认加载图
        $cover_config = model('Xdata')->get('admin_Config:sysConfig')['default_video_cover'];
        if($cover_config){
            $cover_config = getImageUrlByAttachId($cover_config);
        }
        $this->site['default_video_cover'] = $cover_config ?: THEME_PUBLIC_URL . '/images/loading_image.png';
        //赋值给全局变量
        $GLOBALS['ts']['site'] = $this->site;
        $this->assign('site', $this->site);
        $this->assign('phone_match', $GLOBALS['ts']['phone_match']);

        //是否为机构管理员
        if (is_school($_SESSION['mid'])) {
            $school_info = M('school')->where(array('uid' => $_SESSION['mid'], 'is_del' => 0, 'status' => 1))->field('id,doadmin')->find();
            $school_info['domain'] = getDomain($school_info['doadmin'], $school_info['id']);
            if (!$school_info['id']) {
                $this->assign("school_info", 0);
            } else {
                $this->assign("school_info", $school_info);
            }
            $this->assign("is_school", is_school($_SESSION['mid']));
        }

        // 是否是讲师
        if (is_teacher($_SESSION['mid'])) {
            $this->assign("is_teacher", 1);
        } else {
            $this->assign("is_teacher", 0);
        }
        $this->assign('marketConf', $this->marketConf);
        $this->assign('searchConf', $searchConf);
        $this->assign('initNums', 140);
        $this->assign('face_status', $this->face_status);
        if ($this->face_status === 1) {
            // 人脸登录
            $facescene = model('Xdata')->get('admin_Config:facescene');
            if ($facescene && in_array('login', $facescene['scene'])) {
                $this->assign('face_login', 1);
            }
        }
        //第三方客服
        $thirdService = model('Xdata')->get('admin_Config:thirdService');
        // if($thirdService['is_open'] == 1 && $thirdService['url']){
        //     $imgUrl = getImageUrlByAttachId($thirdService['icon_img']);
        //     $this->assign('thirdServiceImg', $imgUrl);
        //     $this->assign('thirdServiceType', $thirdService['type']);
        //     $this->assign('thirdServiceUrl', $thirdService['url']);
        //     $this->assign('thirdServiceJS', $thirdService['js_code']);
        // }
        if($thirdService['is_open'] == 1){
            if($thirdService['type'] == 1){
                $this->assign('thirdServiceUrl', $thirdService['url_jspx']);
            }else{
                $this->assign('thirdServiceUrl', $thirdService['url_qm']);
                $this->assign('thirdServiceJS', $thirdService['js_code']);
            }
            $this->assign('thirdServiceType', $thirdService['type']);
        }

        //获取微信用户授权
        $wxLoginConfig = model('Xdata')->get('admin_Config:wxLogin');
        if ($this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') && ( ($wxLoginConfig['is_open'] !== 1 && $_GET['invite_code'] ) OR $wxLoginConfig['is_open'] == 1) && !$_GET['wx']){ // !$_GET['wx'] 小程序
            if(!session('login_redirect_url')){
                session('login_redirect_url',SITE_URL.$_SERVER['REQUEST_URI']);
            }
			$this->getWxUserLogin($_GET['invite_code']);
            if($_SESSION['invite_user'] > 0){
                $this->assign('wx_note', 1);
            }            
        }
    }

    /**
     * 用户信息初始化
     * @access private
     * @return void
     */
    private function initUser()
    {
        // 验证登录
        if (model('Passport')->needLogin()) {
            if (defined('LOGIN_URL')) {
                redirect(LOGIN_URL);
            } else {
                if (APP_NAME == admin || strrpos(MODULE_NAME, 'Admin') === 0) {
                    if (MODULE_NAME != "Public" && !model('Passport')->checkAdminLogin()) {
                        redirect(U('admin/Public/login'));exit();
                    }
                } else {
                    redirect(U('basic/Passport/login'));exit();
                }
            }
        }
        // 登录情况监测
        model('Passport')->checkOnlyLogin();
        //当前登录者uid
        $GLOBALS['ts']['mid'] = $this->mid = intval($_SESSION['mid']) ? intval($_SESSION['mid']) : intval(model('Passport')->getCookieUid());
        
        //当前访问对象的uid
        $GLOBALS['ts']['uid'] = $this->uid = intval($_REQUEST['uid'] == 0 ? $this->mid : $_REQUEST['uid']);

        // 获取用户基本资料
        $GLOBALS['ts']['user'] = !empty($this->mid) ? $this->user = model('User')->getUserInfo($this->mid) : array();

        if ($this->mid != $this->uid) {
            $GLOBALS['ts']['_user'] = !empty($this->uid) ? model('User')->getUserInfo($this->uid) : array();
        } else {
            $GLOBALS['ts']['_user'] = $GLOBALS['ts']['user'];
        }

        $res                      = M("zy_teacher")->where("is_del = 0 and uid=" . $this->mid)->find();
        $GLOBALS['ts']['teacher'] = $res ? 1 : 0;

        //获取注册方式
        $register_type = model('Xdata')->get('admin_Config:register');
        $this->assign('register_type', $register_type);

        $this->user['login'] =  $this->user['login'] ? hideStar($this->user['login']) : "未设置";
        $this->user['email'] =  $this->user['email'] ? hideStar($this->user['email']) : "未设置";

        $this->assign('mid', $this->mid); //登录者
        $this->assign('uid', $this->uid); //访问对象
        $this->assign('user', $this->user); //当前登录的人

        //获取未读私信消息数量
        $unreadnum = model('Message')->getUnreadMessageCount($this->mid);
        //获取未读的系统消息数量
        $systemnum = D('notify_message')->where('uid=' . $this->mid . ' and is_read=0')->count();
        //获取评论未读数
        $commentnum = D('ZyComment')->where(array('fid' => $this->mid, 'is_del' => 0, 'is_read' => 0))->count();

        if($this->mid &&($unreadnum || $systemnum || $commentnum)){
            $msg_black = 'block';
        } else {
            $msg_black = 'none';
        }
        $this->assign("msg_black", $msg_black);
        $this->assign("unreadnum", $unreadnum);
        $this->assign("systemnum", $systemnum);
        $this->assign("commentnum", $commentnum);

    }

    /**
     * 应用信息初始化
     *
     * @access private
     * @return void
     */
    private function initApp()
    {
        //是否为核心的应用
        if (in_array(APP_NAME, C('DEFAULT_APPS'))) {
            return true;
        }

        //加载后台已安装应用列表
        $GLOBALS['ts']['app'] = $this->app = model('App')->getAppByName(APP_NAME);

        if (empty($this->app) || !$this->app) {
            $this->error('此应用不存在');
            return false;
        }
        if ($this->app['status'] == 0) {
            $this->error('此应用已经关闭');
            return false;
        }
        Addons::hook('core_filter_init_app');
        return true;
    }

    /**
     * 重设访问对象的用户信息 主要用于重写等地方
     * @return void
     */
    public function reinitUser($uid = '')
    {
        if (empty($uid) || $this->mid == $uid) {
            return true;
        }

        $GLOBALS['ts']['uid']   = $_REQUEST['uid']   = $this->uid   = $uid;
        $GLOBALS['ts']['_user'] = model('User')->getUserInfo($this->uid);
        //当前用户的统计数据
        $GLOBALS['ts']['_userData'] = $userData = model('UserData')->getUserData($this->uid);
        $userCredit                 = model('Credit')->getUserCredit($this->uid);

        $this->assign('uid', $this->uid); //访问对象
        $this->assign('_userData', $userData);
        $this->assign('_userApp', $userApp);
        $this->assign('userCredit', $userCredit);
    }

    /**
     * 魔术方法 有不存在的操作的时候
     * @access public
     * @param string $method 方法名
     * @param array $parms
     * @return mix
     */
    public function __call($method, $parms)
    {
        if (0 === strcasecmp($method, ACTION_NAME)) {
            // 检查扩展操作方法
            $_action = C('_actions_');
            if ($_action) {
                // 'module:action'=>'callback'
                if (isset($_action[MODULE_NAME . ':' . ACTION_NAME])) {
                    $action = $_action[MODULE_NAME . ':' . ACTION_NAME];
                } elseif (isset($_action[ACTION_NAME])) {
                    // 'action'=>'callback'
                    $action = $_action[ACTION_NAME];
                }
                if (!empty($action)) {
                    call_user_func($action);
                    return;
                }
            }
            // 如果定义了_empty操作 则调用
            if (method_exists($this, '_empty')) {
                $this->_empty($method, $parms);
            } else {
                // 检查是否存在默认模版 如果有直接输出模版
                $this->display();
            }
        } elseif (in_array(strtolower($method), array('ispost', 'isget', 'ishead', 'isdelete', 'isput'))) {
            return strtolower($_SERVER['REQUEST_METHOD']) == strtolower(substr($method, 2));
        } else {
            throw_exception(__CLASS__ . ':' . "$method 找不到方法");
        }
    }

    /**
     * 模板Title
     * @access public
     * @param mixed $input 要
     * @return
     */
    public function setTitle($title = '')
    {
        Addons::hook('core_filter_set_title', $title);
        $this->assign('_title', $title);
    }

    /**
     * 模板keywords
     * @access public
     * @param mixed $input 要
     * @return
     */
    public function setKeywords($keywords = '')
    {
        $this->assign('_keywords', $keywords);
    }

    /**
     * 模板description
     * @access public
     * @param mixed $input 要
     * @return
     */
    public function setDescription($description = '')
    {
        $this->assign('_description', $description);
    }

    /**
     * 模板变量赋
     * @access protected
     * @param mixed $name 要显示的模板变量
     * @param mixed $value 变量的
     * @return void
     */
    public function assign($name, $value = '')
    {
        if (is_array($name)) {
            $this->tVar = array_merge($this->tVar, $name);
        } elseif (is_object($name)) {
            foreach ($name as $key => $val) {
                $this->tVar[$key] = $val;
            }

        } else {
            $this->tVar[$name] = $value;
        }
    }

    /**
     * 魔术方法：注册模版变量
     * @access protected
     * @param string $name 模版变量
     * @param mix $value 变量值
     * @return mixed
     */
    public function __set($name, $value)
    {
        $this->assign($name, $value);
    }

    /**
     * 取得模板显示变量的值
     * @access protected
     * @param string $name 模板显示变量
     * @return mixed
     */
    protected function get($name)
    {
        if (isset($this->tVar[$name])) {
            return $this->tVar[$name];
        } else {
            return false;
        }

    }

    /**
     * Trace变量赋值
     * @access protected
     * @param mixed $name 要显示的模板变量
     * @param mixed $value 变量的值
     * @return void
     */
    protected function trace($name, $value = '')
    {
        if (is_array($name)) {
            $this->trace = array_merge($this->trace, $name);
        } else {
            $this->trace[$name] = $value;
        }

    }

    /**
     * 模板显示
     * 调用内置的模板引擎显示方法
     * @access protected
     * @param string $templateFile 指定要调用的模板文件
     * 默认为空 由系统自动定位模板文件
     * @param string $charset 输出编码
     * @param string $contentType 输出类
     * @return voi
     */
    protected function display($templateFile = '', $charset = 'utf-8', $contentType = 'text/html')
    {
        //如果是后台
        if (APP_NAME == admin || strrpos(MODULE_NAME, 'Admin') === 0) {
            $templateFile = $templateFile;
        } else {
            $this->is_pc ? $templateFile : $templateFile = ($templateFile ?: ACTION_NAME) . "_w3g";
        }

        echo $this->fetch($templateFile, $charset, $contentType, true);
    }

    /**
     *  获取输出页面内容
     * 调用内置的模板引擎fetch方法
     * @access protected
     * @param string $templateFile 指定要调用的模板文件
     * 默认为空 由系统自动定位模板文件
     * @param string $charset 输出编码
     * @param string $contentType 输出类
     * @return strin
     */
    protected function fetch($templateFile = '', $charset = 'utf-8', $contentType = 'text/html', $display = false)
    {
        $this->assign('seo', $this->seo);
        $this->assign('appCssList', $this->appCssList);
        Addons::hook('core_display_tpl', array('tpl' => $templateFile, 'vars' => $this->tVar, 'charset' => $charset, 'contentType' => $contentType, 'display' => $display));
        return fetch($templateFile, $this->tVar, $charset, $contentType, $display);
    }

    /**
     * 操作错误跳转的快捷方
     * @access protected
     * @param string $message 错误信息
     * @param Boolean $ajax 是否为Ajax方
     * @return voi
     */
    protected function error($message, $ajax = false)
    {
        Addons::hook('core_filter_error_message', $message);
        $this->_dispatch_jump($message, 0, $ajax);
    }

    protected function page404($message)
    {
        $this->assign('site_closed', $this->site['site_closed']);
        $this->assign('message', $message);
        $this->display(THEME_PATH . '/page404.html');
    }
    /**
     * 操作成功跳转的快捷方
     * @access protected
     * @param string $message 提示信息
     * @param Boolean $ajax 是否为Ajax方
     * @return voi
     */
    protected function success($message, $ajax = false)
    {
        Addons::hook('core_filter_success_message', $message);
        $this->_dispatch_jump($message, 1, $ajax);
    }

    /**
     * Ajax方式返回数据到客户端
     * @access protected
     * @param mixed $data 要返回的数据
     * @param String $info 提示信息
     * @param boolean $status 返回状态
     * @param String $status ajax返回类型 JSON XML
     * @return void
     */
    protected function ajaxReturn($data, $info = '', $status = 1, $type = 'JSON', $referer = '')
    {
        // 保证AJAX返回后也能保存日志
        if (C('LOG_RECORD')) {
            Log::save();
        }

        $result            = array();
        $result['status']  = $status;
        $result['info']    = $info;
        $result['data']    = $data;
        $result['referer'] = $referer;
        if (empty($type)) {
            $type = C('DEFAULT_AJAX_RETURN');
        }

        if (strtoupper($type) == 'JSON') {
            // 返回JSON数据格式到客户端 包含状态信息
            header("Content-Type:text/html; charset=utf-8");
            exit(json_encode($result));
        } elseif (strtoupper($type) == 'XML') {
            // 返回xml格式数据
            header("Content-Type:text/xml; charset=utf-8");
            exit(xml_encode($result));
        } elseif (strtoupper($type) == 'EVAL') {
            // 返回可执行的js脚本
            header("Content-Type:text/html; charset=utf-8");
            exit($data);
        } else {
            // TODO 增加其它格式
        }
    }

    /**
     * Action跳转(URL重定向） 支持指定模块和延时跳转
     * @access protected
     * @param string $url 跳转的URL表达式
     * @param array $params 其它URL参数
     * @param integer $delay 延时跳转的时间 单位为秒
     * @param string $msg 跳转提示信息
     * @return void
     */
    protected function redirect($url, $params = array(), $delay = 0, $msg = '')
    {
        if (C('LOG_RECORD')) {
            Log::save();
        }

        $url = U($url, $params);
        redirect($url, $delay, $msg);
    }

    /**
     * 默认跳转操作 支持错误导向和正确跳转
     * 调用模板显示 默认为public目录下面的success页面
     * 提示页面为可配置 支持模板标签
     * @param string $message 提示信息
     * @param Boolean $status 状态
     * @param Boolean $ajax 是否为Ajax方式
     * @access private
     * @return void
     */
    private function _dispatch_jump($message, $status = 1, $ajax = false)
    {
        // 判断是否为AJAX返回
        if ($ajax || $this->isAjax()) {
            $data['jumpUrl'] = false;
            if ($this->get('jumpUrl')) {
                $data['jumpUrl'] = $this->get('jumpUrl');
            }
            $this->ajaxReturn($data, $message, $status);
        }
        // 提示标题
        $this->assign('msgTitle', $status ? '操作成功' : '操作失败');
        //如果设置了关闭窗口，则提示完毕后自动关闭窗口
        if ($this->get('closeWin')) {
            $this->assign('jumpUrl', 'javascript:window.close();');
        }

        $this->assign('status', $status); // 状态
        empty($message) && ($message = $status == 1 ? '操作成功' : '操作失败');
        $this->assign('message', $message); // 提示信息
        //保证输出不受静态缓存影响
        C('HTML_CACHE_ON', false);
        if ($status) {
            //发送成功信息
            // 成功操作后默认停留1秒
            if (!$this->get('waitSecond')) {
                $this->assign('waitSecond', "2");
            }

            // 默认操作成功自动返回操作前页面
            if (!$this->get('jumpUrl')) {
                $this->assign("jumpUrl", $_SERVER["HTTP_REFERER"]);
            }

            //sociax:2010-1-21
            //$this->display(C('TMPL_ACTION_SUCCESS'));
            if ($this->is_wap) {
                echo $this->fetch(THEME_PATH . '/success_w3g.html', $charset = 'utf-8', $contentType = 'text/html', true);
            } else {
                $this->display(THEME_PATH . '/success.html');
            }
        } else {
            //发生错误时候默认停留3秒
            if (!$this->get('waitSecond')) {
                $this->assign('waitSecond', "2");
            }

            // 默认发生错误的话自动返回上页
            if (!$this->get('jumpUrl')) {
                $this->assign('jumpUrl', "javascript:history.back(-1);");
            }

            //sociax:2010-1-21
            //$this->display(C('TMPL_ACTION_ERROR'));
            if ($this->is_wap) {
                echo $this->fetch(THEME_PATH . '/success_w3g.html', $charset = 'utf-8', $contentType = 'text/html', true);
            } else {
                $this->display(THEME_PATH . '/success.html');
            }
        }
        if (C('LOG_RECORD')) {
            Log::save();
        }

        // 中止执行  避免出错后继续执行
        exit;
    }

    /**
     * 是否AJAX请求
     * @access protected
     * @return bool
     */
    protected function isAjax()
    {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            if ('xmlhttprequest' == strtolower($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                return true;
            }

        }
        if (!empty($_POST[C('VAR_AJAX_SUBMIT')]) || !empty($_GET[C('VAR_AJAX_SUBMIT')]))
        // 判断Ajax方式提交
        {
            return true;
        }

        return false;
    }

    /**
     * 错误提示
     * @return void
     */
    public function mzError($msg, $url = '', $data = array())
    {
        $this->ajaxReturn($data, $msg, 0, 'JSON', $url);
    }

    /**
     * 成功提示
     * @return void
     */
    public function mzSuccess($msg, $url = '', $data = array())
    {
        $this->ajaxReturn($data, $msg, 1, 'JSON', $url);
    }

    public function _empty()
    {
        $this->assign('isAdmin', 1);
        $this->assign('jumpUrl', SITE_URL);
        $this->error('你访问的页面不存在！');
    }
	
	
	/**
     * 获取微信用户授权---账号存在即登录,不存在即创建用户
	 * @param string $invite_code  邀请码
     * @return bool
     */
	 public function getWxUserLogin($invite_code)
    {//session('weixin_user',null);exit;
    	$uid = M('login')->where(array('type_uid' => session('weixin_user')['original']['unionid'], 'type' => 'weixin'))->order('uid desc')->getField('uid');
			
		if($uid){
			$login = model('User')->where(['uid' => $uid])->getField('login');
			model('Passport')->loginLocalWithoutPassword($login);
		}
    	return;
        // 如果已经登陆,不进行微信授权验证
        if($_SESSION['mid']){
            return true;
        }
        //获取公众号Token
		$config_data = model('Xdata')->get('admin_Config:weixin');
		$config = [
			'app_id' => $config_data['app_id'],
			'secret' => $config_data['secret'],
		];
		$app      = new Application($config);
		$access_token = $app->access_token->getToken(true);

		//获取用户信息
		if(!session('weixin_user') && !isset($_GET['state'])){
			$weixin = new weixin();
			$weixin->getUrl(SITE_URL.'?invite_code='.$invite_code);exit;
			// $weixin->userInfo();
		}
        // 初始化用户信息
        /*$weixin = new weixin();
        $weixin->userInfo();
		$wx_openid = session('weixin_user')['original']['openid'];*/
//session('weixin_user',null);
		//获取用户关联公众号的状态
		// $params['query'] = [
		// 	'access_token'  => $access_token,
		// 	'openid'        => $wx_openid,
		// 	'lang'          => 'zh_CN',
		// ];
		// $client          = new Client();
		// $res             = $client->request('get', 'https://api.weixin.qq.com/cgi-bin/user/info', $params);
		// $res             = $res->getBody()->getContents();
		// $userInfo        = json_decode($res, true);

		//获取用户的邀请码
		if($invite_code){
			$invite_uid = model('User')->where(['invite_code'=>t($invite_code)])->getField('uid');
		}

		/*if($userInfo['subscribe'] == 1 && !$_SESSION['mid']){*/
			//判断用户是否存在
            $userInfo['unionid']     = session('weixin_user')['original']['unionid'];
            $userInfo['nickname']    = session('weixin_user')['original']['nickname'];
            $userInfo['headimgurl']  = session('weixin_user')['original']['headimgurl'];
            if(!$userInfo){
                redirect(U('basic/Passport/reg'));
            }
			$uid = M('login')->where(array('type_uid' => $userInfo['unionid'], 'type' => 'weixin'))->order('uid desc')->getField('uid');
			
			if($uid){
				$login = model('User')->where(['uid' => $uid])->getField('login');
				//通过分享公众号成为下线
				/*$binding_uid = model('User')->where(['uid' => $uid])->getField('binding_uid');
				if($_SESSION['invite_user'] && !$binding_uid){
					$data['binding_uid'] = $_SESSION['invite_user'] ?: 0;
					model('User')->where(['uid' => $uid])->save($data);
					unset($data);
					model('User')->cleanCache($uid);
				}*/
				//自动登录
				model('Passport')->loginLocalWithoutPassword($login);
			}else{
				return;
				// 审核与激活修改
				$map['is_active'] = 1;
				$map['is_audit']  = 1;
				$map['is_init']   = 1;
				$map['sex']       = 1;
				$map['mhm_id']    = OPEN_SCHOOL?D('School','school')->getDefaultSchol('id'):0;
                //判断用户名是否重复
                $uname = $userInfo['nickname'];
                if (!model('Register')->isValidName($uname)) {
                    $uname = $uname.rand(111, 999);
                }
				$map['uname']     = $uname;
				$map['login']     = $uname;
				//通过分享公众号成为下线
				$map['binding_uid'] = $invite_uid ?: 0;//$_SESSION['invite_user'] ?: 0;
				//其余字段
				$map['first_letter'] = getFirstLetter($uname);
				//如果包含中文将中文翻译成拼音
				if (preg_match('/[\x7f-\xff]+/', $map['uname'])) {
					//昵称和呢称拼音保存到搜索字段
					$map['search_key'] = $map['uname'] . ' ' . model('PinYin')->Pinyin($map['uname']);
				} else {
					$map['search_key'] = $map['uname'];
				}
				$map['login_num']   = 1;
				$map['reg_ip']      = get_client_ip();
				$map['ctime']       = time();
				$map['invite_code'] = substr(md5(time()),0,6);
                //生成默认密码
                $login_salt = rand(11111, 99999);
                $map['login_salt'] = $login_salt;
                $map['password']   = md5(md5('123456') . $login_salt);

				$uid = model('User')->add($map);
				if ($uid) {
                    $_SESSION['invite_user'] = $login_salt;
					unset($map);
					//同步微信用户头像
					$md5            = md5($uid);
					$saveAvatarPath = UPLOAD_PATH . '/avatar/' . substr($md5, 0, 2) . '/' . substr($md5, 2, 2) . '/' . substr($md5, 4, 2) . '/original.jpg';
					http_down($userInfo['headimgurl'], $saveAvatarPath);
					model('User')->cleanCache($uid);
					 
					// 添加至默认的用户组
					$userGroup = model('Xdata')->get('admin_Config:register');
					$userGroup = empty($userGroup['default_user_group']) ? C('DEFAULT_GROUP_ID') : $userGroup['default_user_group'];
					model('UserGroupLink')->domoveUsergroup($uid, implode(',', $userGroup));

					//绑定微信
					$login_id = M('login')->where(['uid' => $uid])->getField('login_id');
					$login_data = [
						'type_uid' => $userInfo['unionid'],
						'type'     => 'weixin',
					];
					if($login_id){
						M('login')->where(['uid' => $uid])->save($login_data);
					}else{
						$login_data['uid'] = $uid;
						M('login')->add($login_data);
					}
					unset($login_data);

					model('Register')->overUserInit($uid);   
					//自动登录
					model('Passport')->loginLocalWithoutPassword($uname);
				}
			}
		/*}else if($userInfo['subscribe'] == 0){
			if($invite_uid){
				$_SESSION['invite_user'] = $invite_uid;
                $this->assign('wx_follow', 1);
			}
		}*/
		
        // 登陆完成进行跳转
        $url = session('login_redirect_url') ?: SITE_URL;
        // 清除保存的登陆地址
        session('login_redirect_url',null);
        redirect($url);
    }
	
}; //类定义结束
