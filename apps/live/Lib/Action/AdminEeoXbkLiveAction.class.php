<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台第三方直播管理-eeo(classin)小班课
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminEeoXbkLiveAction extends AdministratorAction
{

    protected $eeo_xbkConfig = array();

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->eeo_xbkConfig = model('Xdata')->get('live_AdminConfig:eeo_xbkConfig');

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
     * 第三方直播间-eeo小班课
     */
    public function eeoXbkLiveRoom()
    {
        $_REQUEST['tabHash'] = 'eeoXbkLiveRoom';

        $live_id  = intval($_GET['id']);
        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("参数错误");
        }
        $this->pageTitle['eeoXbkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—直播间列表';

        $this->pageKeyList = array('id', 'subject', 'uname', 'maxAttendees', 'startDate', 'invalidDate', 'is_active', 'is_open', 'DOACTION');
        //搜索字段
        $this->searchKey = array('id', 'uname', 'subject', ['startDate', 'invalidDate'], 'is_active', 'is_del');

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "新建", 'onclick' => "admin.jump('EeoXbk',{$live_id})");

        $this->opt['is_active'] = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['is_del']    = ['0' => '不限', '1' => '否', '2' => '是'];

        // 数据的格式化
        $order          = 'id asc';
        $map['live_id'] = $live_id;

        $this->searchPostUrl = U('live/AdminLive/eeoXbkLiveRoom', ['id' => $live_id]);
        $list                = $this->_getEeoXbkLiveList('eeoXbkLiveRoom', 20, $order, $map);

        $this->displayList($list);
    }

    /**
     * 新建直播间-eeo-小班课
     */
    public function addEeoXbkLiveRoom()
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
            //if(empty($_POST['description'])){$this->error('直播课时信息不能为空');}

            $video_info = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums,teacher_id,live_course_id')->find();
            if (t($_POST['maxAttendees']) > $video_info['maxmannums']) {
                $this->error('超过直播课程直播人数上限');
            }

            $time = time();
            //eeo注册用户
            $user_url = $this->eeo_xbkConfig['api_url'] . "register";

            //讲师信息
            $speaker      = M('zy_teacher')->where("id=" . intval($video_info['teacher_id']))->field('id,uid,name,info')->find();
            $user_info    = M('user')->where(['uid' => $speaker['uid']])->field('phone,password')->find();
            $speaker_info = M('user_verified')->where("uid=" . intval($speaker['uid']))->field('id,uid,phone,realname,idcard')->find();

            if (!$user_info['phone']) {
// && !$speaker_info['phone']
                $this->error("该用户未绑定手机号");
            }

            $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_public_data['timeStamp'] = $time;
            $query_user_data['telephone']   = $user_info['phone']; // ? : $speaker_info['phone']
            $query_user_data['nickname']    = $speaker['name'];
            $query_user_data['md5pass']     = $user_info['password'];

            $live_user_res = getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));

            if ($live_user_res->error_info->errno == 1 || $live_user_res->error_info->errno == 135) {
                unset($query_user_data['md5pass']);

                //如果已注册就修改用户信息
                if ($live_user_res->error_info->errno == 135) {
                    $user_url = $this->eeo_xbkConfig['api_url'] . "editUserInfo";

                    getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));
                }

                $teacher_url = $this->eeo_xbkConfig['api_url'] . "addTeacher";

                $query_teacher_data['teacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];
                $query_teacher_data['teacherName']    = $speaker['name'];

                $live_teacher_res = getDataByPostUrl($teacher_url, array_merge($query_public_data, $query_teacher_data));

                if ($live_teacher_res->error_info->errno != 1 && $live_teacher_res->error_info->errno != 133) {
                    $this->error("eeo讲师添加失败");
                }

            } else {
                $this->error("eeo用户注册失败");
            }

            $live_url = $this->eeo_xbkConfig['api_url'] . "addCourseClass";

            $query_public_data['SID']                 = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']             = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_public_data['timeStamp']           = $time;
            $query_live_course_data['courseId']       = $video_info['live_course_id'];
            $query_live_course_data['className']      = t($_POST['subject']);
            $query_live_course_data['beginTime']      = $startDate;
            $query_live_course_data['endTime']        = $invalidDate;
            $query_live_course_data['teacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];
            $query_live_course_data['teacherName']    = $speaker['name'];
            $query_live_course_data['seatNum']        = intval($_POST['maxAttendees']);
            $query_live_course_data['record']         = 1;
            $query_live_course_data['live']           = 1;
            $query_live_course_data['replay']         = 1;

            $live_course_res = getDataByPostUrl($live_url, array_merge($query_public_data, $query_live_course_data));

            if ($live_course_res->error_info->errno == 1 || $live_course_res->error_info->errno == 135) {

                if (empty($live_course_res->data)) {$this->error('服务器创建失败');}

                $get_live_info_url = $this->eeo_xbkConfig['api_url'] . "getLoginLinked";

                $info_map['courseId']  = $video_info['live_course_id'];
                $info_map['classId']   = $live_course_res->data;
                $info_map['telephone'] = $user_info['phone'] ?: $speaker_info['phone'];

                //查询服务器
                $live_course_info_res = getDataByPostUrl($get_live_info_url, array_merge($query_public_data, $info_map));

                if ($live_course_info_res->error_info->errno != 1) {$this->error('服务器查询失败');}

                $data['uid']            = $this->mid;
                $data['roomid']         = $live_course_res->data;
                $data['subject']        = $_POST['subject'];
                $data['startDate']      = $startDate;
                $data['invalidDate']    = $invalidDate;
                $data['course_hour_price'] = t($_POST['course_hour_price']);
                $data['maxAttendees']   = intval($_POST['maxAttendees']);
                $data['teacherJoinUrl'] = "https://www.eeo.cn/partner/invoke/classin.html?" . $live_course_info_res->data;
                $data['is_del']         = 0;
                $data['is_active']      = 1;
                $data['live_id']        = $live_id;
                $data['type']           = 7;

                $result = D('Live')->liveRoom->add($data);

                if (!$result) {$this->error('创建失败!');}
                $this->assign('jumpUrl', U('live/AdminLive/eeoXbkLiveRoom', array('id' => $live_id)));
                $this->success('创建成功');
            } else {
                $this->error($live_course_res->error_info->error);
            }
        } else {
            $_REQUEST['tabHash'] = 'addEeoXbkLiveRoom';
            //$this->onsubmit = 'admin.checkAddCc(this)';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type,maxmannums');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }

            $this->pageTitle['addEeoXbkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—新建直播课时';

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees');
            $this->notEmpty    = array('subject', 'startDate', 'invalidDate', 'maxAttendees');

            $this->savePostUrl = U('live/AdminLive/addEeoXbkLiveRoom', ['id' => $live_id]);
            $this->displayConfig(['maxAttendees' => $liveInfo['maxmannums']]);
        }
    }

    /**
     * 编辑直播间-eeo-小班课
     */
    public function editEeoXbkLiveRoom()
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

            //if(empty($_POST['description'])){$this->error('直播课时信息不能为空');}

            $video_info = M('zy_video')->where('id =' . $live_id)->field('listingtime,uctime,maxmannums,teacher_id,live_course_id')->find();
            if (t($_POST['maxAttendees']) > $video_info['maxmannums']) {
                $this->error('超过直播人数上限');
            }
            $roomid = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->getField('roomid');

            $time = time();
            //eeo注册用户
            $user_url = $this->eeo_xbkConfig['api_url'] . "register";

            //讲师信息
            $speaker      = M('zy_teacher')->where("id=" . intval($video_info['teacher_id']))->field('id,uid,name,info')->find();
            $user_info    = M('user')->where(['uid' => $speaker['uid']])->field('phone,password')->find();
            $speaker_info = M('user_verified')->where("uid=" . intval($speaker['uid']))->field('id,uid,phone,realname,idcard')->find();

            if (!$user_info['phone']) {// && !$speaker_info['phone']
                $this->error("该用户未绑定手机号");
            }

            $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_public_data['timeStamp'] = $time;
            $query_user_data['telephone']   = $user_info['phone']; // ? : $speaker_info['phone']
            $query_user_data['nickname']    = $speaker['name'];
            $query_user_data['md5pass']     = $user_info['password'];

            $live_user_res = getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));

            if ($live_user_res->error_info->errno == 1 || $live_user_res->error_info->errno == 135) {
                unset($query_user_data['md5pass']);

                //如果已注册就修改用户信息
                if ($live_user_res->error_info->errno == 135) {
                    $user_url = $this->eeo_xbkConfig['api_url'] . "editUserInfo";

                    getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));
                }

                $teacher_url = $this->eeo_xbkConfig['api_url'] . "addTeacher";

                $query_teacher_data['teacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];
                $query_teacher_data['teacherName']    = $speaker['name'];

                $live_teacher_res = getDataByPostUrl($teacher_url, array_merge($query_public_data, $query_teacher_data));

                if ($live_teacher_res->error_info->errno != 1 && $live_teacher_res->error_info->errno != 133) {
                    $this->error("eeo讲师添加失败");
                }

            } else {
                $this->error("eeo用户注册失败");
            }

            $live_url = $this->eeo_xbkConfig['api_url'] . "editCourseClass";

            $query_public_data['SID']                 = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']             = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_public_data['timeStamp']           = $time;
            $query_live_course_data['courseId']       = $video_info['live_course_id'];
            $query_live_course_data['classId']        = $roomid;
            $query_live_course_data['className']      = t($_POST['subject']);
            $query_live_course_data['beginTime']      = $startDate;
            $query_live_course_data['endTime']        = $invalidDate;
            $query_live_course_data['teacherAccount'] = $speaker_info['phone'];
            $query_live_course_data['teacherName']    = $speaker['name'];
            $query_live_course_data['seatNum']        = intval($_POST['maxAttendees']);
            $query_live_course_data['record']         = 1;
            $query_live_course_data['live']           = 1;
            $query_live_course_data['replay']         = 1;

            $live_course_res = getDataByPostUrl($live_url, array_merge($query_public_data, $query_live_course_data));

            if ($live_course_res->error_info->errno == 1 || $live_course_res->error_info->errno == 135) {

                $get_live_info_url = $this->eeo_xbkConfig['api_url'] . "getLoginLinked";

                $info_map['courseId']  = $video_info['live_course_id'];
                $info_map['classId']   = $roomid;
                $info_map['telephone'] = $speaker_info['phone'];

                //查询服务器
                $live_course_info_res = getDataByPostUrl($get_live_info_url, array_merge($query_public_data, $info_map));

                if ($live_course_info_res->error_info->errno != 1) {$this->error('服务器查询失败');}

                $data['id']          = intval($_GET['id']);
                $data['uid']         = $this->mid;
                $data['subject']     = $_POST['subject'];
                $data['startDate']   = $startDate;
                $data['invalidDate'] = $invalidDate;
                $data['course_hour_price'] = t($_POST['course_hour_price']);
                //$data['maxAttendees']   = intval($_POST['maxAttendees']);
                $data['teacherJoinUrl'] = "https://www.eeo.cn/partner/invoke/classin.html?" . $live_course_info_res->data;

                $result = D('Live')->liveRoom->save($data);

                if (!$result) {$this->error('编辑失败');}
                $this->assign('jumpUrl', U('live/AdminLive/eeoXbkLiveRoom', array('id' => intval($_GET['live_id']))));
                $this->success('编辑成功');
            } else {
                $this->error($live_course_res->error_info->error);
            }
        } else {
            $_REQUEST['tabHash'] = 'editEeoXbkLiveRoom';
            //$this->onsubmit = 'admin.checkAddEeo(this)';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }
            // 数据的格式化
            $live_room_data = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->find();

            $this->pageTitle['editEeoXbkLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—修改直播课时:' . $live_room_data['subject'];

            $live_room_data['startDate']   = date('Y-m-d H:i:s', $live_room_data["startDate"]);
            $live_room_data['invalidDate'] = date('Y-m-d H:i:s', $live_room_data["invalidDate"]);

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'maxAttendees');
            $this->notEmpty    = array('subject', 'startDate', 'invalidDate', 'maxAttendees');

            $this->savePostUrl = U('live/AdminLive/editEeoXbkLiveRoom', ['id' => $_GET['id'], 'live_id' => $live_id]);
            $this->displayConfig($live_room_data);
        }
    }

    /**
     * 解析eeo小班课直播间列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getEeoXbkLiveList($type, $limit, $order, $map)
    {
        if (isset($_POST)) {
            $_POST['id'] && $map['id']           = intval($_POST['id']);
            $_POST['uname'] && $map['uid']       = array('in', (string) $_POST['uname']);
            $_POST['subject'] && $map['subject'] = array('like', '%' . t($_POST['subject']) . '%');
            $clientJoin                          = $_POST['clientJoin'] - 1;
            if ($clientJoin != -1) {
                $map['clientJoin'] = intval($clientJoin);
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

        $list = D('Live')->getEeoXbkLiveInfo($order, $map, $limit);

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

            $val['uname'] = getUserSpace($val['uid'], null, '_blank');
            //$val['clientJoin']      = $val['clientJoin'] == 1 ? '<p style="color: blue;">音视频</p>' : '<p style="color: blue;">仅音频 </p>';

            $val['DOACTION'] = '<a href="' . U('live/AdminLive/editEeoXbkLiveRoom', array('tabHash' => 'editEeoXbkLiveRoom', 'id' => $val['id'], 'live_id' => intval($_GET['id']))) . '">编辑</a> | ';
            if ($val['is_del'] == 0) {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLiveRoom\'' . ',7)">禁用</a> | ';
            } else {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLiveRoom\'' . ',7)">启用</a> | ';
            }

            //$val['DOACTION'] .= "<a target='_blank' href='{$val['studentJoinUrl']}&autoLogin=true&username={$nickname}&password={$val['studentClientToken']}' >学生观看</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}' >老师讲课</a> | ";
            //$val['DOACTION'] .= "<a target='_blank' href='{$val['assistantJoinUrl']}&autoLogin=true&viewername={$nickname}&viewertoken={$val['assistantToken']}' >助教讲课</a> | ";//
            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 7]) . "'>回放观看</a>";

            if($val['is_playback']){
                $val['DOACTION'] .= ' | <a title="关闭回放" href="javascript:void(0)"  onclick="admin.doactionPlayback(' . $val['id'] . ',\'close\')">关闭回放</a>  ';
            } else if($val['invalidDate'] <= time() && $val['is_playback'] == 0){
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.doactionPlayback(".$val['id'].",\"release\")'>自动发布回放</a>";
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.addTreeCategory(".$val['id'].")'>手动发布回放</a>";
            }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] .= ' | <a title="此操作会彻底删除数据" href="javascript:void(0)"  onclick="admin.doaction(' . $val['id'] . ',\'DelLiveRoom\'' . ',7)">彻底关闭</a>  ';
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
