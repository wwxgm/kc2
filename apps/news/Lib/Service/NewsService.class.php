<?php
namespace App\news\Lib\Service;

use Eduline\Service;

/**
 * 资讯API
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */

class NewsService extends Service
{

    //获取资讯分类
    public function getCategory()
    {
        $all  = array(0 => array('zy_topic_category_id' => '0', 'title' => '全部', 'mhm_id' => 0));
        //如果是机构--只查询机构内容
        $map['mhm_id'] = $this->mhm_id ?: 0;
        $list = M('zy_topic_category')->where($map)->field('zy_topic_category_id,title,mhm_id')->order('sort asc')->findAll();
        $list = $list ? array_merge($all, $list) : $all;
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    //获取资讯列表
    public function getList()
    {
        $cid        = intval($this->data['cid']);
        $order_type = intval($this->data['order']) ? intval($this->data['order']) : 1; //1最新 2最热
        $school_id = $this->school_id ? : 0;
        if ($cid > 0) {
            $map['cate'] = $cid;
        }
        if ($order_type == 1) {
            $order = '`dateline` desc';
        } else {
            $order = '`readcount` desc';
        }
        $map['is_del'] = 0;
        //如果是机构--只查询机构内容
        $map['mhm_id'] = $this->mhm_id ?: 0;
        $list          = M('zy_topic')->where($map)->field('`id`,`title`,`readcount`,`dateline`,`image`,`text`')->order($order)->limit($this->_limit())->findAll();
        foreach ($list as &$val) {
            $val['image']    = getAttachUrlByAttachId($val['image']) ?: "";//getCover($val['image'], 280, 145);
            $val['text']     = mStr( t($val['text']), 200);
            $val['dateline'] = friendlyDate($val['dateline']);
        }
        unset($val);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    //获取资讯详情
    public function getInfo()
    {
        $id               = $this->data['id'];
        $map['id']        = $id;
        $map['is_del']    = 0;
        $info             = M('zy_topic')->where($map)->find();
        $info['dateline'] = friendlyDate($info['dateline']);
        $info['image']    = getAttachUrlByAttachId($info['image']) ?: getCover();
        //阅读量+1
        M('zy_topic')->where('id=' . $id)->setInc('readcount');
        return $this->parseToData($info , 1, '获取成功', 200);
    }

}
