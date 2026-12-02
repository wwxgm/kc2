<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台，系统配置控制器
 * @author liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.O
 */
class HomeAction extends AdministratorAction
{
    /**
     * 初始化，页面标题，用于双语
     */
    public function _initialize()
    {
        $this->pageTitle['logs']          = "管理日志";
        $this->pageTitle['logsArchive']   = "日志归档";
        $this->pageTitle['schedule']      = "计划任务";
        $this->pageTitle['newschedule']   = "计划任务";
        $this->pageTitle['systemdata']    = "数据字典";
        $this->pageTitle['message']       = "系统消息";
        $this->pageTitle['invatecount']   = "邀请统计";
        $this->pageTitle['invateTop']     = "邀请排行";
        $this->pageTitle['tag']           = "标签管理";
        $this->pageTitle['addTag']        = "标签管理";
        $this->pageTitle['feedbackType']  = "意见反馈分类";
        $this->pageTitle['cacheConfig']   = '缓存配置';
        $this->pageTitle['studentActive'] = '学员活跃统计';
        $this->pageTitle['vipOrder']      = '订单收益统计';
        $this->pageTitle['usersOrder']    = '注册下单统计';

        $_GET = array_map('t', $_GET);
        //$_POST = array_map('t',$_POST);
        parent::_initialize();
    }

    /**
     * 系统信息 - 基本信息
     */
    public function statistics()
    {
        //默认加载统计
        model('Online')->dostatus();

        $statistics = array();

        /**
         * 重要: 为了防止与应用别名重名，“服务器信息”、“用户信息”、“开发团队”作为key前面有空格
         */

        // 服务器信息
        //$site_version = model('Xdata')->get('siteopt:site_system_version');
        $serverInfo['核心版本']                = "{$this->site['site_keyword']} " . C('VERSION');
        $serverInfo['服务器系统及PHP版本'] = PHP_OS . ' / PHP v' . PHP_VERSION;
        $serverInfo['服务器软件']             = $_SERVER['SERVER_SOFTWARE'];
        $serverInfo['最大上传许可']          = (@ini_get('file_uploads')) ? ini_get('upload_max_filesize') : '<font color="red">no</font>';

        // 数据库信息
        $mysqlinfo                 = D('')->query("SELECT VERSION() AS version");
        $serverInfo['MySQL版本'] = $mysqlinfo[0]['version'];

        $t = D('')->query("SHOW TABLE STATUS LIKE '" . C('DB_PREFIX') . "%'");
        foreach ($t as $k) {
            $dbsize += $k['Data_length'] + $k['Index_length'];
        }

        $umap['is_del']         = 0;
        $userInfo['totalUser']  = model('User')->where($umap)->count(); // 用户总数
        $aumap['ctime']         = array('GT', time() - 24 * 3600 * 30); // 1个月内登录过的用户
        $userInfo['activeUser'] = D('login_record')->where($aumap)->group('uid')->count();

        // $ymap['day']               = date('Y-m-d', strtotime("-1 day"));
        // $d                         = D('online_stats')->where($ymap)->find();
        // $userInfo['yesterdayUser'] = $d['most_online'];

        $onmap['uid']           = array('GT', 0);
        $onmap['activeTime']    = array('GT', time() - 1800);
        $userInfo['onlineUser'] = D()->table(C('DB_PREFIX') . 'online')->where($onmap)->group('uid')->count();
        $onmap['uid']           = 0;
        $userInfo['onlineUser'] += D()->table(C('DB_PREFIX') . 'online')->where($onmap)->group('uid')->count(); // 加上游客

        // $ymap['day']         = array('GT', date('Y-m-d', strtotime("-7 day")));
        // $d                   = D('online_stats')->where($ymap)->field('max(most_online) AS most_online')->find();
        // $userInfo['weekAvg'] = $d['most_online'];

        $builder_course           = D('ZyOrderCourse', 'course');
        $builder_live             = D('ZyOrderCourse', 'course')->order_live;
        $builder_line_course      = D('ZyOrderCourse', 'course')->order_line_course;
        $builder_album            = D('ZyOrderCourse', 'course')->order_album;
        $order_map = ['pay_status'=>['in','3,7']];
        if(OPEN_SCHOOL && $this->school_id){
            $order_map['mhm_id'] = $this->school_id;
        }

        $counts = [
            'video_order_count' => $builder_course->where($order_map)->count(),
            'live_order_count' => $builder_live->where($order_map)->count(),
            'lineclass_order_count' => $builder_line_course->where($order_map)->count(),
            'album_order_count' => $builder_album->where($order_map)->count(),
            'video_order_price' => $builder_course->where($order_map)->sum('price'),
            'live_order_price' => $builder_live->where($order_map)->sum('price'),
            'lineclass_order_price' => $builder_line_course->where($order_map)->sum('price'),
            'album_order_price' => $builder_album->where($order_map)->sum('price')
        ];

        if (OPEN_SCHOOL) {
            // 商城商品有效订单
           $counts['goods_order_count'] = M('goods_order')->where(['pay_status' => ['in','3,7']])->count();
           $counts['goods_order_price'] =  M('goods_order')->where(['pay_status'=>['in','3,7']])->sum('pay_price');
        }
        $this->assign('userInfo', $userInfo);

        $ymap['day'] = array('GT', date('Y-m-d', strtotime("-7 day")));
        $d           = D('online_stats')->where($ymap)->getHashList('day', '*');

        $visitCount              = array();
        $today                   = date('Y-m-d');
        $yesterday               = date('Y-m-d', strtotime('-1 day'));
        $visitCount['today']     = array('pv' => $d[$today]['total_pageviews'], 'pu' => $d[$today]['total_users'], 'guest' => $d[$today]['total_guests']);
        $visitCount['yesterday'] = array('pv' => $d[$yesterday]['total_pageviews'], 'pu' => $d[$yesterday]['total_users'], 'guest' => $d[$yesterday]['total_guests']);

        $apv = 0;
        $apu = 0;
        $agu = 0;

        foreach ($d as $v) {
            $apv += $v['total_pageviews'];
            $apu += $v['total_users'];
            $agu += $v['total_guests'];
        }

        $visitCount['weekAvg'] = array('pv' => ceil($apv / count($d)), 'pu' => ceil($apu / count($d)), 'guest' => ceil($agu / count($d)));
        $this->assign('visitCount', $visitCount);

        $serverInfo['数据库大小'] = byte_format($dbsize);
        $statistics['服务器信息'] = $serverInfo;
        unset($serverInfo);

        // 开发团队
        //$statistics['开发团队'] = array(
        //    '版权所有' => '<a href="http://www.seition.com" target="_blank">成都赛新科技有限公司</a>',
        //);

        $this->assign('statistics', $statistics);
        $this->assign('counts',$counts);
        $this->display();
    }

    /**
     * 系统信息 - 管理日志 - 日志列表
     */
    public function logs()
    {
        $this->pageTitle['logs'] = '列表';
        // 列表key值 DOACTION表示操作
        if ($this->mid == 1) {
            $this->pageKeyList = array('id', 'uid', 'uname', 'app_name', 'ip', 'data', 'ctime', 'isAdmin', 'type_info');
        } else {
            $this->pageKeyList = array('id', 'uid', 'uname', 'app_name', 'ip', 'data', 'ctime', 'isAdmin', 'type_info');
        }

        // 搜索key值
        $this->searchKey = array('uname', 'app_name', array('ctime', 'ctime1'), 'isAdmin', 'keyword');
        // 针对搜索的特殊选项
        $this->opt['isAdmin']  = array('0' => "用户日志", '1' => "管理日志");
        $this->opt['app_name'] = array('0' => "全部", 'admin' => "后台"); //TODO 从目录读取 或者应用表里读取
        // Tab选项
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'list', 'url' => U('admin/Home/logs'));
        $this->pageTab[] = array('title' => '归档', 'tabHash' => 'down', 'url' => U('admin/Home/logsArchive'));
        // 指定查询的表尾
        $table = isset($_REQUEST['table']) ? t($_REQUEST['table']) : '';
        // 列表分页栏按钮
        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        //$this->pageButton[] = array('title'=>'删除选中项','onclick'=>"admin.delselectLog('{$table}')");
        // 数据的格式化 与pageKeyList保持一致

        $listData = $this->_getLogsData($table);

        $this->displayList($listData);
    }

    /**
     * 系统信息 - 管理日志 - 日志归档
     */
    public function logsArchive()
    {
        $this->pageTitle['logsArchive'] = '归档';
        // 列表key值 DOACTION表示操作
        $this->pageKeyList = array('Name', 'Engine', 'Version', 'Rows', 'Data_length', 'Data_free', 'Create_time', 'Update_time', 'Collation', 'DOACTION');
        // Tab选项
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'list', 'url' => U('admin/Home/logs'));
        $this->pageTab[] = array('title' => '归档', 'tabHash' => 'down', 'url' => U('admin/Home/logsArchive'));
        // 列表分页栏按钮
        $this->pageButton[] = array('title' => "清除6个月前日志", 'onclick' => "admin.cleanLogs(6)");
        $this->pageButton[] = array('title' => "清除12个月前日志", 'onclick' => "admin.cleanLogs(12)");
        $this->pageButton[] = array('title' => "重建归档表", 'onclick' => "admin.logsArchive()");

        $data['data'] = D('')->query("SHOW TABLE STATUS LIKE '" . C('DB_PREFIX') . "x_logs%'");

        foreach ($data['data'] as &$v) {
            foreach ($v as $vk => $vv) {
                $vk == 'Data_length' && $v[$vk] = byte_format($vv);
            }
            $date             = ltrim(str_replace(C('DB_PREFIX') . 'x_logs', '', $v['Name']), '_');
            $upTime           = D('')->query('SELECT max( ctime ) AS Update_time FROM `' . $v['Name'] . '`');
            $v['Update_time'] = !empty($upTime[0]['Update_time']) ? date('Y-m-d H:i:s', $upTime[0]['Update_time']) : $v['Create_time'];
            $v['DOACTION']    = '<a href="' . U('admin/Home/logs', array('table' => $date)) . '">查看</a>';
        }
        unset($v);
        $this->allSelected = false;
        $this->displayList($data);
    }

    /**
     * 获取日志的分组情况
     */
    public function _getLogGroup()
    {
        $app  = $_POST['app_name'];
        $data = model('Logs')->getMenuList($app);
        $this->assign('list', $data['_group']);
        $this->assign('def', $_POST['def']);
        $this->display();
    }

    /**
     * 清除日志操作
     */
    public function _cleanLogs()
    {
        // TODO:验证清理权限
        $return = array('status' => 1, 'data' => '');
        if (model('Logs')->cleanLogs($_POST['m'])) {
            $return['data'] = "日志清理成功";
        } else {
            $return['status'] = 0;
            $return['data']   = "没有需要清理的日志";
        }

        LogRecord('admin_system', 'cleanlog', array('date' => $_POST['m'], 'k' => '清理删除日志'), true);
        exit(json_encode($return));
    }

    /**
     * 日志归档
     */
    public function _logsArchive()
    {
        // TODO:验证权限
        $return = array('status' => 1, 'data' => '');
        if (model('Logs')->logsArchive()) {
            $return['data'] = '日志归档成功';
        } else {
            $return['status'] = 0;
            $return['data']   = '没有需要归档的日志';
        }

        LogRecord('admin_system', 'logsArchive', array('msg' => $return['data'], 'k' => '日志归档'), true);
        exit(json_encode($return));
    }

    /**
     * 删除日志操作
     */
    public function _delLogs()
    {
        $return = array('status' => 1, 'data' => '');
        if (model('Logs')->dellogs($_REQUEST['id'], t($_REQUEST['table']))) {
            $return['data'] = '删除成功';
        } else {
            $return['status'] = 0;
            $return['data']   = '删除失败';
        }
        !is_array($_REQUEST['id']) && $_REQUEST['id'] = array($_REQUEST['id']);

        LogRecord('admin_system', 'dellog', array('nums' => count($_REQUEST['id']), 'ids' => implode(',', $_REQUEST['id'])), true);
        exit(json_encode($return));
    }

    /**
     * 获取日志数据
     * @param string $table 日志表名
     * @return array 日志数据
     */
    private function _getLogsData($table = '')
    {
        // 条件过滤
        $map                                          = $this->getSearchPost();
        !empty($map['app_name']) && $_map['app_name'] = t($map['app_name']);
        !empty($map['uname']) && $_map['uname']       = t($map['uname']);
        !empty($map['keyword']) && $_map['keyword']   = array('LIKE', "%" . t($map['keyword']) . "%");

        if (!empty($map['ctime'][0]) && !empty($map['ctime'][1])) {
            $_map['ctime'] = array('BETWEEN', array(strtotime($map['ctime'][0]), strtotime($map['ctime'][1])));
        } else {
            !empty($map['ctime'][0]) && $_map['ctime'] = array('GT', strtotime($map['ctime'][0]));
            !empty($map['ctime'][1]) && $_map['ctime'] = array('LT', strtotime($map['ctime'][1]));
        }

        if (!empty($map['group_action'])) {
            list($group, $action) = explode('-', $map['group_action']);
            $_map['group']        = $group;
            $_map['action']       = $action;
            $this->onload[]       = "admin.selectLog('{$map['app_name']}','{$map['group_action']}')";
        }

        // TODO:下面的in也许会很慢，可能需要分情况
        (!empty($map['isAdmin']) && is_array($map['isAdmin'])) && $_map['isAdmin'] = array('IN', $map['isAdmin']);

        // 日志归档表的查询处理
        $this->searchPostUrl .= '&table=' . $table;

        $listData = model('Logs')->get($_map, 20, $table);

        foreach ($listData['data'] as &$v) {
            foreach ($v as $vk => $vv) {
                if (!in_array($vk, $this->pageKeyList)) {
                    unset($vk);
                }
                $vk == 'app_name' && $v[$vk] = $this->opt['app_name'][$vv];
                $vk == 'ctime' && $v[$vk]    = date('Y-m-d H:i:s', $vv);
                $vk == 'isAdmin' && $v[$vk]  = $this->opt['isAdmin'][$vv];
            }
            $v['app_name'] .= '-' . $v['type_info'];
            if ($this->mid == 1) {
                $v['DOACTION'] = '<a href="javascript:void(0)" onclick="admin.dellog(\'' . $v['id'] . '\',\'' . $table . '\')">删除</a>';
            }
        }
        unset($v);
        return $listData;
    }

    /**
     * 资源统计 ？？？ 未完成
     */
    public function sourcesCount()
    {

    }

    /**
     * 数据字典
     */
    public function systemdata()
    {
        //列表key值 DOACTION表示操作
        $this->pageKeyList = array('name', 'key', 'value', 'DOACTION');

        //tab选项
        $this->pageTab[] = array('title' => '数据字典列表', 'tabHash' => 'list', 'url' => U('admin/Home/addsystemdata'));
        $this->pageTab[] = array('title' => '添加新数据', 'tabHash' => 'add', 'url' => U('admin/Home/addsystemdata'));

        /*数据的格式化 与listKey保持一致 */
        $data = model('Xdata')->lget('dict');
        foreach ($data as $k => &$v) {
            $v['key']      = $k;
            $v['DOACTION'] = '<a href="' . U('admin/Home/addsystemdata', array('key' => $v['key'])) . '">编辑</a>
             <a href="javascript:admin.delsystemdata(\'' . $v['key'] . '\')" >删除</a>';
        }
        unset($v);
        $this->allSelected = false;

        $this->displayList(array('data' => $data));
    }

    //添加编辑数据
    public function addsystemdata()
    {
        if (!empty($_GET['key'])) {
            $this->assign('pageTitle', '编辑数据');
            $map['key']      = t($_GET['key']);
            $map['list']     = 'dict';
            $detail          = model('Xdata')->where($map)->find();
            $d               = unserialize($detail['value']);
            $detail['name']  = $d['name']; //中文名
            $detail['value'] = $d['value']; //内容
        } else {
            $this->assign('pageTitle', '添加新数据');
            $detail = array();
        }
        $this->pageKeyList = array('id', 'name', 'key', 'value');
        $this->savePostUrl = U('admin/Home/doaddsystemdata');
        $this->displayConfig($detail);
    }

    //保存数据
    public function doaddsystemdata()
    {
        if (empty($_POST['key']) || empty($_POST['name'])) {
            $this->error('KEY和中文名不能为空');
            exit();
        }

        //DAN TENG
        $s['value'] = serialize(array('name' => $_POST['name'], 'value' => $_POST['value']));
        $s['list']  = 'dict';
        $s['mtime'] = date('Y-m-d H:i:s');
        $s['key']   = t($_POST['key']);
        if (!empty($_POST['id'])) {
            $m['id'] = t($_POST['id']);
            $res     = model('Xdata')->where($m)->save($s);
        } else {
            $res = model('Xdata')->add($s);
        }

        F('_xdata_lget_dict', null);

        if ($res == true) {
            //TODO  记录日志
            $this->assign('jumpUrl', U('admin/Home/systemdata'));
            $this->success('操作成功');
        } else {
            $this->error(model('Xdata')->getError());
        }
    }

    //删除数据
    public function deladdsystemdata()
    {
        $return = array('status' => 1, 'data' => "删除成功");
        if (empty($_POST['key'])) {
            $return = array('status' => 0, 'data' => 'ID不能为空');
            echo json_encode($return);
            exit();
        }
        $map['key']  = t($_POST['key']);
        $map['list'] = 'dict';
        if ($res = model('Xdata')->where($map)->delete()) {
            F('_xdata_lget_dict', null);
            //TODO 记录日志
        } else {
            $error                  = model('Xdata')->getError();
            empty($error) && $error = '删除失败';
            $return                 = array('status' => 0, 'data' => $error);
        }
        echo json_encode($return);
        exit();
    }

    /**
     * 运营工具 - 意见反馈 - 意见反馈列表
     */
    public function feedback()
    {
        // 列表key值 DOACTION表示操作
        $this->pageKeyList = array('id', 'feedbacktype', 'feedback', 'uid', 'cTime', 'type', 'DOACTION');

        $this->pageTab[] = array('title' => '反馈列表', 'tabHash' => 'list', 'url' => U('admin/Home/feedback'));
        $this->pageTab[] = array('title' => '反馈类型', 'tabHash' => 'type', 'url' => U('admin/Home/feedbackType'));

        $this->pageButton[] = array('title' => '已处理', 'onclick' => "location.href = '" . U('admin/Home/feedback', array('type' => 'true')) . "'");
        $this->pageButton[] = array('title' => '待处理', 'onclick' => "location.href = '" . U('admin/Home/feedback', array('type' => 'false')) . "'");
        // 列表分页栏 按钮
        $this->allSelected = false;
        $this->assign('pageTitle', '意见反馈管理');
        // 数据的格式化 与listKey保持一致
        if ($_GET['type']) {
            if ($_GET['type'] == "true") {
                $listData = model('Feedback')->where("type = 1")->order("cTime desc")->findPage(20);
            } else {
                $listData = model('Feedback')->where("type = 0")->order("cTime desc")->findPage(20);
            }
        } else {
            $listData = model('Feedback')->order("cTime desc")->findPage(20);
        }

        foreach ($listData['data'] as &$v) {
            // TODO:附件处理
            $userInfo          = model('User')->getUserInfo($v['uid']);
            $feedbacktype      = model('Feedback')->getFeedBackType();
            $v['feedbacktype'] = $feedbacktype[$v['feedbacktype']];
            $v['cTime']        = friendlyDate($v['cTime']);
            $v['uid']          = $userInfo['space_link'];
            if ($v['type'] != 1) {
                $v['type']     = '待处理';
                $v['DOACTION'] = '<a href="' . U('admin/Home/feedback_list', array('id' => $v['id'])) . '">查看</a><a href="' . U('admin/Home/delfeedback', array('id' => $v['id'])) . '" >标记已处理</a>';
            } else {
                $v['type']     = '已处理';
                $v['DOACTION'] = '<a href="' . U('admin/Home/feedback_list', array('id' => $v['id'])) . '">查看</a>';
            }
        }
        unset($v);
        $this->allSelected = false;
        $this->displayList($listData);
    }

    /**
     * 运营工具 - 意见反馈 - 意见反馈类型
     */
    public function feedbackType()
    {
        // 列表key值 DOACTION表示操作
        $this->pageKeyList = array('type_id', 'type_name', 'DOACTION');
        // 列表分页栏 按钮
        $this->pageTab[] = array('title' => '反馈列表', 'tabHash' => 'list', 'url' => U('admin/Home/feedback'));
        $this->pageTab[] = array('title' => '反馈类型', 'tabHash' => 'type', 'url' => U('admin/Home/feedbackType'));

        $this->pageButton[] = array('title' => '添加反馈类型看', 'onclick' => "location.href = '" . U('admin/Home/addFeedbackType', array('tabHash' => 'type')) . "'");

        $this->assign('pageTitle', '意见反馈分类管理');
        // 数据的格式化与listKey保持一致
        $listData = D('')->table(C('DB_PREFIX') . 'feedback_type')->findPage(20);

        foreach ($listData['data'] as &$v) {
            //TODO:附件处理
            $v['DOACTION'] = '<a href="' . U('admin/Home/addfeedbackType', array('type_id' => $v['type_id'], 'tabHash' => 'type')) . '">修改</a><a href="' . U('admin/Home/delFeedbackType', array('type_id' => $v['type_id'])) . '" >删除</a>';
        }
        unset($v);
        $this->allSelected = false;
        $this->displayList($listData);
    }

    public function feedback_list()
    {
        if (!empty($_GET['id'])) {
            $detail                 = model('Feedback')->where('id=' . intval($_GET['id']))->find();
            $feedbacktype           = model('Feedback')->getFeedBackType();
            $detail['feedbacktype'] = $feedbacktype[$detail['feedbacktype']];
        } else {
            $detail = array();
        }
        $this->pageKeyList = array('feedbacktype', 'uid', 'feedback', 'cTme');
        $this->savePostUrl = U('admin/Home/delfeedback', array('id' => intval($_GET['id'])));
        $this->submitAlias = '标记已处理';

        $this->pageTab[] = array('title' => '反馈列表', 'tabHash' => 'list', 'url' => U('admin/Home/feedback'));
        $this->pageTab[] = array('title' => '反馈类型', 'tabHash' => 'type', 'url' => U('admin/Home/feedbackType'));

        $this->assign('pageTitle', '详情');

        $this->displayConfig($detail);
    }

    //添加反馈类型
    public function addFeedbackType()
    {
        $this->pageTab[] = array('title' => '反馈列表', 'tabHash' => 'list', 'url' => U('admin/Home/feedback'));
        $this->pageTab[] = array('title' => '反馈类型', 'tabHash' => 'type', 'url' => U('admin/Home/feedbackType'));
        if (!empty($_GET['type_id'])) {
            $this->assign('pageTitle', '编辑反馈类型');
            $detail = D('')->table(C('DB_PREFIX') . 'feedback_type')->where('type_id=' . intval($_GET['type_id']))->find();
            $this->pageKey .= '_edit';
        } else {
            $this->assign('pageTitle', '添加反馈类型看');
            $detail = array();
        }

        $this->pageKeyList = array('type_id', 'type_name');
        $this->savePostUrl = U('admin/Home/doaddFeedbackType');
        $this->displayConfig($detail);
    }

    //添加分类
    public function doaddFeedbackType()
    {

        if (!empty($_POST['type_id'])) {
            //save $res
            $add['type_name'] = t($_POST['type_name']);
            if ($add['type_name'] == '') {
                $this->error('操作失败');
            } else {
                $res = D('')->table(C('DB_PREFIX') . 'feedback_type')->where("type_id = " . $_POST['type_id'])->save($add);
            }
        } else {
            //add $res
            $add['type_name'] = t($_POST['type_name']);
            if ($add['type_name'] == '') {
                $this->error('操作失败');
            } else {
                $res = D('')->table(C('DB_PREFIX') . 'feedback_type')->add($add);
            }
        }

        if ($res) {
            $this->assign('jumpUrl', U('admin/Home/feedbackType', array('tabHash' => 'type')));
            $this->success('操作成功');
        } else {
            $this->error('数据更新失败，可能未做任何修改');
        }
    }

    //删除公告
    public function delFeedbackType()
    {
        $map['type_id'] = intval($_GET['type_id']);
        $res            = D('')->table(C('DB_PREFIX') . 'feedback_type')->where($map)->delete();
        if ($res) {
            $this->assign('jumpUrl', U('admin/Home/feedbackType', array('tabHash' => 'type')));
            $this->success('操作成功');
        } else {
            $this->error(model()->getError());
        }
    }

    public function delFeedback()
    {
        $map['id']    = $_GET['id'];
        $add['type']  = 1;
        $add['mTime'] = time();

        $res = model('Feedback')->where($map)->save($add);

        if ($res) {
            $this->assign('jumpUrl', U('admin/Home/feedback'));
            $this->success('操作成功');
        } else {
            $this->error(model()->getError());
        }
    }

    public function message()
    {
        //$this->pageKeyList = array('user_group_id','type','content');
        $this->pageKeyList          = array('user_group_id', 'content'); //现在后台只支持发送系统消息
        $this->opt['type']          = array('0' => '站内信', '1' => 'Email');
        $groupHash                  = model('UserGroup')->getHashUsergroup();
        $groupHash                  = $groupHash ?: [];
        $add                        = [0 => '全部用户'];
        $this->opt['user_group_id'] = $add + $groupHash;
        $this->savePostUrl          = U('admin/Home/dosendmsg');
        $this->notEmpty             = array('content');
        $this->onsubmit             = 'admin.checkMessage(this)';
        $this->displayConfig();
    }

    /**
     * 全站发送系统消息 + 邮件
     * @return void
     */
    public function dosendmsg()
    {
        // 格式化数据
        $checkContent  = str_replace('&nbsp;', '', $_POST['content']);
        $checkContent  = str_replace('<br />', '', $checkContent);
        $checkContent  = str_replace('<p>', '', $checkContent);
        $checkContent  = str_replace('</p>', '', $checkContent);
        $checkContents = preg_replace('/<img(.*?)src=/i', 'img', $checkContent);
        $checkContents = preg_replace('/<embed(.*?)src=/i', 'img', $checkContents);
        if (strlen(t($checkContents)) == 0) {
            $this->error('系统信息内容不能为空');
        }
        $this->assign('jumpUrl', U('admin/Home/message'));
        if (model('Notify')->sendSystemMessage($_POST['user_group_id'], h($_POST['content']))) {
            $this->success();
        }

        $this->error();
    }

    public function tag()
    {
        //列表key值 DOACTION表示操作
        $this->pageKeyList = array('tag_id', 'table', 'name', 'DOACTION');
        //搜索key值
        $this->searchKey    = array('name', 'table');
        $this->opt['table'] = model('Tag')->getTableHash();
        //列表分页栏 按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array(
            'title'   => '添加',
            'onclick' => "admin.newTag()",
        );
        /*数据的格式化 与listKey保持一致 */
        $map                                       = array();
        !empty($_POST['name']) && $map['b.name']   = array('like', "%" . t($_POST['name']) . "%");
        !empty($_POST['table']) && $map['_string'] = "`table` = '" . t($_POST['table']) . "'";

        $listData = model('Tag')->getAppTagList($map);

        foreach ($listData['data'] as &$v) {
            $v['DOACTION'] = '<a href="javascript:;" onclick="admin.delTag(this,' . $v['tag_id'] . ',\'' . $v['table'] . '\',' . $v['row_id'] . ')">删除</a>';
        }
        unset($v);
        $this->allSelected = false;
        $this->displayList($listData);
    }

    public function newTag()
    {
        $this->pageTitle['newTag'] = '添加标签';
        $this->pageKeyList         = array('tag_name', 'table');
        $this->opt['table']        = model('Tag')->getTableHash();
        $this->savePostUrl         = U('admin/Home/doNewTag');
        $this->displayConfig();
    }

    public function doNewTag()
    {
        if (!$_POST['tag_name']) {
            $this->error('请输入标签名');
        } elseif (!$_POST['table']) {
            $this->error('请输入标签类型');
        }
        $ary['name']  = t($_POST['tag_name']);
        $app['table'] = t($_POST['table']);
        $app['app']   = "classroom";
        if (M('tag')->add($ary)) {
            $app['tag_id'] = M('tag')->where(array('name' => $ary['name']))->getField('tag_id');
            M('app_tag')->add($app);
            $this->assign('jumpUrl', U('admin/Home/tag'));
            $this->success('添加成功');
        } else {
            $this->error('未知错误');
        }
    }

    public function deltag()
    {

        $map['tag_id']  = intval($_REQUEST['tag_id']);
        $map['_string'] = "`table` = '" . t($_REQUEST['table']) . "'";
        $map['row_id']  = intval($_REQUEST['row_id']);
        $return         = array('status' => 0, 'data' => '操作失败');
        if ($map['tag_id'] > 0 && D('')->table(C('DB_PREFIX') . 'app_tag')->where($map)->delete()) {
            $return = array('status' => 1, 'data' => '操作成功');
        }
        echo json_encode($return);
    }

    public function addNav()
    {
        $appname = t($_REQUEST['appname']);
        $url     = t($_REQUEST['url']);
        if (is_array($this->navList)) {

            $this->navList[$appname] = $url;
        } else {

            $this->navList = array($appname => $url);
        }
        model('Xdata')->put('admin_nav:top', $this->navList);
    }

    public function removeNav()
    {
        $appname = t($_REQUEST['appname']);
        if (is_array($this->navList)) {
            unset($this->navList[$appname]);
        } else {
            $this->navList = array();
        }
        model('Xdata')->put('admin_nav:top', $this->navList);
    }

    //缓存配置
    public function cacheConfig()
    {
        if ($_POST) {
            $cachetype = t($_POST['cachetype']);

            //已测试通过
            if ($cachetype == 'Memcache' && !extension_loaded('memcache')) {
                $this->error('无法启用该服务，服务器没有安装Memcache扩展。');
            }

            //已测试通过
            if ($cachetype == 'APC' && !function_exists('apc_cache_info')) {
                $this->error('无法启用该服务，服务器没有安装APC扩展。');
            }

            //已测试通过
            if ($cachetype == 'Xcache' && !function_exists('xcache_info')) {
                $this->error('无法启用该服务，服务器没有安装Xcache扩展。');
            }

            //没环境测试
            if ($cachetype == 'Redis' && !extension_loaded('Redis')) {
                $this->error('无法启用该服务，服务器没有安装Redis扩展。');
            }

            //没环境测试
            if ($cachetype == 'WinCache' && !function_exists('wincache_ucache_info')) {
                $this->error('无法启用该服务，服务器没有安装WinCache扩展。');
            }

            //貌似不靠谱还没搞定
            if ($cachetype == 'Eaccelerator' && !function_exists('eaccelerator_get')) {
                $this->error('无法启用该服务，服务器没有安装eAccelerator扩展。');
            }

            model('Xdata')->saveKey('cacheconfig:cachetype', $cachetype);
            model('Xdata')->saveKey('cacheconfig:cachesetting', $cachesetting);
            $this->success('保存成功');
        }

        $this->pageKeyList      = array('cachetype', 'cachesetting', 'status');
        $this->opt['cachetype'] = array(
            'File'     => '文件缓存',
            //'Db'=>'数据库缓存',
            'Xcache'   => 'Xcache',
            'APC'      => 'APC',
            'Memcache' => 'Memcache',
            //'Redis'=>'Redis',
            //'WinCache'=>'WinCache',
            //'Eaccelerator'=>'Eaccelerator',
        );

        model('Cache')->set('testCacheStatus', '123456789');
        $status = model('Cache')->get('testCacheStatus');
        model('Cache')->rm('testCacheStatus');
        $this->opt['status'] = $status == '123456789' ? array('正常') : array('不正常');

        $data['cachetype']                        = model('Xdata')->get('cacheconfig:cachetype');
        !$data['cachetype'] && $data['cachetype'] = 'file';
        $this->savePostUrl                        = U('admin/Home/cacheConfig');
        $this->displayConfig($data);

    }

    /**
     * 站点访问量统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-02
     * @return   [type]                         [description]
     */
    public function visitorCount()
    {
        $time   = $_GET['time'] ? urldecode($_GET['time']) : 'today';
        $config = [
            'name'   => 'visitorCount',
            'button' => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'   => $time, //'today'
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }

    /**
     * 导出统计数据
     * @Author   亓官雨树   <lucky.max@foxmail.com>
     * @DateTime 2018.11.16
     * @return   [type]     [description]
     */
    public function export()
    {
        $tpl      = $_GET['tpl'];
        $spv      = $_GET['spv']; // 开始页
        $epv      = $_GET['epv']; // 结束页
        $listData = [];
        switch ($tpl) {
            case 'visitor':
                $xlsTitle = '访问统计';
                $xlsCell  = [
                    ['uname', '用户昵称'],
                    ['refer', '访问地址'],
                    ['time', '访问时间'],
                ];
                $listData = session('visitor_data');
                if ($spv && $epv) {
                    $listData = array_slice($listData, ($spv - 1) * 50, ($epv - $spv) * 50);
                }
                break;
            case 'active':
                $xlsTitle = '活跃量统计';
                $xlsCell  = [
                    ['school', '机构'],
                    ['date', '日期'],
                    ['goods', '商品'],
                    ['video', '点播'],
                    ['live', '直播'],
                    ['album', '套餐'],
                    ['teacher', '线下课'],
                    ['comment', '评论'],
                    ['review', '回复'],
                    ['wenda', '问答'],
                ];
                $data = session('active_data');
                foreach ($data as $key => $val) {
                    foreach ($val as $k => $v) {
                        $listData[$k]['school']  = $key;
                        $listData[$k]['date']    = $k;
                        $listData[$k]['goods']   = $v['goods'];
                        $listData[$k]['video']   = $v['video'];
                        $listData[$k]['live']    = $v['live'];
                        $listData[$k]['album']   = $v['album'];
                        $listData[$k]['teacher'] = $v['teacher'];
                        $listData[$k]['comment'] = $v['comment'];
                        $listData[$k]['review']  = $v['review'];
                        $listData[$k]['wenda']   = $v['wenda'];
                    }
                }
                $listData = array_values($listData);
                break;
            case 'course':
                $school   = session('course_school');
                $teacher  = session('course_teacher');
                $xlsTitle = $school . '--' . $teacher . '--' . '课程销量统计';
                $xlsCell  = [
                    ['date', '日期'],
                    ['course', '点播'],
                    ['live', '直播'],
                    ['lineClass', '线下课'],
                    ['album', '套餐'],
                ];
                $listData = session('course_data');
                foreach ($listData as $key => $v) {
                    $listData[$key]['date'] = $key;
                }
                $listData = array_values($listData);
                break;
            case 'vipUser':
                $xlsTitle = '会员统计';
                $xlsCell  = [
                    ['ctime', '开通时间'],
                    ['stitle', '机构'],
                    ['uname', '用户昵称'],
                    ['title', '会员等级'],
                    ['phone', '电话'],
                    ['email', '邮箱'],
                ];
                $listData = session('vipUser_data');
                break;
            case 'reg':
                $xlsTitle = '注册统计';
                $xlsCell  = [
                    ['ctime', '注册时间'],
                    ['stitle', '机构'],
                    ['binding_uid', '上级用户'],
                    ['uname', '用户昵称'],
                    ['sex', '性别'],
                    ['phone', '电话'],
                    ['email', '邮箱'],
                    ['location', '省市区'],
                ];
                $listData = session('reg_data');
                break;
            case 'profit':
                $school   = session('profit_school');
                $teacher  = session('profit_teacher');
                $xlsTitle = $school . '--' . $teacher . '--' . '收益统计';
                $xlsCell  = [
                    ['school', '机构'],
                    ['date', '日期'],
                    ['course', '点播'],
                    ['live', '直播'],
                    ['album', '套餐'],
                    ['lineClass', '线下课'],
                ];
                $data = session('profit_data');
                foreach ($data as $key => $val) {
                    foreach ($val as $k => $v) {
                        $listData[$k]['school']    = $key;
                        $listData[$k]['date']      = $k;
                        $listData[$k]['course']    = $v['course'];
                        $listData[$k]['live']      = $v['live'];
                        $listData[$k]['album']     = $v['album'];
                        $listData[$k]['lineClass'] = $v['lineClass'];
                    }
                }
                $listData = array_values($listData);
                break;
            case 'order':
                $xlsTitle = '销量统计';
                $xlsCell  = [
                    ['school', '机构'],
                    ['date', '日期'],
                    ['course', '点播'],
                    ['live', '直播'],
                    ['album', '套餐'],
                    ['lineClass', '线下课'],
                ];
                $data = session('order_data');
                foreach ($data as $key => $val) {
                    foreach ($val as $k => $v) {
                        $listData[$k]['school']    = $key;
                        $listData[$k]['date']      = $k;
                        $listData[$k]['course']    = $v['course'];
                        $listData[$k]['live']      = $v['live'];
                        $listData[$k]['album']     = $v['album'];
                        $listData[$k]['lineClass'] = $v['lineClass'];
                    }
                }
                $listData = array_values($listData);
                break;
            case 'goodsCount':
                $xlsTitle = '商城销量统计';
                $xlsCell  = [
                    ['date', '日期'],
                    ['success', '已支付'],
                    ['wait', '未支付'],
                    ['cancel', '已取消'],
                ];
                $data = session('goods_count_data');
                foreach ($data as $key => $val) {
                    $item = [
                        'date'    => $key,
                        'success' => $val['success'],
                        'wait'    => $val['wait'],
                        'cancel'  => $val['cancel'],
                    ];
                    $listData[] = $item;
                }
                $listData = array_values($listData);
                break;
            case 'goodsPrice':
                $xlsTitle = '商城销售业绩统计';
                $xlsCell  = [
                    ['date', '日期'],
                    ['price', '销售额'],
                ];
                $data = session('order_data');
                foreach ($data as $key => $val) {
                    $item = [
                        'date'  => $key,
                        'price' => $val,
                    ];
                    $listData[] = $item;
                }
                $listData = array_values($listData);
                break;

        }

        if (!$listData) {
            $this->error("暂无数据导出");
        } elseif (count($listData) > 15000) {
            $this->error("导出数据过大");
        }
        model('Excel')->export($xlsTitle, $xlsCell, $listData);
    }

    /**
     * 学员活跃统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-02
     * @return   [type]                         [description]
     */
    public function activeCount()
    {
        $time = 'today';
        if ($_POST['start_ctime'] && $_POST['end_ctime']) {
            $time = $_POST['start_ctime'] . ' ~ ' . $_POST['end_ctime'];
        } elseif ($_POST['quick_time']) {
            $time = urldecode($_POST['quick_time']);
        }
        if (!$this->school_id) {
            $mhm_id = $_POST['mhm_id'] ? array_unique(array_filter($_POST['mhm_id'])) : [];
        } else {
            $mhm_id = [$this->school_id];
        }

        $config = [
            'name'   => 'activeCount',
            'button' => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'   => $time,
            'mhm_id' => $mhm_id,
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }

    /**
     * 课程销量统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-02
     * @return   [type]                         [description]
     */
    public function courseSales()
    {
        $time = 'today';
        if ($_POST['start_ctime'] && $_POST['end_ctime']) {
            $time = $_POST['start_ctime'] . ' ~ ' . $_POST['end_ctime'];
        } elseif ($_POST['quick_time']) {
            $time = urldecode($_POST['quick_time']);
        }

        if (!$this->school_id) {
            $mhm_id = $_POST['mhm_id'] ? intval($_POST['mhm_id']) : 0;
        } else {
            $mhm_id = $this->school_id;
        }
        $teacher_id = $_POST['teacher_id'] ? intval($_POST['teacher_id']) : 0;
        $config     = [
            'name'       => 'courseSales',
            'button'     => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'       => $time,
            'mhm_id'     => $mhm_id,
            'teacher_id' => $teacher_id,
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }

    /**
     * 会员开通情况
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-29
     * @param    string                         $value [description]
     * @return   [type]                                [description]
     */
    public function vipUserCount()
    {
        $time = 'today';
        if ($_POST['start_ctime'] && $_POST['end_ctime']) {
            $time = $_POST['start_ctime'] . ' ~ ' . $_POST['end_ctime'];
        } elseif ($_POST['quick_time']) {
            $time = urldecode($_POST['quick_time']);
        }
        if (!$this->school_id) {
            $mhm_id = $_POST['mhm_id'] ? intval($_POST['mhm_id']) : 0;
        } else {
            $mhm_id = $this->school_id;
        }

        $config = [
            'name'   => 'vipUserCount',
            'button' => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'   => $time,
            'mhm_id' => $mhm_id,
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }

    /**
     * 注册统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-29
     * @return   [type]                         [description]
     */
    public function regCount()
    {
        $time = 'today';
        if ($_POST['start_ctime'] && $_POST['end_ctime']) {
            $time = $_POST['start_ctime'] . ' ~ ' . $_POST['end_ctime'];
        } elseif ($_POST['quick_time']) {
            $time = urldecode($_POST['quick_time']);
        }
        if (!$this->school_id) {
            $mhm_id = $_POST['mhm_id'] ? array_unique(array_filter($_POST['mhm_id'])) : [];
        } else {
            $mhm_id = [$this->school_id];
        }

        $config = [
            'name'   => 'regCount',
            'button' => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'   => $time,
            'mhm_id' => $mhm_id,
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }

    /**
     * 收益统计 = 销售额统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-02
     * @return   [type]                         [description]
     */
    public function profit()
    {

        $time = 'today';
        if ($_POST['start_ctime'] && $_POST['end_ctime']) {
            $time = $_POST['start_ctime'] . ' ~ ' . $_POST['end_ctime'];
        } elseif ($_POST['quick_time']) {
            $time = urldecode($_POST['quick_time']);
        }

        if (!$this->school_id) {
            $mhm_id = $_POST['mhm_id'] ? intval($_POST['mhm_id']) : 0;
        } else {
            $mhm_id = $this->school_id;
        }
        $teacher_id = $_POST['teacher_id'] ? intval($_POST['teacher_id']) : 0;

        $config = [
            'name'       => 'profit',
            'button'     => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'       => $time,
            'mhm_id'     => $mhm_id,
            'teacher_id' => $teacher_id,
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }

    /**
     * 所有订单量变化
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-02
     * @return   [type]                         [description]
     */
    public function orderCount()
    {

        $time = 'today';
        if ($_POST['start_ctime'] && $_POST['end_ctime']) {
            $time = $_POST['start_ctime'] . ' ~ ' . $_POST['end_ctime'];
        } elseif ($_POST['quick_time']) {
            $time = urldecode($_POST['quick_time']);
        }
        if (!$this->school_id) {
            $mhm_id = $_POST['mhm_id'] ? array_unique(array_filter($_POST['mhm_id'])) : [];
        } else {
            $mhm_id = [$this->school_id];
        }

        $config = [
            'name'   => 'orderCount',
            'button' => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'   => $time,
            'mhm_id' => $mhm_id,
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }

    /**
     * 商城订单变化
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-28
     */
    public function goodsCount()
    {
        $time = 'today';
        if ($_POST['start_ctime'] && $_POST['end_ctime']) {
            $time = $_POST['start_ctime'] . ' ~ ' . $_POST['end_ctime'];
        } elseif ($_POST['quick_time']) {
            $time = urldecode($_POST['quick_time']);
        }

        $config = [
            'name'   => 'goodsCount',
            'button' => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'   => $time,
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }

    /**
     * 商城销售额
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-07-02
     * @return   [type]                         [description]
     */
    public function goodsPrice()
    {
        $time = 'today';
        if ($_POST['start_ctime'] && $_POST['end_ctime']) {
            $time = $_POST['start_ctime'] . ' ~ ' . $_POST['end_ctime'];
        } elseif ($_POST['quick_time']) {
            $time = urldecode($_POST['quick_time']);
        }

        $config = [
            'name'   => 'goodsPrice',
            'button' => ['today' => '今天', '-1~week' => '近七天', '-1~month' => '近一个月', '-3~month' => '近三个月'],
            'time'   => $time,
        ];

        $this->assign('config', $config);
        $this->display('statis');
    }
}
