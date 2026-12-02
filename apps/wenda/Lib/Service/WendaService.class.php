<?php
namespace App\wenda\Lib\Service;

use Eduline\Service;

/**
 * api接口-问答
 * @author martinsun<syh@sunyonghong.com>
 * @version 4.0
 */

class WendaService extends Service
{
    protected $wenda         = array();
    protected $wenda_comment = array();
    /**
     * 初始化
     */
    public function _initialize()
    {
        $this->wenda         = D('ZyWenda', 'wenda'); //问答模型
        $this->wenda_comment = D('ZyWendaComment', 'wenda'); //问答评论模型
    }

    //获取问答分类
    public function getCategory()
    {
        $all  = array(0 => array('zy_wenda_category_id' => '0', 'title' => '全部'));
        //如果是机构--只查询机构内容
        $map['mhm_id'] = $this->mhm_id ?: 0;
        $list = M('zy_wenda_category')->where($map)->order('sort asc')->findAll();
        $list = array_merge($all, $list);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    //加载问答列表api
    public function getList()
    {
        $wdtype          = intval($this->data['wdtype']); //获取问答类型【1技术问答】【2技术分享】【3活动建议】
        $type            = intval($this->data['type']); //获取类别  1最新 2热门 3等待回复
        $where["is_del"] = 0;
        switch ($type) {
            case 2:
                $order = 'wd_comment_count DESC';
                break;

            case 3:
                $where['wd_comment_count'] = array('eq', 0);
                $order                     = 'ctime DESC';
                break;

            default:
                $order = 'ctime DESC';
        }
        if ($wdtype != 0) {
            $where['type'] = $wdtype;
        }
        //如果是机构--只查询机构内容
        $where['mhm_id'] = $this->mhm_id ?: 0;
        $wdlist = $this->wenda->where($where)->limit($this->_limit())->order($order)->select();
        //循环格式化数组
        foreach ($wdlist as &$val) {
            $val['uname']                  = getUserName($val['uid']);
            $val['userface']               = getUserFace($val['uid'], 'm');
            $val['ctime']                  = date('Y-m-d', $val['ctime']);
            $val['wd_description']         = t($val['wd_description']);
            $val['wd_comment']             = $this->wenda_comment->getNowWenda($val['id'], 1); //取最新的一条评论
            $val['wd_comment']['userface'] = getUserFace($val['wd_comment']['uid'], 'm');
            $val['wd_comment']['uname']    = getUserName($val['wd_comment']['uid']);
            $val['follow_state']           = model('Follow')->getFollowState($this->mid, $val['uid']);
            if ($val['wd_attr']) {
                $val['wd_attr'] = array_filter(explode('|', $val['wd_attr']));
                $wd_attr = [];
                foreach ($val['wd_attr'] as $key => $attach_id) {
                    $wd_attr[] = getAttachUrlByAttachId($attach_id);
                }
                $val['wd_attr'] = $wd_attr;

            } else {
                $val['wd_attr'] = [];
            }
        }
        unset($val);
        return $this->parseToData($wdlist ?: [], 1, '获取成功', 200);
    }

    /**
     * 问答中心--我的问题
     * @return void
     */
    public function getMyQuestionList()
    {
        $map['uid']    = $this->mid;
        $map['is_del'] = 0;
        $list          = M('zy_wenda')->where($map)->limit($this->_limit())->order('ctime DESC')->select();
        foreach ($list as &$val) {
            $val['uname']          = getUserName($val['uid']);
            $val['userface']       = getUserFace($val['uid'], 'm');
            $val['ctime']          = date('Y-m-d', $val['ctime']);
            $val['wd_description'] = t($val['wd_description']);
            if ($val['wd_attr']) {
                $val['wd_attr'] = array_filter(explode('|', $val['wd_attr']));
                $wd_attr = [];
                foreach ($val['wd_attr'] as $key => $attach_id) {
                    $wd_attr[] = getAttachUrlByAttachId($attach_id);
                }
                $val['wd_attr'] = $wd_attr;

            } else {
                $val['wd_attr'] = [];
            }
        }
        unset($val);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    /**
     * 问答中心--我的回答
     * @return void
     */
    public function getMyAnswerList()
    {
        $map['d.uid']    = $this->mid;
        $map['d.is_del'] = 0;
        $list            = M("zy_wenda_comment d")->join("`" . C('DB_PREFIX') . "zy_wenda` w ON w.id = d.wid")->field('w.id,w.uid,wd_description,w.wd_comment_count,w.wd_browse_count,w.ctime,w.wd_attr')->where($map)->limit($this->_limit())->order('ctime DESC')->select();
        foreach ($list as &$val) {
            $val['uname']          = getUserName($val['uid']);
            $val['userface']       = getUserFace($val['uid'], 'm');
            $val['ctime']          = date('Y-m-d', $val['ctime']);
            $val['wd_description'] = t($val['wd_description']);
            $val['follow_state']   = model('Follow')->getFollowState($this->mid, $val['uid']);
            if ($val['wd_attr']) {
                $val['wd_attr'] = array_filter(explode('|', $val['wd_attr']));
                $wd_attr = [];
                foreach ($val['wd_attr'] as $key => $attach_id) {
                    $wd_attr[] = getAttachUrlByAttachId($attach_id);
                }
                $val['wd_attr'] = $wd_attr;

            } else {
                $val['wd_attr'] = [];
            }
        }
        unset($val);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    //加载7天内热门问题
    public function weekHot()
    {
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $this->mhm_id = $this->mhm_id;
        }else{
            $this->mhm_id = 0;
        }
        $senhotwd = $this->wenda->query("select * from " . C('DB_PREFIX') . "zy_wenda  where DATE_SUB(CURDATE(), INTERVAL 7 DAY) <= ctime and is_del=0 and mhm_id={$this->mhm_id} ORDER BY wd_comment_count DESC limit 5");
        //格式化数据
        foreach ($senhotwd as &$val) {
            $val['tags']                   = $this->wenda->getWendaTags($val['tag_id']); //取出问答的标签
            $val['wd_comment']             = $this->wenda_comment->getNowWenda($val['id'], 1); //取最新的一条评论
            $val['wd_comment']['userface'] = getUserFace($val['wd_comment']['uid'], 'm');
            $val['wd_comment']['uname']    = getUserName($val['wd_comment']['uid']);
            $val['uname']                  = getUserName($val['uid']);
            $val['userface']               = getUserFace($val['uid'], 'm');
            $val['ctime']                  = date('Y-m-d', $val['ctime']);
            if ($val['wd_attr']) {
                $val['wd_attr'] = array_filter(explode('|', $val['wd_attr']));
                $wd_attr = [];
                foreach ($val['wd_attr'] as $key => $attach_id) {
                    $wd_attr[] = getAttachUrlByAttachId($attach_id);
                }
                $val['wd_attr'] = $wd_attr;

            } else {
                $val['wd_attr'] = [];
            }
        }
        unset($val);
        return $this->parseToData($senhotwd ?: [], 1, '获取成功', 200);
    }

    //根据内容搜索问答
    public function search()
    {
        $str       = t($this->data['str']); //获取要搜索的内容
        $wendalist = $this->wenda->where(" `wd_description` LIKE '%$str%'  ")->order('ctime ASC')->limit($this->_limit())->select();
        //格式化数据
        foreach ($wendalist as &$val) {
            $val['wd_comment']             = $this->wenda_comment->getNowWenda($val['id'], 1); //取最新的一条评论
            $val['wd_comment']['userface'] = getUserFace($val['wd_comment']['uid'], 'm');
            $val['wd_comment']['uname']    = getUserName($val['wd_comment']['uid']);
            $val['uname']                  = getUserName($val['uid']);
            $val['userface']               = getUserFace($val['uid'], 'm');
            $val['ctime']                  = date('Y-m-d', $val['ctime']);
            if ($val['wd_attr']) {
               $val['wd_attr'] = array_filter(explode('|', $val['wd_attr']));
                $wd_attr = [];
                foreach ($val['wd_attr'] as $key => $attach_id) {
                    $wd_attr[] = getAttachUrlByAttachId($attach_id);
                }
                $val['wd_attr'] = $wd_attr;

            } else {
                $val['wd_attr'] = [];
            }
        }
        unset($val);
        return $this->parseToData($wendalist ?: [], 1, '获取成功', 200);
    }

    //发布/修改问答
    public function release()
    {
        $type    = intval($this->data['typeid']);//获取编辑类型  1添加 2修改
        $content = strip_tags(filter_keyword($this->data['content']), '<a><br><span><b><i><strong><img>');
        $wid     = intval($this->data['wid']); 
        if ($type <= 0) {
            return $this->parseToData(['error_code' => 400], 0, '发布类型错误', 200);
        }
        if (strlen($content) < 3) {
            return $this->parseToData(['error_code' => 400], 0, '内容至少为3个字符', 200);
        }
        
        $wd_attr = $this->attr?implode('|',array_unique(array_filter(explode(',',$this->attr)))):'';

        $data = array(
            'type'           => $type,
            'uid'            => $this->mid,
            'wd_description' => $content,
            'tag_id'         => $tags,
            'ctime'          => time(),
            'wd_attr'        => $wd_attr,
        );
        if ($wid) {
            $res = M('ZyWenda')->where(array('id' => $wid))->save($data);
        } else {
            $res = M('ZyWenda')->add($data);
        }
        if ($res) {
            //操作积分
            model('Credit')->getCreditInfo($this->mid, 34);
            return $this->parseToData([], 1, '操作成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '操作失败,请重试', 200);
    }

    //评论问答
    public function doComment()
    {
        $wid  = intval($this->data['wid']); //获取问答id
        $cont = strip_tags(filter_keyword($this->data['content']), '<a><br><span><b><i><strong><img>'); //获取评论内容
        if (!$wid || !$cont) {
            return $this->parseToData(['error_code' => 400], 0, '操作失败,请重试', 200);
        }

        $data = array(
            'uid'         => $this->mid,
            'wid'         => $wid,
            'description' => filter_keyword($cont),
            'ctime'       => time(),
        );
        $res = $this->wenda_comment->add($data);
        if ($res) {
            //操作积分
            model('Credit')->getCreditInfo($this->mid, 35);
            //设置问答评论数量+1
            $this->wenda->addCommentCount($wid);
            //查询应用的作者
            $wdinfo = $this->wenda->where(array('id' => $wid))->find();
            //添加消息记录
            model('Message')->doCommentmsg($this->mid, $wdinfo['uid'], $wid, $wdinfo['uid'], 'wenda', $res, 0, mStr($wdinfo['wd_description'], 500), $cont);
            return $this->parseToData([], 1, '操作成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '操作失败,请重试', 200);
        }
    }

    //获取问答详情
    public function getInfo()
    {
        $wid = intval($this->data['wid']);
        // $uid = intval($this->data['uid']);
        if (empty($wid)) {
            return $this->parseToData(['error_code' => 400], 0, '查看的问答不存在或已被删除', 200);
        }
        $where = array(
            'id'     => $wid,
            'is_del' => 0,
        );
        $wdata = $this->wenda->where($where)->find();

        if ($wdata) {
            $wdata['ctime']    = date('Y-m-d', $wdata['ctime']);
            $wdata['uname']    = getUserName($wdata['uid']);
            $wdata['userface'] = getUserFace($wdata['uid'], 'm');
            //问答浏览量+1
            M('zy_wenda')->where('id=' . $wid)->setInc('wd_browse_count', 1);
            $wdata['follow_state'] = model('Follow')->getFollowState($this->mid, $wdata['uid']);
            if ($wdata['wd_attr']) {
                $wdata['wd_attr'] = array_filter(explode('|', $wdata['wd_attr']));
                $wd_attr = [];
                foreach ($wdata['wd_attr'] as $key => $attach_id) {
                    $wd_attr[] = getAttachUrlByAttachId($attach_id);
                }
                $wdata['wd_attr'] = $wd_attr;

            } else {
                $wdata['wd_attr'] = [];
            }
            return $this->parseToData($wdata, 1, '获取成功', 200);
        } else {
            return $this->parseToData(['error_code' => 404], 0, '查看的问答不存在或已被删除', 200);
        }
    }
    //获取问答评论列表
    public function getCommentList()
    {
        $wid                = intval($this->data['wid']); //获取问答id
        $where['parent_id'] = 0;
        $where['wid']       = $wid;
        $where['is_del']    = 0;
        $wdlist             = $this->wenda_comment->where($where)->order('ctime DESC')->limit($this->_limit())->select();
        if ($wdlist) {
            foreach ($wdlist as &$val) {
                $val['userinfo'] = model('User')->getUserInfo($val['uid']);
                $val['userface'] = getUserFace($val['uid'], 'm');
            }
            unset($val);
        }

        return $this->parseToData($wdlist ?: [], 1, '获取成功', 200);
    }

    //加载牛人排行榜
    public function gloryList()
    {
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $this->mhm_id = $this->mhm_id;
        }else{
            $this->mhm_id = 0;
        }
        $nblist = $this->wenda_comment->query("SELECT uid,COUNT(id) as count FROM " . C('DB_PREFIX') . "zy_wenda_comment WHERE is_del=0 and wid IN (SELECT id FROM ". C('DB_PREFIX') . "zy_wenda WHERE mhm_id={$this->mhm_id}) GROUP BY uid ORDER BY count DESC LIMIT 6");
        foreach ($nblist as &$val) {
            $val['userinfo'] = model('User')->getUserInfo($val['uid']);
        }
        unset($val);
        return $this->parseToData($nblist ?: [], 1, '获取成功', 200);
    }

}
