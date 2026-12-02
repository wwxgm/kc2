<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台第三方直播管理-微吼
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminWhLiveAction extends AdministratorAction
{

    protected $wh_config     = array();

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->wh_config     = model('Xdata')->get('live_AdminConfig:whConfig');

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
     * 第三方直播间-微吼
     */
    public function whLiveRoom()
    {
        $_REQUEST['tabHash'] = 'whLiveRoom';

        $live_id  = intval($_GET['id']);
        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("参数错误");
        }
        $this->pageTitle['whLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—直播间列表';

        //'teacherToken','assistantToken', 'studentClientToken',
        $this->pageKeyList = array('id', 'subject', 'uname', 'roomid', 'startDate', 'invalidDate', 'clientJoin', 'is_active', 'is_open', 'DOACTION');
        //搜索字段
        $this->searchKey = array('id', 'uname', 'subject', ['startDate', 'invalidDate'], 'clientJoin', 'is_active', 'is_del');

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "新建", 'onclick' => "admin.jump('Wh',{$live_id})");

        $this->opt['clientJoin'] = ['0' => '不限', '1' => '非公开', '2' => '公开'];
        $this->opt['is_active']  = ['0' => '不限', '1' => '否', '2' => '是'];
        $this->opt['is_del']     = ['0' => '不限', '1' => '否', '2' => '是'];

        // 数据的格式化
        $order               = 'id asc';
        $map['live_id']      = $live_id;
        $this->searchPostUrl = U('live/AdminLive/whLiveRoom', ['id' => $live_id]);

        $list = $this->_getWhLiveList('whLiveRoom', 20, $order, $map);

        $this->displayList($list);
    }

    /**
     * 新建直播间-微吼
     */
    public function addWhLiveRoom()
    {
        $live_id = $_GET['id'];

        if (isset($_POST)) {
            $startDate   = strtotime($_POST['startDate']);
            $invalidDate = strtotime($_POST['invalidDate']);

            if (empty($_POST['subject'])) {$this->error('直播课时名称不能为空');}
            if (strlen(t($_POST['subject'])) > 50) {$this->error('直播课时名称不能超过50个字符/25个汉字');}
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

            if (empty($_POST['uiMode'])) {$this->error('直播模版不能为空');}
            if (empty($_POST['description'])) {$this->error('直播课时信息不能为空');}

            $url      = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/create';
            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'teacher_id');
            $speaker  = M('zy_teacher')->where("id={$liveInfo['teacher_id']}")->field('id,name,info')->find();

            $query_data['subject']      = t($_POST['subject']);
            $query_data['start_time']   = strtotime(t($_POST['startDate']));
            $query_data['layout']       = intval($_POST['uiMode']);
            $query_data['type']         = intval($_POST['clientJoin']);
            $query_data['auto_record']  = 1;
            $query_data['use_global_k'] = 1;
            $query_data['introduction'] = t($_POST['description']);
            $query_data['host']         = t($speaker['name']);
            $query_data['auth_type']    = $find_data['auth_type']    = 2;
            $query_data['app_key']      = $find_data['app_key']      = t($this->wh_config['api_key']);
            $query_data['signed_at']    = $find_data['signed_at']    = time();
            $query_data['sign']         = createSignQueryString($query_data);

            $live_res = getDataByPostUrl($url, $query_data);

            if ($live_res->code == 200) {
                if (empty($live_res->data)) {$this->error('服务器创建失败');}

                $get_live_info_url       = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/fetch';
                $find_data['webinar_id'] = $live_res->data;
                $find_data['fields']     = "id,subject,introduction,layout,is_open";
                $find_data['sign']       = createSignQueryString($find_data);
                $live_info_res           = getDataByPostUrl($get_live_info_url, $find_data);
                unset($find_data['fields']);
                unset($find_data['sign']);
                $find_data['is_sec_auth'] = 0;
                $find_data['sign']        = createSignQueryString($find_data);
                $get_teacher_url          = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/start';
                $get_other_url            = $this->wh_config['api_url'] . '/api/vhallapi/v2/guest/url';
                $teacher_join_url         = getDataByPostUrl($get_teacher_url, $find_data);
                unset($find_data['sign']);
                $find_data['email'] = "eduline@eduline.net";
                $find_data['name']  = "Eduline";
                $find_data['type']  = "2";
                $find_data['sign']  = createSignQueryString($find_data);
                $assistant_join_url = getDataByPostUrl($get_other_url, $find_data);
                //以下注释的是特邀嘉宾的api  勿删
                //unset($find_data['type']);
                //unset($find_data['sign']);
                //$find_data['type']        = "1";
                //$find_data['sign']        = createSignQueryString($find_data);
                //$other_join_url          = getDataByPostUrl($get_other_url,$find_data);
                //dump($other_join_url);

                //查询服务器
                if ($live_info_res->code != 200 || $teacher_join_url->code != 200) {$this->error('服务器查询失败');}
                $live_info_res       = $live_info_res->data;
                $data['uid']         = $this->mid;
                $data['roomid']      = $live_res->data;
                $data['subject']     = $live_info_res->subject;
                $data['startDate']   = $startDate;
                $data['invalidDate'] = $invalidDate;
                $data['course_hour_price'] = t($_POST['course_hour_price']);
                $data['uiMode']      = $live_info_res->layout;
                $data['clientJoin']  = $live_info_res->is_open;
                //$data['webJoin']        = $live_info_res['foreignPublish'];
                //$data['teacherToken']   = $live_info_res['publisherPass'];
                //$data['assistantToken'] = $live_info_res['assistantPass'];
                //$data['studentClientToken'] = $live_info_res['playPass'];
                $data['description']      = $live_info_res->introduction;
                $data['teacherJoinUrl']   = $teacher_join_url->data;
                $data['assistantJoinUrl'] = $assistant_join_url->data;
                $data['studentJoinUrl']   = "{$this->wh_config['api_url']}/webinar/inituser/{$live_res->data}";
                $data['is_del']           = 0;
                $data['is_active']        = 1;
                $data['live_id']          = $live_id;
                $data['type']             = 5;

                $result = D('Live')->liveRoom->add($data);
                if (!$result) {$this->error('创建失败!');}
                $this->assign('jumpUrl', U('live/AdminLive/whLiveRoom', array('id' => $live_id)));
                $this->success('创建成功');
            } else {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'addWhLiveRoom';
            //$this->onsubmit = 'admin.addCcLiveRoom(this)';['maxAttendees'=>$liveInfo['maxmannums']]
            //            $this->onload[] = 'admin.checkLoadCC()';
            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type,maxmannums,teacher_id');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }
            $this->pageTitle['addWhLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—新建直播课时';

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate','course_hour_price', 'clientJoin', 'uiMode', 'description');
            $this->notEmpty    = array('subject', 'startDate', 'invalidDate', 'uiMode', 'webJoin', 'description');

            $this->opt['uiMode']     = array('1' => '模板一 视频直播+聊天互动', '2' => '模板二 文档直播+聊天互动', '3' => '模板三 文档+视频+聊天互动');
            $this->opt['clientJoin'] = array('1' => '是', '0' => '否');
            $this->savePostUrl       = U('live/AdminLive/addWhLiveRoom', ['id' => $live_id]);
            $this->displayConfig(['maxAttendees' => $liveInfo['maxmannums']]);
        }
    }

    /**
     * 编辑直播间-微吼
     */
    public function editWhLiveRoom()
    {
        $live_id = intval($_GET['live_id']);

        if (isset($_POST)) {
            $startDate   = strtotime($_POST['startDate']);
            $invalidDate = strtotime($_POST['invalidDate']);

            if (empty($_POST['subject'])) {$this->error('直播课时名称不能为空');}
            if (strlen(t($_POST['subject'])) > 50) {$this->error('直播课时名称不能超过50个字符/25个汉字');}
            if (empty($startDate)) {$this->error('开始时间不能为空');}
            if (empty($invalidDate)) {$this->error('结束时间不能为空');}
            if ($invalidDate < $startDate) {$this->error('结束时间不能小于开始时间');}
            if (empty($_POST['uiMode'])) {$this->error('直播模版不能为空');}
            if (empty($_POST['description'])) {$this->error('直播课时信息不能为空');}

            $roomid   = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->getField('roomid');
            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'teacher_id');
            $speaker  = M('zy_teacher')->where("id={$liveInfo['teacher_id']}")->field('id,name,info')->find();

            $url = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/update';

            $up_data['webinar_id']   = $find_data['webinar_id']   = $roomid;
            $up_data['subject']      = t($_POST['subject']);
            $up_data['start_time']   = strtotime(t($_POST['startDate']));
            $up_data['layout']       = intval($_POST['uiMode']);
            $up_data['is_open']      = intval($_POST['clientJoin']);
            $up_data['introduction'] = t($_POST['description']);
            $up_data['host']         = t($speaker['name']);
            $up_data['use_global_k'] = 1;
            $up_data['auth_type']    = $find_data['auth_type']    = 2;
            $up_data['app_key']      = $find_data['app_key']      = t($this->wh_config['api_key']);
            $up_data['signed_at']    = $find_data['signed_at']    = time();
            $up_data['sign']         = createSignQueryString($up_data);

            $up_res = getDataByPostUrl($url, $up_data);

            if ($up_res->code == 200) {
                //查询服务器
                $get_live_info_url   = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/fetch';
                $find_data['fields'] = "id,subject,introduction,layout,is_open";
                $find_data['sign']   = createSignQueryString($find_data);
                $live_info_res       = getDataByPostUrl($get_live_info_url, $find_data);

                if ($live_info_res->code != 200) {$this->error('服务器查询失败');}

                $live_info_res              = $live_info_res->data;
                $data['id']                 = intval($_GET['id']);
                $data['uid']                = $this->mid;
                $data['subject']            = $live_info_res->subject;
                $data['startDate']          = $startDate;
                $data['invalidDate']        = $invalidDate;
                $data['course_hour_price']  = t($_POST['course_hour_price']);
                $data['uiMode']             = $live_info_res->layout;
                $data['clientJoin']         = $live_info_res->is_open;
                //$data['webJoin']        = $live_info_res['foreignPublish'];
                //$data['teacherToken']   = $live_info_res['publisherPass'];
                //$data['assistantToken'] = $live_info_res['assistantPass'];
                //$data['studentClientToken'] = $live_info_res['playPass'];
                $data['description'] = $live_info_res->introduction;

                $result = D('Live')->liveRoom->save($data);

                if (!$result) {$this->error('编辑失败!');}
                $this->assign('jumpUrl', U('live/AdminLive/whLiveRoom', array('id' => intval($_GET['live_id']))));
                $this->success('编辑成功');
            } else {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'editWhLiveRoom';
            //$this->onsubmit = 'admin.addWhLiveRoom(this)';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }
            // 数据的格式化
            $live_room_data = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->find();

            $this->pageTitle['editWhLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—修改直播课时:' . $live_room_data['subject'];

            $live_room_data['startDate']   = date('Y-m-d H:i:s', $live_room_data["startDate"]);
            $live_room_data['invalidDate'] = date('Y-m-d H:i:s', $live_room_data["invalidDate"]);

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate', 'course_hour_price','clientJoin', 'uiMode', 'description');
            $this->notEmpty    = array('subject', 'startDate', 'invalidDate', 'clientJoin', 'uiMode', 'webJoin', 'description');

            $this->opt['uiMode']     = array('1' => '模板一 视频直播+聊天互动', '2' => '模板二 文档直播+聊天互动', '3' => '模板三 文档+视频+聊天互动');
            $this->opt['clientJoin'] = array('1' => '是', '0' => '否');

            $this->savePostUrl = U('live/AdminLive/editWhLiveRoom', ['id' => $_GET['id'], 'live_id' => $live_id]);
            $this->displayConfig($live_room_data);
        }
    }

    /**
     * 解析微吼直播间列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getWhLiveList($type, $limit, $order, $map)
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

        $list = D('Live')->getWhLiveInfo($order, $map, $limit);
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

            $val['uname']      = getUserSpace($val['uid'], null, '_blank');
            $val['clientJoin'] = $val['clientJoin'] ? '<p style="color: green;">公开</p>' : '<p style="color: red;">非公开</p>';
           // $val['webJoin']         = $val['webJoin'] ? '<p style="color: green;">开启</p>' : '<p style="color: red;">关闭</p>';

            $val['DOACTION'] = '<a href="' . U('live/AdminLive/editWhLiveRoom', array('tabHash' => 'editWhLiveRoom', 'id' => $val['id'], 'live_id' => intval($_GET['id']))) . '">编辑</a> | ';
            if ($val['is_del'] == 0) {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLiveRoom\'' . ',5)">禁用</a> | ';
            } else {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLiveRoom\'' . ',5)">启用</a> | ';
            }

            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/AdminLive/whKey', ['roomid' => $val['roomid']]) . "' >学生观看</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}' >老师讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['assistantJoinUrl']}' >助教讲课</a> | "; //
            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 5]) . "'>回放观看</a>";

            if($val['is_playback']){
                $val['DOACTION'] .= ' | <a title="关闭回放" href="javascript:void(0)"  onclick="admin.doactionPlayback(' . $val['id'] . ',\'close\')">关闭回放</a>  ';
            } else if($val['invalidDate'] <= time() && $val['is_playback'] == 0){
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.doactionPlayback(".$val['id'].",\"release\")'>自动发布回放</a>";
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.addTreeCategory(".$val['id'].")'>手动发布回放</a>";
            }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] .= ' | <a title="此操作会彻底删除数据" href="javascript:void(0)"  onclick="admin.doaction(' . $val['id'] . ',\'DelLiveRoom\'' . ',5)">彻底关闭</a>  ';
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
