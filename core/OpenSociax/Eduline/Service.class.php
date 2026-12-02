<?php
namespace Eduline;

use Eduline\Request;
use Library\Mcrypt\McryptECB;

/**
 * ThinkSNS API接口抽象类
 * @author lenghaoran
 * @version TS3.0
 */
abstract class Service
{
    protected $data         = [];
    protected $decrypt_data = [];
    protected $site;
    protected $open_school = 0;
    protected $user_info   = 0;
    public static $encrypt = true;

    /**
     * 架构函数
     * @param boolean $location 是否本机调用，本机调用不需要认证
     * @return void
     */
    public function __construct($location = false)
    {
        $this->mid         = 0;
        $this->open_school = OPEN_SCHOOL;
        // 检测数据是否需要加密
        self::$encrypt = isset($_SERVER['HTTP_NOTENCRYPT']) ? false : true;
        if (self::$encrypt === false || C('API_DEBUG') || strpos($_GET['service_name'], 'config.') !== false) {
            $this->data = array_merge($this->data, $_REQUEST);
        } else {
            $_REQUEST = $_POST = $_GET = [];
        }

        //外部接口调用
        if ($location == false && !defined('DEBUG')) {
            // 是否传递了body
            if (self::$encrypt && isset($_SERVER['HTTP_EN_PARAMS']) && $_SERVER['HTTP_EN_PARAMS']) {
                $decrypt_str  = McryptECB::decrypt($_SERVER['HTTP_EN_PARAMS']);
                $decrypt_data = @json_decode($decrypt_str, true);
                if (!$decrypt_data && !is_array($decrypt_data)) {
                    $this->exitResponse(['error_code' => 401], 0, '数据解析失败', 401);
                }

                $this->decrypt_data = $this->data = $decrypt_data;
            }

            $this->verifyUser();
        } else {
            //本机调用
            $this->mid = @intval($_SESSION['mid']);
        }

        $GLOBALS['ts']['mid'] = $this->mid;

        //默认参数处理
        $this->since_id  = isset($this->data['since_id']) ? intval($this->data['since_id']) : '';
        $this->max_id    = isset($this->data['max_id']) ? intval($this->data['max_id']) : '';
        $this->page      = isset($this->data['page']) ? intval($this->data['page']) : 1;
        $this->count     = isset($this->data['count']) ? intval($this->data['count']) : 20;
        $this->user_id   = isset($this->data['user_id']) ? intval($this->data['user_id']) : 0;
        $this->user_name = isset($this->data['user_name']) ? h($this->data['user_name']) : '';
        $this->id        = isset($this->data['id']) ? intval($this->data['id']) : 0;

        // 给定分页参数
        $_REQUEST[C('VAR_PAGE')] = $this->page;
        // 限定返回数据格式
        $_REQUEST['format'] = isset($this->data['format']) ? $this->data['format'] : 'json';

        //接口初始化钩子
        Addons::hook('core_filter_init_api');

        //载入站点配置全局变量
        $this->initSite();

        //判断是否为机构
        $this->mhm_id = $_SERVER['HTTP_MHM_ID'] ?: ($this->data['mhm_id'] ?: 0);

        //控制器初始化
        if (method_exists($this, '_initialize')) {
            $this->_initialize();
        }

    }
    public function __get($name)
    {
        return $this->data[$name];
    }
    public function __set($name, $value)
    {
        $this->data[$name] = $value;
    }

    public function initSite()
    {
        $this->site = model('Xdata')->get('admin_Config:site');
    }
    /**
     * 用户身份认证
     * @return void
     */
    private function verifyUser()
    {
        $canaccess = false;
        //ACL访问控制
        // if (file_exists(SITE_PATH . '/config/api.inc.php')) {
        //     $acl = include SITE_PATH . '/config/api.inc.php';
        // }
        // if (!isset($acl['access'])) {
        //     $acl['access'] = array('Oauth/*' => true);
        // }

        // if (isset($acl['access'][MODULE_NAME . '/' . ACTION_NAME])) {
        //     $canaccess = (boolean) $acl['access'][MODULE_NAME . '/' . ACTION_NAME];
        // } elseif (isset($acl['access'][MODULE_NAME . '/*'])) {
        //     $canaccess = (boolean) $acl['access'][MODULE_NAME . '/*'];
        // } else {
        //     $canaccess = false;
        // }
        //$info = S('api_info');

        $request = Request::instance();

        $apiList      = model('Api')->loadApiList();
        $service_name = $request->param('service_name');
        $info         = isset($apiList[$service_name]) ? $apiList[$service_name] : [];

        if (!empty($info) && $info['is_auth'] == 0) {
            $canaccess = true;
        }
        @list($oauth_token, $oauth_token_secret) = explode(':', $_SERVER['HTTP_OAUTH_TOKEN']);
        //白名单无需认证
        if (!$canaccess) {
            //OAUTH_TOKEN认证
            if ($oauth_token && $oauth_token_secret) {
                $verifycode['oauth_token']        = h($oauth_token);
                $verifycode['oauth_token_secret'] = h($oauth_token_secret);
                $login                            = M('login')->where($verifycode)->find();
                if (isset($login['uid']) && $login['uid'] > 0) {
                    $this->mid       = (int) $login['uid'];
                    $_SESSION['mid'] = $this->mid;
                    $canaccess       = true;
                    // 校验APP唯一登陆
                    if ($this->data['only_login_key'] && !model('Passport')->checkOnlyLogin('app', $this->data['only_login_key'])) {
                        $this->exitResponse(['error_code' => 422], 0, '该账号已在其他端登录,请重新登录', 401);
                    }
                } else {
                    $canaccess = false;
                }
            }
        } else {
            if ($oauth_token && $oauth_token_secret) {
                $verifycode['oauth_token']        = h($oauth_token);
                $verifycode['oauth_token_secret'] = h($oauth_token_secret);
                $login                            = M('login')->where($verifycode)->find();
                if (isset($login['uid']) && $login['uid'] > 0) {
                    $this->mid       = (int) $login['uid'];
                    $_SESSION['mid'] = $this->mid;
                }
            }
        }
        if (!$canaccess) {
            $this->exitResponse(['error_code' => 401], 0, '认证失败', 401);
        }

    }

    // /**
    //  * 输出API认证失败信息
    //  * @return  object|json
    //  */
    // protected function verifyError()
    // {
    //     $message['message'] = '认证失败';
    //     $message['code']    = '00001';
    //     exit(json_encode($message));
    // }

    /**
     * 将返回数据解析成返回数据格式
     * @param  array|str $data 待返回的数据
     * @param  int $code 错误码
     * @param  string $msg  提示信息
     * @param  boolean $enrypt 是否加密返回
     * @return
     */
    public static function parseToData($data = null, $code = 0, $msg = 'ok', $http_code = 200, $encrypt = null)
    {
        $responseData = [
            'data' => $data,
            'code' => intval($code),
            'msg'  => $msg,
        ];
        if (self::$encrypt === true) {
            // 检测数据是否需要加密 API_ENCRYPT开启时不需要验证
            $encrypt = C('API_NOT_ENCRYPT') === true ? false : null;
        } else {
            $encrypt = false;
        }
        if ($http_code < 400 && $encrypt === null) {
            $request = Request::instance();

            $apiList      = model('Api')->loadApiList();
            $service_name = $request->param('service_name');
            $api_info     = isset($apiList[$service_name]) ? $apiList[$service_name] : [];
            // $api_info = S('api_info');
            $encrypt = ($api_info && $api_info['is_encrypt'] == 0) ? false : true;
        } else {
            $encrypt = false;
        }

        return ['data' => $responseData, 'http_code' => $http_code, 'encrypt' => $encrypt];
    }

    /**
     * api返回数据的标准格式
     * @param  [type] $data 待返回的数据
     * @param  [type] $code 错误码
     * @param  [type] $msg  提示信息
     * @return [json]       如果是本地调用返回数据数组.否则返回json
     */
    public static function exitResponse($data = null, $code = 0, $msg = 'ok', $http_code = 200, $send = true)
    {
        $responseData = self::parseToData($data, $code, $msg, $http_code);
        $format       = (isset($_REQUEST['format']) && in_array(strtolower($_REQUEST['format']), ['xml', 'json', 'jsonp'])) ? $_REQUEST['format'] : 'json';

        $responseData['encrypt'] && $responseData['data']['data'] = McryptECB::encrypt(json_encode($responseData['data']['data']));
        $response                                                 = Response::create($responseData['data'], $format)->code($http_code);
        if ($send === true) {
            return $response->send();
        }
        return $response;
    }

    //组合limit
    protected function _limit()
    {
        return ((($this->page - 1) * $this->count) . ',' . $this->count);
    }

    /**
     * @name 阿里支付
     * @packages protected
     */
    protected function alipay($args, $type = 'video')
    {
        if ($args['money_str']) {
            $args['money_str'] = str_replace("=>", "_+", $args['money_str']);
        }

        $notify_url = [
            'video'   => [
                'sync' => 'alipay_alinu.html',
                'pbps' => array('vid' => $args['vid'], 'sid' => $args['sid'], 'vtype' => $args['vtype'], 'coupon_id' => $args['coupon_id']),
            ],
            'account' => [
                'sync' => 'alipay_alinu_scvp.html',
                'pbps' => array('money_str' => $args['money_str']),
            ],
            'vip'     => [
                'sync' => 'alipay_alinu_scvp.html',
                'pbps' => array(),
            ],
            'goods'   => [
                'sync' => 'alipay_alinu_scvp.html',
                'pbps' => array(),
            ],
            'exams'   => [
                'sync' => 'alipay_alinu.html',
                'pbps' => array('vid' => $args['vid'], 'vtype' => $args['vtype']),
            ],
            'credit'  => [
                'sync' => 'alipay_alinu_scvp.html',
                'pbps' => array('credit' => $args['credit']),
            ],
        ];

        //设置支付的Data信息
        $bizcontent = array(
            "body"            => $args['subject'], //订单描述,
            "subject"         => $args['subject'], //订单名称
            "out_trade_no"    => $args['out_trade_no'], //商户网站订单系统中唯一订单号，必填
            "total_amount"    => $args['total_fee'], //(string),//付款金额 新版
            "product_code"    => 'QUICK_MSECURITY_PAY', //销售产品码，商家和支付宝签约的产品码，为固定值QUICK_MSECURITY_PAY
            'passback_params' => urlencode(jiami(json_encode($notify_url[$type]['pbps']))),
        );

        $notify_url = SITE_URL . '/' . $notify_url[$type]['sync'];

        //dump($bizcontent);
        $response = model('AliPay')->aliPayArouse($bizcontent, 'api', $notify_url);

        return [
            'ios'   => "alipay://alipayclient/?" . urlencode(json_encode(array('requestType' => 'SafePay', "fromAppUrlScheme" => "openshare", "dataString" => $response))),
            'basic' => $response,
        ];
    }

    /**
     * 微信支付
     */
    protected function wxpay($args, $type)
    {
        if ($args['money_str']) {
            $args['money_str'] = str_replace("=>", "_+", $args['money_str']);
        }
        $notify_url = [
            'video'   => [
                'sync' => 'appwxpay_sunu.html',
                'pbps' => array('vid' => $args['vid'], 'sid' => $args['sid'], 'vtype' => $args['vtype'], 'coupon_id' => $args['coupon_id']),
            ],
            'account' => [
                'sync' => 'appwxpay_success.html',
                'pbps' => array('money_str' => $args['money_str']),
            ],
            'vip'     => [
                'sync' => 'appwxpay_success.html',
                'pbps' => [],
            ],
            'goods'   => [
                'sync' => 'appwxpay_success.html',
                'pbps' => array(),
            ],
            'exams'   => [
                'sync' => 'appwxpay_sunu.html',
                'pbps' => array('vid' => $args['vid'], 'vtype' => $args['vtype']),
            ],
            'credit'  => [
                'sync' => 'appwxpay_success.html',
                'pbps' => array('credit' => $args['credit']),
            ],
        ];

        $attributes = [
            'body'         => isset($args['subject']) ? $args['subject'] : "{$this->site['site_keyword']}-购买",
            'out_trade_no' => "{$args['out_trade_no']}",
            'total_fee'    => "{$args['total_fee']}",
            'attach'       => urlencode(jiami(json_encode($notify_url[$type]['pbps']))),
        ];

        $notify_url = SITE_URL . '/' . $notify_url[$type]['sync'];

        $wxPay = model('WxPay')->wxPayArouse($attributes, 'api', $notify_url);

        //防与关键字冲突
        $wxPay['packages'] = $wxPay['package'];

        $return = [
            'ios'   => $wxPay,
            'basic' => $wxPay,
        ];

        return $return;
    }

    protected function lcnpay($args)
    {
        $re           = D('ZyRecharge', 'classroom');
        $out_trade_no = $args['out_trade_no'];
        $result       = $re->setThirdPartyNormalPaySuccess($out_trade_no, 0);

        if ($result) {
            $this_uid = $re->where('pay_pass_num = ' . $out_trade_no)->getField('uid');

            if (!D('ZyLearnc', 'classroom')->consume($this_uid, $args['total_fee'])) {
                $re->where(array('pay_pass_num' => $out_trade_no))->save(['status'=>0]);
                return "余额扣除失败"; //余额扣除失败，可能原因是余额不足
            }

            //自定义数据
            $vid               = intval($args['vid']);
            $vtype             = $args['vtype'];
            $coupon_id         = $args['coupon_id'];
            $map['uid']        = $this_uid;
            $map['pay_status'] = ['neq', 7];
            if ($args['sid']) {
                $map['course_hour_id'] = $args['sid'];
            } else {
                $map['course_hour_id'] = 0;
            }
            //查询订单支付类型
            if ($vtype == 'zy_video') {
                $map['video_id'] = $vid;
                $status_info     = M('zy_order_course')->where($map)->field('id,pay_status')->find();
                $relType         = "zy_order_course";
            } elseif ($vtype == 'zy_album') {
                $map['album_id'] = $vid;
                $status_info     = M('zy_order_album')->where($map)->field('id,pay_status')->find();
                $relType         = "zy_order_album";
            } elseif ($vtype == 'zy_live') {
                $map['live_id'] = $vid;
                $status_info    = M('zy_order_live')->where($map)->field('id,pay_status')->find();
                $relType        = "zy_order_live";
            } elseif ($vtype == 'zy_teacher') {
                $map['video_id'] = $vid;
                $status_info     = M('zy_order_teacher')->where($map)->field('id,pay_status')->find();
                $relType         = "zy_order_teacher";
            } elseif ($vtype == 'exams') {
                $map['paper_id'] = $vid;
                $status_info     = M('exams_paper_order')->where($map)->field('id,pay_status')->find();
                $relType         = "exams_paper_order";
            }elseif ($vtype == 'zy_classes') {
                $map['classes_id'] = $vid;
                $status_info    = M('zy_order_classes')->where($map)->field('id,pay_status')->find();
                $relType        = "zy_order_classes";
            }
            D('ZyLearnc', 'classroom')->addFlow($this_uid, 0, $args['total_fee'], "{$args['subject']}", $status_info['id'], $relType);

            if ( in_array($status_info['pay_status'], [3, 9]) ) {
                if ($coupon_id) {
                    M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                }
                return true;
            } else {
                $order_info = D('ZyService', 'classroom')->buyOperating($vid, $out_trade_no, $vtype, $args['sid'] ?:0);

                if ($order_info == 1) {
                    if ($coupon_id) {
                        M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                    }
                    return true;
                } else {
                    return "购买失败";
                }
            }
        } else {
            return "余额支付异常";
        }
    }

    /**
     * 充值卡充值余额
     */
    protected function cardpay($arge)
    {
        $coupon_model = D('Coupon', 'classroom');
        $res          = $coupon_model->grantCouponByCode($arge['card_number']);

        if ($res) {
            $coupon_info = $coupon_model->where(['code' => $arge['card_number']])->field('id,recharge_price')->find();
            //添加余额并加相关流水
            $learnc = D('ZyLearnc', 'classroom')->recharge($this->mid, $coupon_info['recharge_price']);
            if (!$learnc) {
                return false;
            }
            //D('ZyLearnc','classroom')->addFlow($this->mid, 1, $coupon_info['recharge_price'], '充值卡充值余额：' . $coupon_info['recharge_price'], $coupon_info['id'], 'coupon');
            D('ZyLearnc', 'classroom')->addFlow($this->mid, 1, $coupon_info['recharge_price'], '充值卡充值余额：' . $coupon_info['recharge_price'], $arge['out_trade_no'], 'zy_recharge');

            M('coupon_user')->where(['cid' => $coupon_info['id']])->setField('status', 1);

            $s['uid']   = $this->mid;
            $s['title'] = "使用充值卡充值余额成功";
            $s['body']  = "使用充值卡充值余额{$coupon_info['recharge_price']}成功";
            $s['ctime'] = time();
            model('Notify')->sendMessage($s);

            return true;
        } else {
            return $coupon_model->getError();
        }
    }
    /**
     * 404错误返回
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-03-07
     * @return   [type]                         [description]
     */
    public static function error404()
    {
        return self::parseToData(['error_code' => 404], 0, '该接口不存在', 404, false);
    }
}
