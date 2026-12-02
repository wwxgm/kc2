<?php
namespace App\home\Lib\Action;

use App\home\Lib\Action\CommonAction;

/**
 * 用户
 * @author ashangmanage <arsom@qq.com>
 * @version CY1.0
 */
class UserShowAction extends CommonAction
{

    protected $userid;

    public function _initialize()
    {
        $this->userid = intval($_GET['uid']);
        $username     = getUserName($this->userid);
        if (empty($username)) {
            //用户不存在自动跳转首页
            $this->redirect(U("classroom/Index/index"));
        }

        //判断当前访问页面是不是自己
        if ($this->userid == $this->mid) {
            $this->assign("is_me", true);
        }

        //获取用户关注状态fid
        $fstatus = M('user_follow')->where(array('uid' => $this->mid, 'fid' => $this->userid))->find();
        if ($fstatus) {
            $this->assign("isfollow", true);
        }

        if ($this->mid != 0 && $this->mid != $this->userid) {
            //查询最近访问是否有自己的uid
            $map = array(
                'uid'  => $this->mid,
                'fuid' => $this->userid,
            );
            $res           = M("ZyUserVisitor")->where($map)->find();
            $data['ctime'] = time();
            if ($res) {
                M("ZyUserVisitor")->where($map)->save($data);
            } else {
                $map['ctime'] = $data['ctime'];
                M("ZyUserVisitor")->add($map);
            }
        }

        //判断用户是不是讲师
        $res = D('ZyTeacher', 'classroom')->where(array('uid' => $this->userid))->find();
        if ($res) {
            $this->assign("isteacher", true);
            $this->assign("teacherid", $res['id']);
        }
        $vrlist = M("ZyUserVisitor")->where(array('fuid' => $this->userid))->order("ctime DESC")->limit(6)->select();
        foreach ($vrlist as &$vr) {
            $vr['tmp']      = model('Follow')->getFollowCount(array($vr['uid']));
            $vr['userinfo'] = model('User')->getUserInfo($vr['uid']);
        }
        unset($vr);
        $user = model('User')->where(array('uid' => $this->userid))->field('uid,uname,phone,sex,location,intro,profession,background_id,intro,province,city,area')->find();
        //设置seo详情
        $this->seo = [
            '_title' => h($user['uname']) . ' - 课海洋',
            '_keywords' => h($user['intro']),
            '_description' => h($user['intro'])
        ];

        $this->twcont        = D('ZyQuestion', 'course')->where(array('uid' => $this->userid))->count(); //加载提问数量
        $video_count = D("zy_order_course")->where(array('uid' => $this->userid, 'is_del' => 0, 'pay_status' => 3))->count();
        $live_count = D("zy_order_live")->where(array('uid' => $this->userid, 'is_del' => 0, 'pay_status' => 3))->count();
        $this->video_count     =  ($video_count ? : 0) + ($live_count ? : 0);
        $this->commcont      = M("ZyWendaComment")->where(array('uid' => $this->userid, 'is_del' => 0))->count(); //加载我的评论
        $this->wdcont        = M('ZyWenda')->where(array('uid' => $this->userid, 'is_del' => 0))->count(); //加载我的问答数量
        $this->note          = M('ZyNote')->where(array('uid' => $this->userid, 'is_open' => 1, 'is_del' => 0, 'parent_id' => 0))->count(); //笔记数量
        $this->gcount        = M('group')->where(array('uid ' => $this->userid, 'is_del' => 0))->count();
        $credit_user = M('credit_user')->where(array('uid' => $this->userid))->getField('score'); //积分数
        if (!$user['credit_user']) {
            $user['credit_user'] = is_int($credit_user) ? intval($credit_user) : round($credit_user,2);
        }
        $province         = model('Area')->getAreaById($user['province']);
        $city             = model('Area')->getAreaById($user['city']);
        $area             = model('Area')->getAreaById($user['area']);
        $user['location'] = trim($province['title'] . " " . $city['title'] . " " . $area['title']);

        
        //拼接两个表名
        $uid   = intval($this->userid);
        $vtablename = C('DB_PREFIX') . 'zy_video';
        $order_course = C('DB_PREFIX') . 'zy_order_course';
        $order_live   = C('DB_PREFIX') . 'zy_order_live';

        //不是通过套餐购买的
        //$where     = "{$order_course}.`is_del`=0 and {$order_course}.`order_album_id`=0 and {$order_course}.`uid`={$uid}";
        $where      = "{$order_course}.`is_del`=0 and {$order_course}.`pay_status`=3 and {$order_course}.`uid`={$uid}";
        $video_data = M('zy_order_course')->join("{$vtablename} on {$order_course}.`video_id`={$vtablename}.`id`")->where($where)->field($order_course.'`id`')->findPage(1);

        $where_live = "{$order_live}.`is_del`=0 and {$order_live}.`pay_status`=3 and {$order_live}.`uid`={$uid}";
        $live_data  = M('zy_order_live')->join("{$vtablename} on {$order_live}.`live_id`={$vtablename}.`id`")->where($where_live)->field($order_live.'`id`')->findPage(1);
        // 营销数据开关
        $marketConf = model("Xdata")->get("admin_Config:marketConfig");

        $this->assign('videocont', ($video_data['count'] ? : 0) + ($live_data['count'] ? : 0));
        $this->assign('vrlist', $vrlist);
        $this->assign("userid", $this->userid);
        $this->assign("user", $user);
    }

    /**
     * 用户资料显示Index页面
     */
    public function index()
    {
        // 营销数据开关配置
        $order_switch = model("Xdata")->get("admin_Config:marketConfig")['order_switch'];
        $uid   = intval($this->userid);
        $limit = $this->is_pc ? 3 : 4;
        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';
        $order_course = C('DB_PREFIX') . 'zy_order_course';
        $order_live   = C('DB_PREFIX') . 'zy_order_live';

        //拼接字段
        $fields = "{$order_course}.`learn_status`,{$order_course}.`uid` as `ouid`,{$order_course}.`id` as `oid`,";
        $fields .= "{$vtablename}.`uid`,{$vtablename}.`teacher_id`,{$vtablename}.`mhm_id`,{$vtablename}.`video_title`,";
        $fields .= "{$vtablename}.`video_category`,{$vtablename}.`id`,{$vtablename}.`video_binfo`,";
        $fields .= "{$vtablename}.`v_price`,{$vtablename}.`vip_level`,{$vtablename}.`is_charge`,{$vtablename}.`is_tlimit`,";
        $fields .= "{$vtablename}.`endtime`,{$vtablename}.`starttime`,{$vtablename}.`limit_discount`,{$vtablename}.`endtime`,";
        $fields .= "{$vtablename}.`cover`,{$vtablename}.`video_order_count`,{$vtablename}.`video_order_count_mark`,{$vtablename}.`ctime`,{$vtablename}.`t_price`";
        //不是通过套餐购买的
        //$where     = "{$order_course}.`is_del`=0 and {$order_course}.`order_album_id`=0 and {$order_course}.`uid`={$uid}";
        $where      = "{$order_course}.`is_del`=0 and {$order_course}.`pay_status`=3 and {$order_course}.`uid`={$uid}";
        $video_data = M('zy_order_course')->join("{$vtablename} on {$order_course}.`video_id`={$vtablename}.`id`")->where($where)->field($fields)->findPage($limit);
        foreach ($video_data['data'] as &$val) {
            $order_switch && $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            $val['mz_price']      = getPrice($val, $this->mid, true, true);
            $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
            if ($this->open_school) {
                $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                $val['school_title'] = $school_info['title'];
                $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
            }
        }
        unset($val);
        $fields_live = "{$order_live}.`learn_status`,{$vtablename}.`uid`,{$order_live}.`id` as `oid`,";
        $fields_live .= "{$vtablename}.`teacher_id`,{$vtablename}.`mhm_id`,{$vtablename}.`video_title`,{$vtablename}.`video_category`,{$vtablename}.`id`,{$vtablename}.`video_binfo`,";
        $fields_live .= "{$vtablename}.`v_price`,{$vtablename}.`vip_level`,{$vtablename}.`is_charge`,{$vtablename}.`is_tlimit`,";
        $fields_live .= "{$vtablename}.`endtime`,{$vtablename}.`starttime`,{$vtablename}.`limit_discount`,{$vtablename}.`endtime`,";
        $fields_live .= "{$vtablename}.`cover`,{$vtablename}.`video_order_count`,{$vtablename}.`video_order_count_mark`,{$vtablename}.`ctime`,{$vtablename}.`t_price`";
        $where_live = "{$order_live}.`is_del`=0 and {$order_live}.`pay_status`=3 and {$order_live}.`uid`={$uid}";
        $live_data  = M('zy_order_live')->join("{$vtablename} on {$order_live}.`live_id`={$vtablename}.`id`")->where($where_live)->field($fields_live)->findPage($limit);
        foreach ($live_data['data'] as &$val) {
            $order_switch && $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            $val['mz_price']      = getPrice($val, $this->mid, true, true);
            $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
            if ($this->open_school) {
                $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                $val['school_title'] = $school_info['title'];
                $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
            }
            $val['video_order_count'] = M('zy_order_live')->where(array('live_id' => $val['id'], 'is_del' => 0, 'pay_status' => 3))->count();
        }

        $teacher_id = D('ZyTeacher', 'classroom')->getTeacherStrByMap(array('uid' => $uid), 'id');
        $this->assign('video_data', $video_data);
        $this->assign('live_data', $live_data);
        $this->assign('user_show_type', 'show');
        $this->assign('tid', $teacher_id);
        $this->assign('videocont', ($video_data['count'] ? : 0) + ($live_data['count'] ? : 0));
        //var_dump($seo['_title']);exit;
        $this->display();
    }

    /**
     * 加载用户问答
     */
    public function wenda()
    {
        $map = array(
            'uid'    => $this->userid,
            'is_del' => 0,
        );
        $wdlist = D("ZyWenda")->where($map)->order("ctime DESC")->findPage(10);
        $this->assign("wdlist", $wdlist);
        $this->display();
    }

    /**
     * 加载评论
     */
    public function wdcomm()
    {
        $map = array(
            'uid'       => $this->userid,
            'is_del'    => 0,
            'parent_id' => 0,
        );
        $idstr    = "";
        $wendaIds = D("ZyWendaComment")->where($map)->field("wid")->order("ctime DESC")->select();
        $wendaIds = unique_arr($wendaIds, true); //去掉重复数据
        foreach ($wendaIds as &$val) {
            //拼装id
            $idstr .= $val['wid'] . ",";

        }
        unset($val);
        $where['id']     = array('in', trim($idstr, ","));
        $where['is_del'] = 0;
        $where['uid']    = array("neq", $this->userid);
        $wendaList       = D("ZyWenda")->where($where)->order("ctime DESC")->findPage(10);
        foreach ($wendaList['data'] as &$val) {
            $val['commt'] = D('ZyWendaComment')->where(array('uid' => $this->userid, 'wid' => $val['id']))->order("ctime DESC")->find();
        }
        unset($val);
        /* dump($wendaList);*/

        $this->assign("wdlist", $wendaList);
        $this->display();

    }

    /**
     * 加载提问
     */
    public function question()
    {
        $map = array(
            'uid'       => $this->userid,
            'parent_id' => 0,
        );
        $limit    = 10;
        $question = D('ZyQuestion', 'course')->where($map)->order("ctime desc")->findPage($limit);

        $this->assign("wtlist", $question);
        $this->display();

    }
    /**
     * 加载笔记
     */
    public function note()
    {
        $map['uid']       = intval($this->userid);
        $map['parent_id'] = 0;
        $map['is_open']   = 1;
        $map['is_del']    = 0;
        $order            = 'ctime DESC';
        $limit            = 10;
        $zyNoteMod        = D('ZyNote');
        $data             = $zyNoteMod->where($map)->order($order)->findPage($limit);
        foreach ($data['data'] as $key => &$value) {
            $value['note_title']       = mStr($value['note_title'], 15);
            $value['note_description'] = mStr($value['note_description'], 150);
            $value['strtime']          = friendlyDate($value['ctime']);
            $value['qcount']           = $zyNoteMod->where(array('parent_id' => array('eq', $value['id'])))->count();
        }
        unset($value);
        $this->assign("data", $data);
        $this->display();
    }

    //关注
    public function follow()
    {
        $uid       = intval($_GET['uid']);
        $follow    = model('Follow');
        $user      = model('User');
        $this->mid = $uid;

        $count = $follow->getFollowCount(array($this->mid));
        $count = $count[$this->mid];
        $type  = t($_GET['type']);
//        if($type != 'follower'){
        $data = $follow->getFollowingList($this->mid, null, 9);
//        }else{
        //            $data = $follow->getFollowerList($this->mid, 5);
        //        }
        foreach ($data['data'] as &$rs) {
            $rs['user'] = $user->getUserInfo($rs['fid']);
        }
        unset($rs);
        $fids        = getSubByKey($data['data'], 'fid');
        $followState = $follow->getFollowStateByFids($this->mid, $fids);
        //print_r($followState);
        $this->assign('followState', $followState);
        $this->assign('data', $data);
//        $this->assign('type', $type);
        $this->assign('count', $count);
        $this->display();
    }

    //粉丝
    public function fans()
    {
        $uid       = intval($_GET['uid']);
        $follow    = model('Follow');
        $user      = model('User');
        $this->mid = $uid;

        $count = $follow->getFollowCount(array($this->mid));
        $count = $count[$this->mid];
        $type  = t($_GET['type']);
        $type  = 'follower';
        if ($type != 'follower') {
            $data = $follow->getFollowingList($this->mid, null, 9);
        } else {
            $data = $follow->getFollowerList($this->mid, 9);
        }
        foreach ($data['data'] as &$rs) {
            $rs['user'] = $user->getUserInfo($rs['fid']);
        }
        unset($rs);
        $fids        = getSubByKey($data['data'], 'fid');
        $followState = $follow->getFollowStateByFids($this->mid, $fids);
        //print_r($followState);
        $this->assign('followState', $followState);
        $this->assign('data', $data);
        $this->assign('type', $type);
        $this->assign('count', $count);
        $this->display();
    }

    public function course()
    {
        // 营销数据开关配置
        $order_switch = model("Xdata")->get("admin_Config:marketConfig")['order_switch'];
        $uid = intval(t($_GET['uid']));
        $mid = intval($this->mid);
        $uid = $uid ? : $mid;
        $limit = $this->is_wap ? 8: 9;

        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';
        $order_course = C('DB_PREFIX') . 'zy_order_course';

        //拼接字段
        $fields = "{$order_course}.`learn_status`,{$order_course}.`uid`,{$order_course}.`id` as `oid`,";
        $fields .= "{$vtablename}.`uid`,{$vtablename}.`teacher_id`,{$vtablename}.`mhm_id`,{$vtablename}.`video_title`,";
        $fields .= "{$vtablename}.`video_category`,{$vtablename}.`id`,{$vtablename}.`video_binfo`,";
        $fields .= "{$vtablename}.`v_price`,{$vtablename}.`vip_level`,{$vtablename}.`is_charge`,{$vtablename}.`is_tlimit`,";
        $fields .= "{$vtablename}.`endtime`,{$vtablename}.`starttime`,{$vtablename}.`limit_discount`,{$vtablename}.`endtime`,";
        $fields .= "{$vtablename}.`cover`,{$vtablename}.`video_order_count`,{$vtablename}.`video_order_count_mark`,{$vtablename}.`ctime`,{$vtablename}.`t_price`";

        $where = "{$order_course}.`is_del`=0 and {$order_course}.`pay_status`=3 and {$order_course}.`uid`={$uid}";

        $course_data  = M('zy_order_course')->join("{$vtablename} on {$order_course}.`video_id`={$vtablename}.`id`")->where($where)->field($fields)->findPage($limit);

        foreach ($course_data['data'] as &$val) {
            $order_switch && $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            $val['mz_price']     = getPrice($val, $this->mid, true, true);
            $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
            if ($this->open_school) {
                $val['school_title'] = D('School', 'school')->where(['id' => $val['mhm_id']])->getField('title');
            }
        }
        unset($val);
        $this->assign('course_data', $course_data);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if($this->isAjax() && $this->is_wap){
            $html         = $this->fetch('course_w3g_ajax');
            $course_data['data'] = $html;
            echo json_encode($course_data);
            exit();
        }

        $this->display();
    }

    public function live()
    {
        // 营销数据开关配置
        $order_switch = model("Xdata")->get("admin_Config:marketConfig")['order_switch'];
        $uid = intval(t($_GET['uid']));
        $mid = intval($this->mid);
        $uid = $uid ? : $mid;
        $limit = $this->is_wap ? 8: 9;

        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';
        $otablename = C('DB_PREFIX') . 'zy_order_live';

        //拼接字段
        $fields = "{$otablename}.`learn_status`,{$vtablename}.`uid`,{$otablename}.`id` as `oid`,{$otablename}.`live_id`,";
        $fields .= "{$vtablename}.`video_title`,{$vtablename}.`video_category`,{$vtablename}.`id`,{$vtablename}.`video_intro`,";
        $fields .= "{$vtablename}.`v_price`,{$vtablename}.`vip_level`,{$vtablename}.`is_charge`,{$vtablename}.`is_tlimit`,";
        $fields .= "{$vtablename}.`endtime`,{$vtablename}.`starttime`,{$vtablename}.`limit_discount`,{$vtablename}.`endtime`,";
        $fields .= "{$vtablename}.`cover`,{$vtablename}.video_order_count,{$vtablename}.video_order_count_mark,{$vtablename}.`t_price`,{$vtablename}.`mhm_id`";

        $where = "{$otablename}.`is_del`=0 and {$otablename}.`pay_status`=3 and {$otablename}.`uid`={$uid}";

        $live_data  = M('zy_order_live')->join("{$vtablename} on {$otablename}.`live_id`={$vtablename}.`id`")->where($where)->field($fields)->findPage($limit);

        //循环计算课程价格
        foreach ($live_data['data'] as $key => &$val) {
            $order_switch && $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            $val['mz_price']      = getPrice($val, $this->mid, true, true);
            $val['order_count']   = M('zy_order_live')->where(['live_id' => $val['live_id'], 'is_del' => 0, 'pay_status' => 3])->count();
            if ($this->open_school) {
                $school           = D('School', 'school')->where('id=' . $val['mhm_id'])->field('doadmin,title')->find();
                $val['mhm_title'] = $school['title'];
                $val['domain']    = getDomain($school['doadmin'], $val['mhm_id']);
            }
        }
        unset($val);
        $this->assign('live_data', $live_data);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if($this->isAjax() && $this->is_wap){
            $html         = $this->fetch('live_w3g_ajax');
            $live_data['data'] = $html;
            echo json_encode($live_data);
            exit();
        }

        $this->display();
    }

    public function group()
    {
        $map['uid']    = intval($this->userid);
        $map['is_del'] = 0;

        $data = M('group')->where($map)->order('ctime desc')->findpage(9);
        foreach ($data['data'] as $key => $val) {
            $data['data'][$key]['logo'] = $this->logo_path_to_url($val['logo']);
            $data['data'][$key]['cid0'] = M('group_category')->where('id =' . $val['cid0'])->getField('title');
        }
        //把数据传入模板
        $this->assign('listData', $data);
        $this->assign('group_data', $data['data']);
        $this->assign('mid', $this->mid);
        $this->display();
    }

    /**
     * 根据群组Logo的保存路径获取Logo的URL
     *
     * @param string $save_path 群组Logo的保存路径
     * @return string 群组Logo的URL. 给定路径不存在时, 返回默认的群组Logo的URL地址.
     */
    public function logo_path_to_url($save_path, $width = 186, $height = 186)
    {
        $path = getImageUrl($save_path, $width, $height, true);
        if ($save_path != 'default.png') {
            return $path;
        } else {
            return SITE_URL . '/apps/group/_static/images/default.png';
        }

    }

}
