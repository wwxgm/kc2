<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;

/**
 * 云课堂服务层
 * 实现一些公共服务，充值，提现，购买等等
 * @author xiewei <master@xiew.net>
 * @version 1.0
 */
class ZyServiceModel
{

    /**
     * 申请提现
     * @param integer $uid 提现用户UID
     * @param integer $wnum 提现数量/金额
     * @param integer $bcard_id 提现银行卡ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:申请提现的学币不是系统指定的倍数，或小于0
     * 2:没有找到用户对应的提现银行卡/账户
     * 3:有未完成的提现记录，需要等待完成
     * 4:余额转冻结失败：可能是余额不足
     * 5:提现记录添加失败
     */
    public function applyWithdraw($uid, $wnum, $bcard_id, $wtype = 1)
    {

        //检查提现金额是否按照系统规定的倍数
        $wb = intval(getAppConfig('withdraw_basenum'));
        if ($wnum < 0 || $wnum < $wb || $wnum % $wb != 0) {
            return 1;
        }

        //检查用户是否拥有银行卡
        if (!D('ZyBcard', 'classroom')->hasBcard($bcard_id, $uid)) {
            return 2;
        }

        //检查是否已经有未完成的提现记录
        if (D('ZyWithdraw', 'classroom')->hasUnfinished($uid)) {
            return 3;
        }

        //model
        $zyLearnc = D('ZyLearnc', 'classroom');

        //余额转冻结
        if (!$zyLearnc->freeze($uid, $wnum)) {
            return 4;
        }

        //申请提现
        $id = D('ZyWithdraw', 'classroom')->apply($uid, $wnum, $bcard_id, $wtype);
        if (!$id) {
            return 5;
        }

        //添加流水记录
        $zyLearnc->addFlow($uid, 2, $wnum, '申请提现', $id, 'zy_withdraw');

        return true;
    }

    /**
     * 申请提现
     * @param integer $uid 提现用户UID
     * @param integer $wnum 提现数量/金额
     * @param integer $bcard_id 提现银行卡ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:申请提现的收入余额不是系统指定的倍数，或小于0
     * 2:没有找到用户对应的提现银行卡/账户
     * 3:有未完成的提现记录，需要等待完成
     * 4:余额转冻结失败：可能是余额不足
     * 5:提现记录添加失败
     */
    public function applySpiltWithdraw($uid, $wnum, $bcard_id, $wtype = 2, $ext_arr = [])
    {

        //检查提现金额是否按照系统规定的倍数
        $wb = intval(getAppConfig('withdraw_basenum'));
        if ($wnum < 0 || $wnum < $wb || $wnum % $wb != 0) {
            return 1;
        }

        if ($bcard_id) {
            //检查用户是否拥有银行卡
            if (!D('ZyBcard', 'classroom')->hasBcard($bcard_id, $uid)) {
                return 2;
            }
        }

        //检查是否已经有未完成的提现记录
        if (D('ZyWithdraw', 'classroom')->hasUnfinished($uid)) {
            return 3;
        }

        //model
        $ZySplit = D('ZySplit', 'classroom');

        //余额转冻结
        if (!$ZySplit->freeze($uid, $wnum)) {
            return 4;
        }

        //申请提现
        $id = D('ZyWithdraw', 'classroom')->apply($uid, $wnum, $bcard_id, $wtype, $ext_arr);
        if (!$id) {
            return 5;
        }

        //添加流水记录
        $ZySplit->addFlow($uid, 2, $wnum, "申请提现：$wnum", $id, 'zy_withdraw');

        return true;
    }

    /**
     * 设置提现状态
     * @param integer $id 需要设置的提现记录ID
     * @param integer $uid 该条提现记录对应的UID，后台操作设置为false
     * @param integer $status 要设置的状态 0:提交成功,1:正在处理,2:处理成功,3:处理失败,4:用户取消
     * @param string $reason 如果是失败或取消，那么输入原因
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:设置的状态不存在
     * 2:没有找到对应的提现记录
     * 3:收入余额冻结扣除失败
     * 4:学币解冻失败
     * 5:提现记录状态改变失败
     * 6:提现已完成或已经关闭
     */
    public function setWithdrawStatus($id, $uid, $status, $reason = '')
    {
        $ZyWithdraw = D('ZyWithdraw', 'classroom');
        //防止状态码溢出
        if (!$ZyWithdraw->statusExists($status)) {
            return 1;
        }

        //查找数据记录，如果$uid为false，则不检查uid；
        //ps:uid可以防止前台用户操作非自己的提现记录
        $map['id'] = $id;
        if (false !== $uid) {
            $map['uid'] = $uid;
        }

        $rs = $ZyWithdraw->where($map)->find();
        if (!$rs) {
            return 2;
        }

        //当状态小于2时才能进行操作
        if ($rs['status'] < 2) {
            if ($rs['wtype'] == 1) {
                //学币及流水操作流程
                $zyLearnc = D('ZyLearnc', 'classroom');
                //提现成功则扣除冻结
                if ($status == 2) {
                    $func = 'rmfreeze';
                } elseif ($status == 3 || $status == 4) {
                    //如果是失败或用户自动取消，则将冻结转为余额
                    $func = 'unfreeze';
                }
                //执行对应的操作
                if (isset($func) && !$zyLearnc->$func($rs['uid'], $rs['wnum'])) {
                    return $status == 2 ? 3 : 4;
                }
                //保存记录状态
                $result = $ZyWithdraw->save(array(
                    'id'     => $id,
                    'status' => $status,
                    'reason' => ($status == 2 ? '' : $reason),
                    'rtime'  => ($status < 2 ? 0 : time()),
                ));
                if (false === $result) {
                    return 5;
                }

                //添加流水记录
                if ($status == 2) {
                    $type = 4;
                    $note = '提现成功';
                } elseif ($status == 3) {
                    $type = 3;
                    $note = '提现失败';
                } elseif ($status == 4) {
                    $type = 3;
                    $note = '用户取消提现';
                }
                if (isset($type)) {
                    $zyLearnc->addFlow(
                        $rs['uid'], $type, $rs['wnum'], $note, $rs['id'], 'zy_withdraw'
                    );
                }
                return true;
            } else if ($rs['wtype'] == 2) {
                //学币及流水操作流程
                $zySplit = D('ZySplit', 'classroom');
                //提现成功则扣除冻结
                if ($status == 2) {
                    $func = 'rmfreeze';
                } elseif ($status == 3 || $status == 4) {
                    //如果是失败或用户自动取消，则将冻结转为余额
                    $func = 'unfreeze';
                }
                //执行对应的操作
                if (isset($func) && !$zySplit->$func($rs['uid'], $rs['wnum'])) {
                    return $status == 2 ? 3 : 4;
                }
                //保存记录状态
                $result = $ZyWithdraw->save(array(
                    'id'     => $id,
                    'status' => $status,
                    'reason' => ($status == 2 ? '' : $reason),
                    'rtime'  => ($status < 2 ? 0 : time()),
                ));
                if (false === $result) {
                    return 5;
                }

                //添加流水记录
                if ($status == 2) {
                    $type = 4;
                    $note = '提现成功';
                } elseif ($status == 3) {
                    $type = 3;
                    $note = '提现失败';
                } elseif ($status == 4) {
                    $type = 3;
                    $note = '用户取消提现';
                }
                if (isset($type)) {
                    $zySplit->addFlow(
                        $rs['uid'], $type, $rs['wnum'], $note, $rs['id'], 'zy_withdraw'
                    );
                }
                return true;
            }
        } else {
            return 6;
        }
    }

    /**
     * 分享链接
     * @param $id 点播、套餐、直播 id
     * @param $type 0点播1套餐2直播3线下课
     * @param $mid 用户id
     * @param $mount_mhm_id 挂载机构ID
     * @return bool|string 分享的url
     */
    public function addCourseOfShare($id, $type, $mid, $mount_mhm_id)
    {
        if ($type == 1) {
            $map['id']     = $id;
            $map['status'] = 1;
            $video_info    = M('album')->where($map)->field('id,uid,mhm_id')->find();

            $true = $mid && !is_admin($mid) && ($mid != $video_info['uid']) && ($mid != is_school($video_info['mhm_id']));
        } else if ($type == 3) {
            $map['id']          = $id;
            $map['is_activity'] = 1;
            $map['is_del']      = 0;
            $video_info         = D('ZyLineClass', 'course')->getLineclassById($id);

            $true = $mid && !is_admin($mid) && ($mid != $video_info['course_uid']) && ($mid != is_teacher($video_info['teacher_id'])) && ($mid != is_school($video_info['mhm_id']));
        } else {
            $vtype              = $type == 0 ? 1 : $vtype;
            $map['id']          = $id;
            $map['is_activity'] = 1;
            $map['is_del']      = 0;
            $map['type']        = $vtype;

            $video_info = D('ZyVideo', 'course')->where($map)->field('id,uid,teacher_id,mhm_id')->find();

            $true = $mid && !is_admin($mid) && ($mid != $video_info['uid']) && ($mid != is_teacher($video_info['teacher_id'])) && ($mid != is_school($video_info['mhm_id']));
        }

        if ($true) {
            $share_data['type'] = $type;
            $share_data['vid']  = $id;
            $share_data['uid']  = $mid;
            $share_str          = urlencode(jiami(json_encode($share_data)));

            $view_params = ['id' => $id, 'code' => $share_str, 'mount_mhm_id' => jiami($mount_mhm_id)];
            if ($type == 0) {
                $share_url = U('course/Video/view', $view_params);
            } else if ($type == 1) {
                $share_url = U('course/Album/view', $view_params);
            } else if ($type == 2) {
                $share_url = U('live/Index/view', $view_params);
            } else if ($type == 3) {
                $share_url = U('course/LineClass/view', array('id' => $id, 'code' => $share_str));
            } else if ($type == 6) {
                $share_url = U('course/Classes/view', $view_params);
            }
        } else {
            if ($type == 0) {
                $share_url = U('course/Video/view', array('id' => $id));
            } else if ($type == 1) {
                $share_url = U('course/Album/view', array('id' => $id));
            } else if ($type == 2) {
                $share_url = U('live/Index/view', array('id' => $id));
            } else if ($type == 3) {
                $share_url = U('course/LineClass/view', array('id' => $id));
            } else if ($type == 6) {
                $share_url = U('course/Classes/view', array('id' => $id));
            }
        }

        return $share_url;
    }

    public function addCourseOfUserShare($code, $mid)
    {
        $jiemi_code = json_decode(jiemi(urldecode($code)));

        $data['uid']       = $jiemi_code->uid;
        $data['video_id']  = $jiemi_code->vid;
        $data['type']      = $jiemi_code->type;
        $data['ctime']     = time();
        $data['tmp_id']    = $code;
        $data['share_url'] = SITE_URL . $_SERVER['REQUEST_URI'];

        $share_id = M('zy_video_share')->where(array('uid' => $jiemi_code->uid, 'video_id' => $jiemi_code->vid, 'tmp_id' => $code))->getField('id');
        if ($share_id) {
            M('zy_video_share')->where('id=' . $share_id)->save($data);
        } else {
            M('zy_video_share')->add($data);
        }

        $video_share = M('zy_video_share')->where(array('tmp_id' => $code))->field('uid,video_id,type,share_url')->find();

        if ($mid && $video_share && ($video_share['uid'] != $mid)) {
            $data['type']      = $map['type']      = $video_share['type'];
            $data['uid']       = $map['uid']       = $video_share['uid'];
            $data['use_uid']   = $mid;
            $data['video_id']  = $map['video_id']  = $video_share['video_id'];
            $data['ctime']     = time();
            $data['share_url'] = $video_share['share_url'];
            $data['tmp_id']    = $map['tmp_id']    = session_id();

            $result = M('zy_video_share_user')->where($map)->find();
            if ($result) {
                $res = M('zy_video_share_user')->where($map)->save($data);
            } else {
                $res = M('zy_video_share_user')->add($data);
            }
        }

        return $res ?: false;
    }

    /**
     * @name 根据购买情况获取拼团价格
     * @param  $[asb]       [asb_one:单独购买; asb_ep:开团购买; [(1-9)+]:加入拼团购买;]
     * @param  $[old_price] [getPrice获取的价格]
     * @packages protected
     */
    private function _getAsbPrice($asb = null, $old_price)
    {
        if ($asb) {
            if ($asb == 'asb_ep') {
                $price = $old_price['eprice'];
            } elseif ($asb == 'asb_epo') {
                $price = $old_price['eoPrice'];
            } else {
                $price = $old_price['selPrice'];
            }
        } else {
            $price = $old_price['price'];
        }
        return $price;
    }

    /**
     * @name 根据砍价情况获取价格
     */
    private function _getBgnPrice($uid, $vid, $type, $mz_price)
    {
        $is_bgn = M('zy_course_events')->where(['course_type'=>$type, 'course_id'=>$vid, 'event_type'=>4])->find();
        if($is_bgn){
            // 砍价价格
            $bgn = M('zy_course_bargain')->join('b INNER JOIN ' . C('DB_PREFIX') . "zy_course_events e ON e.event_id=b.event_id AND e.course_id={$vid} AND e.course_type={$type}")->where(['b.sponsor_uid'=>$uid,'b.remain_nums'=>0, 'b.remain_price'=>0])->find();
            if (!$bgn) {
                return $mz_price['selPrice'];
            }
        }
        return $mz_price['price'];
    }  

    /**
     * 在线直接购买单个课程
     * @param string $uid          购买用户ID
     * @param string $video_id     课程ID
     * @param array  $ext_data     课程扩展参数
     * @param string $mount_id     挂载机构ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:可以直接观看，可能的原因是用户自己发布的，用户为管理员，价格为0，已经购买过了
     * 2:找不到课程
     * 4:购买记录/订单，添加失败
     * 8:课程讲师不存在
     */
    public function buyOnlineVideo($uid, $video_id, $ext_data = array(), $ext_mount = [], $asb)
    {
        if ($this->checkVideoAccess($uid, $video_id)) {
            return 1;
        }

        $mount_id = $ext_mount[0];
        $agent_id = $ext_mount[1];

        $time = time();
        //取得课程
        $video = M('zy_video')->where(array(
            'id'          => $video_id,
            'is_del'      => 0,
            'is_activity' => ['in', '1,5,6,7'],
            'type'        => 1,
            'listingtime' => array('lt', $time),
        ))->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,endtime,starttime,limit_discount,term")->find();
        //找不到课程
        if (!$video) {
            return 2;
        }

        $error_return = $this->_errorReturn($video, 'course');
        if ($error_return !== false) {
            return $error_return;
        }

        //查询教师用户uid
        $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
        $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');

        if (!$teacher_uid) {
            return 8;
        }

        //取得价格
        $prices = getPrice($video, $uid, false, true);
        if ($asb) {
            $prices['price'] = $this->_getAsbPrice($asb['type'], $prices);
        }else{
            $prices['price'] = $this->_getBgnPrice($uid, $video_id, 1, $prices);
        }
        $prices['price'] = floatval($prices['price']);

        //生成状态为未支付的订单数据
        $order = D('ZyOrderCourse', 'course');

        $data = array(
            'uid'           => $uid,
            'muid'          => $teacher_uid,
            'video_id'      => $video['id'],
            'asb_id'        => $asb['id'] ?: 0,
            'old_price'     => $prices['eprice'] ? $prices['selPrice'] : $prices['oriPrice'], //10
            'discount'      => isset($ext_data['price']) ? round($prices['price'] - $ext_data['price'], 2) : 0,
            'discount_type' => in_array(intval($ext_data['dis_type']), [0, 1, 2]) ? intval($ext_data['dis_type']) : 0,
            'price'         => isset($ext_data['price']) ? $ext_data['price'] : $prices['price'],
            'ctime'         => $time,
            'pay_status'    => 1,
            'is_del'        => 0,
            'term'          => $video['term'],
            'time_limit'    => $video['term'] ? time() + (86400 * floatval($video['term'])) : 0,
            'mhm_id'        => $video['mhm_id'] ?: 0, //课程机构id
            'coupon_id'     => isset($ext_data['coupon_id']) ? intval($ext_data['coupon_id']) : 0,
            'agent_mhm_id'  => $agent_id,
        );

        if ( isset($prices['eprice']) ) {
            $event_info = D('ZyCourseEvents', 'classroom')->isNowEvent(1, $video_id, 'event_id,event_type');
            if( ($data['asb_id'] == 0 && $event_info['event_type'] == 3) || $event_info['event_type'] == 4){
                $data['event_id'] = 0;
            }else{
                $data['event_id'] = $event_info['event_id'];
            }
        }
        // 砍价
        if($ext_data['bgned']){
            $data['event_id'] = $ext_data['bgned'];
        }
        // 检查代理机构金额
        if ($agent_id) {
            $agent_balance = D("School", 'school')->where(['id' => $agent_id])->getField('agent_balance');
            if ($agent_balance < $data['price']) {
                return 10;
            }
        }

        $order_map               = $order->_CourseOrderMap($uid, $video['id']);
        $order_map['pay_status'] = ['not in', '7,9'];   // 课程失效重新添加订单，拼团重新添加
        $order_id                = $order->where($order_map)->getField('id');

        if ($order_id) {
            // 查询是否已经存在活动订单，不存在才添加活动销售量（取消的活动订单需要再次添加活动销售量）
            $emap               = $order_map;
            $emap['pay_status'] = ['neq', 2];
            $event              = $order->where($emap)->getField('event_id');
            $need_add           = $event ? false : true;

            $id = $order->where($order_map)->save($data);
            $id = $order_id ?: 0;
        } else {
            $id       = $order->add($data);
            $need_add = true;
        }

        //购买记录/订单，添加失败
        if (!$id) {
            return 4;
        } else {
            session('last_order_video_' . $uid, $id);
        }

        // 存在活动，添加活动销售量
        if ($need_add && isset($prices['eprice'])) {
            D('ZyCourseEvents', 'classroom')->dealRestCount($video_id, 1);
        }

        // 添加分成明细
        $price        = isset($ext_data['price']) ? $ext_data['price'] : $prices['price'];
        $split_status = $this->addSplit($id, $uid, $video, $price, 'course', [], $mount_id);

        if (!$split_status) {
            //创建订单明细流水失败 并删除此订单
            M('zy_order_course')->where(array('id' => $id))->delete();
            return $split_status;
        } else {
            $data['coupon_id'] && M('coupon_user')->where(['id' => $data['coupon_id']])->setField('status', 2);
            return true;
        }
    }

    /**
     * 在线直接购买单个课程-课时
     * @param string $uid          购买用户ID
     * @param string $video_id     课程ID
     * @param string $course_hour_id     课时ID
     * @param string $mount_id     挂载机构ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:可以直接观看，可能的原因是用户自己发布的，用户为管理员，价格为0，已经购买过了
     * 2:找不到课程
     * 4:购买记录/订单，添加失败
     * 8:课程讲师不存在
     */
    public function buyOnlineVideoHour($uid, $video_id, $course_hour_id, $ext_mount)
    {
        if ($this->checkVideoAccess($uid, $video_id, $course_hour_id)) {
            return 1;
        }

        $mount_id = $ext_mount[0];
        $agent_id = $ext_mount[1];

        $time = time();
        //取得课程
        $video = M('zy_video')->where(array(
            'id'          => $video_id,
            'is_del'      => 0,
            'is_activity' => ['in', '1,5,6,7'],
            'type'        => 1,
            'listingtime' => array('lt', $time),
        ))->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,
            endtime,starttime,limit_discount,term")->find();

        if ($course_hour_id) {
            $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id as id,course_hour_price,title');
            $price            = $course_hour_info['course_hour_price'];
        }

        //找不到课程
        if (!$video || !$course_hour_info) {
            return 2;
        }

        //查询教师用户uid
        $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
        $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');

        if (!$teacher_uid) {
            return 8;
        }

        //生成状态为未支付的订单数据
        $order = D('ZyOrderCourse', 'course');

        $data = array(
            'uid'            => $uid,
            'muid'           => $teacher_uid,
            'video_id'       => $video['id'],
            'course_hour_id' => $course_hour_id,
            'old_price'      => floatval($price),
            'price'          => floatval($price) ?: 0,
            'ctime'          => $time,
            'pay_status'     => 1,
            'is_del'         => 0,
            'mhm_id'         => $video['mhm_id'] ?: 0, //课程机构id
            'agent_mhm_id'   => $agent_id,
        );

        // 检查代理机构金额
        if ($agent_id) {
            $agent_balance = D("School", 'school')->where(['id' => $agent_id])->getField('agent_balance');
            if ($agent_balance < $data['price']) {
                return 10;
            }
        }

        $order_map = $order->_CourseOrderMap($uid, $video['id'], $course_hour_id);
        $order_id  = $order->where($order_map)->getField('id');
        if ($order_id) {
            $id = $order->where($order_map)->save($data);
            $id = $order_id ?: 0;
        } else {
            $id = $order->add($data);
        }

        //购买记录/订单，添加失败
        if (!$id) {
            return 4;
        }

        $split_status = $this->addSplit($id, $uid, $video, $price, 'course', $course_hour_info, $mount_id);

        if (!$split_status) {
            //创建订单明细流水失败 并删除此订单
            M('zy_order_course')->where(array('id' => $id))->delete();
            return $split_status;
        } else {
            $data['coupon_id'] && M('coupon_user')->where(['id' => $data['coupon_id']])->setField('status', 2);
            return true;
        }
    }

    /**
     * 在线直接购买单个直播课堂
     * @param string $uid          购买用户ID
     * @param string $video_id     课程ID
     * @param array  $ext_data     课程扩展参数
     * @param string $mount_id     挂载机构ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:可以直接观看，可能的原因是用户自己发布的，用户为管理员，价格为0，已经购买过了
     * 2:找不到直播课堂
     * 3:直播课程下所有的课程数量 直播课程下没有课程
     * 4:购买记录/订单，添加失败
     */
    public function buyOnlineLive($uid, $live_id, $ext_data, $ext_mount, $asb)
    {
        $mount_id = $ext_mount[0];
        $agent_id = $ext_mount[1];

        //取得直播课程
        $live_info = D('ZyVideo', 'course')->where(array(
            'id'          => $live_id,
            'is_del'      => 0,
            'is_activity' => 1,
            'type'        => 2,
            'listingtime' => array('lt', time()),
            'uctime'      => array('gt', time()),
        ))->field("id,video_title,mhm_id,teacher_id,t_price,v_price,
            listingtime,uctime,term,live_type")->find();

        if ($this->checkVideoAccess($uid, $live_id)) {
            return 1;
        }

        //找不到直播课程
        if (!$live_info) {
            return 2;
        }
        $live_id = $live_info['id'];

        $error_return = $this->_errorReturn($live_info, 'live');
        if ($error_return !== false) {
            return $error_return;
        }

        //查询教师用户uid
        $teacher_uid = M('zy_teacher')->where(array('id' => $live_info['teacher_id']))->getField('uid');
        $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');
        if (!$teacher_uid) {
            return 8;
        }

        //取得价格
        $prices = getPrice($live_info, $uid, false, true);
        if ($asb) {
            $prices['price'] = $this->_getAsbPrice($asb['type'], $prices);
        }else{
            $prices['price'] = $this->_getBgnPrice($uid, $live_id, 2, $prices);
        }
        $prices['price'] = floatval($prices['price']);

        //无过期非法信息则生成状态为未支付的订单数据
        $order = D('ZyOrderCourse', 'course');

        $data = array(
            'uid'           => $uid,
            'live_id'       => $live_id,
            'asb_id'        => $asb['id'] ?: 0,
            'old_price'     => $prices['eprice'] ? $prices['selPrice'] : $prices['oriPrice'],
            'discount'      => isset($ext_data['price']) ? round($prices['price'] - $ext_data['price'], 2) : 0,
            'discount_type' => in_array(intval($ext_data['dis_type']), [0, 1, 2]) ? intval($ext_data['dis_type']) : 0,
            'price'         => isset($ext_data['price']) ? $ext_data['price'] : $prices['price'],
            'ctime'         => time(),
            'pay_status'    => 1,
            'is_del'        => 0,
            'term'          => $live_info['term'],
            'time_limit'    => $live_info['term'] ? time() + (86400 * floatval($live_info['term'])) : 0,
            'mhm_id'        => $live_info['mhm_id'] ?: 0, //课程机构id
            'coupon_id'     => isset($ext_data['coupon_id']) ? intval($ext_data['coupon_id']) : 0,
            'agent_mhm_id'  => $agent_id,
        );

        if (isset($prices['eprice'])) {
            $event_info = D('ZyCourseEvents', 'classroom')->isNowEvent(2, $live_id, 'event_id,event_type');
            if($data['asb_id'] == 0 && $event_info['event_type'] == 3){
                $data['event_id'] = 0;
            }else{
                $data['event_id'] = $event_info['event_id'];
            }
        }
        // 砍价
        if($ext_data['bgned']){
            $data['event_id'] = $ext_data['bgned'];
        }
        // 检查代理机构金额
        if ($agent_id) {
            $agent_balance = D("School", 'school')->where(['id' => $agent_id])->getField('agent_balance');
            if ($agent_balance < $data['price']) {
                return 10;
            }
        }

        $order_map               = $order->_LiveOrderMap($uid, $live_id);
        $order_map['pay_status'] = ['not in', '7,9'];   // 课程失效重新添加订单，拼团重新添加
        $order_id                = $order->order_live->where($order_map)->getField('id');
        if ($order_id) {
            // 查询是否已经存在活动订单，不存在才添加活动销售量（取消的活动订单需要再次添加活动销售量）
            $emap               = $order_map;
            $emap['pay_status'] = ['neq', 2];
            $event              = $order->order_live->where($emap)->getField('event_id');
            $need_add           = $event ? false : true;

            $id = $order->order_live->where($order_map)->save($data);
            $id = $order_id ?: 0;
        } else {
            $id       = $order->order_live->add($data);
            $need_add = true;
        }

        //购买记录/订单，添加失败
        if (!$id) {
            return 4;
        } else {
            session('last_order_live_' . $uid, $id);
        }

        // 存在活动，添加活动销售量
        if ($need_add && isset($prices['eprice'])) {
            D('ZyCourseEvents', 'classroom')->dealRestCount($live_id, 2);
        }

        $price        = isset($ext_data['price']) ? $ext_data['price'] : $prices['price'];
        $split_status = $this->addSplit($id, $uid, $live_info, $price, 'live', [], $mount_id);

        if (!$split_status) {
            //创建订单明细流水失败 并删除此订单
            M('zy_order_live')->where(array('id' => $id))->delete();
            return $split_status;
        } else {
            $data['coupon_id'] && M('coupon_user')->where(['id' => $data['coupon_id']])->setField('status', 2);
            return true;
        }
    }

    /**
     * 在线直接购买单个直播课程-课时
     * @param string $uid          购买用户ID
     * @param string $video_id     课程ID
     * @param string $course_hour_id     课时ID
     * @param string $mount_id     挂载机构ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:可以直接观看，可能的原因是用户自己发布的，用户为管理员，价格为0，已经购买过了
     * 2:找不到课程
     * 4:购买记录/订单，添加失败
     */
    public function buyOnlineLiveHour($uid, $live_id, $live_hour_id, $ext_mount)
    {
        if ($this->checkVideoAccess($uid, $live_id, $live_hour_id)) {
            return 1;
        }

        $mount_id = $ext_mount[0];
        $agent_id = $ext_mount[1];

        $time = time();
        //取得课程
        $video = M('zy_video')->where(array(
            'id'          => $live_id,
            'is_del'      => 0,
            'is_activity' => ['in', '1,5,6,7'],
            'type'        => 2,
            'listingtime' => array('lt', $time),
        ))->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,
            endtime,starttime,limit_discount,term")->find();

        if ($live_hour_id) {
            $live_hour_info = D('Live', 'live')->findLiveSectionInfo($live_hour_id, 'id,subject,course_hour_price');
            $price          = $live_hour_info['course_hour_price'];
        }

        //找不到课程
        if (!$video || !$live_hour_info) {
            return 2;
        }

        //查询教师用户uid
        $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
        $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');

        if (!$teacher_uid) {
            return 8;
        }

        //生成状态为未支付的订单数据
        $order = D('ZyOrderCourse', 'course');

        $data = array(
            'uid'            => $uid,
            'live_id'        => $live_id,
            'course_hour_id' => $live_hour_id,
            'old_price'      => floatval($price),
            'price'          => floatval($price),
            'ctime'          => time(),
            'pay_status'     => 1,
            'is_del'         => 0,
            'mhm_id'         => $video['mhm_id'] ?: 0, //课程机构id
            'agent_mhm_id'   => $agent_id,
        );

        // 检查代理机构金额
        if ($agent_id) {
            $agent_balance = D("School", 'school')->where(['id' => $agent_id])->getField('agent_balance');
            if ($agent_balance < $data['price']) {
                return 10;
            }
        }

        $order_map = $order->_LiveOrderMap($uid, $video['id'], $live_hour_id);
        $order_id  = $order->order_live->where($order_map)->getField('id');

        if ($order_id) {
            $id = $order->order_live->where($order_map)->save($data);
            $id = $order_id ?: 0;
        } else {
            $id = $order->order_live->add($data);
        }

        //购买记录/订单，添加失败
        if (!$id) {
            return 4;
        }

        $split_status = $this->addSplit($id, $uid, $live_info, $price, 'live', $live_hour_info, $mount_id);

        if (!$split_status) {
            //创建订单明细流水失败 并删除此订单
            M('zy_order_live')->where(array('id' => $id))->delete();
            return $split_status;
        } else {
            $data['coupon_id'] && M('coupon_user')->where(['id' => $data['coupon_id']])->setField('status', 2);
            return true;
        }
    }

    /**
     * 在线直接购买单个套餐
     * @param string $uid          购买用户ID
     * @param string $video_id     课程ID
     * @param array  $ext_data     课程扩展参数
     * @param string $mount_id     挂载机构ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:可以直接观看，可能的原因是用户自己发布的，用户为管理员，价格为0，已经购买过了
     * 2:找不到套餐
     * 3:套餐下没有课程
     * 4:购买记录/订单，添加失败
     */
    public function buyOnlineAlbum($uid, $album_id, $ext_data = array(), $ext_mount, $asb)
    {
        $album = D("Album")->getAlbumOneInfoById($album_id, 'id,price,mhm_id,album_title');
        //找不到套餐
        if (!$album) {
            return 2;
        }

        $mount_id = $ext_mount[0];
        $agent_id = $ext_mount[1];

        $error_return = $this->_errorReturn($album, 'album');
        if ($error_return !== false) {
            return $error_return;
        }

        $albumId = intval($album['id']);

        //获取套餐下所有的课程ID
        $video_ids            = D("Album", 'course')->getVideoId($albumId);
        $album['video_count'] = count(D("Album", 'course')->getVideoId($albumId, true));

        //判断套餐中有没有正在退款的课程
        $is_refund = M('zy_order_course')->where(array('uid' => $uid, 'video_id' => ['in', [$video_ids]], 'pay_status' => 4, 'is_del' => 0))->getField('id');
        if ($is_refund) {
            return 8;
        }
        $is_refund = M('zy_order_live')->where(array('uid' => $uid, 'live_id' => ['in', [$video_ids]], 'pay_status' => 4, 'is_del' => 0))->getField('id');
        if ($is_refund) {
            return 8;
        }

        $prices = getAlbumPrice($albumId, $uid);
        if ($asb) {
            $prices['price'] = $this->_getAsbPrice($asb['type'], $prices);
        }
        $album['price'] = floatval($prices['price']);
        //无过期非法信息则生成状态为未支付的订单数据
        $order = D('ZyOrderCourse', 'course')->order_album;

        $data = array(
            'uid'           => $uid,
            'album_id'      => $albumId,
            'asb_id'        => $asb['id'] ?: 0,
            'old_price'     => $prices['eprice'] ? $prices['selPrice'] : $prices['oriPrice'],
            'price'         => isset($ext_data['price']) ? $ext_data['price'] : $album['price'],
            'learn_status'  => 0,
            'ctime'         => time(),
            'order_type'    => 1,
            'is_del'        => 0,
            'pay_status'    => 1,
            'mhm_id'        => $album['mhm_id'] ?: 0, //课程机构id
            'discount'      => isset($ext_data['price']) ? round($album['price'] - $ext_data['price'], 2) : 0,
            'discount_type' => in_array(intval($ext_data['dis_type']), [0, 1, 2]) ? intval($ext_data['dis_type']) : 0,
            'coupon_id'     => isset($ext_data['coupon_id']) ? intval($ext_data['coupon_id']) : 0,
            'agent_mhm_id'  => $agent_id ?: 0,
        );

        if (isset($prices['eprice'])) {
            $event_info = D('ZyCourseEvents', 'classroom')->isNowEvent(3, $albumId, 'event_id,event_type');
            if($data['asb_id'] == 0 && $event_info['event_type'] == 3){
                $data['event_id'] = 0;
            }else{
                $data['event_id'] = $event_info['event_id'];
            }
        }

        // 检查代理机构金额
        if ($agent_id) {
            $agent_balance = D("School", 'school')->where(['id' => $agent_id])->getField('agent_balance');
            if ($agent_balance < $data['price']) {
                return 10;
            }
        }

        $map['uid']        = $uid;
        $map['album_id']   = $albumId;
        $map['pay_status'] = ['not in', '7,9']; // ['neq', 7];   // 课程失效重新添加订单，拼团重新添加
        $order_id          = $order->where($map)->getField('id');
        if ($order_id) {
            // 查询是否已经存在活动订单，不存在才添加活动销售量（取消的活动订单需要再次添加活动销售量）
            $emap               = $order_map;
            $emap['pay_status'] = ['neq', 2];
            $event              = $order->where($emap)->getField('event_id');
            $need_add           = $event ? false : true;

            $id = $order->where($map)->save($data);
            $id = $order_id ?: 0;
        } else {
            $id       = $order->add($data);
            $need_add = true;
        }

        //购买记录/订单，添加失败
        if (!$id) {
            return 4;
        } else {
            session('last_order_album_' . $uid, $id);
        }

        // 存在活动，添加活动销售量
        if ($need_add && isset($prices['eprice'])) {
            D('ZyCourseEvents', 'classroom')->dealRestCount($album_id, 3);
        }

        if (isset($ext_data['price'])) {
            $album['price'] = $ext_data['price'];
        }

        $split_status = $this->addSplit($id, $uid, $album, $album['price'], 'album', [], $mount_id);
        if (!$split_status) {
            //创建订单明细流水失败 并删除此订单
            M('ZyOrderAlbum')->where(array('id' => $id))->delete();
            return $split_status;
        } else {
            $data['coupon_id'] && M('coupon_user')->where(['id' => $data['coupon_id']])->setField('status', 2);
            return true;
        }
    }

    /**
     * 在线直接购买单个班级
     * @param string $uid          购买用户ID
     * @param string $video_id     课程ID
     * @param array  $ext_data     课程扩展参数
     * @param string $mount_id     挂载机构ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:可以直接观看，可能的原因是用户自己发布的，用户为管理员，价格为0，已经购买过了
     * 2:找不到班级
     * 3:班级下没有课程
     * 4:购买记录/订单，添加失败
     */
    public function buyOnlineClasses($uid, $classes_id, $ext_data = array(), $ext_mount, $asb)
    {
        $mount_id = $ext_mount[0];
        $agent_id = $ext_mount[1];

        $time = time();
        //取得课程
        $classes = M('zy_video')->where(array(
            'id'          => $classes_id,
            'is_del'      => 0,
            'is_activity' => ['in', '1,5,6,7'],
            'type'        => 6,
            'listingtime' => array('lt', $time),
        ))->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,
            endtime,starttime,limit_discount,term")->find();

        //找不到课程
        if (!$classes) {
            return 2;
        }

        //查询教师用户uid
        $teacher_uid = M('zy_teacher')->where(array('id' => $classes['teacher_id']))->getField('uid');
        $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');

        if (!$teacher_uid) {
            return 8;
        }

        $prices = getClassesPrice($classes_id, $uid);
        // $prices['price'] = $this->_getBgnPrice($uid, $video_id, 1, $prices);
        
        //生成状态为未支付的订单数据
        $order = D('ZyOrderCourse', 'course');
        $data  = array(
            'uid'            => $uid,
            'muid'           => $teacher_uid,
            'classes_id'     => $classes_id,
            'discount'       => isset($ext_data['price']) ? round($prices['price'] - $ext_data['price'], 2) : 0,
            'discount_type'  => in_array(intval($ext_data['dis_type']), [0, 1, 2]) ? intval($ext_data['dis_type']) : 0,
            'old_price'      => floatval($prices['eprice'] ? $prices['selPrice'] : $prices['oriPrice']),
            'price'          => floatval(isset($ext_data['price'])?$ext_data['price']:$prices['price']),
            'ctime'          => time(),
            'pay_status'     => 1,
            'is_del'         => 0,
            'mhm_id'         => $classes['mhm_id'] ?: 0, //课程机构id
            'coupon_id'      => isset($ext_data['coupon_id']) ? intval($ext_data['coupon_id']) : 0,
            'agent_mhm_id'   => $agent_id,
        );

        // 检查代理机构金额
        if ($agent_id) {
            $agent_balance = D("School", 'school')->where(['id' => $agent_id])->getField('agent_balance');
            if ($agent_balance < $data['price']) {
                return 10;
            }
        }

        $order_map = [
            'uid'            => $uid,
            'classes_id'     => $classes['id'],
            'pay_status'     => ['neq', 7],
            'course_hour_id' => 0
        ];

        $order_id  = $order->order_classes->where($order_map)->getField('id');

        if ($order_id) {
            $id = $order->order_classes->where($order_map)->save($data);
            $id = $order_id ?: 0;
        } else {
            $id = $order->order_classes->add($data);
        }

        //购买记录/订单，添加失败
        if (!$id) {
            return 4;
        } else {
            session('last_order_classes_' . $uid, $id);
        }

        $price        = isset($ext_data['price']) ? $ext_data['price'] : $prices['price'];
        $split_status = $this->addSplit($id, $uid, $classes, $price, 'classes', [], $mount_id);

        if (!$split_status) {
            //创建订单明细流水失败 并删除此订单
            M('zy_order_classes')->where(array('id' => $id))->delete();
            return $split_status;
        } else {
            $data['coupon_id'] && M('coupon_user')->where(['id' => $data['coupon_id']])->setField('status', 2);
            return true;
        }
    }

    /**
     * 在线直接购买单个班级-课时
     * @param string $uid          购买用户ID
     * @param string $video_id     课程ID
     * @param string $course_hour_id     课时ID
     * @param string $mount_id     挂载机构ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:可以直接观看，可能的原因是用户自己发布的，用户为管理员，价格为0，已经购买过了
     * 2:找不到课程
     * 4:购买记录/订单，添加失败
     * 8:课程讲师不存在
     */
    public function buyOnlineClassesHour($uid, $video_id, $course_hour_id, $ext_mount)
    {
        if ($this->checkVideoAccess($uid, $video_id, $course_hour_id)) {
            return 1;
        }

        $mount_id = $ext_mount[0];
        $agent_id = $ext_mount[1];

        $time = time();
        //取得课程
        $video = M('zy_video')->where(array(
            'id'          => $video_id,
            'is_del'      => 0,
            'is_activity' => ['in', '1,5,6,7'],
            'type'        => 6,
            'listingtime' => array('lt', $time),
        ))->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,
            endtime,starttime,limit_discount,term")->find();

        if ($course_hour_id) {
            $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id as id,course_hour_price,pid,title');
            $price            = $course_hour_info['course_hour_price'];
        }

        //找不到课程
        if (!$video || !$course_hour_info) {
            return 2;
        }

        //查询教师用户uid
        $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
        $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');

        if (!$teacher_uid) {
            return 8;
        }

        //生成状态为未支付的订单数据
        $order = D('ZyOrderCourse', 'course');

        $data = array(
            'uid'            => $uid,
            'muid'           => $teacher_uid,
            'classes_id'     => $video['id'],
            'course_hour_id' => $course_hour_id,
            'discount'       => 0,
            'discount_type'  => 0,
            'old_price'      => floatval($price),
            'price'          => floatval($price),
            'ctime'          => $time,
            'pay_status'     => 1,
            'is_del'         => 0,
            'mhm_id'         => $video['mhm_id'] ?: 0, //课程机构id
            'coupon_id'      => 0,
            'agent_mhm_id'   => $agent_id,
        );

        // 检查代理机构金额
        if ($agent_id) {
            $agent_balance = D("School", 'school')->where(['id' => $agent_id])->getField('agent_balance');
            if ($agent_balance < $data['price']) {
                return 10;
            }
        }

        $order_map = [
            'uid'            => $uid,
            'classes_id'     => $video['id'],
            'pay_status'     => ['neq', 7],
            'course_hour_id' => $course_hour_id
        ];
        $order_id  = $order->order_classes->where($order_map)->getField('id');
        if ($order_id) {
            $id = $order->order_classes->where($order_map)->save($data);
            $id = $order_id ?: 0;
        } else {
            $id = $order->order_classes->add($data);
        }

        //购买记录/订单，添加失败
        if (!$id) {
            return 4;
        }

        $split_status = $this->addSplit($id, $uid, $video, $price, 'classes', $course_hour_info, $mount_id);
        if (!$split_status) {
            //创建订单明细流水失败 并删除此订单
            M('zy_order_course')->where(array('id' => $id))->delete();
            return $split_status;
        } else {
            $data['coupon_id'] && M('coupon_user')->where(['id' => $data['coupon_id']])->setField('status', 2);
            return true;
        }
    }

    /**
     * 在线直接购买单个课程
     * @param string $uid          购买用户ID
     * @param string $video_id     课程ID
     * @param array  $ext_data     课程扩展参数
     * @param string $mount_id     挂载机构ID
     * @return mixed 成功后返回true，失败返回错误状态码
     * 错误状态一览：
     * 1:可以直接观看，可能的原因是用户自己发布的，用户为管理员，价格为0，已经购买过了
     * 2:找不到课程
     * 4:购买记录/订单，添加失败
     */
    public function buyOnlineTeacher($uid, $video_id, $ext_data = array(), $mount_id)
    {
        $mount_id = 0;
        $time     = time();
        //取得课程
        $video = M('zy_teacher_course')->where(array(
            'course_id'   => $video_id,
            'is_del'      => 0,
            'is_activity' => 1,
            'uctime'      => array('gt', $time),
        ))->find();

        //线下课价格
        $video['t_price'] = $video['v_price'] = $video['course_price'];
        $video['id']      = $video['course_id'];
        $video['uid']     = !$video['course_uid'] ? 0 : $video['course_uid'];
        $price            = getPrice($video, $uid, true, true, 4);

        if ($price['price'] <= 0) {
            return 1;
        }

        //找不到课程
        if (!$video) {
            return 2;
        }

        $error_return = $this->_errorReturn($video, 'course_line');
        if ($error_return !== false) {
            return $error_return;
        }

        ////查询教师用户uid
        //$teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
        //$teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');

        //生成状态为未支付的订单数据
        $order = M('zy_order_teacher');
        $data  = array(
            'uid'          => $uid,
            'video_id'     => $video['course_id'],
            'price'        => $ext_data['price'],
            'ctime'        => $time,
            'is_del'       => 0,
            'pay_status'   => 1,
            'mhm_id'       => $video['mhm_id'] ?: 0, //课程机构id
            'learn_status' => 0,
            'tid'          => $video['teacher_id'],
        );

        $map['uid']      = $uid;
        $map['video_id'] = $video['course_id'];

        $order_id = $order->where($map)->getField('id');

        if ($order_id) {
            $id = $order->where($map)->save($data);
            if ($id) {
                $id = $order_id;
            } else {
                $id = 0;
            }
        } else {
            $id = $order->add($data);
        }

        //购买记录/订单，添加失败
        if (!$id) {
            return 4;
        } else {
            session('last_order_line_course_' . $uid, $id);
        }

        $split_status = $this->addSplit($id, $uid, $video, $ext_data['price'], 'course_line', [], $mount_id);
        if (!$split_status) {
            //创建订单明细流水失败 并删除此订单
            M('zy_order_teacher')->where(array('id' => $id))->delete();
            return $split_status;
        } else {
            return true;
        }
    }

    private function _errorReturn($data, $pro_name)
    {
        if (OPEN_SCHOOL) {
            //取得分销比例
            $proportion = $this->getAllProportion($pro_name, $data['mhm_id']);

            //平台与机构分成与分享者分成比例为空
            if ($proportion == 1) {
                return 5;
            }

            //课程不属于机构
            if (!$data['mhm_id']) {
                return 6;
            }

            //课程属于机构
            $school_uid = D('School', 'school')->where(array('id' => $data['mhm_id']))->getField('uid');
            $school_uid = M('user')->where(array('uid' => $school_uid))->getField('uid');

            //机构管理员不存在
            if (!$school_uid) {
                return 7;
            }
        } else {
            //取得分销比例
            $proportion = $this->getAllProportion($pro_name);

            //平台与讲师分成与分享者分成比例为空
            if ($proportion == 1) {
                return 5;
            }
        }
        return false;
    }

    /**
     * 检查一个用户是否可以直接观看某个课程
     * @param integer $uid 用户ID
     * @param integer $video_id 课程ID
     * @return boolean 可以直接观看返回true，否则返回false
     */
    public function checkVideoAccess($uid, $video_id, $course_hour_id)
    {
        $time = time();
        //取得课程
        $video = D('ZyVideo', 'course')->where(array(
            'id'          => $video_id,
            'is_del'      => 0,
            'is_activity' => 1,
            'uctime'      => array('gt', $time),
            'listingtime' => array('lt', $time),
        ))->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,listingtime,uctime,limit_discount,uid,teacher_id,type")->find();

        if ($course_hour_id && $video['type'] == 1) {
            $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id,course_hour_price');

            if ($course_hour_info) {
                $is_buy_hour = D('ZyOrderCourse', 'course')->isBuyVideoHour($uid, $video_id, $course_hour_id);

                if ($is_buy_hour) {
                    return true;
                }
            }

        } else if ($course_hour_id && $video['type'] == 2) {
            $course_hour_info = D('Live', 'live')->findLiveSectionInfo($course_hour_id, 'id,subject,course_hour_price');

            if ($course_hour_info) {
                $is_buy_hour = D('ZyOrderCourse', 'course')->isBuyLiveHour($uid, $video_id, $course_hour_id);

                if ($is_buy_hour) {
                    return true;
                }
            }
        }

        //课时价格为0
        if ($course_hour_info && $course_hour_info['course_hour_price'] == 0) {
            return true;
        }

        //找不到课程
        if ($course_hour_id && !$course_hour_info || !$video) {
            return false;
        }
        //管理员
        if (model('UserGroup')->isAdmin($uid)) {
            return true;
        }
        //如果是机构管理员 该机构的课程
        if ($video['mhm_id'] && (is_school($uid) == $video['mhm_id'])) {
            return true;
        }
        $teacher_id = D('ZyTeacher', 'classroom')->getTeacherStrByMap((array('uid' => $uid)), 'id');
        //自己的课程
        if ($uid || $video['uid']) {
            if ($video['uid'] == $uid) {
                return true;
            }
        }
        if ($video['teacher_id'] || $teacher_id) {
            if ($video['teacher_id'] == $teacher_id) {
                return true;
            }
        }
        $order = D('ZyOrderCourse', 'course');
        //检查是否已经购买过了
        if ($order->isBuyVideo($uid, $video_id)) {
            return true;
        }

        $order = D('ZyOrderCourse', 'course');
        if ($order->isBuyLive($uid, $video_id)) {
            return true;
        }

        //取得价格
        $prices = getPrice($video, $uid, true, true, $video['type']);
        //限时免费和价格为0的  不需购买
        if ($prices['price'] <= 0 || $video['is_charge'] == 1) {
            return true;
        }

        return false;
    }

    /**
     * 分成明细生成
     * @param $order_id     订单id
     * @param $uid          用户id
     * @param $course_data  课程信息
     * @param $prices       价格
     * @param $pro_name     类型（course live album course_line）
     * @param $section      课时信息
     * @return mixed        成功后返回true，失败返回错误状态码
     */
    public function addSplit($order_id, $uid, $course_data, $prices, $pro_name, $section = [], $mount_id)
    {
        //找不到课程
        if (!$course_data) {
            return 2;
        }
        if (OPEN_SCHOOL) {
            //取得分销比例
            $proportion = $this->getAllProportion($pro_name, $course_data['mhm_id']); // course、live、album
            //平台与机构分成与分享者分成比例为空
            if ($proportion == 1) {
                return 5;
            }
            //课程不属于机构
            if (!$course_data['mhm_id']) {
                return 6;
            }
            //机构管理员不存在
            $school_info = D('School', 'school')->where(array('id' => $course_data['mhm_id']))->field('uid')->find();
            $school_uid  = M('user')->where(array('uid' => $school_info['uid']))->getField('uid');
            if (!$school_uid) {
                return 7;
            }
        } else {
            //取得分销比例
            $proportion = $this->getAllProportion($pro_name);

            //平台与讲师分成与分享者分成比例为空
            if ($proportion == 1) {
                return 5;
            }
        }

        if ($pro_name == 'album') {
            //获取套餐下所有的课程ID
            $video_ids       = trim(D("Album")->getVideoId($course_data['id']), ',');
            $v_map['id']     = array('in', array($video_ids));
            $v_map["is_del"] = 0;
            $album_info      = M("zy_video")->where($v_map)->field("id,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,endtime,starttime,limit_discount,type,live_type")->select();
            //套餐下所有的课程数量 套餐下没有课程
            $course_data['video_count'] = count($album_info);
        } else {
            //查询教师用户uid
            $teacher_uid = M('zy_teacher')->where(array('id' => $course_data['teacher_id']))->getField('uid');
            $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');
            //课程下讲师不存在
            if (!$teacher_uid) {
                return 8;
            }
        }

        switch ($pro_name) {
            case 'course':
                $note                  = $section ? t("购买课时：{$course_data['video_title']}-{$section['title']}。") : t("购买课程：{$course_data['video_title']}。");
                $id_name               = 'vid';
                $type                  = 0;
                $table_order           = 'zy_order_course';
                $table_split           = 'zy_split_course';
                $order_map['video_id'] = $course_data['id'];
                break;
            case 'live':
                $note                 = $section ? t("购买直播课时：{$course_data['video_title']}-{$section['subject']}。") : t("购买直播课堂：{$course_data['video_title']}。");
                $id_name              = 'lid';
                $type                 = 2;
                $table_order          = 'zy_order_live';
                $table_split          = 'zy_split_live';
                $order_map['live_id'] = $course_data['id'];
                break;
            case 'album':
                $note        = t("购买套餐：{$course_data['album_title']}。");
                $id_name     = 'aid';
                $type        = 1;
                $table_order = 'zy_order_album';
                $table_split = 'zy_split_album';
                break;
            case 'course_line':
                $note        = t("购买线下课程：{$course_data['course_name']}。");
                $id_name     = 'vid';
                $type        = 3;
                $table_order = 'zy_order_teacher';
                $table_split = 'zy_split_teacher';
                break;
            case 'classes':
                $section && $section_name = $section['pid'] == 0 ? '科目':'课时'; 
                $note        = $section ? t("购买班级{$section_name}：{$course_data['video_title']}-{$section['title']}。") : t("购买班级课程：{$course_data['video_title']}。");
                $id_name     = 'vid';
                $type        = 6;
                $table_order = 'zy_order_classes';
                $table_split = 'zy_split_classes';
                break;
        }

        //生成订单分成详细 取得价格
        $prices             = floatval($prices);
        $data['status']     = 0;
        $data['is_del']     = 0;
        $data['order_id']   = $order_id;
        $data['uid']        = intval($uid); //购买用户ID
        $data['mhm_id']     = intval($course_data['mhm_id']) ?: 0; //课程所属机构id
        $data[$id_name]     = $pro_name == 'course_line' ? intval($course_data['course_id']) : intval($course_data['id']); //所购买点播课程的id
        $data['section_id'] = $section['id'] ?: 0;
        $data['note']       = $note;
        $data['sum']        = $prices; //购买金额

        // 分成
        // 课程机构
        $data['sid'] = $school_uid;
        $school_sum  = $data['school_sum']  = round($prices * $proportion['pas_school'], 2);

        // 挂载
        $data['mount_id']  = $mount_id ?: 0;
        $data['mount_sum'] = $mount_sum = $mount_id ? round($prices * $proportion['pas_mount'], 2) : 0;

        // 讲师
        $data['st_id'] = $teacher_uid;
        $teacher_sum   = $data['school_teacher_sum']   = round($prices * $proportion['pas_teacher'], 2);

        //取得分享者
        $vsu_map['tmp_id']   = session_id();
        $vsu_map['type']     = $type;
        $vsu_map['video_id'] = $course_data['id'];
        $share_uid           = M('zy_video_share_user')->where($vsu_map)->order('ctime desc')->getField('uid');

        // 如果分享者有且不为平台管理员、课程所属机构管理员和教师
        if ($share_uid && $share_uid != 1 && !is_admin($share_uid) && $share_uid != $school_uid && $share_uid != $teacher_uid) {
            $data['share_id']  = $share_uid; //获得平台分享者用户id
            $data['share_sum'] = $share_sum = round($prices * $proportion['pas_share'], 2); //平台分享者的金额
        }

        // 判断是否存在上级
        $where        = ['is_active' => 1, 'is_audit' => 1, 'is_init' => 1, 'is_del' => 0, 'uid' => $uid];
        $binding_uid  = model("User")->where($where)->getField('binding_uid');
        $where['uid'] = $binding_uid;
        $up_uid       = model("User")->where($where)->getField('uid');

        // 分销
        if ($up_uid) {
            $data['relation_sum']     = round($prices * ($proportion['pas_first'] + $proportion['pas_second']), 2);
            $data['relation_percent'] = $proportion['pas_first'] . ':' . $proportion['pas_second'];
        }

        // 扣掉机构、讲师、挂载、分享者的金额总和
        $platform_sum         = ($prices * 100 - $teacher_sum * 100 - $school_sum * 100 - $mount_sum * 100 - $share_sum * 100) / 100;
        $data['pid']          = 1; //获得平台分成的管理员用户id
        $data['platform_sum'] = $platform_sum; //平台手续费(包含分销)
        $data['ctime']     = time();

        $map['uid']        = intval($uid); //购买用户ID
        $map[$id_name]     = $pro_name == 'course_line' ? intval($course_data['course_id']) : intval($course_data['id']); //所购买课程的id(包括点播、直播、套餐)
        $map['section_id'] = $section['id'] ?: 0;
        $map['is_del']     = 0;

        if ( in_array($pro_name, ['course', 'live', 'classes']) ) {
            $order_map['uid']        = intval($uid);
            $order_map['pay_status'] = 7;
            $die_order_id            = M($table_order)->where($order_map)->getField('id');
        } else {
            $die_order_id = false;
        }

        $split_video = M($table_split)->where($map)->getField('id');

        if ($split_video && !$die_order_id) {
            $res = M($table_split)->where($map)->save($data);
        } else {
            $res = M($table_split)->add($data);
        }

        if ($res) {
            return true;
        } else {
            //创建订单明细流水失败 并删除此订单
            M($table_order)->where(array('id' => $order_id))->delete();
            return 13;
        }
        exit; //新版结束
    }

    /**
     * 取得平台/机构配置的所有分成比例
     * @param $type 比例类型
     * @param $school_id 机构id
     * @return array 所有分成比例
     */
    private function getAllProportion($type, $school_id)
    {
        if (OPEN_SCHOOL) {  // 多机构
            // 机构单独分成比例配置
            $school_proportion = M('school_divideinto')->where(['mhm_id' => $school_id, "{$type}_status" => 1])->field('course, live, album, course_line, classes')->find();

            if ($school_proportion) {
                $old_proportion = $school_proportion;
            } else {
                $utype          = $type == 'course_line' ? 'CourseLine' : $type;
                $old_proportion = model('Xdata')->get("admin_Config:divideInto" . ucwords($utype) . "Config");
            }

            //分成比例
            $old_proportion = array_filter(explode(':', $old_proportion[$type]));
            if (empty($old_proportion)) {
                return 1;
            }

            $proportion['pas_platform'] = floatval($old_proportion[0] / 100); //平台
            $proportion['pas_school']   = floatval($old_proportion[1] / 100); //机构

            if ($type == 'course_line') { // 线下课
                $proportion['pas_teacher'] = floatval($old_proportion[2] / 100); //讲师
                $proportion['pas_share']   = floatval($old_proportion[3] / 100); //分享者
                $proportion['pas_first']   = floatval($old_proportion[4] / 100); //一级分销
                $proportion['pas_second']  = floatval($old_proportion[5] / 100); //二级分销
            } elseif ($type == 'album') { // 套餐
                $proportion['pas_mount']  = floatval($old_proportion[2] / 100); //挂载机构
                $proportion['pas_first']  = floatval($old_proportion[3] / 100); //一级分销
                $proportion['pas_second'] = floatval($old_proportion[4] / 100); //二级分销
            } else { // 点播、直播、班级
                $proportion['pas_teacher'] = floatval($old_proportion[2] / 100); //讲师
                $proportion['pas_mount']   = floatval($old_proportion[3] / 100); //挂载机构
                $proportion['pas_share']   = floatval($old_proportion[4] / 100); //分享者
                $proportion['pas_first']   = floatval($old_proportion[5] / 100); //一级分销
                $proportion['pas_second']  = floatval($old_proportion[6] / 100); //二级分销
            }
        } else {    // 单机构
            unset($school_id);
            $utype          = $type == 'course_line' ? 'CourseLine' : $type;
            $old_proportion = model('Xdata')->get("admin_Config:divideInto" . ucwords($utype) . "Config");

            $old_proportion = array_filter(explode(':', $old_proportion[$type]));
            if (empty($old_proportion)) {
                return 1;
            }

            if ($type != 'album') {
                $proportion['pas_platform'] = floatval($old_proportion[0] / 100); // 平台
                $proportion['pas_teacher']  = floatval($old_proportion[1] / 100); // 讲师
                $proportion['pas_share']    = floatval($old_proportion[2] / 100); // 分享者
                $proportion['pas_first']    = floatval($old_proportion[3] / 100); // 一级分销
                $proportion['pas_second']   = floatval($old_proportion[4] / 100); // 二级分销
            } else {
                $proportion['pas_platform'] = floatval($old_proportion[0] / 100); // 平台
                $proportion['pas_first']    = floatval($old_proportion[1] / 100); // 一级分销
                $proportion['pas_second']   = floatval($old_proportion[2] / 100); // 二级分销
            }
        }

        return $proportion;
    }

    /**
     * 购买课程成功 修改购买支付状态以及生成分成明细、每个人分成
     */
    public function buyOperating($vid, $out_trade_no, $vtype, $course_hour_id)
    {
        $time               = time();
        $data['ptime']      = $time;
        $data['pay_status'] = 3;
        $data['rel_id']     = $out_trade_no ? $out_trade_no : 0;
        $this_mid           = D('ZyRecharge', 'classroom')->where('pay_pass_num = ' . $out_trade_no)->getField('uid');
        // file_put_contents('xcx_buy.txt', $vid . '/' . $vtype . '/' . $course_hour_id . '/' . $out_trade_no);
        //修改订单支付类型并更新订单数量
        if ($vtype == 'zy_video') {
            $order   = D('ZyOrderCourse', 'course');
            $table   = M('zy_order_course');
            $pay_map = $order->_CourseOrderMap(intval($this_mid), $vid, $course_hour_id);

            //查询课时信息，如果有则走课时购买
            $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id,title,course_hour_price');
            // file_put_contents('xcx_hour_sql.txt', D()->getLastSql());
            if ($course_hour_id && $course_hour_info) {
                $table->where($pay_map)->save($data);
                // file_put_contents('xcx_order_sql.txt', M()->getLastSql());
                $pay_info = $table->where($pay_map)->field('id,pay_status,price,agent_mhm_id')->find();

                //课时购买操作完成发送消息等处理
                // $buy_course_hour_res= $this->buyCourseHourOperating($vid,$vtype,$this_mid,$course_hour_info,$pay_info);

                // return $buy_course_hour_res;
            } else {
                $term               = M('zy_video')->where(array('id' => $vid))->getField('term');
                $data['term']       = $term ?: 0;
                $data['time_limit'] = $term ? $time + (86400 * floatval($term)) : 0;

                // 检查拼团 order条件是查找同一用户拼团失败后再开团生成的最新订单
                $asb_id                        = $table->where($pay_map)->order('id DESC')->getField('asb_id');
                if($asb_id){
                    $data['pay_status'] = 9;
                    $pay_map['asb_id']  = $asb_id;
                }
                //
                $re = $table->where($pay_map)->save($data);

                if ($asb_id && false !== $re) {
                    $this->_asbSet($asb_id, $this_mid, $table, $pay_map);
                }

                $pay_info = M('zy_order_course')->where($pay_map)->field('id,uid,pay_status,price,agent_mhm_id')->find();

                M('zy_video')->where(array('id' => $vid))->setInc('video_order_count');
                // M('zy_video')->where(array('id' => $vid))->setInc('video_order_count_mark');

                //禁用所有的已产生的课时
                $pay_map['course_hour_id'] = ['neq', 0];
                $pay_map['pay_status']     = 1;
                $data['is_del']            = 1;

                $table->where($pay_map)->save($data);
            }
        } elseif ($vtype == 'zy_album') {
            $table   = M('zy_order_album');
            $pay_map = array('uid' => intval($this_mid), 'album_id' => $vid);

            // 检查拼团 order条件是查找同一用户拼团失败后再开团生成的最新订单
            $asb_id                        = $table->where($pay_map)->order('id DESC')->getField('asb_id');
            $asb_id && $data['pay_status'] = 9;
            //
            $re = $table->where($pay_map)->save($data);

            if ($asb_id && false !== $re) {
                $this->_asbSet($asb_id, $this_mid, $table, $pay_map);
            }

            $pay_info = $table->where($pay_map)->field('id,uid,pay_status,price,agent_mhm_id')->find();

            M('album')->where(array('id' => $vid))->setInc('order_count');

            $video_ids              = trim(D('Album', 'course')->getVideoId($vid), ',');
            $album_course_map['id'] = array('in', array($video_ids));

            M('zy_video')->where($album_course_map)->setInc('video_order_count');
        } elseif ($vtype == 'zy_live') {
            $order   = D('ZyOrderCourse', 'course');
            $table   = M('zy_order_live');
            $pay_map = $order->_LiveOrderMap(intval($this_mid), $vid, $course_hour_id);

            //查询课时信息，如果有则走课时购买
            $course_hour_info = D('Live', 'live')->findLiveSectionInfo($course_hour_id, 'id,subject,course_hour_price');

            if ($course_hour_id && $course_hour_info) {
                M('zy_order_live')->where($pay_map)->save($data);

                $pay_info = M('zy_order_live')->where($pay_map)->field('id,pay_status,price,agent_mhm_id')->find();

                //课时购买操作完成发送消息等处理
                // $buy_live_hour_res = $this->buyCourseHourOperating($vid,$vtype,$this_mid,$course_hour_info,$pay_info);

                // return $buy_live_hour_res;
            } else {
                $term               = M('zy_video')->where(array('id' => $vid))->getField('term');
                $data['term']       = $term ?: 0;
                $data['time_limit'] = $term ? $time + (86400 * floatval($term)) : 0;

                // 检查拼团 order条件是查找同一用户拼团失败后再开团生成的最新订单
                $asb_id                        = $table->where($pay_map)->order('id DESC')->getField('asb_id');
                if($asb_id){
                    $data['pay_status'] = 9;
                    $pay_map['asb_id']  = $asb_id;
                }
                //
                $re = $table->where($pay_map)->save($data);

                if ($asb_id && false !== $re) {
                    $this->_asbSet($asb_id, $this_mid, $table, $pay_map);
                }

                $pay_info = $table->where($pay_map)->field('id,uid,pay_status,price,agent_mhm_id')->find();

                M('zy_video')->where(array('id' => $vid))->setInc('video_order_count');
                // M('zy_video')->where(array('id' => $vid))->setInc('video_order_count_mark');

                //禁用所有的已产生的课时
                $pay_map['course_hour_id'] = ['neq', 0];
                $pay_map['pay_status']     = 1;
                $data['is_del']            = 1;

                $table->where($pay_map)->save($data);
            }
        } elseif ($vtype == 'zy_line_course') {
            M('zy_order_teacher')->where(array('uid' => intval($this_mid), 'video_id' => $vid))->save($data);
            $pay_info = M('zy_order_teacher')->where(array('uid' => intval($this_mid), 'video_id' => $vid))->field('id,uid,pay_status')->find();

            M('zy_teacher_course')->where(array('course_id' => $vid))->setInc('course_order_count');
            // M('zy_teacher_course')->where(array('course_id' => $vid))->setInc('course_order_count_mark');
        } elseif ($vtype == 'exams') {
            M('exams_paper_order')->where(array('uid' => intval($this_mid), 'paper_id' => $vid))->save($data);
            $pay_info = M('exams_paper_order')->where(array('uid' => intval($this_mid), 'paper_id' => $vid))->field('id,pay_status')->find();
        } else if ($vtype == 'zy_classes') {
            $order              = D('ZyOrderCourse', 'course');
            $table              = M('zy_order_classes');
            $course_hour_id     = $course_hour_id?:0;
            $pay_map            = [
                'uid'            => intval($this_mid),
                'classes_id'     => $vid,
                'pay_status'     => ['neq', 7],
                'course_hour_id' => $course_hour_id,
            ];
            //查询课时信息，如果有则走课时购买
            $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'zy_video_section_id,title,course_hour_price');
            if ($course_hour_id && $course_hour_info) {
                $table->where($pay_map)->save($data);

                $pay_info = $table->where($pay_map)->field('id,pay_status,price,agent_mhm_id')->find();

                //课时购买操作完成发送消息等处理
                // $buy_live_hour_res = $this->buyCourseHourOperating($vid,$vtype,$this_mid,$course_hour_info,$pay_info);

                // return $buy_live_hour_res;
            } else {
                $term               = M('zy_video')->where(array('id' => $vid))->getField('term');
                $data['term']       = $term ?: 0;
                $data['time_limit'] = $term ? $time + (86400 * floatval($term)) : 0;

                // 检查拼团 order条件是查找同一用户拼团失败后再开团生成的最新订单
                $asb_id                        = $table->where($pay_map)->order('id DESC')->getField('asb_id');
                $asb_id && $data['pay_status'] = 9;
                //
                $re = $table->where($pay_map)->save($data);

                if ($asb_id && false !== $re) {
                    $this->_asbSet($asb_id, $this_mid, $table, $pay_map);
                }

                $pay_info = $table->where($pay_map)->field('id,uid,pay_status,price,agent_mhm_id')->find();

                M('zy_video')->where(array('id' => $vid))->setInc('video_order_count');
                // M('zy_video')->where(array('id' => $vid))->setInc('video_order_count_mark');

                //禁用所有的已产生的课时
                $pay_map['course_hour_id'] = ['neq', 0];
                $pay_map['pay_status']     = 1;
                $data['is_del']            = 1;

                $table->where($pay_map)->save($data);
            }
        }

        if (in_array($pay_info['pay_status'], [3, 9])) {
            // 代理机构扣除代理金
            if ($pay_info['agent_mhm_id']) {
                $sql = "UPDATE `" . C("DB_PREFIX") . "school` SET `agent_balance` = `agent_balance` - " . $pay_info['price'] . " WHERE ( `id` = " . $pay_info['agent_mhm_id'] . " )";
                M()->execute($sql);
            }

            // 分成
            $map['uid']      = intval($this_mid); //购买用户ID
            $map['order_id'] = intval($pay_info['id']); //关联的订单id
            $map['is_del']   = 0;

            $v_data['status'] = 1; //分成流水订单状态
            $v_data['ltime']  = $time;
            if ($vtype == 'zy_video') {
                $map['section_id'] = $course_hour_id ?: 0;
                $map['vid']        = intval($vid);
                $split_video       = M('zy_split_course')->where($map)->order('id desc')->save($v_data);
            } elseif ($vtype == 'zy_album') {
                $map['aid']  = intval($vid);
                $split_video = M('zy_split_album')->where($map)->order('id desc')->save($v_data);
            } elseif ($vtype == 'zy_live') {
                $map['section_id'] = $course_hour_id ?: 0;
                $map['lid']        = intval($vid);
                $split_video       = M('zy_split_live')->where($map)->order('id desc')->save($v_data);
            } elseif ($vtype == 'zy_line_course') {
                $map['vid']  = intval($vid);
                $split_video = M('zy_split_teacher')->where($map)->order('id desc')->save($v_data);
            } elseif ($vtype == 'zy_classes') {
                // 班级课分成功能暂时未做
                $map['section_id'] = $course_hour_id ?: 0;
                $map['vid']        = intval($vid);
                $split_video       = M('zy_split_classes')->where($map)->order('id desc')->save($v_data);
            }

            $map['status'] = 1;
            if (false !== $split_video) {
                $s['uid'] = $this_mid;
                $split    = D('ZySplit', 'classroom');

                if ($vtype == 'zy_video') {
                    //添加多条流水记录 并给分成用户加钱 通知购买用户
                    $split->addVideoFlows($map, 5, 'zy_video_order');

                    $video_order_info = M('zy_order_course')->where(array('uid' => intval($this_mid), 'video_id' => $vid))->field('term,time_limit')->find();

                    if ($video_order_info['term']) {
                        $video_order_info['time_limit'] = date('Y-m-d H:i:s', $video_order_info['time_limit']);
                        $ses_info                       = "，该课程的有效天数为{$video_order_info['term']}天,有效期截至：{$video_order_info['time_limit']}，请您务必在有效期内尽快学习";
                    }
                    $video_info = M('zy_video')->where(array('id' => $vid))->field('video_title,teacher_id')->find();
                    $s['title'] = "购买课程成功";
                    $s['body']  = "成功购买课程：{$video_info['video_title']}" . $ses_info;

                    //添加积分操作
                    $credit = M('credit_setting')->where(array('id' => 2, 'is_open' => 1))->field('id,name,score,count')->find();
                    if ($credit['score'] > 0) {
                        $ctype = 6;
                        $note  = '购买课程获得的积分';
                    }
                    model('Credit')->addUserCreditRule($this_mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
                } elseif ($vtype == 'zy_album') {
                    //添加多条流水记录 并给分成用户加钱 通知购买用户
                    /*$album_course_map["is_del"] = 0;

                    $album_info = M("zy_video")->where($album_course_map)->field("id,uid,video_title,mhm_id,v_price,t_price,type,term")->select();

                    $pay_data = [
                        'pay_status'     => 3,
                        'order_album_id' => $vid,
                        'rel_id'         => $data['rel_id'],
                        'ptime'          => $time,
                        'discount_type'  => 0,
                        'price'          => 0.00,
                    ];

                    foreach ($album_info as $key => $video) {
                        //如果已经购买 则销毁，已有订单则改为支付
                        $vtype  = $video['type'];
                        $to_arr = [
                            1 => ["zy_order_course", 'video_id'],
                            2 => ["zy_order_live", 'live_id'],
                        ];
                        $po_map = [
                            'uid'              => $this_mid,
                            $to_arr[$vtype][1] => $video['id'],
                        ];
                        $pay_status = M($to_arr[$vtype][0])->where($po_map)->field('id,pay_status')->find();
                        if (in_array($pay_status['pay_status'], [3, 6, 9])) {
                            unset($video);
                        } elseif (in_array($pay_status['pay_status'], [1, 2, 5])) { // 7
                            $pay_data['term']       = $video['term'];
                            $pay_data['time_limit'] = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                            M($to_arr[$vtype][0])->where(array('uid' => $this_mid, 'id' => $pay_status['id']))->save($pay_data);
                            unset($video);
                        }
                        $album_info[$key] = $video;
                    }
                    $album_info = array_filter($album_info);

                    $insert_live_value   = "";
                    $insert_course_value = "";

                    foreach ($album_info as $key => $video) {
                        $video['term'] = $video['term'] ?: 0;
                        $time_limit    = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;
                        $ins_sta       = $asb_id ? 9 : 3;
                        if ($video['type'] == 2) {
                            $insert_live_value .= "('{$this_mid}','{$video['id']}','{$video['t_price']}','0.00','0','0','{$vid}','0','{$ins_sta}','{$time}','{$video['mhm_id']}','{$time}','0','{$data['rel_id']}',{$video['term']},{$time_limit}),";
                        } else {
                            $insert_course_value .= "('{$this_mid}','{$video['uid']}','{$video['id']}','{$video['v_price']}','{$video['v_price']}','0','0','{$vid}','0','{$ins_sta}','{$time}','{$video['mhm_id']}','{$time}','0','{$data['rel_id']}',{$video['term']},{$time_limit}),";
                        }
                    }

                    if ($insert_live_value) {
                        $live_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_live (`uid`,`live_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`learn_status`,`pay_status`,`ptime`,`mhm_id`,`ctime`,`is_del`,`rel_id`,`term`,`time_limit`) VALUE " . trim($insert_live_value, ',');
                        M()->execute($live_order_sql) ? true : false;
                    }
                    if ($insert_course_value) {
                        $course_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_course (`uid`,`muid`,`video_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`learn_status`,`pay_status`,`ptime`,`mhm_id`,`ctime`,`is_del`,`rel_id`,`term`,`time_limit`) VALUE " . trim($insert_course_value, ',');
                        M()->execute($course_order_sql) ? true : false;
                    }*/

                    $split->addVideoFlows($map, 5, 'zy_album_order');

                    $album_title = M('album')->where(array('id' => $vid))->getField('album_title');
                    $s['title']  = "购买套餐成功";
                    $s['body']   = "成功购买套餐：{$album_title}";

                    //添加积分操作
                    $credit = M('credit_setting')->where(array('id' => 16, 'is_open' => 1))->field('id,name,score,count')->find();
                    if ($credit['score'] > 0) {
                        $ctype = 6;
                        $note  = '购买套餐获得的积分';
                    }
                    model('Credit')->addUserCreditRule($this_mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
                } elseif ($vtype == 'zy_live') {
                    //添加多条流水记录 并给分成用户加钱 通知购买用户
                    $split->addVideoFlows($map, 5, 'zy_live_order');

                    $video_info = M('zy_video')->where(array('id' => $vid))->field('video_title,teacher_id')->find();
                    $s['title'] = "购买直播课堂成功";
                    $s['body']  = "成功购买直播课堂：{$video_info['video_title']}";

                    //添加积分操作
                    $credit = M('credit_setting')->where(array('id' => 10, 'is_open' => 1))->field('id,name,score,count')->find();
                    if ($credit['score'] > 0) {
                        $ctype = 6;
                        $note  = '购买直播获得的积分';
                    }
                    model('Credit')->addUserCreditRule($this_mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
                } elseif ($vtype == 'zy_line_course') {
                    //添加多条流水记录 并给分成用户加钱 通知购买用户
                    $split->addVideoFlows($map, 5, 'zy_teacher_order');

                    $video_info = M('zy_teacher_course')->where(array('course_id' => $vid))->field('course_name,teacher_id')->find();
                    $s['title'] = "购买线下课程成功";
                    $s['body']  = "成功购买线下课程：" . "<a href='" . U('course/LineClass/view', array('id' => $vid)) . "' target='_blank'>{$video_info['course_name']}</a>";

                    //给老师发系统消息
                    $userInfo     = model('User')->getUserInfo($this_mid);
                    $tea['uid']   = M('zy_teacher')->where(array('id' => $video_info['teacher_id']))->getField('uid');
                    $tea['title'] = "用户已成功预约你的线下课程";
                    $tea['body']  = "用户" . "<a href='" . U('course/UserShow/index', array('uid' => $this_mid)) . "' target='_blank' color='#333'>“{$userInfo['uname']}”</a>" . "已成功预约你的线下课程：" . "<a href='" . U('course/LineClass/view', array('id' => $vid)) . "' target='_blank'>{$video_info['course_name']}</a>";
                    $tea['ctime'] = $time;
                    model('Notify')->sendMessage($tea);

                    //添加积分操作
                    $credit = M('credit_setting')->where(array('id' => 30, 'is_open' => 1))->field('id,name,score,count')->find();
                    if ($credit['score'] > 0) {
                        $ctype = 6;
                        $note  = '预约讲师获得的积分';
                    }
                    model('Credit')->addUserCreditRule($this_mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
                } elseif ($vtype == 'zy_classes') {
                    //添加多条流水记录 并给分成用户加钱 通知购买用户
                    $split->addVideoFlows($map, 5, 'zy_classes_order');

                    $video_order_info = M('zy_order_classes')->where(array('uid' => intval($this_mid), 'classes_id' => $vid))->field('term,time_limit')->find();

                    if ($video_order_info['term']) {
                        $video_order_info['time_limit'] = date('Y-m-d H:i:s', $video_order_info['time_limit']);
                        $ses_info                       = "，该班级课的有效天数为{$video_order_info['term']}天,有效期截至：{$video_order_info['time_limit']}，请您务必在有效期内尽快学习";
                    }
                    $video_info = M('zy_video')->where(array('id' => $vid))->field('video_title,teacher_id')->find();
                    $s['title'] = "购买班级课程成功";
                    $s['body']  = "成功购买班级课程：{$video_info['video_title']}" . $ses_info;

                    //添加积分操作
                    $credit = M('credit_setting')->where(array('id' => 2, 'is_open' => 1))->field('id,name,score,count')->find();
                    if ($credit['score'] > 0) {
                        $ctype = 6;
                        $note  = '购买班级课程获得的积分';
                    }
                    model('Credit')->addUserCreditRule($this_mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
                }
                $s['ctime'] = $time;
                model('Notify')->sendMessage($s);
                return 1; //购买成功
            } elseif ($vtype == 'exams') {
                return 1; //购买成功
            } else {
                return 0; //购买失败
            }
        } else {
            return 0; //购买失败
        }
    }

    private function _asbSet($asb_id, $this_mid, $table, $pay_map)
    {
        // 活动
        $c_map = array('id' => $asb_id, 'uid' => $this_mid);
        $j_map = array('asb_id' => $asb_id, 'uid' => $this_mid);
        // 拼团
        if (M('zy_assemble')->where($c_map)->getField('id')) {
            // 存在开团
            M('zy_assemble')->where($c_map)->save(['status' => 1]);
        } elseif ($asb = M('zy_assemble_data')->where($j_map)->find()) {
            // 用户参团
            M('zy_assemble_data')->where($j_map)->save(['status' => 1]);
            $sql = "UPDATE " . C('DB_PREFIX') . "zy_assemble SET `join_count`=`join_count`+1 WHERE `id`=" . $asb['asb_id'];
            M()->execute($sql);
            // 检查拼团成功
            $is_complete = M('zy_assemble')->where(['id' => $asb['asb_id'], '_string' => '`total_count`<=`join_count`'])->getField('id');
            if ($is_complete) {
                $table->where(['asb_id' => $asb['asb_id']])->save(['pay_status' => 3]);
            }
        }
    }

    //课时购买回调
    public function buyCourseHourOperating($vid, $vtype, $this_mid, $course_hour_info, $pay_info)
    {

        if ($pay_info['pay_status'] == 3) {
            $video_info = M('zy_video')->where(array('id' => $vid))->field('video_title,teacher_id')->find();
            if (in_array($vtype, ['zy_video', 'zy_classes'])) {
                $s['uid']   = $this_mid;
                $s['title'] = "购买课程-课时成功";
                $s['body']  = "成功购买课程-课时：{$video_info['video_title']} - {$course_hour_info['title']}";

                $s['ctime'] = time();
                model('Notify')->sendMessage($s);
                return 1; //购买成
            } else if ($vtype == 'zy_live') {
                $s['uid']   = $this_mid;
                $s['title'] = "购买直播课程-课时成功";
                $s['body']  = "成功购买直播课程-课时：{$video_info['video_title']} - {$course_hour_info['subject']}";

                $s['ctime'] = time();
                model('Notify')->sendMessage($s);
                return 1; //购买成功
            } else {
                return 0; //购买失败
            }
        } else {
            return 0; //购买失败
        }

    }

    /**
     * 获取挂载课程所获得的金额
     * @param $price        价格
     * @param $type         类型 course、live、album
     * @param $school_id    机构id
     * @return array 所有分成比例
     */
    public function getMountPrice($price, $type, $school_id)
    {
        $proportion = $this->getAllProportion($type, $school);
        return number_format($price * $proportion['pas_mount'], 2);
    }
}
