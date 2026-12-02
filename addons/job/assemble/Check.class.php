<?php
namespace Job\assemble;

use Eduline\Queue;
use Eduline\queue\Job;

class Check
{
    /**
     * 计划任务
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-07-01
     */
    public function fire()
    {
        $map = [
            'status'    => 1,                               // 开团成功
            'ltime'     => ['lt',time()],                   // 有效期失效
            '_string'   => '`join_count` < `total_count`',  // 未拼团成功
        ];
        $data = M('zy_assemble')->where($map)->select();
        // file_put_contents('assemble.txt',json_encode($data).PHP_EOL, FILE_APPEND);
        // 订单表数组
        $tbl_arr = [
            1 => 'zy_order_course',
            2 => 'zy_order_live',
            3 => 'zy_order_album',
        ];
        foreach ($data as $k=>$v) {
            // 活动的课程类型
            $c_type = M('zy_course_events')->where(['event_id'=>$v['event_id']])->getField('course_type');
            // 订单条件
            $order_map = [
                'asb_id' => $v['id'],
                // 'uid'    => $v['uid'],
            ];
            // 订单ID
            $order_id = M($tbl_arr[$c_type])->where($order_map)->getField('id');
            // 退款
            if($order_id){
                $refund = $this->refund($order_id, str_replace('zy_order_', '', $tbl_arr[$c_type]));
                // 退款成功删除此数据
                if($refund){
                    M('zy_assemble')->where(['id'=>$v['id']])->delete();
                    // file_put_contents('assemble_refund.txt',json_encode($v['id'] . '/' . date("Y-m-d H:i", time())).PHP_EOL, FILE_APPEND);
                }
            }
        }     
    }
    /** 退款
     * @param   $id         订单ID
     * @param   $order_type 课程类型
     * @return  退款成功状态
     */
    public function refund($id, $order_type)
    {
        //根据类型判断订单相关信息
        if ($order_type == 'course') {
            $table = "zy_order_course";
            $cid   = 'video_id';
            $note  = "点播：";
        } elseif ($order_type == 'album') {
            $table = "zy_order_album";
            $cid   = 'album_id';
            $note  = "班级：";
        } elseif ($order_type == 'live') {
            $table = "zy_order_live";
            $cid   = 'live_id';
            $note  = "直播：";
        }
        // 订单信息
        $o_info    = M($table)->where(['id'=>$id, 'pay_status'=>['neq',5]])->field('id,uid,rel_id,pay_status,' . $cid)->find();
        // 支付信息
        $r_info = M('zy_recharge')->where(['pay_pass_num' => $o_info['rel_id']])->find();
        // 退款状态
        if ($r_info['pay_type'] == 'alipay') {
            $refund_status = $this->_aliRefundSta($r_info);
        } elseif ( in_array($r_info['pay_type'], ['wxpay', 'app_wxpay']) ) {
            $htime = time();
            $refund_status = $this->_wxRefundSta($r_info, $htime);
        } elseif ($r_info['pay_type'] == 'lcnpay') {
            $refund_status = $this->_lcnRefundSta($r_info, $table, $cid, $o_info, $note);
            $htime = time();
        }
        // file_put_contents('pay_status.txt', json_encode("$pay_status/" . date("Y-m-d H:i", $htime)).PHP_EOL, FILE_APPEND);
        // 退款成功
        if ($refund_status) {
            // 修改订单支付状态
            $re =  M($table)->where('id =' . $id)->save(['pay_status' => 5]);
            // file_put_contents('pay_status5.txt', json_encode("$re/" . date("Y-m-d H:i", $htime)).PHP_EOL, FILE_APPEND);
            
            M('zy_order_refund')->where(['order_id' => $id])->save(['refund_status' => 1, 'htime' => $htime]);
            // 班级订单需要删除相应的课程订单状态
            if($table == 'zy_order_album'){
                $this->_delAlbumCourseOrder($o_info);
            }
            // 添加多条流水记录
            $flow_re = $this->_addFlows($o_info, $cid, $table);
            // file_put_contents('flow_re.txt', json_encode("$flow_re/" . time() . '/' . date("Y-m-d H:i", $htime)).PHP_EOL, FILE_APPEND);
            if($flow_re){
                // 删除拼团订单
                M($table)->where('id =' . $id)->delete();
            }
            // 发送退款成功信息
            $this->_sendRefundMsg($order_type, $o_info, $note);
            //积分操作
            $this->_dealWithCredit($order_type, $o_info['uid']);
            return true;
        }else{
            return false;
        }
    }
    /**
     * 支付宝退款状态
     */
    private function _aliRefundSta($r_info)
    {
        //设置支付的Data信息
        $bizcont['refund_amount']                           = "{$r_info['money']}";
        $r_info['pay_order']    && $bizcont['trade_no']     = "{$r_info['pay_order']}";
        $r_info['pay_pass_num'] && $bizcont['out_trade_no'] = "{$r_info['pay_pass_num']}";

        $result = model('AliPay')->aliPayArouse($bizcont, 'refund');

        $responseNode = str_replace(".", "_", $result[0]->getApiMethodName()) . "_response";
        $resultCode   = $result[1]->$responseNode->code;
        $htime        = strtotime($result[1]->$responseNode->gmt_refund_pay);
        if (!empty($resultCode) && $resultCode == 10000) {
            return true;
        }else{
            return false;
        }
    }
    /**
     * 微信退款状态
     */
    private function _wxRefundSta($r_info, $htime)
    {
        //设置支付的Data信息
        $refund = [
            'refund_amount'  => $r_info['money'] * 100,
            "transaction_id" => "{$r_info['pay_order']}",
            "out_trade_no"   => "{$r_info['pay_pass_num']}",
            "out_refund_no"  => $htime,
        ];
        if (!$refund['transaction_id']) {
            unset($refund['out_trade_no']);
        }
        if (!$refund['out_trade_no']) {
            unset($refund['transaction_id']);
        }

        if ($r_info['pay_type'] == 'app_wxpay') {
            $from = 'api';
        }

        $res = model('WxPay')->wxRefund($refund, $from);

        if (($res['return_code'] == 'SUCCESS' && $res['result_code'] == 'SUCCESS') || $res['err_code_des'] == '订单已全额退款') {
            return true;
        }else{
            return false;
        }
    }
    /**
     * 余额退款状态
     */
    private function _lcnRefundSta($r_info, $table, $cid, $o_info, $note)
    {
        //退款返还余额并加相关流水
        $learnc = D('ZyLearnc', 'classroom')->recharge($r_info['uid'], $r_info['money']);
        if ($learnc) {
            if ( in_array($table, ['zy_order_course', 'zy_order_live']) ) {
                $note_title = M('zy_video')->where(array('id' => $o_info[$cid]))->getField('video_title');
            } else if ($table == 'zy_order_album') {
                $note_title = M('album')->where(array('id' => $o_info[$cid]))->getField('album_title');
            } else if ($table == 'zy_order_teacher') {
                $note_title = D('ZyLineClass','course')->getLineclassTitleById($o_info[$cid]);
            }
            D('ZyLearnc', 'classroom')->addFlow($r_info['uid'], 1, $r_info['money'], $note . $note_title . '退款成功,退款余额：' . $r_info['money'], $o_info['id'], $table);
            return true;
        } else {
            return false;
        }
    }
    /**
     * 删除班级内对应课程订单
     */
    private function _delAlbumCourseOrder($o_info)
    {
        // 查询班级内课程ID
        $vids = trim(D('Album','course')->getVideoId($o_info['album_id']), ',');
        // 删除对应的课程订单
        $omap['uid']            = $o_info['uid'];
        $omap['video_id']       = ['in', $vids];
        $omap['order_album_id'] = $o_info['album_id'];
        // $omap['pay_status']     = 9;

        M('zy_order_course')->where($omap)->delete();
        unset($omap['video_id']);
        $omap['live_id']        = ['in', $vids];
        M('zy_order_live')->where($omap)->delete();
    }
    /**
     * 添加多条流水记录
     */
    private function _addFlows($o_info, $field, $table)
    {
        $map['uid']    = intval($o_info['uid']); //购买用户ID
        $map['vid']    = intval($o_info[$field]);
        $map['status'] = 1;

        if($table == "zy_order_live"){
            $map['lid'] = $map['vid'];
            unset($map['vid']);
        }
        if($table == "zy_order_album"){
            $map['aid'] = $map['vid'];
            unset($map['vid']);
        }
        // file_put_contents('flows.txt', json_encode($map));
        // 添加多条流水记录 并给扣除用户分成 通知购买用户
        return D('ZySplit','classroom')->addVideoFlows($map, 0, $table);
    }
    /**
     * 发送退款成功信息
     */
    private function _sendRefundMsg($order_type, $o_info, $note)
    {
        if ($order_type == 'course') {
            $video_title = M('zy_video')->where(array('id' => $o_info['video_id']))->getField('video_title');
        } elseif ($order_type == 'album') {
            $video_title = M('album')->where(array('id' => $o_info['album_id']))->getField('album_title');
        } elseif ($order_type == 'live') {
            $video_title = M('zy_video')->where(array('id' => $o_info['live_id']))->getField('video_title');
        }

        $s['uid']   = $o_info['uid'];
        $s['title'] = "{$note}：{$video_title} 退款成功";
        $s['body']  = "您购买的{$note}：{$video_title} 退款成功。届时，您将无法继续学习该{$note}，欢迎您再次购买";
        $s['ctime'] = time();
        model('Notify')->sendMessage($s);
    }
    /**
     * 积分处理
     */
    private function _dealWithCredit($type, $uid){
        $mod    = M('credit_setting');
        $field  = 'id,name,score,count';
        $d_arr  = [
            'course'    => [41, '课程'],
            'live'      => [42, '直播'],
            'album'     => [43, '班级'],
        ];
        $map    = array('id' => $d_arr[$type][0], 'is_open' => 1);
        $credit = $mod->where($map)->field($field)->find();
        if ($credit['score'] < 0) {
            $otype = 7;
            $note  = $d_arr[$order_type][1] . '退款扣除的积分';
        }
        model('Credit')->addUserCreditRule($uid, $otype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
    }
}
