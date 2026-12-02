<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台第三方直播管理-CC小班课
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminCcXbkLiveAction extends AdministratorAction
{

    protected $cc_config     = array();

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->cc_config     = model('Xdata')->get('live_AdminConfig:ccConfig');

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
     * 第三方直播间-CC小班课
     */
    public function ccXbkLiveRoom()
    {
        $_REQUEST['tabHash'] = 'ccXbkLiveRoom';

        $live_id  = intval($_GET['id']);
        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("参数错误");
        }
        $this->pageTitle['ccXbkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—直播间列表';

        $this->pageKeyList = array('id', 'subject', 'uname', 'teacherToken', 'assistantToken', 'studentClientToken',
                                   'maxAttendees', 'startDate', 'invalidDate', 'clientJoin', 'webJoin', 'is_active', 'is_open', 'DOACTION');
        //搜索字段
        $this->searchKey = array('id', 'subject', 'uname', ['startDate', 'invalidDate'], 'is_active', 'is_del');

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "新建", 'onclick' => "admin.jump('CcXbk',{$live_id})");

        $this->opt['clientJoin'] = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['webJoin']    = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['is_active']  = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['is_del']     = ['0' => '不限', '1' => '否', '2' => '是'];

        // 数据的格式化
        $order          = 'id asc';
        $map['live_id'] = $live_id;

        $this->searchPostUrl = U('live/AdminLive/ccXbkLiveRoom', ['id' => $live_id]);
        $list                = $this->_getCcXbkLiveList('ccXbkLiveRoom', 20, $order, $map);

        $this->displayList($list);
    }

    /**
     * 新建直播间-CcLive-小班课
     */
    public function addCcXbkLiveRoom()
    {
        $live_id = $_GET['id'];

        if (isset($_POST)) {
            $startDate   = strtotime($_POST['startDate']);
            $invalidDate = strtotime($_POST['invalidDate']);

            if (empty($_POST['subject'])) {$this->error('直播课时名称不能为空');}
            if (empty($startDate)) {$this->error('开始时间不能为空');}
            if (empty($invalidDate)) {$this->error('结束时间不能为空');}
            if ($invalidDate < $startDate) {$this->error('结束时间不能小于开始时间');}

            $live_time = D('Live')->liveRoom->where(['live_id' => $live_id])->order('startDate asc')->field('startDate,invalidDate')->findAll();

            $live_time_res = false;
            foreach ($live_time as $key => $val) {
                if (($val['startDate'] < $startDate && $startDate < $val['invalidDate']) or ($val['startDate'] < $invalidDate && $invalidDate < $val['invalidDate']) or ($startDate < $val['startDate'] && $invalidDate > $val['invalidDate'])) {
                    $live_time_res = true;
                    break;
                }
            }

            if ($live_time_res) {
                $this->error('当前课堂该时段已有直播');
            }

            if (empty($_POST['max_streams'])) {$this->error('最大上麦人数不能为空');}
            if (!is_numeric($_POST['max_streams'])) {$this->error('最大上麦人数必须为数字');}
            if (empty($_POST['uiMode'])) {$this->error('直播模版不能为空');}
            if (empty($_POST['teacherToken'])) {$this->error('老师口令不能为空');}
            if (!is_numeric($_POST['teacherToken'])) {$this->error('老师口令必须为数字');}
            if (strlen($_POST['teacherToken']) < 6 || strlen($_POST['teacherToken']) > 15) {$this->error('老师口令只能为6-15位数字');}
            if (empty($_POST['assistantToken'])) {$this->error('助教口令不能为空');}
            if (!is_numeric($_POST['assistantToken'])) {$this->error('助教口令必须为数字');}
            if (strlen($_POST['assistantToken']) < 6 || strlen($_POST['assistantToken']) > 15) {$this->error('助教口令只能为6-15位数字');}
            if (empty($_POST['studentClientToken'])) {$this->error('学生口令不能为空');}
            if (!is_numeric($_POST['studentClientToken'])) {$this->error('学生口令必须为数字');}
            if (strlen($_POST['studentClientToken']) < 6 || strlen($_POST['studentClientToken']) > 15) {$this->error('学生口令只能为6-15位数字');}
            if (empty($_POST['description'])) {$this->error('直播课时信息不能为空');}

            $video_time = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
            if (intval($_POST['max_streams']) > $this->cc_config['xbk_max_users']) {
                $this->error('超过最大上麦人数上限');
            }
            $url = $this->cc_config['xbk_api_url'] . '/room/create?';

            $query_map['name']         = urlencode(t($_POST['subject']));
            $query_map['desc']         = urlencode(t($_POST['description']));
            $query_map['templatetype'] = intval($_POST['uiMode']); //模版
            $query_map['room_type']    = intval($_POST['room_type']); //互动场景 intval($_POST['scene'])
            //$query_map['max_users']    = intval($_POST['max_users']); //最大支持人数，不能超过开通人数上限，默认为账户允许上限
            $query_map['max_streams']  = intval($_POST['max_streams']); //互动人数上限

            $query_map['talker_authtype']   = intval(1); //互动学员认证方式
            $query_map['audience_authtype'] = intval(1); //旁听认证方式：（小班课房间开启旁听必填）
            $query_map['publisherpass']     = urlencode(t($_POST['teacherToken'])); //讲师密码
            $query_map['audience_pass']     = urlencode(t($_POST['assistantToken'])); //旁听密码
            $query_map['talker_pass']       = urlencode(t($_POST['studentClientToken'])); //互动学员认证密码

            $query_map['video_mode'] = intval($_POST['clientJoin']); //
            $query_map['classtype']  = intval(t($_POST['webJoin'])); //连麦模式
            $query_map['userid']     = $info_map['userid']     = urlencode($this->cc_config['user_id']);

            $time = time();

            //查询服务器
            $live_hash_str = createLiveHashedQueryString($query_map, $time);
            $url           = $url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $res = getDataByUrl($url);

            if ($res['result'] == 'OK') {
                if (empty($res['data']['roomid'])) { $this->error('创建失败'); }
                $get_live_info_url = $this->cc_config['xbk_api_url'] . '/room/list?';
                $info_map['roomid'] = $res['data']['roomid'];
                $time = time();

                //查询服务器
                $live_hash_str = createLiveHashedQueryString($info_map, $time);
                $live_info_url = $get_live_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];
                $live_info_res = getDataByUrl($live_info_url);
                if ($live_info_res['result'] != 'OK') { $this->error('查询失败'); } 
                $live_info_res = $live_info_res['rooms'][0];
                $data['uid']                = $this->mid;
                $data['roomid']             = $live_info_res['roomid'];
                $data['subject']            = $live_info_res['name'];
                $data['startDate']          = $startDate;
                $data['invalidDate']        = $invalidDate;
                $data['course_hour_price']  = t($_POST['course_hour_price']);
                $data['maxAttendees']       = $live_info_res['max_users'];
                $data['max_streams']        = $live_info_res['max_streams'];
                $data['uiMode']             = $live_info_res['templatetype'];
                $data['clientJoin']         = intval($_POST['clientJoin']);
                $data['webJoin']            = $live_info_res['classtype'];
                $data['scene']              = $live_info_res['room_type'];
                $data['teacherToken']       = $live_info_res['publisherpass'];
                $data['assistantToken']     = $live_info_res['audience_pass'];
                $data['studentClientToken'] = $live_info_res['talker_pass'];
                $data['description']        = $live_info_res['desc'];
                $data['teacherJoinUrl']     = "https://class.csslcloud.net/index/presenter/?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";
                $data['assistantJoinUrl']   = "https://view.csslcloud.net/api/view/index?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";
                $data['studentJoinUrl']     = "https://class.csslcloud.net/index/talker/?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";
                $data['is_del']             = 0;
                $data['is_active']          = 1;
                $data['live_id']            = $live_id;
                $data['type']               = 6;

                $result = D('Live')->liveRoom->add($data);

                if (!$result) {$this->error('创建失败!');}
                $this->assign('jumpUrl', U('live/AdminLive/ccXbkLiveRoom', array('id' => $live_id)));
                $this->success('创建成功');
            } else {
                $this->error($res['errorMsg']);
            }
        } else {
            $_REQUEST['tabHash'] = 'addCcXbkLiveRoom';
            //$this->onsubmit = 'admin.checkAddCc(this)';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type,maxmannums');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }

            $this->pageTitle['addCcXbkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—新建直播课时';

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'max_streams', 'room_type','uiMode', 'clientJoin',
                                       'webJoin', 'teacherToken', 'assistantToken', 'studentClientToken', 'description'); //,'scene'
            $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'max_streams', 'uiMode', 'clientJoin',
                                    'webJoin', 'teacherToken', 'assistantToken', 'studentClientToken', 'description');

            $this->opt['room_type']  = array('1' => '视频群聊', '2' => '小班课','3'=>'双师课');
            $this->opt['clientJoin'] = array('1' => '音视频', '2' => '仅音频');
            $this->opt['webJoin']    = array('1' => '点名', '2' => '自由');
            $this->opt['uiMode']     = array('1' => '讲课模式', '2' => '主视频模式', '4' => '视频平铺模式');

            $this->savePostUrl = U('live/AdminLive/addCcXbkLiveRoom', ['id' => $live_id]);
            $this->displayConfig(['max_streams' => $this->cc_config['xbk_max_users']]);
        }
    }

    /**
     * 编辑直播间-CcLive-小班课
     */
    public function editCcXbkLiveRoom()
    {
        $live_id = $_GET['live_id'];

        if (isset($_POST)) {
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

            if (empty($_POST['max_streams'])) {$this->error('最大上麦人数不能为空');}
            if (intval($_POST['max_streams']) > $this->cc_config['xbk_max_users']) {$this->error('超过最大上麦人数上限');}
            if (!is_numeric($_POST['max_streams'])) {$this->error('最大并发必须为数字');}
            if (empty($_POST['uiMode'])) {$this->error('直播模版不能为空');}
            if (empty($_POST['teacherToken'])) {$this->error('老师口令不能为空');}
            if (!is_numeric($_POST['teacherToken'])) {$this->error('老师口令必须为数字');}
            if (strlen($_POST['teacherToken']) < 6 || strlen($_POST['teacherToken']) > 15) {$this->error('老师口令只能为6-15位数字');}
            if (empty($_POST['assistantToken'])) {$this->error('助教口令不能为空');}
            if (!is_numeric($_POST['assistantToken'])) {$this->error('助教口令必须为数字');}
            if (strlen($_POST['assistantToken']) < 6 || strlen($_POST['assistantToken']) > 15) {$this->error('助教口令只能为6-15位数字');}
            if (empty($_POST['studentClientToken'])) {$this->error('学生口令不能为空');}
            if (!is_numeric($_POST['studentClientToken'])) {$this->error('学生口令必须为数字');}
            if (strlen($_POST['studentClientToken']) < 6 || strlen($_POST['studentClientToken']) > 15) {$this->error('学生口令只能为6-15位数字');}
            if (empty($_POST['description'])) {$this->error('直播课时信息不能为空');}

            $video_time = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
            $roomid     = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->getField('roomid');
            $url = $this->cc_config['xbk_api_url'] . '/room/update?';

            $query_map['live_roomid']  = urlencode($roomid);
            $query_map['name']         = urlencode(t($_POST['subject']));
            $query_map['desc']         = urlencode(t($_POST['description']));
            $query_map['templatetype'] = intval($_POST['uiMode']); //模版
            $query_map['room_type']    = intval($_POST['room_type']);;//互动场景 intval($_POST['scene'])
            //$query_map['max_users']    = intval($_POST['max_users']); //最大支持人数
            $query_map['max_streams']  = intval($_POST['max_streams']); //互动人数上限

            $query_map['talker_authtype']   = intval(1); //互动学员认证方式
            $query_map['audience_authtype'] = intval(1); //旁听认证方式：（小班课房间开启旁听必填）
            $query_map['publisherpass']     = urlencode(t($_POST['teacherToken'])); //讲师密码
            $query_map['audience_pass']     = urlencode(t($_POST['assistantToken'])); //旁听密码
            $query_map['talker_pass']       = urlencode(t($_POST['studentClientToken'])); //互动学员认证密码

            $query_map['video_mode'] = intval($_POST['clientJoin']); //
            $query_map['classtype']  = intval(t($_POST['webJoin'])); //连麦模式
            $query_map['userid']     = $info_map['userid']     = urlencode($this->cc_config['user_id']);

            $time = time();

            //查询服务器
            $live_hash_str = createLiveHashedQueryString($query_map, $time);
            $url           = $url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $res = getDataByUrl($url);

            if ($res['result'] == 'OK') {
                $get_live_info_url = $this->cc_config['xbk_api_url'] . '/room/list?';
                //$get_live_uri_info_url  = $this->cc_config['xbk_api_url'].'/room/code?';

                $info_map['roomid'] = $roomid;

                $time = time();

                //查询服务器
                $live_hash_str = createLiveHashedQueryString($info_map, $time);
                $live_info_url = $get_live_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

                //$live_url_info_url = $get_live_uri_info_url.createHashedQueryString($info_map)[1].'&time='.time().'&hash='.createHashedQueryString($info_map)[0];
                $live_info_res = getDataByUrl($live_info_url);
                //$live_url_info_res   = getDataByUrl($live_url_info_url);

                if ($live_info_res['result'] != 'OK') {$this->error('服务器查询失败');} // || $live_url_info_res['result'] != 'OK'

                $live_info_res = $live_info_res['rooms'][0];

                $data['id']                 = intval($_GET['id']);
                $data['uid']                = $this->mid;
                $data['roomid']             = $live_info_res['roomid'];
                $data['subject']            = $live_info_res['name'];
                $data['startDate']          = $startDate;
                $data['invalidDate']        = $invalidDate;
                $data['course_hour_price']  = t($_POST['course_hour_price']);
                $data['maxAttendees']       = $live_info_res['max_users'];
                $data['max_streams']        = $live_info_res['max_streams'];
                $data['uiMode']             = $live_info_res['templatetype'];
                $data['clientJoin']         = $live_info_res['video_mode'];
                $data['webJoin']            = $live_info_res['classtype'];
                $data['scene']              = $live_info_res['room_type'];
                $data['teacherToken']       = $live_info_res['publisherpass'];
                $data['assistantToken']     = $live_info_res['audience_pass'];
                $data['studentClientToken'] = $live_info_res['talker_pass'];
                $data['description']        = $live_info_res['desc'];
                $data['teacherJoinUrl']     = "https://class.csslcloud.net/index/presenter/?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";
                $data['assistantJoinUrl']   = "https://view.csslcloud.net/api/view/index?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";
                $data['studentJoinUrl']     = "https://class.csslcloud.net/index/talker/?roomid={$live_info_res['roomid']}&userid={$info_map['userid']}";

                $result = D('Live')->liveRoom->save($data);

                if (!$result) {$this->error('编辑失败');}
                $this->assign('jumpUrl', U('live/AdminLive/ccXbkLiveRoom', array('id' => intval($_GET['live_id']))));
                $this->success('编辑成功');
            } else {
                $this->error($res['errorMsg']);
            }
        } else {
            $_REQUEST['tabHash'] = 'editCcXbkLiveRoom';
            //$this->onsubmit = 'admin.checkAddCc(this)';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }
            // 数据的格式化
            $live_room_data = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->find();

            $this->pageTitle['editCcXbkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—修改直播课时:' . $live_room_data['subject'];

            $live_room_data['startDate']   = date('Y-m-d H:i:s', $live_room_data["startDate"]);
            $live_room_data['invalidDate'] = date('Y-m-d H:i:s', $live_room_data["invalidDate"]);
            $live_room_data['room_type']   = $live_room_data['scene'];

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'max_streams', 'room_type','uiMode', 'clientJoin',
                                       'webJoin', 'teacherToken', 'assistantToken', 'studentClientToken', 'description'); //,'scene'
            $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'scene', 'max_streams', 'uiMode', 'clientJoin',
                                    'webJoin', 'teacherToken', 'assistantToken', 'studentClientToken', 'description');

            $this->opt['room_type']  = array('1' => '视频群聊', '2' => '小班课','3'=>'双师课');
            $this->opt['clientJoin'] = array('1' => '音视频', '2' => '仅音频');
            $this->opt['webJoin']    = array('1' => '点名', '2' => '自由');
            $this->opt['uiMode']     = array('1' => '讲课模式', '2' => '主视频模式', '4' => '视频平铺模式');

            $this->savePostUrl = U('live/AdminLive/editCcXbkLiveRoom', ['id' => $_GET['id'], 'live_id' => $live_id]);
            $this->displayConfig($live_room_data);
        }
    }

    /**
     * 解析CC小班课直播间列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getCcXbkLiveList($type, $limit, $order, $map)
    {
        if (isset($_POST)) {
            $_POST['id'] && $map['id']           = intval($_POST['id']);
            $_POST['uname'] && $map['uid']       = array('in', (string) $_POST['uname']);
            $_POST['subject'] && $map['subject'] = array('like', '%' . t($_POST['subject']) . '%');
            $clientJoin                          = $_POST['clientJoin'] - 1;
            if ($clientJoin != -1) {
                $map['clientJoin'] = intval($clientJoin);
            }
            $webJoin = $_POST['webJoin'] - 1;
            if ($webJoin != -1) {
                $map['webJoin'] = intval($webJoin);
            }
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

        $list = D('Live')->getCcXbkLiveInfo($order, $map, $limit);

        $nickname     = M('user')->where("uid={$this->mid}")->getField('uname');
        $teacher_info = M('zy_teacher')->where('id =' . M('Live')->where(['id' => $map['live_id']])->getField('teacher_id'))->field('id,name')->find();

        foreach ($list['data'] as &$val) {
            if ($val['is_del'] == 0) {
                $val['is_open'] = "<p style='color: green;'>开启</p>";
            } else {
                $val['is_open'] = '<p style="color: red;">关闭</p>';
            }
            if ($val['is_active'] == 1) {
                $val['is_active'] = "<p style='color: green;'>已审核</p>";
            } else {
                $val['is_active'] = '<span title="审核此直播间" href="javascript:;" onclick="admin.doaction(' . $val['id'] . ',\'ActiveLiveRoom\'' . ',4)" style="color: red;">未审核</span> ';
            }

            $val['uname']       = getUserSpace($val['uid'], null, '_blank');
            $val['clientJoin']  = $val['clientJoin'] == 1 ? '<p style="color: blue;">音视频</p>' : '<p style="color: blue;">仅音频 </p>';
            $val['webJoin']     = $val['webJoin'] == 1 ? '<p style="color: blue;">点名</p>' : '<p style="color: blue;">自由</p>';

            $val['DOACTION'] = '<a href="' . U('live/AdminLive/editCcXbkLiveRoom', array('tabHash' => 'editCcXbkLiveRoom', 'id' => $val['id'], 'live_id' => intval($_GET['id']))) . '">编辑</a> | ';
            if ($val['is_del'] == 0) {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLiveRoom\'' . ',6)">禁用</a> | ';
            } else {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLiveRoom\'' . ',6)">启用</a> | ';
            }

            $val['DOACTION'] .= "<a target='_blank' href='{$val['studentJoinUrl']}&autoLogin=true&username={$nickname}&password={$val['studentClientToken']}' >学生观看</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}&autoLogin=true&username={$teacher_info['name']}&password={$val['teacherToken']}' >老师讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['assistantJoinUrl']}&autoLogin=true&viewername={$nickname}&viewertoken={$val['assistantToken']}' >助教讲课</a> | "; //
            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 6]) . "'>回放观看</a>";

            if($val['is_playback']){
                $val['DOACTION'] .= ' | <a title="关闭回放" href="javascript:void(0)"  onclick="admin.doactionPlayback(' . $val['id'] . ',\'close\')">关闭回放</a>  ';
            } else if($val['invalidDate'] <= time() && $val['is_playback'] == 0){
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.doactionPlayback(".$val['id'].",\"release\")'>自动发布回放</a>";
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.addTreeCategory(".$val['id'].")'>手动发布回放</a>";
            }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] .= ' | <a title="此操作会彻底删除数据" href="javascript:void(0)"  onclick="admin.doaction(' . $val['id'] . ',\'DelLiveRoom\'' . ',6)">彻底关闭</a>  ';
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
