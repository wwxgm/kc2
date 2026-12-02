<?php
namespace App\home\Lib\Action;

use App\home\Lib\Action\CommonAction;
use EasyWeChat\Foundation\Application;
use Eduline\Addons;
use GuzzleHttp\Client;
use Library\BaiduAiFace\Service as BaiduAiFace;
use Library\Sms\Service as SmsService;

class UserAction extends CommonAction
{
    protected $base_config     = array();
    protected $gh_config       = array();
    protected $zshd_config     = array();
    protected $user            = array();
    protected $cc_video_config = array(); //定义cc配置
    protected $cc_config       = array();
    protected $wh_config       = array();
    protected $eeo_xbkConfig   = array();
    protected $tk_config       = array();
    protected $bjy_config      = array();
    protected $is_weixin       = false;

    /**
     * 初始化
     * @return void
     */
    public function _initialize()
    {
        $this->base_config     = model('Xdata')->get('live_AdminConfig:baseConfig');
        $this->gh_config       = model('Xdata')->get('live_AdminConfig:ghConfig');
        $this->zshd_config     = model('Xdata')->get('live_AdminConfig:zshdConfig');
        $this->cc_video_config = model('Xdata')->get('classroom_AdminConfig:ccyun');
        $this->cc_config       = model('Xdata')->get('live_AdminConfig:ccConfig');
        $this->wh_config       = model('Xdata')->get('live_AdminConfig:whConfig');
        $this->eeo_xbkConfig   = model('Xdata')->get('live_AdminConfig:eeo_xbkConfig');
        $this->tk_config       = model('Xdata')->get('live_AdminConfig:tkConfig');
        $this->bjy_config      = model('Xdata')->get('live_AdminConfig:bjyConfig');

        $this->user = $this->get('user');

        if ($this->user['uid'] == $this->mid) {
            $this->assign("is_me", true);
        }

        $this->assign("user_show_type", 'user');

        $learnInfo  = model('User')->findUserLearnInfo();
        $tmp        = getFollowCount(array($this->mid));
        $credit     = model('Credit')->getUserCredit($this->mid);
        $vusercount = M('zy_user_visitor')->where('fuid=' . $this->mid)->count();
        $is_teacher = D('ZyTeacher', 'classroom')->where('is_del=0 and uid=' . $this->mid)->getField('verified_status');

        $user_nav_conf = model("Xdata")->get("admin_Config:userCenterNav");
        $pc_nav        = $user_nav_conf['PC'];
        $h5_nav        = $user_nav_conf['H5'];
        $pc_nav        = array_combine($pc_nav, $pc_nav);
        $h5_nav        = array_combine($h5_nav, $h5_nav);

        $this->assign("is_teacher", $is_teacher);
        $this->assign("learn", $learnInfo);
        $this->assign("tmp", $tmp);
        $this->assign("credit", $credit);
        $this->assign("vusercount", $vusercount);
        $this->assign("pc_nav", $pc_nav);
        $this->assign("h5_nav", $h5_nav);
        $this->assign('action_name', ACTION_NAME);

        $this->is_weixin = strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false;
        $this->assign('is_weixin', $this->is_weixin);
        parent::_initialize();
    }

    public function index()
    {
        $uid   = $this->mid;
        $limit = 3;
        //拼接两个表名
        $vtablename   = C('DB_PREFIX') . 'zy_video';
        $order_course = C('DB_PREFIX') . 'zy_order_course';
        $order_live   = C('DB_PREFIX') . 'zy_order_live';

        //拼接字段
        $fields = "oc.learn_status,oc.uid as ouid,oc.id as oid,oc.time_limit,";
        $fields .= "v.uid,v.teacher_id,v.mhm_id,v.video_title,v.video_category,v.id,v.video_binfo,";
        $fields .= "v.v_price,v.vip_level,v.is_charge,v.is_tlimit,v.endtime,v.starttime,v.limit_discount,v.endtime,";
        $fields .= "v.cover,v.video_order_count,v.video_order_count_mark,v.ctime,v.t_price";
        //不是通过套餐购买的
        $where      = "oc.is_del=0  and oc.order_album_id=0 and oc.pay_status=3 and oc.uid={$uid}";
        $video_data = M('zy_order_course oc')->join("{$vtablename} v on oc.video_id=v.id")->where($where)->field($fields)->findPage($limit);

        foreach ($video_data['data'] as &$val) {
            $val['mz_price']     = getPrice($val, $this->mid, true, true);
            $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
            if ($this->open_school) {
                $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                $val['school_title'] = $school_info['title'];
                $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
            }
            $val['time_limit'] = ($val['time_limit'] == 0) ? "永久有效" : date('Y-m-d', $val['time_limit']) . "前有效";
            //计算营销数据
            $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
        }
        unset($val);
        $fields_live = "ol.learn_status,v.uid,ol.id as oid,ol.time_limit,";
        $fields_live .= "v.teacher_id,v.mhm_id,v.video_title,v.video_category,v.id,v.video_binfo,";
        $fields_live .= "v.v_price,v.vip_level,v.is_charge,v.is_tlimit,";
        $fields_live .= "v.endtime,v.starttime,v.limit_discount,v.endtime,";
        $fields_live .= "v.cover,v.video_order_count,v.video_order_count_mark,v.ctime,v.t_price";

        $where_live = "ol.is_del=0 and ol.order_album_id=0 and ol.pay_status=3 and ol.uid={$uid}";
        $live_data  = M('zy_order_live ol')->join("{$vtablename} v on ol.live_id=v.id")->where($where_live)->field($fields_live)->findPage($limit);

        foreach ($live_data['data'] as &$val) {
            $val['mz_price']     = getPrice($val, $this->mid, true, true);
            $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
            if ($this->open_school) {
                $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                $val['school_title'] = $school_info['title'];
                $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
            }
            $val['time_limit'] = ($val['time_limit'] == 0) ? "永久有效" : date('Y-m-d', $val['time_limit']) . "前有效";
            //计算营销数据
            $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
        }
        unset($val);
        //邀请码
        $code       = model('User')->where(['uid' => $this->mid])->getField('invite_code');
        $invite_url = U('basic/Passport/reg', ['invite_code' => $code]);
        // 卡券
        $coupon     = D('Coupon', 'classroom')->getUserCouponList(['uid' => $this->mid, 'coupon_type' => 0]);
        // 订单数
        $order_map     = ['is_del'=>0, 'pay_status'=>3, 'uid'=>$uid];
        $order_album   = M('zy_order_album')->where($order_map)->count();
        $order_classes = M('zy_order_classes')->where($order_map)->count();
        $order_line    = M('zy_order_teacher')->where($order_map)->count();
        $videocount    = intval($order_album + $order_classes + $order_line + $video_data['count'] + $live_data['count']);
        // 关注的讲师和学员数
        $followcount   = M('user_follow')->where(['uid'=>$uid])->count();

        $this->assign("coupon_count", $coupon['count']);
        $this->assign("invite_url", $invite_url);
        $this->assign('video_data', $video_data);
        $this->assign('live_data', $live_data);
        $this->assign('videocount', $videocount);
        $this->assign('followcount', $followcount);
        $this->assign('uid', $uid);
		// 测试用
        if($_GET['aaa']){
            $this->display('index1');
        }else{
           $this->display(); 
        }
        
    }

    public function recharge()
    {
        $pay_config = model('Xdata')->get("admin_Config:payConfig");

        if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') && in_array('wxpay', $pay_config['pay'])) {
            model('WxPay')->getWxUserInfo($_GET['code'], SITE_URL . '/my/recharge.html');
        }

        if ($this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
            $this->assign('is_wx', true);
        }

        $data = M('zy_learncoin')->where(array('uid' => $this->mid))->find();
        if ($data['vip_type'] > 0 && $data['vip_expire'] >= time()) {
            $vip_info             = M('user_vip')->where('is_del=0 and id=' . $data['vip_type'])->find();
            $data['vip_type_txt'] = $vip_info['title'];
            $data['vip_expire']   = $data['vip_expire'] > 0 ? date('Y-m-d H:i', $data['vip_expire']) : '';
            $map['sort']          = array('egt', $vip_info['sort']);
        } else {
            $data['vip_type'] = 0;
        }
        $data['balance'] = floatval($data['balance']);
        $map['is_del']   = 0;
        $user_vip        = M('user_vip')->where($map)->order('sort asc')->select();
        foreach ($user_vip as &$v) {
            $v['h5_icon'] = getAttachUrlByAttachId($v['h5_icon']);
        }
        unset($v);
        $payConfig = model('Xdata')->get("admin_Config:payConfig");

        //支付方式处理
        $payopt       = ['支付宝支付' => 'alipay', '微信支付' => 'wxpay', '余额支付' => 'lcnpay'];
        $payConfigKey = [];
        foreach ($payConfig['pay'] as $k => $v) {
            array_search($v, $payopt) && $payConfigKey[array_search($v, $payopt)] = $v;
        }
        $this->assign('payWay', $payConfigKey);
        $this->assign('payConfig', $payConfig);
        $this->assign('learnc', $data);
        $this->assign('user_vip', $user_vip);
        $this->display();
    }

    public function buyConcurrent()
    {

        $res = M('Concurrent')->where("id = 1")->select();
        foreach ($res as $val) {
            $onemprice   = $val['onemprice'];
            $threemprcie = $val['threemprcie'];
            $sixmprice   = $val['sixmprice'];
            $oneyprice   = $val['oneyprice'];
        }
        $this->assign('onemprice', $onemprice);
        $this->assign('threeprcie', $threemprcie);
        $this->assign('sixmprice', $sixmprice);
        $this->assign('oneyprice', $oneyprice);

        $this->display();
    }

    //用户账户余额管理
    public function account()
    {
        $account            = M('zy_learncoin')->where('uid = ' . $this->mid)->find();
        $account['balance'] = $account['balance'] ? floatval($account['balance']) : 0.00;
        $this->assign('userLearnc', $account);

        //选择模版
        $tab  = intval($_GET['tab']);
        $tpls = array('index', 'income', 'pay', 'take_list', 'take', 'recharge', 'integral_list');
        if (!isset($tpls[$tab])) {
            $tab = 0;
        }

        $method = 'account_' . $tpls[$tab];
        if (method_exists($this, $method)) {
            $this->$method();
        }

        if ($tab == 0) {
            //读取系统设置的支付方式&支付配置
            $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
            $rechange_default = array_filter(explode("\r\n", $split_score['rechange_default']));
            foreach ($rechange_default as &$val) {
                $val = array_filter(explode('=>', $val));
            }
            unset($val);
            $payConfig = model('Xdata')->get("admin_Config:payConfig");

            $this->assign('rechange_default', $rechange_default);
            $this->assign('payConfig', $payConfig);

            if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') && in_array('wxpay', $pay_config['pay'])) {
                model('WxPay')->getWxUserInfo($_GET['code'], SITE_URL . '/my/account.html');
            }

            if ($this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                $this->assign('is_wx', true);
            }
            //支付方式处理
            $payopt       = ['支付宝支付' => 'alipay', '微信支付' => 'wxpay', '充值卡支付' => 'cardpay'];
            $payConfigKey = [];
            foreach ($payConfig['pay'] as $k => $v) {
                array_search($v, $payopt) && $payConfigKey[array_search($v, $payopt)] = $v;
            }
            $this->assign('payWay', $payConfigKey);

        }

        $this->assign('tab', $tab);
        if ($this->is_wap) {
            $templateFile = "account/{$tpls[$tab]}_w3g";
            echo $this->fetch($templateFile, 'utf-8', 'text/html', true);
        } else {
            $this->display("account/{$tpls[$tab]}");
        }
    }

    //余额流水记录
    protected function account_integral_list()
    {
        $map = array('uid' => $this->mid); //获取用户id

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $data = D('ZyLearnc', 'classroom')->flowModel->where($map)->order('ctime DESC,id DESC')->findPage(12);
        foreach ($data['data'] as $key => &$value) {
            switch ($value['type']) {
                case 0:$value['type'] = "消费";
                    break;
                case 1:$value['type'] = "充值";
                    break;
                case 2:$value['type'] = "冻结";
                    break;
                case 3:$value['type'] = "解冻";
                    break;
                case 4:$value['type'] = "冻结扣除";
                    break;
                case 5:$value['type'] = "分成收入";
                    break;
                case 6:$value['type'] = "增加积分";
                    break;
                case 7:$value['type'] = "扣除积分";
                    break;
            }
        }
        unset($value);
        $total = D('ZyLearnc', 'classroom')->flowModel->where($map)->sum('num') ?: 0;
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //余额充值记录
    protected function account_recharge()
    {
        $map = array('uid' => $this->mid); //获取用户id

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $map['status'] = array('gt', 0);
        $data          = D('ZyRecharge', 'classroom')->where($map)->order('stime DESC,id DESC')->findPage(12);
        $total         = D('ZyRecharge', 'classroom')->where($map)->sum('money');
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //余额营收记录
    protected function account_income()
    {
        $map = array('muid' => $this->mid);

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $data  = D('ZyOrderCourse', 'course')->where($map)->order('ctime DESC,id DESC')->findPage(12);
        $total = D('ZyOrderCourse', 'course')->where(array('muid' => $this->mid))->sum('user_num');
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //余额支付记录
    protected function account_pay()
    {
        $map = array('uid' => $this->mid);

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $data  = D('ZyOrderCourse', 'course')->where($map)->order('ctime DESC,id DESC')->findPage(12);
        $total = D('ZyOrderCourse', 'course')->where(array('uid' => $this->mid))->sum('price');
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //余额申请提现页面
    protected function account_take()
    {
        $card = D('ZyBcard', 'classroom')->getUserOnly($this->mid);
        if (!$card) {
            $this->assign('isAdmin', 1);
            $this->assign('jumpUrl', U('home/User/card'));
            $this->error('请先绑定银行卡！');exit;
        }
        //申请提现
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $num    = intval($_POST['num']);
            $result = D('ZyService', 'classroom')->applyWithdraw(
                $this->mid, $num, $card['id']);
            if (true === $result) {
                $this->ajaxReturn(null, '', true);
            } else {
                $this->ajaxReturn(null, $result, false);
            }
            exit;
        }
        $ZyWithdraw = D('ZyWithdraw');
        $data       = $ZyWithdraw->getUnfinished($this->mid, 1);
        //读取系统配置的客服电话
        $tel           = M('system_data')->where("`list`='admin_config' AND `key`='site'")->field('value')->find();
        $system_config = unserialize($tel['value']);
        $this->assign('sys_tel', $system_config['sys_tel']);
        $this->assign('data', $data);
    }

    //余额申请提现列表页面
    protected function account_take_list()
    {
        if (!empty($_GET['id'])) {
            $id     = intval($_GET['id']);
            $result = D('ZyService', 'classroom')->setWithdrawStatus($id, $this->mid, 4);
            if (true === $result) {
                $this->ajaxReturn(null, null, true);
            } else {
                $this->ajaxReturn(null, $result, false);
            }
            exit;
        }

        $map['uid']   = $this->mid;
        $map['wtype'] = 2;

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }

        $data = D('ZyWithdraw')->order('ctime DESC, id DESC')
            ->where($map)->findPage(12);

        $total = D('ZyWithdraw')->where(array('uid' => $this->mid, 'status' => 2, 'wtype' => 1))->sum('wnum');
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //用户账户收入余额
    public function spilt()
    {
        $spilt            = D('ZySplit', 'classroom')->where(['uid' => $this->mid])->field('balance,frozen')->find();
        $spilt['balance'] = floatval($spilt['balance']);
        $spilt['frozen']  = floatval($spilt['frozen']);
        $spilt['total']   = floatval(($spilt['balance'] * 100 + $spilt['frozen'] * 100) / 100);

        $this->assign('spilt', $spilt);
        //选择模版
        $tab  = intval($_GET['tab']);
        $tpls = array('index', 'integral_list', 'take', 'take_list');
        if (!isset($tpls[$tab])) {
            $tab = 0;
        }

        $method = 'spilt_' . $tpls[$tab];
        if (method_exists($this, $method)) {
            $this->$method();
        }

        if ($tab == 0) {
            $card_list = D('ZyBcard', 'classroom')->getUserBcard($this->mid, 'id,accounttype,account,accountmaster');
            if ($card_list) {
                foreach ($card_list as $key => &$val) {
                    $val['card_info'] = $val['accounttype'] . " " . substr($val['account'], -4); //$val['accounttype']."(".hideStar($val['account']).")";
                }
                unset($val);
                //$this->assign('card_id', $card_list[0]['id']);
                $this->assign('card_list', $card_list);
            } else {
                $this->assign('card_info', "未绑定");
            }
            $alipay_info = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->field('id,account,accountmaster')->find();

            if ($alipay_info) {
                $alipay_info['accountmaster'] = hideStar($alipay_info['accountmaster']);
                $alipay_info['account']       = hideStar($alipay_info['account']);

                $this->assign('alipay_info', $alipay_info);
            } else {
                $alipay_info['account'] = "未绑定";
                $this->assign('alipay_info', $alipay_info);
            }
            $recharge_intoConfig = model('Xdata')->get("admin_Config:rechargeIntoConfig");
            $withdraw_basenum    = $recharge_intoConfig['withdraw_basenum'];
            $account_balance     = M('zy_learncoin')->where(['uid' => $this->mid])->getField('balance');
            $payConfig           = model('Xdata')->get("admin_Config:payConfig");

            //支付方式处理
            $payopt       = ['支付宝支付' => 'alipay', '微信支付' => 'wxpay', '余额支付' => 'lcnpay'];
            $payConfigKey = [];
            foreach ($payConfig['pay'] as $k => $v) {
                array_search($v, $payopt) && $payConfigKey[array_search($v, $payopt)] = $v;
            }

            $this->assign('payConfig', $payConfig);
            $this->assign('account_balance', $account_balance ? floatval($account_balance) : 0.00);
            $this->assign('withdraw_basenum', $withdraw_basenum);
            $this->assign('payWay', $payConfigKey);
        }

        $this->assign('tab', $tab);
        if ($this->is_wap) {
            $templateFile = "spilt/{$tpls[$tab]}_w3g";
            echo $this->fetch($templateFile, 'utf-8', 'text/html', true);
        } else {
            $this->display("spilt/{$tpls[$tab]}");
        }
    }

    //支付宝账户
    public function alipay()
    {
        $alipay_info = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->field('id,account,accountmaster')->find();

        if ($alipay_info) {
            $alipay_info['account']       = hideStar($alipay_info['account']);
            $alipay_info['accountmaster'] = hideStar($alipay_info['accountmaster']);
        }

        $this->assign('alipay_info', $alipay_info);
        $this->display();
    }

    //绑定、修改支付宝账号
    public function saveAlipay()
    {
        $real_name      = t($_POST['real_name']);
        $alipay_account = t($_POST['alipay_account']);
        if (!$real_name) {
            $this->ajaxReturn([], '请输入真实姓名', 0);
        }
        if (!$alipay_account) {
            $this->ajaxReturn([], '请输入支付宝账号', 0);
        }

        $email = "/^[a-z0-9]+([._\\-]*[a-z0-9])*@([a-z0-9]+[-a-z0-9]*[a-z0-9]+.){1,63}[a-z0-9]+$/";
        if (!preg_match(\Model\ValidateModel::get('phone'), $alipay_account) && !preg_match($email, $alipay_account)) {
            $this->ajaxReturn([], '请输入正确的支付宝账号', 0);
        }

        $data['uid']           = $this->mid;
        $data['account']       = $alipay_account;
        $data['accountmaster'] = $real_name;
        $data['accounttype']   = "alipay";

        $is_bond = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->getField('id');

        if (!$is_bond) {
            $res = D('ZyBcard', 'classroom')->add($data);
        } else {
            $res = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->save($data);
        }
        if ($res) {
            $this->ajaxReturn([], '操作成功', 1);
        } else {
            $this->ajaxReturn([], '操作失败', 0);
        }
    }

    //删除绑定支付宝账号
    public function doBondAlipay()
    {
        $bond = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->delete();

        if ($bond) {
            $this->ajaxReturn([], '解绑成功', 1);
        } else {
            $this->ajaxReturn([], '解绑失败', 0);
        }
    }

    //处理收入 转为余额/提现
    public function applySpiltWithdraw($tw_type = null, $exchange_balance = null)
    {
        $tw_type          = $tw_type ?: t($_POST['tw_type']);
        $exchange_balance = $exchange_balance ?: intval($_POST['exchange_balance']);

        if ($tw_type == 'lcnpay') {
            //收入兑换余额
            $balance = D('ZySplit', 'classroom')->where(['uid' => $this->mid])->getField('balance');

            if ($exchange_balance < 1) {
                $this->mzError('兑换的数量最少为1');
            }

            if (!floatval($balance)) {
                $this->mzError('您暂无可兑换的收入');
            }
            unset($balance);

            if (!D('ZySplit', 'classroom')->isSufficient($this->mid, $exchange_balance)) {
                $this->mzError('您的收入余额不够此次兑换的数量');
            }

            //扣除分成收入
            $consume = D('ZySplit', 'classroom')->consume($this->mid, $exchange_balance);
            if (!$consume) {
                $this->mzError('出错了，请稍后再试');
            }
            $split_flow = D('ZySplit', 'classroom')->addFlow($this->mid, 0, $exchange_balance, '转账为余额：' . $exchange_balance, '', 'zy_learncoin_flow');

            //添加余额并加相关流水
            $learnc = D('ZyLearnc', 'classroom')->recharge($this->mid, $exchange_balance);
            if ($learnc) {
                $learnc_flow = D('ZyLearnc', 'classroom')->addFlow($this->mid, 1, $exchange_balance, '收入转账为余额：' . $exchange_balance, $split_flow, 'zy_split_balance');
                D('ZySplit', 'classroom')->flowModel->where(['id' => $split_flow])->save(['rel_id' => $learnc_flow]);

                $this->mzSuccess("转账成功");
            } else {
                $this->mzError("转账失败");
            }
        } else if ($tw_type == 'unionpay') {
            //$this->mzError("暂不支持提现至银行卡");
            //申请提现-银行卡
            $card = D('ZyBcard', 'classroom')->getUserOnly($this->mid);
            if (!$card[0]) {
                $this->mzError("请先绑定银行卡");
            }
            $card_id = intval($_POST['card_id']);

            $recharge_intoConfig = model('Xdata')->get("admin_Config:rechargeIntoConfig");
            $withdraw_basenum    = $recharge_intoConfig['withdraw_basenum'];

            if ($exchange_balance < 0 || $exchange_balance < $withdraw_basenum || $exchange_balance % $withdraw_basenum != 0) {
                $this->mzError("只允许提现为{$withdraw_basenum}的倍数");
            }

            $result = D('ZyService', 'classroom')->applySpiltWithdraw($this->mid, $exchange_balance, $card_id);

            if (true === $result) {
                $this->mzSuccess("提现申请成功，请等待审核");
            } else {
                $info = $this->getResultText($result);
                $this->mzError($info);
            }
        } else if ($tw_type == 'alipay') {
            //申请提现-支付宝
            $card = D('ZyBcard', 'classroom')->getUserOnlyAliAccount($this->mid);
            if (!$card) {
                $this->mzError("请先绑定支付宝");
            }

            $recharge_intoConfig = model('Xdata')->get("admin_Config:rechargeIntoConfig");
            $withdraw_basenum    = $recharge_intoConfig['withdraw_basenum'];

            if ($exchange_balance < 0 || $exchange_balance < $withdraw_basenum || $exchange_balance % $withdraw_basenum != 0) {
                $this->mzError("只允许提现为{$withdraw_basenum}的倍数");
            }

            $result = D('ZyService', 'classroom')->applySpiltWithdraw($this->mid, $exchange_balance, $card['id']);

            if (true === $result) {
                $this->mzSuccess("提现申请成功，请等待审核");
            } else {
                $info = $this->getResultText($result);
                $this->mzError($info);
            }
        } else if ($tw_type == 'wxpay') {
            // 微信提现
            $weixin_mpuser = session('weixin_mpuser');
            if (!$weixin_mpuser) {
                $this->mzError('请重新授权微信提现账号');
            }
            $ext_arr = [
                'wallet_code' => 1,
                'ext_data'    => [
                    'type_text'     => '微信',
                    'account'       => $weixin_mpuser['id'],
                    'accountmaster' => $weixin_mpuser['nickname'],
                ],
            ];
            $result = D('ZyService', 'classroom')->applySpiltWithdraw($this->mid, $exchange_balance, 0, 2, $ext_arr);
            if (true === $result) {
                session('weixin_mpuser', null);
                $this->mzSuccess("提现申请成功，请等待审核");
            } else {
                $info = $this->getResultText($result);
                $this->mzError($info);
            }
        }
    }

    protected function getResultText($result_code)
    {
        switch ($result_code) {
            case 1:
                $info = "申请提现的收入余额不是系统指定的倍数，或小于0";
                break;
            case 2:
                $info = "没有找到用户对应的提现银行卡/账户";
                break;
            case 3:
                $info = "有未完成的提现记录，需要等待完成";
                break;
            case 4:
                $info = "余额转冻结失败：可能是余额不足";
                break;
            case 5:
                $info = "提现记录添加失败";
                break;
        }
        return $info;
    }

    //分成收入流水记录
    protected function spilt_integral_list()
    {
        $map = array('uid' => $this->mid); //获取用户id

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $data = D('ZySplit', 'classroom')->flowModel->where($map)->order('ctime DESC,id DESC')->findPage(12);
        foreach ($data['data'] as $key => &$value) {
            switch ($value['type']) {
                case 0:$value['type'] = "消费";
                    break;
                case 1:$value['type'] = "充值";
                    break;
                case 2:$value['type'] = "冻结";
                    break;
                case 3:$value['type'] = "解冻";
                    break;
                case 4:$value['type'] = "冻结扣除";
                    break;
                case 5:$value['type'] = "分成收入";
                    break;
                case 6:$value['type'] = "增加积分";
                    break;
                case 7:$value['type'] = "扣除积分";
                    break;
                case 8:$value['type'] = "分销分成收入";
                    break;
            }
        }
        unset($value);
        $total = D('ZySplit', 'classroom')->flowModel->where($map)->sum('num') ?: 0;
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //分成收入申请提现页面
    protected function spilt_take()
    {
        $card = D('ZyBcard', 'classroom')->getUserOnly($this->mid);
        if (!$card) {
            $this->assign('isAdmin', 1);
            $this->assign('jumpUrl', U('home/User/card'));
            $this->error('请先绑定银行卡！');exit;
        }
        //申请提现
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $num    = intval($_POST['num']);
            $result = D('ZyService', 'classroom')->applySpiltWithdraw(
                $this->mid, $num, $card['id']);
            if (true === $result) {
                $this->ajaxReturn(null, '', true);
            } else {
                $this->ajaxReturn(null, $result, false);
            }
            exit;
        }
        $ZyWithdraw          = D('ZyWithdraw');
        $data                = $ZyWithdraw->getUnfinished($this->mid, 2);
        $recharge_intoConfig = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $withdraw_basenum    = $recharge_intoConfig['withdraw_basenum'];

        $this->assign('withdraw_basenum', $withdraw_basenum);
        $this->assign('data', $data);
    }

    //分成收入申请提现列表页面
    protected function spilt_take_list()
    {
        if ($_GET['id']) {
            $id     = intval($_GET['id']);
            $result = D('ZyService', 'classroom')->setWithdrawStatus($id, $this->mid, 4);
            if ($result === true) {
                $this->ajaxReturn(null, null, true);
            } else {
                $this->ajaxReturn(null, $result, false);
            }
            exit;
        }

        $map['uid']   = $this->mid;
        $map['wtype'] = 2;

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }

        $data = D('ZyWithdraw')->order('ctime DESC, id DESC')
            ->where($map)->findPage(12);

        $total = D('ZyWithdraw')->where(array('uid' => $this->mid, 'status' => 2, 'wtype' => 2))->sum('wnum');
        $this->assign('data', $data);
        $this->assign('total', $total ?: 0);
    }

    //积分
    public function credit()
    {
        $credit          = M('credit_user')->where('uid = ' . $this->mid)->find();
        $credit['score'] = is_int($credit['score']) ? intval($credit['score']) : round($credit['score'], 2);
        $this->assign('userLearnc', $credit);

        if ($this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
            $this->assign('is_wx', true);
        }

        //选择模版
        $tab  = intval($_GET['tab']);
        $tpls = array('index', 'income', 'pay', 'take_list', 'take', 'recharge', 'integral_list', 'exchange_record');
        if (!isset($tpls[$tab])) {
            $tab = 0;
        }

        $method = 'credit_' . $tpls[$tab];
        if (method_exists($this, $method)) {
            $this->$method();
        }

        if ($tab == 0) {
            $account['learn'] = D('ZyLearnc', 'classroom')->where(['uid' => $this->mid])->getField('balance') ?: 0;
            $account['split'] = D('ZySplit', 'classroom')->where(['uid' => $this->mid])->getField('balance') ?: 0;
            $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
            $sple_score       = array_filter(explode(':', $split_score['sple_score']))[1] / array_filter(explode(':', $split_score['sple_score']))[0];

            $this->assign('sple_score', $sple_score);
            $this->assign('split_score_pro', $split_score['sple_score']);
            $this->assign('account', $account);
        }

        $payConfig = model('Xdata')->get("admin_Config:payConfig");
        $this->assign('payConfig', $payConfig);

        //支付方式处理
        $payopt       = ['支付宝支付' => 'alipay', '微信支付' => 'wxpay', '余额支付' => 'lcnpay'];
        $payConfigKey = [];
        foreach ($payConfig['pay'] as $k => $v) {
            array_search($v, $payopt) && $payConfigKey[array_search($v, $payopt)] = $v;
        }
        $this->assign('payWay', $payConfigKey);

        if ($this->is_wap) {
            $templateFile = "credit/{$tpls[$tab]}_w3g";
            echo $this->fetch($templateFile, 'utf-8', 'text/html', true);
        } else {
            $this->display("credit/{$tpls[$tab]}");
        }
    }

    //充值积分
    public function rechargeScore()
    {
        if (!$this->mid) {
            $this->mzError('请先登录');
        }
        $type           = t($_POST['re_type']);
        $exchange_score = intval(t($_POST['exchange_score']));
        if ($exchange_score < 1) {
            $this->mzError('充值的数量最少为1');
        }
        //系统设置的计算分成、余额与积分的比例值
        $split_score = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $sple_score  = array_filter(explode(':', $split_score['sple_score']))[1] / array_filter(explode(':', $split_score['sple_score']))[0];

        //需要扣除的余额/收入
        $exchange_balance = $exchange_score / $sple_score;

        if ($type == 'lcnpay') {
            $mod     = D('ZyLearnc', 'classroom');
            $type_cn = '余额';
            $this->_rechargeScore($mod, $type_cn, $exchange_balance, $exchange_score);
        } else if ($type == 'spipay') {
            $mod     = D('ZySplit', 'classroom');
            $type_cn = '收入';
            $this->_rechargeScore($mod, $type_cn, $exchange_balance, $exchange_score);
        } else if ($type == 'alipay') {

        }
    }

    private function _rechargeScore($mod, $type, $exchange_balance, $exchange_score)
    {
        $balance = $mod->where(['uid' => $this->mid])->getField('balance');
        if (!floatval($balance)) {
            $this->mzError('您暂无可充值的收入');
        }
        unset($balance);
        // 检查收入/余额是否充足
        if (!$mod->isSufficient($this->mid, $exchange_balance)) {
            $this->mzError('您的' . $type . '不够此次充值的数量');
        }
        //扣除分成收入
        $consume = $mod->consume($this->mid, $exchange_balance);
        if (!$consume) {
            $this->mzError('出错了，请稍后再试');
        }
        //加相关分成扣除流水
        $flow = $mod->addFlow($this->mid, 0, $exchange_balance, '充值为积分：' . $exchange_score, '', 'credit_user_flow');
        //添加积分并加相关流水
        $credit = model('Credit')->recharge($this->mid, $exchange_score);
        if ($credit) {
            $credit_flow = model('Credit')->addCreditFlow($this->mid, 1, $exchange_score, $flow, 'zy_split_balance', $type . '充值积分：' . $exchange_score);
            $mod->flowModel->where(['id' => $flow])->save(['rel_id' => $credit_flow]);
            $this->mzSuccess("充值成功");
        } else {
            $this->mzError("充值失败");
        }
    }
    //积分流水记录
    protected function credit_integral_list()
    {
        $map = array('uid' => $this->mid); //获取用户id

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $data = M('credit_user_flow')->where($map)->order('ctime DESC,id DESC')->findPage(12);
        foreach ($data['data'] as $key => &$value) {
            switch ($value['type']) {
                case 0:$value['type'] = "消费";
                    break;
                case 1:$value['type'] = "充值";
                    break;
                case 2:$value['type'] = "冻结";
                    break;
                case 3:$value['type'] = "解冻";
                    break;
                case 4:$value['type'] = "冻结扣除";
                    break;
                case 5:$value['type'] = "分成收入";
                    break;
                case 6:$value['type'] = "增加积分";
                    break;
                case 7:$value['type'] = "扣除积分";
                    break;
            }
        }
        unset($value);
        $total = M('credit_user_flow')->where($map)->sum('num') ?: 0;
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //积分充值记录
    protected function credit_recharge()
    {
        $map = array('uid' => $this->mid); //获取用户id

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $map['type'] = 1;
        $data        = D('credit_user_flow')->where($map)->order('ctime DESC,id DESC')->findPage(12);
        foreach ($data['data'] as $key => &$value) {
            $value['type'] = "充值";
        }
        unset($value);
        $total = D('credit_user_flow')->where($map)->sum('num') ?: 0;
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //积分营收记录
    protected function credit_income()
    {
        $map = array('muid' => $this->mid);

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $data  = D('ZyOrderCourse', 'course')->where($map)->order('ctime DESC,id DESC')->findPage(12);
        $total = D('ZyOrderCourse', 'course')->where(array('muid' => $this->mid))->sum('user_num') ?: 0;
        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //积分支付记录
    protected function credit_pay()
    {
        $map = array('uid' => $this->mid);

        $st = strtotime($_GET['st']) + 0;
        $et = strtotime($_GET['et']) + 0;
        if (!$st) {
            $_GET['st'] = '';
        }

        if (!$et) {
            $_GET['et'] = '';
        }

        if ($_GET['st']) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($_GET['et']) {
            $map['ctime'][] = array('lt', $et);
        }
        $map['type'] = array('eq', 0);
//        $data = D('ZyOrderCourse','course')->where($map)->order('ctime DESC,id DESC')->findPage(12);
        //        $total= D('ZyOrderCourse','course')->where(array('uid'=>$this->mid))->sum('price') ? : 0;

        $data = D('credit_user_flow')->where($map)->order('ctime DESC,id DESC')->findPage(12);
        foreach ($data['data'] as $key => &$val) {
            $val['goods_id'] = D('GoodsOrder', 'mall')->where('id=' . $val['rel_id'])->getField('goods_id');
        }
        unset($val);
        $total = D('credit_user_flow')->where($map)->sum('num') ?: 0;

        $this->assign('data', $data);
        $this->assign('total', $total);
    }

    //积分兑换记录
    protected function credit_exchange_record()
    {
        $uid   = intval($this->mid);
        $order = "ctime DESC";
        $goods = D('GoodsOrder', 'mall')->getUserGoodsList($uid, $order, 10);

        $this->assign("goods_order_data", $goods);
    }

    //银行卡管理方法
    public function card()
    {
        $data = D('ZyBcard', 'classroom')->getUserOnly($this->mid, 0);

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $set['uid'] = $this->mid;

            $card_count = D('ZyBcard', 'classroom')->where(array('uid' => $this->mid, 'is_school' => 0, 'accounttype' => ['neq', 'alipay']))->field('id')->count();
            if ($card_count >= 10) {
                $this->ajaxReturn(null, '最多绑定10张银行卡', false);
            }
            if ($_POST['city_ids_hidden']) {
                @list($province, $city, $area) = array_filter(explode(',', $_POST['city_ids_hidden']));
                $location                      = model('Area')->getAreaName($_POST['city_ids_hidden']);
            } else {
                $province              = $_POST['province'];
                $city                  = $_POST['city'];
                $area                  = $_POST['area'];
                $location              = t($_POST['city_names']);
                $location ?: $location = model('Area')->getAreaName([$province, $city, $area]);
            }
            $set['account']       = t($_POST['account']);
            $set['accountmaster'] = t($_POST['accountmaster']);
            $set['accounttype']   = t($_POST['accounttype']);
            $set['bankofdeposit'] = t($_POST['bankofdeposit']);
            $set['tel_num']       = t($_POST['tel_num']);
            $set['province']      = intval($province);
            $set['area']          = intval($area);
            $set['city']          = intval($city);
            $location             = t($_POST['city_names']);
            $location             = $location ?: model('Area')->getAreaName([$set['province'], $set['area'], $set['city']]);
            $set['location']      = $location;
            $set['is_school']     = 0;

            $res = M("zy_bcard")->where(['account' => $set['account'], 'uid' => $this->mid])->find();

            if ($res) {
                $this->ajaxReturn(null, '该账号已存在,请重新输入！', false);
            }
            if (D('ZyBcard', 'classroom')->add($set)) {
                $this->ajaxReturn(null, '添加成功', true);
            } else {
                $this->ajaxReturn(null, '添加失败', false);
            }
            exit;
        }

        $this->assign('isEditCard', $data);
        if ($data) {
            foreach ($data as $key => &$val) {
                $val['accountmaster'] = hideStar($val['accountmaster']);
                $val['account']       = hideStar($val['account']);
            }
            unset($val);
        }
        $area = model('Area')->getAreaList(0);

        $this->assign('area', $area);
        $this->assign('card_data', $data);
        $this->assign('banks', D('ZyBcard', 'classroom')->getBanks());
        $this->display();
    }

    public function doBondUncard()
    {
        $id = intval($_POST['id']);

        $bond = D('ZyBcard', 'classroom')->where(['id' => $id, 'uid' => $this->mid, 'accounttype' => ['neq', 'alipay']])->delete();

        if ($bond) {
            $this->ajaxReturn([], '解绑成功', 1);
        } else {
            $this->ajaxReturn([], '解绑失败', 0);
        }
    }

    //优惠券管理方法
    public function videoCoupon()
    {
        $map           = array('uid' => $this->mid, 'type' => 1, 'coupon_type' => 0);
        $data          = D('Coupon', 'classroom')->getUserCouponList($map);
        $time          = time();
        $count['all']  = $data['count'];
        $count['use']  = 0;
        $count['used'] = 0;
        $count['past'] = 0;
        foreach ($data['data'] as $key => &$val) {
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            if ($val['status'] == 0) {
                if ($val['etime'] < $time) {
                    $val['past'] = 1;
                    $count['past'] += 1;
                } else {
                    $count['use'] += 1;
                }
            }
            $val['stime'] = date("Y.m.d", $val['stime']);
            $val['etime'] = date("Y.m.d", $val['etime']);

        }
        unset($val);
        $count['used'] = $count['all'] - $count['use'] - $count['past'];
        $this->assign('data', $data['data']);
        $this->assign('count', $count);
        $this->display();
    }
    //打折卡管理方法
    public function discount()
    {
        $map           = array('uid' => $this->mid, 'type' => 2, 'coupon_type' => 0);
        $data          = D('Coupon', 'classroom')->getUserCouponList($map);
        $time          = time();
        $count['all']  = $data['count'];
        $count['use']  = 0;
        $count['used'] = 0;
        $count['past'] = 0;
        foreach ($data['data'] as $key => &$val) {
            if ($val["status"] == 0 && $val["etime"] - time() <= 86400 * 2) {
                $val['is_out_time'] = true;
            }
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            if ($val['status'] == 0) {
                if ($val['etime'] < $time) {
                    $val['status'] = -1;
                    $count['past'] += 1;
                } else {
                    $count['use'] += 1;
                }
            }
        }
        unset($val);
        $count['used'] = $count['all'] - $count['use'] - $count['past'];
        $this->assign('data', $data['data']);
        $this->assign('count', $count);
        $this->display();
    }
    //会员卡管理方法
    public function vipCard()
    {
        $map           = array('uid' => $this->mid, 'type' => 3, 'coupon_type' => 0);
        $data          = D('Coupon', 'classroom')->getUserCouponList($map);
        $time          = time();
        $count['all']  = $data['count'];
        $count['use']  = 0;
        $count['used'] = 0;
        $count['past'] = 0;
        foreach ($data['data'] as $key => &$val) {
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            $val['vip_grade'] = M('user_vip')->where(array('id' => $val['vip_grade']))->getField('title');
            if ($val['status'] == 0) {
                if ($val['etime'] < $time) {
                    $val['status'] = -1;
                    $count['past'] += 1;
                } else {
                    $count['use'] += 1;
                }
            }
            $val['stime'] = date("Y.m.d", $val['stime']);
            $val['etime'] = date("Y.m.d", $val['etime']);
        }
        unset($val);
        $count['used'] = $count['all'] - $count['use'] - $count['past'];
        $this->assign('data', $data['data']);
        $this->assign('count', $count);
        $this->display();
    }
    //充值卡管理方法
    public function rechargeCard()
    {
        $map           = array('uid' => $this->mid, 'type' => 4, 'coupon_type' => 0);
        $data          = D('Coupon', 'classroom')->getUserCouponList($map);
        $time          = time();
        $count['all']  = $data['count'];
        $count['use']  = 0;
        $count['used'] = 0;
        $count['past'] = 0;
        foreach ($data['data'] as $key => &$val) {
            if ($val["status"] == 0 && $val["etime"] - time() <= 86400 * 2) {
                $val['is_out_time'] = true;
            }
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            if ($val['status'] == 0) {
                if ($val['etime'] < $time) {
                    $val['status'] = -1;
                    $count['past'] += 1;
                } else {
                    $count['use'] += 1;
                }
            }
            // $val['recharge_price'] = floor($val['recharge_price']);
            $val['stime'] = date("Y.m.d", $val['stime']);
            $val['etime'] = date("Y.m.d", $val['etime']);
        }
        unset($val);
        $count['used'] = $count['all'] - $count['use'] - $count['past'];
        $this->assign('data', $data['data']);
        $this->assign('count', $count);
        $this->display();
    }
    //课程卡管理方法
    public function courseCard()
    {
        $map           = array('uid' => $this->mid, 'type' => 5, 'coupon_type' => 0);
        $data          = D('Coupon', 'classroom')->getUserCouponList($map);
        $time          = time();
        $count['all']  = $data['count'];
        $count['use']  = 0;
        $count['used'] = 0;
        $count['past'] = 0;
        foreach ($data['data'] as $key => &$val) {
            if ($val["status"] == 0 && $val["etime"] - time() <= 86400 * 2) {
                $val['is_out_time'] = true;
            }
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            if ($val['status'] == 0) {
                if ($val['etime'] < $time) {
                    $val['status'] = -1;
                    $count['past'] += 1;
                } else {
                    $count['use'] += 1;
                }
            }
            if ($val['video_type'] == 3) {
                $val['video_name'] = D('Album', 'course')->getAlbumTitleById($val['video_id']);
                $val['vtype']      = '套餐';
            } else {
                $val['video_name'] = D('ZyVideo', 'course')->getVideoTitleById($val['video_id']);
                if ($val['video_type'] == 1) {
                    $val['vtype'] = '点播';
                } else if ($val['video_type'] == 6) {
                    $val['vtype'] = '班级';
                } else {
                    $val['vtype'] = '直播';
                }
            }
            $val['stime'] = date("Y.m.d", $val['stime']);
            //$val['etime'] = date("Y.m.d", $val['etime']);
        }
        unset($val);
        $count['used'] = $count['all'] - $count['use'] - $count['past'];
        $this->assign('data', $data['data']);
        $this->assign('count', $count);
        $this->display();
    }
    //卡券状态筛选
    public function choiceCard()
    {
        $type   = intval($_POST['type']);
        $status = intval($_POST['orderby']) - 1;

        $map['uid']         = $this->mid;
        $map['coupon_type'] = 0;
        $time               = time();
        if ($status == 2) {
            $map['etime'] = array('lt', $time);
        } else if ($status == '0') {
            $map['etime'] = array('gt', $time);
        }
        if ($type > 0) {
            switch ($type) {
                case 1:
                    $map['type'] = $type;
                    break;
                case 2:
                    $map['type'] = $type;
                    break;
                case 3:
                    $map['type'] = $type;
                    break;
                case 4:
                    $map['type'] = $type;
                    break;
                case 5:
                    $map['type'] = $type;
                    break;
                default;
            }
        }
        $data = D('Coupon', 'classroom')->getUserCouponList($map, $status);
        foreach ($data['data'] as $key => &$val) {
            if ($val["status"] == 0 && $val["etime"] - time() <= 86400 * 2) {
                $val['is_out_time'] = true;
            }
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            $val['price']          = floor($val['price']);
            $val['maxprice']       = floor($val['maxprice']);
            $val['vip_grade']      = M('user_vip')->where(array('id' => $val['vip_grade']))->getField('title');
            $val['recharge_price'] = floor($val['recharge_price']);
            $time                  = time();
            if ($val['status'] == 0) {
                if ($val['etime'] < $time) {
                    $val['status'] = -1;
                }
            }
            if ($val['video_type'] == 3) {
                $val['video_name'] = D('Album', 'course')->getAlbumTitleById($val['video_id']);
                $val['vtype']      = '套餐';
            } else {
                $val['video_name'] = D('ZyVideo', 'course')->getVideoTitleById($val['video_id']);
                if ($val['video_type'] == 1) {
                    $val['vtype'] = '点播';
                } else if ($val['video_type'] == 6) {
                    $val['vtype'] = '班级';
                } else {
                    $val['vtype'] = '直播';
                }
            }
            $val['stime'] = date("Y.m.d", $val['stime']);
            $val['etime'] = date("Y.m.d", $val['etime']);
        }
        unset($val);
        $this->assign('listData', $data['data']);
        $this->assign('data', $data);

        $html         = $this->fetch('coupon_list');
        $data['data'] = $html;
        exit(json_encode($data));
    }
    //使用/领取 卡券页面
    public function exchangeCard()
    {
        $id  = intval($_GET['id']);
        $uid = $this->mid;
        if ($id) {
            $coupon = D('Coupon', 'classroom')->canUse($id, $uid);
            if ($coupon) {
                $coupon['stime'] = date("Y.m.d", $coupon['ctime']);
                $end_time        = $coupon['ctime'] + ($coupon['exp_date'] * 3600 * 24);
                $coupon['etime'] = date("Y.m.d", $end_time);
            } else {
                $this->error('该卡券数据有误');
            }
            $this->assign('coupon', $coupon);
        }
        $this->display();
    }
    //查询卡券
    public function getExchangeCard()
    {
        $code               = $_POST['code'];
        $map['code']        = $code;
        $map['coupon_type'] = 1;
        $coupon             = D('Coupon', 'classroom')->where($map)->find();
        $coupon['stime']    = date("Y.m.d", $coupon['ctime']);
        $end_time           = $coupon['ctime'] + ($coupon['exp_date'] * 3600 * 24);
        $coupon['etime']    = date("Y.m.d", $end_time);
        if ($this->open_school) {
            $coupon['school_title'] = D('School', 'school')->where(['id' => $coupon['sid']])->getField('title') ?: '';
        }
        $coupon['recharge_price'] = floor($coupon['recharge_price']);
        $coupon['vip_grade']      = M('user_vip')->where(array('id' => $coupon['vip_grade']))->getField('title');
        $coupon['price']          = floor($coupon['price']);
        $coupon['maxprice']       = floor($coupon['maxprice']);

        $this->assign('coupon', $coupon);
        $html           = $this->fetch('exchangeCard_list');
        $coupon['data'] = $html;
        echo json_encode($coupon);exit;
    }
    //使用卡券方法
    public function doExchange()
    {
        $id  = intval($_GET['id']);
        $uid = $this->mid;
        if (!$this->is_pc) {
            $coupon = D('Coupon', 'classroom')->canUse($id, $uid);
            $id     = $coupon['coupon_id'];
        }
        $coupon = D('Coupon', 'classroom')->getCouponInfoById($id);
        if ($coupon['type'] == 3) {
            /*$map['uid'] = $uid;
            $data['vip_type'] = $coupon['vip_grade'];
            $time = time();
            $data['vip_expire'] = $coupon['vip_date']*3600*24 + $time;
            $res = model('Credit')->saveCreditUser($map,$data);*/

            $time = '+' . $coupon["vip_date"] . ' days';
            $res  = D('ZyLearnc', 'classroom')->setVip($uid, $time, $coupon['vip_grade']);
            $url  = U('home/User/vipCard');
        } else if ($coupon['type'] == 4) {
            /*$result = model('Credit')->recharge($uid,$coupon['recharge_price']);
            if($result == true){
            $res = model('Credit')->addCreditFlow($uid,1,$coupon['recharge_price']);
            $url = U('home/User/rechargeCard');
            }*/
            $result = D('ZyLearnc', 'classroom')->recharge($uid, $coupon['recharge_price']);
            if ($result == true) {
                $note = '充值卡充值余额：' . $coupon['recharge_price'];
                $res  = D('ZyLearnc', 'classroom')->addFlow($uid, 1, $coupon['recharge_price'], $note, $id, 'rechargeCard');
                $url  = U('home/User/rechargeCard');
            }
        }
        model('Credit')->cleanCache($uid);
        if ($res) {
            $data['status'] = 1;
            $re             = M('coupon_user')->where('cid=' . $id . ' and uid=' . $this->mid)->save($data);
            if ($re == true) {
                $this->mzSuccess('兑换成功', $url);
            }
        } else {
            $this->mzError('兑换失败');
        }
    }
    //领取卡券方法
    public function convert()
    {
        $code         = t($_POST['code']);
        $coupon       = D('Coupon', 'classroom');
        $coupon->mid  = $this->mid;
        $couponId     = $coupon->where('code=' . $code)->getField('id');
        $couponUserId = M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $couponId, 'status' => 0, 'is_del' => 0, 'etime' => ['gt', time()]))->getField('id');
        if (!$couponUserId) {
            $res = $coupon->grantCouponByCode($code);
        } else {
            $res = true;
        }
        if ($res == true) {
            $this->mzSuccess('领取成功');
        } else {
            $this->mzError('领取失败');
        }

    }

    //删除兑换商品记录
    public function delGoodsOrder()
    {
        $id             = intval($_POST['id']);
        $data['is_del'] = 1;
        $where          = array(
            'id'  => $id,
            'uid' => $this->mid,
        );
        $res = D('GoodsOrder', 'mall')->where($where)->save($data);
        if ($res) {
            echo 200;
            exit;
        } else {
            echo 500;
            exit;
        }
    }

    //用户设置-基本信息
    public function setInfo()
    {
        $tab = t($_GET['tab']);

        if ($tab == 'info' || !$tab) {
            //用户信息
            $this->setUser();
            $area = model('Area')->getAreaList(0);
            $this->assign('area', $area);
        } else if ($tab == 'account_bind') {
            //帐号绑定
            $bindData = array();
            Addons::hook('account_bind_after', array('bindInfo' => &$bindData));
            $bindType = array();
            foreach ($bindData as $k => $rs) {
                $bindType[$rs['type']] = $k;
            }
            unset($val);
            $data['bindType'] = $bindType;
            $data['bindData'] = $bindData;

            $this->assign($data);
        }

        $this->display();
    }

    //讲师认证
    public function authTeacher()
    {
        // 认证
        $res = $this->rz();
        // 切换机构时渲染 20190731 亓官雨树
        if ($this->isAjax() && $this->is_pc) {
            $verifyInfo = $res['verifyInfo'];
            ob_start();
            echo W('CategoryLevel', array('table' => 'zy_teacher_category', 'id' => 'teacher_category', 'default' => $verifyInfo['fullcategorypath'], 'mhm_id' => $_POST['mhm_id']));
            $html = ob_get_contents();
            ob_end_clean();
            echo json_encode(['html' => $html, 'status' => 1]);exit;
        }else if(!$this->is_pc){
            $teacher_cate = model('CategoryTree')->setTable('zy_teacher_category')->getNetworkList();
            $teacher_cate = arrayUnshiftRecursion($teacher_cate);   //向数组递归添加第一个元素，默认 0=>"请选择"
            $this->assign("teacher_cate", $teacher_cate);
        }

        if (OPEN_SCHOOL) {
            $school = D('School', "school")->where(['is_del' => 0, 'status' => 1, 'is_agent' => 0])->field("id,title,is_default")->select();
            $this->assign("school", $school);
            $default_sid = D('School', "school")->where(['is_del' => 0, 'status' => 1, 'is_default' => 1])->getField("id");
            $this->assign("default_sid", $default_sid);
        }
        $this->display();
    }

    //获取地区选择数据
    public function getAreaList()
    {
        $area = model('Area')->getAreaList($_POST['id']);
        echo json_encode(array('status' => 1, 'data' => $area));
        exit;
    }
    //获取地区信息
    public function getAreaInfo()
    {
        $province = model('Area')->getAreaById($_POST['province']);
        $city     = model('Area')->getAreaById($_POST['city']);
        $area     = model('Area')->getAreaById($_POST['area']);
        $data     = $province['title'] . " " . $city['title'] . " " . $area['title'];
        echo json_encode(array('status' => 1, 'data' => $data));
        exit;
    }
    //用户设置
    public function appcertific()
    {
        //用户信息
        $this->setUser();

        //帐号绑定
        $bindData = array();
        Addons::hook('account_bind_after', array('bindInfo' => &$bindData));
        $bindType = array();
        foreach ($bindData as $k => $rs) {
            $bindType[$rs['type']] = $k;
        }
        unset($val);
        $data['bindType'] = $bindType;
        $data['bindData'] = $bindData;
        $this->assign($data);
        $this->display();

    }

    public function saveUser()
    {

        //简介
        $save['intro'] = filter_keyword(t($_POST['intro']));
        //性别
        $save['sex'] = 1 == intval($_POST['sex']) ? 1 : 2;

        //职业
        $save['profession'] = filter_keyword(t($_POST['profession']));
        $save['comp'] = filter_keyword(t($_POST['comp']));
        $save['job'] = filter_keyword(t($_POST['job']));
        $save['name'] = filter_keyword(t($_POST['name']));
        $save['idcard'] = preg_match('/^\d{10,}$/', $_POST['idcard'])?$_POST['idcard']:'';
        //地区
        //        $cityIds = t($_POST['city_ids']);
        //        $cityIds = explode(',', $cityIds);
        $this->assign('isAdmin', 1);
        if ($_POST['city_ids_hidden']) {
            @list($province, $city, $area) = array_filter(explode(',', $_POST['city_ids_hidden']));
            //位置信息
            $save['location'] = model('Area')->getAreaName($_POST['city_ids_hidden']);
        } else {
            $province = intval($_POST['province']);
            $city     = intval($_POST['city']);
            $area     = intval($_POST['area']);
            //位置信息
            $save['location'] = model('Area')->getAreaName([$province, $city, $area]);
        }

        if (!$province || !$city) {
            $this->error('请选择完整地区');
        }

        $save['province'] = $province;
        $save['city']     = $city;
        $save['area']     = $area;

        //昵称
        $user          = $this->get('user');
        $uname         = t($_POST['uname']);
        $oldName       = t($user['uname']);
        $save['uname'] = filter_keyword($uname);
        $reg           = model('Register');
        $res           = $reg->isValidName($uname, $oldName);
        if (!$res) {
            $error = $reg->getLastError();
            return $this->ajaxReturn(null, $error, $res);
        }
        //如果包含中文将中文翻译成拼音
        if (preg_match('/[\x7f-\xff]+/', $save['uname'])) {
            //昵称和呢称拼音保存到搜索字段
            $save['search_key'] = $save['uname'] . ' ' . model('PinYin')->Pinyin($save['uname']);
        } else {
            $save['search_key'] = $save['uname'];
        }
        $res = model('User')->where("`uid`={$this->mid}")->save($save);
        $res && model('User')->cleanCache($this->mid);

        $user_feeds = model('Feed')->where('uid=' . $this->mid)->field('feed_id')->findAll();
        if ($user_feeds) {
            $feed_ids = getSubByKey($user_feeds, 'feed_id');
            model('Feed')->cleanCache($feed_ids, $this->mid);
        }
        $this->ajaxReturn(null, '', true);
    }

    protected function setUser()
    {
        if (OPEN_SCHOOL) {
            $my_college     = D('SchoolCategory', 'school')->getParentIdList($this->user['my_college']);
            $signup_college = D('SchoolCategory', 'school')->getParentIdList($this->user['signup_college']);
            $this->assign('my_college', $my_college ? $my_college : '');
            $this->assign('signup_college', $signup_college ? $signup_college : '');
        }

        $this->assign('user_show_type', 'user');
    }

    //用户认证
    protected function rz()
    {
        $verifyInfo = M('zy_teacher')->where('is_del=0 and uid=' . $this->mid)->find();
        if ($verifyInfo['attach_id']) {
            $a = explode('|', $verifyInfo['attach_id']);
            foreach ($a as $key => $val) {
                if ($val !== "") {
                    $attachInfo = D('attach')->where("attach_id=$a[$key]")->find();
                    $verifyInfo['attachment'] .= $attachInfo['save_name'] . '&nbsp;<a href="' . getImageUrl($attachInfo['save_path'] . $attachInfo['save_name']) . '" target="_blank">下载</a><br />';
                    $verifyInfo['attach_img'] .= '<img src="' . getImageUrl($attachInfo['save_path'] . $attachInfo['save_name']) . '" width="100" height="100">';
                }
            }
        }
        // $status当前状态
        switch ($verifyInfo['verified_status']) {
            case '1':
                $status = '<i class="ico-ok"></i>已认证';
                $this->is_pc && $status .= '<a href="javascript:void(0);" onclick="delverify()" style="color:#65addd">注销认证</a>';
                break;
            case '0':
                $status = '<i class="ico-wait"></i>已提交认证，等待审核';
                break;
            case '2':
                // 安全过滤
                $type = t($_GET['type']);
                if ($type == 'edit') {
                    $status = '<i class="ico-no"></i>未通过认证，请修改资料后重新提交';
                    $this->assign('edit', 1);
                    $verifyInfo['identityIds']    = $this->_strReplace($verifyInfo['identity_id']);
                    $verifyInfo['attachIds']      = $this->_strReplace($verifyInfo['attach_id']);
                    $verifyInfo['other_data_ids'] = $this->_strReplace($verifyInfo['other_data']);
                } else {
                    $status = '<i class="ico-no"></i>未通过认证，原因：' . $verifyInfo['reason'] . '<a style="color:#65addd" href="' . U('home/User/authTeacher', array('type' => 'edit')) . '">，修改资料重新提交认证</a>';
                }
                break;
            default:
                $status = '未认证';
                break;
        }

        //附件限制
        $attach   = model('Xdata')->get("admin_Config:attachimage");
        $imageArr = array('gif', 'jpg', 'jpeg', 'png', 'bmp');
        foreach ($imageArr as $v) {
            if (strstr($attach['attach_allow_extension'], $v)) {
                $imageAllow[] = $v;
            }
        }
        $attachOption['attach_allow_extension'] = implode(', ', $imageAllow);
        $attachOption['attach_max_size']        = $attach['attach_max_size'];
        $this->assign('attachOption', $attachOption);

        if ($verifyInfo && OPEN_SCHOOL) {
            $verifyInfo['school'] = D('School', 'school')->getSchooldStrByMap(array('id' => $verifyInfo['mhm_id']), 'title');
        }

        //获取认证讲师分类
        $cate = M('zy_teacher_category')->where(['zy_teacher_category_id' => ['in', trim($verifyInfo['fullcategorypath'], ',')]])->field('title')->findAll();
        $cate = getSubByKey($cate, 'title');
        if ($verifyInfo) {
            $verifyInfo['category']         = implode('---', $cate);
            $verifyInfo['cate']             = end($cate);
            $verifyInfo['fullcategorypath'] = trim($verifyInfo['fullcategorypath'], ',');
        }
        $this->assign('status', $status);
        $this->assign('verifyInfo', $verifyInfo);
        return ['status' => $status, 'verifyInfo' => $verifyInfo];
    }


    private function _strReplace($str)
    {
        return str_replace('|', ',', substr($str, 1, strlen($str) - 2));
    }

    /**
     * 修改套餐内容
     */
    public function album_edit()
    {
        if (!intval($_GET['id'])) {
            $this->assign('isAdmin', 1);
            $this->error('输入参数出错!');
        }
        $get  = $_GET;
        $data = D("Album", "classroom")->getAlbumById($_GET['id']);

        //print_r($data);
        $data['album_video']      = trim(D('Album', 'course')->getVideoId($data['id']), ',');
        $data['fullcategorypath'] = trim($data['fullcategorypath'], ',');

        //print_r($data);
        $this->assign($data);

        $this->display();
    }

    /**
     * 保存套餐修改
     */
    public function doAlbum_edit()
    {
        //必须要登录之后才能修改
        if (!intval($this->mid)) {
            $this->mzError("未登录,不能修改!");
        }

        $data['id']               = intval($_POST['id']);
        $data['album_title']      = t($_POST['album_title']);
        $data['album_intro']      = t($_POST['album_intro']);
        $data['fullcategorypath'] = t($_POST['fullcategorypath']);
        $data['cover']            = t($_POST['cover_ids']);
        $data['uctime']           = t($_POST['uctime']) ? t($_POST['uctime']) : 0;
        $data['uctime']           = strtotime($data['uctime']);
        $album_tag                = explode(',', t($_POST['album_tag']));

        if (!$data['id']) {
            $this->mzError("套餐信息错误!");
        }
        //要检查是不是自己的
        $count = M('Album')->where(array('uid' => intval($this->mid), 'id' => $data['id']))->count();
        if (!$count) {
            $this->mzError("没有权限修改此套餐,可能不是你创建的!");
        }
        //数据校验
        if (!trim($data['album_title'])) {
            $this->mzError("套餐标题不能为空!");
        }
        if (!trim($data['album_intro'])) {
            $this->mzError("套餐简介不能为空!");
        }
        if (!trim($data['fullcategorypath'])) {
            $this->mzError("套餐分类不能为空!");
        }
        if (!trim($data['cover'])) {
            $this->mzError("请上传封面!");
        }

        // if (empty($album_tag)) {
        //     $this->mzError("套餐标签不能为空!");
        // }
        if (!$data['uctime']) {
            $this->mzError("请选择下架时间!");
        }
        if ($data['uctime'] <= time()) {
            $this->mzError("下架时间应该大于当前时间!");
        }

        $i = M('Album')->where("id = {$data['id']}")->data($data)->save();
        if ($i !== false) {
            //先删除tag
            model('Tag')->setAppName('classroom')->setAppTable('album')->deleteSourceTag($data['id']);
            //再创建tag
            $tag_reslut = model('Tag')->setAppName('classroom')->setAppTable('album')->addAppTags($data['id'], $album_tag);

            $_data['str_tag']   = implode(',', getSubByKey($tag_reslut, 'name'));
            $_data['album_tag'] = ',' . implode(',', getSubByKey($tag_reslut, 'tag_id')) . ',';
            $_data['id']        = $data['id'];

            M('Album')->save($_data);
            $this->mzSuccess('修改成功!', U('home/Home/album'));
        } else {
            $this->mzError("修改失败!");
        }
    }

    public function sendEmailActivate()
    {
        $time = time();
        if (session('send_time') > $time) {
            exit('请勿重复操作！');
        }
        $user = $this->get('user');
        $code = md5(md5($time . get_client_ip() . $user['email']));
        session('email_activate', $code);
        session('send_time', $time + 90);
        $url  = U('home/User/emailActivate', array('activeCode' => $code));
        $body = "<p>{$user['uname']}，你好</p>
<p style=\"color:#666\">欢迎加入Eduline，请点击下面的链接地址来验证你的邮箱：</p>
<p><a href=\"{$url}\" target=\"_blank\" style=\"color:#06c\">$url</a></p>
<p style=\"color:#666\">如果链接无法点击，请将链接复制到浏览器的地址栏中进行访问。</p>";
        $res = model('Mail')->send_email($user['email'], '[Eduline] Email地址验证', $body);
        exit($res ? 'ok' : '邮件投递失败！');
    }

    public function emailActivate()
    {
        $this->assign('isAdmin', 1);
        $this->assign('jumpUrl', U('home/User/setInfo'));
        $code = $_GET['activeCode'];
        if (!$code || $code != session('email_activate')) {
            $this->error('操作异常');
        }

        session('email_activate', null);
        session('send_time', null);
        $res = model('User')->where(array('uid' => $this->mid))->save(array(
            'mail_activate' => 1,
        ));
        $res && model('User')->cleanCache($this->mid);
        if ($res) {
            $this->assign('isAdmin', 1);
            $this->success('Email地址验证成功！');
        }
    }

    //设置邮箱
    public function setEmail()
    {
        $email = $_POST['email'];
        $reg   = model('Register');
        $user  = $this->get('user');
        if (!$reg->isValidEmail($email, $user['email'])) {
            exit($reg->getLastError());
        }
        $save = array(
            'email'         => $email,
            'mail_activate' => 0,
        );
        if ($user['login'] == $user['email']) {
            $save['login'] = $email;
        }
        $res = model('User')->where(array('uid' => $this->mid))->save($save);
        $res && model('User')->cleanCache($this->mid);
        if (false !== $res) {
            exit('ok');
        } else {
            exit('Email修改失败');
        }
    }

    public function sendCode()
    {
        $time       = time();
        $phoneCodes = session('phone_code');
        $user       = $this->get('user');
        $old        = $user['phone'];
        if (!empty($_POST['phone'])) {
            $phone = $_POST['phone'];
            if (!preg_match(\Model\ValidateModel::get('phone'), $phone)) {
                exit('请输入正确的手机号码');
            }
            if ($phone == $old) {
                exit('输入的手机号和之前的相同');
            }

            $id = model('User')->where(array('phone' => $phone))->getField('uid');
            if ($id > 0) {
                exit('该手机号已被其他用户使用');
            }

            $phoneCodes[$phone]['setd'] = true;
        } else {
            $phone = $old;
            if (!$phone) {
                exit('还未设置手机号');
            }

            $phoneCodes[$phone]['setd'] = false;
        }

        if ($phoneCodes[$phone]['send_time'] > $time) {
            exit('请勿频繁获取短信验证码');
        }

        $phoneCodes[$phone]['err']       = 0;
        $phoneCodes[$phone]['send_time'] = $time + 90;

        $code                       = rand(100000, 999999);
        $phoneCodes[$phone]['code'] = md5($code);

        $res = SmsService::send($phone, $code);
        if ($res) {
            session('phone_code', $phoneCodes);
            exit('ok');
        } else {
            exit('发送失败');
        }
    }

    public function checkCode()
    {
        $time       = time();
        $phoneCodes = session('phone_code');
        //print_r($phoneCodes);
        $user  = $this->get('user');
        $old   = $user['phone'];
        $phone = empty($_POST['phone']) ? $old : $_POST['phone'];
        $code  = md5($_POST['code']);

        //常规检查
        if (!empty($_POST['phone'])) {
            $b1 = !preg_match(\Model\ValidateModel::get('phone'), $phone);
            $b2 = $phone == $old;
            $id = model('User')->where(array('phone' => $phone))->getField('uid');
            $b3 = $id > 0;
            $b4 = $old && empty($phoneCodes[$old]);
            if ($b1 || $b2 || $b3 || $b4) {
                exit('操作异常');
            }
        }

        //没有获取验证码
        if (!isset($phoneCodes[$phone])) {
            exit('请先获取短信验证码');
        }
        $phoneCode = $phoneCodes[$phone];
        //允许尝试4次验证码
        if ($code != $phoneCode['code']) {
            $phoneCode['err'] += 1;
            if ($phoneCode['err'] >= 4) {
                $phoneCodes[$phone] = null;
                session('phone_code', $phoneCodes);
                exit('请重新获取短信验证码');
            } else {
                $phoneCodes[$phone] = $phoneCode;
                session('phone_code', $phoneCodes);
                exit('验证码错误，您还可以尝试' . (4 - $phoneCode['err']) . '次');
            }
        }

        if ($phoneCode['setd']) {
            $save = array(
                'phone'          => $phone,
                'phone_activate' => 1,
            );
            if ($user['login'] == $user['phone']) {
                $save['login'] = $phone;
            }
            $res = model('User')->where(array('uid' => $this->mid))->save($save);
            $res && model('User')->cleanCache($this->mid);
            if (false !== $res) {
                session('phone_code', null);
                exit('ok');
            } else {
                exit('手机号更改失败');
            }
        }
        exit('ok');
    }

    /**
     * 邀请页面 - 页面
     * @return void
     */
    public function invite()
    {
        if (!CheckPermission('core_normal', 'invite_user')) {

            $this->assign('isAdmin', 1);
            $this->error('您没有权限进行该操作！');
        }
        // 获取选中类型
        $type = isset($_GET['type']) ? t($_GET['type']) : 'link';
        $this->assign('type', $type);
        // 获取不同列表的相关数据
        switch ($type) {
            case 'email':
                $this->_getInviteEmail();
                break;
            case 'link':
                $this->_getInviteLink();
                break;
        }
        $userInfo = model('User')->getUserInfo($this->mid);
        $this->assign('invite', $userInfo);
        $this->assign('config', model('Xdata')->get('admin_Config:register'));
        // 获取后台积分配置
        $creditRule = model('Credit')->getCreditRules();
        foreach ($creditRule as $v) {
            if ($v['name'] === 'core_code') {
                $applyCredit = abs($v['score']);
                break;
            }
        }
        $this->assign('applyCredit', $applyCredit);
        // 后台配置邀请数目
        $inviteConf = model('Xdata')->get('admin_Config:invite');
        $this->assign('emailNum', $inviteConf['send_email_num']);

        $this->display();
    }

    public function doFollow()
    {
        $uid = intval($_POST['uid']); //获取用户id
        if (empty($uid)) {
            echo "关注失败！";
            exit;
        }
        //先查询是否已关注
        $map = array(
            'uid' => $this->mid,
            'fid' => $uid,
        );
        $res = D('UserFollow')->where($map)->find();
        if ($res) {
            echo "您已关注对方！";
            exit;
        }
        $result = D('UserFollow')->add($map);
        if ($result) {
            echo "200";
            exit;
        } else {
            echo "关注失败！";
            exit;
        }

    }

    /**
     * 邮箱邀请相关数据
     * @return void
     */
    private function _getInviteEmail()
    {
        // 获取邮箱后缀
        $config = model('Xdata')->get('admin_Config:register');
        $this->assign('emailSuffix', $config['email_suffix']);
    }

    /**
     * 教师课程主页
     * @return void
     */
    public function teacherVideo()
    {
        $tab   = t($_GET['tab']);
        $limit = $this->is_pc ? 9 : 8;

        $uid        = intval($this->mid);
        $teacher_id = M('zy_teacher')->where('uid = ' . $uid)->getField('id');
        if (!$teacher_id) {
            $this->error("请先成为讲师");
        }

        if ($tab == 'course') {
            $map['teacher_id'] = $teacher_id;
            $map['is_del']     = 0;
            $map['type']       = 1;

            $course_data = M('zy_video')->where($map)->order('utime desc')->findPage($limit);

            //判断课程课时是否存在
            foreach ($course_data['data'] as $key => &$val) {
                $course_val['section_count'] = M('zy_video_section')->where(['vid' => $val['id'], 'pid' => ['gt', 0], 'is_activity' => ['in', '2,3']])->count();
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            }
            unset($val);
            $this->assign('course_data', $course_data);
        } else if ($tab == 'live') {

            $vmap['is_del'] = 0;
            //$vmap['is_activity']    = 1;
            $vmap['type']       = 2;
            $vmap['teacher_id'] = $teacher_id;
            //$vmap['listingtime']    = array('lt', time());
            $vmap['uctime'] = array('gt', time());

            $live_data = D('Live', 'live')->where($vmap)->order('ctime desc')->findPage($limit);

            /*$map['is_del']    = 0;
            $map['is_active'] = 1;
            $live_id          = trim(implode(',', array_unique(getSubByKey($live_data, 'id'))), ',');
            $map['live_id']   = ['in', $live_id];
            $field            = 'id,subject,roomid,startDate,invalidDate,teacherJoinUrl,studentJoinUrl,teacherToken,assistantToken,studentClientToken,live_id';
            $live_room_data   = D('Live', 'live')->liveRoom->where($map)->order('invalidDate asc')->field($field)->select();

            $live_id = trim(implode(',', array_unique(getSubByKey($live_room_data, 'live_id'))), ',');*/
            /*if($live_id){
            $vmap['id'] = ['in',$live_id];
            }*/
            // $live_data = M('zy_video')->where($vmap)->field('id,video_title,cover,live_type,video_order_count,video_order_count_mark,video_collect_count,is_activity')->findPage($limit);

            //把数据传入模板
            $this->assign('live_data', $live_data);
        } else if ($tab == 'under_course') {
            $map['teacher_id'] = $teacher_id;
            $map['is_del']     = 0;

            $under_course_data = M('zy_teacher_course')->where($map)->order('ctime desc')->findPage($limit);

            //计算营销数据
            foreach ($under_course_data['data'] as $key => &$val) {
                $val['course_order_count_mark'] = $val['course_order_count_mark'] + $val['course_order_count'];
            }
            unset($val);

            //把数据传入模板
            $this->assign('under_course_data', $under_course_data);
        }

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html = $this->fetch('teacherVideo_w3g_ajax');
            if ($tab == 'course') {
                $data = $course_data;
            } else if ($tab == 'live') {
                $data = $live_data;
            } else if ($tab == 'under_course') {
                $data = $under_course_data;
            }
            $data['data'] = $html;
            echo json_encode($data);
            exit();
        }

        $this->display();
    }

    /**
     * 教师的录播课程
     * @return void
     */
    public function getTeacherLineClass()
    {
        $uid            = intval($this->mid);
        $limit          = 9;
        $teacher_id     = M('zy_teacher')->where('uid = ' . $uid)->getField('id');
        $map['_string'] = " course_uid = {$uid} OR teacher_id = $teacher_id";
        $map['is_del']  = 0;
        $data           = M('zy_teacher_course')->where($map)->order('ctime desc')->findPage($limit);

        //把数据传入模板
        $this->assign('data', $data['data']);

        if ($this->is_pc) {
            $this->assign('pc', 1);
        }

        //取得数据
        $data['data'] = $this->fetch('_teacher_lineClass');
        echo json_encode($data);exit;
    }

    //获取光慧直播的公共参数
    private function _ghdata()
    {
        $data['customer']  = $this->gh_config['customer'];
        $data['timestamp'] = time() * 1000;
        $str               = md5($data['customer'] . $data['timestamp'] . $this->gh_config['secretKey']);
        $data['s']         = substr($str, 0, 10) . substr($str, -10);
        $data['fee']       = 0;
        return $data;
    }

    //上传直播课程页面
    public function uploadLive()
    {
        if ($this->base_config['live_opt'] == 1) {
            $data['data'] = $this->fetch('_upload_zshdlive');
        } else if ($this->base_config['live_opt'] == 2) {
            $data['data'] = '还未开通';
        } elseif ($this->base_config['live_opt'] == 3) {
            $data['data'] = $this->fetch('_upload_live');
        }
        exit(json_encode($data));
    }
    /**
     * 上传直播课程-光慧
     * @return void
     */
    public function doUploadZshdLive()
    {
        $startDate   = strtotime($_POST['startDate']);
        $invalidDate = strtotime($_POST['invalidDate']);
        $live_time   = trim($_POST['startDate']);
        $liveTime    = substr($live_time, 11, 5);
        $newTime     = time(); //当前时间加两个小时的时间+7200
        if (empty($_POST['live_cover_ids'])) {$this->mzError('封面照还没有上传');}
        if (empty($_POST['myAdminLevelhidden'])) {$this->mzError('请选择分类');}
        if ($startDate < $newTime) {$this->mzError('开始时间必须大于当前时间');}
        if ($invalidDate < $startDate) {$this->mzError('结束时间不能小于开始时间');}
        $studentToken = rand(111111, 999999);

        if (t($_POST['id'])) {
//修改
            $map['SDK_ID'] = t($_POST['id']);
            $liveInfo      = M('live')->where($map)->find();
            if ($liveInfo['clientJoin'] == 0) {$clientJoin = 'false';} else { $clientJoin = 'true';}
            if ($liveInfo['webJoin'] == 0) {$webJoin = 'false';} else { $webJoin = 'true';}

            $speaker = M('ZyTeacher')->where("uid={$this->mid}")->field('id,name,info')->find();
            $url     = $this->zshd_config['api_url'] . '/room/modify?';
            $param   = 'id=' . t($_POST['id']) . '&subject=' . urlencode(t($_POST['subject'])) . '&startDate=' . t($startDate * 1000) .
            '&invalidDate=' . t($invalidDate * 1000) . '&studentToken=' . $studentToken .
            '&scheduleInfo=' . urlencode(t($_POST['scheduleInfo'])) . '&description=' . urlencode(t($_POST['description'])) .
            '&speakerInfo=' . urlencode(t($speaker['info'])) . '&clientJoin=' . $clientJoin . '&webJoin=' . $webJoin;
            $hash   = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
            $url    = $url . $hash;
            $upLive = $this->getDataByUrl($url);

            if ($upLive['code'] == 0) {
                //查此次插入数据库的课堂名称
                $url   = $this->zshd_config['api_url'] . '/room/info?';
                $param = 'roomId=' . t($_POST['id']);
                $hash  = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
                $url   = $url . $hash;
                $live  = $this->getDataByUrl($url);
                if (empty($live["number"])) {$this->error('服务器查询失败');}
                if ($live["clientJoin"]) {$liveClientJoin = 1;} else { $liveClientJoin = 0;}
                if ($live["webJoin"]) {$liveWebJoin = 1;} else { $liveWebJoin = 0;}

                $data["subject"]            = $live['subject'];
                $data["speaker"]            = $speaker['id'];
                $data["price"]              = floatval($_POST['price']);
                $data["startDate"]          = $live['startDate'] / 1000;
                $data["invalidDate"]        = $live['invalidDate'] / 1000;
                $data["teacherToken"]       = $live['teacherToken'];
                $data["assistantToken"]     = $live['assistantToken'];
                $data["studentClientToken"] = $live['studentClientToken'];
                $data["studentToken"]       = $live['studentToken'];
                $data["scheduleInfo"]       = t($_POST['scheduleInfo']);
                $data["description"]        = t($_POST['description']);
                $data["live_time"]          = $liveTime;
                $data["cover"]              = intval($_POST['live_cover_ids']);
                $data["cate_id"]            = ',' . $_POST['myAdminLevelhidden'] . ',';
                $data["clientJoin"]         = $liveClientJoin;
                $data["webJoin"]            = $liveWebJoin;

                $map    = array('SDK_ID' => t($_POST['id']));
                $result = D('Live', 'live')->updLiveAInfo($map, $data);
                if (!$result) {$this->error('修改失败!');}
                $this->success('修改成功');
            } else {
                $this->error('服务器出错啦');
            }
        } else {
            $map['subject'] = trim(t($_POST['subject']));
            $field          = 'subject';
            $liveSubject    = D('Live', 'live')->findLiveAInfo($map, $field);

            if ($_POST['subject'] == $liveSubject['subject']) {$this->error('已有此直播课堂名称,请勿重复添加');}
            if ($_POST['clientJoin'] == 0) {$clientJoin = 'false';} else { $clientJoin = 'true';}
            if ($_POST['webJoin'] == 0) {$webJoin = 'false';} else { $webJoin = 'true';}

            $speaker = M('ZyTeacher')->where("uid={$this->mid}")->field('id,name,info')->find();
            $url     = $this->zshd_config['api_url'] . '/room/created?';
            $param   = 'subject=' . urlencode(t($_POST['subject'])) . '&startDate=' . t($startDate * 1000) .
            '&invalidDate=' . t($invalidDate * 1000) . '&scheduleInfo=' . urlencode(t($_POST['scheduleInfo'])) .
            '&description=' . urlencode(t($_POST['description'])) . '&speakerInfo=' . urlencode(t($speaker['info'])) .
                '&studentToken=' . $studentToken . '&clientJoin=' . $clientJoin . '&webJoin=' . $webJoin;
            $hash    = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
            $url     = $url . $hash;
            $addLive = $this->getDataByUrl($url);

            if ($addLive['code'] == 0) {
                if (empty($addLive["number"])) {$this->mzError('服务器创建失败');}
                //查此次插入数据库的课堂名称
                $url   = $this->zshd_config['api_url'] . '/room/info?';
                $param = 'roomId=' . $addLive["id"];
                $hash  = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
                $url   = $url . $hash;
                $live  = $this->getDataByUrl($url);

                if (empty($live["number"])) {$this->mzError('服务器查询失败');}
                if ($addLive["clientJoin"]) {$liveClientJoin = 1;} else { $liveClientJoin = 0;}
                if ($addLive["webJoin"]) {$liveWebJoin = 1;} else { $liveWebJoin = 0;}
                $data["number"]             = $addLive["number"];
                $data["subject"]            = $live['subject'];
                $data["speaker"]            = $speaker['id'];
                $data["price"]              = floatval($_POST['price']);
                $data["startDate"]          = $addLive["startDate"] / 1000;
                $data["invalidDate"]        = $addLive["invalidDate"] / 1000;
                $data["teacherJoinUrl"]     = $addLive["teacherJoinUrl"];
                $data["studentJoinUrl"]     = $addLive["studentJoinUrl"];
                $data["teacherToken"]       = $addLive["teacherToken"];
                $data["assistantToken"]     = $addLive["assistantToken"];
                $data["studentClientToken"] = $addLive["studentClientToken"];
                $data["studentToken"]       = $addLive["studentToken"];
                $data["scheduleInfo"]       = t($_POST['scheduleInfo']);
                $data["description"]        = t($_POST['description']);
                $data["live_time"]          = $liveTime;
                $data["cover"]              = intval($_POST['live_cover_ids']);
                $data["cate_id"]            = ',' . $_POST['myAdminLevelhidden'] . ',';
                $data["clientJoin"]         = $liveClientJoin;
                $data["webJoin"]            = $liveWebJoin;
                $data["score"]              = intval($_POST['score']);
                $data["SDK_ID"]             = $addLive["id"];
                $data["is_active"]          = 0;
                $result                     = D('Live', 'live')->addLiveInfo($data);
                if (!$result) {$this->mzError('创建失败!');}
                $this->mzSuccess('创建成功');
            } else {
                $this->mzError('服务器出错啦');
            }
        }
    }
    /**
     * 上传直播课程-光慧
     * @return void
     */
    public function doUploadLive()
    {
        $data              = $_POST;
        $data['beginTime'] = strtotime($data['beginTime']) * 1000;
        $data['endTime']   = strtotime($data['endTime']) * 1000;
        $data['cate_id']   = ',' . $_POST['myAdminLevelhidden'] . ',';
        $data['cover']     = $_POST['live_cover_ids'];
        $data['teachers']  = json_encode(array(array('account' => $data['account'], 'passwd' => base64_encode(md5($data['passwd'], true)), 'info' => $data['info'])));
        $data              = array_merge($data, $this->_ghdata());

        if ($data['id']) {
//修改
            $url = $this->gh_config['api_url'] . '/openApi/updateLiveRoom';
            $res = json_decode(request_post($url, $data), true);
            if ($res['code'] == 0) {
                unset($data['teachers']);
                $res = M('zy_live')->where('id=' . $data['id'])->save($data);
                if ($res !== false) {
                    $this->assign('jumpUrl', U('home/User/teacherVideo'));
                    $this->success('修改成功');
                } else {
                    $this->error('修改失败');
                }
            } else {
                $this->error('修改失败');
            }
        } else {
            $url         = $this->gh_config['api_url'] . '/openApi/createLiveRoom';
            $data['uid'] = $this->mid;
            $id          = M('zy_live')->add($data);
            if ($id) {
                $data['id'] = $id;
                $res        = json_decode(request_post($url, $data), true);
                if ($res['code'] == 0) {
                    $data['room_id'] = $res['liveRoomId'];
                    M('zy_live')->where('id=' . $id)->save($data);
                    $this->assign('jumpUrl', U('home/User/teacherVideo'));
                    $this->success('创建成功');
                } else {
                    //删除本地数据
                    M('zy_live')->where('id=' . $id)->delete();
                    $this->error('创建失败');
                }
            } else {
                $this->error('创建失败');
            }
        }
    }

    /**
     * 修改直播课程页面
     * @return void
     */
    public function updateLive()
    {
        $id = intval($_GET['id']);
        if ($_GET['id']) {
            $data               = D('ZyVideo', 'course')->getVideoById(intval($_GET['id']));
            $data['cover_path'] = getAttachUrlByAttachId($data['cover']);
            $this->assign('data', $data);
            $this->assign('id', $id);
        }
        $this->display();
    }

    /**
     * 上传录播课程页面
     * @return void
     */
    public function uploadVideo()
    {
        $this->assign('reurl', $_SERVER['HTTP_REFERER']);
        $this->display();
    }

    //修改录播课程
    public function updateVideo()
    {
        $id = intval($_GET['id']);
        if ($_GET['id']) {
            $data               = D('ZyVideo', 'course')->getVideoById(intval($_GET['id']));
            $data['cover_path'] = getAttachUrlByAttachId($data['cover']);
            $this->assign('data', $data);
            $this->assign('id', $id);
        }
        $this->display();
    }

    //修改线下课程
    public function updateLineClass()
    {
        $id = intval($_GET['id']);
        if ($_GET['id']) {
            $data                 = M('zy_teacher_course')->where('course_id=' . $id)->find();
            $data['cover_path']   = getAttachUrlByAttachId($data['cover']);
            $data['course_price'] = floatval($data['course_price']);
            $this->assign('data', $data);
        }

        $this->assign('id', $id);
        $this->display();
    }

    //章节管理
    public function mannageChapter()
    {

        $id = intval($_GET['id']);

        if ($_GET['id']) {
            $map['vid'] = $id;
            $map['pid'] = 0;
            $res        = M('zy_video_section')->where($map)->select();
            foreach ($res as $key => $val) {
                $tmap['vid'] = $id;
                $tmap['pid'] = $val['zy_video_section_id'];

                $res[$key]['video_section'] = M('zy_video_section')->where($tmap)->field('title')->select();
                foreach ($val['video_section'] as $v) {

                }
            }
        }

        $this->assign('data', $res);
        $this->display();
    }
    /**
     * 上传录播课程
     * @return void
     */
    public function doAddVideo()
    {

        $post = $_POST;
        if (empty($post['video_title'])) {
            exit(json_encode(array('status' => '0', 'info' => "课程标题不能为空")));
        }

        if (empty($post['video_type'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择课程类型")));
        }

        if (empty($post['video_levelhidden'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择课程分类")));
        }

        // if (empty($post['video_binfo'])) {
        //     exit(json_encode(array('status' => '0', 'info' => "请输入课程简介")));
        // }

        if (empty($post['video_intro'])) {
            exit(json_encode(array('status' => '0', 'info' => "请输入课程简介")));
        }

        if ($post['v_price'] == '') {
            exit(json_encode(array('status' => '0', 'info' => "课程价格不能为空")));
        }

        if (!is_numeric($post['v_price']) || preg_match("/^-[0-9]+(\.[0-9]+)?$/", $post['v_price'])) {
            exit(json_encode(array('status' => '0', 'info' => "课程价格格式错误")));
        }

        //if(ereg("^[0-9]*[1-9][0-9]*$",$_POST['v_price'])!=1) exit(json_encode(array('status'=>'0','info'=>"课程价格必须为正整数")));
        if ($post['t_price'] == '') {
            exit(json_encode(array('status' => '0', 'info' => "销售价格不能为空")));
        }

        if (!is_numeric($post['t_price']) || preg_match("/^-[0-9]+(\.[0-9]+)?$/", $post['t_price'])) {
            exit(json_encode(array('status' => '0', 'info' => "销售价格格式错误")));
        }

        //if(empty($post['videokey'])) exit(json_encode(array('status'=>'0','info'=>"请上传视频")));
        if (empty($post['listingtime'])) {
            exit(json_encode(array('status' => '0', 'info' => "上架时间不能为空")));
        }

        if (empty($post['uctime'])) {
            exit(json_encode(array('status' => '0', 'info' => "下架时间不能为空")));
        }

        if (empty($post['cover_ids'])) {
            exit(json_encode(array('status' => '0', 'info' => "课程封面不能为空")));
        }

        //if(intval($post['v_price']) > 1000) exit(json_encode(array('status'=>'0','info'=>"课程市场价格不能超过1000元")));
        $data['starttime']   = $post['starttime'] ? strtotime($post['starttime']) : 0; //限时开始时间
        $data['endtime']     = $post['endtime'] ? strtotime($post['endtime']) : 0; //限时结束时间
        $data['listingtime'] = $post['listingtime'] ? strtotime($post['listingtime']) : 0; //上架时间
        $data['uctime']      = $post['uctime'] ? strtotime($post['uctime']) : 0; //下架时间
        if ($data['endtime'] < $data['starttime'] || $data['uctime'] < $data['listingtime']) {
            exit(json_encode(array('status' => '0', 'info' => '结束时间不能小于开始时间')));
        }

        $myAdminLevelhidden       = getCsvInt(t($post['video_levelhidden']), 0, true, true, ','); //处理分类全路径
        $fullcategorypath         = explode(',', $post['video_levelhidden']);
        $category                 = array_pop($fullcategorypath);
        $category                 = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况
        $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
        $data['video_category']   = $category == '0' ? array_pop($fullcategorypath) : $category;

        $video_tag           = t($post['video_tag']);
        $data['video_title'] = t($post['video_title']); //课程名称
        $data['video_intro'] = $post['video_intro']; //课程介绍
        $data['v_price']     = round($post['v_price'], 2); //市场价格
        $data['t_price']     = round($post['t_price'], 2); //销售价格

        $data['cover']         = trim($post['cover_ids'], '|'); //封面
        $data['videofile_ids'] = isset($post['videofile_ids']) ? intval($post['videofile_ids']) : 0; //课件id
        $data["teacher_id"]    = M('zy_teacher')->where('uid=' . $this->mid)->getField('id');
        $data["mhm_id"]        = M('zy_teacher')->where('uid=' . $this->mid)->getField('mhm_id');

        $video_count = M('zy_video')->where('id = ' . $post['id'])->count();
        if ($video_count == 0) {
            //获取审核配置
            $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
            if ((!$this->open_school && $verify_config['teacher_platform_switch'] == 1) || ($this->open_school && $verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] == 1)) {
                $data['is_activity'] = 1;
            } else {
                $data['is_activity'] = 4;
            }
        }
        if ($post['id']) {
            $data['utime'] = time();
            $result        = M('zy_video')->where('id = ' . $post['id'])->data($data)->save();
        } else {
            $data['ctime'] = time();
            $data['utime'] = time();
            $data['uid']   = $this->mid;
            $result        = M('zy_video')->data($data)->add();
        }

        if ($result) {
            unset($data);
            if ($post['id']) {
                model('Tag')->setAppName('classroom')->setAppTable('zy_video')->deleteSourceTag($post['id']);
                $tag_reslut = model('Tag')->setAppName('classroom')->setAppTable('zy_video')->addAppTags($post['id'], $video_tag);
            } else {
                $tag_reslut = model('Tag')->setAppName('classroom')->setAppTable('zy_video')->addAppTags($result, $video_tag);
            }
            $video_tag           = t($post['video_tag']);
            $data['v_price']     = $post['v_price']; //市场价格
            $data['str_tag']     = implode(',', getSubByKey($tag_reslut, 'name'));
            $data['listingtime'] = $post['listingtime'] ? strtotime($post['listingtime']) : 0; //上架时间
            $data['uctime']      = $post['uctime'] ? strtotime($post['uctime']) : 0; //下架时间
            $data['tag_id']      = ',' . implode(',', getSubByKey($tag_reslut, 'tag_id')) . ',';
            $map['id']           = $post['id'] ? $post['id'] : $result;
            M('zy_video')->where($map)->data($data)->save();

            if ($post['id']) {
                exit(json_encode(array('status' => '1', 'info' => '编辑成功', 'data' => $map['id'])));
            } else {
                exit(json_encode(array('status' => '1', 'info' => '添加成功', 'data' => $map['id'])));
            }
        } else {
            exit(json_encode(array('status' => '0', 'info' => '系统繁忙，请稍后再试')));
        }
    }

    /**
     * 上传线下课程
     * @return void
     */
    public function doAddTeacherCourse()
    {

        $post = $_POST;
        if (empty($post['video_title'])) {
            exit(json_encode(array('status' => '0', 'info' => "课程标题不能为空")));
        }

        if (empty($post['video_type'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择课程类型")));
        }

        if (empty($post['video_levelhidden'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择课程分类")));
        }

        // if (empty($post['video_binfo'])) {
        //     exit(json_encode(array('status' => '0', 'info' => "请输入课程简介")));
        // }

        if (empty($post['video_intro'])) {
            exit(json_encode(array('status' => '0', 'info' => "请输入课程简介")));
        }

        if (preg_match('/^\d+$/', $_POST['v_price']) == 0) {
            exit(json_encode(array('status' => '0', 'info' => "课程价格必须为非负整数")));
        }

        //if(empty($post['v_price'])) exit(json_encode(array('status'=>'0','info'=>"课程价格不能为空")));
        //if(ereg("^[0-9]*[1-9][0-9]*$",$_POST['v_price'])!=1) exit(json_encode(array('status'=>'0','info'=>"课程价格必须为正整数")));
        if (empty($post['listingtime'])) {
            exit(json_encode(array('status' => '0', 'info' => "开课时间不能为空")));
        }

        if (empty($post['uctime'])) {
            exit(json_encode(array('status' => '0', 'info' => "结束时间不能为空")));
        }

        if (empty($post['cover_ids'])) {
            exit(json_encode(array('status' => '0', 'info' => "课程封面不能为空")));
        }

        $data['listingtime'] = $post['listingtime'] ? strtotime($post['listingtime']) : 0; //开课时间
        $data['uctime']      = $post['uctime'] ? strtotime($post['uctime']) : 0; //结束时间
        if ($data['uctime'] < $data['listingtime']) {
            exit(json_encode(array('status' => '0', 'info' => '结束时间不能小于开课时间')));
        }

        $myAdminLevelhidden       = getCsvInt(t($post['video_levelhidden']), 0, true, true, ','); //处理分类全路径
        $fullcategorypath         = explode(',', $post['video_levelhidden']);
        $category                 = array_pop($fullcategorypath);
        $category                 = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况
        $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
        $data['course_category']  = $category == '0' ? array_pop($fullcategorypath) : $category;

        $data['course_name']  = t($post['video_title']); //课程名称
        $data['course_binfo'] = t($post['video_binfo']); //课程介绍
        $data['course_intro'] = $post['video_intro']; //课程介绍
        $data['course_price'] = $post['v_price']; //价格
        $data['cover']        = intval($post['cover_ids']); //封面
        $data['address']      = t($post['address']); //授课地点
        $data["teacher_id"]   = M('zy_teacher')->where('uid=' . $this->mid)->getField('id');
        $data["mhm_id"]       = M('zy_teacher')->where('uid=' . $this->mid)->getField('mhm_id');
        $data['ctime']        = time();
        //获取默认机构
        $default_school = $this->open_school ? D('School', 'school')->getDefaultSchol('id') : $this->school_id;
        //获取审核配置
        $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
        //单机构审核判断
        if ($this->open_school) {
            if ($verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] == 1) {
                $data['is_activity'] = 1;
            } elseif ($verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] != 1) {
                $data['is_activity'] = 0;
            } else {
                if ($data["mhm_id"] && $data["mhm_id"] == $default_school) {
                    $data['is_activity'] = 0;
                } else {
                    $data['is_activity'] = 2;
                }
            }
        } else {
            if ($verify_config['teacher_platform_switch'] == 1) {
                $data['is_activity'] = 1;
            } else {
                $data['is_activity'] = 2;
            }
        }

        if ($post['id']) {
            //$is_activity = M('zy_teacher_course')->where('course_id = '. $post['id'])->getField('is_activity');
            $result = M('zy_teacher_course')->where('course_id = ' . $post['id'])->data($data)->save();
        } else {
            $data['course_uid'] = $this->mid;
            $result             = M('zy_teacher_course')->data($data)->add();
        }

        if ($result) {
            if ($post['id']) {
                exit(json_encode(array('status' => '1', 'info' => '编辑成功')));
            } else {
                exit(json_encode(array('status' => '1', 'info' => '添加成功')));
            }
        } else {
            exit(json_encode(array('status' => '0', 'info' => '系统繁忙，请稍后再试')));
        }
    }

    /**
     * 上传直播课程
     * @return void
     */
    public function doAddLive()
    {

        if (empty($_POST['video_title'])) {$this->error("课程标题不能为空");}
        if (empty($_POST['video_type'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择课程类型")));
        }

        if (empty($_POST['video_levelhidden'])) {$this->error("请选择课程分类");}
        //if (empty($_POST['video_binfo'])) {$this->error("请输入课程简介");}
        if (empty($_POST['video_intro'])) {$this->error("请输入课程简介");}
        if ($_POST['v_price'] == '') {
            exit(json_encode(array('status' => '0', 'info' => "市场价格不能为空")));
        }

        if (!is_numeric($_POST['v_price']) || preg_match("/^-[0-9]+(\.[0-9]+)?$/", $_POST['v_price'])) {
            exit(json_encode(array('status' => '0', 'info' => "市场价格格式错误")));
        }

        if ($_POST['t_price'] == '') {
            exit(json_encode(array('status' => '0', 'info' => "销售价格不能为空")));
        }

        if (!is_numeric($_POST['t_price']) || preg_match("/^-[0-9]+(\.[0-9]+)?$/", $_POST['t_price'])) {
            exit(json_encode(array('status' => '0', 'info' => "销售价格格式错误")));
        }

        if (empty($_POST['listingtime'])) {$this->error("上架时间不能为空");}
        if (empty($_POST['uctime'])) {$this->error("下架时间不能为空");}
        if (strtotime($_POST['uctime']) < strtotime($_POST['listingtime'])) {$this->error("下架时间不能小于上架时间");}
        if (empty($_POST['cover_ids'])) {$this->error("课程封面不能为空");}
        if (empty($_POST['maxmannums'])) {$this->error("最大并发量不能为空");}

        $myAdminLevelhidden       = getCsvInt(t($_POST['video_levelhidden']), 0, true, true, ','); //处理分类全路径
        $fullcategorypath         = explode(',', $_POST['video_levelhidden']);
        $category                 = array_pop($fullcategorypath);
        $category                 = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况
        $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
        $data['video_category']   = $category == '0' ? array_pop($fullcategorypath) : $category;

        $time = time();
        if ($this->base_config['live_opt'] == 7) {
            //classin
            $data['live_type'] = 7;

            //eeo注册用户
            $user_url = $this->eeo_xbkConfig['api_url'] . "register";

            //讲师信息
            $speaker      = M('zy_teacher')->where("uid=" . $this->mid)->field('id,uid,name,info')->find();
            $user_info    = M('user')->where(['uid' => $speaker['uid']])->field('phone,password')->find();
            $speaker_info = M('user_verified')->where("uid=" . intval($speaker['uid']))->field('id,uid,phone,realname,idcard')->find();

            if (!$user_info['phone']) {
                // && !$speaker_info['phone']
                $this->error("该用户未绑定手机号");
            }

            $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_public_data['timeStamp'] = $time;
            $query_user_data['telephone']   = $user_info['phone']; //? : $speaker_info['phone']
            $query_user_data['nickname']    = $speaker['name'];
            $query_user_data['md5pass']     = $user_info['password'];

            $live_user_res = getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));

            if ($live_user_res->error_info->errno == 1 || $live_user_res->error_info->errno == 135) {
                unset($query_user_data['md5pass']);

                //如果已注册就修改用户信息
                if ($live_user_res->error_info->errno == 135) {
                    $user_url = $this->eeo_xbkConfig['api_url'] . "editUserInfo";

                    getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));
                }

                $teacher_url = $this->eeo_xbkConfig['api_url'] . "addTeacher";

                $query_teacher_data['teacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];
                $query_teacher_data['teacherName']    = $speaker['name'];

                $live_teacher_res = getDataByPostUrl($teacher_url, array_merge($query_public_data, $query_teacher_data));

                if ($live_teacher_res->error_info->errno != 1 && $live_teacher_res->error_info->errno != 133) {
                    $this->error("eeo讲师添加失败");
                }

            } else {
                $this->error("eeo用户注册失败");
            }

            $url = $this->eeo_xbkConfig['api_url'] . "addCourse";

            $query_live_data['SID']                = $this->eeo_xbkConfig['api_key'];
            $query_live_data['safeKey']            = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_live_data['timeStamp']          = $time;
            $query_live_data['courseName']         = t($_POST['video_title']);
            $query_live_data['expiryTime']         = strtotime($_POST['uctime']);
            $query_live_data['mainTeacherAccount'] = $speaker_info['phone'];
            $query_live_data['courseIntroduce']    = t($_POST['video_binfo']);

            $live_res = getDataByPostUrl($url, $query_live_data);

            if ($live_res->error_info->errno != 1) {
                $this->error("eeo创建直播课程失败");
            }
        }
        $data['live_type'] = intval($this->base_config['live_opt']);

        $data['uid']            = $this->mid;
        $data['live_course_id'] = $live_res->data;
        //$data['ctime']          = $time;
        $data['type'] = 2;
        //$data['is_activity']    = 1;
        $data['video_title'] = t($_POST['video_title']);
        $data['cover']       = intval($_POST['cover_ids']);
        //$data['video_binfo'] = $_POST['video_binfo'];
        $data['video_intro']    = $_POST['video_intro'];
        $data["teacher_id"]     = M('zy_teacher')->where('uid=' . $this->mid)->getField('id');
        $data["mhm_id"]         = M('zy_teacher')->where('uid=' . $this->mid)->getField('mhm_id');
        $data['maxmannums']     = intval($_POST['maxmannums']);
        $data['is_best']        = intval($_POST['is_best']);
        $data['best_sort']      = intval($_POST['best_sort']);
        $data['is_best_like']   = intval($_POST['is_best_like']);
        $data['best_like_sort'] = intval($_POST['best_like_sort']);
        $data['v_price']        = floatval($_POST['v_price']);
        $data['t_price']        = floatval($_POST['t_price']);
        $data['listingtime']    = strtotime($_POST['listingtime']);
        $data['uctime']         = strtotime($_POST['uctime']);
        $data['video_score']    = intval($_POST['video_score']) * 20;
        $data['vip_level']      = intval($_POST['vip_level']); //vip等级

        if (isset($_POST['crow_id']) && !empty($_POST['crow_id'])) {
            $data['crow_id'] = intval($_POST['crow_id']); //众筹id
        }

        //获取默认机构
        $default_school = $this->open_school ? D('School', 'school')->getDefaultSchol('id') : $this->school_id;
        //获取审核配置
        $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
        //单机构审核判断
        if ($this->open_school) {
            if ($verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] == 1) {
                $data['is_activity'] = 1;
            } elseif ($verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] != 1) {
                $data['is_activity'] = 3;
            } else {
                if ($data["mhm_id"] && $data["mhm_id"] == $default_school) {
                    $data['is_activity'] = 3;
                } else {
                    $data['is_activity'] = 2;
                }
            }
        } else {
            if ($verify_config['teacher_platform_switch'] == 1) {
                $data['is_activity'] = 1;
            } else {
                $data['is_activity'] = 2;
            }
        }

        $data['utime'] = time();
        if ($_POST['id']) {
            unset($data['live_type']);
            $result = M('zy_video')->where('id = ' . $_POST['id'])->data($data)->save();
        } else {
            $data['ctime'] = time();
            $data['uid']   = $this->mid;
            $result        = M('zy_video')->add($data);
        }

        //$this->assign('jumpUrl',U('live/AdminLive/index'));

//            if(isset($data['crow_id']) && !empty($data['crow_id']) && $res){
        //                $this->error("添加失败");
        //            }
        if ($result) {
            if ($_POST['id']) {
                exit(json_encode(array('status' => '1', 'info' => '编辑成功')));
            } else {
                exit(json_encode(array('status' => '1', 'info' => '添加成功')));
            }
        } else {
            exit(json_encode(array('status' => '0', 'info' => '系统繁忙，请稍后再试')));
        }
    }

    //添加/修改教师的面授课程
    public function doteachcourse()
    {
        if ($_POST['num_list']) {
            $num = explode(",", $_POST['num_list']);
            $mid = $this->mid;
            $tid = M('zy_teacher')->where('uid =' . $mid)->getField('id');
            foreach ($num as $key => $value) {
                if (!is_numeric($_POST['course_price_' . $value])) {$this->error('价格必须为数字');}
                $map = array(
                    'course_name'    => $_POST['course_name_' . $value],
                    'course_teacher' => $tid,
                    'course_price'   => $_POST['course_price_' . $value],
                    'course_inro'    => $_POST['course_inro_' . $value],
                    'ctime'          => time(),
                );
                M('zy_teacher_course')->data($map)->add();
            }
        }
        if ($_POST['old_num_list']) {
            $mid          = $this->mid;
            $tid          = M('zy_teacher')->where('uid =' . $mid)->getField('id');
            $old_num_list = explode(",", $_POST['old_num_list']);
            foreach ($old_num_list as $key => $value) {
                $list = explode("-", $value);
                if ($list[2] == 0) {
                    $map = array(
                        'course_name'    => $_POST['course_name_' . $list[0]],
                        'course_teacher' => $tid,
                        'course_price'   => $_POST['course_price_' . $list[0]],
                        'course_inro'    => $_POST['course_inro_' . $list[0]],
                        'ctime'          => time(),
                    );
                    M('zy_teacher_course')->data($map)->where("course_id=" . $list[1])->save();
                } else {
                    M('zy_teacher_course')->data('is_del=1')->where("course_id=" . $list[1])->save();
                }
            }
        }
        exit(json_encode(array('status' => '1', 'info' => '操作成功')));
    }

    /**
     * 删除录播课程
     * @return void
     */
    public function delvideo()
    {
        $id  = $_POST["id"];
        $res = M('zy_video')->where('id=' . $id)->save(array('is_del' => 1));
        if ($res) {
            exit(json_encode(array('status' => '1', 'info' => '已删除')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '操作繁忙,请稍后再试')));
        }
    }

    /**
     * 删除直播课程
     * @return void
     */
    public function dellive()
    {
        if ($this->base_config['live_opt'] == 1) {
            $SDK_ID = t($_POST['id']);

            $url     = $this->zshd_config['api_url'] . '/room/deleted?';
            $param   = 'roomId=' . $SDK_ID;
            $hash    = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
            $url     = $url . $hash;
            $delLive = $this->getDataByUrl($url);

            if ($delLive['code'] == 0) {
                $map    = array('SDK_ID' => $SDK_ID);
                $result = D('Live', 'live')->delALiveInfo($map);
                if ($result) {
                    $return['status'] = 0;
                    $return['info']   = "关闭失败"; // 数据库操作失败
                }
                $return['status'] = 1;
                $return['info']   = '删除成功';
            } else {
                $return['status'] = 0;
                $return['info']   = '删除失败';
            }
            exit(json_encode($return));
        } else if ($this->base_config['live_opt'] == 2) {

        } else if ($this->base_config['live_opt'] == 3) {
            $data['id'] = intval($_POST['id']);
            $data       = array_merge($data, $this->_ghdata());
            $url        = $this->gh_config['api_url'] . '/openApi/deleteLiveRoom';
            $res        = json_decode(request_post($url, $data), true);
            if (M('zy_video')->where('id=' . $data['id'] . ' and uid=' . $this->mid)->delete()) {
                M('arrange_course')->where('course_id =' . $data['id'])->delete();
                $return['status'] = 1;
                $return['data']   = '删除成功';
            } else {
                $return['status'] = 0;
                $return['data']   = '删除失败';
            }
            exit(json_encode($return));
        }
    }

    //删除教师的面授课程
    public function delteachcourse()
    {
        $result = M('zy_teacher_course')->where('course_id=' . $_POST['id'])->data(array('is_del' => 1))->save();
        if ($result) {
            exit(json_encode(array('status' => '1', 'info' => '已删除')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '操作繁忙,请稍后再试')));
        }
    }

    /**
     * 删除线下课程
     * @return void
     */
    public function delLineClass()
    {
        $id  = $_POST["id"];
        $res = M('zy_teacher_course')->where('course_id=' . $id)->save(array('is_del' => 1));
        if ($res) {
            exit(json_encode(array('status' => '1', 'info' => '已删除')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '操作繁忙,请稍后再试')));
        }
    }

    public function checkDeatil()
    {
        $map = array("id" => $_GET['id'], 'is_del' => 0);

        $teacher_article = M("zy_teacher_article")->where($map)->find();
        if (!$teacher_article) {
            $this->error("文章不存在");
        }
        $this->assign($teacher_article);
        $this->display();
    }

    //教师信息设置
    public function teacherDeatil()
    {
        $type = intval($_GET['type']);
        if ($type < 0 || $type > 3) {
            $type = 0;
        }
        //教师资料
        $teacher_info                     = M("zy_teacher")->where("uid=" . $this->mid, 'is_del=0')->find();
        $teacherschedule                  = $teacher_info["teacher_schedule"];
        $teacher_info["teacher_schedule"] = explode(",", $teacher_info["teacher_schedule"]);
        $teacher_schedule                 = M("zy_teacher_schedule")->where("pid=0")->findALL();
        $teacher_level                    = array();
        for ($i = 0; $i < 3; $i++) {
            foreach ($teacher_schedule as $key => $value) {
                $level               = M("zy_teacher_schedule")->where("pid=" . $value["id"])->findALL();
                $teacher_level[$i][] = $level[$i];
            }
        }
        $teacher_info['title'] = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $teacher_info['title_category'])->getField('title') ?: '普通讲师';
        $map                   = array("tid" => $teacher_info['id'], 'is_del' => 0);
        //教师文章
        $teacher_article = M("zy_teacher_article")->where($map)->findPage();
        //教师经历
        $teacher_details = M("zy_teacher_details")->where($map)->findPage();
        foreach ($teacher_details['data'] as $key => $val) {
            $teacher_details['data'][$key]['head_id'] = D('ZyTeacher', 'classroom')->where('uid=' . $this->mid)->getField('head_id');
            if ($val['type'] == 1) {$teacher_details['data'][$key]['type'] = '过往经历';} else if ($val['type'] == 2) {$teacher_details['data'][$key]['type'] = '相关案例';}
        }

        //播放器
        $player_type = getAppConfig("player_type");

        $this->assign('title', $title);
        $this->assign('teacher_level', $teacher_level);
        $this->assign("teacher_schedule", $teacher_schedule);
        $this->assign("teacherschedule", $teacherschedule);
        $this->assign("teacher_info", $teacher_info);
        $this->assign("teacher_article", $teacher_article['data']);
        $this->assign("teacher_details", $teacher_details['data']);
        $this->assign("teacher_photos", $teacher_photos['data']);
        $this->assign("photos_deatil", $photos_deatil['data']);
        $this->assign("video_address", $video_address);
        $this->assign("player_type", $player_type);
        $this->assign("type", $type);
        $this->display();
    }

    //教师资料设置
    public function doteacherDeatil()
    {
        $id = intval($_POST['id']);
        //要添加的数据
        $data = array(
            'name'          => filter_keyword(t($_POST['name'])),
            'ctime'         => time(),
            'info'          => $_POST['info'],
            'head_id'       => trim(t($_POST['large_cover'])),
            'background_id' => trim(t($_POST['background'])),
        );
        $res = M('zy_teacher')->where("id=" . $id)->save($data);
        if (!$res) {
            exit(json_encode(array('status' => '0', 'info' => '编辑失败')));
        }

        exit(json_encode(array('status' => '1', 'info' => '编辑成功')));
    }

    //根据url读取文本
    private function getDataByUrl($url, $type = true)
    {
        return json_decode(file_get_contents($url), $type);
    }

    //删除关注讲师
    public function delFollow()
    {
        $id  = intval($_POST['id']);
        $res = model('Follow')->where('follow_id=' . $id)->delete();
        if ($res) {
            echo 200;
            exit;
        } else {
            echo 500;
            exit;
        }
    }

    //删除学习记录
    public function delLearn()
    {
        $id             = intval($_POST['id']);
        $data['is_del'] = 1;
        $where          = array(
            'id'  => $id,
            'uid' => $this->mid,
        );
        $res = M('learn_record')->where($where)->save($data);

        if ($res) {
            echo 200;
            exit;
        } else {
            echo 500;
            exit;
        }
    }

    //收货地址设置
    public function address()
    {
        $id = intval($_GET['id']);
        if ($id) {
            $map     = array('id' => $id, 'is_del' => 0);
            $address = D('Address', 'home')->where($map)->find();
        }
        $map                  = array('uid' => $this->mid, 'is_del' => 0);
        $data                 = D('Address', 'home')->where($map)->order('ctime DESC')->findPage(10);
        $data['usedCounts']   = $data['data'] ? count($data['data']) : 0;
        $data['usableCounts'] = 10 - $data['usedCounts'];

        $area = model('Area')->getAreaList(0);

        $this->assign('area', $area);
        $this->assign("address", $address);
        $this->assign("data", $data);
        $this->display();
    }
    //处理添加/修改 收货地址
    public function updateAddress()
    {

        $id = $_POST['id'];
        //判断收货地址是否达到上限
        $count = D('Address', 'home')->where('uid=' . $this->mid)->count();
        if (!$id && $count >= 10) {
            $this->error("收货地址已达上限！");
        }
        if ($_POST['city_ids_hidden']) {
            @list($province, $city, $area) = array_filter(explode(',', $_POST['city_ids_hidden']));
            $location                      = model('Area')->getAreaName($_POST['city_ids_hidden']);
        } else {
            $province              = $_POST['province'];
            $city                  = $_POST['city'];
            $area                  = $_POST['area'];
            $location              = t($_POST['city_names']);
            $location ?: $location = model('Area')->getAreaName([$province, $city, $area]);
        }
        $data = array(
            'uid'        => intval($this->mid),
            'name'       => filter_keyword(t($_POST['name'])),
            'phone'      => t($_POST['phone']),
            'province'   => intval($province),
            'city'       => intval($city),
            'area'       => intval($area),
            'address'    => filter_keyword(t($_POST['address'])),
            'location'   => $location,
            'is_default' => intval($_POST['is_default']),
            'ctime'      => time(),
        );
        if (!empty($data['is_default']) && $data['is_default'] == '1') {
            D('Address', 'home')->where('uid=' . $data['uid'])->setField('is_default', 0);
        }
        if (!$id) {
            $res = D('Address', 'home')->addAddress($data);
            if (!$res) {
                $this->error("添加收货地址失败！");
            }

            $this->success("添加收货地址成功!");
        } else {
            $map['id'] = $id;
            $res       = D('Address', 'home')->updateAddress($map, $data);
            if (!$res) {
                $this->error("修改收货地址失败！");
            }

            $this->success("修改收货地址成功!");
        }
    }
    //删除收货地址
    public function delAddress()
    {
        $id             = intval($_POST['id']);
        $data['is_del'] = 1;
        $where          = array(
            'id'  => $id,
            'uid' => $this->mid,
        );
        $res = D('Address', 'home')->where($where)->delete();
        if ($res) {
            $this->ajaxReturn('', '删除成功', 1);
        } else {
            $this->ajaxReturn('', '删除失败', 0);
        }
    }

    //点播课时管理
    public function addcourse()
    {
        if ($_POST['chaptertitle'] || $_POST['couretitle'] || empty($_POST) == false) {

            if (t($_POST['chaptertitle'])) {
                $title          = t($_POST['chaptertitle']);
                $chapter['vid'] = t($_POST['id']);
                $pid            = 0;
                $addchapter     = D('VideoSection', 'course')->setTable('zy_video_section')->addTreeCategory($pid, $title, $chapter);

                if ($addchapter) {
                    exit(json_encode(array('status' => '1', 'info' => '添加成功')));
                } else {
                    exit(json_encode(array('status' => '0', 'info' => '添加失败')));
                }
            } else if ($_POST['video_title'] && !$_POST['couretitle']) {
                exit(json_encode(array('status' => '0', 'info' => '添加失败')));
            }

            $duration = '00:00:00';
            //上传课时类型
            $type = intval($_POST['type']);

            if ($type == 5) {
                // 视频时长
                $duration = t($_POST['duration']);
                // 储存空间
                $upload_room = 0;
            } else {
                //获取上传附件key
                $videokey = t($_POST['videokey']);
                //判断是否上传文件
                if (empty($videokey)) {
                    $this->error("请先上传视频");
                }
                // 储存空间
                $upload_room        = getAppConfig('upload_room', 'basic');
                $data['video_type'] = $upload_room;
            }

            //获取上传空间 0本地 1七牛 2阿里云 4CC
            if (in_array($upload_room, [1, 2, 6])) {
                // 上传到七牛,阿里云,转码
                $file_size                  = 0;
                $data['transcoding_status'] = in_array($_POST['type'], [1, 2, 4]) ? 2 : 1;
                $data['is_syn']             = 1;
                $video_address              = '';
            } else if ($upload_room == 4) {
                // cc
                $find_url = $this->cc_video_config['cc_apiurl'] . 'video/v2?';
                $play_url = $this->cc_video_config['cc_apiurl'] . 'video/playcode?';

                $query['videoid'] = urlencode(t($videokey));
                $query['userid']  = urlencode($this->cc_video_config['cc_userid']);
                $query['format']  = urlencode('json');

                $time = time();

                $video_hash_str = createVideoHashedQueryString($query, $time);
                $find_url       = $find_url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];
                $play_url       = $play_url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];

                $info_res = getDataByUrl($find_url);
                $play_res = getDataByUrl($play_url);
                $duration = t($_POST['duration']) ?: secondsToHour($info_res['video']['duration']);

                $video_address              = $play_res['video']['playcode'];
                $file_size                  = $info_res['video']['definition'][3]['filesize'] ?: 0;
                $data['is_syn']             = 0;
                $data['video_type']         = $_POST['type'] == 4 ? 0 : 4;
                $data['transcoding_status'] = 2;
            } else {
                // 本地
                //课时类型为视频链接时特殊处理
                if ($type == 5) {
                    $video_address = t($_POST['video_url']);
                } else {
                    $attach_id = intval($_POST['attach_ids']);
                    if ($attach_id) {
                        $video_address = getAttachUrlByAttachId($attach_id);
                    } else {
                        $video_address = $_POST['video_address'];
                    }
                }
                $file_size          = filesize(model('Attach')->getFilePath($attach_id));
                $data['video_type'] = 0;
                $data['is_syn']     = 1;
                // 本地视频和文档
                $data['transcoding_status'] = in_array($_POST['type'], [1, 2, 4]) ? 2 : 1;
            }

            $school_id = model('User')->where('uid=' . $this->mid)->getField('mhm_id');

            $data['uid']            = $this->mid;
            $data['type']           = $type;
            $data['video_address']  = $video_address;
            $data['videokey']       = $videokey;
            $data['ctime']          = time();
            $data['title']          = t($_POST['myvideo_title']);
            $data['duration']       = $duration;
            $data['filesize']       = $file_size;
            $data['mhm_id']         = $school_id;
            $data['is_transcoding'] = getAppConfig('segment_open', 'basic');
            //默认课程分类
            $videoInfo                = D('ZyVideo', 'course')->where(['id' => $_POST['id']])->field('video_category,fullcategorypath')->find();
            $data['fullcategorypath'] = $videoInfo['fullcategorypath'];
            $data['video_category']   = $videoInfo['video_category'];

            if (t($_POST['couretitle']) && ($videokey || ($type == 5 && $_POST['video_url']))) {
                $res = M('zy_video_data')->add($data);
            }
            if ($res && t($_POST['courepid'] != 0)) {
                $data = t($_POST['couretitle']);
                if (getAppConfig('upload_room', 'basic') != 4) {
                    $video_space = M('zy_video_space')->where('mhm_id=' . $school_id)->find();
                    if ($video_space) {
                        $data['used_video_space'] = $video_space['used_video_space'] + $file_size;
                        M('zy_video_space')->where('mhm_id=' . $school_id)->save($data);
                    } else {
                        $data['mhm_id']           = $school_id;
                        $data['used_video_space'] = $file_size;
                        M('zy_video_space')->add($data);
                    }
                }

                $result['vid']   = t($_POST['id']);
                $result['pid']   = t($_POST['courepid']);
                $result['title'] = t($_POST['couretitle']);
                $result['cid']   = $res;

                //判断是否为平台讲师
                $mhm_id         = D('ZyTeacher', 'classroom')->getTeacherStrByMap(['uid' => $this->mid], 'mhm_id');
                $default_school = $this->open_school ? D('School', 'school')->where('is_default=1')->getField('id') : $this->school_id;
                //获取审核配置
                $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
                //单机构审核判断
                if ($this->open_school) {
                    if ($verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] == 1) {
                        $result['is_activity'] = 1;
                    } elseif ($verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] != 1) {
                        $result['is_activity'] = 3;
                    } else {
                        if ($mhm_id && $mhm_id == $default_school) {
                            $result['is_activity'] = 3;
                        } else {
                            $result['is_activity'] = 2;
                        }
                    }
                } else {
                    if ($verify_config['teacher_platform_switch'] == 1) {
                        $result['is_activity'] = 1;
                    } else {
                        $result['is_activity'] = 2;
                    }
                }

                $resadd        = M('zy_video_section')->add($result);
                $video_section = M('zy_video_section')->where(array('vid' => $result['vid'], 'pid' => ['neq', 0], 'is_activity' => ['gt', 1]))->count();
                if ($res && $resadd) {
                    if ((!$this->open_school && $verify_config['teacher_platform_switch'] != 1) || ($this->open_school && ($verify_config['teacher_school_switch'] != 1 || $verify_config['teacher_platform_switch'] != 1))) {
                        if ($video_section) {
                            $videoData['is_activity'] = 4;
                        }
                        $section = M('zy_video_section')->where(array('vid' => $result['vid'], 'pid' => ['neq', 0], 'is_activity' => 1))->count();
                        if ($section) {
                            $videoData['is_activity'] = 7;
                        }
                        $videoData['utime'] = time();
                        M('zy_video')->where('id = ' . $_POST['id'])->data($videoData)->save();
                    }
                    exit(json_encode(array('status' => '1', 'info' => '添加成功')));
                } else {
                    exit(json_encode(array('status' => '0', 'info' => '添加失败')));
                }
            }
        } else {
            //获取配置上传空间   0本地 1七牛 2阿里云 4CC
            $upload_room = getAppConfig('upload_room', 'basic');
            if ($upload_room == 4) {
                $filename = rand(5, 8) . time();
                $this->assign("ccvideo_config", $this->cc_video_config);
            }

            $video_category = M("zy_video_category")->where("type=1")->findAll();
            $this->assign("category", $video_category);
            $id = intval($_GET['id']);
            if ($_GET['id']) {
                $map['vid'] = $id;
                $map['pid'] = 0;
                $res        = M('zy_video_section')->where($map)->select();
                $issection  = 0;
                foreach ($res as $key => $val) {
                    $tmap['vid'] = $id;
                    $tmap['pid'] = $val['zy_video_section_id'];
                    $issection   = 1;

                    $res[$key]['video_section'] = M('zy_video_section')->where($tmap)->select();

                    foreach ($res[$key]['video_section'] as $keys => $value) {
                        $res[$key]['video_section'][$keys]['videotitle'] = M('zy_video_data')->where('id =' . $value['cid'])->getField('title');
                    }

                    $res[$key]['coursecount'] = count($res[$key]['video_section']);

                }

            }

            $this->assign('data', $res);

            $id = intval($_GET['id']);
            if ($id) {
                $data               = D('ZyVideo', 'course')->getVideoById($id);
                $data['cover_path'] = getAttachUrlByAttachId($data['cover']);
                //判断课程课时是否存在
                $data['section_count'] = D('ZyVideo', 'course')->getVideoSectionCount($id);

                $this->assign($data);
            }

            $this->assign('upload_room', $upload_room);
            $this->assign('issection', $issection);

            $this->assign("filename", $filename);
            $this->display();
        }
    }

    //直播课时管理
    public function addlive()
    {
        $live_id = intval($_GET['id']);
        $id      = intval($_POST['id']);
        if (!$live_id) {
            $live_id = intval($_POST['live_id']);
        }
        $liveInfo  = D('Live', 'live')->findLiveAInfo(array('id' => $live_id), 'id,teacher_id,live_type,maxmannums');
        $live_type = $liveInfo['live_type']; //1展视互动 2三芒 3光慧 4CC 5微吼 6cc小班课 7eeo

        // 数据的格式化
        $order            = 'id desc';
        $map['live_id']   = $live_id;
        $map['is_del']    = 0;
        $map['is_active'] = 1;
        if ($id > 0) {
            $map['id'] = $id;
        }
        $limit = 20;
        if ($live_type == 1) {
            $list = D('Live', 'live')->getZshdLiveInfo($order, $limit, $map);
        } else if ($live_type == 4) {
            $list = D('Live', 'live')->getCcLiveInfo($order, $map, $limit);
        } else if ($live_type == 5) {
            $list = D('Live', 'live')->getWhLiveInfo($order, $map, $limit);
        } else if ($live_type == 6) {
            $list = D('Live', 'live')->getCcXbkLiveInfo($order, $map, $limit);
        } else if ($live_type == 7) {
            $list = D('Live', 'live')->getEeoXbkLiveInfo($order, $map, $limit);
        } else if ($live_type == 8) {
            $list = D('Live', 'live')->getTkLiveInfo($order, $map, $limit);
        } else if ($live_type == 9) {
            $map['type'] = 9;
            $list        = D('Live', 'live')->getZshdLiveInfo($order, $limit, $map);
        } else if ($live_type == 10 || $live_type == 11) {
            $list = D('Live', 'live')->getBjyLiveInfo($live_type, $order, $map, $limit);
            foreach ($list['data'] as $key => $val) {
                //进入课堂链接处理
                //数据组装
                $api_url              = $this->bjy_config['api_url'] . '/web/room/enter?';
                $query_map['room_id'] = $val['roomid'];
                //讲师
                $teacher_info             = D('ZyTeacher', 'classroom')->where('id =' . $liveInfo['teacher_id'])->field('id,uid,name,head_id')->find();
                $query_map['user_number'] = $teacher_info['id'];
                $query_map['user_name']   = $teacher_info['name'];
                $query_map['user_avatar'] = getAttachUrlByAttachId($teacher_info['head_id']);
                $query_map['user_role']   = 1;
                //进入直播参数处理
                $param = '';
                foreach ($query_map as $k => $value) {
                    if ($k == 'user_name' || $k == 'user_avatar') {
                        $value = urlencode($value);
                    }
                    $param .= $k . '=' . $value . '&';
                }
                $param_code = trim($param, '&');
                //sign签名处理
                $live_hash_str                        = createBjyLiveHashedQueryString($query_map);
                $url                                  = $api_url . $param_code . '&sign=' . $live_hash_str['hash'];
                $list['data'][$key]['teacherJoinUrl'] = str_replace("http://", "https://", $url);
            }
            unset($val, $value);
        }

        //讲师信息
        $teacher_name = D('ZyTeacher', 'classroom')->getTeacherStrByMap(['id' => $liveInfo['teacher_id']], 'name');

        if ($id) {
            $list['data'][0]['startDate']   = date("Y-m-d H:i:s", $list['data'][0]['startDate']);
            $list['data'][0]['invalidDate'] = date("Y-m-d H:i:s", $list['data'][0]['invalidDate']);
            $data                           = $list['data'][0];
            $ext_data                       = $data['ext_data'] ? unserialize($data['ext_data']) : [];
            $data                           = array_merge($data, $ext_data);
            exit(json_encode($data));
        } else {
            $this->assign("live_type", $live_type);
            $this->assign("list", $list);
            $this->assign("maxnums", $liveInfo['maxmannums']);
            $this->assign("tea_id", $liveInfo['teacher_id']);
            $this->assign("tea_name", $teacher_name);
            $this->display();
        }
    }

    //直播课时管理
    public function doaddliveSession()
    {
        $live_id   = intval($_POST['id']);
        $live_type = intval($_POST['live_type']);

        $roomid      = $_POST['roomid'];
        $add_type    = t($_POST['add_type']);
        $startDate   = strtotime($_POST['startDate']);
        $invalidDate = strtotime($_POST['invalidDate']);

        $newTime                          = time();
        $map['subject']                   = trim(t($_POST['subject']));
        $field                            = 'subject';
        ($live_type == 9) && $map['type'] = 9;
        $liveSubject                      = D('Live', 'live')->getZshdLiveRoomInfo($map, $field);

        if (empty($_POST['subject'])) {$this->error('直播课时名称不能为空');}
        if (strlen(t($_POST['subject'])) > 50) {$this->error('直播课时名称不能超过50个字符/25个汉字');}
        if ($add_type != 'edit' || !$roomid) {
            if ($_POST['subject'] == $liveSubject['subject']) {$this->error('已有此直播课时名称,请勿重复添加');}
        }
        if (empty($startDate)) {$this->error('开始时间不能为空');}
        if ($startDate < $newTime) {$this->error('开始时间必须大于当前时间');}
        if (empty($invalidDate)) {$this->error('结束时间不能为空');}
        if ($invalidDate < $startDate) {$this->error('结束时间不能小于开始时间');}

        $live_time     = D('Live', 'live')->liveRoom->where(['live_id' => $live_id])->order('startDate asc')->field('startDate,invalidDate')->findAll();
        $live_time_res = false;
        foreach ($live_time as $key => $val) {
            if (($val['startDate'] < $startDate && $startDate < $val['invalidDate']) or ($val['startDate'] < $invalidDate && $invalidDate < $val['invalidDate'])) {
                $live_time_res = true;
                break;
            }
        }
        if ($live_time_res) {
            $this->error('当前课堂该时段已有直播');
        }

        //展视互动 CC CC小班课 eeo小班课 数据验证
        if (in_array($live_type, ['1', '4', '6', '7', '9', '10', '11'])) {
            if (empty($_POST['maxAttendees'])) {$this->error('最大支持人数不能为空');}
            if (!is_numeric($_POST['maxAttendees'])) {$this->error('最大支持人数必须为数字');}
        }

        //展视互动 CC 微吼 CC小班课 数据验证
        if (in_array($live_type, ['1', '4', '5', '6'])) {
            if (empty($_POST['uiMode'])) {$this->error('直播模式不能为空');}
            if ($_POST['clientJoin'] == 0) {$clientJoin = 'false';} else { $clientJoin = 'true';}
            if ($_POST['webJoin'] == 0) {$webJoin = 'false';} else { $webJoin = 'true';}

            //展视互动 数据验证
            if ($live_type == 1) {
                if ($clientJoin == 'false' && $webJoin == 'false') {$this->error('Web端学生加入或客户端开启学生加入必须开启其一');}
            }
        }
        // 展示互动-webcast

        //展视互动 CC CC小班课 数据验证
        if (in_array($live_type, ['1', '4', '6', '9'])) {
            if (empty($_POST['teacherToken'])) {$this->error('老师口令不能为空');}
            if (!is_numeric($_POST['teacherToken'])) {$this->error('老师口令必须为数字');}
            if (strlen($_POST['teacherToken']) < 6 || strlen($_POST['teacherToken']) > 15) {$this->error('老师口令只能为6-15位数字');}
            if (empty($_POST['assistantToken'])) {$this->error('助教口令不能为空');}
            if (!is_numeric($_POST['assistantToken'])) {$this->error('助教口令必须为数字');}
            if (strlen($_POST['assistantToken']) < 6 || strlen($_POST['assistantToken']) > 15) {$this->error('助教口令只能为6-15位数字');}
            if ($live_type == 1) {
                if (empty($_POST['studentToken'])) {$this->error('学生WEB端口令不能为空');}
                if (!is_numeric($_POST['studentToken'])) {$this->error('学生WEB端口令必须为数字');}
                if (strlen($_POST['studentToken']) < 6 || strlen($_POST['studentToken']) > 15) {$this->error('学生WEB端口令只能为6-15位数字');}
            }
            if ($_POST['teacherToken'] == $_POST['assistantToken'] || $_POST['teacherToken'] == $_POST['studentClientToken'] || $_POST['teacherToken'] == $_POST['studentToken'] || $_POST['assistantToken'] == $_POST['studentClientToken']
                || $_POST['assistantToken'] == $_POST['studentToken'] || $_POST['studentClientToken'] == $_POST['studentToken']) {
                $this->error('口令的值不能相同');
            }
        }
        //展视互动 CC 微吼 CC小班课 数据验证
        if (in_array($live_type, ['1', '4', '5', '6', '9'])) {
            if (empty($_POST['description'])) {$this->error('直播课时简介不能为空');}
        }
        //展视互动 数据验证
        if ($live_type == 1 || $live_type == 9) {
            if (empty($_POST['scheduleInfo'])) {$this->error('直播课时安排信息不能为空');}
        }

        $video_time = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
        if (intval($_POST['maxAttendees']) > $video_time['maxmannums']) {
            $this->error('超过直播人数上限');
        }

        if ($live_type == 1) {

            //展视互动创建直播
            $speaker = M('zy_teacher')->where("id=" . D('Live', 'live')->where(['id' => $live_id])->getField('teacher_id'))->field('id,name,info')->find();

            if ($add_type == 'edit' && $roomid) {
                $url   = $this->zshd_config['api_url'] . '/room/modify?';
                $param = 'id=' . $roomid . '&subject=' . urlencode(t($_POST['subject'])) . '&startDate=' . t($startDate * 1000) .
                '&invalidDate=' . t($invalidDate * 1000) . '&teacherToken=' . t($_POST['teacherToken']) .
                '&assistantToken=' . t($_POST['assistantToken']) . '&studentClientToken=' . t($_POST['studentClientToken']) .
                '&studentToken=' . t($_POST['studentToken']) . '&scheduleInfo=' . urlencode(t($_POST['scheduleInfo'])) .
                '&description=' . urlencode(t($_POST['description'])) . '&clientJoin=' . $clientJoin . '&webJoin=' . $webJoin .
                '&scene=' . intval($_POST['scene']) . '&uiMode=' . intval($_POST['uiMode']) . '&speakerInfo=' . urlencode(t($speaker['info']));
            } else {
                $url   = $this->zshd_config['api_url'] . '/room/created?';
                $param = 'subject=' . urlencode(t($_POST['subject'])) . '&startDate=' . t($startDate * 1000) .
                '&invalidDate=' . t($invalidDate * 1000) . '&teacherToken=' . t($_POST['teacherToken']) .
                '&assistantToken=' . t($_POST['assistantToken']) . '&studentClientToken=' . t($_POST['studentClientToken']) .
                '&studentToken=' . t($_POST['studentToken']) . '&scheduleInfo=' . urlencode(t($_POST['scheduleInfo'])) .
                '&description=' . urlencode(t($_POST['description'])) . '&clientJoin=' . $clientJoin . '&webJoin=' . $webJoin .
                '&scene=' . intval($_POST['scene']) . '&uiMode=' . intval($_POST['uiMode']) . '&speakerInfo=' . urlencode(t($speaker['info']));
            }
            $hash    = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
            $url     = $url . $hash;
            $addLive = getDataByUrl($url);

        } else if ($live_type == 4) {
            //CClive创建直播
            if ($add_type == 'edit' && $roomid) {
                $url                 = $this->cc_config['api_url'] . '/room/update?';
                $query_map['roomid'] = urlencode($roomid);
            } else {
                $url = $this->cc_config['api_url'] . '/room/create?';
            }

            $query_map['name']          = urlencode(t($_POST['subject']));
            $query_map['desc']          = urlencode(t($_POST['description']));
            $query_map['templatetype']  = urlencode(t($_POST['uiMode']));
            $query_map['authtype']      = urlencode(1);
            $query_map['publisherpass'] = urlencode(t($_POST['teacherToken']));
            $query_map['assistantpass'] = urlencode(t($_POST['assistantToken']));
            $query_map['playpass']      = urlencode(t($_POST['studentClientToken']));
            $query_map['barrage']       = urlencode(t($_POST['clientJoin']));
            if (intval($_POST['webJoin'])) {
                $query_map['foreignpublish'] = urlencode(t($_POST['webJoin']));
            }
            $query_map['userid']           = urlencode($this->cc_config['user_id']);
            $query_map['openlowdelaymode'] = urlencode(1);

            $time = time();

            $live_hash_str = createLiveHashedQueryString($query_map, $time);
            $url           = $url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $res = getDataByUrl($url);

        } else if ($live_type == 5) {
            //微吼创建直播
            if ($add_type == 'edit' && $roomid) {
                $url                   = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/update';
                $up_data['webinar_id'] = $find_data['webinar_id'] = $roomid;
            } else {
                $url = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/create';
            }
            $liveInfo = D('Live', 'live')->findLiveAInfo(array('id' => $live_id), 'teacher_id');
            $speaker  = M('zy_teacher')->where("id={$liveInfo['teacher_id']}")->field('id,name,info')->find();

            $query_data['subject']      = t($_POST['subject']);
            $query_data['start_time']   = strtotime(t($_POST['startDate']));
            $query_data['layout']       = intval($_POST['uiMode']);
            $query_data['type']         = intval($_POST['clientJoin']);
            $query_data['auto_record']  = 1;
            $query_data['introduction'] = t($_POST['description']);
            $query_data['host']         = t($speaker['name']);
            $query_data['auth_type']    = $find_data['auth_type']    = 2;
            $query_data['app_key']      = $find_data['app_key']      = t($this->wh_config['api_key']);
            $query_data['signed_at']    = $find_data['signed_at']    = time();
            $query_data['sign']         = createSignQueryString($query_data);

            $live_res = getDataByPostUrl($url, $query_data);

        } else if ($live_type == 6) {
            //CC小班课 创建直播
            if ($add_type == 'edit' && $roomid) {
                $url                      = $this->cc_config['xbk_api_url'] . '/room/update?';
                $query_map['live_roomid'] = urlencode($roomid);
            } else {
                $url = $this->cc_config['xbk_api_url'] . '/room/create?';
            }

            $query_map['name']         = urlencode(t($_POST['subject']));
            $query_map['desc']         = urlencode(t($_POST['description']));
            $query_map['templatetype'] = intval($_POST['uiMode']); //模版
            $query_map['room_type']    = 2; //互动场景 intval($_POST['scene'])
            $query_map['max_users']    = intval($_POST['maxAttendees']); //最大支持人数，不能超过开通人数上限，默认为账户允许上限
            $query_map['max_streams']  = intval($_POST['maxAttendees']); //互动人数上限

            $query_map['talker_authtype']   = intval(1); //互动学员认证方式
            $query_map['audience_authtype'] = intval(1); //旁听认证方式：（小班课房间开启旁听必填）
            $query_map['publisherpass']     = urlencode(t($_POST['teacherToken'])); //讲师密码
            $query_map['audience_pass']     = urlencode(t($_POST['assistantToken'])); //旁听密码
            $query_map['talker_pass']       = urlencode(t($_POST['studentClientToken'])); //互动学员认证密码

            $query_map['video_mode'] = intval($_POST['clientJoin']); //
            $query_map['classtype']  = intval(t($_POST['webJoin'])); //连麦模式
            $query_map['userid']     = $info_map['userid']     = urlencode($this->cc_config['user_id']);

            $time = time();

            $live_hash_str = createLiveHashedQueryString($query_map, $time);
            $url           = $url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $res = getDataByUrl($url);

        } else if ($live_type == 7) {
            //eeo小班课 创建直播
            $time = time();
            //eeo注册用户
            $user_url = $this->eeo_xbkConfig['api_url'] . "register";
            //课程信息
            $video_info = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums,teacher_id,live_course_id')->find();
            //讲师信息
            $speaker      = M('zy_teacher')->where("id=" . intval($_POST['teacher_id']))->field('id,uid,name,info')->find();
            $user_info    = M('user')->where(['uid' => $speaker['uid']])->field('phone,password')->find();
            $speaker_info = M('user_verified')->where("uid=" . intval($speaker['uid']))->field('id,uid,phone,realname,idcard')->find();

            if (!$user_info['phone']) {
                // && !$speaker_info['phone']
                $this->error("该用户未绑定手机号");
            }

            $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_public_data['timeStamp'] = $time;
            $query_user_data['telephone']   = $user_info['phone']; // ? : $speaker_info['phone']
            $query_user_data['nickname']    = $speaker['name'];
            $query_user_data['md5pass']     = $user_info['password'];

            $live_user_res = getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));

            if ($live_user_res->error_info->errno == 1 || $live_user_res->error_info->errno == 135) {
                unset($query_user_data['md5pass']);

                //如果已注册就修改用户信息
                if ($live_user_res->error_info->errno == 135) {
                    $user_url = $this->eeo_xbkConfig['api_url'] . "editUserInfo";

                    getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));
                }

                $teacher_url = $this->eeo_xbkConfig['api_url'] . "addTeacher";

                $query_teacher_data['teacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];
                $query_teacher_data['teacherName']    = $speaker['name'];

                $live_teacher_res = getDataByPostUrl($teacher_url, array_merge($query_public_data, $query_teacher_data));

                if ($live_teacher_res->error_info->errno != 1 && $live_teacher_res->error_info->errno != 133) {
                    $this->error("eeo讲师添加失败");
                }

            } else {
                $this->error("eeo用户注册失败");
            }

            $live_url = $this->eeo_xbkConfig['api_url'] . "addCourseClass";

            $query_public_data['SID']           = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']       = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_public_data['timeStamp']     = $time;
            $query_live_course_data['courseId'] = $video_info['live_course_id'];
            if ($add_type == 'edit' && $roomid) {
                $query_live_course_data['classId'] = $roomid;
            }
            $query_live_course_data['className']      = t($_POST['subject']);
            $query_live_course_data['beginTime']      = $startDate;
            $query_live_course_data['endTime']        = $invalidDate;
            $query_live_course_data['teacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];
            $query_live_course_data['teacherName']    = $speaker['name'];
            $query_live_course_data['seatNum']        = intval($_POST['maxAttendees']);
            $query_live_course_data['record']         = 1;
            $query_live_course_data['live']           = 1;
            $query_live_course_data['replay']         = 1;

            $live_course_res = getDataByPostUrl($live_url, array_merge($query_public_data, $query_live_course_data));
        } else if ($live_type == 8) {
            //拓课 创建直播
            $client = new Client(['base_uri' => $this->tk_config['api_url']]);
            if ($add_type == 'edit' && $roomid) {
                $url                 = '/WebAPI/roommodify?';
                $query_map['serial'] = $roomid;
            } else {
                $url = '/WebAPI/roomcreate?';
            }

            $query_map['key']              = $this->tk_config['api_key'];
            $query_map['roomname']         = t($_POST['subject']);
            $query_map['roomtype']         = intval($_POST['scene']); //互动场景
            $query_map['starttime']        = intval($startDate);
            $query_map['endtime']          = intval($invalidDate);
            $query_map['chairmanpwd']      = t($_POST['teacherToken']);
            $query_map['assistantpwd']     = t($_POST['assistantToken']);
            $query_map['patrolpwd']        = t($_POST['studentToken']);
            $query_map['passwordrequired'] = 1;
            $query_map['confuserpwd']      = t($_POST['studentClientToken']);
            $query_map['autoopenav']       = 1;

            $res = json_decode($client->get($url, ['query' => $query_map])->getBody()->getContents());
        } else if ($live_type == 10 || $live_type == 11) {
            //百家云 创建直播
            $client = new Client(['base_uri' => $this->bjy_config['api_url']]);
            if ($add_type == 'edit' && $roomid) {
                $url                  = '/openapi/room/update?';
                $query_map['room_id'] = $roomid;
            } else {
                $url = '/openapi/room/create?';
            }

            //直播模板处理
            if ($live_type == 10) {
                switch ($_POST['uiMode']) {
                    case 1:
                        $uiMode = 'classic';
                        break;
                    case 2:
                        $uiMode = 'liveWall';
                        break;
                    default:
                        $uiMode = 'triple';
                        break;
                }
            } else {
                $uiMode = intval($_POST['uiMode']);
            }

            //直播方数据组装
            $time                       = time();
            $query_map['partner_id']    = $this->bjy_config['partner_id'];
            $query_map['title']         = t($_POST['subject']);
            $query_map['start_time']    = intval($startDate);
            $query_map['end_time']      = intval($invalidDate);
            $query_map['type']          = $live_type == 10 ? 2 : 4;
            $query_map['max_users']     = intval($_POST['maxAttendees']);
            $query_map['template_name'] = $uiMode;
            $query_map['timestamp']     = $time;
            //sign签名处理
            $live_hash_str     = createBjyLiveHashedQueryString($query_map);
            $query_map['sign'] = $live_hash_str['hash'];

            $bjy_res = json_decode($client->get($url, ['query' => $query_map])->getBody()->getContents());

        }

        if ($addLive['code'] == 0 || $res['result'] == 'OK' || $live_res->code == 200 || $live_course_res->error_info->errno == 1 || $live_course_res->error_info->errno == 135 || $res->result == 0 || $bjy_res->code == 0) {
            //查此次插入数据库的课堂名称
            if ($live_type == 1) {
                if ($add_type != 'edit' || !$roomid) {
                    if (empty($addLive["number"])) {$this->error('服务器创建失败');}
                }
                $url = $this->zshd_config['api_url'] . '/room/info?';
                if ($add_type == 'edit' && $roomid) {
                    $param = 'roomId=' . $roomid;
                } else {
                    $param = 'roomId=' . $addLive["id"];
                }
                $hash = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
                $url  = $url . $hash;
                $live = getDataByUrl($url);
                if (empty($live["number"])) {$this->error('服务器查询失败');}

                if ($add_type == 'edit') {
                    if ($live["clientJoin"]) {$liveClientJoin = 1;} else { $liveClientJoin = 0;}
                    if ($live["webJoin"]) {$liveWebJoin = 1;} else { $liveWebJoin = 0;}
                } else {
                    if ($addLive["clientJoin"]) {$liveClientJoin = 1;} else { $liveClientJoin = 0;}
                    if ($addLive["webJoin"]) {$liveWebJoin = 1;} else { $liveWebJoin = 0;}
                }

                $data["subject"] = $live['subject'];
                if ($add_type == 'edit' && $roomid) {
                    $startDate                  = $live["startDate"] / 1000;
                    $invalidDate                = $live["invalidDate"] / 1000;
                    $data["teacherJoinUrl"]     = $live["teacherJoinUrl"];
                    $data["studentJoinUrl"]     = $live["studentJoinUrl"];
                    $data["teacherToken"]       = $live["teacherToken"];
                    $data["assistantToken"]     = $live["assistantToken"];
                    $data["studentClientToken"] = $live["studentClientToken"];
                    $data["studentToken"]       = $live["studentToken"];
                } else {
                    $data["number"]             = $addLive["number"];
                    $startDate                  = $addLive["startDate"] / 1000;
                    $invalidDate                = $addLive["invalidDate"] / 1000;
                    $data["teacherJoinUrl"]     = $addLive["teacherJoinUrl"];
                    $data["studentJoinUrl"]     = $addLive["studentJoinUrl"];
                    $data["teacherToken"]       = $addLive["teacherToken"];
                    $data["assistantToken"]     = $addLive["assistantToken"];
                    $data["studentClientToken"] = $addLive["studentClientToken"];
                    $data["studentToken"]       = $addLive["studentToken"];
                }
                $data["scheduleInfo"] = t($_POST['scheduleInfo']);
                $data["description"]  = t($_POST['description']);
                $data["maxAttendees"] = t($_POST['maxAttendees']);
                $data['scene']        = intval($_POST['scene']);
                $data['uiMode']       = intval($_POST['uiMode']);
                $data["clientJoin"]   = $liveClientJoin;
                $data["webJoin"]      = $liveWebJoin;

                if ($add_type != 'edit' || !$roomid) {
                    $data["roomid"] = $addLive["id"];
                }

            } else if ($live_type == 4) {
                if ($add_type != 'edit' || !$roomid) {
                    if (empty($res['room']['id'])) {$this->error('服务器创建失败');}
                }
                $get_live_info_url     = $this->cc_config['api_url'] . '/room/search?';
                $get_live_uri_info_url = $this->cc_config['api_url'] . '/room/code?';

                $info_map['userid'] = urlencode($this->cc_config['user_id']);
                if ($add_type == 'edit' && $roomid) {
                    $info_map['roomid'] = $roomid;
                } else {
                    $info_map['roomid'] = $res['room']['id'];
                }
                //查询服务器
                $time = time();

                $live_hash_str     = createLiveHashedQueryString($info_map, $time);
                $live_info_url     = $get_live_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];
                $live_url_info_url = $get_live_uri_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

                $live_info_res     = getDataByUrl($live_info_url);
                $live_url_info_res = getDataByUrl($live_url_info_url);
                if ($live_info_res['result'] != 'OK' || $live_url_info_res['result'] != 'OK') {
                    $this->error('服务器查询失败');
                }
                $live_info_res = $live_info_res['room'];
                if ($add_type != 'edit' || !$roomid) {
                    $data["roomid"] = $live_info_res["id"];
                }
                $data['subject']            = $live_info_res['name'];
                $data['maxAttendees']       = intval($_POST['maxAttendees']);
                $data['uiMode']             = $live_info_res['templateType'];
                $data['clientJoin']         = $live_info_res['barrage'];
                $data['webJoin']            = $live_info_res['foreignPublish'];
                $data['teacherToken']       = $live_info_res['publisherPass'];
                $data['assistantToken']     = $live_info_res['assistantPass'];
                $data['studentClientToken'] = $live_info_res['playPass'];
                $data['description']        = $live_info_res['desc'];
                $data['teacherJoinUrl']     = $live_url_info_res['clientLoginUrl'];
                $data['assistantJoinUrl']   = explode('?', $live_url_info_res['assistantLoginUrl'])[0] . '/login?' . explode('?', $live_url_info_res['assistantLoginUrl'])[1];
                $data['studentJoinUrl']     = $live_url_info_res['viewUrl'];

            } else if ($live_type == 5) {
                if ($add_type != 'edit' || !$roomid) {
                    if (empty($live_res->data)) {$this->error('服务器创建失败');}
                }
                $get_live_info_url = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/fetch';
                if ($add_type != 'edit' || !$roomid) {
                    $find_data['webinar_id'] = $live_res->data;
                }
                $find_data['fields'] = "id,subject,introduction,layout,is_open";
                $find_data['sign']   = createSignQueryString($find_data);
                $live_info_res       = getDataByPostUrl($get_live_info_url, $find_data);
                unset($find_data['fields']);
                unset($find_data['sign']);
                if ($add_type != 'edit' || !$roomid) {
                    $find_data['is_sec_auth'] = 0;
                    $find_data['sign']        = createSignQueryString($find_data);
                    $get_teacher_url          = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/start';
                    $get_other_url            = $this->wh_config['api_url'] . '/api/vhallapi/v2/guest/url';
                    $teacher_join_url         = getDataByPostUrl($get_teacher_url, $find_data);
                    unset($find_data['sign']);
                    $find_data['email'] = "eduline@eduline.net";
                    $find_data['name']  = "Eduline";
                    $find_data['type']  = "2";
                    $find_data['sign']  = createSignQueryString($find_data);
                    $assistant_join_url = getDataByPostUrl($get_other_url, $find_data);
                }
                //以下注释的是特邀嘉宾的api  勿删
                //unset($find_data['type']);
                //unset($find_data['sign']);
                //$find_data['type']        = "1";
                //$find_data['sign']        = createSignQueryString($find_data);
                //$other_join_url          = getDataByPostUrl($get_other_url,$find_data);
                //dump($other_join_url);

                //查询服务器
                if ($add_type == 'edit' && $roomid) {
                    if ($live_info_res->code != 200) {$this->error('服务器查询失败');}
                } else {
                    if ($live_info_res->code != 200 || $teacher_join_url->code != 200) {$this->error('服务器查询失败');}
                }
                $live_info_res = $live_info_res->data;
                if ($add_type != 'edit' || !$roomid) {
                    $data['roomid'] = $live_res->data;
                }
                $data['subject']    = $live_info_res->subject;
                $data['uiMode']     = $live_info_res->layout;
                $data['clientJoin'] = $live_info_res->is_open;
                //$data['webJoin']        = $live_info_res['foreignPublish'];
                //$data['teacherToken']   = $live_info_res['publisherPass'];
                //$data['assistantToken'] = $live_info_res['assistantPass'];
                //$data['studentClientToken'] = $live_info_res['playPass'];
                $data['description']      = $live_info_res->introduction;
                $data['teacherJoinUrl']   = $teacher_join_url->data;
                $data['assistantJoinUrl'] = $assistant_join_url->data;
                $data['studentJoinUrl']   = "{$this->wh_config['api_url']}/webinar/inituser/{$live_res->data}";

            } else if ($live_type == 6) {
                if ($add_type != 'edit' || !$roomid) {
                    if (empty($res['data']['roomid'])) {$this->error('服务器创建失败');}
                }
                $get_live_info_url = $this->cc_config['xbk_api_url'] . '/room/list?';
                if ($add_type == 'edit' && $roomid) {
                    $info_map['roomid'] = $roomid;
                } else {
                    $info_map['roomid'] = $res['data']['roomid'];
                }

                //查询服务器
                $time = time();

                $live_hash_str = createLiveHashedQueryString($info_map, $time);
                $live_info_url = $get_live_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

                $live_info_res = getDataByUrl($live_info_url);

                if ($live_info_res['result'] != 'OK') {$this->error('服务器查询失败');} // || $live_url_info_res['result'] != 'OK'

                $live_info_res = $live_info_res['rooms'][0];
                if ($add_type != 'edit' || !$roomid) {
                    $data['roomid'] = $live_info_res['roomid'];
                }
                $data['subject']            = $live_info_res['name'];
                $data['maxAttendees']       = $live_info_res['max_streams'];
                $data['uiMode']             = $live_info_res['templatetype'];
                $data['clientJoin']         = intval($_POST['clientJoin']);
                $data['webJoin']            = $live_info_res['classtype'];
                $data['scene']              = $live_info_res['room_type'];
                $data['teacherToken']       = $live_info_res['publisherpass'];
                $data['assistantToken']     = $live_info_res['audience_pass'];
                $data['studentClientToken'] = $live_info_res['talker_pass'];
                $data['description']        = $live_info_res['desc'];
                $data['teacherJoinUrl']     = "https://class.csslcloud.net/index/presenter/?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";
                $data['assistantJoinUrl']   = "https://view.csslcloud.net/api/view/index?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";
                $data['studentJoinUrl']     = "https://class.csslcloud.net/index/talker/?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";

            } else if ($live_type == 7) {
                if ($add_type != 'edit' || !$roomid) {
                    if (empty($live_course_res->data)) {$this->error('服务器创建失败');}
                }
                $get_live_info_url = $this->eeo_xbkConfig['api_url'] . "getLoginLinked";

                $info_map['courseId'] = $video_info['live_course_id'];
                if ($add_type == 'edit' && $roomid) {
                    $info_map['classId'] = $roomid;
                } else {
                    $info_map['classId'] = $live_course_res->data;
                }
                $info_map['telephone'] = $user_info['phone'] ?: $speaker_info['phone'];

                //查询服务器
                $live_course_info_res = getDataByPostUrl($get_live_info_url, array_merge($query_public_data, $info_map));

                if ($live_course_info_res->error_info->errno != 1) {$this->error('服务器查询失败');}

                if ($add_type != 'edit' || !$roomid) {
                    $data['roomid'] = $live_course_res->data;
                }
                $data['subject']        = $_POST['subject'];
                $data['maxAttendees']   = intval($_POST['maxAttendees']);
                $data['teacherJoinUrl'] = "http://www.eeo.cn/partner/invoke/classin.html?" . $live_course_info_res->data;

            } else if ($live_type == 8) {
                //拓课 创建直播
                if (empty($res->serial)) {$this->error('服务器创建失败');}

                $get_live_info_url = "/WebAPI/getroom?key={$query_map['key']}&serial={$res->serial}";

                //查询服务器
                $live_info_res = json_decode($client->get($get_live_info_url)->getBody()->getContents());

                if ($live_info_res->result != 0) {$this->error('服务器查询失败');}

                //讲师信息
                $video_info = M('zy_video')->where('id =' . $live_id)->field('teacher_id')->find();
                $speaker    = M('zy_teacher')->where("id=" . intval($video_info['teacher_id']))->field('id,uid,name,info')->find();

                $teacher_join_url   = D('Live', 'live')->getTkLiveUri(0, $query_map['chairmanpwd'], $live_info_res->serial, $speaker['name'], $live_id);
                $assistant_join_url = D('Live', 'live')->getTkLiveUri(1, $query_map['assistantpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);
                $student_join_url   = D('Live', 'live')->getTkLiveUri(2, $query_map['confuserpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);
                $patrolpwd_join_url = D('Live', 'live')->getTkLiveUri(4, $query_map['patrolpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);

                $data['roomid']             = $live_info_res->serial;
                $data['subject']            = $live_info_res->roomname;
                $data['maxAttendees']       = intval($_POST['maxAttendees']);
                $data['scene']              = intval($_POST['scene']) ?: 0;
                $data['teacherToken']       = $live_info_res->chairmanpwd;
                $data['assistantToken']     = $live_info_res->assistantpwd;
                $data['studentClientToken'] = $live_info_res->confuserpwd;
                $data['studentToken']       = $query_map['patrolpwd'];
                $data['teacherJoinUrl']     = $teacher_join_url;
                $data['assistantJoinUrl']   = $assistant_join_url;
                $data['studentJoinUrl']     = $student_join_url;
            } elseif ($live_type == 9) {
                $data = $this->addZshdWebcastLiveRoom($_POST);
            } elseif ($live_type == 10 || $live_type == 11) {
                if ($add_type != 'edit' || !$roomid) {
                    if ($bjy_res->code != 0) {
                        if ($bjy_res->msg) {
                            $this->error($bjy_res->msg);
                        }
                        $this->error('服务器创建失败');
                    }
                }

                $data['subject']           = $query_map['title'];
                $data['course_hour_price'] = t($_POST['course_hour_price']) ?: 0;
                $data['maxAttendees']      = $query_map['max_users'];
                $data['uiMode']            = intval($_POST['uiMode']) ?: 0;
                //百家云数据
                if ($add_type != 'edit' || !$roomid) {
                    $live_info_res          = $bjy_res->data;
                    $data['roomid']         = $live_info_res->room_id;
                    $data['teacherToken']   = $live_info_res->teacher_code;
                    $data['assistantToken'] = $live_info_res->admin_code;
                    $data['studentToken']   = $live_info_res->student_code;
                }
            }

            $data['uid']         = $this->mid;
            $data['startDate']   = $startDate;
            $data['invalidDate'] = $invalidDate;
            $data['is_del']      = 0;
            $data['is_active']   = 1;
            $data['live_id']     = $live_id;
            $data['type']        = $live_type;

            if ($add_type == 'edit' && $roomid) {
                unset($map);
                $map['roomid'] = $roomid;
                $result        = D('Live', 'live')->liveRoom->where($map)->save($data);
            } else {
                $result = D('Live', 'live')->liveRoom->add($data);
            }
            if (!$result) {exit(json_encode(array('status' => '0', 'info' => '创建失败!')));}
            exit(json_encode(array('status' => '1', 'info' => '创建成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '服务器出错啦')));
        }
    }

    /***
     * 添加章节
     *
     */
    public function addchapter()
    {
        $chaptertitle = $_REQUEST['id'];
        $this->assign('chaptertitle', $chaptertitle);
        $this->display();
    }

    /***
     * 删除章节及其以下视频
     */
    public function delchapter()
    {
        $id = intval($_POST['id']);

        $where     = ("zy_video_section_id=$id OR pid=$id");
        $section   = M('zy_video_section')->where($where)->field('cid')->findAll();
        $cid       = getSubByKey($section, 'cid');
        $map['id'] = array('in', $cid);
        //课程id
        $vid = M('zy_video_section')->where($where)->getField('vid');

        $data_count = M('zy_video_data')->where($map)->count();
        M('')->startTrans();
        $res    = M('zy_video_section')->where($where)->delete();
        $result = true;
        if ($res && $data_count > 0) {
            $result = (boolean) M('zy_video_data')->where($map)->delete();
        }
        if ($result && $res) {
            //删除需要提交审核的课时后将课程状态改完已审核
            $is_activity = D('ZyVideo', 'course')->where(['id' => $vid])->getField('is_activity');
            if ($is_activity == 7) {
                $section_count = M('zy_video_section')->where(array('vid' => $vid, 'pid' => ['neq', 0], 'is_activity' => ['not in', '0,1']))->count();
                if ($section_count == 0) {
                    D('ZyVideo', 'course')->where(['id' => $vid])->save(['is_activity' => 1]);
                }
            }

            M('')->commit();
            echo json_encode(array('status' => 1, "message" => ''));exit;
        } else {
            M('')->rollback();
            echo json_encode(array('status' => 0, "message" => ''));exit;
        }
    }

    /***
     * 修改章节
     */
    public function editchapter()
    {
        if ($_POST) {
            $map['id'] = $_POST['id'];
            if ('' == trim($_POST['content'], ' ')) {
                $this->error("章节名称不能为空");exit;
            }
            $data['title'] = $_POST['content'];
            $res           = M('zy_video_section')->where('zy_video_section_id =' . $map['id'])->save($data);
            if ($res) {
                $this->success("修改成功");
            } else {
                $this->success("修改失败");
            }

        }
    }

    public function doAddUserAttach()
    {
        $image['attach_type']  = 'event';
        $image['upload_type']  = 'image';
        $cover                 = model('attach')->upload($image);
        $data['background_id'] = $cover['info'][0]['attach_id'];
        $rst                   = M('user')->where(array('uid' => $this->mid))->save($data);
//        $data['background'] = getCover($data['background_id'] , 1200,340);
        model('User')->cleanCache($this->mid);
        header('Location:' . U('home/User/index'));
        exit;
    }

    public function changepsw()
    {
        unset($_SESSION['invite_user']);
        //检测用户是否绑定手机号
        //获取绑定配置判断
        $bind_config = model('Xdata')->get('admin_Config:sysConfig')['binding_phone'];
        if ($bind_config == 1) {
            $phone = model('User')->where(['uid' => $this->mid])->getField('phone');
            if (!$phone && $this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                redirect(U('basic/Passport/binding'));
            }
        }
        $this->display();
    }

    //清除微信公众号session
    public function clearwx()
    {
        unset($_SESSION['invite_user']);
        return true;
    }

    //课程提交审核
    public function SubmitAudit()
    {
        $id     = $_POST['id'];
        $mhm_id = D('ZyTeacher', 'classroom')->getTeacherStrByMap(['uid' => $this->mid], 'mhm_id');
        //查询课程是否已经有课时审核通过
        $map['vid']         = $id;
        $map['pid']         = ['gt', 0];
        $map['is_activity'] = 1;
        $count              = M('zy_video_section')->where($map)->count();
        $default_school     = $this->open_school ? D('School', 'school')->where('is_default=1')->getField('id') : $this->school_id;
        //获取审核配置
        $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
        if ($count > 0) {
            if ($verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] != 1) {
                $data['is_activity'] = 6;
            } else {
                if ($mhm_id && $mhm_id == $default_school) {
                    $data['is_activity'] = 6;
                } else {
                    $data['is_activity'] = 5;
                }
            }
        } else {
            if ($verify_config['teacher_school_switch'] == 1 && $verify_config['teacher_platform_switch'] != 1) {
                $data['is_activity'] = 3;
            } else {
                if ($mhm_id && $mhm_id == $default_school) {
                    $data['is_activity'] = 3;
                } else {
                    $data['is_activity'] = 2;
                }
            }
        }
        $data['utime'] = time();
        //创建人权限给讲师
        $data['uid'] = $this->mid;
        $result      = M('zy_video')->where('id = ' . $id)->data($data)->save();
        if ($result) {
            exit(json_encode(array('status' => '1', 'info' => '提交审核成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '提交审核失败')));
        }
    }

    /**
     * 保存登录用户的头像设置操作
     * @return json 返回操作后的JSON信息数据
     */
    public function doSaveAvatar()
    {
        $attach_id   = $_POST['attach_id'];
        $attach_info = model('Attach')->getAttachById($attach_id);
        $dAvatar     = model('Avatar');
        $dAvatar->init($this->mid); // 初始化Model用户id
        // 安全过滤
        $step = t($_GET['step']);
        if ('upload' == $step) {
            $result = $dAvatar->upload();
        } else if ('save' == $step) {
            $result = $dAvatar->dosave();
        }
        model('User')->cleanCache($this->mid);
        $user_feeds = model('Feed')->where('uid=' . $this->mid)->field('feed_id')->findAll();
        if ($user_feeds) {
            $feed_ids = getSubByKey($user_feeds, 'feed_id');
            model('Feed')->cleanCache($feed_ids, $this->mid);
        }
        $this->ajaxReturn($result['data'], $result['info'], $result['status']);
    }

    /**
     * 人脸识别
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-22
     * @return   [type]                         [description]
     */
    public function face()
    {
        // if ($_POST) {
        //     $data = [
        //         'uid'    => $this->mid,
        //         'tag'    => 'user',
        //         'groups' => ['user'],
        //         'image'  => intval($_POST['attach_id']),
        //     ];
        //     $res = model('Youtu')->newperson($data);
        //     if ($res) {
        //         echo json_encode(['status' => 1, 'data' => ['attach_id' => $attach_id, 'info' => '照片处理完成']]);exit;
        //     } else {
        //         echo json_encode(['status' => 0, 'message' => '处理失败,请重试']);exit;
        //     }
        // }

        $status = BaiduAiFace::getUserIdFaceStatus($this->mid);
        $this->assign('status', $status);
        // 检测是否已经存在人物和是否可以继续上传照片
        $this->display();
    }

    /**
     * 删除直播课时
     */
    public function colseLiveRoom()
    {
        $id  = intval($_POST['id']);
        $map = array('id' => $id);
        $res = D('Live', 'live')->liveRoom->where($map)->save(['is_del' => 1]);
        if ($res) {
            echo json_encode(array('status' => 1, "message" => ''));exit;
        } else {
            echo json_encode(array('status' => 0, "message" => ''));exit;
        }
        exit;
    }

    /**
     * cc删除上传到第三方的视频
     */
    public function delCCVideo()
    {
        if (!$_POST['cc_videoid']) {
            $this->mzError("请选择取消上传的文件");
        }
        $data['uid']             = $this->mid;
        $data['video_file_name'] = $vmap['video_file_name'] = t($_POST['videofilename']);
        $data['out_title']       = t($_POST['out_title']);
        $data['out_id']          = $vmap['out_id']          = t($_POST['cc_videoid']);
        $data['ctime']           = time();

        $oid = M('zy_video_data_out')->where($vmap)->getField('id');
        if ($oid) {
            $id = M('zy_video_data_out')->where('id=' . $oid)->save($data);
        } else {
            $id = M('zy_video_data_out')->add($data);
        }

        if ($id) {
            $url                  = $this->cc_video_config['cc_apiurl'] . 'video/delete?';
            $query_map['videoid'] = urlencode(t($_POST['cc_videoid']));
            $query_map['userid']  = urlencode($this->cc_video_config['cc_userid']);
            $query_map['format']  = urlencode('json');

            $time = time();

            $video_hash_str = createVideoHashedQueryString($query_map, $time);
            $url            = $url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];

            $res = getDataByUrl($url);
            if ($res["result"] == 'OK') {
                M('zy_video_data_out')->where('id=' . $id)->delete();
                $this->mzSuccess("操作成功");
            } else {
                $this->mzError("操作失败，或许服务器有延迟!");
            }
        } else {
            $this->mzError("操作失败，或许服务器有延迟");
        }

    }

    /**
     * 我推荐的会员
     * 2018-07-05
     *
     */
    public function member()
    {
        $uid = t($_GET['m']) ? jiemi(t($_GET['m'])) : $this->mid;
        t($_GET['m']) && $this->assign("upuname", getUserName($uid));
        //推荐会员
        $where = " is_active=1 AND is_audit=1 AND is_init=1 AND is_del=0 AND binding_uid=" . $uid;
        $field = "uid,uname,ctime";

        $limit = 5;
        $data  = D("User")->where($where)->field($field)->order('ctime DESC')->findPage($limit);

        if ($data['data']) {
            foreach ($data['data'] as &$m) {
                $m['memberCount'] = D("User")->where("binding_uid=" . $m['uid'])->field($field)->count(); //下级的推荐人数
                $m['num']         = 0; //声明下级所带来的收入
                $m['new_uid']     = jiami($m['uid']);
            }
            unset($m);
            //当前用户的收入信息
            $data['data'] = $this->getMemberFlow($data['data']);
        }
        //邀请码
        $code       = model('User')->where(['uid' => $this->mid])->getField('invite_code');
        $invite_url = U('basic/Passport/reg', ['invite_code' => $code]);
        $this->assign("invite_url", $invite_url);
        $this->assign("member", $data);
        $this->display();

    }

    /**
     * 分类查询下级带来的收入
     * @param array  $member 当前用户不同级成员
     * @return array $member
     */
    public function getMemberFlow($member)
    {
        $map['uid']  = $this->mid;
        $map['type'] = 8;
        //获取下级用户uid
        $uids = getSubByKey($member, 'uid');
        $flow = D('zy_split_balance_flow')->where($map)->findAll();

        if ($flow) {
            $flow = replaceValue($flow, 'zy_video_order', 'zy_split_course');
            $flow = replaceValue($flow, 'zy_live_order', 'zy_split_live');
            $flow = replaceValue($flow, 'zy_teacher_order', 'zy_split_teacher');
            $flow = replaceValue($flow, 'zy_album_order', 'zy_split_album');
            $num  = array(); //声明下级带来的收入存入数组

            foreach ($flow as $k => $v) {
                // 查询退款记录并删除
                $where = [
                    'uid'    => $this->mid,
                    'type'   => 0,
                    'num'    => $v['num'],
                    'rel_id' => $v['rel_id'],
                ];
                $is_exist = D('zy_split_balance_flow')->where($where)->getField('id');
                if ($is_exist) {
                    unset($flow[$k]);
                    continue;
                }

                $cate_uid = D($v['rel_type'], 'course')->where("id=" . $v['rel_id'])->getField('uid');
                //判断此用户id是否是上级用户的推荐人员，成功返回$member中对应的key,
                $nk = -1;
                if ($cate_uid) {
                    $nk = returnKey($member, $cate_uid);
                }

                if ($nk != -1) {
                    //将收入存入$member
                    $num[$nk]           = floatval($v['num']);
                    $member[$nk]['num'] = ($member[$nk]['num'] * 100 + $num[$nk] * 100) / 100;
                }
            }
        }
        return $member;
    }

    /**
     * 发送私信
     * @return void
     */
    public function doPost()
    {
        //获取一级用户
        $one_user = model('User')->where("binding_uid=" . $_POST['to'])->field('uid')->findAll();
        $one_user = getSubByKey($one_user, 'uid');

        $two_user = [];
        if ($one_user) {
            foreach ($one_user as &$m) {
                //获取二级用户
                $second_user = model('User')->where("binding_uid=" . $m)->field('uid')->findAll() ?: [];
                $second      = getSubByKey($second_user, 'uid');
                array_splice($two_user, -1, 0, $second);
            }
            unset($m);
        }
        $uids = array_merge($one_user, $two_user);

        $return = array('data' => "发送成功", 'status' => 1);
        if (empty($_POST['to']) || !CheckPermission('send_message')) {
            $return['data']   = "收信人不能为空";
            $return['status'] = 0;
            echo json_encode($return);exit();
        }
        if (trim(t($_POST['content'])) == '') {
            $return['data']   = "内容不可为空";
            $return['status'] = 0;
            echo json_encode($return);exit();
        }

        $tea['title']   = "给我的推荐发私信";
        $tea['content'] = h($_POST['content']);

        foreach ($uids as $key => $val) {
            $tea['to'] = $val;
            $res       = model('Message')->postMessage($tea, $this->mid);
        }

        if ($res) {
            echo json_encode($return);exit();
        } else {
            $return['status'] = 0;
            $return['data']   = model('Message')->getError();
            echo json_encode($return);exit();
        }

    }

    /**
     * 添加展示互动webcast直播
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-17
     * @param    [type]                         $params [description]
     */
    public function addZshdWebcastLiveRoom(array $params)
    {
        $live_id = $params['id'];
        $speaker = M('zy_teacher')->where("id=" . D('Live')->where(['id' => $live_id])->getField('teacher_id'))->field('id,name,info')->find();
        try {
            // 获取配置
            $config = model('Xdata')->get('live_AdminConfig:zshdWebcastConfig');
            if ($config['api_url'] && substr($config['api_url'], -1, 1) != '/') {
                $config['api_url'] = $config['api_url'] . '/';
            }
            $client      = new Client(['base_uri' => $config['api_url']]);
            $startDate   = strtotime($params['startDate']);
            $invalidDate = strtotime($params['invalidDate']);
            $post_params = array_merge([
                'organizerToken' => $params['teacherToken'],
                'panelistToken'  => $params['assistantToken'],
                'attendeeToken'  => $params['studentClientToken'],
                'subject'        => $params['subject'],
                'startTime'      => $startDate * 1000,
                'maxAttendees'   => $params['maxAttendees'],
                'speakerInfo'    => mStr(t($speaker['info']), 20),
                'description'    => t($params['description']),
                'plan'           => t($params['scheduleInfo']),
                'endTime'        => $invalidDate * 1000,
                'switchClient'   => 'true',
                'realtime'       => $params['realtime'] == '0' ? 'false' : 'true',
                'telconf'        => $params['telconf'],
                'clientType'     => $params['clientType'],
                'sec'            => 'true',
                'loginName'      => $config['api_key'],
                'password'       => md5($config['api_pwd']), //
            ]);
            if ($params['add_type'] != 'edit') {
                $result  = $client->post('created', ['form_params' => $post_params]);
                $result  = $result->getBody()->getContents();
                $addLive = @json_decode($result, true);
                if (!$addLive || !isset($addLive['code']) || $addLive['code'] != 0) {
                    $this->error('第三方直播创建失败');
                }
            } else {
                $post_params['id'] = $params['roomid'];
                $result            = $client->post('update', ['form_params' => $post_params]);
                $result            = $result->getBody()->getContents();
                $res               = @json_decode($result, true);
                if (!$res || !isset($res['code']) || $res['code'] != 0) {
                    $this->error('第三方直播修改失败');
                }
                $addLive = ['id' => $params['roomid']];
            }

            //查询直播课堂信息
            $get_params = [
                'webcastId' => $addLive['id'],
                'sec'       => 'true',
                'loginName' => $config['api_key'],
                'password'  => md5($config['api_pwd']),
            ];
            $client = new Client(['base_uri' => $config['api_url']]);
            $result = $client->post('setting/info', ['form_params' => $get_params]);
            $result = $result->getBody()->getContents();
            $live   = @json_decode($result, true);
            if (empty($live["number"])) {
                $this->error('服务器查询失败');
            }

            $newLive = [
                'number'             => $live['number'],
                'subject'            => $live['subject'],
                'course_hour_price'  => t($params['course_hour_price']),
                'teacherToken'       => $live['organizerToken'],
                'teacherJoinUrl'     => $live['panelistJoinUrl'],
                'assistantToken'     => $live['panelistToken'],
                'assistantJoinUrl'   => $live['panelistJoinUrl'],
                'studentToken'       => $live['attendeeToken'],
                'studentClientToken' => $live['attendeeToken'],
                'studentJoinUrl'     => $live['attendeeJoinUrl'],
                'scheduleInfo'       => $live['plan'],
                'scene'              => '',
                'maxAttendees'       => t($params['maxAttendees']),
                'description'        => t($params['description']),
                'clientJoin'         => 1,
                'webJoin'            => 1,
                'ext_data'           => serialize([
                    'realtime'   => $params['realtime'],
                    'telconf'    => $params['telconf'],
                    'clientType' => $params['clientType'],
                    'skin'       => $params['skin'],
                ]),
            ];

            if ($params['add_type'] != 'edit') {
                $newLive['roomid'] = $live['id'];
            }

            return $newLive;
        } catch (\Exception $e) {
            echo $e->getMessage();exit;
            $this->error('服务器出错啦');
        }
    }

    //显示二维码
    public function showQrCode()
    {
        //检测用户是否绑定手机号
        // $phone = model('User')->where(['uid' => $this->mid])->getField('phone');
        // if (!$phone && $this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
        //     redirect(U('basic/Passport/binding'));
        // }
        //邀请码
        $uid        = $this->mid ?: jiemi($_GET['uid']);
        $code       = model('User')->where(['uid' => $uid])->getField('invite_code');
        $invite_url = U('basic/Passport/reg', ['invite_code' => $code]);
        $this->assign("invite_url", $invite_url);
        if ($uid != $this->mid) {
            $this->assign("invite_hide", 1);
        }
        $this->display();
    }

    public function savePOstData()
    {
        $key  = $_POST['key'];
        $data = $_POST['data'];
        $this->cookie($key, null);
        $this->cookie($key, $data);

        if ($this->cookie($key)) {
            $callback = urlencode(U('home/User/wxapplyWithdraw', ['params_str' => jiami(json_encode(['key' => $key]))]));
            $this->mzSuccess('操作成功', '', ['auth_url' => U('basic/Thirdparty/wxmpLogin', ['callback' => $callback])]);
        } else {
            $this->mzError('操作失败');
        }
    }

    public function wxapplyWithdraw()
    {
        $params           = json_decode(jiemi($_GET['params_str']), true);
        $data             = $this->cookie($params['key']);
        $tw_type          = t($data['tw_type']);
        $exchange_balance = intval($data['exchange_balance']);
        // 微信提现
        $config  = model('Xdata')->get('admin_Config:weixin');
        $options = [
            'app_id' => $config['app_id'],
            'secret' => $config['secret'],
        ];
        $app           = new Application($options);
        $user          = $app->oauth->user();
        $weixin_mpuser = $user->toArray();
        if (!$weixin_mpuser) {
            $this->jumpUrl = U('home/User/spilt');
            $this->error('请重新授权微信提现账号');exit;
        }
        $ext_arr = [
            'wallet_code' => 1,
            'ext_data'    => [
                'type_text'     => '微信',
                'account'       => $weixin_mpuser['id'],
                'accountmaster' => $weixin_mpuser['nickname'],
            ],
        ];
        $result = D('ZyService', 'classroom')->applySpiltWithdraw($this->mid, $exchange_balance, 0, 2, $ext_arr);
        if (true === $result) {
            $this->display('spilt/wxapply_withdraw');
        } else {
            $info          = $this->getResultText($result);
            $this->jumpUrl = U('home/User/spilt');
            $this->error($info);
        }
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

    /**
     * 会员中心讲师查看课程购买情况--列表处理
     * @return void
     */
    public function teacherVideoUser()
    {
        $limit = 10;
        $order = 'ctime DESC';

        $vid = intval($_GET['id']);

        $user = D('ZyOrderCourse', 'course')->where(['video_id' => $vid])->field('DISTINCT uid')->order($order)->findPage($limit);

        foreach ($user['data'] as $key => $value) {
            $field              = 'uid,uname,intro,ctime';
            $user['data'][$key] = model('User')->findUserInfo($value['uid'], $field);
        }
        unset($value);
        $this->assign("data", $user);

        $this->display('videoUser');
    }

    /**
     *  档案信息 合作伙伴功能
     */
    public function profileInfo()
    {
        if ($_POST) {
            $data['uid']       = $this->mid;
            $data['type']      = intval($_POST['type']);
            $data['name']      = t($_POST['name']);
            $data['sex']       = intval($_POST['sex']);
            $data['nation']    = t($_POST['nation']);
            $data['edu_level'] = t($_POST['edu_level']);
            $data['birthday']  = strtotime($_POST['birthday']);
            $data['px_way']    = intval($_POST['px_way']);
            $data['address']   = t($_POST['address']);
            $data['head_img']  = t($_POST['head_img_ids']);
            $data['company']   = t($_POST['company']);
            $data['phone']     = t($_POST['phone']);
            $data['job']       = t($_POST['job']);
            $data['id_no']     = t($_POST['id_no']);
            $data['zy_class']  = t($_POST['zy_class']);
            $data['item']      = t($_POST['item']);
            $data['attach']    = t($_POST['attach_ids']);
            $data['prove']     = t($_POST['prove_ids']);
            $data['resume']    = t($_POST['resume']);
            $data['training']  = t($_POST['training']);
            $data['record']    = t($_POST['record']);
            $data['mhm_id']    = M('user')->where('uid=' . $this->mid)->getField('mhm_id');
            $data['ctime']     = time();
            if (intval($_POST['id'])) {
                $res = M('zy_cert_info')->where('id=' . $_POST['id'])->save($data);
            } else {
                $res = M('zy_cert_info')->add($data);
            }
            if ($res !== false) {
                $this->success('保存成功');
            } else {
                $this->error('保存失败');
            }

        } else {
            $info = M('zy_cert_info')->where('uid=' . $this->mid)->find();

            $this->assign('info', $info);
            $this->display();
        }
    }

    /**
     * 用户档案详情-合作伙伴功能
     * @DateTime 2017-12-05
     * @return   [type]                         [description]
     */
    public function profileQuery()
    {
        $id          = intval($_GET['id']);
        $info        = M('zy_cert_info')->where('id=' . $id)->find();
        $info['sex'] = $info['sex'] = 1 ? '男' : '女';

        $info['birthday'] = date('Y年m月d日', $info['birthday']);
        if ($info['px_way'] == 1) {
            $info['px_way'] = '新训';
        } else if ($info['px_way'] == 2) {
            $info['px_way'] = '复训';
        } else {
            $info['px_way'] = '复训换证';
        }
        $info['head_img'] = getCover(trim($info['head_img'], '|'));
        $info['prove']    = getAttachUrlByAttachId(trim($info['prove'], '|'));
        $attach           = trim($info['attach'], '|');
        $attach           = explode('|', $attach);
        foreach ($attach as $key => $val) {
            $attach[$key] = getAttachUrlByAttachId($val);
        }
        $info['attach'] = $attach;
        $this->assign('info', $info);
        $this->display();
    }

    /**
     * 学时证明
     * @DateTime 2017-12-05
     * @return   [type]                         [description]
     */
    public function courseCertQuery()
    {
        $id             = intval($_GET['id']);
        $info           = M('zy_course_cert')->where('id=' . $id)->find();
        $info['uname']  = getUserName($info['uid']);
        $info['phone']  = M('user')->where('uid=' . $info['uid'])->getField('phone');
        $info['course'] = M('zy_video')->where('id=' . $info['course_id'])->field('id,video_title')->find();
        $info['ctime']  = date('Y-m-d H:i:s', $info['ctime']);

        $info['course']['count']      = M('zy_video_section')->where('vid=' . $info['course']['id'] . ' and is_activity=1 and pid !=0')->count();
        $info['course']['learn_info'] = M('zy_video_section')->where('vid=' . $info['course']['id'] . ' and pid = 0')->field('title')->findAll();

        $this->assign('info', $info);
        $this->display();
    }

}
