<?php
namespace App\news\Lib\Model;

use Eduline\Model;

class TopicsModel extends Model
{
    protected $tableName = 'zy_topic';

    public function getCate($is_del, $mhm_id)
    {
        return M('zy_topic_category')->where(['is_del' => $is_del, 'mhm_id'=>$mhm_id])->order('sort ASC')->findAll();
    }
    //+阅读
    public function addread($id)
    {
        return $this->setInc('readcount', array('id' => $id), 1);
    }

    public function getAdmincate($is_del, $mhm_id)
    {
        $cate = M('zy_topic_category')->where(array('is_del' => $is_del, 'mhm_id'=>$mhm_id))->findAll();
        foreach ($cate as $k => $v) {
            $catelist[$v['zy_topic_category_id']] = $v['title'];
        }
        return $catelist;
    }

    public function getOnedata($id)
    {
        return $this->where(array('id' => $id))->find();
    }

    public function addNew($data)
    {
        return $this->add($data);
    }
    /**
     * 获取资讯
     * @param   boolean $with_plat_form 传入机构时是否同时显示平台资讯
     */
    public function getTopic($type, $cate, $map, $with_platform)
    {
        $map['is_del'] = 0;
        if ($cate) {
            $map['cate'] = $cate;
        }
        if (!isset($map['mhm_id'])) {
            $map['mhm_id'] = 0;
        } else if($with_platform){
            $in = implode(',', [0, $map['mhm_id']]);
            $map['mhm_id'] = ['in', $in];
        }
        $orders = 'id DESC';
        if ($type == 1) {	//最新
            $orders = '`dateline` DESC';
        } else if ($type == 2) {	//热门
            $orders = '`readcount` DESC';
        } else if ($type == 3) {	//推荐最新
            $orders = '`re` DESC, `dateline` DESC';
        }else if ($type == 4) {	//排序
            $orders = '`re_sort` DESC';
        }
        return $this->where($map)->order($orders)->findPage(10);
    }

    public function setTj($id)
    {
        $data = $this->where(array('ids' => $id))->find();
        if ($data['re'] == 1) {
            $this->where(array('id' => $id))->save(array('re' => 0));
            echo '设为推荐';
        } else {
            $this->where(array('id' => $id))->save(array('re' => 1));
            echo '取消推荐';
        }
    }

    public function savedata($data, $id)
    {
        return $this->where(array('id' => $id))->save($data);
    }

    public function getTjlist($limit = 20, $mhmId)
    {
        $map['re']     = 1;
        $map['is_del'] = 0;
        $map['mhm_id'] = $mhmId;
        return $this->where($map)->order('re_sort desc')->findPage($limit);
    }

    public function upPage($id, $mhmId)
    {
        $upmap['id']     = array('gt', $id);
        $upmap['is_del'] = 0;
        $upmap['mhm_id'] = $mhmId;
        return $this->where($upmap)->order('id asc')->find();
    }
    public function downPage($id, $mhmId)
    {
        $downmap['id']     = array('lt', $id);
        $downmap['is_del'] = 0;
        $downmap['mhm_id'] = $mhmId;
        return $this->where($downmap)->order('id desc')->find();
    }

    /**
     * 获取推荐资讯，数据少于$limit时，根据readcount数据补充
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-4-24
     * @param    $map       课程条件
     * @return   $count     统计数据 
     */
    public function getReTopic($limit = 9)
    {
        $where = ['is_del' => 0, 'mhm_id' => 0, 're'=>1];
        $topic = D('Topics', 'news')->where($where)->order('re_sort desc')->limit($limit)->select();
        // if ( $count = count($topic) < 9 ) {
        //     $where = ['is_del' => 0, 'mhm_id' => 0];
        //     $limit     = $limit - $count;
        //     $topic_add = D('Topics', 'news')->where($where)->order('readcount desc')->limit($limit)->select();
        //     $topic     = array_merge($topic, $topic_add);
        // }
        return $topic;
    }

    /**
     * 获取最新资讯
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-4-24
     * @param    $map       课程条件
     * @return   $count     统计数据 
     */
    public function getNewTopic($limit = 9)
    {
        $where = ['is_del' => 0, 'mhm_id' => 0];
        $topic = D('Topics', 'news')->where($where)->order('dateline DESC')->limit($limit)->select();
        return $topic;
    }




}
