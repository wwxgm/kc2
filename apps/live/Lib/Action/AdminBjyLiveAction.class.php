<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台第三方直播管理-百家云
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminBjyLiveAction extends AdministratorAction
{

    protected $bjy_config     = array();

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->bjy_config     = model('Xdata')->get('live_AdminConfig:bjyConfig');

        $this->pageTitle['index']     = '已审';
        $this->pageTitle['activity']  = '待审';
        $this->pageTitle['closeLive'] = '回收站';
        $this->pageTitle['addLive']   = '添加';

        $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('live/AdminLive/index'));
        $this->pageTab[] = array('title' => '待审', 'tabHash' => 'activity', 'url' => U('live/AdminLive/index', array('activity' => '1')));
        $this->pageTab[] = array('title' => '回收站', 'tabHash' => 'closeLive', 'url' => U('live/AdminLive/closeLive'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addLive', 'url' => U('live/AdminLive/addLive'));

        parent::_initialize();
    }

    /*
     * 第三方直播间-百家云
     */
    public function bjyLiveRoom()
    {
        $_REQUEST['tabHash'] = 'bjyLiveRoom';

        $live_id  = intval($_GET['id']);
        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("参数错误");
        }
        $this->pageTitle['bjyLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—直播间列表';

        $this->pageKeyList = array('id', 'subject', 'uname', 'teacherToken', 'assistantToken', 'studentToken','maxAttendees', 'startDate', 'invalidDate', 'is_active', 'is_open', 'DOACTION');
        //搜索字段
        $this->searchKey = array('id', 'uname', 'subject', ['startDate', 'invalidDate'], 'is_active', 'is_del');

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "新建", 'onclick' => "admin.jump('Bjy',{$live_id})");

        $this->opt['is_active']  = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['is_del']     = ['0' => '不限', '1' => '否', '2' => '是'];

        // 数据的格式化
        $order          = 'id asc';
        $map['live_id'] = $live_id;

        $this->searchPostUrl = U('live/AdminLive/bjyLiveRoom', ['id' => $live_id]);

        $list = $this->_getBjyLiveList('bjyLiveRoom', 20, $order, $map);

        $this->displayList($list);
    }

    /**
     * 新建直播间-百家云
     */
    public function addBjyLiveRoom()
    {
        $live_id = $_GET['id'];
        $_REQUEST['tabHash'] = 'addBjyLiveRoom';

        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type,maxmannums');
        if (!$liveInfo) {
            $this->error("直播课堂未通过审核或已下架");
        }

        $this->pageTitle['addBjyLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—新建直播课时';

        $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees', 'uiMode');
        $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'uiMode');

        $this->opt['uiMode'] = array('0' => '模板一 三分屏', '1'=> '模板二 经典视窗', '2'=> '模板三 视频墙');

        $this->savePostUrl = U('live/AdminBjyLive/doAddBjyLiveRoom', ['id' => $live_id]);
        $this->displayConfig(['maxAttendees' => $liveInfo['maxmannums']]);
    }

    /**
     * 编辑直播间-百家云
     */
    public function editBjyLiveRoom()
    {
        $live_id = $_GET['live_id'];        
        $_REQUEST['tabHash'] = 'editBjyLiveRoom';

        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("直播课堂未通过审核或已下架");
        }
        // 数据的格式化
        $live_room_data = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->find();

        $this->pageTitle['editBjyLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—修改直播课时:' . $live_room_data['subject'];

        $live_room_data['startDate']   = date('Y-m-d H:i:s', $live_room_data["startDate"]);
        $live_room_data['invalidDate'] = date('Y-m-d H:i:s', $live_room_data["invalidDate"]);

        $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees', 'uiMode');
        $this->notEmpty =array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'uiMode');

        $this->opt['uiMode'] = array('0' => '模板一 三分屏', '1'=> '模板二 经典视窗', '2'=> '模板三 视频墙');

        $this->savePostUrl = U('live/AdminBjyLive/doAddBjyLiveRoom', ['id' => $live_id, 'live_id' => $_GET['id']]);
        $this->displayConfig($live_room_data);
    }

    /**
     * 处理添加、编辑直播间-百家云
     */
    public function doAddBjyLiveRoom()
    {
        $live_id = $_GET['id'];
        $liveRoom_id = $_GET['live_id'];
        $startDate   = strtotime($_POST['startDate']);
        $invalidDate = strtotime($_POST['invalidDate']);

        if (empty($_POST['subject'])) {$this->error('直播课时名称不能为空');}
        if (empty($startDate)) {$this->error('开始时间不能为空');}
        if (empty($invalidDate)) {$this->error('结束时间不能为空');}
        if ($invalidDate < $startDate) {$this->error('结束时间不能小于开始时间');}

        $live_time = D('Live')->liveRoom->where(['live_id' => $live_id,'id'=>array('neq',$_GET['id'])])->order('startDate asc')->field('startDate,invalidDate')->findAll();

        $live_time_res = false;
        foreach ($live_time as $key => $val) {
            if (($val['startDate'] < $startDate && $startDate < $val['invalidDate']) or ($val['startDate'] < $invalidDate && $invalidDate < $val['invalidDate'])) {
                $live_time_res = true;
                break;
            }
        }
        if ($live_time_res) {
            $this->error('当前课堂该时段已有直播');
        }

        if (empty($_POST['maxAttendees'])) {$this->error('最大并发不能为空');}
        if (!is_numeric($_POST['maxAttendees'])) {$this->error('最大并发必须为数字');}

        $roomid = D('Live')->liveRoom->where('id=' . $liveRoom_id)->getField('roomid');
        $video_time = D('Live')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
        if (t($_POST['maxAttendees']) > $video_time['maxmannums']) {
            $this->error('超过直播人数上限');
        }

        //添加、编辑判断
        if($liveRoom_id){
            $url = $this->bjy_config['api_url'] . '/openapi/room/update?';
        }else{
            $url = $this->bjy_config['api_url'] . '/openapi/room/create?';
        }
        //直播模板处理
        switch ($_POST['uiMode']) {
            case 1:
                $uiMode = 'classic';
                break;
            case 2:
                $uiMode = 'liveWall';
                break;
            default:
                $uiMode = 'triple';
                break;
        }
        //直播方数据组装
        $time = time();
        $query_map['partner_id']    = $this->bjy_config['partner_id'];
        $query_map['title']         = t($_POST['subject']);
        $query_map['start_time']    = intval($startDate);
        $query_map['end_time']      = intval($invalidDate);
        $query_map['type']          = 2;
        $query_map['max_users']     = intval($_POST['maxAttendees']);
        $query_map['template_name'] = $uiMode;
        $query_map['timestamp']     = $time;
        if($liveRoom_id){
            $query_map['room_id']   = $roomid;
        }

        //sign签名处理
        $live_hash_str = createBjyLiveHashedQueryString($query_map);
        $url           = $url . $live_hash_str['str'] .'&sign=' . $live_hash_str['hash'];

        $res = getDataByUrl($url);
        if ($res['code'] == 0) {
            $data['uid']                = $this->mid;
            $data['subject']            = $query_map['title'];
            $data['startDate']          = $query_map['start_time'];
            $data['invalidDate']        = $query_map['end_time'];
            $data['course_hour_price']  = t($_POST['course_hour_price']) ?:0;
            $data['maxAttendees']       = $query_map['max_users'];
            $data['uiMode']             = intval($_POST['uiMode']) ?: 0;
            $data['is_del']             = 0;
            $data['is_active']          = 1;
            $data['live_id']            = $live_id;
            $data['type']               = 10;
            //百家云数据
            if(!$liveRoom_id){
                $live_info_res              = $res['data'];
                $data['roomid']             = $live_info_res['room_id'];
                $data['teacherToken']       = $live_info_res['teacher_code'];
                $data['assistantToken']     = $live_info_res['admin_code'];
                $data['studentToken']       = $live_info_res['student_code'];
            }

            if($liveRoom_id){
                $data['id']             = $liveRoom_id;
                $result = D('Live')->liveRoom->save($data);
                $note = '编辑';
            }else{
                $result = D('Live')->liveRoom->add($data);
                $note = '创建';
            }
            if ($result === false) {$this->error($note.'失败!');}
            $this->assign('jumpUrl', U('live/AdminLive/bjyLiveRoom', array('id' => $live_id)));
            $this->success($note.'成功');
        } else {
            if($res['msg']){
                $this->error($res['msg']);
            }
            $this->error('服务器出错啦');
        }
    }

    /**
     * 解析百家云直播间列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getBjyLiveList($type, $limit, $order, $map)
    {
        if (isset($_POST)) {
            $_POST['id'] && $map['id']           = intval($_POST['id']);
            $_POST['uname'] && $map['uid']       = array('in', (string) $_POST['uname']);
            $_POST['subject'] && $map['subject'] = array('like', '%' . t($_POST['subject']) . '%');
            $is_active = $_POST['is_active'] - 1;
            if ($is_active != -1) {
                $map['is_active'] = intval($is_active);
            }
            $is_del = $_POST['is_del'] - 1;
            if ($is_del != -1) {
                $map['is_del'] = intval($is_del);
            }
            if (!empty($_POST['startDate'][0])) {
                $map['startDate'] = array('egt', strtotime($_POST['startDate'][0]));
            }
            if (!empty(strtotime($_POST['startDate'][1]))) {
                $map['invalidDate'] = array('elt', strtotime($_POST['startDate'][1]));
            }
        }

        $list = D('Live')->getBjyLiveInfo(10,$order, $map, $limit);

        foreach ($list['data'] as &$val) {
            $val['uname']       = getUserSpace($val['uid'], null, '_blank');

            //进入课堂链接处理
            //数据组装
            $url = $this->bjy_config['api_url'] . '/web/room/enter?';
            $query_map['room_id']       = $val['roomid'];
            $query_map['user_number']   = $this->mid;
            $query_map['user_name']     = getUsername($this->mid);
            $query_map['user_avatar']   = getUserFace($this->mid,'m');
            //进入直播参数处理
            $param = '';
            foreach ($query_map as $key => $value) {
                if($key == 'user_name' || $key == 'user_avatar'){
                    $value = urlencode($value);
                }
                $param .= $key . '=' . $value . '&';
            }
            $param_code = trim($param, '&');
            $param_str  = $url . $param_code;
            //不同用户身份进入参数处理
            //学生
            $query_map['user_role']     = 0;
            $live_hash_str = createBjyLiveHashedQueryString($query_map);//sign签名处理
            $studentJoinUrl             = $param_str . '&user_role='.$query_map['user_role'] .'&sign=' . $live_hash_str['hash'];

            //助教
            $query_map['user_role']     = 2;
            $live_hash_str = createBjyLiveHashedQueryString($query_map);//sign签名处理
            $assistantJoinUrl           = $param_str . '&user_role='.$query_map['user_role'] .'&sign=' . $live_hash_str['hash'];

            //讲师
            $teacher_info = M('zy_teacher')->where('id =' . D('Live')->where(['id' => $val['live_id']])->getField('teacher_id'))->field('id,uid,name,head_id')->find();
            $query_map['user_number']   = $teacher_info['id'];
            $query_map['user_name']     = $teacher_info['name'];
            $query_map['user_avatar']   = getAttachUrlByAttachId($teacher_info['head_id']);
            $query_map['user_role']     = 1;
            unset($param,$param_code,$param_str);
            $param = '';
            foreach ($query_map as $key => $value) {
                if($key == 'user_name' || $key == 'user_avatar'){
                    $value = urlencode($value);
                }
                $param .= $key . '=' . $value . '&';
            }
            $param_code = trim($param, '&');
            $param_str  = $url . $param_code;
            $live_hash_str = createBjyLiveHashedQueryString($query_map);//sign签名处理
            $teacherJoinUrl             = $param_str .'&sign=' . $live_hash_str['hash'];

            if ($val['is_del'] == 0) {
                $val['is_open'] = "<p style='color: green;'>开启</p>";
            } else {
                $val['is_open'] = '<p style="color: red;">关闭</p>';
            }
            if ($val['is_active'] == 1) {
                $val['is_active'] = "<p style='color: green;'>已审核</p>";
            } else {
                $val['is_active'] = '<span title="审核此直播间" href="javascript:;" onclick="admin.doaction(' . $val['id'] . ',\'ActiveLiveRoom\'' . ',10)" style="color: red;">未审核</span> ';
            }

            $val['DOACTION'] = '<a href="' . U('live/AdminLive/editBjyLiveRoom', array('tabHash' => 'editBjyLiveRoom', 'id' => $val['id'], 'live_id' => intval($_GET['id']))) . '">编辑</a> | ';
            if ($val['is_del'] == 0) {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLiveRoom\'' . ',10)">禁用</a> | ';
            } else {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLiveRoom\'' . ',10)">启用</a> | ';
            }

            $val['DOACTION'] .= "<a target='_blank' href='{$studentJoinUrl}' >学生观看</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$teacherJoinUrl}' >老师讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$assistantJoinUrl}' >助教讲课</a> | "; //
            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 10]) . "'>回放观看</a>";

            if($val['is_playback']){
                $val['DOACTION'] .= ' | <a title="关闭回放" href="javascript:void(0)"  onclick="admin.doactionPlayback(' . $val['id'] . ',\'close\')">关闭回放</a>  ';
            } else if($val['invalidDate'] <= time() && $val['is_playback'] == 0){
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.doactionPlayback(".$val['id'].",\"release\")'>自动发布回放</a>";
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.addTreeCategory(".$val['id'].")'>手动发布回放</a>";
            }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] .= ' | <a title="此操作会彻底删除数据" href="javascript:void(0)"  onclick="admin.doaction(' . $val['id'] . ',\'DelLiveRoom\'' . ',10)">彻底关闭</a>  ';
            }

            $val['startDate']   = date('Y-m-d H:i', $val['startDate']);
            $val['invalidDate'] = date('Y-m-d H:i', $val['invalidDate']);

            switch (strtolower($type)) {
                case 'index':
                    break;
            }
        }
        unset($val);
        return $list;
    }

}
