<?php
namespace App\live\Lib\Service;

use Eduline\Service;

/**
 * 直播接口
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class LiveService extends Service
{
    protected $mod      = ''; //当前操作的模型
    protected $error    = ''; //错误信息
    protected $coupon   = []; //当前优惠券信息
    private $order_list = array(
        'default'      => 'id DESC',
        'saledesc'     => 'video_order_count DESC', //订单量递减
        'saleasc'      => 'video_order_count ASC', //订单量递增
        'scoredesc'    => 'video_score DESC',
        'scoreasc'     => 'video_score ASC',
        't_price'      => 't_price ASC',
        't_price_down' => 't_price DESC',
        'new'          => 'ctime desc',
    );
    /**
     * 初始化模型
     */
    public function _initialize()
    {
        $this->mod      = D('Live','live');
        $this->mod->mid = $this->mid;
    }

    /**
     * @name 获取直播课程列表
     */
    public function getLiveList()
    {
        $map = [];
        if ($this->cate_id > 0) {
            if (is_array($this->cate_id)) {
                $video_category = implode(',', intval($this->cate_id));
            } else {
                $video_category = intval($this->cate_id);
            }
            $map['fullcategorypath'] = ['like', "%,$video_category,%"];
        }

        $this->school_id && $map['mhm_id']    = intval($this->school_id); //机构ID
        $this->is_free && $map['is_charge']   = intval($this->is_free); //是否免费 1:是 0:否
        $this->keyword && $map['video_title'] = array('like', '%' . h($this->keyword) . '%');
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $map['_string']= '(id IN (select vid from ' . C('DB_PREFIX') . 'zy_video_mount where vid > 0 and mhm_id = ' . $this->mhm_id . ') OR mhm_id = ' . $this->mhm_id . ')';
        }

        // 如果设置了讲师ID
        if ($this->teacher_id) {

            // $live_ids = $this->mod->where(array('teacher_id' => $this->teacher_id))->field('id')->select();

            // if ($live_ids) {
            //     $live_ids = array_unique(getSubByKey($live_ids, 'id'));
            // }
            // $lids = $live_ids;
            // 正在直播
            if ($this->status == 'living') {
                $ids  = explode(',', $this->mod->getNowLive(true));
                $lids = array_intersect($live_ids, $ids);
            }
            if (empty($lids)) {
                // $map['id'] = $live_ids;
                $map['teacher_id'] = $this->teacher_id;
            } else {
                $map['id'] = array('in', $lids);
            }
        }
        if (!$this->teacher_id && $this->status == 'living') {
            // 正在直播
            $map['id'] = array('in', $this->mod->getNowLive(true));
        } elseif ($this->status == 'free') {
            $map['_string'] = 'is_charge = 1 OR t_price = 0';
        }
        $order = isset($this->order_list[$this->order]) ? $this->order_list[$this->order] : $this->order_list['default'];
        // $data  = $this->mod->getLiveList($map, $order, $this->count);
        $default = [ 'type' => 2, 'is_activity' => 1, 'is_del' => 0, 'uctime' => ['gt',time()] ];
        $map   = array_merge($default, $map);
        $field = 'id as live_id,video_title,cover,v_price,t_price,endtime,limit_discount,is_tlimit,starttime,video_order_count,video_order_count_mark';
        $data  = $this->mod->order($order)->where($map)->field($field)->findPage($this->count);
        foreach ($data['data'] as &$v) {
            $v['cover']         = getCover($v['cover'], 580, 320);
            $v['beginTime']     = M('zy_live_thirdparty')->where(['live_id'=>$v['live_id']])->min('startDate');
            $v['endTime']       = M('zy_live_thirdparty')->where(['live_id'=>$v['live_id']])->max('invalidDate');
            $v['is_buy']        = D('ZyOrderCourse','course')->isBuyLive($this->mid, $v['live_id']) ? 1 : 0;
            $v['price']         = getPrice($v, $this->mid);
        }
        unset($v);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);

    }

    /**
     * @name 获取直播课程详情
     * @param int live_id 直播课程ID
     * @param int has_user_info 是否需要获取用户信息  1:是 0；否 default:0
     */
    public function getLiveInfo()
    {
        $info = [];
        if ((int) $this->live_id) {
            $has_user_info = $this->has_user_info == 1 ? true : false;
            $info          = $this->mod->getLiveInfoById($this->live_id, $has_user_info);
            return $this->parseToData($info, 1, '获取成功', 200);
        }
        return $this->parseToData($info, 0, '获取失败', 200);
    }
    /**
     * @name 获取直播地址
     * @param int section_id 直播课程的章节编号ID
     */
    public function getCatalog()
    {
        if ((int) $this->section_id && is_numeric($this->live_id)) {
            $data = $this->mod->getLiveUrlBySectionId($this->live_id, $this->section_id, true);

            if($data['type'] == 0){
                $data['body'] = (object)[];
            }
            return $data ? $this->parseToData($data, 1, '获取成功', 200) : $this->parseToData(['error_code' => 409], 0, $this->mod->getError(), 200);
        }
        return $this->parseToData([], 1, '未能查询到直播课程信息', 200);
    }

    public function getWhUserId()
    {
        $data = $this->mod->operWhUser($this->mid);

        if($data == 404){
            return $this->parseToData(['status' => 0], 0, '当前用户没有该增值API，请微吼直播联系客服', 200);
        } else {
            return $this->parseToData($data, 1, '获取成功', 200);
        }
    }

    /**
     * @name 获取指定用户可使用的优惠券
     */
    public function getCanUseCouponList()
    {
        $list = $this->mod->getCanuseCouponList($this->live_id, $this->canot);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }
    /**
     * @name 购买直播课程
     * course.buyLive
     */
    public function buyOperating()
    {
        $post = $this->data;
        $vid  = intval($this->live_id);
        $uid  = $this->mid;
        $cid  = (int) $this->coupon_id ?: 0;
        if (empty($vid)) {
            return $this->parseToData(['error_code' => 400], 0, '请选择要购买的直播课程', 200);
        }
        // 课程不存在处理
        $avideos = $this->mod->findLiveAInfo(['id' => $vid]);
        if (!$avideos) {
            return $this->parseToData(['error_code' => 404], 0, '购买的直播课程不存在', 200);
        }else{
            $mz_price    = getPrice($avideos, $uid, true, true);
            $video_title = $avideos['video_title'];
        }
        // 已购买处理
        $is_buy      = D('ZyOrderCourse','course')->isBuyLive($uid, $vid);
        if($is_buy){
            return $this->parseToData(['error_code' => 409], 0, '该直播课程你已经购买,无需重复购买', 200);
        }
        // 课程价格<=0（若拼团加为0，此时不能为单独购买），免费，课程为用户本身创建（机构管理员、讲师、管理员）时直接加入订单
        if ( ($mz_price['price'] <= 0 && $post['asb'] != 'asb_one') || $avideos['is_charge'] == 1 || $avideos['uid'] == $uid) {
            $order_id = $this->addOrder($avideos);
            if ($order_id) {
                $this->_sendMsgAndAddCredit($uid, $video_title);
                return $this->parseToData((object) [], 1, '购买成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
            }
        } else {
            $total_price = 0;
            // 购买参数
            if($post['asb'] && $post['asb'] != 'asb_one'){
                $ext_asb     = $this->dealWithAssembleOrder($post['asb'], $vid);
                $ext_data    = [];
                $_price      = $post['asb'] == 'asb_ep' ? $mz_price['eprice'] : $mz_price['eoPrice'];
                $total_price = round($_price, 2);
            }else{
                $ext_asb     = [];
                $ext_data    = [];
                // 砍价成功使用$mz_price['price']，否则使用$mz_price['selPrice']
                $bgn         = M('zy_course_bargain')->join('b INNER JOIN ' . C('DB_PREFIX') . "zy_course_events e ON e.event_id=b.event_id AND e.course_id={$vid} AND e.course_type=2")->where(['b.sponsor_uid'=>$uid,'b.remain_nums'=>0, 'b.remain_price'=>0])->find();
                $bgn_price   = $bgn ? $mz_price['price'] : $mz_price['selPrice'];
                $_price      = $post['asb'] == 'asb_one' ? $mz_price['selPrice'] : $bgn_price;
                $total_price = round($_price, 2);
                //同步更新过期的支付订单
                D('Coupon', 'classroom')->checkOverdueOrder($uid);
                //使用优惠券
                if ($cid) {
                    $total_price = $this->useCoupon($cid, $total_price);
                    if ($total_price === 0) {
                        $coupon_id = M('coupon_user')->where(['id' => $cid])->getField('cid');
                        $res       = D('ZyVideo','course')->addOrder($vid, 'zy_live', $coupon_id);
                        if ($res) {
                            $this->_sendMsgAndAddCredit($uid, $video_title);
                            return $this->parseToData((object) [], 1, '购买成功', 200);
                        } else {
                            return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
                        }
                    }
                    $ext_data = [
                        'coupon_id' => $cid,
                        'dis_type'  => $this->coupon['type'],
                        'price'     => $total_price,
                    ];
                }
            }
            // 购买流程
            $order = D('ZyService', 'classroom')->buyOnlineLive($uid, $vid, $ext_data, [], $ext_asb);
            if ($order === true) {
                $pay_pass_num = thirdpartyOrderNum();
                //测试实际记录金额
                $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
                if ($tpay_switch['tpay_switch'] && $this->pay_for != 'lcnpay') {
                    $total_price = '0.01';
                }
                //购买订单生成成功
                $pay_id = D('ZyRecharge', 'classroom')->addRechange(array(
                    'uid'          => $uid,
                    'type'         => 1,
                    'money'        => $total_price,
                    'note'         => "{$this->site['site_keyword']}在线教育-购买直播课程：{$video_title}",
                    'pay_type'     => $this->pay_for == 'wxpay' ? 'app_wxpay' : $this->pay_for,
                    'pay_pass_num' => $pay_pass_num,
                ));
                if (!$pay_id) {
                    return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);
                }
                if ( !in_array($this->pay_for, ['alipay', 'wxpay', 'lcnpay']) ) {
                    return $this->parseToData(['error_code' => 409], 0, '支付方式错误', 200);
                }
                $payda = [
                    'vid'          => $vid,
                    'total_fee'    => $total_price,
                    'out_trade_no' => $pay_pass_num,
                    'vtype'        => 'zy_live',
                    'subject'      => "{$this->site['site_keyword']}在线教育-购买直播课程：{$video_title}",
                    'coupon_id'    => $cid,
                ];
                switch ($this->pay_for) {
                    case "alipay":
                        $pay_data['alipay'] = $this->alipay($payda, 'live');
                        break;
                    case "wxpay":
                        $payda['total_fee'] = $total_price*100;
                        $pay_data['wxpay']  = $this->wxpay($payda, 'live');
                        break;
                    case "lcnpay":
                        $payda['subject'] = "购买直播课程：{$video_title}";
                        $res = $this->lcnpay($payda, 'live');
                        if ($res === true) {
                            $this->_sendMsgAndAddCredit($uid, $video_title);
                            return $this->parseToData((object)[], 1, '购买成功', 200);
                        } else {
                            return $this->parseToData(['error_code' => 409], 0, $res, 200);
                        }
                        break;
                }
                $pay_data['is_free'] = 0;
                return $this->parseToData($pay_data, 1, '请继续支付', 200);
            } else {
                $msg = [
                    1=>"该课程你不需要购买",
                    2=>"找不到课程",
                    4=>"创建订单失败",
                    5=>"平台分成比例不存在",
                    6=>"课程不属于机构",
                    7=>"该课程机构不存在",
                    8=>"该课程讲师不存在",
                    9=>"添加分成明细失败",
                ];
                return $this->parseToData(['error_code' => 409], 0, $msg[$order], 200);
            }
            return $this->parseToData(['error_code' => 409], 0, '订单生成失败,请重新尝试', 403);
        }
    }

    /**
     * 处理拼团（订单生成）
     */
    protected function dealWithAssembleOrder($asb, $vid)
    {
        $ext_asb = [];
        if ($asb) {
            if ($asb == 'asb_ep') {
                // 开团
                $event    = D('ZyCourseEvents', 'classroom')->isNowEvent(2, $vid, '*');
                $ext_data = json_decode($event['ext_data'], true);
                if ($event) {
                    $data = [
                        'uid'         => $this->mid,
                        'event_id'    => $event['event_id'],
                        'eprice'      => $event['event_price'],
                        'oprice'      => $event['event_price_other'],
                        'total_count' => $ext_data['num'],
                        'join_count'  => 1,
                        'ctime'       => time(),
                        'ltime'       => $ext_data['ltime'] * 3600 + time(),
                        'status'      => 0,
                    ];
                    $asb_id  = M('zy_assemble')->add($data);
                    $ext_asb = ['type' => 'asb_ep', 'id' => $asb_id];
                } else {
                    return $this->parseToData(['error_code' => 404], 0, '活动信息错误', 200);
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
                            'ctime'  => time(),
                            'status' => 0,
                        ];
                        M('zy_assemble_data')->where(['id' => $re])->save($data);
                    } else {
                        $data          = $map;
                        $data['ctime'] = time();
                        M('zy_assemble_data')->add($data);
                    }
                    $ext_asb = ['type' => 'asb_epo', 'id' => $asb];
                } else {
                    return $this->parseToData(['error_code' => 404], 0, '活动信息错误', 200);
                }
            } else {
                $ext_asb = ['type' => 'asb_one', 'id' => 0];
            }
        }
        return $ext_asb;
    }
    
    /**
     * 发送站内信及增加积分
     */
    private function _sendMsgAndAddCredit($uid, $video_title)
    {
        $s['uid']     = $uid;
        $s['is_read'] = 0;
        $s['title']   = "成功购买直播课程";
        $s['body']    = "成功购买直播课程：" . trim($video_title, ",");
        $s['ctime']   = time();
        model('Notify')->sendMessage($s);
        //操作积分
        model('Credit')->getCreditInfo($uid, 10);
    }

    private function addOrder($live_info)
    {
        //无过期非法信息则生成状态为已支付的订单数据
        $data = array(
            'uid'            => $this->mid,
            'live_id'        => $live_info['id'],
            'old_price'      => $live_info['v_price'],
            'discount'       => round($live_info['v_price'] - $live_info['t_price'], 2),
            'discount_type'  => 3,
            'price'          => 0,
            'order_album_id' => 0,
            'learn_status'   => 0,
            'ctime'          => time(),
            'is_del'         => 0,
            'pay_status'     => 3,
            'term'           => $live_info['term'],
            'time_limit'     => $live_info['term'] ? time() + (86400 * floatval($live_info['term'])) : 0,
            'mhm_id'         => $live_info['mhm_id'],
            'coupon_id'      => 0,
            'rel_id'         => 0,
        );
        return D('ZyOrderCourse','course')->add($data);
    }
    /**
     * @name 使用优惠券
     */
    private function useCoupon($coupon_id, $price)
    {
        if ($coupon_id && $price) {
            //检测优惠券是否可以使用
            $coupon = D('Coupon', 'classroom')->canUse($coupon_id, $this->mid);
            if (!$coupon) {
                $this->error = '该优惠券已经无法使用';
                return false;
            }
            $this->coupon = $coupon;
            //优惠券类型是否符合
            if (!in_array($coupon['type'], [1, 2, 5])) {
                $this->error = '该优惠券不能用于购买课程';
                return false;
            }
            switch ($coupon['type']) {
                case "1":
                    //价格低于门槛价 || 至少支付0.01
                    if ($coupon['maxprice'] != '0.00' && $price < $coupon['maxprice']) {
                        $this->error = '该优惠券需要满' . $coupon['maxprice'] . '元才能使用';
                        return false;
                    }
                    if ($price <= $coupon['price']) {
                        $this->error = '所支付的金额不满足使用优惠券条件';
                        return false;
                    }
                    $price = round($price - $coupon['price'], 2);
                    break;
                case "2":
                    $price = $price * $coupon['discount'] / 10;
                    break;
                case "5":
                    $price = 0;
                    break;
                default:
                    break;
            }
            //使用优惠券
            //if(M('coupon_user')->where(['id'=>$coupon_id])->setField('status',1)){
            return $price;
            //}
        }
        $this->error = '使用优惠券失败,请重新尝试';
        return false;
    }
    /**
     * @name 获取我购买的直播课程
     */
    public function getMyLiveList()
    {
        $this->cate_id && $map['cate_id'] = intval($this->cate_id);
        $this->keyword && $map['title']   = array('like', '%' . h($this->keyword) . '%');
        $data                             = $this->mod->getMyLiveList($map, $this->count);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '暂时没有更多直播课程', 200);
        }
        foreach ($data['data'] as &$val) {
            $val['time_limit'] = ($val['time_limit'] == 0) ? "永久有效":"有效期至：".date('Y年m月d日',$val['time_limit']);
            if(count($val['school_info']) == 0){
                $val['school_info'] = (object)[];
            }
        }
        unset($val);
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 获取我的授课（讲师）
     */
    public function getTeacherLiveList()
    {
        if(!is_teacher($this->mid)){
            return $this->parseToData(['error_code' => 409], 0, '请先成为讲师', 200);
        }
        $map['is_del']     = 0;
        $map['type']       = 2;
        $map['teacher_id'] = M('zy_teacher')->where('uid = ' . $this->mid)->getField('id');
        $map['uctime']     = array('gt', time());
        $data = $this->mod->getTeacherLiveList($map, $this->count);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '暂时没有更多直播课程', 200);
        }
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * 获取时间段内的直播
     */
    public function getLiveByTimespan()
    {
        $count = (int) $this->count ?: 20;
        if (!$this->begin_time || $this->end_time) {
            switch ($this->strtime) {
                case 'tomorrow':
                    $initial_time = strtotime(date('Y-m-d', time()));
                    $day          = $initial_time + 86400;
                    break;
                default:
                    $day = time();
                    break;
            }

        } else {
            $day = [$this->begin_time, $this->end_time];
        }
        $data = $this->mod->getLiveByTime($day, $count);

        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /**
     * 获取直播讲师列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-08-10
     * @return [type] [description]
     */
    public function getLiveTeachers()
    {
        $teacher = D('ZyTeacher', 'classroom')->where(['is_del'=>0,'verified_status'=>1])->field('id,name')->findPage($this->count);
        if (!$teacher['data'] || $teacher['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        return $this->parseToData($teacher['data'] ?: [], 1, '获取成功', 200);
    }
}
