<?php
namespace App\course\Lib\Service;

use Eduline\Service;

class ClassesService extends Service
{
    protected $error  = ''; //错误信息
    protected $coupon = []; //当前优惠券信息
    /**
     * 购物车批量付款
     */
    public function buyVideos()
    {
        $post = $this->data;
        $vid  = intval($post['vids']); // 课程id
        if (!$vid) {
            return $this->parseToData(['error_code' => 400], 0, '请勾选要提交的课程', 200);
        }

        $total_price = 0;
        $pay_status  = (int) M('zy_order_classes')->where(array('uid' => intval($this->mid), 'classes_id' => $val, 'course_hour_id' => 0, 'is_del' => 0, 'pay_status' => ['neq', 7]))->getField('pay_status');

        if ($pay_status === 3) {
            return $this->parseToData(['error_code' => 409], 0, '该课程你已经购买,无需重复购买', 200);
        } else if ($pay_status == 4) {
            return $this->parseToData(['error_code' => 409], 0, '该课程正在申请退款', 200);
        }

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
        $videodata        = mStr($classes['video_title'], 25);
        if ($classes['price']['price'] <= 0 || $classes['is_charge'] == 1) {
            // 免费
            // $this->addOrder($avideos[$val], $avideos[$val]['price'], array(), 'video');
        } else {
            // 当购买过之后，或者课程的创建者是当前购买者的话，价格为0
            $classes['is_buy'] = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $vid);
            $total_price += ($classes['is_buy'] || $classes['uid'] == $this->mid) ? 0 : round($classes['price']['price'], 2);
        }

        //需要付费
        if ($total_price > 0) {
            //使用优惠券
            $this->coupon_id = (int) $this->coupon_id ?: 0;
            if ($this->coupon_id) {
                $total_price = $this->useCoupon($this->coupon_id, $total_price);
                if ($total_price === false) {
                    return $this->parseToData(['error_code' => 409], 0, $this->error, 200);
                }
                if ($total_price === 0) {
                    $coupon_id = M('coupon_user')->where(['id' => $this->coupon_id])->getField('cid');
                    // $vtype     = 'zy_classes';
                    $res = $this->addOrder($classes, $coupon_id);
                    if ($res) {
                        $order_info = $this->getSourceInfo($vid);
                        return $this->parseToData(['is_free' => 1, 'order_info' => $order_info], 1, '购买成功', 200);
                    } else {
                        return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
                    }
                }
            }
            $ext_data = [
                'coupon_id' => $this->coupon_id,
                'dis_type'  => $this->coupon['type'],
                'price'     => $total_price,
            ];
            $ext_asb = [];
            // if ($post['asb']) {
            // 班级课暂无拼团
            // $ext_asb = $this->dealWithAssembleOrder($post['asb'], $vid);
            // return $this->parseToData($ext_asb, 0, 'testData', 200);
            // }
            $order = D('ZyService', 'classroom')->buyOnlineClasses(intval($this->mid), $vid, $ext_data, [], $ext_asb);
            if ($order === 2) {
                return $this->parseToData(['error_code' => 409], 0, '购买课程已经下架', 200);
            }
            if ($order === true) {
                $pay_pass_num = thirdpartyOrderNum();

                //测试实际记录金额
                $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
                if ($tpay_switch['tpay_switch'] && $this->pay_for != 'lcnpay') {
                    $total_price = '0.01';
                }

                //购买订单生成成功
                $pay_id = D('ZyRecharge', 'classroom')->addRechange(array(
                    'uid'          => $this->mid,
                    'type'         => 1,
                    'money'        => $total_price,
                    'note'         => "{$this->site['site_keyword']}在线教育-购买课程：{$videodata}",
                    'pay_type'     => $this->pay_for == 'wxpay' ? 'app_wxpay' : $this->pay_for,
                    'pay_pass_num' => $pay_pass_num,
                ));
                if (!$pay_id) {
                    return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);
                }

                $pay_data['is_free'] = 0;
                $pay_for             = in_array($this->pay_for, array('alipay', 'wxpay', 'lcnpay')) ? [$this->pay_for] : ['alipay', 'wxpay', 'lcnpay'];
                foreach ($pay_for as $p) {
                    switch ($p) {
                        case "alipay":
                            $pay_data['alipay'] = $this->alipay(array(
                                'vid'          => $vid,
                                'total_fee'    => $total_price,
                                'out_trade_no' => $pay_pass_num,
                                'vtype'        => 'zy_classes',
                                'subject'      => "{$this->site['site_keyword']}在线教育-购买课程：{$videodata}",
                                'coupon_id'    => $this->coupon_id,
                            ), 'video');
                            break;
                        case "wxpay":
                            $pay_data['wxpay'] = $this->wxpay([
                                'vid'          => $vid,
                                'total_fee'    => $total_price * 100,
                                'out_trade_no' => $pay_pass_num,
                                'vtype'        => 'zy_classes',
                                'subject'      => "{$this->site['site_keyword']}在线教育-购买课程：{$videodata}",
                                'coupon_id'    => $this->coupon_id,
                            ], 'video');
                            break;
                        case "lcnpay":
                            $res = $this->lcnpay([
                                'vid'          => $vid,
                                'total_fee'    => $total_price,
                                'out_trade_no' => $pay_pass_num,
                                'vtype'        => 'zy_classes',
                                'subject'      => "购买课程：{$videodata}",
                                'coupon_id'    => $this->coupon_id,
                            ], 'video');
                            if ($res === true) {
                                return $this->parseToData((object) [], 1, '购买成功', 200);
                            } else {
                                return $this->parseToData(['error_code' => 409], 0, $res, 200);
                            }
                            break;
                    }
                }
                return $this->parseToData($pay_data, 1, '请继续支付', 200);

            } else if ($order === 1) {
                return $this->parseToData(['error_code' => 409], 0, '该课程你不需要购买', 200);
            } else if ($order === 2) {
                return $this->parseToData(['error_code' => 409], 0, '找不到课程', 200);
            } else if ($order === 4) {
                return $this->parseToData(['error_code' => 409], 0, '创建订单失败', 200);
            } else if ($order === 5) {
                return $this->parseToData(['error_code' => 409], 0, '平台分成比例不存在', 200);
            } else if ($order === 6) {
                return $this->parseToData(['error_code' => 409], 0, '课程不属于机构', 200);
            } else if ($order === 7) {
                return $this->parseToData(['error_code' => 409], 0, '该课程机构不存在', 200);
            } else if ($order === 8) {
                return $this->parseToData(['error_code' => 409], 0, '该课程讲师不存在', 200);
            } else if ($order === 9) {
                return $this->parseToData(['error_code' => 409], 0, '添加分成明细失败', 200);
            }
            return $this->parseToData(['error_code' => 409], 0, '订单生成失败', 200);
        }

        return $this->parseToData(['error_code' => 409], 0, '交易异常', 200);
    }

    private function addOrder($classes, $coupon_id = 0)
    {
        $data = array(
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
            'discount_type' => $coupon_id ? 3 : 5,
            'order_type'    => 0,
            'term'          => $classes['term'],
            'time_limit'    => $classes['term'] ? time() + (86400 * floatval($classes['term'])) : 0,
            'coupon_id'     => $coupon_id,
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

            return true;
        } else {
            return false;
        }
    }

    /**
     * @name 获取资源信息
     */
    protected function getSourceInfo($source_id = 0)
    {
        $info = [];
        //课程订单
        $info = D('ZyVideo', 'course')->where(['id' => $source_id])->find();
        if ($info) {
            // 处理数据
            $info['video_score']         = round($info['video_score'] / 20); // 四舍五入
            $info['vip_level']           = intval($info['vip_level']);
            $info['reviewCount']         = D('ZyReview', 'classroom')->getReviewCount(1, intval($info['id']));
            $info['video_title']         = $info['video_title'];
            $info['video_intro']         = $info['video_intro'];
            $info['video_category_name'] = getCategoryName($info['video_category'], true);
            $info['cover']               = getCover($info['cover'], 280, 160);
            $info['iscollect']           = D('ZyCollection', 'classroom')->isCollect($info['id'], 'zy_classes', intval($this->mid));
            $info['follower_count']      = (int) D('ZyCollection', 'classroom')->where(['source_table_name' => 'zy_classes', 'source_id' => $source_id])->count() ?: 0;
            $info['mz_price']            = getPrice($info, $this->mid, true, true, 6);
            $info['isSufficient']        = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $info['mz_price']['price']);
            // $info['isGetResource']       = isGetResource(1, $info['id'], array(
            //     'video',
            //     'upload',
            //     'note',
            //     'question',
            // ));
            $info['isBuy']       = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $source_id);
            $info['is_play_all'] = ($info['isBuy'] || floatval($info['mz_price']['price']) <= 0) ? 1 : 0;
            if ($this->open_school) {
                $info['school_info'] = D('School', 'school')->getSchoolInfoById($info['mhm_id']);
            }
        }
        return $info;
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
     * 购买单独课时
     */
    public function buyCourseHourById()
    {
        $post = $this->data;
        $vid  = $post['vid']; // 课程id
        $sid  = $post['sid']; // 课时id
        $uid  = $this->mid;

        $video_title = mStr(M('zy_video')->where(['id' => $vid])->getField('video_title'), 25);

        $vtype         = 'zy_classes';
        $session_title = mStr(M('zy_video_section')->where(['zy_video_section_id' => $sid])->getField('title'), 25);
        $order         = D('ZyService', 'classroom')->buyOnlineClassesHour(intval($this->mid), $vid, $sid);
        $price         = M('zy_video_section')->where(['zy_video_section_id' => $sid])->getField('course_hour_price');

        //需要付费
        if ($order === 2) {
            return $this->parseToData(['error_code' => 409], 0, '课程已经下架', 200);
        }
        if ($order === true) {
            $pay_pass_num = thirdpartyOrderNum();

            //测试实际记录金额
            $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
            if ($tpay_switch['tpay_switch'] && $this->pay_for != 'lcnpay') {
                $price = '0.01';
            }
            //购买订单生成成功
            $pay_id = D('ZyRecharge', 'classroom')->addRechange(array(
                'uid'          => $this->mid,
                'type'         => 1,
                'money'        => $price,
                'note'         => "{$this->site['site_keyword']}在线教育-购买课时：{$video_title}——{$session_title}",
                'pay_type'     => $this->pay_for == 'wxpay' ? 'app_wxpay' : $this->pay_for,
                'pay_pass_num' => $pay_pass_num,
            ));

            if (!$pay_id) {
                return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);
            }

            $pay_data['is_free'] = 0;
            $pay_for             = in_array($this->pay_for, array('alipay', 'wxpay', 'lcnpay')) ? [$this->pay_for] : ['alipay', 'wxpay', 'lcnpay'];
            foreach ($pay_for as $p) {
                switch ($p) {
                    case "alipay":
                        $pay_data['alipay'] = $this->alipay(array(
                            'vid'          => $vid,
                            'sid'          => $sid,
                            'total_fee'    => $price,
                            'out_trade_no' => $pay_pass_num,
                            'vtype'        => $vtype,
                            'subject'      => "{$this->site['site_keyword']}在线教育-购买课时：{$video_title}——{$session_title}",
                        ), 'video');
                        break;
                    case "wxpay":
                        $pay_data['wxpay'] = $this->wxpay([
                            'vid'          => $vid,
                            'sid'          => $sid,
                            'total_fee'    => $price * 100,
                            'out_trade_no' => $pay_pass_num,
                            'vtype'        => $vtype,
                            'subject'      => "{$this->site['site_keyword']}在线教育-购买课时：{$video_title}——{$session_title}",
                        ], 'video');
                        break;
                    case "lcnpay":
                        $res = $this->lcnpay([
                            'vid'          => $vid,
                            'sid'          => $sid,
                            'total_fee'    => $price,
                            'out_trade_no' => $pay_pass_num,
                            'vtype'        => $vtype,
                            'subject'      => "购买课时：{$video_title}——{$session_title}",
                        ], 'video');

                        if ($res === true) {
                            return $this->parseToData((object) [], 1, '购买成功', 200);
                        } else {
                            return $this->parseToData(['error_code' => 409], 0, $res, 200);
                        }
                        break;
                }
            }
            return $this->parseToData($pay_data, 1, '请继续支付', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '订单生成失败', 200);

    }

        // 我收藏的课程
    public function getCollectList()
    {
        $limit = 9;

        $uid = intval($this->mid);
        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';
        $ctablename = C('DB_PREFIX') . 'zy_collection';

        $fields = '';
        $fields .= "{$ctablename}.`uid`,{$ctablename}.`collection_id` as `cid`,";

        $fields .= "{$vtablename}.*";
        //拼接条件
        $where = "{$ctablename}.`source_table_name`='zy_video' and {$ctablename}.`uid`={$uid}";
        $where .= " AND {$vtablename}.type = 6";
        $where .= " AND {$vtablename}.is_del = 0";
        //取数据
        $data = M('ZyCollection')->join("{$vtablename} on {$ctablename}.`source_id`={$vtablename}.`id`")->where($where)->field($fields)->limit($this->_limit())->select();
        //循环计算课程价格
        foreach ($data as &$val) {
            $val['price']       = getPrice($val, $this->mid);
            $val['imageurl']    = getCover($val['cover'], 280, 160);
            $val['video_score'] = round($val['video_score'] / 20); // 四舍五入
            $val['iscollect']   = 1;
            if ($this->open_school) {
                $val['school_info'] = D('School', 'school')->getSchoolInfoById($val['mhm_id']);
            }
            $val['live_id']       = $val['id'];
            $val['teacher_name']  = D('ZyTeacher', 'classroom')->where(['id'=>$val['teacher_id']])->getField('name') ?: '';
            $val['buy_count']     = (int) M('zy_order_classes')->where(array('classes_id' => $val['id']))->count();
            $val['section_count'] = (int) M('zy_video_section')->where(['vid' => $val['id'], 'pid' => ['neq', 0]])->count();
        }
        unset($val);
        $data = $data ?: [];
        
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    public function getMyList()
    {
        $uid = intval($this->data['uid']) ? intval($this->data['uid']) : $this->mid;
        // 拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';
        $otablename = C('DB_PREFIX') . 'zy_order_classes';
        // 拼接字段
        $fields = '';
        $fields .= "{$otablename}.`learn_status`,{$otablename}.`uid`,{$otablename}.`id` as `oid`,{$otablename}.`term`,{$otablename}.`time_limit`,{$otablename}.`course_hour_id`,";
        $fields .= "{$vtablename}.`video_title`,{$vtablename}.`video_category`,{$vtablename}.`id`,{$vtablename}.`video_intro`,{$vtablename}.video_score,";
        $fields .= "{$vtablename}.`cover`,{$vtablename}.`teacher_id`,{$vtablename}.video_order_count,{$vtablename}.t_price,";
        $fields .= "{$vtablename}.`video_order_count_mark`";// ,{$vtablename}.`video_address`
        // 不是通过套餐购买的
        $where = "{$otablename}.`is_del`=0 and {$otablename}.`uid`={$uid} AND {$otablename}.pay_status = 3 AND $vtablename.type= 6";

        $data = M('zy_order_classes')->join("{$vtablename} on {$otablename}.`classes_id`={$vtablename}.`id`")->where($where)->field($fields)->limit($this->_limit())->select();
        foreach ($data as &$val) {
            $val['price']         = $val['t_price']; //getPrice ( $val, $this->mid ); // 计算价格
            $val['cover']         = $val['imageurl']         = getCover($val['cover'], 280, 160);
            $val['type']          = 6;
            $val['video_score']   = round($val['video_score'] / 20); // 四舍五入
            $val['teacher_name']  = D('ZyTeacher', 'classroom')->where(['id'=>$val['teacher_id']])->getField('name') ?: '';
            $val['buy_count']     = (int) M('zy_order_classes')->where(array('classes_id' => $val['id']))->count();
            $val['section_count'] = (int) M('zy_video_section')->where(['vid' => $val['id'], 'pid' => ['neq', 0]])->count();
            $val['time_limit']    = ($val['term'] == 0) ? "永久有效" : "有效期至：" . date('Y年m月d日', $val['time_limit']);
            $hid                  = intval($val['course_hour_id']);
            if ($hid) {
                $re                       = M('zy_video_section')->where(['zy_video_section_id' => $hid])->field('title,course_hour_price')->find();
                $val['course_hour_name']  = $re['title'];
                $val['course_hour_price'] = $re['course_hour_price'];
            }
        }
        unset($val);
        $data = $data ? $data : [];
        return $this->parseToData($data, 1, '获取成功', 200);
    }

        //获取我的授课（讲师）
    public function getTeacherClassesList()
    {
        $uid = intval($this->data['uid']) ? intval($this->data['uid']) : $this->mid;
        if (!is_teacher($uid)) {
            return $this->parseToData(['error_code' => 409], 0, '请先成为讲师', 200);
        }
        $teacher_id     = M('zy_teacher')->where('uid = ' . $uid)->getField('id');
        $map['_string'] = " uid = {$uid} OR teacher_id = $teacher_id";
        $map['is_del']  = 0;
        $map['type']    = 6;
        $fields         = 'id,video_title,t_price,cover,video_order_count,video_order_count_mark,video_collect_count';
        $data           = M('zy_video')->where($map)->field($fields)->order('utime desc')->findPage($this->count);
        foreach ($data['data'] as &$val) {
            $val['price']         = $val['t_price'];
            $val['imageurl']      = getAttachUrlByAttachId($val['cover']);
            $val['type']          = 1;
            $val['buy_count']     = (int) M('zy_order_classes')->where(array('classes_id' => $val['id']))->count();
            $val['section_count'] = (int) M('zy_video_section')->where(['vid' => $val['id'], 'pid' => ['neq', 0]])->count();
        }
        unset($val);
        $data = $data['data'] ? $data['data'] : [];

        return $this->parseToData($data, 1, '获取成功', 200);
    }
}
