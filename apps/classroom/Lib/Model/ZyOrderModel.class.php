<?php

namespace App\classroom\Lib\Model;

use Eduline\Model;

/**
 * 课程订单模型
 * @author xiewei <master@xiew.net>
 * @version 1.0
 */
class ZyOrderModel extends Model
{

    //套餐订单模型
    protected $albumOrder = null;

    /**
     * 模型初始化
     * @return void
     */
    public function _initialize()
    {
        $this->albumOrder = D('ZyOrderCourse','course');
    }

    /**
     * 通过套餐取得某个用户的课程订单列表
     * @param integer $id 套餐订单ID，
     * @param string $vl 该套餐包含的全部课程的id列表，逗号分割值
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

        $data = $this->where($where)->order('order_album_id DESC,id')->select();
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
        $id = $this->albumOrder->getAlbumOrderId($uid, $albumId);
        if (!$id) {
            return false;
        }

        $array = $this->where("order_album_id='$id' AND learn_status IN(0,1,2)")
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
        if ($status[0] == $count) {//全部没开始
            return 0;
        } elseif ($status[2] == $count) {//全部学习完成
            return 2;
        } else {//各种状态都有
            return 1;
        }
    }

    /**
     * 课程或套餐的学习状态
     * @param integer $uid 用户UID
     * @param integer $id 课程ID/套餐ID
     * @param $type 1为课程，否则为套餐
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
     * 查询一个用户是否购买过一个套餐
     * @param integer $uid 用户UID
     * @param integer $albumId 套餐ID
     * @return integer|false 返回对应的套餐订单ID，如果失败则返回false
     */
    public function isBuyAlbum($uid, $albumId)
    {
        $video = $this->where(array('uid' => $uid, 'order_album_id' => $albumId, 'order_type' => 1))->field('id,pay_status')->find();
        if ($video['pay_status'] == 3) {
            return $video['id'];
        } else {
            return false;
        }
//        return $this->albumOrder->getAlbumOrderId($uid, $albumId);
    }

    /**
     * 查询一个用户是否购买过一个课程
     * @param integer $uid 用户UID
     * @param integer $albumId 课程ID
     * @return integer|false 返回对应的课程订单状态 ，如果失败则返回false
     */
    public function isBuyVideo($uid, $videoId)
    {
        $video = $this->where(array('uid' => $uid, 'video_id' => $videoId,'pay_status'=>['neq',7]))->field('id,pay_status')->find();
        if ($video['pay_status'] == 3) {
            return $video['id'];
        } else {
            return false;
        }
    }

    /**
     * @name 获取订单
     */
    public function getVideoOrderList($map, $limit = 20)
    {
        $list = $this->where($map)->findPage($limit);
        return $this->haddleData($list);
    }

    /**
     * @name 处理数据
     */
    protected function haddleData(array $list)
    {
        if ($list['data']) {
            foreach ($list['data'] as &$val) {
                // 处理数据
                $val['video_info']          = D('ZyVideo','course')->where(['id' => $val['video_id']])->field(['video_title', 'cover', 'video_intro'])->find();
                $val['video_info']['cover'] = getCover($val['video_info']['cover']);
            }
            unset($val);
        }
        return $list;
    }

    /**
     * 查询一个用户是否购买过一个线下课程
     * @param integer $uid 用户UID
     * @param integer $videoId 课程ID
     * @return integer|false 返回对应的课程订单状态 ，如果失败则返回false
     */
    public function isBuyLineCourse($uid, $videoId)
    {
        $video = M('zy_order_teacher')->where(array('uid' => $uid, 'video_id' => $videoId))->field('id,pay_status')->find();
        if ($video['pay_status'] == 3) {
            return $video['id'];
        } else {
            return false;
        }
    }

}
