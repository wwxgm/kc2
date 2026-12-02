<?php
namespace App\course\Lib\Action;

use App\course\Lib\Action\CommonAction;

class PayVideoAction extends CommonAction
{
    protected $payConfig;
    protected $error;
    protected $bgned = 0;

    /**
     * 初始化
     */
    public function _initialize()
    {
        $this->error     = '错误信息为空';
        $this->payConfig = model('Xdata')->get("admin_Config:payConfig");

        $this->assign('payConfig', $this->payConfig);

        $payopt       = ['支付宝支付' => 'alipay', '微信支付' => 'wxpay', '余额支付' => 'lcnpay']; //, '充值卡支付' => 'cardpay', '积分支付' => 'credpay'
        $payConfigKey = [];
        foreach ($this->payConfig['pay'] as $k => $v) {
            array_search($v, $payopt) && $payConfigKey[array_search($v, $payopt)] = $v;
        }
        $this->assign('payWay', $payConfigKey);

        parent::_initialize();
    }

    public function index()
    {
        //检测用户是否绑定手机号
        //获取绑定配置判断
        $bind_config = model('Xdata')->get('admin_Config:sysConfig')['binding_phone'];
        if($bind_config == 1){
            $phone = model('User')->where(['uid' => $this->mid])->getField('phone');
            if (!$phone && $this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                redirect(U('basic/Passport/binding'));
            }
        }

        if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') && in_array('wxpay', $this->payConfig['pay'])) {
            model('WxPay')->getWxUserInfo($_GET['code'], SITE_URL . '/pay/' . $_GET['vst'] . '.html');
        }

        // 未支付订单继续支付
        if(false !== strpos($_GET['vst'], 'order,')){
            $get = str_replace('order,', '', $_GET['vst']);
            $info  = explode(',', jiemi($get));
            $table = $info[1];
            $id    = $info[0];
            $order = M($table)->where(['id' => $id])->find();

            if ($order) {
                $this->assign('pay_order', 1);
            }

            $t_arr = [
                'zy_order_course'  => ['zy_video',       'video_id',    1, 'zy_video'],
                'zy_order_live'    => ['zy_live',        'live_id',     2, 'zy_video'],
                'zy_order_classes' => ['zy_classes',     'classes_id',  6, 'zy_video'],
                'zy_order_album'   => ['zy_album',       'album_id',    3, 'album'],
                'zy_order_teacher' => ['zy_line_course', 'video_id',    4, 'zy_teacher_course'],
            ];

            $pvd = $order[$t_arr[$table][1]]; // 支付的课程ID
            $pvt = $t_arr[$table][0]; // 支付的课程类型
            $cid = $order['coupon_id']; // 使用的卡券ID
            $chd = $order['course_hour_id']; // 购买的课时ID
            $amd = $order['agent_mhm_id']; // 代理机构ID

            // 检测请求
            $arr_type = ['zy_video', 'zy_live', 'zy_classes', 'zy_album', 'zy_line_course'];
            if (!in_array($pvt, $arr_type) || !$pvd) {
                $this->error("请求地址错误");
            }

            // 检测课程是否有活动，有活动只展示课程卡和实体卡，拼团和砍价不显示卡券
            $is_event = $order['event_id'];
            $this->assign("is_event", $is_event);
            // 获取拼团数据     asb_one、asb_ep、开团表主键ID
            if ($order['asb_id']) {
                $this->assign('is_asb', 1);
                // 检测活动是否结束
                $is_now_event = D('ZyCourseEvents', 'classroom')->isNowEvent($t_arr[$table][2], $pvd, 'event_type');
                if (!$is_now_event) {
                    $this->error("拼团活动已结束，请重新购买");
                }
            }
            // 砍价
            $event_type = M('zy_course_events')->where(['event_id'=>$is_event])->getField('event_type');
            if($event_type == 4){
                $this->assign('bgned', $is_event);
            }else{
                $this->assign('bgned', 0);
            }
            // 更新信息
            $order_table                    = $t_arr[$table][3];
            $course_id                      = $table == 'zy_order_teacher' ? 'course_id' : 'id';
            $data                           = M($order_table)->where([$course_id => $pvd])->find();
            $data['moner_data']['selPrice'] = $data['moner_data']['oriPrice'] = ($table == 'zy_order_teacher') ? $order['price'] : $order['old_price'];
            $data['moner_data']['price']    = $order['price'] + $order['discount'];

            // 获取课时信息
            $hour_func = [
                'zy_order_course'  => '_getVideoHourInfo',
                'zy_order_live'    => '_getLiveHourInfo',
                'zy_order_classes' => '_getClassesHourInfo',
            ];

            // 获取课时信息
            $chd && $cho = $this->$hour_func[$table]($chd);

            // 修改课时价格
            $cho && $data['moner_data']['price'] = $cho['course_hour_price'];

            // 获取章节数
            $data['video_section_num'] = $this->_getCourseSectionNum($t_arr[$table][2], $pvd);
        } else {
            //解密 校验参数是否正确
            $data_arr = array_filter(explode(',', jiemi(t($_GET['vst']))));
            $pvd = $data_arr[0];        // 支付的课程ID     pay_video_id
            $pvt = $data_arr[1];        // 支付的课程类型   pay_video_type
            $cid = $data_arr[2] ?: 0;   // 使用的卡券ID     coupon_id
            $chd = $data_arr[3] ?: 0;   // 购买的课时ID     course_hour_id
            $mhd = $data_arr[4] ?: 0;   // 挂载的机构ID     mount_mhm_id
            $amd = $data_arr[5] ?: 0;   // 代理机构ID       agent_mhm_id

            // 检测请求
            $arr_type = ['zy_video', 'zy_live', 'zy_album', 'zy_line_course', 'zy_classes'];

            // 请求地址错误
            if (!in_array($pvt, $arr_type) || !$pvd) {
                $this->error("请求地址错误");
            }

            // 获取数据
            $t_arr = [
                'zy_video'       => 1,
                'zy_live'        => 2,
                'zy_album'       => 3,
                'zy_line_course' => 4,
                'zy_classes'     => 6,
            ];

            // 获取拼团数据     asb_one(单独)、asb_ep(开团)、开团表主键ID
            $event = D('ZyCourseEvents', 'classroom')->isNowEvent($t_arr[$pvt], $pvd, 'event_id,event_type');
            $_GET['asb'] && $this->assign('asb', urldecode($_GET['asb']));
            // 检查课程 拼团状态
            $is_asb = false;
            $event['event_type'] == 3 && $is_asb = ($_GET['asb'] ? jiemi(urldecode($_GET['asb'])) : 0);
            // 检查课程 砍价状态
            $bgn  = $event['event_type'] == 4 ? $event['event_id'] : 0;
            // 检查课程
            $data = $this->_checkCourse($pvd, $t_arr[$pvt], $is_asb, $bgn);

            // 检测课程是否有活动，存在活动控制优惠券显示
            if ($pvt != 'zy_line_course') {
                if ($is_asb) {
                    // 拼团购买不使用优惠券
                    $is_asb   = $is_event   = $is_asb == 'asb_one' ? 0 : 1;
                    $event_id = D('ZyCourseEvents', 'classroom')->isNowEvent($t_arr[$pvt], $pvd);
                    $this->assign("is_asb", $is_asb);
                    $this->assign('event_id', jiami($event['event_id']));
                } else {
                    // $is_event为0时显示优惠券：活动不显示优惠券 拼团课单独购买显示优惠券 
                    $is_event = $event ? ($event['event_type'] == 3 ? 0 : intval($event['event_id'])) : 0;
                    // 砍价成功不显示优惠券
                    $event['event_type'] == 4 && $is_event = $this->bgned ? 1 : 0;
                }
                // 砍价成功
                $this->assign('bgned', $this->bgned);
                $this->assign("is_event", $is_event);
            }

            // 获取课时信息
            if ($pvt == 'zy_video') {
                $chd && $cho = $this->_getVideoHourInfo($chd);
            } else if ($pvt == 'zy_live') {
                $chd && $cho = $this->_getLiveHourInfo($chd);
            } else if ($pvt == 'zy_classes') {
                if ($chd) {
                    $cho = $this->_getClassesHourInfo($chd);
                    if ($cho['allow_buy'] != '1') {
                        $this->error('该科目暂不支持购买');exit;
                    }
                }
            }

            // 修改课时价格
            $cho && $data['moner_data']['price'] = $cho['course_hour_price'];
            // 检查已有卡券的未支付订单
            $pvt != 'zy_line_course' && $this->_couponPayOrder($t_arr[$pvt], $pvd, $chd);
        }

        //讲师名称
        if ($pvt == 'zy_album') {
            $vids = M('album_video_link')->where(array('album_id' => $data['id']))->getField('video_id,video_id');
            if ($vids) {
                $vids     = implode(',', $vids);
                $join     = "( SELECT `teacher_id` FROM " . C('DB_PREFIX') . "zy_video WHERE `is_del` = 0 AND `id` IN ('" . $vids . "') AND `is_activity` IN ('1,5,6,7') )";
                $teachers = M('zy_teacher')->where(['id' => ['in', $join]])->field('name')->select();
            }
            $data['tea_name'] = $teachers ?: [['name' => '暂无讲师']];
        } else {
            $data['tea_name'] = M('zy_teacher')->where(['id' => $data['teacher_id']])->getField('name');
        }

        //查找此课程已经使用到订单的卡券
        $cu_map    = ['uid' => $this->mid, 'id' => $cid, 'status' => ['in', '0,2'], 'is_del' => 0, 'etime' => ['gt', time()]];
        $coupon_id = M('coupon_user')->where($cu_map)->getField('cid');
        $coupon    = M('coupon')->where(array('id' => $coupon_id, 'is_del' => 0))->find();

        if (!$coupon) {
            // 查找此课程可用的优惠券、打折卡
            $this->_signCoupon($pvt, $is_event, $data, $pvd, $amd);
        } else {
            if ($this->open_school) {
                $coupon['school_title'] = M('school')->where(array('id' => $coupon['sid']))->getField('title');
            }
            $time            = M('coupon_user')->where(array('uid' => $this->mid, 'id' => $cid))->field('stime,etime')->find();
            $coupon['stime'] = $time['stime'];
            $coupon['etime'] = $time['etime'];
            switch ($coupon['type']) {
                case "1":
                    $minus_price = round($data['moner_data']['price'] - $coupon['price'], 2);
                    break;
                case "2":
                    $minus_price = round($data['moner_data']['price'] * $coupon['discount'] / 10, 2);
                default:
                    break;
            }

            $data['moner_data']['price'] = $minus_price;
            $this->assign('coupon', $coupon);
            $this->assign('used_coupon', $coupon ? 1 : 0);
        }

        if ($this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
            $is_wx = true;
            $this->assign('is_wx', true);
        }

        //H5通过优惠券页面调用完成后
        if ($cid && $this->is_wap) {
            //获取优惠券信息
            $uCoupon = M('coupon_user')->where(array('id' => $cid, 'is_del' => 0, 'etime' => ['gt', time()]))->find();
            // if ($uCoupon['status'] == 0) {
            //     $coupon = D('Coupon', 'classroom')->getCouponInfoById($uCoupon['cid']);
            // }
            // switch ($coupon['type']) {
            //     case "1":
            //         $minus_price = round($data['moner_data']['price'] - $coupon['price'], 2);
            //         break;
            //     case "2":
            //         $minus_price = round($data['moner_data']['price'] * $coupon['discount'] / 10, 2);
            //     default:
            //         break;
            // }

            // $this->assign('minus_price', $minus_price);
            $this->assign('coupon_use_id', $uCoupon['id']);
        }

        $account_balance = M('zy_learncoin')->where('uid = ' . $this->mid)->getField('balance');
        $account_balance = $account_balance ? floatval($account_balance) : 0.00;

        // 定义优惠券使用类型
        $show_coupon = $pvt == 'zy_line_course' ? 0 : 1;
        // 线下课继续支付处理
        if ($pvt == 'zy_line_course') {
            $data['id'] = $data['course_id'];
        }
        $mhm_id = $amd ?: $data['mhm_id'];
        $this->assign($data);
        $this->assign('mhm_id', $mhm_id);
        $this->assign('account_balance', $account_balance);
        $this->assign('pay_video_type', $pvt);
        $this->assign('coupon_vst', jiami($pvt . ',' . $amd));
        $this->assign('show_coupon', $show_coupon);
        $this->assign('mount_mhm_id', $mhd ?: 0);
        $this->assign('agent_mhm_id', $amd ?: 0);
        $this->assign('chd', $chd);
        $this->disPlay();
    }

    /* 检查课程 */
    private function _checkCourse($id, $type, $is_asb = 0, $bgn = 0)
    {
        if ($type == 3) {
            $map['id']     = $id;
            $map['status'] = 1;
            $data          = D('Album', 'course')->where($map)->find();
            if (!$data) {
                $this->error("套餐课程不存在");
            }

            $data['moner_data']  = getAlbumPrice($id, $this->mid);
            $data['video_title'] = $data['album_title'];
        } elseif ($type == 4) {
            $map['course_id']   = $id;
            $map['is_activity'] = 1;
            $map['is_del']      = 0;
            $map['uctime']      = array('gt', time());
            $data               = M('zy_teacher_course')->where($map)->find();
            if (!$data) {
                $this->error("线下课程不存在");
            }
            $data['video_title'] = $data['course_name'];
            //线下课价格
            $data['t_price']    = $data['v_price']    = $data['course_price'];
            $data['id']         = $data['course_id'];
            $data['uid']        = $data['course_uid'] ?: 0;
            $data['moner_data'] = getPrice($data, $this->mid, true, true, 4);
        } else {
            $map['id']          = $id;
            $map['is_activity'] = ['in', '1,5,6,7'];
            $map['is_del']      = 0;
            $map['uctime']      = array('gt', time());
            $map['listingtime'] = array('lt', time());
            $data               = D('ZyVideo')->where($map)->find();
            if (!$data) {
                $this->error("课程不存在");
            }
            $data['moner_data'] = getPrice($data, $this->mid, false, true, $data['type']);
        }

        // 存在拼团活动
        if ($is_asb) {
            if ($is_asb == 'asb_one') {
                // 单独购买
                $data['moner_data']['price'] = $data['moner_data']['selPrice'];
            } elseif ($is_asb == 'asb_ep') {
                // 开团
                $data['moner_data']['price'] = $data['moner_data']['eprice'];
            } else {
                // 拼团
                $data['moner_data']['price'] = $data['moner_data']['eoPrice'];
            }
        } elseif($is_asb !== false) {
            $data['moner_data']['price'] = $data['moner_data']['selPrice'];
        }

        // 已开始的砍价
        if ($bgn) {
            // 检查砍价情况
            $bargain = M('zy_course_bargain')->where(['event_id'=>$bgn, 'sponsor_uid'=>$this->mid, 'remain_nums' => 0, 'remain_price' => 0, 'status'=>1])->find();
            if( !$bargain ){
                $data['moner_data']['price'] = $data['moner_data']['selPrice'];
            }else{
                // 砍价成功
                $this->bgned = $bgn;
            }
        }else{
            // 检查是否是未开始的砍价
            $event = M('zy_course_events')->where(['course_id'=>$id,'course_type'=>$type,'event_type'=>4])->find();
            $event && $data['moner_data']['price'] = $data['moner_data']['selPrice'];
        }

        // 章节数
        $type != 4 && $data['video_section_num'] = $this->_getCourseSectionNum($type, $id);

        if ($data['moner_data']['price'] == 0) {
            $this->error("该课程不需要您购买");
        }

        return $data;
    }

    /* 点播/班级课时信息 */
    private function _getVideoHourInfo($id)
    {
        $cho                  = D('VideoSection', 'course')->findVideoSectionInfo($id, 'zy_video_section_id as id,title,course_hour_price');
        $cho && $cho['title'] = mStr($cho['title'], 20);
        $this->assign('course_hour_info', $cho);
        return $cho;
    }

    /* 直播课时信息 */
    private function _getLiveHourInfo($id)
    {
        $cho                  = D('Live', 'live')->findLiveSectionInfo($id, 'id,subject,course_hour_price');
        $cho && $cho['title'] = mStr($cho['subject'], 20);
        $this->assign('course_hour_info', $cho);
        return $cho;
    }

    /* 班级课时信息 */
    private function _getClassesHourInfo($id)
    {
        $cho                  = M('zy_video_section')->where(['zy_video_section_id' => $id])->field('zy_video_section_id as id,title as subject,course_hour_price,allow_buy')->find();
        $cho && $cho['title'] = mStr($cho['subject'], 20);
        $this->assign('course_hour_info', $cho);
        return $cho;
    }

    /* 课程章节数 */
    private function _getCourseSectionNum($type, $id)
    {
        if ($type == 1 || $type == 6) {
            $num = M('zy_video_section')->where(array('vid' => $id, 'pid' => ['neq', 0], 'is_activity' => 1))->field('id')->count();
        } elseif ($type == 2) {
            $num = D('Live', 'live')->liveSpeed($data['live_type'], $id)['count'];
        } elseif ($type == 3) {
            $num = count(D("Album", 'course')->getVideoId($id, true));
        }
        return $num;
    }

    /* 检查已有卡券的未支付订单 线下课无优惠券 */
    private function _couponPayOrder($type, $vid, $chd = 0)
    {
        switch ($type) {
            case 1:
                $mod = D('ZyOrderCourse', 'course');
                $map = $mod->_CourseOrderMap($this->mid, $vid, $chd);
                break;
            case 2:
                $mod = D('ZyOrderCourse', 'course');
                $map = $mod->_LiveOrderMap($this->mid, $vid, $chd);
                $mod = $mod->order_live;
                break;
            case 3:
                $mod = M('zy_order_album');
                $map = ['uid' => $this->mid, 'album_id' => $vid];
                break;
            case 6:
                $mod = M('zy_order_classes');
                $map = ['uid' => $this->mid, 'classes_id' => $vid];
                break;
        }

        $order_info = $mod->where($map)->field('pay_status,coupon_id')->find();

        if ($order_info['pay_status'] == 1 && $order_info['coupon_id'] != 0 && false === strpos($_SERVER["HTTP_REFERER"], '/my/order.html')) {
            $this->assign("jumpUrl", U('home/Home/order'));
            $this->error('已有未支付订单');
        }
    }

    /* 查询卡券信息 */
    private function _signCoupon($pvt, $is_event, $data, $pvd, $amd)
    {
        // 定义video_type_arr数组
        $video_type_arr = [
            1 => 'zy_video',
            2 => 'zy_live',
            3 => 'zy_album',
            6 => 'zy_classes',
        ];
        if (in_array($pvt, $video_type_arr)) {
            // 非活动才获取优惠券和打折卡
            if (!$is_event) {
                $vc_map = [
                    'uid'         => $this->mid,
                    'type'        => 1,
                    'sid'         => $amd ?: $data['mhm_id'],
                    'coupon_type' => 0,
                    'etime'       => 1,
                    'maxprice'    => $data['moner_data']['price'],
                ];
                $videoCoupon = D('Coupon', 'classroom')->getUserCouponList($vc_map, 0);
                foreach ($videoCoupon['data'] as $key => &$val) {
                    if ($this->open_school) {
                        $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
                    }
                    $val['stime'] = date("Y.m.d", $val['stime']);
                    $val['etime'] = date("Y.m.d", $val['etime']);
                }
                unset($val);

                $vd_map = [
                    'uid'         => $this->mid,
                    'type'        => 2,
                    'sid'         => $amd ?: $data['mhm_id'],
                    'coupon_type' => 0,
                    'etime'       => 1,
                ];
                $disCoupon = D('Coupon', 'classroom')->getUserCouponList($vd_map, 0);
                foreach ($disCoupon['data'] as $key => &$val) {
                    if ($this->open_school) {
                        $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
                    }
                    $time = time();
                    if ($val['status'] == 0 && $val['etime'] < $time) {
                        $val['status'] = 2;
                    }
                }
                unset($val);

                $this->assign('disCpn', $disCoupon['data']);
                $this->assign('videoCoupon', $videoCoupon['data']);
            }
            // 课程卡
            $video_type = array_flip($video_type_arr)[$pvt];
            $cc_map     = [
                'uid'         => $this->mid,
                'type'        => 5,
                'sid'         => $amd ?: $data['mhm_id'],
                'coupon_type' => 0,
                'etime'       => 1,
                'video_id'    => $pvd,
                'video_type'  => $video_type,
            ];
            $courseCard = D('Coupon', 'classroom')->getUserCouponList($cc_map, 0);
            foreach ($courseCard['data'] as $key => &$val) {
                if ($this->open_school) {
                    $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
                }
                $time = time();
                if ($val['status'] == 0 && $val['etime'] < $time) {
                    $val['status'] = 2;
                }
                if ($val['video_type'] == 3) {
                    $val['video_name'] = D('Album', 'course')->getAlbumTitleById($val['video_id']);
                    $val['vtype']      = '套餐';
                } else {
                    $val['video_name'] = D('ZyVideo', 'course')->getVideoTitleById($val['video_id']);
                    if ($val['video_type'] == 1) {
                        $val['vtype'] = '点播';
                    } elseif ($val['video_type'] == 6) {
                        $val['vtype'] = '班级';
                    } else {
                        $val['vtype'] = '直播';
                    }
                }
            }
            unset($val);
            $this->assign('courseCard', $courseCard['data']);
        }
    }

    /*
     * @name 卡券选择页面
     */
    public function coupon()
    {
        $id       = intval($_GET['id']);
        $c_data   = explode(',', jiemi($_GET['vst']));
        $type     = $c_data[0];
        $agent_id = $c_data[1];

        // 定义video_type_arr数组
        $video_type_arr = ['zy_video' => 1, 'zy_live' => 2, 'zy_album' => 3, 'zy_classes' => 6];

        // 检测课程是否有活动 $is_event为0时显示优惠券：活动不显示优惠券 拼团课单独购买显示优惠券 
        $is_event = 0;
        if ($type = $video_type_arr[$type]) {
            // 活动不显示优惠券
            $event = D('ZyCourseEvents', 'classroom')->isNowEvent($type, $id, 'event_id,event_type');
            $event && $is_event = 1;
            // 拼团
            if($_GET['asb']){
                // 拼团课单独购买显示优惠券
                $asb = jiemi(urldecode($_GET['asb']));
                $is_event = $asb == 'asb_one' ? 0 : 1;
            }
            // 检查课程 砍价状态
            $bgn   = $event['event_type'] == 4 ? $event['event_id'] : 0;
            $bgn && $is_event = 0;
            // 检查砍价成功
            $bargain = M('zy_course_bargain')->where(['event_id'=>$bgn, 'sponsor_uid'=>$this->mid, 'remain_nums' => 0, 'remain_price' => 0, 'status'=>1])->find();
            $bargain && $is_event = 1;
        }
        $this->assign("is_event", $is_event);

        //获取默认机构
        $default_school = $this->open_school ? D('School', 'school')->getDefaultSchol('id') : $this->school_id;
        $mhm_id         = D('ZyVideo', 'course')->where('id=' . $id)->getField('mhm_id') ?: $default_school;
        $this->assign('mhm_id', $mhm_id);
        //课程价格
        $data        = D('ZyVideo', 'course')->where('id=' . $id)->field("id,v_price,t_price,type")->find();
        $moner_data  = getPrice($data, $this->mid, false, true, $data['type']);
        $vc_map      = array('uid' => $this->mid, 'type' => 1, 'sid' => $agent_id ?: $mhm_id, 'coupon_type' => 0, 'etime' => 1, 'maxprice' => $moner_data['price']);
        $videoCoupon = D('Coupon', 'classroom')->getUserCouponList($vc_map, 0);
        foreach ($videoCoupon['data'] as $key => &$val) {
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            $val['stime'] = date("Y.m.d", $val['stime']);
            $val['etime'] = date("Y.m.d", $val['etime']);
        }
        unset($val);
        $vd_map   = array('uid' => $this->mid, 'type' => 2, 'sid' => $agent_id ?: $mhm_id, 'coupon_type' => 0, 'etime' => 1);
        $discount = D('Coupon', 'classroom')->getUserCouponList($vd_map, 0);
        foreach ($discount['data'] as $key => &$val) {
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            $time = time();
            if ($val['status'] == 0 && $val['etime'] < $time) {
                $val['status'] = 2;
            }
            $val['stime'] = date("Y.m.d", $val['stime']);
            $val['etime'] = date("Y.m.d", $val['etime']);
        }
        unset($val);
        $cc_map     = array('uid' => $this->mid, 'type' => 5, 'sid' => $agent_id ?: $mhm_id, 'coupon_type' => 0, 'etime' => 1, 'video_id' => $id);
        $courseCard = D('Coupon', 'classroom')->getUserCouponList($cc_map, 0);
        foreach ($courseCard['data'] as $key => &$val) {
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(array('id' => $val['sid']))->getField('title');
            }
            $time = time();
            if ($val['status'] == 0 && $val['etime'] < $time) {
                $val['status'] = 2;
            }
            $val['stime'] = date("Y.m.d", $val['stime']);
            $val['etime'] = date("Y.m.d", $val['etime']);
            if ($val['video_type'] == 3) {
                $val['video_name'] = D('Album', 'course')->getAlbumTitleById($val['video_id']);
                $val['vtype']      = '套餐';
            } else {
                $val['video_name'] = D('ZyVideo', 'course')->getVideoTitleById($val['video_id']);
                if ($val['video_type'] == 1) {
                    $val['vtype'] = '点播';
                } else {
                    $val['vtype'] = '直播';
                }
            }
        }
        unset($val);
        //订单类型
        if ($data['type'] == 1) {
            $data['vtype'] = 'zy_video';
        } elseif ($data['type'] == 6) {
            $data['vtype'] = 'zy_classes';
        } else {
            $data['vtype'] = 'zy_live';
        }

        $this->assign('videoCoupon', $videoCoupon['data']);
        $this->assign('discount', $discount['data']);
        $this->assign('courseCard', $courseCard['data']);
        $this->assign('data', $data);
        $this->assign('price', $moner_data);
        $this->disPlay();
    }

    /*
     * @name 获取卡券信息
     */
    public function getCouponInfo()
    {
        $id     = intval($_POST['id']);
        $coupon = D('Coupon', 'classroom')->getCouponInfoById($id);
        if ($coupon) {
            $coupon['cuid'] = M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $coupon['coupon_id']))->getField('id');
            echo json_encode($coupon);exit;
        } else {
            return false;
        }
    }

    /*
     * @name 获取优惠券信息
     */
    public function getExchangeCard()
    {
        $code               = $_POST['code'];
        $sid                = $_POST['mhm_id'];
        $map['code']        = $code;
        $map['sid']         = $sid;
        $map['coupon_type'] = 1;
        $map['start_time']  = array('lt', time());
        $map['end_time']    = array('egt', time());

        $coupon = D('Coupon', 'classroom')->where($map)->find();
        $event  = $_POST['event'];

        if ($coupon) {
            // 如果是活动，但不是课程卡
            if ($event && $coupon['type'] != 5) {
                $this->mzError('该实体卡不满足使用条件，请更换');
            }
            if ($coupon['type'] == 1 && $coupon['maxprice'] > $_POST['price']) {
                $this->mzError('该实体卡不满足使用条件，请更换');
            }
            if ($coupon['type'] == 5 && $coupon['video_id'] != intval($_POST['vid'])) {
                $this->mzError('该实体卡不满足使用条件，请更换');
            }
            $couponUserId = M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $coupon['id'], 'status' => 0, 'is_del' => 0, 'etime' => ['gt', time()]))->getField('id');
            if (!$couponUserId) {
                $res = D('Coupon', 'classroom')->grantCouponByCode($code);
            } else {
                $res = 'true';
            }
            if ($res == 'true') {
                $coupon['coupon_id'] = M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $coupon['id']))->getField('id');
                $coupon['status']    = 1;
                echo json_encode($coupon);exit;
            } else {
                $this->mzError('此卡不能用于该课程');
            }
        } else {
            $this->mzError('此卡不能用于该课程');
        }
    }

    /*
     * @name 取消使用优惠券
     */
    public function cancelExchangeCard()
    {
        $map['code']    = $_POST['code'];
        $map['sid']     = $_POST['mhm_id'];
        $data['status'] = 1;
        $result         = D('Coupon', 'classroom')->where($map)->save($data);
        if ($result) {
            $coupon_id = D('Coupon', 'classroom')->where($map)->getField('id');
            $res       = M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $coupon_id))->delete();
        }
        if ($res) {
            $this->mzSuccess('取消使用成功');
        } else {
            $this->mzError('取消使用失败,请重新尝试');
        }
    }

    /**
     * @name 检查使用优惠券
     */
    public function checkCoupon()
    {
        $coupon_id = intval($_POST['coupon_id']);
        $price     = floatval($_POST['price']);
        $amount_price = floatval($_POST['amount_price']) ?:0;
        // if (session('get_preferential_operation') >= time()) {
        //     $this->mzError('请勿频繁操作');
        // }

        if ($coupon_id && $price) {
            //检测优惠券是否可以使用
            $uCoupon = M('coupon_user')->where(array('id' => $coupon_id, 'is_del' => 0, 'etime' => ['gt', time()]))->find();
            if ($uCoupon['status'] == 2) {
                $coupon = D('Coupon', 'classroom')->getCouponInfoById($uCoupon['cid']);
            } else {
                $coupon = D('Coupon', 'classroom')->canUse($coupon_id, $this->mid);
            }

            if (!$coupon) {
                $this->mzError('该卡券已经无法使用');
            }
            $this->coupon = $coupon;
            //优惠券类型是否符合
            if (!in_array($coupon['type'], [1, 2])) {
                $this->mzError('该卡券不能用于购买课程');
            }
            switch ($coupon['type']) {
                case "1":
                    //价格低于门槛价 || 至少支付0.01
                    /*if($coupon['maxprice'] != '0.00' && $price <= $coupon['maxprice']){
                    $this->mzError('该优惠券需要满'.$coupon['maxprice'].'元才能使用');
                    }*/
                    if ($price < $coupon['maxprice']) {
                        $this->mzError('该优惠券需要满' . $coupon['maxprice'] . '元才能使用');
                    }
                    if ($price < $coupon['price']) {
                        $this->mzError('所支付的金额不满足使用优惠券条件');
                    }
                    $after_preferential = round($price - $coupon['price'], 2);
                    $minus_price        = $coupon['price'];
                    break;
                case "2":
                    $after_preferential = round($price * $coupon['discount'] / 10, 2);
                    $minus_price        = $price - $after_preferential;
                default:
                    break;
            }
            $new_price['minus_price'] = $minus_price+$amount_price;
            $new_price['after_price'] = $after_preferential;
            $new_price['pay_url']     = jiami(intval($_POST['vid']) . "," . t($_POST['vtype']) . ",{$coupon_id}");

            //使用优惠券
            //if(M('coupon_user')->where(['id'=>$coupon_id])->setField('status',1)){
            // session('get_preferential_operation', time() + 3);
            $this->ajaxReturn($new_price, '获取卡券成功', 1);
            //}
        } else {
            $this->mzError('使用卡券失败,请重新尝试');
        }
    }

    /**
     * 检查课程是否需要购买等
     */
    public function checkPay()
    {
        if (!$this->mid) {
            $this->mzError('请先登录');
        }

        $check_type = t($_POST['check_type']);

        $vid       = intval($_POST['vid']);
        $title_arr = [
            'zy_video'       => "课程",
            'zy_album'       => "套餐",
            'zy_live'        => "直播",
            'zy_line_course' => "线下课",
            'zy_classes'     => '班级',
        ];

        $type_title = $title_arr[$check_type];

        if (!$vid) {
            $this->mzError("请选择要购买的{$type_title}");
        }

        // 检查是否可以直接观看
        if ($check_type == 'zy_video' || $check_type == 'zy_live') {
            $is_buy = D('ZyService', 'classroom')->checkVideoAccess($this->mid, $vid);
        }
        if ($is_buy) {
            $this->mzError("该{$type_title}不需要您购买！");
        }

        $this->mzSuccess('');
    }

    /**
     * 检查课程购买
     */
    public function checkPayOperat()
    {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            exit;
        }

        // 拼团
        $ext_asb = $this->dealWithAssembleOrder();

        //使用后台提示模版
        $this->assign('isAdmin', 1);

        $check_type = t($_POST['check_type']);
        //必须要先登录才能进行操作
        $this->mid = $this->mid ? $this->mid : intval($_POST['mid']);
        if (!$this->mid) {
            $this->mzError("请先登录再进行购买");
        }

        $vid = intval($_POST['vid']);
        if (!$vid) {
            $this->mzError("参数错误");
        }

        $pay_list = array('alipay', 'unionpay', 'wxpay', 'lcnpay');
        if (!in_array($_POST['pay'], $pay_list)) {
            $this->mzError("支付方式错误");
        }

        $money = floatval($_POST['money']);
        if ($money <= 0) {
            $this->mzError("请选择或填写购买金额");
        }

        $coupon_id = intval($_POST['coupon_id']);
        $dis_type  = intval($_POST['discount_type']);

        $course_hour_id = t($_POST['course_hour_id']) ?: 0;

        // 分销机构
        $mount_mhm_id = intval($_POST['mount_mhm_id']);
        // 代理机构
        $agent_mhm_id = intval($_POST['agent_mhm_id']);
        // 砍价
        $bgned        = intval($_POST['bgned']);

        if ($check_type == 'zy_video') {

            $order = D('ZyOrderCourse', 'course');
            if ($coupon_id && $dis_type) {
                $ext_data = [
                    'coupon_id' => $coupon_id,
                    'dis_type'  => $dis_type,
                    'price'     => $money,
                    'bgned'     => $bgned,
                ];
            }else{
                $ext_data = [
                    'bgned'     => $bgned,
                ];
            }

            // 检查课时
            if ($course_hour_id) {
                $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id,course_hour_price');
                if (!$course_hour_info) {
                    $this->mzError("课时不存在");
                }
            }

            $order_map  = $order->_CourseOrderMap(intval($this->mid), $vid, $course_hour_id);
            $pay_status = $order->where($order_map)->getField('pay_status');

            if ($course_hour_info) {
                if ($pay_status == 3) {
                    $this->mzError("已购买此课时");
                } else if (in_array($pay_status, [2, 5, 7, 8]) || !$pay_status) {
                    $i = D('ZyService', 'classroom')->buyOnlineVideoHour(intval($this->mid), $vid, $course_hour_id, [$mount_mhm_id, $agent_mhm_id]);
                } else if ($pay_status == 4) {
                    $this->mzError("该课时正在申请退款");
                } else if ($pay_status == 1) {
                    $i = true;
                }
            } else {
                if ($pay_status == 3) {
                    $this->mzError("已购买此课程！");
                } else if (($pay_status == 1 && $_POST['order']) || $pay_status == 9) {
                    // 订单继续支付不再生产订单
                    $last_oid = $order->where($order_map)->order("id DESC")->getField('id');
                    session('last_order_video_' . $this->mid, $last_oid);
                    $cid = M('zy_order_course')->where(array('uid' => intval($this->mid), 'video_id' => $vid))->getField('coupon_id');
                    if ($cid !== $coupon_id) {
                        D('Coupon', 'classroom')->cancelExchangeCard($cid);
                    }
                    $i = D('ZyService', 'classroom')->buyOnlineVideo(intval($this->mid), $vid, $ext_data, [$mount_mhm_id, $agent_mhm_id], $ext_asb);
                } else if (in_array($pay_status, [1, 2, 5, 7, 8]) || !$pay_status) {
                    $cid = M('zy_order_course')->where(array('uid' => intval($this->mid), 'video_id' => $vid))->getField('coupon_id');
                    if ($cid !== $coupon_id) {
                        D('Coupon', 'classroom')->cancelExchangeCard($cid);
                    }
                    $i = D('ZyService', 'classroom')->buyOnlineVideo(intval($this->mid), $vid, $ext_data, [$mount_mhm_id, $agent_mhm_id], $ext_asb);
                } else if ($pay_status == 4) {
                    $this->mzError("该课程正在申请退款");
                }
            }

            if ($i === true) {
                // 记录购买的课程的ID
                session('purchase_course_operation', time() + 15);
                $this->mzSuccess('成功');
            } else if ($i === 1) {
                $this->mzError('该课程你不需要购买');
            } else if ($i === 2) {
                $this->mzError('找不到课程');
            } else if ($i === 4) {
                $this->ajaxReturn(null, "创建订单失败", 9);
            } else if ($i === 5) {
                $this->mzError('平台分成比例不存在');
            } else if ($i === 6) {
                $this->mzError('课程不属于机构');
            } else if ($i === 7) {
                $this->mzError('该课程机构不存在');
            } else if ($i === 8) {
                $this->mzError('该课程讲师不存在');
            } else if ($i === 9) {
                $this->mzError('添加分成明细错误');
            } else if ($i === 10) {
                $this->mzError('代理金额不足，请联系机构');
            } else if ($i === 13) {
                $this->ajaxReturn(null, "创建订单失败!", 9);
            }
        } else if ($check_type == 'zy_album') {
            if ($coupon_id && $dis_type) {
                $ext_data = [
                    'coupon_id' => $coupon_id,
                    'dis_type'  => $dis_type,
                    'price'     => $money,
                ];
            }
            $o_info     = M('zy_order_album')->where(array('uid' => intval($this->mid), 'album_id' => $vid))->field('id,pay_status')->find();
            $pay_status = $o_info['pay_status'];

            /*if ($pay_status == 1) {
            $this->mzError("套餐订单未支付，请先到个人中心—订单操作！");
            } else*/
            if ($pay_status == 3) {
                $this->mzError("已购买此套餐！");
            } else if (($pay_status == 1 && $_POST['order']) || $pay_status == 9) {
                // 订单继续支付不再生产订单
                session('last_order_album_' . $this->mid, $o_info['id']);
                $i = true;
            } else if (in_array($pay_status, [1, 2, 5, 7, 8]) || !$pay_status) {
                $cid = M('zy_order_album')->where(array('uid' => intval($this->mid), 'album_id' => $vid))->getField('coupon_id');
                if ($cid !== $coupon_id) {
                    D('Coupon', 'classroom')->cancelExchangeCard($cid);
                }
                $i = D('ZyService', 'classroom')->buyOnlineAlbum(intval($this->mid), $vid, $ext_data, [$mount_mhm_id, $agent_mhm_id], $ext_asb);
            } else if ($pay_status == 4) {
                $this->mzError("该套餐正在申请退款");
            }

            if ($i === true) {
                session('purchase_album_operation', time() + 15);
                $this->mzSuccess('成功');
            } else
            // if ($i === 1) {
            //     $this->mzError('该套餐你不需要购买');
            // } else
            if ($i === 2) {
                $this->mzError('找不到套餐');
            } else if ($i === 4) {
                $this->ajaxReturn(null, "创建订单失败", 9);
            } else if ($i === 5) {
                $this->mzError('平台分成比例不存在');
            } else if ($i === 6) {
                $this->mzError('套餐课程不属于机构');
            } else if ($i === 7) {
                $this->mzError('该套餐课程机构不存在');
            } else if ($i === 8) {
                $this->mzError('该套餐课程中包含有正在退款的课程/直播课程');
            } else if ($i === 9) {
                $this->mzError('添加分成明细错误');
            } else if ($i === 10) {
                $this->mzError('代理金额不足，请联系机构');
            } else if ($i === 12) {
                $this->ajaxReturn(null, "创建订单失败!", 9);
            }
        } else if ($check_type == 'zy_live') {
            $order = D('ZyOrderCourse', 'course');

            if ($course_hour_id) {
                $course_hour_info = D('Live', 'live')->findLiveSectionInfo($course_hour_id, 'id,subject,course_hour_price');
                if (!$course_hour_info) {
                    $this->mzError("课时不存在");
                }
            }

            if ($coupon_id && $dis_type) {
                $ext_data = [
                    'coupon_id' => $coupon_id,
                    'dis_type'  => $dis_type,
                    'price'     => $money,
                    'bgned'     => $bgned,
                ];
            } else {
                $ext_data = [
                    'bgned'     => $bgned,
                ];
            }

            $order_map = $order->_LiveOrderMap(intval($this->mid), $vid, $course_hour_id);

            $pay_status = $order->order_live->where($order_map)->getField('pay_status');

            /*if ($pay_status == 1) {
            $this->mzError("直播课程订单未支付，请先到个人中心—订单操作！！");
            } else*/

            if ($course_hour_info) {
                $pay_status = $order->order_live->where($order_map)->getField('pay_status');

                if ($pay_status == 3) {
                    $this->mzError("已购买此课时");
                } else if (in_array($pay_status, [1, 2, 5, 7, 8]) || !$pay_status) {
                    $i = D('ZyService', 'classroom')->buyOnlineLiveHour(intval($this->mid), $vid, $course_hour_id, [$mount_mhm_id, $agent_mhm_id]);
                } else if ($pay_status == 4) {
                    $this->mzError("该直播课时正在申请退款");
                }
            } else {
                if ($pay_status == 3) {
                    $this->mzError("已购买此直播课程！");
                } else if (($pay_status == 1 && $_POST['order']) || $pay_status == 9) {
                    // 订单继续支付不再生产订单
                    $last_oid = $order->order_live->where($order_map)->order("id DESC")->getField('id');
                    session('last_order_live_' . $this->mid, $last_oid);
                    $i = true;
                } else if (in_array($pay_status, [1, 2, 5, 7, 8]) || !$pay_status) {
                    $cid = M('zy_order_live')->where(array('uid' => intval($this->mid), 'live_id' => $vid))->getField('coupon_id');
                    if ($cid !== $coupon_id) {
                        D('Coupon', 'classroom')->cancelExchangeCard($cid);
                    }
                    $i = D('ZyService', 'classroom')->buyOnlineLive(intval($this->mid), $vid, $ext_data, [$mount_mhm_id, $agent_mhm_id], $ext_asb);
                } else if ($pay_status == 4) {
                    $this->mzError("该直播课程正在申请退款");
                }
            }

            if ($i === true) {
                session('purchase_live_operation', time() + 15);
                $this->mzSuccess('成功');
            } else
            if ($i === 1) {
                $this->mzError('该直播课程你不需要购买');
            } else if ($i === 2) {
                $this->mzError('找不到直播课堂');
            } else if ($i === 4) {
                $this->ajaxReturn(null, "创建订单失败", 9);
            } else if ($i === 5) {
                $this->mzError('平台分成自营比例不存在'); //平台与机构分成自营比例不存在
            } else if ($i === 6) {
                $this->mzError('直播课程不属于机构');
            } else if ($i === 7) {
                $this->mzError('该直播课程机构不存在'); //直播课程所绑定的机构管理员不存在
            } else if ($i === 8) {
                $this->mzError('直播课程讲师用户不存在');
            } else if ($i === 9) {
                $this->mzError('添加分成明细错误');
            } else if ($i === 10) {
                $this->mzError('代理金额不足，请联系机构');
            } else if ($i === 12) {
                $this->ajaxReturn(null, "创建订单失败!", 9);
            }
        } elseif ($check_type == 'zy_line_course') {
            $data = M('zy_teacher_course')->where(array('course_id' => $vid))->find();
            if ($dis_type) {
                $ext_data = [
                    'dis_type' => $dis_type,
                    'price'    => $money,
                ];
            }

            $o_info     = M('zy_order_teacher')->where(array('uid' => intval($this->mid), 'video_id' => $vid, 'is_del' => 0))->field('id,pay_status')->find();
            $pay_status = $o_info['pay_status'];

            if ($pay_status == 3) {
                $this->mzError("已购买此课程！");
            } else if ($pay_status == 1 && $_POST['order']) {
                session('last_order_line_course_' . $this->mid, $o_info['id']);
                $i = true;
            } else if (in_array($pay_status, [1, 2, 5, 7, 8]) || !$pay_status) {
                $i = D('ZyService', 'classroom')->buyOnlineTeacher(intval($this->mid), $vid, $ext_data, $mount_mhm_id);
            } else if ($pay_status == 4) {
                $this->mzError("该课程正在申请退款");
            }

            if ($i === true) {
                // 记录购买的课程的ID
                session('purchase_teacher_operation', time() + 15);
                $this->mzSuccess('成功');
            } else if ($i === 1) {
                $this->mzError('该课程你不需要购买');
            } else if ($i === 2) {
                $this->mzError('找不到课程');
            } else if ($i === 4) {
                $this->ajaxReturn(null, "创建订单失败", 9);
            } else if ($i === 5) {
                $this->mzError('平台分成比例不存在');
            } else if ($i === 6) {
                $this->mzError('课程不属于机构');
            } else if ($i === 7) {
                $this->mzError('该课程机构不存在');
            } else if ($i === 9) {
                $this->mzError('添加分成明细错误');
            } else if ($i === 10) {
                $this->mzError('机构分成比例不存在'); //机构与挂载分成比例不存在
            } else if ($i === 12) {
                $this->mzError('课程有效期不存在'); //课程订单有效期不存在
            } else if ($i === 13) {
                $this->ajaxReturn(null, "创建订单失败!", 9);
            }
        } elseif ($check_type == 'zy_classes') {
            $order = D('ZyOrderCourse', 'course');
            if ($coupon_id && $dis_type) {
                $ext_data = [
                    'coupon_id' => $coupon_id,
                    'dis_type'  => $dis_type,
                    'price'     => $money,
                ];
            }

            $buy_classes = M('zy_order_classes')->where(array('uid' => intval($this->mid), 'classes_id' => $vid, 'course_hour_id' => 0))->field('id,pay_status')->find();
            // 检查课时
            if ($course_hour_id) {
                $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id,course_hour_price');
                if (!$course_hour_info) {
                    $this->mzError("课时不存在");
                }
                $o_info = M('zy_order_classes')->where(array('uid' => intval($this->mid), 'classes_id' => $vid, 'course_hour_id' => $course_hour_id))->field('id,pay_status')->find();
            }

            if ($course_hour_info) {
                if ($buy_classes['pay_status'] == 3) {
                    $this->mzError("已购买此班级");
                }
                $pay_status = $o_info['pay_status'];
                if ($pay_status == 3) {
                    $this->mzError("已购买此课时");
                } else if (in_array($pay_status, [2, 5, 7, 8]) || !$pay_status) {
                    $i = D('ZyService', 'classroom')->buyOnlineClassesHour(intval($this->mid), $vid, $course_hour_id, [$mount_mhm_id, $agent_mhm_id]);
                } else if ($pay_status == 4) {
                    $this->mzError("该课时正在申请退款");
                } else if ($pay_status == 1) {
                    $i = true;
                }
            } else {
                $pay_status = $buy_classes['pay_status'];
                if ($pay_status == 3) {
                    $this->mzError("已购买此班级！");
                } else if (($pay_status == 1 && $_POST['order']) || $pay_status == 9) {
                    session('last_order_classes_' . $this->mid, $buy_classes['id']);
                    $i = true;
                } else if (in_array($pay_status, [1, 2, 5, 7, 8]) || !$pay_status) {

                    $cid = M('zy_order_classes')->where(array('uid' => intval($this->mid), 'classes_id' => $vid))->getField('coupon_id');
                    if ($cid !== $coupon_id) {
                        D('Coupon', 'classroom')->cancelExchangeCard($cid);
                    }
                    $i = D('ZyService', 'classroom')->buyOnlineClasses(intval($this->mid), $vid, $ext_data, [$mount_mhm_id, $agent_mhm_id], $ext_asb);
                } else if ($pay_status == 4) {
                    $this->mzError("该班级正在申请退款");
                }
            }

            if ($i === true) {
                session('purchase_classes_operation', time() + 15);
                $this->mzSuccess('成功');
            } else
            // if ($i === 1) {
            //     $this->mzError('该班级你不需要购买');
            // } else
            if ($i === 2) {
                $this->mzError('找不到班级');
            } else if ($i === 4) {
                $this->ajaxReturn(null, "创建订单失败", 9);
            } else if ($i === 5) {
                $this->mzError('平台分成比例不存在');
            } else if ($i === 6) {
                $this->mzError('班级课程不属于机构');
            } else if ($i === 7) {
                $this->mzError('该班级课程机构不存在');
            } else if ($i === 8) {
                $this->mzError('该班级课程中包含有正在退款的课程/直播课程');
            } else if ($i === 9) {
                $this->mzError('添加分成明细错误');
            } else if ($i === 10) {
                $this->mzError('代理金额不足，请联系机构');
            } else if ($i === 12) {
                $this->ajaxReturn(null, "创建订单失败!", 9);
            }
        } else {
            $this->mzError('请勿篡改购买类型，我们会发现哦');
        }
    }

    /**
     * 处理拼团（订单生成）
     */
    protected function dealWithAssembleOrder()
    {
        $asb     = jiemi($_POST['asb']);
        $ext_asb = [];
        $time    = time();
        if ($asb) {
            if ($asb == 'asb_ep') {
                // 开团
                $event    = M('zy_course_events')->where(['event_id' => jiemi($_POST['event'])])->find();
                $ext_data = json_decode($event['ext_data'], true);
                $ltime    = $ext_data['ltime'] * 3600 + $time;
                if ($event) {
                    $data = [
                        'uid'         => $this->mid,
                        'event_id'    => $event['event_id'],
                        'eprice'      => $event['event_price'],
                        'oprice'      => $event['event_price_other'],
                        'total_count' => $ext_data['num'],
                        'join_count'  => 1,
                        'ctime'       => $time,
                        'ltime'       => $ltime > $event['end_time'] ? $event['end_time'] : $ltime,
                        'status'      => 0,
                    ];
                    $asb_id  = M('zy_assemble')->add($data);
                    $ext_asb = ['type' => 'asb_ep', 'id' => $asb_id];
                } else {
                    $this->mzError("活动信息错误");
                }
            } elseif ($asb != 'asb_one') {
                // 加团
                $asb_data = M('zy_assemble')->where(['id' => $asb, 'status' => 1])->find();
                if ($asb_data) {
                    $map = [
                        'uid'      => $this->mid,
                        'asb_id'   => $asb_data['id'],
                        'event_id' => $asb_data['event_id'],
                    ];
                    $re = M('zy_assemble_data')->where($map)->getField('id');
                    if ($re) {
                        $data = [
                            'ctime'  => $time,
                            'status' => 0,
                        ];
                        M('zy_assemble_data')->where(['id' => $re])->save($data);
                    } else {
                        $data          = $map;
                        $data['ctime'] = $time;
                        M('zy_assemble_data')->add($data);
                    }
                    $ext_asb = ['type' => 'asb_epo', 'id' => $asb];
                } else {
                    $this->mzError("活动信息错误");
                }
            } else {
                $ext_asb = ['type' => 'asb_one', 'id' => 0];
            }
        }

        return $ext_asb;
    }

    /**
     * 加入看单 （订单）
     */
    public function add_order()
    {
        $video_id  = intval($_POST['vid']);
        $vtype     = t($_POST['vtype']);
        $coupon_id = intval($_POST['coupon_id']);
        $agent_id  = intval($_POST['agent_id']);
        $coupon_id = M('coupon_user')->where(['uid' => $this->mid, 'cid' => $coupon_id])->getField('id');

        if (!$this->mid) {
            $this->mzError("请先登录");
        }
        if ($vtype == 'zy_video') {
            //取得课程
            $video = M('zy_video')->where(array(
                'id'          => $video_id,
                'is_del'      => 0,
                'is_activity' => ['in', '1,5,6,7'],
                'type'        => 1,
                'listingtime' => array('lt', time()),
            ))->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,is_charge,
            endtime,starttime,limit_discount,term")->find();
            //找不到课程
            if (!$video) {
                $this->mzError("找不到该课程");
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $video_id);
            if ($is_buy) {
                $this->mzError("您可以直接学习该课程");
            }

            //查询教师用户uid
            $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
            $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');

            //取得价格
            $prices          = getPrice($video, $this->mid, false, true);
            $prices['price'] = floatval($prices['price']);
            $mid             = $this->mid;
            $tid             = M('zy_teacher')->where('uid =' . $mid)->getField('id');
            if ($mid == intval($video['uid']) || $tid == $video['teacher_id'] || $video['is_charge'] == 1) {
                $prices['price'] = 0;
            }

            if (!$coupon_id) {
                if ($prices['price'] != 0 && $video['is_charge'] != 1) {
                    $this->mzError("该课程为收费课程");
                }
                $prices['now_price'] = $prices['price'];
            } else {
                $prices['now_price'] = 0;
            }

            $data = array(
                'uid'            => $this->mid,
                'muid'           => $teacher_uid,
                'video_id'       => $video['id'],
                'old_price'      => $prices['oriPrice'], //10
                'discount'       => $prices['oriPrice'],
                'discount_type'  => $coupon_id ? 3 : ($prices['vipPrice'] ? 5 : 6),
                'price'          => 0, //$prices['now_price']
                'coupon_id'      => $coupon_id,
                'order_album_id' => 0,
                'learn_status'   => 0,
                'ctime'          => time(),
                'order_type'     => 0,
                'is_del'         => 0,
                'pay_status'     => $prices['user_vip'] ? 8 : 3, //会员订单状态为8
                'term'           => $video['term'],
                'time_limit'     => $video['term'] ? time() + (86400 * floatval($video['term'])) : 0,
                'mhm_id'         => $video['mhm_id'] ?: 0,
                'agent_mhm_id'   => $agent_id,
            );

            $order = D('ZyOrderCourse', 'course');

            $order_id = $order->findCourseOrder($this->mid, $video['id'], 'id')['id'];

            if ($order_id) {
                $order_map = $order->_CourseOrderMap($this->mid, $video['id']);
                $id        = $order->where($order_map)->save($data);
            } else {
                $id = $order->add($data);
            }
            if ($id) {
                M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count');
                //M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count_mark');
                if ($coupon_id) {
                    M('coupon_user')->where(array('id' => $coupon_id))->save(['status' => 1]);
                }
                $this->mzSuccess("加入成功");
            } else {
                $this->mzError("加入失败");
            }
        } else if ($vtype == 'zy_live') {
            //取得直播课程
            $live_info = D('ZyVideo', 'course')->where(array(
                'id'          => $video_id,
                'is_del'      => 0,
                'is_activity' => ['in', '1,5,6,7'],
                'type'        => 2,
                'listingtime' => array('lt', time()),
                'uctime'      => array('gt', time()),
            ))->field("id,video_title,mhm_id,t_price,v_price,is_charge,teacher_id,uid,
            listingtime,uctime,term,live_type")->find();

            //找不到直播课程
            if (!$live_info) {
                $this->mzError("找不到该直播课程");
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $video_id);
            if ($is_buy) {
                $this->mzError("您可以直接学习该直播课程");
            }

            $mz_price = getPrice($live_info, $this->mid, true, true, 2);

            if (!$coupon_id) {
                if ($mz_price['price'] != 0) {
                    $this->mzError("该直播课程为收费课程");
                }
                $live_info['now_price'] = $live_info['t_price'];
            } else {
                $live_info['now_price'] = 0;
            }

            //无过期非法信息则生成状态为已支付的订单数据
            $data = array(
                'uid'            => $this->mid,
                'live_id'        => $video_id,
                'old_price'      => $mz_price['oriPrice'],
                'discount'       => $mz_price['oriPrice'],
                'discount_type'  => $coupon_id ? 3 : 5,
                'price'          => 0, //$live_info['now_price'],
                'order_album_id' => 0,
                'learn_status'   => 0,
                'ctime'          => time(),
                'is_del'         => 0,
                'pay_status'     => $mz_price['user_vip'] ? 8 : 3, //会员订单状态为8
                'term'           => $live_info['term'],
                'time_limit'     => $live_info['term'] ? time() + (86400 * floatval($live_info['term'])) : 0,
                'mhm_id'         => $live_info['mhm_id'] ?: 0,
                'coupon_id'      => $coupon_id,
                'rel_id'         => 0,
                'agent_mhm_id'   => $agent_id,
            );
            $order_id = D('ZyOrderCourse', 'course')->order_live->where(array('uid' => $this->mid, 'live_id' => $video_id))->getField('id');
            if ($order_id) {
                $id = D('ZyOrderCourse', 'course')->order_live->where(array('uid' => $this->mid, 'live_id' => $video_id))->save($data);
            } else {
                $id = D('ZyOrderCourse', 'course')->order_live->add($data);
            }
            if ($id) {
                M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count');
                //M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count_mark');

                if ($coupon_id) {
                    M('coupon_user')->where(array('id' => $coupon_id))->save(['status' => 1]);
                }
                $this->mzSuccess("加入成功");
            } else {
                $this->mzError("加入失败");
            }
        } else if ($vtype == 'zy_album') {
            $this_mid    = $this->mid;
            $album       = D('Album', 'course')->getAlbumOneInfoById($video_id, 'id,price,mhm_id,album_title');
            $album_price = getAlbumPrice($album['id'], $this->mid);

            //找不到直播课程
            if (!$album) {
                $this->mzError("找不到该套餐课程");
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyAlbum($this->mid, $video_id);
            if ($is_buy) {
                $this->mzError("您可以直接学习该套餐课程");
            }
            if (!$coupon_id) {
                if ($album_price['price'] != 0) {
                    $this->mzError("该套餐课程为收费课程");
                }
                $album['now_price'] = $album_price['price'];
            } else {
                $album['now_price'] = 0;
            }
            $oPrice = 0.00;
            foreach ($album as $key => $video) {
                $oPrice += $video['t_price'];
            }

            //无过期非法信息则生成状态为已支付的订单数据
            $data = array(
                'uid'           => $this->mid,
                'album_id'      => $video_id,
                'old_price'     => $album_price['oriPrice'],
                'discount'      => $album_price['oriPrice'],
                'discount_type' => $coupon_id ? 3 : 5,
                'price'         => 0, //$album['now_price'],
                'learn_status'  => 0,
                'ctime'         => time(),
                'is_del'        => 0,
                'pay_status'    => 3,
                'mhm_id'        => $album['mhm_id'] ?: 0,
                'coupon_id'     => $coupon_id,
                'agent_mhm_id'  => $agent_id,
            );

            $order_id = D('ZyOrderCourse', 'course')->order_album->where(array('uid' => $this->mid, 'album_id' => $video_id))->getField('id');

            if ($order_id) {
                $id = D('ZyOrderCourse', 'course')->order_album->where(array('uid' => $this->mid, 'album_id' => $video_id))->save($data);
            } else {
                $id = D('ZyOrderCourse', 'course')->order_album->add($data);
            }

            if ($id) {
                //批量添加套餐下课程订单
                $video_ids            = trim(D('Album', 'course')->getVideoId($video_id), ',');
                $v_map['id']          = array('in', array($video_ids));
                $v_map["is_del"]      = 0;
                $v_map['is_activity'] = ['in', '1,5,6,7'];
                $v_map['uctime']      = array('gt', time());
                $v_map['listingtime'] = array('lt', time());
                $album_info           = M("zy_video")->where($v_map)->field("id,uid,video_title,mhm_id,teacher_id,
                                          v_price,t_price,discount,vip_level,endtime,starttime,limit_discount,type,term")
                    ->select();

                $insert_live_value   = "";
                $insert_course_value = "";
                $time                = time();

                $pay_data = ['pay_status' => 3, 'order_album_id' => $video_id, 'rel_id' => $data['rel_id'], 'ptime' => $time, 'discount_type' => 3, 'price' => 0.00];

                foreach ($album_info as $key => $video) {
                    //如果已经购买 则销毁，已有订单则改为支付
                    if ($video['type'] == 1) {
                        $video_pay_status = D('ZyOrderCourse', 'course')->where(array('uid' => $this_mid, 'video_id' => $video['id']))->field('id,pay_status')->find();
                        if ($video_pay_status['pay_status'] == 3 || $video_pay_status['pay_status'] == 6) {
                            unset($video);
                        } else if ($video_pay_status['pay_status'] == 1 || $video_pay_status['pay_status'] == 2 || $video_pay_status['pay_status'] == 5) {
                            // || $video_pay_status['pay_status'] == 7
                            $pay_data['term']       = $video['term'];
                            $pay_data['time_limit'] = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                            D('ZyOrderCourse', 'course')->where(array('uid' => $this_mid, 'id' => $video_pay_status['id']))->save($pay_data);
                            unset($video);
                        }
                    }
                    if ($video['type'] == 2) {
                        $video_pay_status = M('zy_order_live')->where(array('uid' => $this_mid, 'live_id' => $video['id']))->field('id,pay_status')->find();

                        if ($video_pay_status['pay_status'] == 3 || $video_pay_status['pay_status'] == 6) {
                            unset($video);
                        } else if ($video_pay_status['pay_status'] == 1 || $video_pay_status['pay_status'] == 2 || $video_pay_status['pay_status'] == 5) {
                            // || $video_pay_status['pay_status'] == 7
                            $pay_data['term']       = $video['term'];
                            $pay_data['time_limit'] = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                            M('zy_order_live')->where(array('uid' => $this_mid, 'id' => $video_pay_status['id']))->save($pay_data);
                            unset($video);
                        }
                    }

                    $album_info[$key] = $video;
                }
                $album_info = array_filter($album_info);

                foreach ($album_info as $key => $video) {
                    $video['term'] = $video['term'] ?: 0;
                    $time_limit    = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                    if ($video['type'] == 2) {
                        $insert_live_value .= "('{$this_mid}','{$video['id']}','{$video['t_price']}','0.00','3','0','{$video['id']}','0','3','{$time}','{$video['mhm_id']}','{$time}','0','{$data['rel_id']}',{$video['term']},{$time_limit}),";
                    } else {
                        $insert_course_value .= "('{$this_mid}','{$video['uid']}','{$video['id']}','{$video['v_price']}','" . ($video['price']['discount'] / 10) .
                            "','3','0','{$video['id']}','0','3','{$time}','{$video['mhm_id']}','{$time}','0','{$data['rel_id']}',{$video['term']},{$time_limit}),";
                    }
                }

                if ($insert_live_value) {
                    $live_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_live (`uid`,`live_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`learn_status`,`pay_status`,`ptime`,`mhm_id`,`ctime`,`is_del`,`rel_id`,`term`,`time_limit`) VALUE " . trim($insert_live_value, ',');
                    M('zy_order_live')->execute($live_order_sql) ? true : false;
                }
                if ($insert_course_value) {
                    $course_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_course (`uid`,`muid`,`video_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`learn_status`,`pay_status`,`ptime`,`mhm_id`,`ctime`,`is_del`,`rel_id`,`term`,`time_limit`) VALUE " . trim($insert_course_value, ',');
                    M('zy_order_course')->execute($course_order_sql) ? true : false;
                }

                if ($coupon_id) {
                    M('coupon_user')->where(array('id' => $coupon_id))->save(['status' => 1]);
                }
                M('album')->where(array('id' => $video_id))->setInc('order_count');
                M('album')->where(array('id' => $video_id))->setInc('order_count_mark');

                $this->mzSuccess("加入成功");
            } else {
                $this->mzError("加入失败");
            }
        } else if ($vtype == 'zy_line_course') {
            //取得课程
            $video = M('zy_teacher_course')->where(array(
                'course_id'   => $video_id,
                'is_del'      => 0,
                'is_activity' => 1,
                'uctime'      => array('gt', time()),
            ))->find();
            //找不到课程
            if (!$video) {
                $this->mzError("找不到该课程");
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyLineCourse($this->mid, $video_id);
            if ($is_buy) {
                $this->mzError("您可以直接学习该课程");
            }

            //查询教师用户uid
            $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
            $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');
            if ($teacher_uid == $this->mid) {
                $this->mzError("该课程不需要您购买");
            }
            //取得价格
            $video['t_price'] = $video['course_price'];
            $prices           = getPrice($video, $this->mid, true, true);
            if ($prices['price'] != 0 && $video['is_charge'] != 1) {
                $this->mzError("该课程为收费课程");
            }

            //生成状态为支付的订单数据
            $order = M('zy_order_teacher');
            $data  = array(
                'uid'           => $this->mid,
                'video_id'      => $video['course_id'],
                'price'         => $prices['price'],
                'ctime'         => time(),
                'is_del'        => 0,
                'pay_status'    => 3,
                'time_limit'    => time() + 86400 * floatval($video['term']),
                'mhm_id'        => $video['mhm_id'] ?: 0, //课程机构id
                'learn_status'  => 0,
                'tid'           => $video['teacher_id'],
                'discount_type' => 5,
            );
            $map['uid']      = $this->mid;
            $map['video_id'] = $video['course_id'];
            $order_id        = $order->where($map)->getField('id');
            if ($order_id) {
                $id = $order->where($map)->save($data);
            } else {
                $id = $order->add($data);
            }
            if ($id) {
                M('zy_teacher_course')->where(array('course_id' => $video['course_id']))->setInc('course_order_count');
                M('zy_teacher_course')->where(array('course_id' => $video['course_id']))->setInc('course_order_count_mark');
                $this->mzSuccess("加入成功");
            } else {
                $this->mzError("加入失败");
            }
        } else if ($vtype == 'zy_classes') {
            $classes = D('ZyVideo', 'course')->where(array(
                'id'          => $video_id,
                'is_del'      => 0,
                'is_activity' => ['in', '1,5,6,7'],
                'type'        => 6,
                'listingtime' => array('lt', time()),
                'uctime'      => array('gt', time()),
            ))->field("id,video_title,mhm_id,t_price,v_price,is_charge,teacher_id,uid,
            listingtime,uctime,term,live_type")->find();

            //找不到直播课程
            if (!$classes) {
                $this->mzError("找不到该班级课程");
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $video_id);
            if ($is_buy) {
                $this->mzError("您可以直接学习该班级课程");
            }

            $classes_price = getClassesPrice($video_id, $this->mid);

            if (!$coupon_id) {
                if ($classes_price['price'] != 0) {
                    $this->mzError("该班级课程为收费课程");
                }
                $classes['now_price'] = $classes_price['price'];
            } else {
                $classes['now_price'] = 0;
            }
            $oPrice = 0.00;
            foreach ($classes as $key => $video) {
                $oPrice += $video['t_price'];
            }

            //无过期非法信息则生成状态为已支付的订单数据
            $data = array(
                'uid'           => $this->mid,
                'classes_id'    => $video_id,
                'old_price'     => $classes_price['oriPrice'],
                'discount'      => $classes_price['oriPrice'],
                'discount_type' => $coupon_id ? 3 : 5,
                'price'         => 0, //$album['now_price'],
                'learn_status'  => 0,
                'ctime'         => time(),
                'is_del'        => 0,
                'pay_status'    => 3,
                'term'          => $classes['term'],
                'time_limit'    => $classes['term'] ? time() + (86400 * floatval($classes['term'])) : 0,
                'mhm_id'        => $classes['mhm_id'] ?: 0,
                'coupon_id'     => $coupon_id,
                'agent_mhm_id'  => $agent_id,
            );

            $order_id = D('ZyOrderCourse', 'course')->order_classes->where(array('uid' => $this->mid, 'classes_id' => $video_id))->getField('id');

            if ($order_id) {
                $id = D('ZyOrderCourse', 'course')->order_classes->where(array('uid' => $this->mid, 'classes_id' => $video_id))->save($data);
            } else {
                $id = D('ZyOrderCourse', 'course')->order_classes->add($data);
            }
            if ($id) {
                if ($coupon_id) {
                    M('coupon_user')->where(array('id' => $coupon_id))->save(['status' => 1]);
                }
                M('zy_video')->where(array('id' => $video_id))->setInc('order_count');
                M('zy_video')->where(array('id' => $video_id))->setInc('order_count_mark');

                $this->mzSuccess("加入成功");
            } else {
                $this->mzError("加入失败");
            }
        }
    }

    /**
     * 购买课程（点播、直播、套餐）
     */
    public function payLibrary()
    {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            exit;
        }

        //使用后台提示模版
        $this->assign('isAdmin', 1);
        $check_type = t($_POST['check_type']);

        //必须要先登录才能进行操作
        $this->mid = $this->mid ?: intval($_POST['mid']);
        if (!$this->mid) {
            $this->error('请先登录再进行购买');
        }

        $vid = intval($_POST['vid']);
        if (!$vid) {
            $this->error("参数错误");
        }

        $pay_list = array('alipay', 'unionpay', 'wxpay', 'lcnpay');
        if (!in_array($_POST['pay'], $pay_list)) {
            $this->error('支付方式错误');
        }

        $money     = $_POST['money'];
        $title_arr = [
            'zy_video'       => "课程",
            'zy_album'       => "套餐",
            'zy_live'        => "直播",
            'zy_line_course' => "线下课",
            'zy_classes'     => '班级',
        ];

        $title     = $title_arr[$check_type] . ":" . t($_POST['title']);
        $coupon_id = intval($_POST['coupon_id']);
        $asb       = jiemi($_POST['asb']);
        if ($money <= 0) {
            $this->error('请选择或填写购买金额');
        }
        if ($check_type == 'zy_video') {

            $course_hour_id = t($_POST['course_hour_id']);

            $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id,course_hour_price');

            if ($course_hour_id && !$course_hour_info) {
                $this->mzError("课时不存在");
            }

            if ($course_hour_info) {
                if (bccomp($money, $course_hour_info['course_hour_price'])) {
                    $this->mzError("请勿篡改金额");
                }
            } else {
                if (!$coupon_id) {
                    $data     = D('ZyVideo', 'course')->where(array('id' => $vid))->find();
                    $mz_price = getPrice($data, $this->mid, true, true);
                    // 根据订单获取价格
                    $last_oid = session('last_order_video_' . $this->mid);
                    $oPrice   = M('zy_order_course')->where(['id' => $last_oid])->getField('price');
                    $price    = $asb ? $this->_getAsbPrice($asb, $mz_price) : $oPrice;
                    // if ($asb) {
                    //     $price = $this->_getAsbPrice($asb, $mz_price);
                    // }else{
                    //     // 砍价价格
                    //     $bgn = M('zy_course_bargain')->join('b INNER JOIN ' . C('DB_PREFIX') . "zy_course_events e ON e.event_id=b.event_id AND e.course_id={$vid} AND e.course_type=1")->where(['b.sponsor_uid'=>$this->mid,'b.remain_nums'=>0, 'b.remain_price'=>0])->find();
                    //     if (!$bgn) {
                    //         $price = $mz_price['selPrice'];
                    //     }else{
                    //         $price = $oPrice;
                    //     }
                    // }
                    if (bccomp($money, $price)) {
                        $this->mzError("请勿篡改金额");
                    }
                }
            }
        } else if ($check_type == 'zy_album') {
            $mz_price = getAlbumPrice($vid, $_POST['mid']);
            // 根据订单获取价格
            $last_oid = session('last_order_album_' . $this->mid);
            $oPrice   = M('zy_order_album')->where(['id' => $last_oid])->getField('price');
            $price    = $asb ? $this->_getAsbPrice($asb, $mz_price) : $oPrice;
            if (bccomp($money, $price)) {
                $this->mzError("请勿篡改金额");
            }
        } else if ($check_type == 'zy_live') {
            $course_hour_id = t($_POST['course_hour_id']);

            $course_hour_info = D('Live', 'live')->findLiveSectionInfo($course_hour_id, 'id,subject,course_hour_price');

            if ($course_hour_id && !$course_hour_info) {
                $this->mzError("课时不存在");
            }

            if ($course_hour_info) {
                if (bccomp($money, $course_hour_info['course_hour_price'])) {
                    $this->mzError("请勿篡改金额");
                }
            } else {
                if (!$coupon_id) {
                    $data     = D('ZyVideo', 'course')->where(array('id' => $vid))->find();
                    $mz_price = getPrice($data, $this->mid, true, true);
                    // 根据订单获取价格
                    $last_oid = session('last_order_live_' . $this->mid);
                    $oPrice   = M('zy_order_live')->where(['id' => $last_oid])->getField('price');
                    $price    = $asb ? $this->_getAsbPrice($asb, $mz_price) : $oPrice;
                    if (bccomp($money, $price)) {
                        $this->mzError("请勿篡改金额");
                    }
                }
            }
        } else if ($check_type == 'zy_line_course') {
            $data            = M('zy_teacher_course')->where(array('course_id' => $vid))->find();
            $data['t_price'] = $data['course_price'];
            $mz_price        = getPrice($data, $this->mid, true, true);
            // 根据订单获取价格
            $last_oid = session('last_order_line_course_' . $this->mid);
            $oPrice   = M('zy_order_teacher')->where(['id' => $last_oid])->getField('price');
            $price    = $asb ? $this->_getAsbPrice($asb, $mz_price) : $oPrice;
            if (bccomp($money, $price)) {
                $this->mzError("请勿篡改金额");
            }
        } else if ($check_type == 'zy_classes') {
            $course_hour_id   = t($_POST['course_hour_id']);
            $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id,course_hour_price');

            if ($course_hour_id && !$course_hour_info) {
                $this->mzError("课时不存在");
            }

            if ($course_hour_info) {
                if (bccomp($money, $course_hour_info['course_hour_price'])) {
                    $this->mzError("请勿篡改金额");
                }
            } else {
                if (!$coupon_id) {
                    $mz_price = getClassesPrice($vid, $this->mid);
                    // 根据订单获取价格
                    $last_oid = session('last_order_classes_' . $this->mid);
                    $oPrice   = M('zy_order_classes')->where(['id' => $last_oid])->getField('price');
                    $price    = $asb ? $this->_getAsbPrice($asb, $mz_price) : $oPrice;
                    if (bccomp($money, $price)) {
                        $this->mzError("请勿篡改金额");
                    }
                }
            }

        }
        $re = D('ZyRecharge', 'classroom');

        if ($_POST['pay'] == 'lcnpay') {
            //余额支付前校验余额
            $res = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $money);
            if (!$res) {
                echo json_encode(['status' => 0, 'info' => "你的余额不足，请及时充值", 'data' => $this->mid]);
                exit;
            }
        }

        $pay_pass_num = thirdpartyOrderNum();

        //测试实际记录金额
        if ($this->payConfig['tpay_switch'] && $_POST['pay'] != 'lcnpay') {
            $money = '0.01';
        }

        $id = $re->addRechange(array(
            'uid'          => $this->mid,
            'type'         => 1,
            'money'        => $money,
            'note'         => "{$this->site['site_keyword']}在线教育-购买{$title}",
            'pay_type'     => $_POST['pay'],
            'pay_pass_num' => $pay_pass_num,
        ));

        if (!$id) {
            $this->error("操作异常");
        }

        if ($_POST['pay'] == 'alipay') {
            $this->alipay(array(
                'vid'            => intval($_POST['vid']),
                'vtype'          => $check_type,
                'course_hour_id' => $course_hour_id,
                'coupon_id'      => $coupon_id ?: 0,
                'out_trade_no'   => $pay_pass_num,
                'total_fee'      => $money,
                'subject'        => "{$this->site['site_keyword']}在线教育-购买{$title}",
            ));
        } elseif ($_POST['pay'] == 'unionpay') {
            $this->unionpay(array(
                'vid'            => intval($_POST['vid']),
                'vtype'          => $check_type,
                'course_hour_id' => $course_hour_id,
                'coupon_id'      => $coupon_id ?: 0,
                'id'             => $id,
                'money'          => $money,
                'subject'        => "{$this->site['site_keyword']}在线教育-购买{$title}",
            ));
        } elseif ($_POST['pay'] == 'wxpay') {
            $wxpay_res = $this->wxpay(array(
                'vid'            => intval($_POST['vid']),
                'vtype'          => $check_type,
                'course_hour_id' => $course_hour_id,
                'coupon_id'      => $coupon_id ?: 0,
                'out_trade_no'   => $pay_pass_num,
                'total_fee'      => $money * 100, //单位：分
                'subject'        => "{$this->site['site_keyword']}在线教育-购买{$title}",
            ));

            if ($wxpay_res) {
                if ($this->is_pc) {
                    $this->assign('url', $wxpay_res);
                    $html = $this->fetch('wxpay');
                    $data = array('status' => 1, 'data' => ['html' => $html, 'pay_pass_num' => $pay_pass_num]);
                    echo json_encode($data);
                    exit;
                } else {
                    if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                        $data = array('status' => 1, 'data' => ['html' => $wxpay_res, 'pay_pass_num' => $pay_pass_num]);
                        echo json_encode($data);
                        exit;
                    } else {
                        $redirect_url = SITE_URL . "/pay/{$_POST['vst']}/" . jiami(rand(100, 999)) . "/{$pay_pass_num}.html";
                        $data         = array('status' => 1, 'data' => ['html' => $wxpay_res . "&redirect_url={$redirect_url}", 'pay_pass_num' => $pay_pass_num]);
                        echo json_encode($data);
                        exit;
                    }
                }
            } else {
                //调试模式
                if (!$this->payConfig['tpay_switch']) {
                    $wxpay_info = "微信支付异常，请稍后再试";
                } else {
                    $wxpay_info = $this->error;
                }
                $data = array('status' => 0, 'data' => $wxpay_info);
                echo json_encode($data);
                exit;
            }
        } elseif ($_POST['pay'] == 'lcnpay') {
            $res = $this->lcnpay(array(
                'vid'            => intval($_POST['vid']),
                'vtype'          => $check_type,
                'course_hour_id' => $course_hour_id,
                'coupon_id'      => $coupon_id ?: 0,
                'out_trade_no'   => $pay_pass_num,
                'total_fee'      => $money,
                'subject'        => $title,
            ));
            echo json_encode($res);exit;
        }
    }

    /**
     * @name 根据购买情况获取拼团价格
     * @param  $[asb]       [asb_one:单独购买; asb_ep:开团购买; [(1-9)+]:加入拼团购买;]
     * @param  $[old_price] [getPrice获取的价格]
     * @packages protected
     */
    private function _getAsbPrice($asb = null, $mz_price)
    {
        if ($asb) {
            if ($asb == 'asb_ep') {
                $price = $mz_price['eprice'];
            } elseif ($asb != 'asb_one') {
                $price = $mz_price['eoPrice'];
            } else {
                $price = $mz_price['selPrice'];
            }
        } else {
            $price = $mz_price['price'];
        }
        return $price;
    }

    /**
     * 购买考试
     */
    public function payLibraryExams()
    {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            exit;
        }

        //使用后台提示模版
        $check_type = 'exams';

        //必须要先登录才能进行操作
        $this->mid = $this->mid ?: intval($_POST['mid']);
        if (!$this->mid) {
            $this->error('请先登录再进行购买');
        }

        $paper_id = intval($_POST['paper_id']);
        if (!$paper_id) {
            $this->error("参数错误");
        }

        $pay_list = array('alipay', 'unionpay', 'wxpay', 'lcnpay');
        if (!in_array($_POST['pay'], $pay_list)) {
            $this->error('支付方式错误');
        }

        $money = $_POST['money'];
        if ($money <= 0) {
            $this->error('请选择或填写购买金额');
        }

        $data = D('ExamsPaper', 'exams')->where(array('exams_paper_id' => $paper_id))->find();
        //价格
        if (bccomp($money, $data['price'])) {
            $this->mzError("请勿篡改金额");
        }

        $re = D('ZyRecharge', 'classroom');
        if ($_POST['pay'] == 'lcnpay') {
            //余额支付前校验余额
            $res = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $money);
            if (!$res) {
                echo json_encode(['status' => 0, 'info' => "你的余额不足，请及时充值", 'data' => $this->mid]);
                exit;
            }
        }

        //判断是否加入订单
        $order  = M('exams_paper_order');
        $is_buy = $order->where(['uid' => $this->mid, 'paper_id' => $paper_id])->getField('pay_status');
        if ($is_buy == 3) {
            if ($_POST['pay'] == 'alipay') {
                $this->error("您可以直接学习该考试");
            } else {
                $this->mzError("您可以直接学习该考试");
            }
        }

        $pay_pass_num = thirdpartyOrderNum();

        //测试实际记录金额
        if ($this->payConfig['tpay_switch'] && $_POST['pay'] != 'lcnpay') {
            $money = '0.01';
        }

        //生成状态为未支付的订单数据
        $data_order = array(
            'uid'        => $this->mid,
            'paper_id'   => $paper_id,
            'ctime'      => time(),
            'is_del'     => 0,
            'pay_status' => 1,
            'mhm_id'     => $data['mhm_id'] ?: 0,
            'pay_type'   => $_POST['pay'],
            'pay_price'  => $data['price'],
        );
        $map      = ['uid' => $this->mid, 'paper_id' => $paper_id];
        $order_id = $order->where($map)->getField('id');
        if ($order_id) {
            $id = $order->where($map)->save($data_order);
        } else {
            $id = $order->add($data_order);
        }
        if (!$id) {
            $this->error("操作异常");
        }

        $title = "考试:" . $data['exams_paper_title'];
        $id    = $re->addRechange(array(
            'uid'          => $this->mid,
            'type'         => 1,
            'money'        => $money,
            'note'         => "{$this->site['site_keyword']}在线教育-购买{$title}",
            'pay_type'     => $_POST['pay'],
            'pay_pass_num' => $pay_pass_num,
        ));
        if (!$id) {
            $this->error("操作异常");
        }

        if ($_POST['pay'] == 'alipay') {
            $this->alipay(array(
                'vid'            => $paper_id,
                'vtype'          => $check_type,
                'course_hour_id' => 0,
                'coupon_id'      => 0,
                'out_trade_no'   => $pay_pass_num,
                'total_fee'      => $money,
                'subject'        => "{$this->site['site_keyword']}在线教育-购买{$title}",
            ));
        } elseif ($_POST['pay'] == 'unionpay') {
            $this->unionpay(array(
                'vid'            => $paper_id,
                'vtype'          => $check_type,
                'course_hour_id' => 0,
                'coupon_id'      => 0,
                'id'             => $id,
                'money'          => $money,
                'subject'        => "{$this->site['site_keyword']}在线教育-购买{$title}",
            ));
        } elseif ($_POST['pay'] == 'wxpay') {
            $wxpay_res = $this->wxpay(array(
                'vid'            => $paper_id,
                'vtype'          => $check_type,
                'course_hour_id' => 0,
                'coupon_id'      => 0,
                'out_trade_no'   => $pay_pass_num,
                'total_fee'      => $money * 100, //单位：分
                'subject'        => "{$this->site['site_keyword']}在线教育-购买{$title}",
            ));

            if ($wxpay_res) {
                if ($this->is_pc) {
                    $this->assign('url', $wxpay_res);
                    $html = $this->fetch('wxpay');
                    $data = array('status' => 1, 'data' => ['html' => $html, 'pay_pass_num' => $pay_pass_num]);
                    echo json_encode($data);
                    exit;
                } else {
                    if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                        $data = array('status' => 1, 'data' => ['html' => $wxpay_res, 'pay_pass_num' => $pay_pass_num]);
                        echo json_encode($data);
                        exit;
                    } else {
                        $redirect_url = SITE_URL . "/pay/{$_POST['vst']}/" . jiami(rand(100, 999)) . "/{$pay_pass_num}.html";
                        $data         = array('status' => 1, 'data' => ['html' => $wxpay_res . "&redirect_url={$redirect_url}", 'pay_pass_num' => $pay_pass_num]);
                        echo json_encode($data);
                        exit;
                    }
                }
            } else {
                //调试模式
                if (!$this->payConfig['tpay_switch']) {
                    $wxpay_info = "微信支付异常，请稍后再试";
                } else {
                    $wxpay_info = $this->error;
                }
                $data = array('status' => 0, 'data' => $wxpay_info);
                echo json_encode($data);
                exit;
            }
        } elseif ($_POST['pay'] == 'lcnpay') {
            $res = $this->lcnpay(array(
                'vid'            => $paper_id,
                'vtype'          => $check_type,
                'course_hour_id' => 0,
                'coupon_id'      => 0,
                'out_trade_no'   => $pay_pass_num,
                'total_fee'      => $money,
                'subject'        => $title,
            ));
            echo json_encode($res);exit;
        }
    }

    /**
     * @name 阿里支付
     * @packages protected
     */
    protected function alipay($args)
    {
        $args_array      = ['vid' => $args['vid'], 'vtype' => $args['vtype'], 'coupon_id' => $args['coupon_id'], 'course_hour_id' => $args['course_hour_id']];
        $passback_params = urlencode(jiami(json_encode($args_array)));

        $notify_url = SITE_URL . '/alipay_alinu.html'; //异步地址
        $return_url = SITE_URL . "/alipay_aliru/$passback_params.html"; //同步地址

        if ($this->is_pc) {

            //设置支付的Data信息
            $bizcontent = array(
                "body"            => $args['subject'], //订单描述,
                "subject"         => $args['subject'], //订单名称
                "out_trade_no"    => $args['out_trade_no'], //商户网站订单系统中唯一订单号，必填
                "total_amount"    => "{$args['total_fee']}", //(string)$args['total_fee'],//付款金额 新版
                "product_code"    => 'FAST_INSTANT_TRADE_PAY', //销售产品码，与支付宝签约的产品码名称。 注：目前仅支持FAST_INSTANT_TRADE_PAY
                'passback_params' => $passback_params,
            );
            $alipay_type = 'pc';
        } elseif ($this->is_wap) {
            //设置支付的Data信息
            $bizcontent = array(
                "body"            => $args['subject'], //订单描述,
                "subject"         => $args['subject'], //订单名称
                "out_trade_no"    => $args['out_trade_no'], //商户网站订单系统中唯一订单号，必填
                "total_amount"    => "{$args['total_fee']}", //(string)$args['total_fee'],//付款金额 新版
                "product_code"    => 'QUICK_WAP_WAY', //销售产品码，与支付宝签约的产品码名称。 注：目前仅支持QUICK_WAP_WAY
                'passback_params' => $passback_params,
            );
            $alipay_type = 'wap';
        }

        $response = model('AliPay')->aliPayArouse($bizcontent, $alipay_type, $notify_url, $return_url);

        echo $response;
        exit;
    }

    /**
     * @name 阿里支付回调 服务器异步通知页面路径
     * @packages public
     */
    public function alinu()
    {
        //获取阿里回调到服务器异步的参数
        $response = model('AliPay')->aliNotify();
        file_put_contents(LOG_PATH . 'alipayre_success_video.txt', json_encode($response));

        //商户订单号
        $out_trade_no = t($response['out_trade_no']);
        //支付宝交易号
        $trade_no = $response['trade_no'];
        //交易状态
        $trade_status = $response['trade_status'];

        //自定义数据
        $passback_params = json_decode(jiemi(urldecode($response['passback_params'])), true);
        $vid             = intval($passback_params['vid']);
        $vtype           = $passback_params['vtype'];
        $coupon_id       = $passback_params['coupon_id'];
        $course_hour_id  = $passback_params['course_hour_id'];

        $re = D('ZyRecharge', 'classroom');
        if ($trade_status == 'TRADE_SUCCESS' || $trade_status == 'TRADE_FINISHED') {
            $result = $re->setThirdPartyNormalPaySuccess($out_trade_no, $trade_no);

            if ($result) {
                $this_uid = $re->where('pay_pass_num = ' . $out_trade_no)->getField('uid');
                //查询订单支付类型
                if ($vtype == 'zy_video') {
                    $pay_status = M('zy_order_course')->where(array('uid' => $this_uid, 'video_id' => $vid, 'pay_status' => ['neq', 7], 'course_hour_id' => $course_hour_id))->getField('pay_status');
                } elseif ($vtype == 'zy_album') {
                    $pay_status = M('zy_order_album')->where(array('uid' => $this_uid, 'album_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
                } elseif ($vtype == 'zy_live') {
                    $pay_status = M('zy_order_live')->where(array('uid' => $this_uid, 'live_id' => $vid, 'pay_status' => ['neq', 7], 'course_hour_id' => $course_hour_id))->getField('pay_status');
                } elseif ($vtype == 'zy_line_course') {
                    $pay_status = M('zy_order_teacher')->where(array('uid' => $this_uid, 'video_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
                } elseif ($vtype == 'exams') {
                    $pay_status = M('exams_paper_order')->where(array('uid' => $this_uid, 'paper_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
                } elseif ($vtype == 'zy_classes') {
                    $pay_status = M('zy_order_classes')->where(array('uid' => $this_uid, 'order_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
                }

                if ($pay_status == 3) {
                    if ($coupon_id) {
                        M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                    }
                    echo 'success';
                } else {
                    $order_info = D('ZyService', 'classroom')->buyOperating($vid, $out_trade_no, $vtype, $course_hour_id);
                    if ($order_info == 1) {
                        if ($coupon_id) {
                            M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                        }
                        echo 'success';
                    } else {
                        echo 'fail';
                    }
                }
            } else {
                echo 'fail';
            }
        }
        exit;
    }

    /**
     * @name 阿里支付回调 页面跳转同步通知页面路径
     * @packages public
     */
    public function aliru()
    {
        //支付宝同步通知不返回自定义参数 遂自己传参且只用此参数做回调查询通知 勿用此参数做任何逻辑处理
        $passback_params = json_decode(jiemi(urldecode($_GET['passback_params'])), true);

        $vid            = intval($passback_params['vid']);
        $vtype          = $passback_params['vtype'];
        $course_hour_id = $passback_params['course_hour_id'];

        if ($vtype == 'zy_video') {
            $this->assign('jumpUrl', U('course/Video/view', array('id' => $vid)));
        } elseif ($vtype == 'zy_album') {
            $this->assign('jumpUrl', U('course/Album/view', array('id' => $vid)));
        } elseif ($vtype == 'zy_live') {
            $this->assign('jumpUrl', U('live/Index/view', array('id' => $vid)));
        } elseif ($vtype == 'zy_line_course') {
            $this->assign('jumpUrl', U('course/LineClass/view', array('id' => $vid)));
        } elseif ($vtype == 'exams') {
            //获取考试所属模块
            $exams_module_id = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $vid])->getField('exams_module_id');
            $url             = U('exams/Index/paper', ['c' => 0, 'module_id' => $exams_module_id]);
            $this->assign('jumpUrl', $url);
        }

        //查询订单支付类型
        if ($vtype == 'zy_video') {
            $pay_status = M('zy_order_course')->where(array('uid' => intval($this->mid), 'video_id' => $vid, 'pay_status' => ['neq', 7], 'course_hour_id' => $course_hour_id))->getField('pay_status');
        } elseif ($vtype == 'zy_album') {
            $pay_status = M('zy_order_album')->where(array('uid' => intval($this->mid), 'album_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
        } elseif ($vtype == 'zy_live') {
            $pay_status = M('zy_order_live')->where(array('uid' => intval($this->mid), 'live_id' => $vid, 'pay_status' => ['neq', 7], 'course_hour_id' => $course_hour_id))->getField('pay_status');
        } elseif ($vtype == 'zy_line_course') {
            $pay_status = M('zy_order_teacher')->where(array('uid' => intval($this->mid), 'video_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
        } elseif ($vtype == 'exams') {
            $pay_status = M('exams_paper_order')->where(array('uid' => intval($this->mid), 'paper_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
        } elseif ($vtype == 'zy_classes') {
            $pay_status = M('zy_order_classes')->where(array('uid' => intval($this->mid), 'classes_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
        }

        if (in_array($pay_status, [3, 9])) {
            $this->success('购买成功');
        } else {
            $this->error('购买失败');
        }
    }

    public function tradeRefundAndQuery()
    {
        if ($_GET['sync_id'] != 9) {
            exit('in_link');
        }

        $trade_no = $_GET['tno'];
        if ($_GET['type'] == 'alipay') {
            $bizcontent['refund_amount'] = $_GET['m'];
            $bizcontent['trade_no']      = $trade_no;
            $result                      = model('AliPay')->aliPayArouse($bizcontent, 'refund');
            dump($result);
            $_bizcontent['trade_no']       = $trade_no;
            $_bizcontent['out_request_no'] = $trade_no;
            $_refund                       = model('AliPay')->aliPayArouse($_bizcontent, '_refund');
            dump($_refund);
        } elseif ($_GET['type'] == 'wxpay') {
            $htime = time();
            $from  = $_GET['from'];
            //设置支付的Data信息
            $refund = [
                'refund_amount'  => $_GET['m'] * 100,
                "transaction_id" => "{$trade_no}",
                // "out_trade_no"  => "{$recharge_info['pay_pass_num']}",
                "out_refund_no"  => $htime,
            ];
            if (!$refund['transaction_id']) {
                unset($refund['transaction_id']);
            }
            if (!$refund['out_trade_no']) {
                unset($refund['out_trade_no']);
            }
            dump($refund);
            dump($from);
            $response = model('WxPay')->wxRefund($refund, $from);
            dump($response);exit;
        }
    }

    /**
     * @name 微信支付
     * @packages protected
     */
    protected function wxpay($args)
    {
        if ($args) {
            $notifyUrl = SITE_URL . '/wxpay_sunu.html';
            if ($this->is_pc) {
                $from = 'pc';
            } else {
                if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                    $from = 'jsapi';
                } else {
                    $from = 'wap';
                }
            }
            $args_array = ['vid' => $args['vid'], 'vtype' => $args['vtype'], 'coupon_id' => $args['coupon_id'], 'course_hour_id' => $args['course_hour_id']];
            $attr       = urlencode(jiami(json_encode($args_array)));

            $attributes = [
                'body'         => isset($args['subject']) ? $args['subject'] : "{$this->site['site_keyword']}-购买",
                'out_trade_no' => "{$args['out_trade_no']}",
                'total_fee'    => "{$args['total_fee']}",
                'attach'       => $attr, //自定义参数 仅服务端异步可以接收9
            ];

            $wxPay = model('WxPay')->wxPayArouse($attributes, $from, $notifyUrl);

            if ($wxPay['return_code'] === 'FAIL') {
                $this->error = $wxPay['return_msg'];
                return false;
            }

            if ($this->is_pc && $wxPay['code_url']) {
                if ($wxPay['code_url']) {
                    return $wxPay['code_url'];
                }
            } elseif ($this->is_wap) {
                if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                    return $wxPay;
                } else {
                    return $wxPay['mweb_url'];
                }
            }
        }
        exit;
    }

    /**
     * @name 微信app支付回调
     */
    public function appWxpaySuccess()
    {
        //获取微信回调到服务器异步的参数
        $response = model('WxPay')->appWxNotify();
        file_put_contents(LOG_PATH . 'wxpayre_success_app_video.txt', json_encode($response));

        if ($response["return_code"] == "SUCCESS" && $response["result_code"] == "SUCCESS") {
            $out_trade_no = $response['out_trade_no'];
            $trade_no     = $response['transaction_id'];
            $note_wxpay   = $response['attach'];

            $re     = D('ZyRecharge', 'classroom');
            $result = $re->setThirdPartyNormalPaySuccess($out_trade_no, $trade_no, $note_wxpay);

            if ($result) {
                //查询订单支付类型
                $attach = json_decode(jiemi(urldecode($note_wxpay)), true);

                $this_uid = $re->where("pay_pass_num = '$out_trade_no'")->getField('uid');

                $vid            = $attach['vid'];
                $vtype          = $attach['vtype'];
                $coupon_id      = $attach['coupon_id'];
                $course_hour_id = $attach['course_hour_id'];

                //查询订单支付类型
                if ($vtype == 'zy_video') {
                    $pay_status = M('zy_order_course')->where(array('uid' => $this_uid, 'video_id' => $vid, 'course_hour_id' => $course_hour_id))->getField('pay_status');
                } elseif ($vtype == 'zy_album') {
                    $pay_status = M('zy_order_album')->where(array('uid' => $this_uid, 'album_id' => $vid))->getField('pay_status');
                } elseif ($vtype == 'zy_live') {
                    $pay_status = M('zy_order_live')->where(array('uid' => $this_uid, 'live_id' => $vid, 'course_hour_id' => $course_hour_id))->getField('pay_status');
                } elseif ($vtype == 'zy_line_course') {
                    $pay_status = M('zy_order_teacher')->where(array('uid' => $this_uid, 'video_id' => $vid))->getField('pay_status');
                } elseif ($vtype == 'exams') {
                    $pay_status = M('exams_paper_order')->where(array('uid' => $this_uid, 'paper_id' => $vid))->getField('pay_status');
                } elseif ($vtype == 'zy_classes') {
                    $pay_status = M('zy_order_classes')->where(array('uid' => $this_uid, 'classes_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
                }

                if ($pay_status == 3) {
                    if ($coupon_id) {
                        M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                    }
                    echo 'success';
                } else {
                    $order_info = D('ZyService', 'classroom')->buyOperating($vid, $out_trade_no, $vtype, $course_hour_id);
                    if ($order_info == 1) {
                        if ($coupon_id) {
                            M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                        }
                        echo 'success';
                    } else {
                        echo 'fail';
                    }
                }
            } else {
                echo 'fail';
            }
            exit;
        }

    }

    /**
     * @name 微信回调-异步
     */
    public function wxpaySuccess()
    {
        //获取微信回调到服务器异步的参数
        $response = model('WxPay')->wxNotify();
        file_put_contents(LOG_PATH . 'wxpayre_success_video.txt', json_encode($response));
        //$response = json_decode(file_get_contents(LOG_PATH.'wxpayre_success_video.txt'),true);

        if ($response["return_code"] == "SUCCESS" && $response["result_code"] == "SUCCESS") {
            $out_trade_no = $response['out_trade_no'];
            $trade_no     = $response['transaction_id'];
            $note_wxpay   = $response['attach'];

            $re     = D('ZyRecharge', 'classroom');
            $result = $re->setThirdPartyNormalPaySuccess($out_trade_no, $trade_no, $note_wxpay);

            if ($result) {
                //查询订单支付类型
                $attach = json_decode(jiemi(urldecode($note_wxpay)), true);

                $this_uid = $re->where("pay_pass_num = '$out_trade_no'")->getField('uid');

                $vid            = $attach['vid'];
                $vtype          = $attach['vtype'];
                $coupon_id      = $attach['coupon_id'];
                $course_hour_id = $attach['course_hour_id'];

                //查询订单支付类型
                if ($vtype == 'zy_video') {
                    $pay_status = M('zy_order_course')->where(array('uid' => $this_uid, 'video_id' => $vid, 'course_hour_id' => $course_hour_id))->getField('pay_status');
                } elseif ($vtype == 'zy_album') {
                    $pay_status = M('zy_order_album')->where(array('uid' => $this_uid, 'album_id' => $vid))->getField('pay_status');
                } elseif ($vtype == 'zy_live') {
                    $pay_status = M('zy_order_live')->where(array('uid' => $this_uid, 'live_id' => $vid, 'course_hour_id' => $course_hour_id))->getField('pay_status');
                } elseif ($vtype == 'zy_line_course') {
                    $pay_status = M('zy_order_teacher')->where(array('uid' => $this_uid, 'video_id' => $vid))->getField('pay_status');
                } elseif ($vtype == 'exams') {
                    $pay_status = M('exams_paper_order')->where(array('uid' => $this_uid, 'paper_id' => $vid))->getField('pay_status');
                } elseif ($vtype == 'zy_classes') {
                    $pay_status = M('zy_order_classes')->where(array('uid' => intval($this_uid), 'classes_id' => $vid, 'pay_status' => ['neq', 7]))->getField('pay_status');
                }

                if ($pay_status == 3) {
                    if ($coupon_id) {
                        M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                    }
                    echo 'success';
                } else {
                    $order_info = D('ZyService', 'classroom')->buyOperating($vid, $out_trade_no, $vtype, $course_hour_id);
                    if ($order_info == 1) {
                        if ($coupon_id) {
                            M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                        }
                        echo 'success';
                    } else {
                        echo 'fail';
                    }
                }
            } else {
                echo 'fail';
            }
            exit;
        }

    }

    /**
     * @name 微信查询支付状态
     */
    public function getPayStatus()
    {
        $pay_pass_num = $_POST['pay_pass_num'];
        $data         = M('zy_recharge')->where(['pay_pass_num' => $pay_pass_num])->find();

        if ($data['status'] == 1) {
            $attach         = json_decode(jiemi(urldecode($data['note_wxpay'])), true);
            $coupon_id      = $attach['coupon_id'];
            $this_uid       = $data['uid'];
            $course_hour_id = $attach['course_hour_id'];

            if ($attach['vtype'] == 'zy_video') {
                $pay_status = M('zy_order_course')->where(array('uid' => $this_uid, 'video_id' => intval($attach['vid']), 'course_hour_id' => $course_hour_id))->getField('pay_status');
            } elseif ($attach['vtype'] == 'zy_album') {
                $pay_status = M('zy_order_album')->where(array('uid' => $this_uid, 'album_id' => intval($attach['vid'])))->getField('pay_status');
            } elseif ($attach['vtype'] == 'zy_live') {
                $pay_status = M('zy_order_live')->where(array('uid' => $this_uid, 'live_id' => intval($attach['vid']), 'course_hour_id' => $course_hour_id))->getField('pay_status');
            } elseif ($attach['vtype'] == 'zy_line_course') {
                $pay_status = M('zy_order_teacher')->where(array('uid' => $this_uid, 'video_id' => intval($attach['vid'])))->getField('pay_status');
            } elseif ($vtype == 'exams') {
                $pay_status = M('exams_paper_order')->where(array('uid' => $this_uid, 'paper_id' => intval($attach['vid'])))->getField('pay_status');
            } elseif ($vtype == 'zy_classes') {
                $pay_status = M('zy_order_classes')->where(array('uid' => $this_uid, 'classes_id' => intval($attach['vid']), 'pay_status' => ['neq', 7]))->getField('pay_status');
            }

            if (in_array($pay_status, [3, 9])) {
                $info = '购买成功';
            } else {
                $order_info = D('ZyService', 'classroom')->buyOperating(intval($attach['vid']), $pay_pass_num, $attach['vtype'], $attach['course_hour_id']);
                if ($order_info == 1) {
                    if ($coupon_id) {
                        M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                    }
                    $info = '购买成功';
                } else {
                    $info = '购买失败';
                }
            }
            $vid   = intval($attach['vid']);
            $vtype = $attach['vtype'];
            if ($vtype == 'zy_video') {
                $url = U('course/Video/view', array('id' => $vid));
            } elseif ($vtype == 'zy_album') {
                $url = U('course/Album/view', array('id' => $vid));
            } elseif ($vtype == 'zy_live') {
                $url = U('live/Index/view', array('id' => $vid));
            } elseif ($vtype == 'zy_line_course') {
                $url = U('course/LineClass/view', array('id' => $vid));
            } elseif ($vtype == 'exams') {
                //获取考试所属模块
                $exams_module_id = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $vid])->getField('exams_module_id');
                $url             = U('exams/Index/paper', ['c' => 0, 'module_id' => $exams_module_id]);
            } elseif ($vtype == 'zy_classes') {
                $url = U('course/Classes/view', array('id' => $vid));
            }

            echo json_encode(['status' => 1, 'info' => $info, 'data' => $url]);exit;
        } else {
            echo json_encode(['status' => 0]);exit;
        }
    }

    /**
     * 微信小程序支付回调
     */
    public function xcxWxpaySuccess()
    {
        // 微信公众平台推送过来的post数据
        $xml = $GLOBALS['HTTP_RAW_POST_DATA'];
        // 获取数据
        $data = model('WxMiniProgram')->xmlToArray($xml);
        // 保存微信服务器返回的签名sign
        $data_sign = $data['sign'];
        // sign不参与签名算法
        unset($data['sign']);
        $sign = model('WxMiniProgram')->getSign($data);
        // 判断签名是否正确  判断支付状态
        if (($sign === $data_sign) && ($data['return_code'] == 'SUCCESS') && ($data['result_code'] == 'SUCCESS')) {
            $result = $data;
            //获取服务器返回的数据
            $out_trade_no   = $data['out_trade_no']; // 订单单号
            $transaction_id = $data['transaction_id']; // 微信支付流水号
            $attach         = json_decode(jiemi($data['attach']), true); // 课程id,课时id
            // 修改购买记录状态
            $rec = D('ZyRecharge', 'classroom')->setPaySuccess($out_trade_no, $transaction_id, 1);
            // 更改订单状态
            $ser = D('ZyService', 'classroom')->buyOperating($attach['vid'], $out_trade_no, 'zy_video', $attach['sid']);
        } else {
            $result = false;
        }
        // 返回状态给微信服务器
        if ($result) {
            $str = '<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>';
        } else {
            $str = '<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[签名失败]]></return_msg></xml>';
        }
        echo $str;
        return $result;
    }

    protected function lcnpay($args)
    {
        $re           = D('ZyRecharge', 'classroom');
        $out_trade_no = $args['out_trade_no'];
        $result       = $re->setThirdPartyNormalPaySuccess($out_trade_no, 0);

        if ($args['vtype'] == 'zy_video') {
            $uri = U('course/Video/view', array('id' => $args['vid']));
        } elseif ($args['vtype'] == 'zy_album') {
            $uri = U('course/Album/view', array('id' => $args['vid']));
        } elseif ($args['vtype'] == 'zy_live') {
            $uri = U('live/Index/view', array('id' => $args['vid']));
        } elseif ($args['vtype'] == 'zy_line_course') {
            $uri = U('course/LineClass/view', array('id' => $args['vid']));
        } elseif ($args['vtype'] == 'exams') {
            //获取考试所属模块
            $exams_module_id = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $args['vid']])->getField('exams_module_id');
            $uri             = U('exams/Index/paper', ['c' => 0, 'module_id' => $exams_module_id]);
        } elseif ($args['vtype'] == 'zy_classes') {
            $uri = U('course/Classes/view', array('id' => $args['vid']));
        }

        if ($result) {
            $this_uid = $re->where("pay_pass_num = '$out_trade_no'")->getField('uid');

            if (!D('ZyLearnc', 'classroom')->consume($this_uid, $args['total_fee'])) {
                return ['status' => 0, 'info' => "余额扣除失败", 'data' => $uri]; //余额扣除失败，可能原因是余额不足
            }

            //自定义数据
            $vid            = intval($args['vid']);
            $vtype          = $args['vtype'];
            $coupon_id      = $args['coupon_id'];
            $course_hour_id = intval($args['course_hour_id']);

            //查询订单支付类型
            if ($vtype == 'zy_video') {
                $order = D('ZyOrderCourse', 'course');

                $pay_map = $order->_CourseOrderMap(intval($this_uid), $vid, $args['course_hour_id']);

                $status_info = $order->where($pay_map)->field('id,pay_status')->find();

                $relType = "zy_order_course";
            } elseif ($vtype == 'zy_album') {
                $status_info = M('zy_order_album')->where(array('uid' => $this_uid, 'album_id' => $vid))->field('id,pay_status')->find();
                $relType     = "zy_order_album";
            } elseif ($vtype == 'zy_live') {
                $order = D('ZyOrderCourse', 'course');

                $pay_map = $order->_LiveOrderMap(intval($this_uid), $vid, $args['course_hour_id']);

                $status_info = $order->order_live->where($pay_map)->field('id,pay_status')->find();

                $relType = "zy_order_live";
            } elseif ($vtype == 'zy_line_course') {
                $status_info = M('zy_order_teacher')->where(array('uid' => $this_uid, 'video_id' => $vid))->field('id,pay_status')->find();
                $relType     = "zy_order_teacher";
            } elseif ($vtype == 'exams') {
                $status_info = M('exams_paper_order')->where(array('uid' => $this_uid, 'paper_id' => $vid))->field('id,pay_status')->find();
                $relType     = "exams_paper_order";
            } elseif ($vtype == 'zy_classes') {
                $status_info = M('zy_order_classes')->where(array('uid' => $this_uid, 'classes_id' => $vid, 'course_hour_id' => $course_hour_id))->field('id,pay_status')->find();
                $relType     = "zy_order_classes";
            }

            D('ZyLearnc', 'classroom')->addFlow($this_uid, 0, $args['total_fee'], "购买{$args['subject']}", $status_info['id'], $relType);

            if (in_array($status_info['pay_status'], [3, 9])) {
                if ($coupon_id) {
                    M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                }
                return ['status' => 1, 'info' => "购买成功", 'data' => $uri];
            } else {
                $order_info = D('ZyService', 'classroom')->buyOperating($vid, $out_trade_no, $vtype, $course_hour_id);

                if ($order_info == 1) {
                    if ($coupon_id) {
                        M('coupon_user')->where(['id' => $coupon_id])->setField('status', 1);
                    }
                    return ['status' => 1, 'info' => "购买成功", 'data' => $uri];
                } else {
                    return ['status' => 0, 'info' => "购买失败", 'data' => $uri];
                }
            }
        } else {
            return ['status' => 0, 'info' => "余额支付异常", 'data' => $uri];
        }
    }

    /**
     * @name 银联支付
     * @packages protected
     */
    protected function unionpay($args)
    {
        include SITE_PATH . '/api/pay/unionpay/quickpay_service.php';
        $param['transType']     = quickpay_conf::CONSUME; //交易类型，CONSUME or PRE_AUTH
        $param['commodityName'] = $args['subject'];
        $param['orderAmount']   = $args['money'] * 100; //交易金额
        $param['orderNumber']   = $args['id'] + 10000000; //订单号，必须唯一
        $param['orderTime']     = date('YmdHis'); //交易时间, YYYYmmhhddHHMMSS
        $param['orderCurrency'] = quickpay_conf::CURRENCY_CNY; //交易币种，CURRENCY_CNY=>人民币
        $param['customerIp']    = get_client_ip(); //客户端的IP地址
        //$param['frontEndUrl']   = SITE_URL.'/course/Pay/unionru';    //前台回调URL
        //$param['backEndUrl']    = SITE_URL.'/course/Pay/unionnu';    //后台回调URL
        $param['frontEndUrl'] = U('course/Pay/unionru'); //前台回调URL
        $param['backEndUrl']  = U('course/Pay/unionnu'); //后台回调URL
        //print_r($param);exit;
        $pay_service = new quickpay_service($param, quickpay_conf::FRONT_PAY);
        $html        = $pay_service->create_html();
        header("Content-Type: text/html; charset=" . quickpay_conf::$pay_params['charset']);
        echo $html; //自动post表单
    }

    /**
     * @name 银联支付回调
     * @packages public
     */
    public function unionru()
    {
        include SITE_PATH . '/api/pay/unionpay/quickpay_service.php';
        $this->assign('isAdmin', 1);
        $this->assign('jumpUrl', U('course/User/recharge'));
        try {
            $response = new quickpay_service($_POST, quickpay_conf::RESPONSE);
            if ($response->get('respCode') != quickpay_service::RESP_SUCCESS) {
                $err = sprintf("Error: %d => %s", $response->get('respCode'), $response->get('respMsg'));
                throw new Exception($err);
            }
            $arr_ret = $response->get_args();
            $id      = $arr_ret['orderNumber'] - 10000000;
            $qid     = $arr_ret['qid'];
            $re      = D('ZyRecharge', 'classroom');
            $result  = $re->setSuccess($id, $qid);
            if ($result) {
                $this->success('充值成功！');
            } else {
                $this->error('充值失败！');
            }
        } catch (Exception $exp) {
            $this->error('操作异常！');
            //$str .= var_export($exp, true);
            //die("error happend: " . $str);
        }
    }
}
