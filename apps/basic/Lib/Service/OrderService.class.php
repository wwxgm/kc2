<?php
namespace App\basic\Lib\Service;

use Eduline\Service;

/**
 * 订单API
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */

class OrderService extends Service
{
    protected $mod = ''; //当前操作的模型

    /**
     * 初始化模型
     */
    public function _initialize()
    {
        //$this->mod      = model('ZyOrder','classroom');
        //D('Coupon','classroom')->checkOverdueOrder($this->mid);
    }

    /**
     * @name 获取订单
     */
    public function getCourseOrderList()
    {
        $order_type = t($this->order_type);
        $pay_status = t($this->pay_status);
        if ($pay_status) {
            $map['pay_status'] = $pay_status;// == 3 ? ['IN','3,9'] : $pay_status;
        }
        $map['is_del'] = intval(0);

        if ($this->school_id) {
            $map['mhm_id'] = $this->school_id;
        } else {
            $map['uid'] = intval($this->mid);
        }

        //5线下课   4点播   3直播
        if ($order_type == 2) {
            $table = "zy_order_album";
        } else if ($order_type == 3) {
            $table = "zy_order_live";
        } else if ($order_type == 4) {
            $table = "zy_order_course";
        } elseif ($order_type == 5) {
            $table = "zy_order_teacher";
        } elseif ($order_type == 6) {
            $table = "exams_paper_order";
        } elseif ($order_type == 7) {
            $table = 'zy_order_classes';
        }
        $order = 'ctime DESC';

        $data = M($table)->where($map)->order($order)->findPage($this->count);

        if (!$data['gtLastPage'] && $data['data']) {
            foreach ($data['data'] as $key => &$val) {
                //折扣类型
                $discount_type = array('', '卡券折扣', '免费', '系统添加', '限时优惠');
                if ($table == "zy_order_course") {
                    //取得课程信息
                    $video = M('zy_video')->where('id =' . $val['video_id'])->field("id,uid,cover,video_binfo,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,
                    endtime,starttime,limit_discount,uid,teacher_id")->find();

                    $val['mz_price']   = getPrice($video, $this->mid, true, true);
                    $val['video_name'] = mStr($video['video_title'], 20);
                    if ($val['course_hour_id']) {
                        $val['course_hour_title'] = D('VideoSection', 'course')->findVideoSectionInfo($val['course_hour_id'], 'title')['title'];
                    }
                    $val['cover']       = getCover($video['cover'], 280, 160);
                    $val['video_binfo'] = mStr($video['video_binfo'], 45);
                    $pay_params         = "{$val['video_id']},zy_video";
                    $pay_params .= $val['coupon_id'] > 0 ? ",{$val['coupon_id']}" : ",00";
                    $pay_params .= $val['course_hour_id'] ? ",{$val['course_hour_id']}" : ",0";
                    $val['pay_url'] = jiami($pay_params);

                    // 如果是通过套餐购买的课程显示为0元购买
                    $order_info = M('zy_order_course')->where(['id' => $val['id']])->field('order_album_id')->find();
                    if ($order_info['order_album_id']) {
                        $val['price']              = '0.00';
                        $val['order_album_status'] = 1;
                    }
                    // 如果是用户开团，将asb_id字段修改为asb_ep
                    if($val['asb_id']){
                        $asb_uid = M('zy_assemble')->where(['id'=>$val['asb_id']])->getField('uid');
                        $asb_uid == $this->mid && $val['asb_id'] = 'asb_ep';
                    }else{
                        // 检查课程是否是拼团活动
                        $is_asb = D('ZyCourseEvents', 'classroom')->isNowEvent(1, $val['video_id'], 'event_type');
                        $val['asb_id'] = $is_asb['event_type'] == 3 ? 'asb_one' : 0;
                    }
                }else  if ($table == "zy_order_live") {
                    //取得课程信息
                    $video = M('zy_video')->where('id =' . $val['live_id'])->field("id,uid,cover,video_binfo,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,
                    endtime,starttime,limit_discount,uid,teacher_id,live_type")->find();

                    $val['cover']      = getCover($video['cover'], 280, 160);
                    $val['video_name'] = getVideoNameForID($val['live_id']);
                    $val['mz_price']   = getPrice($video, $this->mid, true, true);

                    $val['live_type'] = $video["live_type"];
                    $val['cuid']      = $video["uid"];
                    $val['ctid']      = $video["teacher_id"];

                    if ($val['course_hour_id']) {
                        $val['course_hour_title'] = D('Live', 'live')->findLiveSectionInfo($val['course_hour_id'], 'subject')['subject'];
                    }

                    $pay_params = "{$val['live_id']},zy_live";
                    ($val['coupon_id'] > 0) && $pay_params .= ',' . $val['coupon_id'];
                    $val['pay_url'] = jiami($pay_params);

                    //如果是通过套餐购买的课程显示为0元购买
                    $order_info = M('zy_order_live')->where(['id' => $val['id']])->field('order_album_id')->find();
                    if ($order_info['order_album_id']) {
                        $val['price']              = '0.00';
                        $val['order_album_status'] = 1;
                    }
                    // 如果是用户开团，将asb_id字段修改为asb_ep
                    if($val['asb_id']){
                        $asb_uid = M('zy_assemble')->where(['id'=>$val['asb_id']])->getField('uid');
                        $asb_uid == $this->mid && $val['asb_id'] = 'asb_ep';
                    }else{
                        // 检查课程是否是拼团活动
                        $is_asb = D('ZyCourseEvents', 'classroom')->isNowEvent(2, $val['live_id'], 'event_type');
                        $val['asb_id'] = $is_asb['event_type'] == 3 ? 'asb_one' : 0;
                    }
                }else if ($table == "zy_order_album") {
                    $album        = M('album')->where('id =' . $val['album_id'])->field('album_title,cover')->find();
                    $val['cover'] = getCover($album['cover'], 280, 160);

                    //取得专辑名称
                    $val['video_name'] = $album['album_title'];

                    $pay_params = "{$val['album_id']},zy_album";
                    ($val['coupon_id'] > 0) && $pay_params .= ',' . $val['coupon_id'];
                    $val['pay_url'] = jiami($pay_params);
                } else if ($table == "zy_order_teacher") {
                    $video              = M('zy_teacher_course')->where('course_id =' . $val['video_id'])->find();
                    $val['video_name']  = mStr($video['course_name'], 20);
                    $val['cover']       = getCover($video['cover'], 280, 160);
                    $val['video_binfo'] = mStr($video['course_binfo'], 45);
                    //价格和折扣
                    $val['old_price'] = $video['course_price'];
                    $video['t_price'] = $video['course_price'];
                    $pay_params       = "{$val['video_id']},zy_line_course";
                    ($val['coupon_id'] > 0) && $pay_params .= ',' . $val['coupon_id'];
                    $val['pay_url'] = jiami($pay_params);
                } else if ($table == "exams_paper_order") {
                    $exams              = D('ExamsPaper', 'exams')->where(array('exams_paper_id' => $val['paper_id']))->find();
                    $val['video_name']  = mStr($exams['exams_paper_title'], 20);
                    $val['video_binfo'] = mStr($exams['description'], 45);
                    $val['price']       = $val['pay_price'];

                    $pay_params     = "{$val['paper_id']},exams";
                    $val['pay_url'] = jiami($pay_params);
                } else if($table == 'zy_order_classes'){
                    //取得课程信息
                    $video = M('zy_video')->where('id =' . $val['classes_id'])->field("id,uid,cover,video_binfo,video_title,mhm_id,teacher_id,v_price,t_price,vip_level,
                    endtime,starttime,limit_discount,uid,teacher_id")->find();

                    $val['mz_price']   = getPrice($video, $this->mid, true, true,6);
                    $val['video_name'] = mStr($video['video_title'], 20);
                    if ($val['course_hour_id']) {
                        $val['course_hour_title'] = D('VideoSection', 'course')->findVideoSectionInfo($val['course_hour_id'], 'title')['title'];
                    }
                    $val['cover']       = getCover($video['cover'], 280, 160);
                    $val['video_binfo'] = mStr($video['video_binfo'], 45);
                    $pay_params         = "{$val['classes_id']},zy_classes";
                    $pay_params .= $val['coupon_id'] > 0 ? ",{$val['coupon_id']}" : ",00";
                    $pay_params .= $val['course_hour_id'] ? ",{$val['course_hour_id']}" : ",0";
                    $val['pay_url'] = jiami($pay_params);
                }

                $val['order_type'] = $order_type;
                // $info['school_info']         = (OPEN_SCHOOL && $val['mhm_id']) ? D('School', 'school')->getSchoolInfoById($val['mhm_id']) : (object)[];

                //价格和折扣
                $val['uname'] = getUserSpace($val['uid'], null, '_blank');

                $val['discount_type'] = $discount_type[$val['discount_type'] - 1];

                $val['discount_type'] > 0 ?: $val['discount'] = '0';

                $val['strtime'] = friendlyDate($val['ctime']);
            }
            unset($val);
        } else {
            return $this->parseToData([], 1, '暂无数据', 200);
        }

        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
        //$type = in_array($this->type, ['course', 'exchange']) ? $this->type : 'course';
        //return $this->$type();
    }

    public function getGoodsOrderList()
    {
        $stime = intval($this->start_time) ?: 0;
        $limit = intval($this->count) ?: 20;
        $page  = intval($this->page) ?: 1;
        //联查用户兑换的记录，包括兑换积分商品，兑换的文库
        $sql = 'SELECT id,cid,uid,price,ctime,IFNULL(0,1) as source_id,IFNULL(0,1) as pay_type,IFNULL(0,1) as pay_price FROM `' . C('DB_PREFIX') . 'doc_user` where uid = ' . $this->mid . ' AND ctime > ' . $stime;
        $sql .= ' UNION ALL SELECT id,goods_id AS cid,uid,price,ctime,goods_id AS source_id,pay_type,pay_price from `' . C('DB_PREFIX') . 'goods_order` where uid = ' . $this->mid . ' AND ctime > ' . $stime . ' AND pay_status = 3';
        $sql .= ' ORDER BY ctime DESC LIMIT ' . ($page - 1) * $limit . ',' . $limit;
        $data = M('')->query($sql);
        $data = $this->haddleData($data);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 获取课程订单
     */
    private function course()
    {
        $stime      = intval($this->start_time) ?: 0;
        $limit      = intval($this->count) ?: 20;
        $page       = intval($this->page) ?: 1;
        $pay_status = intval($this->pay_status);
        $subSql     = '';
        if ($pay_status == 4) {
            $subSql = ' AND pay_status IN (4,6)';
        } else if ($pay_status && in_array($pay_status, [1, 2, 3, 4, 5, 6])) {
            $subSql = ' AND pay_status = ' . $pay_status;
        }
        //联查用户购买的记录，包括购买的直播课程,购买的点播课程
        $sql = 'SELECT IFNULL(3,4) AS order_type,id,uid,live_id AS cid,old_price,discount,discount_type,price,order_album_id,learn_status,ctime,ptime,pay_status,mhm_id,refund_reason,reject_info,coupon_id FROM `' . C('DB_PREFIX') . 'zy_order_live` where uid = ' . $this->mid . ' AND ctime > ' . $stime . ' AND is_del = 0' . $subSql;
        $sql .= ' UNION ALL SELECT IFNULL(4,3) AS order_type,id,uid,video_id AS cid,old_price,discount,discount_type,price,order_album_id,learn_status,ctime,ptime,pay_status,mhm_id,refund_reason,reject_info,coupon_id FROM `' . C('DB_PREFIX') . 'zy_order_course` where uid = ' . $this->mid . ' AND ctime > ' . $stime . ' AND is_del = 0' . $subSql; // (time_limit =0 or time_limit >= '.time().') AND
        $sql .= ' UNION ALL SELECT IFNULL(5,4) AS order_type,id,uid,video_id AS cid,IFNULL("","") as old_price,IFNULL("","") AS discount,IFNULL("","") AS discount_type,price,IFNULL("","") AS order_album_id,learn_status,ctime,ptime,pay_status,mhm_id,IFNULL("","") AS refund_reason,IFNULL("","") AS reject_info,IFNULL("","") AS coupon_id FROM `' . C('DB_PREFIX') . 'zy_order_teacher` where  uid = ' . $this->mid . ' AND ctime > ' . $stime . ' AND is_del = 0' . $subSql;
        $sql .= ' ORDER BY ctime DESC LIMIT ' . ($page - 1) * $limit . ',' . $limit;
        $data = M('')->query($sql);
        $data = $this->haddleData($data, 2);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 获取兑换订单
     */
    private function exchange()
    {
        $stime = intval($this->start_time) ?: 0;
        $limit = intval($this->count) ?: 20;
        $page  = intval($this->page) ?: 1;
        //联查用户兑换的记录，包括兑换积分商品，兑换的文库
        $sql = 'SELECT id,cid,uid,price,ctime,IFNULL(0,1) as source_id FROM `' . C('DB_PREFIX') . 'doc_user` where uid = ' . $this->mid . ' AND ctime > ' . $stime;
        $sql .= ' UNION ALL SELECT id,goods_id AS cid,uid,price,ctime,goods_id AS source_id from `' . C('DB_PREFIX') . 'goods_order` where uid = ' . $this->mid . ' AND ctime > ' . $stime . ' AND pay_status = 3';
        $sql .= ' ORDER BY ctime DESC LIMIT ' . ($page - 1) * $limit . ',' . $limit;
        $data = M('')->query($sql);
        $data = $this->haddleData($data);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 处理兑换订单的数据
     */
    private function haddleData($data = [], $type = 1)
    {
        $res = [];
        if (!empty($data)) {
            switch ($type) {
                case 2:
                    foreach ($data as $v) {
                        $order_type = intval($v['order_type']); //3:直播  4:点播  5:线下课
                        $item       = [
                            'order_type'    => $order_type,
                            'order_id'      => intval($v['id']),
                            'ctime'         => $v['ctime'],
                            'ptime'         => $v['ptime'],
                            'old_price'     => $v['old_price'],
                            'price'         => $v['price'],
                            'discount'      => $v['discount'], //享受的折扣
                            'discount_type' => intval($v['discount_type']), //折扣类型,(0:未享受,1:折扣卡,2:优惠券)
                            'source_id'     => intval($v['cid']),
                            'pay_status'    => intval($v['pay_status']),
                            'learn_status'  => intval($v['learn_status']),
                            'refund_reason' => $v['refund_reason'] ?: '',
                            'reject_info'   => $v['reject_info'] ?: '',
                            'coupon_id'     => intval($v['coupon_id']),
                            'source_info'   => $order_type != 5 ? $this->getSourceInfo($v['cid'], 3) : (object) [],
                            'line_class'    => $order_type == 5 ? D('ZyLineClass', 'course')->getLineclassById($v['cid'], 2) : (object) [],
                        ];
                        array_push($res, $item);
                    }
                    break;
                case 1:
                default:
                    foreach ($data as $v) {
                        $order_type = (intval($v['source_id']) == 0) ? 1 : 2; //1为文库  2为积分商品
                        $item       = [
                            'order_type' => $order_type,
                            'order_id'   => intval($v['id']),
                            'ctime'      => $v['ctime'],
                            'price'      => floatval($v['price']),
                            'source_id'  => intval($v['cid']),
                            'doc_info'   => $this->getSourceInfo($v['cid'], $order_type) ?: (object) [],
                            'goods_info' => $this->getSourceInfo($v['cid'], $order_type) ?: (object) [],
                            'pay_type'   => $v['pay_type'],
                            'pay_price'  => floatval($v['pay_price']),
                        ];
                        array_push($res, $item);
                    }
                    break;
            }

        }
        return $res;

    }

    /**
     * @name 获取资源信息
     */
    protected function getSourceInfo($source_id = 0, $order_type = 1)
    {
        $info = [];
        if ($order_type == 1) {
            //文库
            $this->mod      = D('Doc', 'classroom');
            $this->mod->mid = $this->mid;
            $info           = $this->mod->getDocById($source_id);
        } elseif ($order_type == 2) {
            //积分商品
            $this->mod      = D('Goods', 'mall');
            $this->mod->mid = $this->mid;
            $info           = $this->mod->getInfoByGoodsId($source_id);
        } elseif ($order_type == 3) {
            //课程订单
            $info = D('ZyVideo', 'course')->where(['id' => $source_id])->find();
            if ($info) {
                // 处理数据
                //if($info['type'] == '2'){
                $info['live_id'] = intval($info['id']);
                //}
                $info['video_score'] = round($info['video_score'] / 20); // 四舍五入
                $info['vip_level']   = intval($info['vip_level']);
                $info['reviewCount'] = D('ZyReview', 'classroom')->getReviewCount(1, intval($info['id']));
                //$info ['video_title'] = $info ['video_title'];
                //$info ['video_intro'] = $info ['video_intro'];
                $info['video_category_name'] = getCategoryName($info['video_category'], true);
                $info['cover']               = getCover($info['cover'], 280, 160);
                $info['iscollect']           = D('ZyCollection', 'classroom')->isCollect($info['id'], 'zy_video', intval($this->mid));
                $info['follower_count']      = (int) D('ZyCollection', 'classroom')->where(['source_table_name' => 'zy_video', 'source_id' => $source_id])->count() ?: 0;
                $info['mz_price']            = getPrice($info, $this->mid, true, true);
                $info['isSufficient']        = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $info['mz_price']['price']);
                $info['isBuy']               = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $source_id) ? 1 : 0;
                $info['is_buy']              = $info['isBuy'] ? 1 : 0;
                $info['is_play_all']         = ($info['isBuy'] || floatval($info['mz_price']['price']) <= 0) ? 1 : 0;
                $info['school_info']         = (OPEN_SCHOOL && $info['mhm_id']) ? D('School', 'school')->getSchoolInfoById($info['mhm_id']) : (object) [];

            }

        }
        return $info;
    }

    public function refundInfo()
    {
        $id   = intval($this->order_id);
        $type = t($this->order_type);

        $field = 'price,rel_id';
        if ($type == '4') {
            $table = "zy_order_course";
        } elseif ($type == '2') {
            $table = "zy_order_album";
        } elseif ($type == '3') {
            $table = "zy_order_live";
        } elseif ($type == '5') {
            $table = "zy_order_teacher";
        } elseif ($type == '6') {
            $table = "exams_paper_order";
            $field = 'pay_price,rel_id';
        } elseif ($type == '7') {
            $table = "zy_order_classes";
        }

        $order_info = M($table)->where(['id' => $id])->field($field)->find();
        $pay_into   = M('zy_recharge')->where(['pay_pass_num' => $order_info['rel_id']])->field('pay_type,money')->find();

        if (!$order_info || !$pay_into['pay_type']) {
            return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
        }

        if ($pay_into['pay_type'] == 'alipay') {
            $pay_type = '支付宝';
        } else if ($pay_into['pay_type'] == 'wxpay' || $pay_into['pay_type'] == 'app_wxpay') {
            $pay_type = '微信';
        } else if ($pay_into['pay_type'] == 'unionpay') {
            $pay_type = '银联';
        } else if ($pay_into['pay_type'] == 'lcnpay') {
            $pay_type = '余额';
        }
        $refund_info['price']         = $pay_into['money'];
        $refund_info['pay_type']      = $pay_type;
        $refund_info['type']          = $type;
        $refund_info['refundConfig']  = model('Xdata')->get('admin_Config:refundConfig')['refund_numday'];
        $refund_info['refund_numsty'] = model('Xdata')->get('admin_Config:refundConfig')['refund_numsty'];

        return $this->parseToData($refund_info, 1, '获取成功', 200);
    }
    /**
     * @name 申请退款
     */
    public function refund()
    {
        switch ($this->order_type) {
            case 4:
                $this->mod           = M('zy_order_course');
                $data['refund_type'] = "0";
                break;
            case 3:
                $this->mod           = M('zy_order_live');
                $data['refund_type'] = "2";
                break;
            case 5:
                $this->mod           = M('zy_order_teacher');
                $data['refund_type'] = "3";
                break;
            case 6:
                $this->mod           = M('exams_paper_order');
                $data['refund_type'] = "4";
                break;
            case 2:
                $this->mod           = M('zy_order_album');
                $data['refund_type'] = "1";
                break;
            case 7:
                $this->mod           = M('zy_order_classes');
                $data['refund_type'] = "6";
                break;
            default:
                return $this->parseToData(['error_code' => 404], 0, '订单类型不正确', 200);
        }
        $refundConfig = model('Xdata')->get('admin_Config:refundConfig');

        if (!$refundConfig['refund_switch']) {
            return $this->parseToData(['error_code' => 404], 0, '申请退款已关闭', 200);
        }
        $order_info = $this->mod->where(['id' => $this->order_id, 'uid' => $this->mid])->field('pay_status,ptime')->find();

        if (!$order_info) {
            return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
        }

        if ($this->order_type == 0 || $this->order_type == 2) {
            if ($order_info['order_album_id']) {
                return $this->parseToData(['error_code' => 409], 0, '课程通过套餐购买,请通过套餐退款', 200);
            }
        }

        $order_ptime = time() - $order_info['ptime'];
        $refund_time = $refundConfig['refund_numday'] * 86400;
        if ($order_ptime > $refund_time) {
            return $this->parseToData(['error_code' => 409], 0, "该课程已超过{$refundConfig['refund_numday']}天退款有效期", 200);
        }

        if ($order_info['pay_status'] != 3) {
            //如果该订单状态不是已经支付的状态
            if ($order_info['pay_status'] === null) {
                return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
            } elseif ($order_info['pay_status'] == 5) {
                return $this->parseToData(['error_code' => 409], 0, '该订单已经退款', 200);
            } elseif ($order_info['pay_status'] == 4) {
                return $this->parseToData(['error_code' => 409], 0, '您已经申请了该订单的退款,请耐心等待处理', 200);
            } elseif ($order_info['pay_status'] == 1) {
                return $this->parseToData(['error_code' => 409], 0, '该订单还未支付,无法申请退款', 200);
            } elseif ($order_info['pay_status'] == 2) {
                return $this->parseToData(['error_code' => 409], 0, '该订单已被取消,无法申请退款', 200);
            }
        }

        $data['refund_reason'] = t($this->refund_reason); //退款原因
        $data['refund_note']   = t($this->refund_note); //退款说明
        $data['voucher']       = implode('|', array_unique(array_filter(explode(',', $this->voucher)))); //退款凭证图片
        $data['order_id']      = $this->order_id;
        $data['refund_status'] = 0;
        $data['ctime']         = time();
        if (!t($this->refund_reason)) {
            return $this->parseToData(['error_code' => 400], 0, '请填写退款理由', 200);
        }
        if (!t($this->refund_note)) {
            return $this->parseToData(['error_code' => 400], 0, '请填写退款说明', 200);
        }

        $refund_info = M('zy_order_refund')->where(['order_id' => $data['order_id'], 'refund_type' => $data['refund_type']])->field('id,refund_status')->find();

        if ($refund_info['id']) {
            $res = M('zy_order_refund')->where(['id' => intval($refund_info['id'])])->save($data);
        } else {
            $res = M('zy_order_refund')->add($data);
        }

        if ($res) {
            $ret = $this->mod->where(['id' => intval($this->order_id), 'uid' => $this->mid])->save(['pay_status' => 4]);
            if ($ret) {
                return $this->parseToData(['order_id' => intval($this->order_id)], 1, '申请退款成功,请等待处理', 200);
            } else {
                $this->mod->where(['id' => intval($this->order_id), 'uid' => $this->mid])->save(['pay_status' => 3]);
                return $this->parseToData(['error_code' => 409], 0, '申请退款失败,请稍后重试', 200);
            }
        }

        return $this->parseToData(['error_code' => 409], 0, '申请退款失败,请稍后重试', 200);
    }

    public function cancelRefund()
    {
        switch ($this->order_type) {
            case 3:
                $this->mod   = M('zy_order_live');
                $refund_type = "2";
                break;
            case 4:
                $this->mod   = M('zy_order_course');
                $refund_type = "0";
                break;
            case 5:
                $this->mod   = M('zy_order_teacher');
                $refund_type = "3";
            case 6:
                $this->mod   = M('exams_paper_order');
                $refund_type = "4";
                break;
            case 2:
                $this->mod   = M('zy_order_album');
                $refund_type = "1";
                break;
            case 7:
                $this->mod   = M('zy_order_classes');
                $refund_type = "6";
                break;
            default:
                return $this->parseToData(['error_code' => 404], 0, '订单类型不正确', 200);
        }
        $refundConfig = model('Xdata')->get('admin_Config:refundConfig');

        if (!$refundConfig['refund_switch']) {
            return $this->parseToData(['error_code' => 404], 0, '申请退款已关闭', 200);
        }
        $order_info = $this->mod->where(['id' => $this->order_id, 'uid' => $this->mid])->field('pay_status,ptime')->find();

        if (!$order_info) {
            return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
        }

        if ($this->order_type == 0 || $this->order_type == 2) {
            if ($order_info['order_album_id']) {
                return $this->parseToData(['error_code' => 409], 0, '课程通过套餐购买,请通过套餐退款', 200);
            }
        }

        //$order_ptime  = time() - $order_info['ptime'];
        //$refund_time  = $refundConfig['refund_numday'] * 86400;
        //if ($order_ptime > $refund_time) {
        //    return $this->parseToData(['error_code' => 409], 0, "该课程已超过{$refundConfig['refund_numday']}天退款有效期", 200);
        //}

        if ($order_info['pay_status'] != 3) {
            //如果该订单状态不是已经支付的状态
            if ($order_info['pay_status'] === null) {
                return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
            } elseif ($order_info['pay_status'] == 5) {
                return $this->parseToData(['error_code' => 409], 0, '该订单已经退款', 200);
                //} elseif ($order_info['pay_status'] == 4) {
                //    return $this->parseToData(['error_code' => 409], 0, '您已经申请了该订单的退款,请耐心等待处理', 200);
            } elseif ($order_info['pay_status'] == 1) {
                return $this->parseToData(['error_code' => 409], 0, '该订单还未支付,无法申请退款', 200);
            } elseif ($order_info['pay_status'] == 2) {
                return $this->parseToData(['error_code' => 409], 0, '该订单已被取消,无法申请退款', 200);
            }
        }

        $res = M('zy_order_refund')->where(['order_id' => intval($this->order_id), 'refund_type' => $refund_type])->delete();

        if ($res) {
            $ret = $this->mod->where(['id' => intval($this->order_id), 'uid' => $this->mid])->save(['pay_status' => 3]);
            if ($ret) {
                return $this->parseToData(['order_id' => intval($this->order_id)], 1, '取消申请退款成功', 200);
            } else {
                $this->mod->where(['id' => intval($this->order_id), 'uid' => $this->mid])->save(['pay_status' => 4]);
                return $this->parseToData(['error_code' => 409], 0, '取消申请退款失败,请稍后重试', 200);
            }
        }

        return $this->parseToData(['error_code' => 409], 0, '取消申请退款失败,请稍后重试', 200);
    }

    /**
     * @name 取消订单
     */
    public function cancel()
    {
        switch ($this->order_type) {
            case 3:
                $this->mod = M('zy_order_live');
                $field     = 'live_id';
                $type      = 2;
                break;
            case 4:
                $this->mod = M('zy_order_course');
                $field     = 'video_id';
                $type      = 1;
                break;
            case 5:
                $this->mod = M('zy_order_teacher');
                break;
            case 6:
                $this->mod = M('exams_paper_order');
                break;
            case 2:
                $this->mod = M('zy_order_album');
                break;
            case 7:
                $this->mod = M('zy_order_classes');
                break;
            default:
                return $this->parseToData(['error_code' => 404], 0, '订单类型不正确', 200);
        }
        $map        = ['id' => intval($this->order_id), 'uid' => $this->mid];
        $order_info = $this->mod->where($map)->field('pay_status,coupon_id')->find();

        if (!$order_info['pay_status']) {
            return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
        }

        if ($order_info['pay_status'] == 3) {
            return $this->parseToData(['error_code' => 409], 0, '该订单已取消', 200);
        }
        //更改状态
        $res = $this->mod->where($map)->save(['pay_status'=>2, 'coupon_id' => 0]);
        // 放出卡券
        if($order_info['coupon_id']){
            M('coupon_user')->where(['id'=>$order_info['coupon_id']])->save(['status'=>0]);
        }
        // 存在活动，减少销售额
        $field && $event_course_id = $this->mod->where($map)->getField($field);
        $event_course_id && D('ZyCourseEvents', 'classroom')->dealRestCount($event_course_id, $type, 0);

        if ($res) {
            return $this->parseToData(['order_id' => intval($this->order_id)], 1, '取消成功', 200);
        }

        return $this->parseToData(['error_code' => 409], 0, '取消失败,请稍后重试', 200);
    }

    /**
     * @name 继续支付
     */
    public function payOrder()
    {
        $order_type = in_array($this->order_type, [3, 4, 5]) ? (int) $this->order_type : 0; //只能直播和点播,线下课的购买的订单
        switch ($this->order_type) {
            case 3:
                $this->mod = M('zy_order_live');
                $vid       = 'live_id';
                $vtype     = 'zy_live';
                break;
            case 4:
                $this->mod = M('zy_order_course');
                $vid       = 'video_id';
                $vtype     = 'zy_video';
                break;
            case 5:
                $this->mod = M('zy_order_teacher');
                $vid       = 'video_id';
                $vtype     = 'zy_teacher';
                break;
            default:
                return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
        }
        $order = $this->mod->where(['id' => $this->order_id, 'uid' => $this->mid])->find();
        if (!$order) {
            return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
        } else if ($order['pay_status'] != 1) {
            return $this->parseToData(['error_code' => 409], 0, '该订单已经处理过,无法继续支付', 200);
        }
        //可以继续支付
        if ($order) {
            //购买订单生成成功
            if ($this->order_type == 5) {
                $videodata = D('ZyLineClass', 'classroom')->getLineclassTitleById($order[video_id]);
            } else {
                $videodata = D('ZyVideo', 'course')->getVideoTitleById($order[$vid]);
            }

            $pay_pass_num = thirdpartyOrderNum();
            $pay_id       = D('ZyRecharge', 'classroom')->addRechange(array(
                'uid'          => $this->mid,
                'type'         => 1,
                'money'        => $order['price'],
                'note'         => "购买课程:{$videodata}",
                'pay_type'     => $this->pay_for,
                'pay_pass_num' => $pay_pass_num,
            ));
            if (!$pay_id) {
                return $this->parseToData(['error_code' => 409], 0, '操作异常', 200);
            }
            $pay_data['is_free'] = 0;
            $pay_for             = in_array($this->pay_for, array('alipay', 'wxpay')) ? [$this->pay_for] : ['alipay', 'wxpay'];
            foreach ($pay_for as $p) {
                switch ($p) {
                    case "alipay":
                        $pay_data['alipay'] = $this->alipay(array(
                            'vid'          => $order[$vid],
                            'vtype'        => $vtype,
                            'out_trade_no' => $pay_pass_num,
                            'total_fee'    => $order['price'],
                            'subject'      => "购买课程:{$videodata}",
                        ));
                        break;
                    case "wxpay":
                        $pay_data['wxpay'] = $this->wxpay([
                            'subject'      => "购买课程:{$videodata}",
                            'total_fee'    => $order['price'] * 100,
                            'out_trade_no' => $pay_pass_num,
                            'vid'          => $order[$vid],
                            'vtype'        => $vtype,
                            'coupon_id'    => $order['coupon_id'],
                        ], 'video');
                        break;
                }
            }
            return $this->parseToData($pay_data, 1, '请继续支付', 200);

        }
        return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
    }

    /**
     * 删除订单
     */
    public function deleteOrder()
    {
        $order_type = in_array($this->order_type, [3, 4]) ? (int) $this->order_type : 0; //只能直播和点播的购买的订单
        switch ($this->order_type) {
            case 3:
                $this->mod = M('zy_order_live');
                break;
            case 4:
                $this->mod = M('zy_order_course');
                break;
            default:
                return $this->parseToData(['error_code' => 404], 0, '未能获取到该订单信息', 200);
        }
        $order = $this->mod->where(['id' => $this->order_id, 'uid' => $this->mid])->save(['is_del' => 1]);
        if ($order) {
            return $this->parseToData(['order_id' => (int) $this->order_id, 'order_type' => (int) $this->order_type], 1, '删除成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '删除失败,请稍后重试', 200);
    }

    /**
     * 加入看单 （订单）
     */
    public function addFreeOrder()
    {
        $video_id = intval($this->vid);
        $vtype    = t($this->vtype);

        if (!$video_id || !$vtype) {
            return $this->parseToData(['error_code' => 400], 0, '请选择课程', 200);
        }

        if ($vtype == 1) {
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
                return $this->parseToData(['error_code' => 404], 0, '找不到该课程', 200);
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $video_id);
            if ($is_buy) {
                return $this->parseToData(['error_code' => 409], 0, '你可以直接学习该课程', 200);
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

            if ($prices['price'] != 0 && $video['is_charge'] != 1) {
                return $this->parseToData(['error_code' => 409], 0, '该课程为收费课程', 200);
            } else {
                $prices['now_price'] = 0;
            }

            $data = array(
                'uid'            => $this->mid,
                'muid'           => $teacher_uid,
                'video_id'       => $video['id'],
                'old_price'      => $prices['oriPrice'], //10
                'discount'       => $prices['oriPrice'],
                'discount_type'  => 3,
                'price'          => 0, //$prices['now_price']
                'coupon_id'      => 0,
                'order_album_id' => 0,
                'learn_status'   => 0,
                'ctime'          => time(),
                'order_type'     => 0,
                'is_del'         => 0,
                'pay_status'     => 3,
                'term'           => $video['term'],
                'time_limit'     => $video['term'] ? time() + (86400 * floatval($video['term'])) : 0,
                'mhm_id'         => $video['mhm_id'],
                // 'coupon_id'      => isset($ext_data['coupon_id']) ? intval($ext_data['coupon_id']) : 0,
            );

            $order_id = M('zy_order_course')->where(array('uid' => $this->mid, 'video_id' => $video['id']))->getField('id');
            if ($order_id) {
                $id = M('zy_order_course')->where(array('uid' => $this->mid, 'video_id' => $video['id']))->save($data);
            } else {
                $id = M('zy_order_course')->add($data);
            }
            if ($id) {
                M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count');
                //M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count_mark');
                return $this->parseToData(['video_id' => $video_id], 1, '购买成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
            }
        } else if ($vtype == 2) {
            //取得直播课程
            $live_info = D('ZyVideo', 'course')->where(array(
                'id'          => $video_id,
                'is_del'      => 0,
                'is_activity' => ['in', '1,5,6,7'],
                'type'        => 2,
                'listingtime' => array('lt', time()),
                'uctime'      => array('gt', time()),
            ))->field("id,video_title,mhm_id,t_price,v_price,is_charge,teacher_id,uid,
            listingtime,uctime,live_type")->find();

            //找不到直播课程
            if (!$live_info) {
                return $this->parseToData(['error_code' => 404], 0, '找不到该直播课程', 200);
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $video_id);
            if ($is_buy) {
                return $this->parseToData(['error_code' => 409], 0, '你可以直接学习该直播课程', 200);
            }

            $mz_price = getPrice($live_info, $this->mid, true, true, 2);

            if ($mz_price['price'] != 0 && $live_info['is_charge'] != 1) {
                return $this->parseToData(['error_code' => 409], 0, '该直播课程为收费课程', 200);
            } else {
                $live_info['now_price'] = 0;
            }

            //无过期非法信息则生成状态为已支付的订单数据
            $data = array(
                'uid'            => $this->mid,
                'live_id'        => $video_id,
                'old_price'      => $mz_price['oriPrice'],
                'discount'       => $mz_price['oriPrice'],
                'discount_type'  => 3,
                'price'          => 0, //$live_info['now_price'],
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
            $order_id = D('ZyOrderCourse', 'course')->order_live->where(array('uid' => $this->mid, 'live_id' => $video_id))->getField('id');
            if ($order_id) {
                $id = D('ZyOrderCourse', 'course')->order_live->where(array('uid' => $this->mid, 'live_id' => $video_id))->save($data);
            } else {
                $id = D('ZyOrderCourse', 'course')->order_live->add($data);
            }
            if ($id) {
                M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count');
                //M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count_mark');
                return $this->parseToData(['video_id' => $video_id], 1, '购买成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
            }
        } else if ($vtype == 3) {
            $this_mid    = $this->mid;
            $album       = D("Album", 'course')->getAlbumOneInfoById($video_id, 'id,price,mhm_id,album_title');
            $album_price = getAlbumPrice($album['id'], $this->mid);

            //找不到直播课程
            if (!$album) {
                return $this->parseToData(['error_code' => 404], 0, '找不到该套餐课程', 200);
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyAlbum($this->mid, $video_id);
            if ($is_buy) {
                return $this->parseToData(['error_code' => 409], 0, '你可以直接学习该套餐课程', 200);
            }

            if ($album_price['price'] != 0) {
                return $this->parseToData(['error_code' => 409], 0, '该套餐课程为收费课程', 200);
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
                'discount_type' => 3,
                'price'         => 0, //$album['now_price'],
                'learn_status'  => 0,
                'ctime'         => time(),
                'is_del'        => 0,
                'pay_status'    => 3,
                'mhm_id'        => $album['mhm_id'],
                'coupon_id'     => 0,
            );
            $order_id = D('ZyOrderCourse', 'course')->where(array('uid' => $this->mid, 'album_id' => $video_id))->getField('id');
            if ($order_id) {
                $id = D('ZyOrderCourse', 'course')->where(array('uid' => $this->mid, 'album_id' => $video_id))->save($data);
            } else {
                $id = D('ZyOrderCourse', 'course')->add($data);
            }
            if ($id) {
                //批量添加套餐下课程订单
                $video_ids       = trim(D("Album", 'course')->getVideoId($video_id), ',');
                $v_map['id']     = array('in', array($video_ids));
                $v_map["is_del"] = 0;
                $album_info      = M("zy_video")->where($v_map)->field("id,uid,video_title,mhm_id,teacher_id,
                                          v_price,t_price,discount,vip_level,endtime,starttime,limit_discount,type,term")
                    ->select();

                $insert_live_value   = "";
                $insert_course_value = "";
                $time                = time();

                $pay_data = ['pay_status' => 3, 'order_album_id' => $video_id, 'rel_id' => $data['rel_id'], 'ptime' => $time, 'discount_type' => 3, 'price' => 0.00];

                foreach ($album_info as $key => $video) {
                    //如果已经购买 则销毁，已有订单则改为支付
                    if ($video['type'] == 1) {
                        $video_pay_status = D("ZyOrderCourse", 'course')->where(array('uid' => $this_mid, 'video_id' => $video['id']))->field('id,pay_status')->find();
                        if ($video_pay_status['pay_status'] == 3 || $video_pay_status['pay_status'] == 6) {
                            unset($video);
                        } elseif ($video_pay_status['pay_status'] == 1 || $video_pay_status['pay_status'] == 2 || $video_pay_status['pay_status'] == 5) {
// || $video_pay_status['pay_status'] == 7
                            $pay_data['term']       = $video['term'];
                            $pay_data['time_limit'] = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                            D("ZyOrderCourse", 'course')->where(array('uid' => $this_mid, 'id' => $video_pay_status['id']))->save($pay_data);
                            unset($video);
                        }
                    }
                    if ($video['type'] == 2) {
                        $video_pay_status = D('ZyOrderCourse', 'course')->order_live->where(array('uid' => $this_mid, 'live_id' => $video['id']))->field('id,pay_status')->find();
                        if ($video_pay_status['pay_status'] == 3 || $video_pay_status['pay_status'] == 6) {
                            unset($video);
                        } elseif ($video_pay_status['pay_status'] == 1 || $video_pay_status['pay_status'] == 2 || $video_pay_status['pay_status'] == 5) {
// || $video_pay_status['pay_status'] == 7
                            $pay_data['term']       = $video['term'];
                            $pay_data['time_limit'] = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                            D('ZyOrderCourse', 'course')->order_live->where(array('uid' => $this_mid, 'id' => $video_pay_status['id']))->save($pay_data);
                            unset($video);
                        }
                    }

                    $album_info[$key] = $video;
                }
                $album_info = array_filter($album_info);

                foreach ($album_info as $key => $video) {
                    $time_limit = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                    if ($video['type'] == 2) {
                        $insert_live_value .= "('" . $this->mid . "','" . $video['id'] . "','" . $video['t_price'] . "','0.00','0','" . $video['price']['price'] . "','" . $video_id . "','0','3','" . time() . "','" . $album['mhm_id'] . "'," . time() . ",'0','" . $data['rel_id'] . "',{$video['term']},{$time_limit}),";
                    } else {
                        $insert_course_value .= "('" . $this->mid . "','" . $video['uid'] . "','" . $video['id'] . "','" . $video['v_price'] . "','" . ($video['price']['discount'] / 10) . "','" . $video['price']['dis_type'] . "','" . $video['price']['price'] . "','" . $video_id . "','0','3','" . time() . "','" . $album['mhm_id'] . "'," . time() . ",'0','" . $data['rel_id'] . "',{$video['term']},{$time_limit}),";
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

                M('album')->where(array('id' => $video_id))->setInc('order_count');
                M('album')->where(array('id' => $video_id))->setInc('order_count_mark');
                return $this->parseToData(['video_id' => $video_id], 1, '购买成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
            }
        } else if ($vtype == 4) {
            //取得课程
            $video = M('zy_teacher_course')->where(array(
                'course_id'   => $video_id,
                'is_del'      => 0,
                'is_activity' => 1,
                'uctime'      => array('gt', time()),
            ))->find();
            //找不到课程
            if (!$video) {
                return $this->parseToData(['error_code' => 404], 0, '找不到该课程', 200);
            }

            $is_buy = D('ZyOrderCourse', 'course')->isBuyLineCourse($this->mid, $video_id);
            if ($is_buy) {
                return $this->parseToData(['error_code' => 409], 0, '您可以直接学习该课程', 200);
            }

            //查询教师用户uid
            $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
            $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');
            if ($teacher_uid == $this->mid) {
                return $this->parseToData(['error_code' => 409], 0, '该课程不需要您购买', 200);
            }
            //取得价格
            $video['t_price'] = $video['course_price'];
            $prices           = getPrice($video, $this->mid, true, true);
            if ($prices['price'] != 0 && $video['is_charge'] != 1) {
                return $this->parseToData(['error_code' => 409], 0, '该课程为收费课程', 200);
            }

            //生成状态为支付的订单数据
            $order = M('zy_order_teacher');
            $data  = array(
                'uid'          => $this->mid,
                'video_id'     => $video['course_id'],
                'price'        => $prices['price'],
                'ctime'        => time(),
                'is_del'       => 0,
                'pay_status'   => 3,
                'time_limit'   => time() + 129600 * floatval($video['term']),
                'mhm_id'       => $video['mhm_id'], //课程机构id
                'learn_status' => 0,
                'tid'          => $video['teacher_id'],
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
                // M('zy_teacher_course')->where(array('course_id' => $video['course_id']))->setInc('course_order_count_mark');
                return $this->parseToData(['video_id' => $video['course_id']], 1, '购买成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
            }
        } elseif ($vtype == 6) {
            // 班级课
            return $this->addClassesOrder($video_id);
        }
    }

    /*
     *  获取申请退款配置
     * @return status 1=开启 0=关闭
     */
    public function refundConf()
    {
        $refundConf = model('Xdata')->get('admin_Config:refundConfig');
        return $this->parseToData($refundConf, 1, '申请退款配置获取成功', 200);
    }

    private function addClassesOrder($vid)
    {
        $classes = D('ZyVideo', 'course')->where(array(
            'id'          => $vid,
            'is_del'      => 0,
            'is_activity' => ['in', '1,5,6,7'],
            'type'        => 6,
            'listingtime' => array('lt', time()),
            'uctime'      => array('gt', time()),
        ))->field("id,video_title,mhm_id,t_price,v_price,is_charge,teacher_id,uid,
            listingtime,uctime,term,live_type")->find();
        $classes['price'] = getPrice($classes, $this->mid, true, true, 6);
        $data             = array(
            'uid'           => $this->mid,
            'classes_id'    => $classes['id'],
            'old_price'     => $classes['price']['oriPrice'],
            'price'         => 0,
            'learn_status'  => 0,
            'ctime'         => time(),
            'is_del'        => 0,
            'pay_status'    => 3,
            'mhm_id'        => $classes['mhm_id'] ?: 0,
            'muid'          => $classes['uid'],
            'discount'      => $classes['price']['oriPrice'],
            'discount_type' => 3,
            'order_type'    => 0,
            'term'          => $classes['term'],
            'time_limit'    => $classes['term'] ? time() + (86400 * floatval($classes['term'])) : 0,
            'coupon_id'     => 0,
            'agent_mhm_id'  => 0,
        );

        $order_id = D('ZyOrderCourse', 'course')->order_classes->where(array('uid' => $this->mid, 'classes_id' => $classes['id']))->getField('id');

        if ($order_id) {
            $id = D('ZyOrderCourse', 'course')->order_classes->where(['id' => $order_id])->save($data);
        } else {
            $id = D('ZyOrderCourse', 'course')->order_classes->add($data);
        }
        if ($id) {
            if ($coupon_id) {
                M('coupon_user')->where(array('id' => $coupon_id))->save(['status' => 1]);
            }
            M('zy_video')->where(array('id' => $classes['id']))->setInc('order_count');

            return $this->parseToData(['video_id' => $vid], 1, '购买成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
        }
    }
}
