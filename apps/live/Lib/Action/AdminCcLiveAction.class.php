<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台第三方直播管理-CC大讲堂
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminCcLiveAction extends AdministratorAction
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
     * 第三方直播间-CC
     */
    public function ccLiveRoom()
    {
        $_REQUEST['tabHash'] = 'ccLiveRoom';

        $live_id  = intval($_GET['id']);
        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("参数错误");
        }
        $this->pageTitle['ccLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—直播间列表';

        $this->pageKeyList = array('id', 'subject', 'uname', 'teacherToken', 'assistantToken', 'studentClientToken',
                                   'maxAttendees', 'startDate', 'invalidDate', 'clientJoin', 'webJoin', 'is_active', 'is_open', 'DOACTION');
        //搜索字段
        $this->searchKey = array('id', 'uname', 'subject', ['startDate', 'invalidDate'], 'clientJoin', 'webJoin', 'is_active', 'is_del');

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "新建", 'onclick' => "admin.jump('Cc',{$live_id})");

        $this->opt['clientJoin'] = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['webJoin']    = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['is_active']  = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['is_del']     = ['0' => '不限', '1' => '否', '2' => '是'];

        // 数据的格式化
        $order          = 'id asc';
        $map['live_id'] = $live_id;

        $this->searchPostUrl = U('live/AdminLive/ccLiveRoom', ['id' => $live_id]);

        $list = $this->_getCcLiveList('ccLiveRoom', 20, $order, $map);

        $this->displayList($list);
    }

    /**
     * 新建直播间-CcLive
     */
    public function addCcLiveRoom()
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

            if (empty($_POST['maxAttendees'])) {$this->error('最大并发不能为空');}
            if (!is_numeric($_POST['maxAttendees'])) {$this->error('最大并发必须为数字');}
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
            if (t($_POST['maxAttendees']) > $video_time['maxmannums']) {
                $this->error('超过直播人数上限');
            }
            $url = $this->cc_config['api_url'] . '/room/create?';

            $query_map['name']          = urlencode(t($_POST['subject']));
            $query_map['desc']          = urlencode(t($_POST['description']));
            $query_map['templatetype']  = urlencode(t($_POST['uiMode']));
            $query_map['authtype']      = urlencode(1);
            $query_map['publisherpass'] = urlencode(t($_POST['teacherToken']));
            $query_map['assistantpass'] = urlencode(t($_POST['assistantToken']));
            $query_map['playpass']      = urlencode(t($_POST['studentClientToken']));
            $query_map['barrage']       = urlencode(t($_POST['clientJoin']));
            if (intval($_POST['webJoin'])) {
                $query_map['foreignpublish'] = urlencode(t($_POST['webJoin']));
            }
            $query_map['userid']           = urlencode($this->cc_config['user_id']);
            $query_map['openlowdelaymode'] = urlencode(1);

            $time = time();

            //查询服务器
            $live_hash_str = createLiveHashedQueryString($query_map, $time);
            $url           = $url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $res = getDataByUrl($url);

            if ($res['result'] == 'OK') {
                if (empty($res['room']['id'])) {$this->error('服务器创建失败');}

                $get_live_info_url     = $this->cc_config['api_url'] . '/room/search?';
                $get_live_uri_info_url = $this->cc_config['api_url'] . '/room/code?';

                $info_map['userid'] = urlencode($this->cc_config['user_id']);
                $info_map['roomid'] = $res['room']['id'];

                $time = time();

                //查询服务器
                $live_hash_str     = createLiveHashedQueryString($info_map, $time);
                $live_info_url     = $get_live_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];
                $live_url_info_url = $get_live_uri_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

                $live_info_res     = getDataByUrl($live_info_url);
                $live_url_info_res = getDataByUrl($live_url_info_url);

                if ($live_info_res['result'] != 'OK' || $live_url_info_res['result'] != 'OK') {$this->error('服务器查询失败');}

                $live_info_res              = $live_info_res['room'];
                $data['uid']                = $this->mid;
                $data['roomid']             = $live_info_res['id'];
                $data['subject']            = $live_info_res['name'];
                $data['startDate']          = $startDate;
                $data['invalidDate']        = $invalidDate;
                $data['course_hour_price']  = t($_POST['course_hour_price']);
                $data['maxAttendees']       = intval($_POST['maxAttendees']);
                $data['uiMode']             = $live_info_res['templateType'];
                $data['clientJoin']         = $live_info_res['barrage'];
                $data['webJoin']            = $live_info_res['foreignPublish'];
                $data['teacherToken']       = $live_info_res['publisherPass'];
                $data['assistantToken']     = $live_info_res['assistantPass'];
                $data['studentClientToken'] = $live_info_res['playPass'];
                $data['description']        = $live_info_res['desc'];
                $data['teacherJoinUrl']     = $live_url_info_res['clientLoginUrl'];
                $data['assistantJoinUrl']   = explode('?', $live_url_info_res['assistantLoginUrl'])[0] . '/login?' . explode('?', $live_url_info_res['assistantLoginUrl'])[1];
                $data['studentJoinUrl']     = $live_url_info_res['viewUrl'];
                $data['is_del']             = 0;
                $data['is_active']          = 1;
                $data['live_id']            = $live_id;
                $data['type']               = 4;

                $result = D('Live')->liveRoom->add($data);

                if (!$result) {$this->error('创建失败!');}
                $this->assign('jumpUrl', U('live/AdminLive/ccLiveRoom', array('id' => $live_id)));
                $this->success('创建成功');
            } else {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'addCcLiveRoom';
            // $this->onsubmit = 'admin.checkAddCc(this)';
            // $this->onload[] = 'admin.checkLoadCC()';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type,maxmannums');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }

            $this->pageTitle['addCcLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—新建直播课时';

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees', 'uiMode', 'clientJoin',
                                       'webJoin', 'teacherToken', 'assistantToken', 'studentClientToken', 'description');
            $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'uiMode', 'clientJoin',
                                    'webJoin', 'teacherToken', 'assistantToken', 'studentClientToken', 'description');

            $this->opt['uiMode'] = array('1' => '模板一 视频直播', '2'           => '模板二 视频直播+聊天互动+直播问答', '3'      => '模板三 视频直播+聊天互动',
                                         '4'                              => '模板四 视频直播+聊天互动+直播文档', '5' => '模板五 视频直播+聊天互动+直播文档+直播问答', '6' => '模板六 视频直播+直播问答');
            $this->opt['clientJoin'] = array('0' => '否', '1' => '是');
            $this->opt['webJoin']    = array('0' => '否', '1' => '是');

            $this->savePostUrl = U('live/AdminLive/addCcLiveRoom', ['id' => $live_id]);
            $this->displayConfig(['maxAttendees' => $liveInfo['maxmannums']]);
        }
    }

    /**
     * 编辑直播间-CcLive
     */
    public function editCcLiveRoom()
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

            $roomid = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->getField('roomid');

            $video_time = D('Live')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
            if (t($_POST['maxAttendees']) > $video_time['maxmannums']) {
                $this->error('超过直播人数上限');
            }

            $url = $this->cc_config['api_url'] . '/room/update?';

            $query_map['roomid']        = urlencode($roomid);
            $query_map['name']          = urlencode(t($_POST['subject']));
            $query_map['desc']          = urlencode(t($_POST['description']));
            $query_map['authtype']      = urlencode(1);
            $query_map['publisherpass'] = urlencode(t($_POST['teacherToken']));
            $query_map['assistantpass'] = urlencode(t($_POST['assistantToken']));
            $query_map['playpass']      = urlencode(t($_POST['studentClientToken']));
            $query_map['barrage']       = urlencode(t($_POST['clientJoin']));
            $query_map['userid']        = urlencode($this->cc_config['user_id']);

            $time = time();

            //查询服务器
            $live_hash_str = createLiveHashedQueryString($query_map, $time);
            $url           = $url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $res = getDataByUrl($url);

            if ($res['result'] == 'OK') {
                $get_live_info_url     = $this->cc_config['api_url'] . '/room/search?';
                $get_live_uri_info_url = $this->cc_config['api_url'] . '/room/code?';

                $info_map['userid'] = urlencode($this->cc_config['user_id']);
                $info_map['roomid'] = $roomid;

                $time = time();

                //查询服务器
                $live_hash_str     = createLiveHashedQueryString($info_map, $time);
                $live_info_url     = $get_live_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];
                $live_url_info_url = $get_live_uri_info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

                $live_info_res     = getDataByUrl($live_info_url);
                $live_url_info_res = getDataByUrl($live_url_info_url);

                if ($live_info_res['result'] != 'OK' || $live_url_info_res['result'] != 'OK') {$this->error('服务器查询失败');}

                $live_info_res              = $live_info_res['room'];
                $data['id']                 = intval($_GET['id']);
                $data['uid']                = $this->mid;
                $data['subject']            = $live_info_res['name'];
                $data['startDate']          = $startDate;
                $data['invalidDate']        = $invalidDate;
                $data['course_hour_price']  = t($_POST['course_hour_price']);
                $data['maxAttendees']       = intval($_POST['maxAttendees']);
                $data['clientJoin']         = $live_info_res['barrage'];
                $data['teacherToken']       = $live_info_res['publisherPass'];
                $data['assistantToken']     = $live_info_res['assistantPass'];
                $data['studentClientToken'] = $live_info_res['playPass'];
                $data['description']        = $live_info_res['desc'];
                $data['teacherJoinUrl']     = $live_url_info_res['clientLoginUrl'];
                $data['assistantJoinUrl']   = explode('?', $live_url_info_res['assistantLoginUrl'])[0] . '/login?' . explode('?', $live_url_info_res['assistantLoginUrl'])[1];
                $data['studentJoinUrl']     = $live_url_info_res['viewUrl'];

                $result = D('Live')->liveRoom->save($data);

                if (!$result) {$this->error('编辑失败!');}
                $this->assign('jumpUrl', U('live/AdminLive/ccLiveRoom', array('id' => intval($_GET['live_id']))));
                $this->success('编辑成功');
            } else {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'editCcLiveRoom';
//            $this->onsubmit = 'admin.checkAddCc(this)';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }
            // 数据的格式化
            $live_room_data = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->find();

            $this->pageTitle['editCcLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—修改直播课时:' . $live_room_data['subject'];

            $live_room_data['startDate']   = date('Y-m-d H:i:s', $live_room_data["startDate"]);
            $live_room_data['invalidDate'] = date('Y-m-d H:i:s', $live_room_data["invalidDate"]);

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees', 'clientJoin',
                                       'teacherToken', 'assistantToken', 'studentClientToken', 'description');
            $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'uiMode', 'clientJoin',
                                    'webJoin', 'teacherToken', 'assistantToken', 'studentClientToken', 'description');

            $this->opt['clientJoin'] = array('0' => '否', '1' => '是');

            $this->savePostUrl = U('live/AdminLive/editCcLiveRoom', ['id' => $_GET['id'], 'live_id' => $live_id]);
            $this->displayConfig($live_room_data);
        }
    }

    /**
     * 解析CC直播间列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getCcLiveList($type, $limit, $order, $map)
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

        $list = D('Live')->getCcLiveInfo($order, $map, $limit);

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
            $val['clientJoin']  = $val['clientJoin'] ? '<p style="color: green;">开启</p>' : '<p style="color: red;">关闭</p>';
            $val['webJoin']     = $val['webJoin'] ? '<p style="color: green;">开启</p>' : '<p style="color: red;">关闭</p>';

            $val['DOACTION'] = '<a href="' . U('live/AdminLive/editCcLiveRoom', array('tabHash' => 'editCcLiveRoom', 'id' => $val['id'], 'live_id' => intval($_GET['id']))) . '">编辑</a> | ';
            if ($val['is_del'] == 0) {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLiveRoom\'' . ',4)">禁用</a> | ';
            } else {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLiveRoom\'' . ',4)">启用</a> | ';
            }

            $val['DOACTION'] .= "<a target='_blank' href='{$val['studentJoinUrl']}&autoLogin=true&viewername={$nickname}&viewertoken={$val['studentClientToken']}' >学生观看</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}&publishname={$teacher_info['name']}&publishpassword={$val['teacherToken']}' >老师讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['assistantJoinUrl']}&viewername={$nickname}&viewertoken={$val['assistantToken']}' >助教讲课</a> | "; //
            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 4]) . "'>回放观看</a>";

            if($val['is_playback']){
                $val['DOACTION'] .= ' | <a title="关闭回放" href="javascript:void(0)"  onclick="admin.doactionPlayback(' . $val['id'] . ',\'close\')">关闭回放</a>  ';
            } else if($val['invalidDate'] <= time() && $val['is_playback'] == 0){
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.doactionPlayback(".$val['id'].",\"release\")'>自动发布回放</a>";
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.addTreeCategory(".$val['id'].")'>手动发布回放</a>";
            }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] .= ' | <a title="此操作会彻底删除数据" href="javascript:void(0)"  onclick="admin.doaction(' . $val['id'] . ',\'DelLiveRoom\'' . ',4)">彻底关闭</a>  ';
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
