<?php
namespace App\course\Lib\Service;

use Eduline\Service;

/**
 * API-线下课程
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class LineVideoService extends Service
{
    private $category; // 分类数据模型
    public function __construct()
    {
        parent::__construct();
        $this->video    = M('ZyVideo');
        $this->category = model('VideoCategory');
    }
    /*
     *我购买的线下课
     */
    public function getMyList()
    {
        $uid    = $this->user_id ?: $this->mid;
        $size   = $this->count ?: 10;
        $status = $this->status ?: 0;

        // $lineclass = D('ZyLineClass', 'course')->getUserBuyLineclass($this->user_id, $size);

        $map['uid']          = $uid;
        $map['is_del']       = 0;
        $map['pay_status']   = 3;
        $map['learn_status'] = $status ? 2 : ['neq', 2];

        $data = M('zy_order_teacher')->where($map)->field('id,video_id,learn_status,ctime')->order('ctime desc')->findPage($size);
        foreach ($data['data'] as $key => &$val) {
            $learn_status = $val['learn_status'];
            $order_id     = $val['id'];
            $ctime        = $val['ctime'];
            // 线下课数据
            $val = D('ZyLineClass', 'course')->getLineclassById($val['video_id'], 2);
            unset($val['is_collect']);
            $t_data              = M('user')->where('uid =' . $val['teacher_uid'])->field('uname,phone,email')->find();
            $val['tname']        = $t_data['uname'];
            $val['tphone']       = $t_data['phone'];
            $val['temail']       = $t_data['email'];
            $val['learn_status'] = (int) $learn_status;
            $val['order_id']     = (int) $order_id;
            $val['order_time']   = $ctime;
        }
        unset($val);
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }

    /*
     *获取我的授课（讲师）
     */
    public function getTeacherList()
    {
        $uid = $this->user_id ?: $this->mid;
        if (!is_teacher($uid)) {
            return $this->parseToData(['error_code' => 409], 0, '请先成为讲师', 200);
        }
        $size = $this->count ? $this->count : 10;

        $lineclass = D('ZyLineClass', 'course')->getTeacherLineclass($uid, $size);
        return $this->parseToData($lineclass['data'] ?: [], 1, '获取成功', 200);
    }

    public function manageMyList()
    {
        $limit      = $this->limit ?: 6;
        $map['tid'] = M("zy_teacher")->where("uid=" . $this->mid)->getField('id');

        if ($this->status == 1) {
            $map['pay_status']   = 3;
            $map['learn_status'] = ['neq', 2];
        } else if ($this->status == 2) {
            $map['learn_status'] = 2;
        } else {
            return $this->parseToData(['error_code' => 400], 0, '参数错误', 200);
        }

        $map['is_del'] = 0;
        $data          = M('zy_order_teacher')->where($map)->findPage($limit);
        foreach ($data["data"] as $key => &$val) {
            $cover        = M('zy_teacher_course')->where(['course_id' => $val['video_id']])->getfield('cover');
            $val['cover'] = getCover($cover, 280, 160);
            //授课info
            $tc_data              = M('zy_teacher_course')->where('course_id =' . $val['video_id'])->field('course_name,address')->find();
            $s_info               = M('user')->where('uid =' . $val['uid'])->field('uname,sex,phone,email')->find();
            $val['course_name']   = $tc_data['course_name'];
            $val['address']       = $tc_data['address'] ?: '暂无';
            $val['student_name']  = $s_info['uname'];
            $val['student_sex']   = $s_info['sex'];
            $val['student_phone'] = $s_info['phone'];
            $val['student_email'] = $s_info['email'];
            $val['order_time']    = $val['ctime'];
        }
        unset($val);
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }

    /*
     *我收藏的线下课
     */
    public function getCollectList()
    {
        $this->user_id = (!$this->user_id) ? $this->mid : $this->user_id;
        $size          = $this->count ? $this->count : 10;

        $collect = D('ZyCollection', 'classroom')->where(['source_table_name' => 'zy_teacher_course', 'uid' => $this->user_id])->findPage($size);
        foreach ($collect['data'] as $key => $val) {
            $val = D('ZyLineClass', 'course')->getLineclassById($val['source_id'], 2) ?: [];
            unset($val['source_table_name']);
            $collect['data'][$key] = $val;
        }

        return $this->parseToData($collect['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * Eduline获取线下课程列表接口
     * 参数：
     * page 页数
     * count 每页条数
     * return   课程列表
     */
    public function getList()
    {
        // 销量和评论排序
        $orders = array(
            'default'      => 'view_nums DESC,course_id DESC',
            'new'          => 'ctime DESC',
            't_price'      => 'course_price ASC',
            't_price_down' => 'course_price DESC',
            'hot'          => 'course_order_count DESC',
        );
        $limit = $this->count ? $this->count : 20;
        if (isset($orders[$this->data['orderBy']])) {
            $order = $orders[$this->data['orderBy']];
        } else {
            $order = $orders['default'];
        }

        $time  = time();
        $where = "is_del=0 AND is_activity=1 AND uctime>$time";
        if (isset($this->data['time'])) {
            list($listingtime, $uctime) = explode(',', $this->data['time']);
            if ($listingtime && $uctime) {
                $where .= " AND ((( $listingtime<listingtime and listingtime<$uctime) or ( $listingtime<uctime and uctime<$uctime))
                or ($listingtime<listingtime and uctime<$uctime ) or (listingtime<$listingtime and $uctime<uctime ))";
            }
        } else {
            $where .= " AND uctime>$time ";
        }

        $this->data['cateId'] = intval($this->data['cateId']);
        if ($this->data['cateId'] > 0) {
            $idlist = implode(',', $this->category->getVideoChildCategory(intval($this->data['cateId']), 1));
            if ($idlist) {
                $where .= " AND course_category IN($idlist)";
            }

        }

        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $where .= " AND mhm_id=".$this->mhm_id;
        }else{
            //机构的课程
            if (isset($this->data['school_id'])) {
                $where .= " AND mhm_id={$this->school_id}";
            } 
        }
        $list = M('zy_teacher_course')->where($where)->order($order)->limit($this->_limit())->select();
        if ($list) {
            // return $this->parseToData(['error_code' => 404], 0, '暂时没有更多线下课程', 200);
            foreach ($list as &$value) {
                $value['t_price']      = $value['course_price'];
                $value['price']        = getPrice($value, $this->mid, true, false, 4); // 计算价格
                $value['imageurl']     = getAttachUrlByAttachId($value['cover']);
                $teacher               = D('ZyTeacher', 'classroom')->getTeacherInfoByMap(['id' => $value['teacher_id']], 'uid,name');
                $value['teacher_name'] = $teacher['name'] ?: '';
                $value['teacher_uid']  = $teacher['uid'] ?: '';

                // 是否已购买
                $status          = M('zy_order_teacher')->where(array('uid' => $this->mid, 'video_id' => $value['course_id']))->getField('pay_status');
                $value['is_buy'] = $status ? 1 : 0;
            }
            unset($value);
        }

        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    /**
     * Eduline获取线下课程详情接口
     * 参数：
     * id  课程id
     * return   课程详情
     */
    public function getInfo()
    {
        $id   = intval($this->data['id']);
        $data = D('ZyLineClass', 'course')->getLineclassById($id);
        if (!$data) {
            return $this->parseToData(['error_code' => 404], 0, '线下课程不存在', 200);
        }
        $data['school_info'] = $data['school_info'] ?: (object) $data['school_info'];
        // 是否已购买
        $data['is_buy'] = D('ZyOrderCourse', 'course')->isBuyLineCourse($this->mid, $id) ? 1 : 0;

        return $this->parseToData($data, 1, '获取成功', 200);
    }

    //获取线下课程筛选条件
    public function screen()
    {
        //机构列表
        $schoolMap = ['status' => 1, 'is_del' => 0];
        $field     = 'id,title';
        if ($this->open_school) {
            $data['school'] = D('School', 'school')->where($schoolMap)->field($field)->select() ?: [];
        }
        //时间筛选
        $data['time']['listingtime'] = time();
        $data['time']['uctime']      = $data['time']['listingtime'] + 86400;

        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * 确认线下课完成
     */
    public function confirmFinish()
    {
        $id                  = $this->id;
        $map['learn_status'] = $this->status;
        $res                 = M('zy_order_teacher')->where('id=' . $id)->save($map);
        if ($res) {
            return $this->parseToData([], 1, '确认成功', 200);
        } else {
            return $this->parseToData([], 0, '确认失败', 200);
        }
    }
}
