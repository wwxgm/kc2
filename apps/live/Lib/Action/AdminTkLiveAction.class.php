<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台第三方直播管理-拓课云
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminTkLiveAction extends AdministratorAction
{

    protected $tk_config     = array();

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->tk_config     = model('Xdata')->get('live_AdminConfig:tkConfig');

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
     * 第三方直播间-拓课云
     */
    public function tkLiveRoom()
    {
        $_REQUEST['tabHash'] = 'tkLiveRoom';

        $live_id  = intval($_GET['id']);
        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("参数错误");
        }
        $this->pageTitle['tkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—直播间列表';

        $this->pageKeyList = array('id', 'subject', 'uname', 'startDate', 'invalidDate', 'scene', 'maxAttendees', 'teacherToken', 'assistantToken', 'studentClientToken', 'is_active', 'is_open', 'DOACTION');

        //搜索字段
        $this->searchKey = array('id', 'subject', 'uname', ['startDate', 'invalidDate'], 'is_active', 'is_del');

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "新建", 'onclick' => "admin.jump('Tk',{$live_id})");

        $this->opt['scene']     = ['0' => '一对一', '3' => '一对多'];
        $this->opt['is_active'] = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['is_del']    = ['0' => '不限', '1' => '否', '2' => '是'];

        // 数据的格式化
        $order          = 'id asc';
        $map['live_id'] = $live_id;

        $this->searchPostUrl = U('live/AdminLive/tkLiveRoom', ['id' => $live_id]);
        $list                = $this->_getTkLiveList('tkLiveRoom', 20, $order, $map);

        $this->displayList($list);
    }

    /**
     * 新建直播间-拓课云
     */
    public function addTkLiveRoom()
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
            if (!is_numeric($_POST['scene'])) {$this->error('直播类型不能为空');}
            if (empty($_POST['teacherToken'])) {$this->error('老师口令不能为空');}
            if (!is_numeric($_POST['teacherToken'])) {$this->error('老师口令必须为数字');}
            if (strlen($_POST['teacherToken']) < 6 || strlen($_POST['teacherToken']) > 15) {$this->error('老师口令只能为6-15位数字');}
            if (empty($_POST['assistantToken'])) {$this->error('助教口令不能为空');}
            if (!is_numeric($_POST['assistantToken'])) {$this->error('助教口令必须为数字');}
            if (strlen($_POST['assistantToken']) < 6 || strlen($_POST['assistantToken']) > 15) {$this->error('助教口令只能为6-15位数字');}
            if (empty($_POST['studentClientToken'])) {$this->error('学生口令不能为空');}
            if (!is_numeric($_POST['studentClientToken'])) {$this->error('学生口令必须为数字');}
            if (strlen($_POST['studentClientToken']) < 6 || strlen($_POST['studentClientToken']) > 15) {$this->error('学生口令只能为6-15位数字');}

            $video_time = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
            if (t($_POST['maxAttendees']) > $video_time['maxmannums']) {
                $this->error('超过直播人数上限');
            }
            $client = new Client(['base_uri' => $this->tk_config['api_url']]);
            $url    = '/WebAPI/roomcreate?';

            $query_map['key']              = $this->tk_config['api_key'];
            $query_map['roomname']         = t($_POST['subject']);
            $query_map['roomtype']         = intval($_POST['scene']); //互动场景
            $query_map['starttime']        = intval($startDate);
            $query_map['endtime']          = intval($invalidDate);
            $query_map['chairmanpwd']      = t($_POST['teacherToken']);
            $query_map['assistantpwd']     = t($_POST['assistantToken']);
            $query_map['patrolpwd']        = t($_POST['studentToken']);
            $query_map['passwordrequired'] = 1;
            $query_map['confuserpwd']      = t($_POST['studentClientToken']);
            $query_map['autoopenav']       = 1;

            $res = json_decode($client->get($url, ['query' => $query_map])->getBody()->getContents());

            if ($res->result == 4001) {
                $this->error('企业信息已过期，请联系直播服务商');
            } else if ($res->result == 0) {
                if (empty($res->serial)) {$this->error('服务器创建失败');}

                $get_live_info_url = "/WebAPI/getroom?key={$query_map['key']}&serial={$res->serial}";

                //查询服务器
                $live_info_res = json_decode($client->get($get_live_info_url)->getBody()->getContents());

                if ($live_info_res->result != 0) {$this->error('服务器查询失败');}

                //讲师信息
                $video_info = M('zy_video')->where('id =' . $live_id)->field('teacher_id')->find();
                $speaker    = M('zy_teacher')->where("id=" . intval($video_info['teacher_id']))->field('id,uid,name,info')->find();

                $teacher_join_url   = D('Live')->getTkLiveUri(0, $query_map['chairmanpwd'], $live_info_res->serial, $speaker['name'], $live_id);
                $assistant_join_url = D('Live')->getTkLiveUri(1, $query_map['assistantpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);
                $student_join_url   = D('Live')->getTkLiveUri(2, $query_map['confuserpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);
                $patrolpwd_join_url = D('Live')->getTkLiveUri(4, $query_map['patrolpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);

                $data['uid']                = $this->mid;
                $data['roomid']             = $live_info_res->serial;
                $data['subject']            = $live_info_res->roomname;
                $data['startDate']          = $startDate;
                $data['invalidDate']        = $invalidDate;
                $data['course_hour_price']  = t($_POST['course_hour_price']);
                $data['maxAttendees']       = intval($_POST['maxAttendees']);
                $data['scene']              = intval($_POST['scene']);
                $data['teacherToken']       = $live_info_res->chairmanpwd;
                $data['assistantToken']     = $live_info_res->assistantpwd;
                $data['studentClientToken'] = $live_info_res->confuserpwd;
                $data['studentToken']       = $query_map['patrolpwd'];
                $data['teacherJoinUrl']     = $teacher_join_url;
                $data['assistantJoinUrl']   = $assistant_join_url;
                $data['studentJoinUrl']     = $student_join_url;
                $data['is_del']             = 0;
                $data['is_active']          = 1;
                $data['live_id']            = $live_id;
                $data['type']               = 8;

                $result = D('Live')->liveRoom->add($data);

                if (!$result) {$this->error('创建失败!');}
                $this->assign('jumpUrl', U('live/AdminLive/tkLiveRoom', array('id' => $live_id)));
                $this->success('创建成功');
            } else {
                $this->error($res['errorMsg']);
            }
        } else {
            $_REQUEST['tabHash'] = 'addTkLiveRoom';
            //$this->onsubmit = 'admin.checkAddCc(this)';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type,maxmannums');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }

            $this->pageTitle['addTkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—新建直播课时';

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'scene', 'maxAttendees',
                                       'teacherToken', 'assistantToken', 'studentToken', 'studentClientToken');
            $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'scene',
                                    'teacherToken', 'assistantToken', 'studentToken', 'studentClientToken', 'description');

            $this->opt['scene'] = array('0' => '一对一', '3' => '一对多');

            $this->savePostUrl = U('live/AdminLive/addTkLiveRoom', ['id' => $live_id]);
            $this->displayConfig(['maxAttendees' => $liveInfo['maxmannums']]);
        }
    }

    /**
     * 编辑直播间-拓课云
     */
    public function editTkLiveRoom()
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
            if (!is_numeric($_POST['scene'])) {$this->error('直播类型不能为空');}
            if (empty($_POST['teacherToken'])) {$this->error('老师口令不能为空');}
            if (!is_numeric($_POST['teacherToken'])) {$this->error('老师口令必须为数字');}
            if (strlen($_POST['teacherToken']) < 6 || strlen($_POST['teacherToken']) > 15) {$this->error('老师口令只能为6-15位数字');}
            if (empty($_POST['assistantToken'])) {$this->error('助教口令不能为空');}
            if (!is_numeric($_POST['assistantToken'])) {$this->error('助教口令必须为数字');}
            if (strlen($_POST['assistantToken']) < 6 || strlen($_POST['assistantToken']) > 15) {$this->error('助教口令只能为6-15位数字');}
            if (empty($_POST['studentClientToken'])) {$this->error('学生口令不能为空');}
            if (!is_numeric($_POST['studentClientToken'])) {$this->error('学生口令必须为数字');}
            if (strlen($_POST['studentClientToken']) < 6 || strlen($_POST['studentClientToken']) > 15) {$this->error('学生口令只能为6-15位数字');}

            $roomid = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->getField('roomid');

            $video_time = D('Live')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums')->find();
            if (t($_POST['maxAttendees']) > $video_time['maxmannums']) {
                $this->error('超过直播人数上限');
            }

            $client = new Client(['base_uri' => $this->tk_config['api_url']]);
            $url    = '/WebAPI/roommodify?';

            $query_map['key']              = $this->tk_config['api_key'];
            $query_map['serial']           = $roomid;
            $query_map['roomname']         = t($_POST['subject']);
            $query_map['roomtype']         = intval($_POST['scene']); //互动场景
            $query_map['starttime']        = intval($startDate);
            $query_map['endtime']          = intval($invalidDate);
            $query_map['chairmanpwd']      = t($_POST['teacherToken']);
            $query_map['assistantpwd']     = t($_POST['assistantToken']);
            $query_map['patrolpwd']        = t($_POST['studentToken']);
            $query_map['passwordrequired'] = 1;
            $query_map['confuserpwd']      = t($_POST['studentClientToken']);
            $query_map['autoopenav']       = 1;

            $res = json_decode($client->get($url, ['query' => $query_map])->getBody()->getContents());

            if ($res->result == 4001) {
                $this->error('企业信息已过期，请联系直播服务商');
            } else if ($res->result == 0) {
                if (empty($res->serial)) {$this->error('服务器创建失败');}

                $get_live_info_url = "/WebAPI/getroom?key={$query_map['key']}&serial={$res->serial}";

                //查询服务器
                $live_info_res = json_decode($client->get($get_live_info_url)->getBody()->getContents());

                if ($live_info_res->result != 0) {$this->error('服务器查询失败');}

                //讲师信息
                $video_info = M('zy_video')->where('id =' . $live_id)->field('teacher_id')->find();
                $speaker    = M('zy_teacher')->where("id=" . intval($video_info['teacher_id']))->field('id,uid,name,info')->find();

                $teacher_join_url   = D('Live')->getTkLiveUri(0, $query_map['chairmanpwd'], $live_info_res->serial, $speaker['name'], $live_id);
                $assistant_join_url = D('Live')->getTkLiveUri(1, $query_map['assistantpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);
                $student_join_url   = D('Live')->getTkLiveUri(2, $query_map['confuserpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);
                $patrolpwd_join_url = D('Live')->getTkLiveUri(4, $query_map['patrolpwd'], $live_info_res->serial, getUserName($this->mid), $live_id);

                $data['id']                 = $_GET['id'];
                $data['uid']                = $this->mid;
                $data['roomid']             = $live_info_res->serial;
                $data['subject']            = $live_info_res->roomname;
                $data['startDate']          = $startDate;
                $data['invalidDate']        = $invalidDate;
                $data['course_hour_price']  = t($_POST['course_hour_price']);
                $data['maxAttendees']       = intval($_POST['maxAttendees']);
                $data['scene']              = intval($_POST['scene']);
                $data['teacherToken']       = $live_info_res->chairmanpwd;
                $data['assistantToken']     = $live_info_res->assistantpwd;
                $data['studentClientToken'] = $live_info_res->confuserpwd;
                $data['studentToken']       = $query_map['patrolpwd'];
                $data['teacherJoinUrl']     = $teacher_join_url;
                $data['assistantJoinUrl']   = $assistant_join_url;
                $data['studentJoinUrl']     = $student_join_url;

                $result = D('Live')->liveRoom->save($data);

                if (!$result) {$this->error('编辑失败!');}
                $this->assign('jumpUrl', U('live/AdminLive/tkLiveRoom', array('id' => intval($_GET['live_id']))));
                $this->success('编辑成功');
            } else {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'editTkLiveRoom';
            //$this->onsubmit = 'admin.checkAddCc(this)';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }
            // 数据的格式化
            $live_room_data = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->find();

            $this->pageTitle['editTkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—修改直播课时:' . $live_room_data['subject'];

            $live_room_data['startDate']   = date('Y-m-d H:i:s', $live_room_data["startDate"]);
            $live_room_data['invalidDate'] = date('Y-m-d H:i:s', $live_room_data["invalidDate"]);

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'scene', 'maxAttendees',
                                       'teacherToken', 'assistantToken', 'studentToken', 'studentClientToken');
            $this->notEmpty = array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'scene',
                                    'teacherToken', 'assistantToken', 'studentToken', 'studentClientToken', 'description');

            $this->opt['scene'] = array('0' => '一对一', '3' => '一对多');

            $this->savePostUrl = U('live/AdminLive/editTkLiveRoom', ['id' => $_GET['id'], 'live_id' => $live_id]);
            $this->displayConfig($live_room_data);
        }
    }

    /**
     * 解析拓课云小班课直播间列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getTkLiveList($type, $limit, $order, $map)
    {
        if (isset($_POST)) {
            $_POST['id'] && $map['id']           = intval($_POST['id']);
            $_POST['uname'] && $map['uid']       = array('in', (string) $_POST['uname']);
            $_POST['subject'] && $map['subject'] = array('like', '%' . t($_POST['subject']) . '%');
            $is_active                           = $_POST['is_active'] - 1;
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

        $list = D('Live')->getTkLiveInfo($order, $map, $limit);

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
            $val['scene']       = $val['scene'] == 0 ? '一对一' : '一对多';

            $val['DOACTION'] = '<a href="' . U('live/AdminLive/editTkLiveRoom', array('tabHash' => 'editTkLiveRoom', 'id' => $val['id'], 'live_id' => intval($_GET['id']))) . '">编辑</a> | ';
            if ($val['is_del'] == 0) {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLiveRoom\'' . ',8)">禁用</a> | ';
            } else {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLiveRoom\'' . ',8)">启用</a> | ';
            }

            $val['DOACTION'] .= "<a target='_blank' href='{$val['studentJoinUrl']}' >学生观看</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}' >老师讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['assistantJoinUrl']}' >助教讲课</a> | "; //
            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 8]) . "'>回放观看</a>";

            if($val['is_playback']){
                $val['DOACTION'] .= ' | <a title="关闭回放" href="javascript:void(0)"  onclick="admin.doactionPlayback(' . $val['id'] . ',\'close\')">关闭回放</a>  ';
            } else if($val['invalidDate'] <= time() && $val['is_playback'] == 0){
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.doactionPlayback(".$val['id'].",\"release\")'>自动发布回放</a>";
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.addTreeCategory(".$val['id'].")'>手动发布回放</a>";
            }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] .= ' | <a title="此操作会彻底删除数据" href="javascript:void(0)"  onclick="admin.doaction(' . $val['id'] . ',\'DelLiveRoom\'' . ',8)">彻底关闭</a>  ';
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
