<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台第三方直播管理-展视互动
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminZshdWebcastLiveAction extends AdministratorAction
{

    protected $zshd_config = array();

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->zshd_config = model('Xdata')->get('live_AdminConfig:zshdWebcastConfig');
        if ($this->zshd_config['api_url'] && substr($this->zshd_config['api_url'], -1, 1) != '/') {
            $this->zshd_config['api_url'] = $this->zshd_config['api_url'] . '/';
        }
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
    public function liveRoom()
    {
        $_REQUEST['tabHash'] = 'liveRoom';

        $live_id  = intval($_GET['id']);
        $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type');
        if (!$liveInfo) {
            $this->error("参数错误");
        }
        $this->pageTitle['liveRoom'] = $liveInfo['video_title'] . ' 直播课堂—直播间列表';

        $this->pageKeyList = array('id', 'subject', 'uname', 'teacherToken', 'assistantToken',
            'studentToken', 'maxAttendees', 'startDate', 'invalidDate', 'clientJoin', 'webJoin', 'is_active',
            'is_open', 'DOACTION');
        //搜索字段
        $this->searchKey = array('id', 'uname', 'subject', ['startDate', 'startDate1'], 'is_active', 'is_del');

        $this->pageButton[]     = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[]     = array('title' => "新建", 'onclick' => "admin.jump('ZshdWebcast',{$live_id})");
        $this->opt['is_active'] = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_del']    = array('0' => '不限', '1' => '否', '2' => '是');

        // 数据的格式化
        $order          = 'id asc';
        $map['live_id'] = $live_id;

        $this->searchPostUrl = U('live/AdminLive/zshdWebcastLiveRoom', ['id' => $live_id]);

        $list = $this->_getLiveList('liveRoom', 20, $order, $map);

        $this->displayList($list);
    }

    /*
     * 新建直播间-展视互动
     */
    public function addLiveRoom()
    {
        $live_id = intval($_GET['id']);
        if ($_POST) {
            $data        = $_POST;
            $startDate   = strtotime($data['startDate']);
            $invalidDate = strtotime($data['invalidDate']);

            $map['subject'] = trim(t($data['subject']));
            $map['type']    = 9;
            $field          = 'subject';
            $liveSubject    = D('Live')->getZshdLiveRoomInfo($map, $field);

            if (empty($data['subject'])) {
                $this->error('直播课时名称不能为空');
            }
            if ($data['subject'] == $liveSubject['subject']) {
                $this->error('已有此直播课时名称,请勿重复添加');
            }

            if (empty($data['description'])) {
                $this->error('直播课时描述不能为空');
            }

            // 时间检测
            if (empty($startDate)) {
                $this->error('开始时间不能为空');
            } elseif ($startDate < time()) {
                $this->error('开始时间必须大于当前时间');
            } elseif (empty($invalidDate)) {
                $this->error('结束时间不能为空');
            } elseif ($invalidDate < $startDate) {
                $this->error('结束时间不能小于开始时间');
            }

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

            // 口令检测
            if (empty($data['organizerToken'])) {
                $this->error('老师口令不能为空');
            } elseif (!is_numeric($data['organizerToken'])) {
                $this->error('老师口令必须为数字');
            } elseif (strlen($data['organizerToken']) < 6 || strlen($data['organizerToken']) > 15) {
                $this->error('老师口令只能为6-15位数字');
            } elseif (empty($data['panelistToken'])) {
                $this->error('助教口令不能为空');
            } elseif (!is_numeric($data['panelistToken'])) {
                $this->error('助教口令必须为数字');
            } elseif (strlen($data['panelistToken']) < 6 || strlen($data['panelistToken']) > 15) {
                $this->error('助教口令只能为6-15位数字');
            } elseif (empty($data['attendeeToken'])) {
                $this->error('观众口令不能为空');
            } elseif (!is_numeric($data['attendeeToken'])) {
                $this->error('观众口令必须为数字');
            } elseif (strlen($data['attendeeToken']) < 6 || strlen($data['attendeeToken']) > 15) {
                $this->error('观众口令只能为6-15位数字');
            }

            $tokens = [
                'organizerToken' => $data['organizerToken'],
                'panelistToken'  => $data['panelistToken'],
                'attendeeToken'  => $data['attendeeToken'],
            ];

            if (count($tokens) != count(array_unique($tokens))) {
                $this->error('口令必须互不相同');
            }

            $maxmannums = M('zy_video')->where('id =' . $live_id)->getField('maxmannums');
            if (t($data['maxAttendees']) > $maxmannums) {
                $this->error('超过直播人数上限');
            }

            $speaker = M('zy_teacher')->where("id=" . D('Live')->where(['id' => $live_id])->getField('teacher_id'))->field('id,name,info')->find();
            try {
                $client      = new Client(['base_uri' => $this->zshd_config['api_url']]);
                $post_params = array_merge($tokens, [
                    'subject'      => $data['subject'],
                    'startTime'    => $startDate * 1000,
                    'maxAttendees' => $data['maxAttendees'],
                    'speakerInfo'  => mStr(t($speaker['info']), 20),
                    'description'  => t($data['description']),
                    'plan'         => t($data['plan']),
                    'endTime'      => $invalidDate * 1000,
                    'switchClient' => 'true',
                    'realtime'     => $data['realtime'] == '0' ? 'false' : 'true',
                    'telconf'      => $data['telconf'],
                    'clientType'   => $data['clientType'],
                    'sec'          => 'true',
                    'loginName'    => $this->zshd_config['api_key'],
                    'password'     => md5($this->zshd_config['api_pwd']), //
                ]);
                $result  = $client->post('created', ['form_params' => $post_params]);
                $result  = $result->getBody()->getContents();
                $addLive = @json_decode($result, true);
                if (!$addLive || !isset($addLive['code']) || $addLive['code'] != 0) {
                    $this->error('第三方直播创建失败');
                }
                //查询直播课堂信息
                $get_params = [
                    'webcastId' => $addLive['id'],
                    'sec'       => 'true',
                    'loginName' => $this->zshd_config['api_key'],
                    'password'  => md5($this->zshd_config['api_pwd']),
                ];
                $client = new Client(['base_uri' => $this->zshd_config['api_url']]);
                $result = $client->post('setting/info', ['form_params' => $get_params]);
                $result = $result->getBody()->getContents();
                $live   = @json_decode($result, true);
                if (empty($live["number"])) {
                    $this->error('服务器查询失败');
                }

                $newLive = [
                    'uid'                => $this->mid,
                    'number'             => $live['number'],
                    'subject'            => $live['subject'],
                    'startDate'          => $startDate,
                    'invalidDate'        => $invalidDate,
                    'course_hour_price'  => t($data['course_hour_price']),
                    'teacherToken'       => $live['organizerToken'],
                    'teacherJoinUrl'     => $live['panelistJoinUrl'],
                    'assistantToken'     => $live['panelistToken'],
                    'assistantJoinUrl'   => $live['panelistJoinUrl'],
                    'studentToken'       => $live['attendeeToken'],
                    'studentClientToken' => $live['attendeeToken'],
                    'studentJoinUrl'     => $live['attendeeJoinUrl'],
                    'scheduleInfo'       => $live['plan'],
                    'scene'              => '',
                    'roomid'             => $live['id'],
                    'type'               => 9,
                    'is_active'          => 1,
                    'live_id'            => $live_id,
                    'maxAttendees'       => t($data['maxAttendees']),
                    'description'        => t($data['description']),
                    'clientJoin'         => 1,
                    'webJoin'            => 1,
                    'ext_data'           => serialize([
                        'realtime'   => $data['realtime'],
                        'telconf'    => $data['telconf'],
                        'clientType' => $data['clientType'],
                        'skin'       => $data['skin'],
                    ]),
                ];

                $result = D('Live')->liveRoom->add($newLive);
                if (!$result) {
                    $this->error('创建失败!');
                }
                $this->assign('jumpUrl', U('live/AdminLive/zshdWebcastLiveRoom', array('id' => $live_id)));
                $this->success('创建成功');
            } catch (\Exception $e) {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'addZshdLiveRoom';

            $liveInfo = D('Live')->findLiveInfo(array('id' => $live_id), 'id,video_title,live_type,maxmannums');
            if (!$liveInfo) {
                $this->error("直播课堂未通过审核或已下架");
            }
            $this->pageTitle['addZshdLiveRoom'] = $liveInfo['video_title'] . ' 直播课堂—新建直播课时';

            $this->pageKeyList = array('subject', 'startDate', 'invalidDate', 'course_hour_price', 'maxAttendees', 'plan', 'description', 'organizerToken', 'panelistToken', 'attendeeToken', 'realtime', 'telconf', 'clientType');
            $this->notEmpty    = array('subject', 'startDate', 'invalidDate', 'maxAttendees', 'description', 'organizerToken', 'panelistToken', 'attendeeToken');

            $this->opt['telconf']    = ['0' => '不开启', '1' => '仅开启外呼邀请', '2' => '开启外呼邀请，同时接受电话呼入'];
            $this->opt['clientType'] = ['0' => '标准版', '1' => '轻量版'];
            $this->opt['realtime']   = [0 => '否', 1 => '是'];

            $this->savePostUrl = U('live/AdminZshdWebcastLive/addLiveRoom', ['id' => $live_id]);
            // 生成默认值
            $data                   = ['maxAttendees' => $liveInfo['maxmannums']];
            $data['organizerToken'] = $this->getRandToken(mt_rand(6, 8));
            $data['panelistToken']  = $this->getRandToken(mt_rand(6, 8));
            $data['attendeeToken']  = $this->getRandToken(mt_rand(6, 8));
            $this->displayConfig($data);
        }
    }

    private function getRandToken($length)
    {
        return mt_rand(pow(10, ($length - 1)), pow(10, $length) - 1);
    }

    /**
     *编辑直播课时-展视互动
     */
    public function editLiveRoom()
    {
        $live_id = $_GET['live_id'];

        if (isset($_POST)) {

            $data        = $_POST;
            $startDate   = strtotime($data['startDate']);
            $invalidDate = strtotime($data['invalidDate']);

            $map['subject'] = trim(t($data['subject']));
            $map['type']    = 9;
            $map['id']      = ['neq', $_GET['id']];
            $field          = 'subject';
            $liveSubject    = D('Live')->getZshdLiveRoomInfo($map, $field);

            if (empty($data['subject'])) {
                $this->error('直播课时名称不能为空');
            }
            if ($liveSubject && $data['subject'] == $liveSubject['subject']) {
                $this->error('已有此直播课时名称,请勿重复添加');
            }

            if (empty($data['description'])) {
                $this->error('直播课时描述不能为空');
            }

            // 时间检测
            if (empty($startDate)) {
                $this->error('开始时间不能为空');
            } elseif ($startDate < time()) {
                $this->error('开始时间必须大于当前时间');
            } elseif (empty($invalidDate)) {
                $this->error('结束时间不能为空');
            } elseif ($invalidDate < $startDate) {
                $this->error('结束时间不能小于开始时间');
            }

            $live_time = D('Live')->liveRoom->where(['live_id' => $live_id, 'id' => array('neq', $_GET['id'])])->order('startDate asc')->field('startDate,invalidDate')->select();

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

            // 口令检测
            if (empty($data['organizerToken'])) {
                $this->error('老师口令不能为空');
            }
            if (!is_numeric($data['organizerToken'])) {
                $this->error('老师口令必须为数字');
            }
            if (strlen($data['organizerToken']) < 6 || strlen($data['organizerToken']) > 15) {
                $this->error('老师口令只能为6-15位数字');
            }
            if (empty($data['panelistToken'])) {
                $this->error('助教口令不能为空');
            }
            if (!is_numeric($data['panelistToken'])) {
                $this->error('助教口令必须为数字');
            }
            if (strlen($data['panelistToken']) < 6 || strlen($data['panelistToken']) > 15) {
                $this->error('助教口令只能为6-15位数字');
            }
            if (empty($data['attendeeToken'])) {
                $this->error('观众口令不能为空');
            }
            if (!is_numeric($data['attendeeToken'])) {
                $this->error('观众口令必须为数字');
            }
            if (strlen($data['attendeeToken']) < 6 || strlen($data['attendeeToken']) > 15) {
                $this->error('观众口令只能为6-15位数字');
            }

            $tokens = [
                'organizerToken' => $data['organizerToken'],
                'panelistToken'  => $data['panelistToken'],
                'attendeeToken'  => $data['attendeeToken'],
            ];

            if (count($tokens) != count(array_unique($tokens))) {
                $this->error('口令必须互不相同');
            }

            $maxmannums = M('zy_video')->where('id =' . $live_id)->getField('maxmannums');
            if (t($data['maxAttendees']) > $maxmannums) {
                $this->error('超过直播人数上限');
            }

            $speaker = M('zy_teacher')->where("id=" . D('Live')->where(['id' => $live_id])->getField('teacher_id'))->field('id,name,info')->find();
            try {
                $client      = new Client(['base_uri' => $this->zshd_config['api_url']]);
                $post_params = array_merge($tokens, [
                    'id'           => $data['roomid'],
                    'subject'      => $data['subject'],
                    'startTime'    => $startDate * 1000,
                    'maxAttendees' => $data['maxAttendees'],
                    'speakerInfo'  => mStr(t($speaker['info']), 20),
                    'description'  => t($data['description']),
                    'plan'         => t($data['plan']),
                    'endTime'      => $invalidDate * 1000,
                    'switchClient' => 'true',
                    'realtime'     => $data['realtime'] == '0' ? 'false' : 'true',
                    'telconf'      => $data['telconf'],
                    'clientType'   => $data['clientType'],
                    'skin'         => t($data['skin']),
                    'sec'          => 'true',
                    'loginName'    => $this->zshd_config['api_key'],
                    'password'     => md5($this->zshd_config['api_pwd']),
                ]);
                $result = $client->post('update', ['form_params' => $post_params]);
                $result = $result->getBody()->getContents();
                $res    = @json_decode($result, true);
                if (!$res || !isset($res['code']) || $res['code'] != 0) {
                    $this->error('第三方直播修改失败');
                }
                //查询直播课堂信息
                $get_params = [
                    'webcastId' => $data['roomid'],
                    'sec'       => 'true',
                    'loginName' => $this->zshd_config['api_key'],
                    'password'  => md5($this->zshd_config['api_pwd']),
                ];
                $result = $client->post('setting/info', ['form_params' => $get_params]);
                $result = $result->getBody()->getContents();
                $live   = @json_decode($result, true);
                if (empty($live["number"])) {
                    $this->error('服务器查询失败');
                }

                $newLive = [
                    'subject'            => $live['subject'],
                    'startDate'          => $startDate,
                    'invalidDate'        => $invalidDate,
                    'course_hour_price'  => t($data['course_hour_price']),
                    'teacherToken'       => $live['organizerToken'],
                    'teacherJoinUrl'     => $live['organizerJoinUrl'],
                    'assistantToken'     => $live['panelistToken'],
                    'assistantJoinUrl'   => $live['panelistJoinUrl'],
                    'studentToken'       => $live['attendeeToken'],
                    'studentClientToken' => $live['attendeeToken'],
                    'studentJoinUrl'     => $live['attendeeJoinUrl'],
                    'scheduleInfo'       => $live['plan'],
                    'scene'              => '',
                    'maxAttendees'       => t($data['maxAttendees']),
                    'description'        => t($data['description']),
                    'ext_data'           => serialize([
                        'realtime'   => $data['realtime'],
                        'telconf'    => $data['telconf'],
                        'clientType' => $data['clientType'],
                        'skin'       => $data['skin'],
                    ]),
                ];

                $map = ['roomid' => t($data['roomid']), 'type' => 9];

                $result = D('Live')->updateZshdLiveInfo($map, $newLive);
                if (!$result) {
                    $this->error('修改失败');
                }
                $this->assign('jumpUrl', U('live/AdminLive/zshdWebcastLiveRoom', array('id' => intval($_GET['live_id']))));
                $this->success('修改成功');
            } catch (\Exception $e) {
                $this->error('服务器出错啦');
            }
        } else {
            $_REQUEST['tabHash'] = 'editZshdWebcastLiveRoom';

            // 数据的格式化
            $data                                       = D('Live')->liveRoom->where('id=' . intval($_GET['id']))->find();
            $live_info                                  = D('Live')->findLiveInfo(array('id' => $data['live_id']));
            $this->pageTitle['editZshdWebcastLiveRoom'] = $live_info['video_title'] . ' 直播课堂—修改直播课时:' . $data['subject'];

            $data['startDate']   = date('Y-m-d H:i:s', $data["startDate"]);
            $data['invalidDate'] = date('Y-m-d H:i:s', $data["invalidDate"]);
            $this->pageKeyList   = array('roomid', 'subject', 'startDate', 'invalidDate', 'course_hour_price', 'maxAttendees', 'plan', 'description', 'organizerToken', 'panelistToken', 'attendeeToken', 'realtime', 'telconf', 'clientType', 'skin');
            $this->notEmpty      = array('roomid', 'subject', 'startDate', 'invalidDate', 'maxAttendees', 'description', 'organizerToken', 'panelistToken', 'attendeeToken');

            $this->opt['telconf']    = ['0' => '不开启', '1' => '仅开启外呼邀请', '2' => '开启外呼邀请，同时接受电话呼入'];
            $this->opt['clientType'] = ['0' => '标准版', '1' => '轻量版'];
            $this->opt['realtime']   = [0 => '否', 1 => '是'];
            $this->opt['skin']       = ['default' => '默认', 'gray' => '灰色', 'blue' => '蓝色', 'green' => '绿色'];
            $this->savePostUrl       = U('live/AdminLive/editZshdWebcastLiveRoom', ['id' => $_GET['id'], 'live_id' => $live_id]);

            // 重置值
            $data['organizerToken'] = $data['teacherToken'];
            $data['panelistToken']  = $data['assistantToken'];
            $data['attendeeToken']  = $data['studentToken'];
            $data['plan']           = $data['scheduleInfo'];
            // 扩展字段
            $ext_data = $data['ext_data'] ? @unserialize($data['ext_data']) : [];
            unset($data['ext_data']);
            $data = array_merge($data, $ext_data);
            $this->displayConfig($data);
        }
    }

    /**
     * 解析展视互动直播间列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getLiveList($type, $limit, $order, $map)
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
        $map['type'] = 9;
        $liveInfo    = D('Live')->getZshdLiveInfo($order, $limit, $map);

        $nickname     = M('user')->where("uid={$this->mid}")->getField('uname');
        $teacher_info = M('zy_teacher')->where('id =' . M('Live')->where(['id' => $map['live_id']])->getField('teacher_id'))->field('id,name')->find();

        foreach ($liveInfo['data'] as $key => &$val) {
            $val['subject'] = mb_substr($val['subject'], 0, 7, 'utf-8') . "...";
            $val['uname']   = getUserSpace($val['uid'], null, '_blank');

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
            $val['DOACTION'] .= '<a href="' . U('live/AdminLive/editZshdWebcastLiveRoom', array('id' => $val["id"], 'live_id' => intval($_GET['id']))) . '">编辑</a> | ';
            if ($val['is_del'] == 0) {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLiveRoom\'' . ',9)">禁用</a> | ';
            } else {
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLiveRoom\'' . ',9)">启用</a> | ';
            }

            $val['DOACTION'] .= "<a target='_blank' href='{$val['studentJoinUrl']}?nickName=" . urlencode($nickname) . "&token={$val['studentToken']}'>学生观看</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}?nickName=" . urlencode($teacher_info['name']) . "&token={$val['teacherToken']}'>老师讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='{$val['teacherJoinUrl']}?nickName=" . urlencode($nickname) . "&token={$val['assistantToken']}'>助教讲课</a> | ";
            $val['DOACTION'] .= "<a target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 9]) . "'>回放观看</a>";
            if($val['is_playback']){
                $val['DOACTION'] .= ' | <a title="关闭回放" href="javascript:void(0)"  onclick="admin.doactionPlayback(' . $val['id'] . ',\'close\')">关闭回放</a>  ';
            } else if($val['invalidDate'] <= time() && $val['is_playback'] == 0){
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.doactionPlayback(".$val['id'].",\"release\")'>自动发布回放</a>";
                $val['DOACTION'] .= " | <a href='javascript:void(0)'onclick='admin.addTreeCategory(".$val['id'].")'>手动发布回放</a>";
            }
            if ($val['is_del'] == 1) {
                $val['DOACTION'] .= ' | <a title="此操作会彻底删除数据" href="javascript:void(0)"  onclick="admin.doaction(' . $val['id'] . ',\'DelLiveRoom\'' . ',9)">彻底关闭</a>  ';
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

    public function test()
    {
        $client      = new Client(['base_uri' => $this->zshd_config['api_url']]);
        $post_params = [
            'webcastId' => 'e237c0b5bb8841d59347a772bd800426',
            'sec'       => 'true',
            'loginName' => $this->zshd_config['api_key'],
            'password'  => md5($this->zshd_config['api_pwd']),
        ];
        $result = $client->post('record/info', ['form_params' => $post_params]);
        $result = $result->getBody()->getContents();
        echo $result;exit;
    }

}
