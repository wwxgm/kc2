<?php
namespace App\course\Lib\Model;

use Eduline\Model;

/**
 * 课程模型 - 数据对象模型
 * @author wayne <idafoo@sina.com>
 * @version TS3.0
 */
class ZyVideoModel extends Model
{
    public $tableName = 'zy_video';
    protected $error  = '';
    public $mid       = 0;

    public function __construct()
    {
        parent::__construct();

        // 自动修复转码的数据
        $this->repairTranscodingData();
    }

    /**
     * 获取课程列表
     * @param $limit 记录数量
     * @param $is_activity 课程是否通过审核
     */
    public function getVideosList($limit = 20, $is_activity = 1, $is_del = 0, $map = array())
    {
        $map['is_del']      = $is_del; //搜索非隐藏内容
        $map['is_activity'] = $is_activity;
        $map['type']        = 1;
        $map['uctime']      = ['GT', time()];
        $map['listingtime'] = ['LT', time()];
        $list               = $this->where($map)->field('id,video_title,uid,is_activity,ctime')->order('ctime desc,id desc')->findPage($limit);
        foreach ($list['data'] as $key => $value) {
            $list['data'][$key]['user_title'] = getUserSpace($value['uid']);
        }
        return $list;
    }

    /**
     * 加载畅销榜单
     * @param $limit 记录数量
     * @param $is_activity 课程是否通过审核
     */
    public function getSellWell($limit = 17, $type = 0, $is_platform = null)
    {
        $where = array('is_del' => 0, 'is_activity' => 1, 'uctime' => array('gt', time()), 'listingtime' => array('lt', time()));
        if (OPEN_SCHOOL) {
            if (true === $is_platform) {
                $where['show_place'] = ['neq', 2];
            } elseif (false === $is_platform) {
                $where['show_place'] = ['neq', 1];
            }
        }

        if ($type && $type > 0) {
            $where['type'] = $type;
        }

        $order = 'video_order_count desc,ctime desc,video_collect_count desc,video_comment_count desc,video_score desc,video_question_count desc,video_note_count desc,listingtime desc';
        $field = 'id,video_title,mhm_id,video_binfo,video_intro,cover,v_price,t_price,vip_level,is_best,endtime,starttime,limit_discount,uid,teacher_id,type,view_nums,view_nums_mark';
        $list  = $this->where($where)->order($order)->limit($limit)->field($field)->select();
        foreach ($list as $key => &$value) {
            $value['money_data'] = getPrice($value, $this->mid, true, true);
        }
        unset($value);
        return $list;
    }

    /**
     * 根据分类ID获取课程列表
     */
    public function getVideoListByIds($ids, $limit = 6)
    {
        $map['video_category'] = array('in', $ids);
        $data                  = $this->where($map)->findPage($limit);
        foreach ($data['data'] as $key => $vo) {
            $data['data'][$key]['vuid']     = $vo['uid'];
            $data['data'][$key]['userinfo'] = model('Follow')->getFollowStateByFids($GLOBALS['ts']['mid'], $vo['uid']);
            $data['data'][$key]['is_buy']   = D("ZyOrderCourse", 'course')->isBuyVideo($GLOBALS['ts']['mid'], $vo['id']);
        }
        return $data;
    }

    /**
     * 获取课程信息
     * @param $id 课程id
     */
    public function getVideoById($id, $filed)
    {
        $map['id']          = $id;
        $data               = $this->where($map)->field($filed)->find();
        $data['uid']        = !$data['uid'] ? 0 : $data['uid'];
        $data['cover_path'] = getAttachUrlByAttachId($data['cover']);
        return $data;
    }

    /**
     * 获取课程标题
     */
    public function getVideoTitleById($id)
    {
        $field     = 'video_title';
        $map['id'] = $id;
        $data      = $this->where($map)->field($field)->find();
        return mStr($data['video_title'], 25);
    }

    /**
     *
     * 获取某个用户订购的课程
     * @param integer $uid
     * @param integer|null|false $findPage
     */
    public function getBuyVideo($uid, $findPage = false)
    {
        $order = D('ZyOrderCourse', 'course')->getTableName();
        $inSql = "SELECT video_id FROM {$order} WHERE uid={$uid}";
        $where = "is_del=0 AND uctime>" . time() . " AND is_activity=1 AND " .
            "(video_id IN($inSql) OR uid='{$uid}')";
        if (false !== $findPage) {
            return $this->where($where)->findPage($findPage);
        } else {
            return $this->where($where)->select();
        }
    }

    /**
     * guess_you_like
     */
    public function guessYouLike()
    {
        $map['is_del']      = 0;
        $map['is_activity'] = 1;
        $map['uctime']      = array('GT', time());
        $map['listingtime'] = array('LT', time());

        $order = 'video_collect_count desc,video_comment_count desc,video_question_count desc,video_note_count desc,video_score desc,video_order_count desc,listingtime desc';
        $field = "id,video_title,mhm_id,video_intro,cover,v_price,
                t_price,vip_level,is_best,endtime,starttime,limit_discount,uid,teacher_id,type";
        $data = $this->where($map)->order($order)->field($field)->limit(5)->select();
        foreach ($data as $key => $val) {
            $data[$key]['video_intro'] = mb_substr(t($val['video_intro']), 0, 50, 'utf-8');
            if ($this->open_school) {
                $data[$key]['mhmName'] = D('School', 'school')->getSchooldStrByMap(array('id' => $val['mhm_id']), 'title');
            }
            $data[$key]['money_data'] = getPrice($val, $this->mid, true, true);
        }
        return $data;
    }
    /**
     * @name 获取分类下的video数据
     * @param string $port 数据所显示的位置 PC APP
     * @param array $map 分类的查询条件
     * @param int $limit 分类的查询的数量
     * @return array 数据集信息
     */
    /**
     * @param $port 端口类型 PC APP
     * @param array $map 搜索条件
     * @param $limit 分页
     * @return array
     */
    public function cateVideo($port, $map = array(), $limit, $city)
    {
        $map['pid']     = 0;
        $result         = M('zy_currency_category')->where($map)->order('sort ASC')->limit($limit)->field('zy_currency_category_id,pid,title,middle_ids')->findAll();
        $cate_and_video = [];
        if ($result) {
            $prefix = C('DB_PREFIX');
            foreach ($result as $k => &$cate_video_list) {
                $cate_video_list['icon'] = getCover($cate_video_list['middle_ids'], 80, 80);
                //$sql = '(SELECT zy_currency_category_id FROM '.$prefix.'zy_currency_category WHERE pid IN ('.$cate_video_list['zy_currency_category_id'].') OR zy_currency_category_id="'.$cate_video_list['zy_currency_category_id'].'") AS c';
                $where = array(
                    'is_del'           => 0,
                    'is_activity'      => 1,
                    'uctime'           => array('gt', time()),
                    'listingtime'      => array('lt', time()),
                    'fullcategorypath' => array('like', "%,{$cate_video_list['zy_currency_category_id']},%"),
                );
                //$cate_video_list['video_list'] = $this->where($where)->join('AS v INNER JOIN '.$sql.' ON c.zy_currency_category_id = v.video_category')->order('v.cete_floor_sort asc')->limit(4)->select();
                $cate_video_list['video_list'] = $this->where($where)->order('cete_floor_sort asc')->limit(4)->select();
                if ($cate_video_list['video_list']) {
                    foreach ($cate_video_list['video_list'] as $key => $video) {
                        $cate_video_list['video_list'][$key]['price']       = getPrice($video, $this->mid); // 计算价格
                        $cate_video_list['video_list'][$key]['imageurl']    = getCover($video['cover'], 280, 160);
                        $cate_video_list['video_list'][$key]['video_score'] = round($video['video_score'] / 20); // 四舍五入
                    }
                }
            }
            unset($cate_video_list);
            return $result;
        }
    }
    /**
     * @name 获取某课程的章节数
     */
    public function getVideoSectionCount($vid = 0)
    {
        return (int) M('zy_video_section')->where(['vid' => $vid, 'pid' => ['gt', 0]])->count();
    }
    /**
     * @name 获取指定课程指定用户可以使用的优惠券
     */
    public function getCanuseCouponList($video_id = 0, $canot = 0)
    {
        if ($video_id) {
            $fields = $this->where(['id' => $video_id])->field(['t_price', 'mhm_id'])->find();
            $price  = $fields['t_price'];
            if ($canot == 1) {
                $coupons = D('Coupon', 'classroom')->getCanuseCouponList($this->mid, [1, 2, 5]);
            } else {
                $coupons = D('Coupon', 'classroom')->getCanuseCouponList($this->mid, [1, 2, 5], 'AND c.sid = ' . $fields['mhm_id']);
            }
            if ($coupons) {
                if (!$canot) {
                    //过滤全额抵消的优惠券
                    foreach ($coupons as $k => $v) {
                        switch ($v['type']) {
                            case "1":
                                //价格低于门槛价 || 至少支付0.01
                                if ($v['maxprice'] != '0.00' && $price < $v['maxprice'] || $price - $v['price'] <= 0) {
                                    unset($coupons[$k]);
                                }
                                break;
                            case "2":
                            default:
                                break;
                        }
                        if ($v['video_id'] != $video_id && $v['type'] == 5) {
                            unset($coupons[$k]);
                        }
                    }
                } else {
                    foreach ($coupons as $k => $v) {
                        if ($v['mhm_id'] == $fields['mhm_id']) {
                            switch ($v['type']) {
                                case "1":
                                    //价格低于门槛价 || 至少支付0.01
                                    if ($v['maxprice'] != '0.00' && $price >= $v['maxprice']) {
                                        unset($coupons[$k]);
                                    }
                                    break;
                                case "2":
                                    unset($coupons[$k]);
                                    break;
                                default:
                                    break;
                            }
                        }
                        if ($v['video_id'] == $video_id && $v['type'] == 5) {
                            unset($coupons[$k]);
                        }
                    }
                }
            }
        }
        return $coupons ? array_values($coupons) : [];
    }
    /**
     * @name 搜索
     */
    public function getListBySearch($map, $limit, $order = '')
    {
        $map['is_del']      = 0; //搜索非隐藏内容
        $map['is_activity'] = 1;
        $map['type']        = isset($map['type']) ? intval($map['type']) : 1;
        $map['uctime']      = ['GT', time()];
        $map['listingtime'] = ['LT', time()];
        if ($map['vip_level']) {
            //获取vip的模式
            $vip_pattern_config = model('Xdata')->get('admin_Config:vipPatternConfig');
            if ($vip_pattern_config['vip_switch'] == 1) {
                //阶梯模式
                $vip_map['is_del'] = 0;
                $vip_map['sort']   = array('elt', M('user_vip')->where('is_del=0 and id=' . $map['vip_level'])->getField('sort'));
                $user_vip          = M('user_vip')->where($vip_map)->field('id')->findAll();
                $user_vip          = getSubByKey($user_vip, 'id');
                $user_vip          = implode(',', $user_vip);
                unset($map['vip_level']);
                $map['_string'] = " vip_level in ($user_vip) ";
            }
        }
        $list = $this->where($map)->order($order)->findPage($limit);
        if ($list['data']) {
            foreach ($list['data'] as &$val) {
                $val['mz_price']     = getPrice($val, $this->mid, true, true); // 计算价格
                $val['price']        = $val['mz_price']['price'];
                $val['imageurl']     = getAttachUrlByAttachId($val['cover']); // getCover($val['cover'], 280, 160);
                $val['video_score']  = round($val['video_score'] / 20); // 四舍五入
                $val['teacher_name'] = D('ZyTeacher', 'classroom')->getField('name');
                if ($val['type'] == 6) {
                    $val['is_buy']    = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $val['id']) ?: 0;
                    $val['buy_count'] = M('zy_order_classes')->where(array('classes_id' => $val['id']))->field('id')->count();

                } else {
                    $val['is_buy']    = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $val['id']) ?: 0;
                    $val['buy_count'] = (int) D('ZyOrderClasses', 'course')->where(array('video_id' => $val['id']))->field('id')->count();
                }

                $val['section_count'] = (int) M('zy_video_section')->where(['vid' => $val['id'], 'pid' => ['neq', 0]])->field('zy_video_section_id')->count();
                // 查询活动
                $event = D('ZyCourseEvents', 'classroom')->getEventInfo(['course_type' => $val['type'], 'course_id' => $val['id']]);
                if ($event) {
                    $val['has_event']       = 1;
                    $val['event_type_info'] = $event['event_type_info'];
                }
            }
            unset($val);
        }
        return $list;
    }

    /**
     * @name 获取某机构下的所有课程
     * @$school_id  机构ID
     * @return  array  课程ID集合
     */
    public function getSchoolAllVideo($school_id)
    {
        $map = array('mhm_id' => $school_id, 'is_del' => 0, 'type' => 1, 'is_activity' => 1);
        $vid = $this->where($map)->field('id')->findALL();
        foreach ($vid as $k => &$v) {
            $new_vid[] = implode(',', $v);
        }
        unset($v);
        return $new_vid;
    }

    /**
     * @name 课程加入看单功能
     * @$video_id  机构ID
     * @$vtype  课程类型
     * @$coupon_id  卡券ID
     * @return  array  课程ID集合
     */
    public function addOrder($video_id, $vtype, $coupon_id)
    {
        $mid = $this->mid;
        //取得课程
        $filed = "id,uid,video_title,mhm_id,teacher_id,v_price,t_price,term,live_type";
        $video = $this->getVideoById($video_id, $filed);

        $is_buy = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $video_id);
        if ($is_buy) {
            return false;
        }

        //查询教师用户uid
        $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
        $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');

        //取得价格
        if ($vtype == 'zy_video') {
            $prices = getPrice($video, $this->mid, false, true);
        } else if ($vtype == 'zy_live') {
            $prices = getPrice($video, $this->mid, false, true, 2);
        } else if ($vtype == 'zy_classes'){
            $prices = getPrice($video, $this->mid, false, true, 6);
        }

        $data = array(
            'uid'            => $mid,
            'old_price'      => $prices['oriPrice'], //10
            'discount'       => round($prices['oriPrice'] - $prices['price'], 2),
            'discount_type'  => 3,
            'price'          => 0,
            'coupon_id'      => $coupon_id,
            'order_album_id' => 0,
            'learn_status'   => 0,
            'ctime'          => time(),
            'order_type'     => 0,
            'is_del'         => 0,
            'pay_status'     => 3,
            'term'           => $video['term'],
            'time_limit'     => $video['term'] ? time() + (86400 * floatval($video['term'])) : 0,
            'mhm_id'         => $video['mhm_id'],
            'rel_id'         => 0,
        );
        if ($vtype == 'zy_video') {
            $data['video_id'] = $video_id;
            $data['muid']     = $teacher_uid;

            $order = D('ZyOrderCourse', 'course');

            $order_id = $order->findCourseOrder($this->mid, $video['id'], 'id')['id'];

            if ($order_id) {
                $order_map = $order->_CourseOrderMap($this->mid, $video['id']);

                $id = M('zy_order_course')->where($order_map)->save($data);
            } else {
                $id = M('zy_order_course')->add($data);
            }
        } else if ($vtype == 'zy_live'){
            $data['live_id'] = $video_id;
            $order_id        = D('ZyOrderCourse', 'course')->order_live->where(array('uid' => $this->mid, 'live_id' => $video_id))->getField('id');
            if ($order_id) {
                $id = D('ZyOrderCourse', 'course')->order_live->where(array('uid' => $this->mid, 'live_id' => $video_id))->save($data);
            } else {
                $id = D('ZyOrderCourse', 'course')->order_live->add($data);
            }
        } else if ($vtype == 'zy_classes'){
            $data['classes_id'] = $video_id;
            $order_id        = D('ZyOrderCourse', 'course')->order_classes->where(array('uid' => $this->mid, 'classes_id' => $video_id))->getField('id');
            if ($order_id) {
                $id = D('ZyOrderCourse', 'course')->order_classes->where(array('uid' => $this->mid, 'classes_id' => $video_id))->save($data);
            } else {
                $id = D('ZyOrderCourse', 'course')->order_classes->add($data);
            }
        }

        if ($id) {
            if ($coupon_id) {
                M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $coupon_id))->save(['status' => 1]);
            }
            M('zy_video')->where(array('id' => $video['id']))->setInc('video_order_count');
            //M('zy_video')->where(array('id' => $video['id']))->setInc('video_order_count_mark');

            return true;
        }
        return false;
    }

    /**
     * 自动修复转码数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-04-10
     * @return   [type]                         [description]
     */
    private function repairTranscodingData()
    {
        // 查询是否存在转码数据
        $prefix = C('DB_PREFIX');
        $list   = M('transcoding t')->join('INNER JOIN `' . $prefix . 'zy_video_data` v ON t.transcoding_file_key=v.videokey')->where(['v.transcoding_status' => 2])->field(['t.*'])->select();
        if ($list) {
            $transcoding_ids = [];
            $vdata           = M('zy_video_data');
            foreach ($list as $t) {
                if ($vdata->where(['videokey' => $t['transcoding_file_key']])->data(json_decode($t['transcoding_info'], true))->save()) {
                    $transcoding_ids[] = $t['transcoding_id'];
                }

            }

            // 清理数据
            M('transcoding')->where(['transcoding_id' => ['in', $transcoding_ids]])->delete();
        }

    }

    public function isUserVipCourse($uid, $course_id)
    {
        // 用户会员等级
        $vip_type = M('zy_learncoin')->where(array('uid' => $uid, 'vip_expire' => array('egt', time())))->getField('vip_type');
        // 查询课程信息
        $vip_level = M('zy_video')->where('id=' . $course_id)->getField('vip_level');
        // 会员等级排序
        $user_level  = M('user_vip')->where('is_del=0 and id = ' . $vip_type)->getField('sort');
        $video_level = M('user_vip')->where('is_del=0 and id = ' . $vip_level)->getField('sort');
        // VIP价格计算
        if ($user_level && $video_level) {
            $vip_pattern_config = model('Xdata')->get('admin_Config:vipPatternConfig');
            //独立模式
            if ($vip_pattern_config['vip_switch'] == 0) {
                if ($user_level == $video_level) {
                    return true;
                }
            }
            //阶梯模式
            if ($vip_pattern_config['vip_switch'] == 1) {
                if ($user_level >= $video_level) {
                    return true;
                }
            }
        }
        return false;
    }
}
