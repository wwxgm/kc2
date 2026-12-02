<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台第三方直播管理-展视互动
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminZshdLiveAction extends AdministratorAction
{

    protected $zshd_config   = array();

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->zshd_config   = model('Xdata')->get('live_AdminConfig:zshdConfig');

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
     * 第三方直播间-展视互动
     */
    public function zshdLiveRoom()
    {
        $_REQUEST['tabHash'] = 'zshdLiveRoom';

        $live_id  = intval($_GET['id']);
        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("参数错误");
        }
        $this->pageTitle['zshdLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—直播间列表';

        $this->pageKeyList = array('id', 'subject', 'uname', 'teacherToken', 'assistantToken', 'studentClientToken',
            'studentToken', 'maxAttendees', 'startDate', 'invalidDate', 'clientJoin', 'webJoin', 'is_active',
            'is_open', 'DOACTION');
        //搜索字段
        $this->searchKey = array('id', 'uname', 'subject', ['startDate', 'startDate1'], 'clientJoin', 'webJoin', 'is_active', 'is_del');

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "新建", 'onclick' => "admin.jump('Zshd',{$live_id})");

        $this->opt['clientJoin'] = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['webJoin']    = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_active']  = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_del']     = array('0' => '不限', '1' => '否', '2' => '是');

        // 数据的格式化
        $order          = 'id asc';
        $map['live_id'] = $live_id;

        $this->searchPostUrl = U('live/AdminLive/zshdLiveRoom', ['id' => $live_id]);

        $list = $this->_getZshdLiveList('zshdLiveRoom', 20, $order, $map);

        $this->displayList($list);
    }

    /*
     * 新建直播间-展视互动
     */
    public function addZshdLiveRoom()
    {
        $live_id = intval($_GET['id']);
        if (isset($_POST)) {
            $startDate   = strtotime($_POST['startDate']);
            $invalidDate = strtotime($_POST['invalidDate']);

            $newTime        = time();
            $map['subject'] = trim(t($_POST['subject']));
            $field          = 'subject';
            $liveSubject    = D('Live')->getZshdLiveRoomInfo($map, $field);

            if (empty($_POST['subject'])) {$this->error('直播课时名称不能为空');}
            if ($_POST['subject'] == $liveSubject['subject']) {$this->error('已有此直播课时名称,请勿重复添加');}
            if (empty($startDate)) {$this->error('开始时间不能为空');}
            if ($startDate < $newTime) {$this->error('开始时间必须大于当前时间');}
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

            if ($_POST['clientJoin'] == 0) {$clientJoin = 'false';} else { $clientJoin = 'true';}
            if ($_POST['webJoin'] == 0) {$webJoin = 'false';} else { $webJoin = 'true';}
            if ($clientJoin == 'false' && $webJoin == 'false') {$this->error('Web端学生加入或客户端开启学生加入必须开启其一');}
            if (empty($_POST['teacherToken'])) {$this->error('老师口令不能为空');}
            if (!is_numeric($_POST['teacherToken'])) {$this->error('老师口令必须为数字');}
            if (strlen($_POST['teacherToken']) < 6 || strlen($_POST['teacherToken']) > 15) {$this->error('老师口令只能为6-15位数字');}
            if (empty($_POST['assistantToken'])) {$this->error('助教口令不能为空');}
            if (!is_numeric($_POST['assistantToken'])) {$this->error('助教口令必须为数字');}
            if (strlen($_POST['assistantToken']) < 6 || strlen($_POST['assistantToken']) > 15) {$this->error('助教口令只能为6-15位数字');}
            if (empty($_POST['studentToken'])) {$this->error('学生WEB端口令不能为空');}
            if (!is_numeric($_POST['studentToken'])) {$this->error('学生WEB端口令必须为数字');}
            if (strlen($_POST['studentToken']) < 6 || strlen($_POST['studentToken']) > 15) {$this->error('学生WEB端口令只能为6-15位数字');}
            if ($_POST['teacherToken'] == $_POST['assistantToken'] || $_POST['teacherToken'] == $_POST['studentClientToken'] || $_POST['teacherToken'] == $_POST['studentToken'] || $_POST['assistantToken'] == $_POST['studentClientToken']
                || $_POST['assistantToken'] == $_POST['studentToken'] || $_POST['studentClientToken'] == $_POST['studentToken']) {
                $this->error('四个口令的值不能相同');
            }
            if (empty($_POST['description'])) {$this->error('直播课时信息不能为空');}
            if (empty($_POST['scheduleInfo'])) {$this->error('直播课时安排信息不能为空');}

            $video_time = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
            if (t($_POST['maxAttendees']) > $video_time['maxmannums']) {
                $this->error('超过直播人数上限');
            }

            $speaker = M('zy_teacher')->where("id=" . D('Live')->where(['id' => $live_id])->getField('teacher_id'))->field('id,name,info')->find();
            $url     = $this->zshd_config['api_url'] . '/room/created?';
            $param   = 'subject=' . urlencode(t($_POST['subject'])) . '&startDate=' . t($startDate * 1000) .
            '&invalidDate=' . t($invalidDate * 1000) . '&teacherToken=' . t($_POST['teacherToken']) .
            '&assistantToken=' . t($_POST['assistantToken']) . '&studentClientToken=' . t($_POST['studentClientToken']) .
            '&studentToken=' . t($_POST['studentToken']) . '&scheduleInfo=' . urlencode(t($_POST['scheduleInfo'])) .
            '&description=' . urlencode(t($_POST['description'])) . '&clientJoin=' . $clientJoin . '&webJoin=' . $webJoin .
            '&scene=' . intval($_POST['scene']) . '&uiMode=' . intval($_POST['uiMode']) . '&speakerInfo=' . urlencode(mStr(t($speaker['info']), 20));
            $hash    = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
            $url     = $url . $hash;

            $addLive = getDataByUrl($url);

            if ($addLive['code'] == 0) {
                if (empty($addLive["number"])) {$this->error('服务器创建失败');}
                //查此次插入数据库的课堂名称
                $url   = $this->zshd_config['api_url'] . '/room/info?';
                $param = 'roomId=' . $addLive["id"];
                $hash  = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
                $url   = $url . $hash;
                $live  = getDataByUrl($url);
                if (empty($live["number"])) {$this->error('服务器查询失败');}

                if ($addLive["clientJoin"]) {$liveClientJoin = 1;} else { $liveClientJoin = 0;}
                if ($addLive["webJoin"]) {$liveWebJoin = 1;} else { $liveWebJoin = 0;}

                $data["uid"]                = $this->mid;
                $data["number"]             = $addLive["number"];
                $data["subject"]            = $live['subject'];
                $data["startDate"]          = $addLive["startDate"] / 1000;
                $data["invalidDate"]        = $addLive["invalidDate"] / 1000;
                $data["course_hour_price"]  = t($_POST['course_hour_price']);
                $data["teacherJoinUrl"]     = $addLive["teacherJoinUrl"];
                $data["studentJoinUrl"]     = $addLive["studentJoinUrl"];
                $data["teacherToken"]       = $addLive["teacherToken"];
                $data["assistantToken"]     = $addLive["assistantToken"];
                $data["studentClientToken"] = $addLive["studentClientToken"];
                $data["studentToken"]       = $addLive["studentToken"];
                $data["scheduleInfo"]       = t($_POST['scheduleInfo']);
                $data["description"]        = t($_POST['description']);
                $data["maxAttendees"]       = t($_POST['maxAttendees']);
                $data['scene']              = intval($_POST['scene']);
                $data['uiMode']             = intval($_POST['uiMode']);
                $data["clientJoin"]         = $liveClientJoin;
                $data["webJoin"]            = $liveWebJoin;
                $data["roomid"]             = $addLive["id"];
                $data["is_active"]          = 1;
                $data["live_id"]            = $live_id;
                $data["type"]               = 1;

                $result = D('Live')->liveRoom->add($data);
                $this->assign('jumpUrl', U('live/AdminLive/zshdLiveRoom', array('id' => $live_id)));
                if (!$result) {$this->error('创建失败!');}
                $this->success('创建成功');
            } else {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'addZshdLiveRoom';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type,maxmannums');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }
            $this->pageTitle['addZshdLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—新建直播课时';

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'scene', 'maxAttendees', 'uiMode', 'clientJoin', 'webJoin',
                'teacherToken', 'assistantToken', 'studentClientToken', 'studentToken', 'description', 'scheduleInfo');
            $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'uiMode', 'clientJoin', 'webJoin',
                'teacherToken', 'assistantToken', 'studentClientToken', 'studentToken', 'description', 'scheduleInfo');

            $this->opt['scene']      = array('0' => '大讲堂', '1' => '小班课');
            $this->opt['uiMode']     = array('1' => '模板一 视频直播+聊天互动+直播问答 三分屏', '2' => '模板二 视频为主 文档为小窗', '3' => '模板三 视频直播+直播文档 两分屏', '4' => '模板四 视频直播+聊天互动+直播文档+直播问答');
            $this->opt['clientJoin'] = array('1' => '开启', '0' => '不开启');
            $this->opt['webJoin']    = array('1' => '开启', '0' => '不开启');

            $this->savePostUrl = U('live/AdminLive/addZshdLiveRoom', ['id' => $live_id]);
            $this->displayConfig(['maxAttendees' => $liveInfo['maxmannums']]);
        }
    }

    /**
     *编辑直播课时-展视互动
     */
    public function editZshdLiveRoom()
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

            if (empty($_POST['maxAttendees'])) {$this->error('最大并发不能为空');}
            if (!is_numeric($_POST['maxAttendees'])) {$this->error('最大并发必须为数字');}
            if ($_POST['clientJoin'] == 0) {$clientJoin = 'false';} else { $clientJoin = 'true';}
            if ($_POST['webJoin'] == 0) {$webJoin = 'false';} else { $webJoin = 'true';}
            if ($clientJoin == 'false' && $webJoin == 'false') {$this->error('Web端学生加入或客户端开启学生加入必须开启其一');}
            if (empty($_POST['teacherToken'])) {$this->error('老师口令不能为空');}
            if (!is_numeric($_POST['teacherToken'])) {$this->error('老师口令必须为数字');}
            if (strlen($_POST['teacherToken']) < 6 || strlen($_POST['teacherToken']) > 15) {$this->error('老师口令只能为6-15位数字');}
            if (empty($_POST['assistantToken'])) {$this->error('助教口令不能为空');}
            if (!is_numeric($_POST['assistantToken'])) {$this->error('助教口令必须为数字');}
            if (strlen($_POST['assistantToken']) < 6 || strlen($_POST['assistantToken']) > 15) {$this->error('助教口令只能为6-15位数字');}
            if (empty($_POST['studentToken'])) {$this->error('学生WEB端口令不能为空');}
            if (!is_numeric($_POST['studentToken'])) {$this->error('学生WEB端口令必须为数字');}
            if (strlen($_POST['studentToken']) < 6 || strlen($_POST['studentToken']) > 15) {$this->error('学生WEB端口令只能为6-15位数字');}
            if ($_POST['teacherToken'] == $_POST['assistantToken'] || $_POST['teacherToken'] == $_POST['studentClientToken'] || $_POST['teacherToken'] == $_POST['studentToken'] || $_POST['assistantToken'] == $_POST['studentClientToken']
                || $_POST['assistantToken'] == $_POST['studentToken'] || $_POST['studentClientToken'] == $_POST['studentToken']) {
                $this->error('四个口令的值不能相同');
            }
            if (empty($_POST['scheduleInfo'])) {$this->error('直播课时安排信息不能为空');}
            if (empty($_POST['description'])) {$this->error('直播课时信息不能为空');}

            $video_time = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
            if (t($_POST['maxAttendees']) > $video_time['maxmannums']) {
                $this->error('超过直播人数上限');
            }

            $speaker = M('zy_teacher')->where("id=" . D('Live')->where(['id' => $live_id])->getField('teacher_id'))->field('id,name,info')->find();
            $url     = $this->zshd_config['api_url'] . '/room/modify?';
            $param   = 'id=' . t($_POST['roomid']) . '&subject=' . urlencode(t($_POST['subject'])) . '&startDate=' . t($startDate * 1000) .
            '&invalidDate=' . t($invalidDate * 1000) . '&teacherToken=' . t($_POST['teacherToken']) .
            '&assistantToken=' . t($_POST['assistantToken']) . '&studentClientToken=' . t($_POST['studentClientToken']) .
            '&studentToken=' . t($_POST['studentToken']) . '&scheduleInfo=' . urlencode(t($_POST['scheduleInfo'])) .
            '&description=' . urlencode(t($_POST['description'])) . '&clientJoin=' . $clientJoin . '&webJoin=' . $webJoin .
            '&scene=' . intval($_POST['scene']) . '&uiMode=' . intval($_POST['uiMode']) . '&speakerInfo=' . urlencode(mStr(t($speaker['info']), 20));

            $hash   = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
            $url    = $url . $hash;
            $upLive = getDataByUrl($url);

            if ($upLive['code'] == 0) {
                //查此次插入数据库的课堂名称
                $url   = $this->zshd_config['api_url'] . '/room/info?';
                $param = 'roomId=' . $_POST['roomid'];
                $hash  = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
                $url   = $url . $hash;
                $live  = getDataByUrl($url);
                if (empty($live["number"])) {$this->error('服务器查询失败');}

                if ($live["clientJoin"]) {$liveClientJoin = 1;} else { $liveClientJoin = 0;}
                if ($live["webJoin"]) {$liveWebJoin = 1;} else { $liveWebJoin = 0;}

                $data["subject"]            = $live['subject'];
                $data["startDate"]          = $live['startDate'] / 1000;
                $data["invalidDate"]        = $live['invalidDate'] / 1000;
                $data["course_hour_price"]  = t($_POST['course_hour_price']);
                $data["teacherToken"]       = $live['teacherToken'];
                $data["assistantToken"]     = $live['assistantToken'];
                $data["studentClientToken"] = $live['studentClientToken'];
                $data["studentToken"]       = $live['studentToken'];
                $data["scheduleInfo"]       = t($_POST['scheduleInfo']);
                $data["maxAttendees"]       = t($_POST['maxAttendees']);
                $data["description"]        = t($_POST['description']);
                $data["maxAttendees"]       = intval($_POST['maxAttendees']);
                $data['uiMode']             = intval($_POST['uiMode']);
                $data['scene']              = intval($_POST['scene']);
                $data["clientJoin"]         = $liveClientJoin;
                $data["webJoin"]            = $liveWebJoin;

                $map = array('roomid' => t($_POST['roomid']));

                $result = D('Live')->updateZshdLiveInfo($map, $data);
                if ($result !== false) {
                    $this->assign('jumpUrl', U('live/AdminLive/zshdLiveRoom', array('id' => intval($_GET['live_id']))));
                    $this->success('修改成功');
                } else {
                    $this->error('修改失败');
                }
            } else {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'editZshdLiveRoom';

            // 数据的格式化
            $data                                = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->find();
            $live_info                           = D('Live')->findLiveInfo(array('id' => $data['live_id']));
            $this->pageTitle['editZshdLiveRoom'] = $live_info['video_title'] . ' 直播课堂—修改直播课时:' . $data['subject'];

            $data['startDate']   = date('Y-m-d H:i:s', $data["startDate"]);
            $data['invalidDate'] = date('Y-m-d H:i:s', $data["invalidDate"]);
            if ($data['webJoin'] == 1 && $data['clientJoin'] == 1) {
                $this->pageKeyList = array('roomid', 'subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees', 'scene', 'uiMode', 'clientJoin', 'webJoin', 'teacherToken', 'assistantToken', 'studentToken', 'studentClientToken', 'description', 'scheduleInfo');
            } else if ($data['webJoin'] == 1) {
                $this->pageKeyList = array('roomid', 'subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees', 'scene', 'uiMode', 'clientJoin', 'webJoin', 'teacherToken', 'assistantToken', 'studentToken', 'description', 'scheduleInfo');
            } else if ($data['clientJoin'] == 1) {
                $this->pageKeyList = array('roomid', 'subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees', 'scene', 'uiMode', 'clientJoin', 'webJoin', 'teacherToken', 'assistantToken', 'studentToken', 'studentClientToken', 'description', 'scheduleInfo');
            }
            $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'uiMode', 'clientJoin', 'webJoin', 'teacherToken', 'assistantToken', 'studentToken', 'studentClientToken', 'description', 'scheduleInfo');

            $this->opt['scene']      = array('0' => '大讲堂', '1' => '小班课');
            $this->opt['uiMode']     = array('1' => '模板一 视频直播+聊天互动+直播问答 三分屏', '2' => '模板二 视频为主 文档为小窗', '3' => '模板三 视频直播+直播文档 两分屏', '4' => '模板四 视频直播+聊天互动+直播文档+直播问答');
            $this->opt['clientJoin'] = array('1' => '开启', '0' => '不开启');
            $this->opt['webJoin']    = array('1' => '开启', '0' => '不开启');

            $this->savePostUrl = U('live/AdminLive/editZshdLiveRoom', ['id' => $_GET['id'], 'live_id' => $live_id]);
            $this->displayConfig($data);
        }
    }

    /**
     * 解析展视互动直播间列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getZshdLiveList($type, $limit, $order, $map)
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
        $liveInfo = D('Live')->getZshdLiveInfo($order, $limit, $map);

        $nickname     = M('user')->where("uid={$this->mid}")->getField('uname');
        $teacher_info = M('zy_teacher')->where('id =' . M('Live')->where(['id' => $map['live_id']])->getField('teacher_id'))->field('id,name')->find();

        foreach ($liveInfo['data'] as $key => &$val) {
            $val['subject']     = mb_substr($val['subject'], 0, 7, 'utf-8') . "...";
            $val['uname']       = getUserSpace($val['uid'], null, '_blank');

            if ($val['clientJoin'] == 0) {
                $val['clientJoin'] = '<p style="color: red;">不支持</p>';
            } else {
                $val['clientJoin'] = "<p style='color: green;'>支持</p>";
            }
            if ($val['webJoin'] == 0) {
                $val['webJoin'] = '<p style="color: red;">不支持</p>';
            } else {
                $val['webJoin'] = "<p style='color: green;'>支持</p>";
            }
            if ($val['is_del'] == 0) {
                $val['is_open'] = "<p style='color: green;'>开启</p>";
            } else {
                $val['is_open'] = '<p style="color: red;">关闭</p>';
            }
            if ($val['is_active'] == 1) {
                $val['is_active'] = "<p style='color: green;'>已审核</p>";
            } else {
                $val['is_active'] = '<span title="审核此直播间" href="javascript:;" onclick="admin.doaction(' . $val['id'] . ',\'ActiveLiveRoom\'' . ',1)" style="color: red;">未审核</span> ';
            }
           // $val['DOACTION'] = '<a title="查看直播课堂详细信息" href="' . U('live/Admin/checkLive', array('tabHash' => 'checkLive', 'id' => $val["id"])) . '">查看</a> | ';
            $val['DOACTION'] .= '<a href="' . U('live/AdminLive/editZshdLiveRoom', array('id' => $val["id"], 'live_id' => intval($_GET['id']))) . '">编辑</a> | ';
            if ($val['is_del'] == 0) {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLiveRoom\'' . ',1)">禁用</a> | ';
            } else {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLiveRoom\'' . ',1)">启用</a> | ';
            }

            $val['DOACTION'] .= "<a target='_blank' href='{$val['studentJoinUrl']}?nickname={$nickname}&token={$val['studentToken']}'>学生观看</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}?nickname={$teacher_info['name']}&token={$val['teacherToken']}'>老师讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}?nickname={$nickname}&token={$val['assistantToken']}'>助教讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 1]) . "'>回放观看</a>";

            if($val['is_playback']){
                $val['DOACTION'] .= ' | <a title="关闭回放" href="javascript:void(0)"  onclick="admin.doactionPlayback(' . $val['id'] . ',\'close\')">关闭回放</a>  ';
            } else if($val['invalidDate'] <= time() && $val['is_playback'] == 0){
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.doactionPlayback(".$val['id'].",\"release\")'>自动发布回放</a>";
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.addTreeCategory(".$val['id'].")'>手动发布回放</a>";
            }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] .= ' | <a title="此操作会彻底删除数据" href="javascript:void(0)"  onclick="admin.doaction(' . $val['id'] . ',\'DelLiveRoom\'' . ',1)">彻底关闭</a>  ';
            }

           $val['startDate']   = date('Y-m-d H:i', $val['startDate']);
           $val['invalidDate'] = date('Y-m-d H:i', $val['invalidDate']);

            switch (strtolower($type)) {
                case 'index':
                    break;
            }
        }
        unset($val);
        return $liveInfo;
    }

}
