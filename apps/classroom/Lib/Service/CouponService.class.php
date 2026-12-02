<?php
namespace App\classroom\Lib\Service;

use Eduline\Service;

/**
 * @name 优惠券API
 * @author martinsun<syh@sunyonghong.com>
 * @version v1.0
 */

class CouponService extends Service
{
    protected $mod = ''; //当前操作的模型

    /**
     * 初始化模型
     */
    public function _initialize()
    {
        $this->mod      = D('Coupon');
        $this->mod->mid = $this->mid;
    }

    /**
     * @name 获取我的优惠券列表
     */
    public function getMyCouponList()
    {
        $status = (isset($this->data['status']) && is_numeric($this->status)) ? $this->status : -1;
        if ($this->type && in_array($this->type, [1, 2, 3, 4, 5])) {
            $map['type'] = (int) $this->type;
        }
        $map['uid']         = $this->mid;
        $map['coupon_type'] = 0;
        $map['etime']       = 1;
        $data               = $this->mod->getUserCouponList($map, $status, $this->count, 1);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 0, '暂时没有获得更多优惠券', 200);
        }
        return $this->parseToData($data['data'] ?: [], 1, 'success', 200);
    }

    /**
     * @name 领取优惠券
     */
    public function grantCoupon()
    {
        $this->code = t($this->code);
        if ($this->code) {
            //检测优惠券并发放,返回发放的结果状态
            $status = $this->mod->grantCouponByCode($this->code, $this->mid);
            if ($status === true) {
                return $this->parseToData([], 1, '成功领取优惠券', 200);
            } else {
                return $this->parseToData(array('error_code' => 409), 0, $this->mod->getError(), 200);
            }
        } else {
            return $this->parseToData(array('error_code' => 400), 0, '请输入合法的优惠券', 200);
        }
    }

    /*
     * @name 使用课程卡
     */
    public function useCourseCard()
    {
        $this->coupon_id = (int) $this->coupon_id ?: 0;
        $coupon          = D('Coupon')->canUse($this->coupon_id, $this->mid);
        if (!$coupon) {
            return $this->parseToData(array('error_code' => 409), 0, '该课程卡已经无法使用', 200);
        }
        $video_id = $coupon['video_id'];
        if ($coupon['video_type'] == 1) {
            $vtype      = 'zy_video';
            $pay_status = M('zy_order_course')->where(array('uid' => $this->mid, 'video_id' => $video_id))->getField('pay_status');
        } else if ($coupon['video_type'] == 2) {
            $vtype      = 'zy_live';
            $pay_status = D('ZyOrderCourse', 'course')->where(array('uid' => $this->mid, 'live_id' => $video_id))->getField('pay_status');
        } else if ($coupon['video_type'] == 6) {
            $vtype      = 'zy_classes';
            $pay_status = D('ZyOrderCourse', 'course')->order_classes->where(array('uid' => $this->mid, 'classes_id' => $video_id))->getField('pay_status');
        }
        if (!$pay_status || $pay_status == 1) {
            $res = D('ZyVideo', 'course')->addOrder($coupon['video_id'], $vtype, $coupon['coupon_id']);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '您可以直接学习该课程', 200);
        }
        if ($res == true) {
            return $this->parseToData([], 1, '课程卡使用成功', 200);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '课程卡使用失败', 200);
        }
    }

    /*
     * @name 使用会员卡
     */
    public function useVipCard()
    {
        $this->coupon_id = (int)$this->coupon_id ?: 0;

        if($this->coupon_id <= 0){
            return $this->parseToData(array('error_code' => 409), 0, '卡券未找到', 200);
        }

        $use_info = M('coupon_user')->where(['uid' => $this->mid, 'id' => $this->coupon_id])->field('id,uid,cid,stime,etime,status,is_del')->find();

        if (!$use_info) {
            return $this->parseToData(array('error_code' => 409), 0, '您未拥有该卡券', 200);
        }
        if ($use_info['etime'] <= time()) {
            return $this->parseToData(array('error_code' => 409), 0, '卡券已过期', 200);
        }
        if ($use_info['status'] != 0) {
            return $this->parseToData(array('error_code' => 409), 0, '卡券已使用', 200);
        }
        if ($use_info['is_del'] == 1) {
            return $this->parseToData(array('error_code' => 409), 0, '卡券已被禁言', 200);
        }
        $coupon = D('Coupon', 'classroom')->getCouponInfoById($use_info['cid']);

        if (!$coupon) {
            return $this->parseToData(array('error_code' => 409), 0, '该会员卡已经无法使用', 200);
        }

        if($coupon['vip_date'] <= 0){
            return $this->parseToData(array('error_code' => 409), 0, '该卡券充值天数小于0', 200);
        }

        if ($coupon['type'] == 3) {
            $time = '+' . $coupon["vip_date"] . ' days';
            $res  = D('ZyLearnc', 'classroom')->setVip($this->mid, $time, $coupon['vip_grade']);
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '该卡券不是会员卡', 200);
        }

        if ($res) {
            $data['status'] = 1;
            $re = M('coupon_user')->where('id=' . $this->coupon_id)->save($data);
            if ($re) {
                return $this->parseToData([], 1, '使用成功', 200);
            }
        } else {
            return $this->parseToData(array('error_code' => 409), 0, '使用失败', 200);
        }
    }

    /*
     * @name 卡券列表
     */
    public function getCouponList()
    {
        $tab    = $this->tab;
        $limit  = $this->limit?:8;
        //如果是机构--只查询机构内容
        $mhm_id = $this->mhm_id ?: 0;
        $tpls   = ['coupon', 'discount_card', 'vip_card', 'recharge_card', 'course_card'];
        if(in_array($tab,$tpls)){
            $data = D('Coupon','classroom')->getCardReceiptList((array_search($tab,$tpls)+1), 'ctime desc', $limit, $this->mid, true, $mhm_id);
            if($data['data']){
                return $this->parseToData($data['data'], 1, 'success', 200);
            }else{
                return $this->parseToData([], 1, '暂时没有优惠券', 200);
            } 
        }
        return $this->parseToData([], 0, '暂无此类卡券', 200);
    }

}
