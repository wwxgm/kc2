<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;

/**
 * 优惠券
 * @author martinsun<syh@sunyonghong.com>
 * @version v1.0
 */
class CouponModel extends Model
{
    protected $tableName = 'coupon';
    /**
     * @name 获取优惠券列表
     */
    public function getList(array $map, $order = 'ctime desc', $limit = 20)
    {
        $data = $this->where($map)->order($order)->findPage($limit);
        if ($data['data']) {
            $data['data'] = $this->haddleData($data['data']);
        }
        return $data;
    }
    /**
     * @name 获取线上可领取的卡券列表
     */
    public function getCardReceiptList($type, $order = 'ctime desc', $limit = 20, $uid, $api = false, $sid = 0)
    {
        $time               = time();
        $map['count']       = ['egt', 0];
        $map['status']      = 1;
        $map['end_time']    = ['egt', $time];
        $map['coupon_type'] = 0;
        $map['is_del']      = 0;
        $map['type']        = $type;
        $sid && $map['sid'] = $sid;

        //获取用户领取的卡券id
        $cuids = M('coupon_user')->where(['uid' => $uid])->field('cid')->findAll();
        $cids  = getSubByKey($cuids, 'cid');
        if ($cids) {
            $map['id'] = ['not in', $cids];
        }
        $data = $this->where($map)->order($order)->findPage($limit);

        if ($data['data']) {
            $data['data'] = $this->haddleData($data['data']);
            foreach ($data['data'] as $key => &$v) {
                if (!$api) {
                    $v['ctime']    = date('Y.m.d H:i:s', $v["ctime"]);
                    $v['end_time'] = date('Y.m.d H:i:s', $v["end_time"]);
                }
                //获取用户已有卡券
                // $ext_where = " AND u.etime > $time AND u.cid ={$v['coupon_id']} ";
                // $res       = $this->getCanuseCouponList($uid, $v['type'], $ext_where);
                // if (!empty($res)) {
                //     $v['is_receive'] = true;
                // }
                // $can_use = M('coupon_user')->where(['uid' => $uid, 'cid' => $v['coupon_id'], 'status' => ['neq', 0]])->getField();
                // if ($can_use) {
                //     $data['data'][$key]['is_use'] = true;
                // } else {
                //     $data['data'][$key]['is_use'] = false;
                // }
            }
            unset($v);
        }
        return $data;
    }

    /**
     * @name 获取机构线上可领取的卡券列表
     */
    public function getSchoolCardList($map, $order = 'ctime desc', $limit = 20)
    {
        $cuid = M('coupon_user')->where(['uid' => $this->mid])->field('cid')->findALL();
        $cids = getSubByKey($cuid, 'cid');

        if ($cids) {
            $map['id'] = ['not in', $cids];
        }
        $data = $this->where($map)->order($order)->findPage($limit);
        if ($data['data']) {
            $data['data'] = $this->haddleData($data['data']);
        }
        return $data;
    }
    /**
     * @name 数据解析
     */
    protected function haddleData($data = array())
    {
        if (!is_array($data) || empty($data)) {
            return [];
        }
        foreach ($data as &$v) {
            //重置值
            $v['coupon_id'] = (int) $v['id'];
            $v['status']    = (int) $v['status'];
            $v['is_del']    = (int) $v['is_del'];
            $v['type']      = (int) $v['type'];
            $v['exp_date']  = (int) $v['exp_date'];
            $v['sid']       = (int) $v['sid'];
            $v['uid']       = (int) $v['uid'];
            $v['cid']       = (int) $v['cid'];
            $v['discount']  = floatval($v['discount']);
            if ($this->open_school) {
                $v['school_title'] = D('School', 'school')->where(['id' => $v['sid']])->getField('title') ?: '';
                $v['agent_school'] = D('School', 'school')->isAgent($v['mhm_id']) ?: 0;
            } else {
                $v['school_title'] = '';
            }
            unset($v['id']);
            //判断优惠券是否已经过期
            $vip_info                                           = M('user_vip')->where(['id' => $v['vip_grade']])->find();
            $v['vip_grade_list']                                = $vip_info ?: (object) array();
            isset($vip_info['cover']) && $vip_info['cover_url'] = getCover($v['vip_grade_list']['cover']);
            //$v['vip_grade_list'] = (object)$v['vip_grade_list'];
            if (in_array($v['video_type'], [1, 2, 6])) {
                // 点播、直播、班级
                $v['video_title'] = D('ZyVideo', 'course')->getVideoTitleById($v['video_id']);
            } else if ($v['video_type'] == 3) {
                // 套餐
                $v['video_title'] = D('Album', 'course')->getAlbumTitleById($v['video_id']);
            }

            if (IS_API) {
                $v['coupon_code'] = $v['code'];
                unset($v['code']);
            }
        }
        unset($v);
        return $data;
    }
    /**
     * @name 根据优惠券ID获取优惠券信息
     *
     */
    public function getCouponInfoById($id = 0)
    {
        $info = [];
        if ($id) {
            $info          = $this->where(['id' => $id])->find();
            $info && $info = $this->haddleData([$info]);
        }
        return $info ? $info[0] : [];
    }
    /**
     * @name 获取指定用户的优惠券列表--带分页
     * @param array $map 条件数组
     * map数组中参数说明:
     * type:优惠券类型
     * uid:用户uid
     * @param int $status 优惠券使用状态 -1表示所有
     * @param int $limit 获取分页条数
     * @param int $is_app 数据获取对象是否是app
     * @return array
     */
    public function getUserCouponList($map = [], $status = -1, $limit = 20, $is_app = 0)
    {
        $subSql = " AND u.is_del = 0 AND c.status != 3";
        if (in_array($status, [0, 1])) {
            if ($status == 1) {
                $subSql .= " AND u.status >= " . $status;
            } else {
                $subSql .= " AND u.status = " . $status;
            }
        }
        if ($map['type']) {
            $subSql .= " AND c.type = " . $map['type'];
        }
        $subSql .= " AND c.coupon_type = " . $map['coupon_type'];
        if ($map['sid']) {
            $subSql .= " AND c.sid = " . $map['sid'];
        }
        if ($is_app == 1) {
            $subSql .= " AND c.video_type != 3";
        }
        if ($map['etime']) {
            $time = time();
            if ($status == 0) {
                $subSql .= " AND u.etime>$time";
            } else if ($status == 2) {
                $subSql .= " AND u.etime<$time AND u.status=0";
            }
        }
        if ($map['video_id']) {
            $subSql .= " AND c.video_id= " . $map['video_id'];
        }
        if ($map['video_type']) {
            $subSql .= " AND c.video_type= " . $map['video_type'];
        }
        if ($map['maxprice']) {
            $subSql .= " AND c.maxprice <= " . $map['maxprice'];
        }
        $list = $this->join("as c INNER JOIN `" . C('DB_PREFIX') . "coupon_user` u ON u.cid = c.id AND u.uid = " . $map['uid'] . $subSql)->order('u.stime desc')->findPage($limit);
        if ($list['data']) {
            foreach ($list['data'] as &$v) {
                $v = $this->haddleData([$v])[0];
            }
            unset($v);
        }
        return $list ?: [];
    }
    /**
     * @name 获取指定用户可使用的优惠券--所有
     */
    public function getCanuseCouponList($uid = 0, $type = 0, $ext_where = '')
    {
        $subSql = " AND u.is_del = 0 AND c.status != 3";
        $subSql .= " AND u.status = 0";
        $time = time();
        $subSql .= " AND u.etime>$time";

        if ($type) {
            if (is_array($type)) {
                $subSql .= " AND c.type in (" . implode(',', $type) . ')';
            } else {
                $subSql .= " AND c.type = " . $type;
            }
        }
        $ext_where && $subSql .= " " . $ext_where . " ";

        $list = $this->join("as c INNER JOIN `" . C('DB_PREFIX') . "coupon_user` u ON u.cid = c.id AND u.uid = " . $uid . $subSql)->order('u.stime desc')->select();
        if ($list) {
            foreach ($list as &$v) {
                $v = $this->haddleData([$v])[0];
            }
            unset($v);
        }
        return $list ?: [];
    }

    /**
     * 检测某用户的某优惠券是否可用
     * @param int $coupon_id
     * @param int $uid
     * @return array|bool
     */
    public function canUse($coupon_id = 0, $uid = 0)
    {
        //检测已经失效的订单
        $this->checkOverdueOrder($uid);
        //获取优惠券
        $map['is_del'] = 0;
        $map['status'] = ['neq', 1];
        $map['id']     = $coupon_id;
        $map['uid']    = $uid;
        $map['etime']  = ['egt', time()];
        $uCoupon       = M('coupon_user')->where($map)->find();
        $fCoupon       = [];
        if ($uCoupon) {
            //如果领取的优惠券可用，检测优惠券出处
            $fCoupon = $this->getCouponInfoById($uCoupon['cid']);
            if ($fCoupon['is_del'] == 1) {
                return false;
            }
            $etime = 0;
            //设置了有效期
            if ($fCoupon['exp_date'] > 0) {
                $etime = $uCoupon['stime'] + $fCoupon['exp_date'] * 86400;
            }
            //设置了过期时间
            /*if($fCoupon['end_time'] > 0){
            $etime = $fCoupon['end_time'];
            }*/
            if ($etime && $etime < time()) {
                return false;
            }
        }
        return $fCoupon;
    }
    /**
     * @name 更改优惠券状态
     * @param int $coupon_id 优惠券ID
     * @param int $status 更改的状态值 【0已过期，1未领取，2已领取，3已作废】
     * @return boolean true:更改成功 false:更改失败
     */
    public function setStatus($coupon_id = 0, $status = -1)
    {
        $status = (int) $status;
        if (!in_array($status, [0, 1, 2, 3])) {
            return false;
        }
        return $this->where(['id' => $coupon_id])->setField('status', $status) ? true : false;
    }

    /**
     * @name 搜索优惠券
     */
    public function getSearchCoupon($map = [])
    {
        $list = $this->where($map)->limit(10)->select();
        if ($list) {
            $time = strtotime(date('Y-m-d'));
            foreach ($list as $k => $val) {
                //是否过期
                if ($val['end_time'] < $time) {
                    unset($list[$k]);
                    $this->setStatus($val['id'], 0);
                }
            }
            $list = $this->haddleData($list);
        }
        return $list;
    }

    /**
     * @name 获取优惠券(由用户填写优惠券后检测优惠券的合法性)
     */
    public function grantCouponByCode($code = '', $mid = 0)
    {
        $map['code'] = $code;
        $info        = $this->where($map)->find();
        $cuid        = M('coupon_user')->where(['uid' => $mid, 'cid' => $info['id']])->getField('id');
        if ($cuid) {
            $this->error = '你已领取该卡券，请勿重复领取';
            return false;
        }
        if ($info) {
            //查询到了优惠券
            switch ($info['status']) {
                case 0:
                    //已经过期
                    $this->error = '该卡券已过期';
                    break;
                case 1:
                    $time = strtotime(date('Y-m-d'));
                    //正常,检测卡券是否过期
                    if ($info['end_time'] < $time) {
                        $info['status'] = 0;
                        $this->error    = '该卡券已过期';
                        //更新状态
                        $this->setStatus($info['id'], 0);
                    }
                    if ($info['coupon_type'] == 1 && $info['start_time'] > time()) {
                        //未到使用时间
                        $this->error = '该卡券暂时无法使用';
                    }
                    break;
                case 2:
                    //已经使用
                    $this->error = '该卡券已被领取';
                    break;
                case 3:
                    //已经废弃
                    $this->error = '该卡券已失效';
                    break;
            }
        } else {
            $this->error = '未能查询到卡券';
        }
        return ($info && $info['status'] == 1) ? $this->addUserCoupon($info, $mid) : false;
    }
    /**
     * @name 发放卡券(给用户添加合法的卡券)
     * @param array $info 单条卡券的详细信息
     * @return boolean true:成功 false:失败
     */
    final private function addUserCoupon(array $info, $mid = 0)
    {

        // if(!$this->mid) return false;
        if ($this->mid) {
            $mid = $this->mid;
        }
        if (!$mid) {
            return false;
        }

        $coupon = [
            // 'uid'       => $this->mid,
            'uid'    => $mid,
            'cid'    => $info['id'],
            'stime'  => time(),
            'etime'  => $info['end_time'], //time() + (int) $info['exp_date'] * 86400,
            'status' => 0,
            'is_del' => 0,
            'mhm_id' => $info['sid'],
        ];
        if (M('coupon_user')->add($coupon)) {
            //设置为已经被使用
            $this->checkCouponCount($info['id']);
            return true;
        }
        return false;
    }

    /**
     * @name 检测过期的订单
     */
    public function checkOverdueOrder($uid = 0)
    {
        $order = D('ZyOrderCourse', 'classroom')->where(['pay_status' => 1, 'coupon_id' => ['gt', '0'], 'time_limit' => ['elt', time()]])->select();
        if ($order) {
            $order_ids  = getSubByKey($order, 'id');
            $coupon_ids = getSubByKey($order, 'coupon_id');
            //更新状态
            //D('ZyOrderCourse','classroom')->where(['id'=>['in',$order_ids]])->save(['pay_status'=>6]);
            M('coupon_user')->where(['id' => ['in', $coupon_ids]])->save(['status' => 0]);
        }
    }

    /**
     * @name 检测优惠券是否领取完
     * @param int $coupon_id 优惠券ID
     * @param int $status 是否更改卡券状态（1是,0否）
     * @return boolean true:领取完 false:未领取完
     */
    public function checkCouponCount($coupon_id, $status = 1)
    {
        $count      = $this->where(['id' => $coupon_id])->getField('count');
        $user_count = M('coupon_user')->where(['cid' => $coupon_id])->count();
        if ($user_count >= $count && $status == 1) {
            $this->setStatus($coupon_id, 2);
        }
        return false;
    }

    /*
     * @name 取消使用优惠券
     * @param int $coupon_id 优惠券ID
     */
    public function cancelExchangeCard($coupon_id)
    {
        $coupon     = $this->getCouponInfoById($coupon_id);
        $map['cid'] = $coupon['coupon_id'];
        $status     = M('coupon_user')->where($map)->getField('status');
        if ($status == 2) {
            if ($coupon['coupon_type'] == 1) {
                $res = M('coupon_user')->where($map)->delete();
                if ($res) {
                    $data['status'] = 1;
                    $result         = $this->where($map)->save($data);
                }
            } else {
                $data['status'] = 0;
                $res            = M('coupon_user')->where($map)->save($data);
                if ($res) {
                    $result = $this->checkCouponCount($coupon['coupon_id']);
                }
            }
        }
        return $result ? true : false;
    }

    /**
     * @name 领取卡券
     * @param int $cid 卡券id
     * @return boolean true:成功 false:失败
     */
    public function saveUSerCoupon($cid, $uid)
    {
        if ($this->mid) {
            $uid = $this->mid;
        }

        $coupon = $this->getCouponInfoById($cid);
        //获取用户已有卡券
        $time      = time();
        $ext_where = " AND u.etime > $time AND u.cid =$cid ";
        $res       = $this->getCanuseCouponList($uid, $coupon['type'], $ext_where);
        if (!empty($res)) {
            $this->error = '您已经拥有该类型优惠券,请使用后再领取';
            return 1;
        }
        //查询用户是否已有相同类型卡券
        $user_coupon = M('coupon_user')->where(['uid' => $uid, 'cid' => $cid])->count();
        if ($user_coupon > 0) {
            $this->error = '您已经领取过该类型优惠券';
            return 1;
        }

        $data = array(
            'uid'    => $uid,
            'cid'    => $cid,
            'stime'  => time(),
            'etime'  => time() + (int) $coupon['exp_date'] * 86400,
            'mhm_id' => $coupon['sid'],
        );

        $cuid = M('coupon_user')->add($data);

        if ($cuid) {
            $this->checkCouponCount($cid);
        }

        return $cuid ? true : false;
    }

    /**
     * 获取指定课程可以领取的卡券
     * 条件: 指定用户未领取且当前课程可以使用的卡券
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-11-21
     * @param    integer         $video_id    指定课程ID
     * @param    integer         $video_type  指定课程的类型
     * @param    integer         $uid         当前用户,不指定时,不查询用户是否领取
     * @param    integer | float $video_price 课程价格
     * @param    integer         $mhm_id      机构ID
     * @return   array
     */
    public function getReceiveList($video_id = 0, $video_type = 0, $uid = 0, $video_price = 0, $mhm_id = 0)
    {
        $prefix = C('DB_PREFIX');
        // 查询符合条件的优惠券
        $subSql = 'SELECT count(1) AS num FROM `' . $prefix . 'coupon_user` AS u WHERE c.id = u.cid';
        // 指定某个用户
        // if ($uid) {
        $subSql .= ' AND u.uid = ' . intval($uid);
        // }
        // 查询未领取,子查询sql条数为0时,表示未领取
        $sql = 'SELECT * FROM `el_coupon` AS c WHERE ( ' . $subSql . ' ) = 0';
        // 优惠券
        $sql .= ' AND ((c.type = 1 AND c.maxprice <= ' . $video_price . ')';
        // 打折卡和课程卡
        $sql .= ' OR (c.type IN(2, 5)))';
        // 指定课程
        $video_sql = '';
        if ($video_id && $video_type) {
            $video_sql = ' OR ( c.video_type = ' . $video_type . ' AND c.video_id = ' . $video_id . ' )';
        }
        // 卡券使用课程不限定或符合指定课程
        $sql .= ' AND ( c.video_type = 0' . $video_sql . ')';
        // 限制机构
        $sql .= ' AND c.sid = ' . $mhm_id;
        // 卡券状态
        $sql .= ' AND (c.end_time > ' . time() . ' AND c.status = 1 AND c.coupon_type = 0 AND c.is_del = 0 AND c.count >= 1)';
        // 最优卡券:
        // 1. 优惠券金额最高,折扣最多
        // 2. 快要过期的券优先展示
        $sql .= ' ORDER BY c.price DESC,c.discount ASC,c.end_time ASC';
        // 每种类型的卡券只查询一条
        $sql  = 'SELECT * FROM (' . $sql . ') as d GROUP BY d.type';
        $list = $this->query($sql);
        
        return $list ?: [];
    }

}
