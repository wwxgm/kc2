<?php
namespace App\course\Lib\Model;

use Eduline\Model;

/**
 * 课程订单模型
 * @author xiewei <master@xiew.net>
 * @version 1.0zy_order_course
 */
class ZyOrderCourseModel extends Model
{

    public $table_name        = 'zy_order_course'; //映射到表
    public $order_album       = null;
    public $order_live        = null;
    public $order_line_course = null;
    public $order_classes     = null;

    /**
     * 模型初始化
     * @return void
     */
    public function _initialize()
    {
        $this->order_album       = M('zy_order_album');
        $this->order_classes     = M('zy_order_classes');
        $this->order_live        = M('zy_order_live');
        $this->order_line_course = M('zy_order_teacher');
    }

    /**
     * 通过教师id获取教师姓名
     */
    public function teacherId($id)
    {
        $teacher_info = M("zy_teacher")->where("id=" . $id)->find();
        return $teacher_info["name"];
    }

    public function courseId($id)
    {
        $course_info = $this->where("course_id=" . $id)->find();
        return $course_info["course_name"];
    }

    /**
     * 通过套餐取得某个用户的课程订单列表
     * @param integer $id 套餐订单ID，
     * @param string  $vl 该套餐包含的全部课程的id列表，逗号分割值
     * @param boolean $useVidKey 返回数组是否使用video_id作为键名
     * @return array 返回包含该用户订购某个套餐下面的课程订单列表
     */
    public function getAlbumOrderList($id, $vl = null, $useVidKey = false)
    {
        $where = "order_album_id = '$id'";
        //设置了$vl 那么将单独购买的课程也查询出来
        $vl = $vl ? getCsvInt($vl, 0, true) : false;
        if ($vl) {
            $where .= " OR video_id IN($vl)";
        }

        $data = $this->order_album->where($where)->order('order_album_id DESC,id')->select();
        if (!$data) {
            return array();
        }

        if ($useVidKey) {
            $array = array();
            foreach ($data as $val) {
                $array[$val['video_id']] = $val;
            }
            return $array;
        }
        return $data;
    }

    /**
     * 取得套餐学习状态
     * @param integer $uid 用户UID
     * @param integer $albumId 课程ID
     * @return integer|false (课程学习状态(0:未开始,1:学习中,2:已完成))，失败返回false
     */
    public function getVideoLearnStatus($uid, $videoId)
    {
        return $this->where(array('uid' => $uid, 'video_id' => $videoId))->getField('learn_status');
    }

    /**
     * 取得套餐学习状态
     * @param integer $uid 用户UID
     * @param integer $albumId 套餐ID
     * @return integer|false (套餐学习状态(0:未开始,1:学习中,2:已完成))，失败返回false
     */
    public function getAlbumLearnStatus($uid, $albumId)
    {
        $id = $this->order_album->getAlbumOrderId($uid, $albumId);
        if (!$id) {
            return false;
        }

        $array = $this->order_album->where("order_album_id='$id' AND learn_status IN(0,1,2)")
            ->field('distinct learn_status')->select();
        if (!$array) {
            return false;
        }

        $count = count($array);
        //状态次数
        $status = array(0, 0, 0);
        foreach ($array as $val) {
            $status[$val['learn_status']] += 1;
        }
        if ($status[0] == $count) {
//全部没开始
            return 0;
        } elseif ($status[2] == $count) {
//全部学习完成
            return 2;
        } else {
//各种状态都有
            return 1;
        }
    }

    /**
     * 课程或套餐的学习状态
     * @param integer $uid 用户UID
     * @param integer $id 课程ID/套餐ID
     * @param         $type 1为课程，否则为套餐
     * @return integer|false (课程/套餐学习状态(0:未开始,1:学习中,2:已完成))，失败返回false
     */
    public function getLearnStatus($uid, $id, $type)
    {
        if ($type == 1) {
            return $this->getVideoLearnStatus($uid, $id);
        } else {
            return $this->getAlbumLearnStatus($uid, $id);
        }
    }

    /**
     * 设置课程学习状态
     * @param integer $uid 用户ID
     * @param integer $video_id 视频ID
     * @param integer $status 学习状态(0:未开始,1:学习中,2:已完成)
     */
    public function setLearnStatus($uid, $video_id, $status)
    {
        return $this->where(array('uid' => $uid, 'video_id' => $video_id))->save(array('learn_status' => $status));
    }

    /**
     * 查询一个用户是否购买过一个课程
     * @param integer $uid 用户UID
     * @param integer $albumId 课程ID
     * @return integer|false 返回对应的课程订单状态 ，如果失败则返回false
     */
    public function isBuyVideo($uid, $videoId)
    {
        $video_album = D('Album','course')->isBelongAlbum($uid,$videoId);
        if($video_album == 1){
            return $video_album;
        }else{
            $order_map = $this->_CourseOrderMap($uid, $videoId);

            $video = $this->where($order_map)->field('id,pay_status')->find();
            if (in_array($video['pay_status'], [3, 4, 6])) {
                return $video['id'];
            } else if ($video['pay_status'] == 8) {
                $is_vip_course = D('ZyVideo', 'course')->isUserVipCourse($uid, $videoId);
                return $is_vip_course ? $video['id'] : false;
            } else {
                return false;
            }
        }
    }

    /**
     * 查询一个用户是否购买过一个课程的某个课时
     * @param integer $uid 用户UID
     * @param integer $albumId 课程ID
     * @return integer|false 返回对应的课程订单状态 ，如果失败则返回false
     */
    public function isBuyVideoHour($uid, $videoId, $course_hour_id)
    {
        $order_map = $this->_CourseOrderMap($uid, $videoId, $course_hour_id);

        $video = $this->where($order_map)->field('id,pay_status')->find();
        if ($video['pay_status'] == 3 || $video['pay_status'] == 4 || $video['pay_status'] == 6) {
            return $video['id'];
        } else {
            return false;
        }
    }

    /**
     * 查询一个用户是否购买过一个课程
     * @param integer $uid 用户UID
     * @param integer $albumId 课程ID
     * @return integer|false 返回对应的课程订单状态 ，如果失败则返回false
     */
    public function isBuyLive($uid, $videoId)
    {
        $video_album = D('Album','course')->isBelongAlbum($uid,$videoId);
        if($video_album == 1){
            return $video_album;
        }else{
            $order_map = $this->_LiveOrderMap($uid, $videoId);
            $video     = $this->order_live->where($order_map)->field('id,pay_status')->find();
            if ($video['pay_status'] == 3 || $video['pay_status'] == 4 || $video['pay_status'] == 6) {
                return $video['id'];
            } else if ($video['pay_status'] == 8) {
                $is_vip_course = D('ZyVideo', 'course')->isUserVipCourse($uid, $videoId);
                return $is_vip_course ? $video['id'] : false;
            } else {
                return false;
            }
        }
    }

    /**
     * 查询一个用户是否购买过一个课程的某个课时
     * @param integer $uid 用户UID
     * @param integer $albumId 课程ID
     * @return integer|false 返回对应的课程订单状态 ，如果失败则返回false
     */
    public function isBuyLiveHour($uid, $liveId, $course_hour_id)
    {
        $order_map = $this->_LiveOrderMap($uid, $liveId, $course_hour_id);

        $video = $this->order_live->where($order_map)->field('id,pay_status')->find();
        if ($video['pay_status'] == 3 || $video['pay_status'] == 4 || $video['pay_status'] == 6) {
            return $video['id'];
        } else {
            return false;
        }
    }

    /**
     * 查询一个用户是否购买过一个套餐
     * @param integer $uid 用户UID
     * @param integer $albumId 套餐ID
     * @return integer|false 返回对应的套餐订单状态 ，如果失败则返回false
     *         $data['is_buy'] = D('ZyOrderCourse','course')->isBuyAlbum($this->mid ,$id );
     */
    public function isBuyAlbum($uid, $album_id)
    {
        $album = $this->order_album->where(array('uid' => $uid, 'album_id' => $album_id))->field('id,pay_status')->find();
        if ($album['pay_status'] == 3 || $album['pay_status'] == 4 || $album['pay_status'] == 6) {
            return $album['id'];
        } else {
            return false;
        }
    }

    /**
     * 查询一个用户是否购买过一个线下课程
     * @param integer $uid 用户UID
     * @param integer $videoId 课程ID
     * @return integer|false 返回对应的课程订单状态 ，如果失败则返回false
     */
    public function isBuyLineCourse($uid, $videoId)
    {
        $video = $this->order_line_course->where(array('uid' => $uid, 'video_id' => $videoId))->field('id,pay_status')->find();
        if ($video['pay_status'] == 3 || $video['pay_status'] == 4 || $video['pay_status'] == 6) {
            return $video['id'];
        } else {
            return false;
        }
    }

    /**
     * 是否购买班级课程
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-18
     * @param    string|int $uid        用户UID
     * @param    string|int $classes_id 班级课程ID
     * @return   boolean|int
     */
    public function isBuyClasses($uid, $classes_id)
    {
        $classes = $this->order_classes->where(array('uid' => $uid, 'classes_id' => $classes_id, 'course_hour_id' => 0))->field('id,pay_status')->find();
        if ($classes['pay_status'] == 3 || $classes['pay_status'] == 4 || $classes['pay_status'] == 6) {
            return $classes['id'];
        } else {
            return false;
        }
    }

    /**
     * 查询一个用户是否购买过一个课程的某个课时
     * @param integer $uid 用户UID
     * @param integer $classes_id 课程ID
     * @return integer|false 返回对应的课程订单状态 ，如果失败则返回false
     */
    public function isBuyClassesHour($uid, $classes_id, $course_hour_id)
    {
        $is_buy_classes = $this->isBuyClasses($uid, $classes_id);
        if ($is_buy_classes !== false) {
            return true;
        }
        $order_map = [
            'uid'            => $uid,
            'classes_id'     => $classes_id,
            'course_hour_id' => $course_hour_id,
            'pay_status'     => ['neq', 7],
        ];

        $order = $this->order_classes->where($order_map)->field('id,pay_status')->find();
        if ($order['pay_status'] == 3 || $order['pay_status'] == 4 || $order['pay_status'] == 6) {
            return $order['id'];
        }

        // 是否购买了科目
        $subject_id = D('VideoSection', 'course')->setTable('zy_video_section')->getTopSectionId($classes_id, $course_hour_id);

        $order_map['course_hour_id'] = $subject_id;
        $order                       = $this->order_classes->where($order_map)->field('id,pay_status')->find();
        if ($order['pay_status'] == 3 || $order['pay_status'] == 4 || $order['pay_status'] == 6) {
            return $order['id'];
        }

        return false;
    }

    /**
     * 查询指定用户的指定课程||课时订单详情
     * @param $uid
     * @param $course_id
     * @param $field
     * @param $course_hour_id 课时id 有则表示课程-课时
     * @return bool
     */
    public function findCourseOrder($uid, $course_id, $field, $course_hour_id)
    {
        $order_map = $this->_CourseOrderMap($uid, $course_id, $course_hour_id);

        $course_order_info = $this->where($order_map)->field($field)->find();

        return $course_order_info ? $course_order_info : false;
    }

    /**
     * 查询指定用户的指定直播课程||课时订单详情
     * @param $uid
     * @param $course_id
     * @param $field
     * @param $course_hour_id 课时id 有则表示课程-课时
     * @return bool
     */
    public function findLiveOrder($uid, $course_id, $field, $course_hour_id)
    {
        $order_map = $this->_LiveOrderMap($uid, $course_id, $course_hour_id);

        $course_order_info = $this->order_live->where($order_map)->field($field)->find();

        return $course_order_info ? $course_order_info : false;
    }

    public function _CourseOrderMap($uid, $course_id, $course_hour_id)
    {
        $order_map['uid']      = $uid;
        $order_map['video_id'] = $course_id;
        // $order_map['is_del']         = 0;
        $order_map['pay_status']     = ['neq', 7];
        $order_map['course_hour_id'] = $course_hour_id ?: 0;

        return $order_map;
    }

    public function _LiveOrderMap($uid, $course_id, $course_hour_id)
    {
        $order_map['uid']     = $uid;
        $order_map['live_id'] = $course_id;
        // $order_map['is_del']         = 0;
        $order_map['pay_status']     = ['neq', 7];
        $order_map['course_hour_id'] = $course_hour_id ?: 0;

        return $order_map;
    }

}
