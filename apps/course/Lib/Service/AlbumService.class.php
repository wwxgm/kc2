<?php
namespace App\course\Lib\Service;

use Eduline\Service;

/**
 * API-套餐课程
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class AlbumService extends Service
{
    private $category; // 分类数据模型
    public function __construct()
    {
        parent::__construct();
        $this->video    = D('Album', 'course');
        $this->category = model('VideoCategory');
    }
    
    /**
     * 获取套餐分类
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-16
     * @return   [type]                         [description]
     */
    public function getCategory()
    {
        $data    =  model('CategoryTree')->setTable('zy_currency_category')->getNetworkList(0,1);
        $data    = $this->parseCateList($data, 0);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /** 分类数据解析 **/
    public function parseCateList($list, $pid = false)
    {
        $data = [];
        if ($list) {
            foreach ($list as $v) {
                $item          = [];
                $item['id']    = $v['id'];
                $item['title'] = $v['title'];
                $childs        = $this->parseCateList($v['child'], ($pid === false) ? false : $v['id']);
                if ($childs) {
                    $item['child'] = $childs;
                }
                $data[]                              = $item;
            }
            $pid !== false && array_unshift($data, ['id' => $pid, 'title' => '全部']);
        }

        return (array) $data ?: [];
    }


    //获取套餐程筛选条件
    // public function screen()
    // {
    //     //机构列表
    //     $schoolMap = ['status' => 1, 'is_del' => 0];
    //     $field     = 'id,title';
    //     if ($this->open_school) {
    //         $data['school'] = D('School', 'school')->where($schoolMap)->field($field)->select() ?: [];
    //     }
    //     //时间筛选
    //     $data['time']['listingtime'] = time();
    //     $data['time']['uctime']      = $data['time']['listingtime'] + 86400;

    //     return $this->parseToData($data, 1, '获取成功', 200);
    // }

    /**
     * Eduline获取套餐课程列表接口
     * 参数：
     * page 页数
     * count 每页条数
     * return   课程列表
     */
    public function getList()
    {
        // 销量和评论排序
        $orders = array(
            'default'      => 'view_nums DESC,collect_count DESC,order_count DESC',
            'new'          => 'ctime DESC',
            'price'        => 'price ASC',
            'price_down'   => 'price DESC',
            'hot'          => 'order_count DESC',
        );
        //$limit = $this->count ? $this->count : 10;
        if (isset($orders[$this->data['orderBy']])) {
            $order = $orders[$this->data['orderBy']];
        } else {
            $order = $orders['default'];
        }

        $time  = time();
        $where = "is_del=0 AND status=1";
        $this->data['cateId'] = intval($this->data['cateId']);
        if ($this->data['cateId'] > 0) {
            $where .= ' AND album_category LIKE "%,'.$this->data['cateId'].',%"';
        }

        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $where .= ' AND (id IN (select aid from ' . C('DB_PREFIX') . 'zy_video_mount where aid > 0 and mhm_id = ' . $this->mhm_id . ') OR mhm_id = ' . $this->mhm_id . ')';
        }
        $list = D('Album', 'course')->where($where)->order($order)->findPage($this->count);
        if ($list['data']) {
            foreach ($list['data'] as &$val) {
                $all_price       = getAlbumPrice($val['id'], $this->mid);
                $val['price']    = $all_price['price'];
                $val['oPrice']   = $all_price['oriPrice'];
                $val['disPrice'] = $all_price['disPrice'];
                $val['imageurl'] = getCover($val['cover'], 280, 160);
                $val['pay_url']  = jiami("{$val['id']},zy_album");
                // 列表页简介去掉图片
                //$img_preg = '/<\s*img\s+[^>]*?src\s*=\s*(\'|\")(.*?)\\1[^>]*?\/?\s*>/i';
                $val['album_intro']  = t($val['album_intro']);
                // 查询活动
                $event = D('ZyCourseEvents','classroom')->getEventInfo(['course_type'=>3,'course_id'=>$val['id']]);
                if($event){
                    $val['has_event'] = 1;
                    $val['event_type_info'] = $event['event_type_info'];
                }
                //计算营销数据 前端有判断开关
                $val['order_count_mark'] = $val['order_count_mark']+$val['order_count'];
            }
            unset($val);
        }

        if ($list['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        return $this->parseToData($list['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * Eduline获取套餐课程详情接口
     * 参数：
     * id  课程id
     * return   课程详情
     */
    public function getInfo()
    {
        $id   = intval($this->data['id']);
        $data = D('Album', 'course')->where(['id'=>$id])->find();
        if (!$data) {
            return $this->parseToData(['error_code' => 404], 0, '套餐课程不存在', 200);
        }
        if ($data['status'] == 0) {
            return $this->parseToData(['error_code' => 404], 0, '套餐课程待审核', 200);
        }

        //获取所有课程信息
        $album_video = D('Album', 'course')->getVideoId($id);
        $videoData = array();
        if ($album_video) {
            $tMap['id']     = array('IN', trim($album_video, ','));
            $tMap['is_del'] = array('eq', 0);
            $videoData = D('ZyVideo', 'course')->where($tMap)->field('id,teacher_id,t_price,video_title,cover,video_intro,type,live_type')->select();
        }
        $tch_ids = array();
        //原价
        foreach ($videoData as $key => $val) {
            $tch_ids[$key] = $val['teacher_id'];
            $oPrice += $val['t_price'];
            //总课时
            if ($val['type'] == 1) {
                $videoData[$key]['sectionNum'] = 0;
                $secmap                        = array();
                $secmap['vid']                 = $val['id'];
                $secmap['pid']                 = array('neq', 0);
                $secmap['is_activity']         = 1;
                $count                         = M('zy_video_section')->where($secmap)->count();
                $videoData[$key]['sectionNum'] = $count;
            }
            if ($val['type'] == 2) {
                $videoData[$key]['sectionNum'] = 0;

                $videoData[$key]['sectionNum'] = D('Live', 'live')->liveRoom->where(array('live_id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->count();
                if (!$videoData[$key]['sectionNum']) {
                    $videoData[$key]['sectionNum'] = 0;
                }
                $live_id[$key] = D('Live', 'live')->where(array('id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->getField('teacher_id');
            }
            //课程图片
            $videoData[$key]['imageurl']   = getImageUrlByAttachId($val['cover']) ?: '';
            //课程简介处理
            $videoData[$key]['video_intro']= t($val['video_intro']);
        }
        if ($live_id) {
            $tch_ids = array_merge($tch_ids, $live_id);
        }

        $tids = array_unique(array_filter($tch_ids)); //去掉重复讲师id
        $tidr = implode(",", $tids);
        /*讲师信息*/
        $tdata    = D('ZyTeacher', 'classroom')->where(array('id' => array('IN', trim($tidr, ","))))->select();
        $teachers = '';
        foreach ($tdata as $key => $val) {
            $teachers .= $val['name'] . '　';
            if ($key == 0) {
                $tdata[$key]['fans_count'] = model('Follow')->where(array('tid' => $val['id']))->count();
                $fans_state                = M('UserFollow')->where(array('uid' => $this->mid, 'tid' => $val['id']))->find();
                $tdata[$key]['fans_state'] = $fans_state ? 1 : 0;

                $teacher_vip = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $val['title_category'])->find();
                if ($teacher_vip['cover'] > 0) {
                    $tdata[$key]['teacher_vip_cover'] = getCover($teacher_vip['cover'], 19, 19);
                }
                //讲师头像
                $tdata[$key]['imageurl']   = getImageUrlByAttachId($val['head_id']) ?: '';
            }
        }

        $data['videoData']   = $videoData ?: [];
        $data['video_count'] = count($videoData);
        $data['teacher']     = $tdata ?: [];
        $data['imageurl']    = getImageUrlByAttachId($data['cover']) ?: '';
        // 是否已购买
        $data['is_buy'] = D('ZyOrderCourse', 'course')->isBuyAlbum($this->mid, $id) ? 1 : 0;
        // 是否已收藏
        $data['isCollect'] = D('ZyCollection', 'classroom')->isCollect($id, 'album');
        // 价格处理
        $data['price']     = getAlbumPrice($id, $this->mid)['price'];

        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * @name 获取指定用户可使用的优惠券
     */
    public function getCanUseCouponList()
    {
        $list = D('Album', 'course')->getCanuseCouponList($this->mid,$this->album_id, $this->canot);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    /**
     * 购买套餐课程
     */
    public function buyAlbum()
    {
        $post = $this->data;
        $album_id = $post['album_id']; // 套餐id
        $uid  = $this->mid;
        if (empty($album_id)) {
            return $this->parseToData(['error_code' => 400], 0, '请选择要购买的套餐', 200);
        }

        $total_price = 0;
        $pay_status  = M('zy_order_album')->where(array('uid' => $uid, 'album_id' => $album_id, 'is_del' => 0, 'pay_status' => ['neq', 7]))->getField('pay_status');

        if ($pay_status == 3) {
            return $this->parseToData(['error_code' => 409], 0, '该套餐你已经购买,无需重复购买', 200);
        } else if ($pay_status == 4) {
            return $this->parseToData(['error_code' => 409], 0, '该套餐正在申请退款', 200);
        }

        $albumData          = D("Album", "course")->getAlbumById($album_id);
        $albumData['now_price'] = getAlbumPrice($album_id, $uid)['price'];
        if ($albumData['now_price'] <= 0) {
            $result = $this->addOrder($uid,$albumData);
            if($result){
                return $this->parseToData((object) [], 1, '购买成功', 200);
            }else{
                return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
            }
        } else {
            // 当购买过之后，或者课程的创建者是当前购买者的话，价格为0
            $albumData['is_buy'] = D('ZyOrderCourse', 'course')->isBuyAlbum($uid, $album_id);
            $total_price += ($albumData['is_buy'] || $albumData['uid'] == $uid) ? 0 : round($albumData['now_price'], 2);
        }
        //需要付费
        if ($total_price > 0) {
            //同步更新过期的支付订单
            //D('Coupon','classroom')->checkOverdueOrder($this->mid);
            //使用优惠券
            $this->coupon_id = (int) $this->coupon_id ?: 0;
            if ($this->coupon_id) {
                $total_price = $this->useCoupon($this->coupon_id, $total_price);
                if ($total_price === false) {
                    return $this->parseToData(['error_code' => 409], 0, $this->error, 200);
                }
                if ($total_price === 0) {
                    $coupon_id = M('coupon_user')->where(['id' => $this->coupon_id])->getField('cid');
                    $res       = $this->addOrder($uid,$albumData, $coupon_id);
                    if ($res) {
                        $order_info = D("Album", "course")->getAlbumById($album_id);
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

            $order = D('ZyService', 'classroom')->buyOnlineAlbum($uid, $album_id, $ext_data);
            if ($order === 2) {
                return $this->parseToData(['error_code' => 409], 0, '购买套餐已经下架', 200);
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
                    'uid'          => $uid,
                    'type'         => 1,
                    'money'        => $total_price,
                    'note'         => "{$this->site['site_keyword']}在线教育-购买套餐：{$albumData['album_title']}",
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
                                'vid'          => $album_id,
                                'total_fee'    => $total_price,
                                'out_trade_no' => $pay_pass_num,
                                'vtype'        => 'zy_album',
                                'subject'      => "{$this->site['site_keyword']}在线教育-购买套餐：{$albumData['album_title']}",
                                'coupon_id'    => $this->coupon_id,
                            ), 'video');
                            break;
                        case "wxpay":
                            $pay_data['wxpay'] = $this->wxpay([
                                'vid'          => $album_id,
                                'total_fee'    => $total_price * 100,
                                'out_trade_no' => $pay_pass_num,
                                'vtype'        => 'zy_album',
                                'subject'      => "{$this->site['site_keyword']}在线教育-购买套餐：{$albumData['album_title']}",
                                'coupon_id'    => $this->coupon_id,
                            ], 'video');
                            break;
                        case "lcnpay":
                            $res = $this->lcnpay([
                                'vid'          => $album_id,
                                'total_fee'    => $total_price,
                                'out_trade_no' => $pay_pass_num,
                                'vtype'        => 'zy_album',
                                'subject'      => "购买套餐：{$albumData['album_title']}",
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

            }
            return $this->parseToData(['error_code' => 409], 0, '订单生成失败', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
    }

    //加入看单
    private function addOrder($uid,$album)
    {
        //无过期非法信息则生成状态为已支付的订单数据
        $data = array(
            'uid'           => $uid,
            'album_id'      => $album['id'],
            'old_price'     => $album['price'],
            'discount'      => $album['price'],
            'discount_type' => 5,
            'price'         => 0,
            'learn_status'  => 0,
            'ctime'         => time(),
            'is_del'        => 0,
            'pay_status'    => 3,
            'rel_id'        => 0,
            'mhm_id'        => $album['mhm_id'] ?: 0,
            'coupon_id'     => 0,
            'agent_mhm_id'  => 0,
        );
        $order_id = D('ZyOrderCourse', 'course')->order_album->where(array('uid' => $uid, 'album_id' => $album['id']))->getField('id');

        if ($order_id) {
            $id = D('ZyOrderCourse', 'course')->order_album->where(array('uid' => $uid, 'album_id' => $album['id']))->save($data);
        } else {
            $id = D('ZyOrderCourse', 'course')->order_album->add($data);
        }
        if ($id) {
            //批量添加套餐下课程订单
            $video_ids            = trim(D('Album', 'course')->getVideoId($album['id']), ',');

            $v_map['id']          = array('in', array($video_ids));
            $v_map["is_del"]      = 0;
            $v_map['is_activity'] = ['in', '1,5,6,7'];
            $v_map['uctime']      = array('gt', time());
            $v_map['listingtime'] = array('lt', time());

            $album_info           = M("zy_video")->where($v_map)->field("id,uid,video_title,mhm_id,teacher_id,v_price,t_price,discount,vip_level,endtime,starttime,limit_discount,type,term")
                ->select();

            $insert_live_value   = "";
            $insert_course_value = "";
            $time                = time();

            $pay_data = ['pay_status' => 3, 'order_album_id' => $album['id'], 'rel_id' => $data['rel_id'], 'ptime' => $time, 'discount_type' => 0, 'price' => 0.00];

            foreach ($album_info as $key => $video) {
                //如果已经购买 则销毁，已有订单则改为支付
                $vtype  = $video['type'];
                $to_arr = [
                    1 => ["zy_order_course", 'video_id'],
                    2 => ["zy_order_live", 'live_id'],
                ];
                $po_map = [
                    'uid'              => $uid,
                    $to_arr[$vtype][1] => $video['id'],
                ];
                $pay_status = M($to_arr[$vtype][0])->where($po_map)->field('id,pay_status')->find();
                if (in_array($pay_status['pay_status'], [3, 6, 9])) {
                    unset($video);
                } elseif (in_array($pay_status['pay_status'], [1, 2, 5])) {
                    $pay_data['term']       = $video['term'];
                    $pay_data['time_limit'] = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                    M($to_arr[$vtype][0])->where(array('uid' => $uid, 'id' => $pay_status['id']))->save($pay_data);
                    unset($video);
                }
                $album_info[$key] = $video;
            }
            $album_info = array_filter($album_info);

            foreach ($album_info as $key => $video) {
                $video['term'] = $video['term'] ?: 0;
                $time_limit    = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                if ($video['type'] == 2) {
                    $insert_live_value .= "('{$uid}','{$video['id']}','{$video['t_price']}','0.00','0','0','{$album['id']}','0','3','{$time}','{$video['mhm_id']}','{$time}','0','{$data['rel_id']}',{$video['term']},{$time_limit}),";
                } else {
                    $insert_course_value .= "('{$uid}','{$video['uid']}','{$video['id']}','{$video['v_price']}','" . ($video['price']['discount'] / 10) .
                        "','0','0','{$album['id']}','0','3','{$time}','{$video['mhm_id']}','{$time}','0','{$data['rel_id']}',{$video['term']},{$time_limit}),";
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

            M('album')->where(array('id' => $album['id']))->setInc('order_count');
            M('album')->where(array('id' => $album['id']))->setInc('order_count_mark');

            return true;
        } else {
            return false;
        }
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
                $this->error = '该优惠券不能用于购买套餐';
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
            return $price;
        }
        $this->error = '使用优惠券失败,请重新尝试';
        return false;
    }

    /*
     *我收藏的套餐
     */
    public function getCollectList()
    {
        $uid  = $this->mid;
        $size = $this->count ? $this->count : 10;

        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'album';
        $ctablename = C('DB_PREFIX') . 'zy_collection';

        $fields = '';
        $fields .= "{$ctablename}.`uid`,{$ctablename}.`collection_id` as `cid`,";
        $fields .= "{$vtablename}.*";
        //拼接条件
        $where = "{$ctablename}.`source_table_name`='album' and {$ctablename}.`uid`={$uid}";
        $where .= " AND {$vtablename}.is_del = 0";
        //取数据
        $data = D('ZyCollection', 'classroom')->join("{$vtablename} on {$ctablename}.`source_id`={$vtablename}.`id`")->where($where)->field($fields)->limit($size)->select();
        //循环计算课程价格
        foreach ($data as &$val) {
            $val['price']       = getAlbumPrice($val['id'], $uid)['price'];
            $val['imageurl']    = getCover($val['cover'], 280, 160);
            //计算营销数据 前端有判断开关
            $val['order_count_mark'] = $val['order_count_mark']+$val['order_count'];
            $album_video = D('Album', 'course')->getVideoId($val['id']);
            $tMap['id']     = array('IN', trim($album_video, ','));
            $tMap['is_del'] = array('eq', 0);
            $val['video_count'] = D('ZyVideo', 'course')->where($tMap)->count() ?: '0';
        }
        unset($val);
        $data = $data ?: [];
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /*
     *添加点评api
     */
    public function addReview()
    {
        $album_id = intval($this->data['album_id']);
        //查看此人是否已经购买此套餐
        $isbuy = D('ZyOrderCourse', 'course')->isBuyAlbum($this->mid, $album_id);
        if (!$isbuy) {
            return $this->parseToData(['error_code' => 409], 0, '需要购买之后才能点评', 200);
        }
        $album_uid = D("Album", "course")->where(['id'=>$album_id])->getField('uid');
        $data['uid']            = intval($this->mid);
        $data['fid']            = $data['app_uid'] = $album_uid;
        $data['to_comment_id']  = 0;
        $data['app_id']         = $album_id;
        $data['app_table']      = 'album';
        $data['to_comment']     = filter_keyword(t($this->data['content']));
        $data['ctime']          = time();
        
        if ($data['to_comment'] == '') {
            return $this->parseToData(['error_code' => 400], 0, '请输入评价内容', 200);
        }
        $i = M('zy_comment')->add($data);
        if ($i) {
            return $this->parseToData([], 1, '评价成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '评价失败', 200);
        }
    }

    /**
     * 获取套餐点评列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @return   [type]                         [description]
     */
    public function getCommentList()
    {
        $album_id = intval($this->data['album_id']);
        if (!$album_id) {
            return $this->parseToData(['error_code' => 400], 0, '没有该套餐信息', 200);
        }
        //获取讲师评价
        $map['app_id']        = $album_id;
        $map['app_table']     = 'album';
        $map['to_comment_id'] = 0;
        $data          = M("zy_comment")->where($map)->order('ctime desc')->findPage($this->data['count']);

        if ($data['data'] && $data['gtLastPage'] !== true) {
            foreach ($data['data'] as $key => $value) {
                $data['data'][$key]["username"]     = getUsername($value['uid']);
                $data['data'][$key]['userface']     = getUserFace($value['uid'], 'm');
                //套餐评论数
                unset($map);
                $map['app_table']     = 'album';
                $map['to_comment_id'] = $value['id'];
                $data['data'][$key]['comment_count']  = (int)M('zy_comment')->where($map)->count() ?: 0;
                //套餐点赞数
                unset($map);
                $map['source_id']             = $value['id'];
                $map['source_table_name']     = 'album';
                $data['data'][$key]['zan_count']  = (int)M('zy_vote')->where($map)->count() ?: 0;
            }
            return $this->parseToData($data['data'], 1, '获取成功', 200);
        }
        return $this->parseToData([], 1, '获取成功', 200);
    }

    //获取我购买的套餐
    public function getMyAlbumList()
    {
        $uid  = intval($this->data['uid']) ? intval($this->data['uid']) : $this->mid;
        $size = $this->count ? $this->count : 10;
        // 拼接两个表名
        $vtablename = C('DB_PREFIX') . 'album';
        $otablename = C('DB_PREFIX') . 'zy_order_album';
        // 拼接字段
        $fields = '';
        $fields .= "{$otablename}.`uid`,{$otablename}.`id` as `oid`,";
        $fields .= "{$vtablename}.`album_title`,{$vtablename}.`album_category`,{$vtablename}.`id`,{$vtablename}.`album_intro`,";
        $fields .= "{$vtablename}.`cover`,{$vtablename}.order_count,{$vtablename}.price,{$vtablename}.`order_count_mark`";
        
        $where = "{$otablename}.`is_del`=0 and {$otablename}.`uid`={$uid} AND {$otablename}.pay_status = 3";

        $data = M('zy_order_album')->join("{$vtablename} on {$otablename}.`album_id`={$vtablename}.`id`")->where($where)->field($fields)->findPage($size);
        //数据处理
        foreach ($data['data'] as &$val) {
            $val['price']       = getAlbumPrice($val['id'], $uid)['price'];
            $val['imageurl']    = getCover($val['cover'], 280, 160);
            //计算营销数据 前端有判断开关
            $val['order_count_mark'] = $val['order_count_mark']+$val['order_count'];
            $album_video = D('Album', 'course')->getVideoId($val['id']);
            $tMap['id']     = array('IN', trim($album_video, ','));
            $tMap['is_del'] = array('eq', 0);
            $val['video_count'] = D('ZyVideo', 'course')->where($tMap)->count() ?: '0';
        }
        unset($val);
        $data = $data['data'] ? $data['data'] : [];
        return $this->parseToData($data, 1, '获取成功', 200);
    }

}
