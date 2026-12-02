<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 订单管理
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminOrderAction extends AdministratorAction
{

    //课程订单模型对象
    protected $order = null;
    //套餐订单模型对象
    protected $orderAlbum = null;
    //约课订单模型对象
    protected $orderCourse = null;
    //代理机构模型对象
    protected $isAgent = 0;
    //默认机构模型对象
    protected $defaultSchool = 0;
    /**
     * 初始化，配置页面标题；创建模型对象
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
        if(OPEN_SCHOOL){
            $this->isAgent        = D('School', 'school')->isAgent($this->school_id);
            $this->defaultSchool  = D('School', 'school')->getDefaultSchol('id');
        }
        

        $this->pageTab[] = array('title' => '点播订单', 'tabHash' => 'index', 'url' => U('classroom/AdminOrder/index'));
        $this->pageTab[] = array('title' => '直播订单', 'tabHash' => 'live', 'url' => U('classroom/AdminOrder/live'));
        $this->pageTab[] = array('title' => '班级订单', 'tabHash' => 'classes', 'url' => U('classroom/AdminOrder/classes'));
        $this->pageTab[] = array('title' => '套餐订单', 'tabHash' => 'album', 'url' => U('classroom/AdminOrder/album'));

        $this->pageTitle['index']         = '点播订单 - 交易记录';
        $this->pageTitle['live']          = '直播订单 - 交易记录';
        $this->pageTitle['album']         = '套餐订单 - 交易记录';

        if(!$this->isAgent){
            $this->pageTab[] = array('title' => '线下课订单', 'tabHash' => 'meetingcourse', 'url' => U('classroom/AdminOrder/meetingcourse'));
            $this->pageTab[] = array('title' => '考试订单', 'tabHash' => 'exams', 'url' => U('classroom/AdminOrder/exams'));
            $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('classroom/AdminOrder/export'));
        
            $this->pageTitle['meetingcourse'] = '线下课订单 - 交易记录';
            $this->pageTitle['exams']         = '考试订单 - 交易记录';
            $this->pageTitle['export']        = '导出 - 交易记录';
        }

        //默认搜索提交地址
        $this->searchPostUrl = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME, array('tabHash' => ACTION_NAME));

        //实例化模型
        $this->orderAlbum = D('ZyOrderCourse', 'course');
        $this->order      = D('ZyOrderCourse');
    }

    /**
     * 课程订单列表
     */
    public function index()
    {
        //显示字段
        $this->pageKeyList = array(
            'id', 'uid', 'video_id', 'mount_id', 'old_price', 'discount', 'discount_type', 'price', 'order_album_title', 'pay_status', 'learn_status', 'term', 'time_limit', 'ctime', 'DOACTION',
        );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_course')");
        $this->pageButton[] = array('title' => "彻底删除", 'onclick' => "admin.realDeleteOrders('zy_order_course')");

        //搜索字段
        $this->searchKey = array('id', 'uid', 'video_id', 'order_album_id', 'startTime', 'endTime');

        if (OPEN_SCHOOL && !$this->school_id) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_id', 'mhm_title']);
            array_splice($this->searchKey, 4, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = array('0' => '请选择');
            if ($school) {
                $this->opt['mhm_id'] += $school;
            }
        }else{
            unset($this->pageKeyList[3], $this->pageKeyList[4]);
        }

        $map = array();
        //$map['is_del'] = 0;
        if (!empty($_POST['id'])) {
            $map['id'] = $_POST['id'];
        } else {
            //根据用户查找
            if (!empty($_POST['uid'])) {
                $_POST['uid'] = t($_POST['uid']);
                $map['uid']   = array('in', $_POST['uid']);
            }
            //课程ID
            if (!empty($_POST['video_id'])) {
                $map['video_id'] = $_POST['video_id'];
            }
            //套餐订单ID
            if (!empty($_POST['order_album_id'])) {
                $map['order_album_id'] = $_POST['order_album_id'];
            }
            //机构ID
            if (!empty($_POST['mhm_id'])) {
                $map['mhm_id'] = $_POST['mhm_id'];
            }
            //开始时间
            if (!empty($_POST['startTime'])) {
                $map['ctime'] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'] = array('lt', strtotime($_POST['endTime']));
            }
        }
        $order = 'id desc';

        //取得数据列表
        if ($this->school_id) {
            if($this->isAgent){
                $map['mhm_id']       = $this->defaultSchool;
                $map['agent_mhm_id'] = $this->school_id;
            }elseif($this->school_id == $this->defaultSchool){
                $map['mhm_id']       = $this->school_id;
                $map['agent_mhm_id'] = 0;
            }else{
                $map['mhm_id']       = $this->school_id;
            }
        }

        //取得数据列表
        $listData = M('zy_order_course')->where($map)->order($order)->findPage(20);

        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $val = $this->formatData($val);
            if ($val['term'] == 0) {
                $val['term']       = "<span style='color: green;'>不限</span>";
                $val['time_limit'] = "<span style='color: green;'>永久</span>";
            } else {
                $val['time_limit'] = date('Y/m/d H:i', $val['time_limit']);
            }
            $val['DOACTION']        = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_course', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            if(!$this->school_id){
                $val['DOACTION']    .= " | <a href='javascript:;' onclick='admin.realDeleteOrders(\"zy_order_course\",{$val['id']})'>彻底删除</a>";
            }
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 套餐订单列表
     * @return void
     */
    public function album()
    {
        //显示字段
        $this->pageKeyList = array(
            'id', 'uid', 'album_id', 'album_title', 'old_price', 'discount',
            'discount_type', 'price', 'pay_status', 'learn_status', 'ctime', 'DOACTION',
        );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_album')");
        $this->pageButton[] = array('title' => "彻底删除", 'onclick' => "admin.realDeleteOrders('zy_order_album')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'album_id', 'startTime', 'endTime');

        if (OPEN_SCHOOL && !$this->school_id) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_title']);
            array_splice($this->searchKey, 3, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = array('0' => '请选择');
            if ($school) {
                $this->opt['mhm_id'] += $school;
            }
        }

        //where
        $map           = array();
        $map['is_del'] = 0;
        if (!empty($_POST['id'])) {
            $map['id'] = $_POST['id'];
        } else {
            //根据用户查找
            if (!empty($_POST['uid'])) {
                $_POST['uid'] = t($_POST['uid']);
                $map['uid']   = array('in', $_POST['uid']);
            }
            //套餐订单ID
            if (!empty($_POST['album_id'])) {
                $map['album_id'] = $_POST['album_id'];
            }
            //机构ID
            if (!empty($_POST['mhm_id'])) {
                $map['mhm_id'] = $_POST['mhm_id'];
            }
            //开始时间
            if (!empty($_POST['startTime'])) {
                $map['ctime'] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'] = array('lt', strtotime($_POST['endTime']));
            }
        }

        //取得数据列表
        if ($this->school_id) {
            if($this->isAgent){
                $map['mhm_id']       = $this->defaultSchool;
                $map['agent_mhm_id'] = $this->school_id;
            }elseif($this->school_id == $this->defaultSchool){
                $map['mhm_id']       = $this->school_id;
                $map['agent_mhm_id'] = 0;
            }else{
                $map['mhm_id']       = $this->school_id;
            }
        }

        //取得数据列表
        $listData = M('zy_order_album')->where($map)->order('ctime DESC,id DESC')->findPage();
        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $val                    = $this->formatData($val);
            $val['DOACTION']        = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_album', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            if(!$this->school_id){
                $val['DOACTION']    .= " | <a href='javascript:;' onclick='admin.realDeleteOrders(\"zy_order_album\",{$val['id']})'>彻底删除</a>";
            }
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 套餐的课程订单列表
     * @return void
     */
    public function albumOrderList()
    {
        //显示字段
        $this->pageKeyList = array(
            'id', 'uid', 'muid', 'video_id', 'old_price', 'discount',
            'discount_type', 'price', 'album_title', 'percent',
            'user_num', 'master_num', 'learn_status', 'ctime',
        );

        $_GET['id'] = intval($_GET['id']);

        $this->pageTab[] = array('title' => '查看课程订单-套餐订单ID:' . $_GET['id'], 'tabHash' => 'albumOrderList', 'url' => U('classroom/AdminOrder/albumOrderList', array('id' => $_GET['id'])));
        //页面按钮
        $this->pageButton[]                = array('title' => '&lt;&lt;&nbsp;返回来源页', 'onclick' => "admin.pageBack()");
        $this->pageTitle['albumOrderList'] = '套餐订单 - 查看课程订单';
        //取得套餐ID
        $albumId = $this->orderAlbum->getAlbumIdById($_GET['id']);
        $vl      = D('Album', 'course')->getVideoId($albumId); //取得套餐的课程IDList
        $rows    = $this->order->getAlbumOrderList($_GET['id'], $vl);
        foreach ($rows as $key => $val) {
            $val = $this->formatData($val);
            //$val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $rows[$key] = $val;
        }
        $data['count']      = intval(count($rows));
        $data['totalPages'] = 1;
        $data['totalRows']  = $data['count'];
        $data['html']       = '';
        $data['data']       = $rows;
        $this->displayList($data);
    }

    /**
     * 直播课堂订单列表
     * @return void
     */
    public function live()
    {
        //显示字段
        $this->pageKeyList = array(
            'id', 'uid', 'live_id', 'live_title', 'old_price', 'discount',
            'discount_type', 'price', 'order_album_title', 'pay_status', 'learn_status', 'ctime', 'DOACTION',
        );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_live')");
        $this->pageButton[] = array('title' => "彻底删除", 'onclick' => "admin.realDeleteOrders('zy_order_live')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'live_id', 'startTime', 'endTime');

        if (OPEN_SCHOOL && !$this->school_id) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_id', 'mhm_title']);
            array_splice($this->searchKey, 3, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = array('0' => '请选择');
            if ($school) {
                $this->opt['mhm_id'] += $school;
            }
        }

        //where
        $map           = array();
        $map['is_del'] = 0;
        if (!empty($_POST['id'])) {
            $map['id'] = $_POST['id'];
        } else {
            //根据用户查找
            if (!empty($_POST['uid'])) {
                $_POST['uid'] = t($_POST['uid']);
                $map['uid']   = array('in', $_POST['uid']);
            }
            //直播间ID
            if (!empty($_POST['live_id'])) {
                $map['live_id'] = $_POST['live_id'];
            }
            //机构ID
            if (!empty($_POST['mhm_id'])) {
                $map['mhm_id'] = $_POST['mhm_id'];
            }
            //开始时间
            if (!empty($_POST['startTime'])) {
                $map['ctime'] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'] = array('lt', strtotime($_POST['endTime']));
            }
        }

        //取得数据列表
        if ($this->school_id) {
            if($this->isAgent){
                $map['mhm_id']       = $this->defaultSchool;
                $map['agent_mhm_id'] = $this->school_id;
            }elseif($this->school_id == $this->defaultSchool){
                $map['mhm_id']       = $this->school_id;
                $map['agent_mhm_id'] = 0;
            }else{
                $map['mhm_id']       = $this->school_id;
            }
        }

        $listData = M('zy_order_live')->where($map)->order('ctime DESC,id DESC')->findPage(20);

        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $s_map['id']            = $val['mhm_id'];
            $val                    = $this->formatData($val);
            $val['DOACTION']        = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_live', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            if(!$this->school_id){
                $val['DOACTION']    .= " | <a href='javascript:;' onclick='admin.realDeleteOrders(\"zy_order_live\",{$val['id']})'>彻底删除</a>";
            }
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 班级课订单
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-29
     */
    public function classes()
    {
        //显示字段
        $this->pageKeyList = array(
            'id', 'uid', 'classes_id', 'mount_id', 'old_price', 'discount', 'discount_type', 'price', 'pay_status', 'learn_status', 'term', 'time_limit', 'ctime', 'DOACTION',
        );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_classes')");
        $this->pageButton[] = array('title' => "彻底删除", 'onclick' => "admin.realDeleteOrders('zy_order_classes')");

        //搜索字段
        $this->searchKey = array('id', 'uid', 'classes_id', 'startTime', 'endTime');

        if (OPEN_SCHOOL && !$this->school_id) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_title']);
            array_splice($this->searchKey, 3, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = array('0' => '请选择');
            if ($school) {
                $this->opt['mhm_id'] += $school;
            }
        }else{
            unset($this->pageKeyList[3], $this->pageKeyList[4]);
        }

        $map = array();
        //$map['is_del'] = 0;
        if (!empty($_POST['id'])) {
            $map['id'] = $_POST['id'];
        } else {
            //根据用户查找
            if (!empty($_POST['uid'])) {
                $_POST['uid'] = t($_POST['uid']);
                $map['uid']   = array('in', $_POST['uid']);
            }
            //课程ID
            if (!empty($_POST['classes_id'])) {
                $map['classes_id'] = $_POST['classes_id'];
            }

            //机构ID
            if (!empty($_POST['mhm_id'])) {
                $map['mhm_id'] = $_POST['mhm_id'];
            }
            //开始时间
            if (!empty($_POST['startTime'])) {
                $map['ctime'] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'] = array('lt', strtotime($_POST['endTime']));
            }
        }
        $order = 'id desc';

        //取得数据列表
        if ($this->school_id) {
            if($this->isAgent){
                $map['mhm_id']       = $this->defaultSchool;
                $map['agent_mhm_id'] = $this->school_id;
            }elseif($this->school_id == $this->defaultSchool){
                $map['mhm_id']       = $this->school_id;
                $map['agent_mhm_id'] = 0;
            }else{
                $map['mhm_id']       = $this->school_id;
            }
        }

        //取得数据列表
        $listData = M('zy_order_classes')->where($map)->order($order)->findPage(20);

        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $val = $this->formatData($val);
            if ($val['term'] == 0) {
                $val['term']       = "<span style='color: green;'>不限</span>";
                $val['time_limit'] = "<span style='color: green;'>永久</span>";
            } else {
                $val['time_limit'] = date('Y/m/d H:i', $val['time_limit']);
            }
            $val['DOACTION']        = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_classes', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            if(!$this->school_id){
                $val['DOACTION']    .= " | <a href='javascript:;' onclick='admin.realDeleteOrders(\"zy_order_classes\",{$val['id']})'>彻底删除</a>";
            }
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 查看课程订单
     * @return void
     */
    public function viewOrder()
    {
        //不允许更改
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $url = U(APP_NAME . '/' . MODULE_NAME . '/index');
            $this->redirect($url);
            exit;
        }

        $id   = intval($_GET['id']);
        $type = t($_GET['type']);

        if ($type == 'zy_order_course') {
            $this->pageTab[] = array('title' => '查看点播订单-ID:' . $id, 'tabHash' => 'viewOrder', 'url' => U('classroom/AdminOrder/viewOrder', array('id' => $id, 'type' => $type)));
            //显示字段
            $this->pageKeyList = array(
                'id', 'ctime', 'uid', 'mhm_title', 'order_title', 'old_price', 'discount',
                'discount_type', 'price', 'pay_status', 'learn_status',
            );
            if(!OPEN_SCHOOL){
                unset($this->pageKeyList[3]);
            }
            $this->pageTitle['viewOrder'] = '点播订单  - 查看详细';
            $this->savePostUrl            = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME);

            $data = M('zy_order_course')->find($id);
        } else if ($type == 'zy_order_live') {
            $this->pageTab[] = array('title' => '查看直播课堂订单-ID:' . $id, 'tabHash' => 'viewOrder', 'url' => U('classroom/AdminOrder/viewOrder', array('id' => $id, 'type' => $type)));
            //显示字段
            $this->pageKeyList = array(
                'id', 'ctime', 'uid', 'mhm_title', 'order_title', 'old_price', 'discount',
                'discount_type', 'price', 'pay_status', 'learn_status',
            );
            $this->pageTitle['viewOrder'] = '直播课堂订单  - 查看详细';
            $this->savePostUrl            = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME);

            $data = M('zy_order_live')->find($id);
        } else if ($type == 'zy_order_album') {
            $this->pageTab[] = array('title' => '查看套餐订单-ID:' . $id, 'tabHash' => 'viewOrder', 'url' => U('classroom/AdminOrder/viewOrder', array('id' => $id, 'type' => $type)));
            //显示字段
            $this->pageKeyList = array(
                'id', 'ctime', 'uid', 'mhm_title', 'order_title', 'old_price', 'discount',
                'discount_type', 'price', 'pay_status', 'learn_status',
            );
            $this->pageTitle['viewOrder'] = '套餐订单  - 查看详细';
            $this->savePostUrl            = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME);

            $data = M('zy_order_album')->find($id);
        } else if ($type == 'zy_order_teacher') {
            $this->pageTab[] = array('title' => '查看线下课订单-ID:' . $id, 'tabHash' => 'viewOrder', 'url' => U('classroom/AdminOrder/viewOrder', array('id' => $id, 'type' => $type)));
            //显示字段
            $this->pageKeyList            = array('id', 'ctime', 'uid', 'mhm_title', 'order_title', 'price', 'pay_status', 'learn_status');
            $this->pageTitle['viewOrder'] = '线下课订单  - 查看详细';
            $this->savePostUrl            = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME);

            $data = M('zy_order_teacher')->find($id);
        }else if($type == 'zy_order_classes'){
            $this->pageTab[] = array('title' => '查看班级订单-ID:' . $id, 'tabHash' => 'viewOrder', 'url' => U('classroom/AdminOrder/viewOrder', array('id' => $id, 'type' => $type)));
            //显示字段
            $this->pageKeyList = array(
                'id', 'ctime', 'uid', 'mhm_title', 'order_title', 'old_price', 'discount',
                'discount_type', 'price', 'pay_status', 'learn_status',
            );
            if(!OPEN_SCHOOL){
                unset($this->pageKeyList[3]);
            }
            $this->pageTitle['viewOrder'] = '班级订单  - 查看详细';
            $this->savePostUrl            = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME);

            $data = M('zy_order_classes')->find($id);
        }
        $this->submitAlias = '返 回';
        $this->onsubmit    = 'admin.pageBack()';
        if (!$data) {
            $this->error('没有找到对应的订单记录');
        }

        if ($type == 'zy_order_teacher') {
            $data = $this->formatTeacherData($data);
        } else {
            $data = $this->formatData($data);
        }
        $this->displayConfig($data);
    }

    /**
     * 数据显示格式化
     * @param $val 一个结果集数组
     * @return array
     */
    protected function formatData($val,$is_mstr = true)
    {
        //学习状态
        $learn_status = array('未开始', '学习中', '已完成');
        //折扣类型
        $discount_type = array('无折扣', '优惠券','打折卡', '课程卡', '系统添加', '免费', '会员特权');
        //取得套餐订单的套餐ID
        if ($val['order_album_id'] > 0) {
            $url                      = U('course/Album/view', array('id' => $val['order_album_id']));
            $val['order_album_title'] = getAlbumNameForID($val['order_album_id']);
            $val['order_album_title'] = getQuickLink($url, mStr($val['order_album_title'], 7), "未知套餐");

        } else {
            $val['order_album_title'] = ACTION_NAME == 'albumOrderList' ? '<span style=color:gray>单独购买</span>' : '-';
        }
        if($val['asb_id'] && ($val['video_id'] || $val['live_id']) ){
            $course_id       = $val['video_id']?:$val['live_id'];
            $course_type     = $val['video_id']?1:2;
            $val['asb_info'] = D('ZyCourseEvents','classroom')->getUserAsbData($val['event_id'], $course_type, $course_id, $val['uid']);
        }
        $s_map['id'] = $val['mhm_id'];
        if ($val['pay_status'] == 1) {
            $val['pay_status'] = "<span style='color: red;'>未支付</span>";
        } else if ($val['pay_status'] == 2) {
            $val['pay_status'] = "<span style='color: #9c9c9c;'>已取消</span>";
        } else if ($val['pay_status'] == 3) {
            $val['pay_status'] = "<span style='color: green;'>已支付</span>";
        } else if ($val['pay_status'] == 4) {
            $val['pay_status'] = "<span style='color: darkmagenta;'>申请退款</span>";
        } else if ($val['pay_status'] == 5) {
            $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
        } else if ($val['pay_status'] == 6) {
            $val['pay_status'] = "<span style='color: #ff3d1f;'>申请退款被驳回</span>";
        } else if ($val['pay_status'] == 7) {
            $val['pay_status'] = "<span style='color: #ff0856;'>已失效</span>";
        } else if ($val['pay_status'] == 8) {
            $val['pay_status'] = "<span style='color: darkmagenta;'>会员特权</span>";
        } else if ($val['pay_status'] == 9) {
            if($val['asb_info']['faild']){
                $val['pay_status'] = "<span style='color: red;'>拼团失败</span>";
            }else{
                $val['pay_status'] = "<span style='color: darkmagenta;'>拼团中</span>";
            }
        }

        if (OPEN_SCHOOL) {
            //课程所属机构信息
            $school           = D('School', 'school')->getSchoolFindStrByMap($s_map, 'title,doadmin');
            $val['mhm_title'] = getQuickLink(getDomain($school['doadmin']), $school['title'], "平台");
        }
        $val['uid'] = getUserSpace($val['uid'], null, '_blank');
        //课程学习状态
        $val['learn_status'] = $learn_status[$val['learn_status']];
        //取得课程名称
        if ($val['video_id']) {
            //获取原价
            $val['old_price']  = D('ZyVideo','course')->where(['id'=>$val['video_id']])->getField('t_price');
            $url                = U('course/Video/view', array('id' => $val['video_id']));
            $val['video_title'] = getVideoNameForID($val['video_id']);
            if($val['course_hour_id']){
                $course_hour_title = D('VideoSection','course')->findVideoSectionInfo($val['course_hour_id'],'title')['title'];
            }
            //判断是否需要截取
            if($is_mstr == true){
                $course_hour_title = $course_hour_title ?  " - 课时：" . mStr($course_hour_title, 7) : '';
            }else{
                $course_hour_title = $course_hour_title ?  " - 课时：" . $course_hour_title : '';
            }
            $val['video_id'] = getQuickLink($url, mStr($val['video_title'],7), "未知课程") . $course_hour_title;

            //判断是否需要截取
            if($is_mstr == true){
                $val['order_title'] = $val['video_id'];
            }else{
                $val['order_title'] = $val['video_title'] ? $val['video_title'].$course_hour_title : "未知直播";
            }
        }
        //取得直播课程名称
        if ($val['live_id']) {
            $url               = U('live/Index/view', array('id' => $val['live_id']));
            $live_title = getVideoNameForID($val['live_id']);
            if($val['course_hour_id']){
                $course_hour_title = mStr(D('Live','live')->findLiveSectionInfo($val['course_hour_id'],'subject')['subject'],7);
            }
            $course_hour_title = $course_hour_title ?  " - 课时：" . mStr($course_hour_title, 7) : '';
            
            $val['live_title'] = getQuickLink($url, mStr($live_title, 7), "未知直播") . $course_hour_title;
            
            //判断是否需要截取
            if($is_mstr == true){
                $val['order_title'] = $val['live_title'];
            }else{
                $val['order_title'] = $live_title ?: "未知直播";
            }
            //获取原价
            $val['old_price']  = D('ZyVideo','course')->where(['id'=>$val['live_id']])->getField('t_price');
        }
        //取得套餐名称
        if ($val['album_id']) {
            $url                = U('course/Album/view', array('id' => $val['album_id']));
            $album_title = getAlbumNameForID($val['album_id']);

            $val['album_title'] = getQuickLink($url,  mStr($album_title, 7), "未知套餐");
            //判断是否需要截取
            if($is_mstr == true){
                $val['order_title'] = $val['album_title'];
            }else{
                $val['order_title'] = $album_title ?: "未知套餐";
            }
        }

        //取得课程名称
        if ($val['classes_id']) {
            //获取原价
            $val['old_price']  = D('ZyVideo','course')->where(['id'=>$val['classes_id']])->getField('t_price');
            $url                = U('course/Classes/view', array('id' => $val['classes_id']));
            $val['video_title'] = getVideoNameForID($val['classes_id']);
            if($val['course_hour_id']){
                $course_hour_title = D('VideoSection','course')->findVideoSectionInfo($val['course_hour_id'],'title')['title'];
            }
            //判断是否需要截取
            if($is_mstr == true){
                $course_hour_title = $course_hour_title ?  " - 课时：" . mStr($course_hour_title, 7) : '';
            }else{
                $course_hour_title = $course_hour_title ?  " - 课时：" . $course_hour_title : '';
            }
            $val['classes_id'] = getQuickLink($url, mStr($val['video_title'],7), "未知课程") . $course_hour_title;
            //判断是否需要截取
            if($is_mstr == true){
                $val['order_title'] = $val['classes_id'];
            }else{
                $val['order_title'] = $val['video_title'] ? $val['video_title'].$course_hour_title : "未知课程";
            }
        }

        //价格和折扣
        $val['old_price']     = '<span style="text-decoration:line-through;">￥' . $val['old_price'] . '</span>';
        $val['price']         = '<span style="color:red">￥' . $val['price'] . '</span>';
        $val['discount_type'] = $discount_type[$val['discount_type']];
        if ($val['discount_type'] > 0) {
            $val['discount'] = $val['discount'] . '折';
        } else {
            $val['discount'] = '-';
        }


        //购买时间
        $val['ctime'] = date('Y/m/d H:i', $val["ctime"]);

        return $val;
    }

    /**
     * 线下课管理
     */
    public function meetingcourse()
    {
        $this->assign('pageTitle', '线下课管理');
        // 管理分页项目
        $this->pageKeyList  = array('id', 'uid', 'video_title', 'teacher_name', 'price', 'pay_status', 'learn_status', 'ctime', 'DOACTION');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_teacher')");
        $this->pageButton[] = array('title' => "彻底删除", 'onclick' => "admin.realDeleteOrders('zy_order_teacher')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'video_id', 'teacher_name', 'startTime', 'endTime');

        if (OPEN_SCHOOL && !$this->school_id) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_title']);
            array_splice($this->searchKey, 4, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
            $this->opt['mhm_id'] = array('0' => '请选择');
            if ($school) {
                $this->opt['mhm_id'] += $school;
            }
        }

        // 数据的格式化
        $order = 'id desc';
        $list  = $this->_getmeetList();

        $this->_listpk     = 'id';
        $this->allSelected = true;
        array_values($list);
        $this->displayList($list);
    }

    /***
     * @param $type
     * @param $limit
     * @param $order
     * @return mixed
     * 获取线下课列表
     */
    private function _getmeetList()
    {
        if (isset($_POST)) {
            $_POST['id'] && $map['id']             = intval(t($_POST['id']));
            if($_POST['teacher_name']){
                $tids = M("zy_teacher")->where("name like" . "'%" . $_POST["teacher_name"] . "%'")->getField("id,id");
                $map['tid'] = ['in', $tids];
            }
            $_POST['is_del']   && $map['is_del']   = intval(t($_POST['is_del']));
            $_POST['uid']      && $map['uid']      = array('in', t((string) $_POST['uid']));
            $_POST['video_id'] && $map['video_id'] = intval(t($_POST['video_id']));
            //开始时间
            if (!empty($_POST['startTime'])) {
                $map['ctime'] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'] = array('lt', strtotime($_POST['endTime']));
            }
        }
        //$map['is_del'] = 0;

        if ($this->school_id) {
            $map['mhm_id'] = $this->school_id;
        } else if (OPEN_SCHOOL && !$this->school_id) {
            $_POST['mhm_id'] && $map['mhm_id']  = intval(t($_POST['mhm_id']));
        }

        $list = M('zy_order_teacher')->where($map)->order("ctime DESC")->findPage(20);
        foreach ($list['data'] as $key => &$val) {
            $val['ctime']        = date('Y-m-d H:i:s', $val["ctime"]);
            $val['uid']          = getUserSpace($val['uid'], null, '_blank');
            $val['title']        = M('event')->where(array('id' => $val['row_id']))->getField('title');
            $val['teacher_name'] = M('zy_teacher')->where('id=' . $val['tid'])->getField('name');
            $val['time_limit']   = date('Y-m-d H:i:s', $val['time_limit']);
            $course              = M('zy_teacher_course')->where('course_id=' . $val['video_id'])->field("course_name,course_price,mhm_id")->find();
            if (OPEN_SCHOOL) {
                //课程所属机构信息
                $school           = D('School', 'school')->getSchoolFindStrByMap(array('id' => $course['mhm_id']), 'title,doadmin');
                $val['mhm_title'] = getQuickLink(getDomain($school['doadmin']), $school['title'], "平台");
            }
            //课程信息
            $url                = U('course/LineClass/view', array('id' => $val['video_id']));
            $val['video_title'] = getQuickLink($url, mStr($course['course_name'],10), "未知线下课程");

            //讲师信息
            $url                 = U('classroom/Teacher/view', array('id' => $val['tid']));
            $val['teacher_name'] = getQuickLink($url, $val['teacher_name'], "未知讲师");

            if ($val['pay_status'] == 1) {
                $val['pay_status'] = "<span style='color: red;'>未支付</span>";
            } else if ($val['pay_status'] == 2) {
                $val['pay_status'] = "<span style='color: #9c9c9c;'>已取消</span>";
            } else if ($val['pay_status'] == 3) {
                $val['pay_status'] = "<span style='color: green;'>已支付</span>";
            } else if ($val['pay_status'] == 4) {
                $val['pay_status'] = "<span style='color: darkmagenta;'>申请退款</span>";
            } else if ($val['pay_status'] == 5) {
                $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
            } else if ($val['pay_status'] == 6) {
                $val['pay_status'] = "<span style='color: red;'>申请退款驳回</span>";
            }
            if ($val['learn_status'] == 1) {
                $val['learn_status'] = "<span style='color: #3695ff;'>待完成</span>";
            } else if ($val['learn_status'] == 2) {
                $val['learn_status'] = "<span style='color: green;'>已完成</span>";
            } else {
                $val['learn_status'] = "<span style='color: #9c9c9c;'>未开始</span>";
            }

            $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_teacher', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            if(!$this->school_id){
                $val['DOACTION']    .= " | <a href='javascript:;' onclick='admin.realDeleteOrders(\"zy_order_teacher\",{$val['id']})'>彻底删除</a>";
            }

        }
        unset($val);
        $this->assign('pageTitle', '线下课管理');
        $this->_listpk     = 'id';
        $this->allSelected = true;
        return $list;
    }

    /**
     * 考试管理
     */
    public function exams()
    {
        $this->assign('pageTitle', '考试管理');
        // 管理分页项目
        $this->pageKeyList  = array('id', 'uid', 'paper_title', 'pay_price', 'pay_status', 'ctime', 'DOACTION');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('exams_paper_order')");
        $this->pageButton[] = array('title' => "彻底删除", 'onclick' => "admin.realDeleteOrders('exams_paper_order')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'paper_id', 'startTime', 'endTime');

        //平台数据处理
        if (OPEN_SCHOOL && !$this->school_id) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_title']);
            array_splice($this->searchKey, 4, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
            $this->opt['mhm_id'] = array('0' => '请选择');
            if ($school) {
                $this->opt['mhm_id'] += $school;
            }
        }
        // 数据的格式化
        $order = 'id desc';
        $list  = $this->_getexamsList();

        $this->_listpk     = 'id';
        $this->allSelected = true;
        array_values($list);
        $this->displayList($list);
    }

    /***
     * @param $type
     * @param $limit
     * @param $order
     * @return mixed
     * 获取考试列表
     */
    private function _getexamsList()
    {
        if (isset($_POST)) {
            $_POST['id'] && $map['id']             = intval(t($_POST['id']));
            $_POST['uid']      && $map['uid']      = array('in', t((string) $_POST['uid']));
            $_POST['paper_id'] && $map['paper_id'] = intval(t($_POST['paper_id']));
            if (!empty($_POST['startTime']) && !empty($_POST['endTime'])) {
                // 时间区间条件
                $map['ctime'] = array('BETWEEN', array(strtotime($_POST['startTime']),
                    strtotime($_POST['endTime'])));
            } else if (!empty($_POST['startTime'])) {
                // 时间大于条件
                $map['ctime'] = array('gt', strtotime($_POST['startTime']));
            } elseif (!empty($_POST['endTime'])) {
                // 时间小于条件
                $map['ctime'] = array('lt', strtotime($_POST['endTime']));
            }

        }
        //$map['is_del'] = 0;
        if ($this->school_id) {
            $map['mhm_id'] = $this->school_id;
        } else if (OPEN_SCHOOL && !$this->school_id) {
            $_POST['mhm_id'] && $map['mhm_id']  = intval(t($_POST['mhm_id']));
        }

        $list = M('exams_paper_order')->where($map)->order("ctime DESC")->findPage(20);
        foreach ($list['data'] as $key => &$val) {
            $val['ctime']       = date('Y-m-d H:i:s', $val["ctime"]);
            $val['uid']         = getUserSpace($val['uid'], null, '_blank');
            $paper              = D('ExamsPaper', 'exams')->where('exams_paper_id=' . $val['paper_id'])->field("exams_paper_title,exams_module_id")->find();
            //试卷信息
            $url                = U('exams/Index/paper',['c'=>0,'module_id'=>$paper['exams_module_id']]);
            $val['paper_title'] = getQuickLink($url, mStr($paper['exams_paper_title'],10), "未知考试");
            if (OPEN_SCHOOL) {
                //试卷所属机构信息
                $school           = D('School', 'school')->getSchoolFindStrByMap(array('id' => $val['mhm_id']), 'title,doadmin');
                $val['mhm_title'] = getQuickLink(getDomain($school['doadmin']), $school['title'], "平台");
            }

            if ($val['pay_status'] == 1) {
                $val['pay_status'] = "<span style='color: red;'>未支付</span>";
            } else if ($val['pay_status'] == 2) {
                $val['pay_status'] = "<span style='color: #9c9c9c;'>已取消</span>";
            } else if ($val['pay_status'] == 3) {
                $val['pay_status'] = "<span style='color: green;'>已支付</span>";
            } else if ($val['pay_status'] == 4) {
                $val['pay_status'] = "<span style='color: darkmagenta;'>申请退款</span>";
            } else if ($val['pay_status'] == 5) {
                $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
            } else if ($val['pay_status'] == 6) {
                $val['pay_status'] = "<span style='color: red;'>申请退款驳回</span>";
            }

            if(!$this->school_id){
                $val['DOACTION']    = "<a href='javascript:;' onclick='admin.realDeleteOrders(\"exams_paper_order\",{$val['id']})'>彻底删除</a>";
            }

        }
        unset($val);
        return $list;
    }

    /**
     * 批量删除订单操作
     */
    public function delOrders()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $where['id'] = array('in', $ids);
        $type        = t($_POST['type']);

        if(t($_POST['del']) == 'real'){
            $res = M($type)->where($where)->delete();
        } else {
            $data['is_del'] = 1;
            $res = M($type)->where($where)->save($data);
        }

        if ($res !== false) {
            //记录日志
            $name = getUsername($this->mid);
            switch ($type) {
                case 'zy_order_album':
                    $title = '套餐订单';
                    break;
                case 'zy_order_live':
                    $title = '直播订单';
                    break;
                case 'zy_order_teacher':
                    $title = '线下课订单';
                    break;
                case 'exams_paper_order':
                    $title = '考试订单';
                    break;
                default:
                    $title = '点播订单';
                    break;
            }
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    /**
     * 数据显示格式化
     * @param $val 一个结果集数组
     * @return array
     */
    protected function formatTeacherData($val)
    {
        //学习状态
        $learn_status = array('未开始', '学习中', '已完成');
        if ($val['pay_status'] == 1) {
            $val['pay_status'] = "<span style='color: red;'>未支付</span>";
        } else if ($val['pay_status'] == 2) {
            $val['pay_status'] = "<span style='color: #9c9c9c;'>已取消</span>";
        } else if ($val['pay_status'] == 3) {
            $val['pay_status'] = "<span style='color: green;'>已支付</span>";
        } else if ($val['pay_status'] == 4) {
            $val['pay_status'] = "<span style='color: darkmagenta;'>申请退款</span>";
        } else if ($val['pay_status'] == 5) {
            $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
        } else if ($val['pay_status'] == 6) {
            $val['pay_status'] = "<span style='color: red;'>申请退款驳回</span>";
        }
        if (OPEN_SCHOOL) {
            //课程所属机构信息
            $s_map['id']      = $val['mhm_id'];
            $school           = D('School', 'school')->getSchoolFindStrByMap($s_map, 'title,doadmin');
            $val['mhm_title'] = getQuickLink(getDomain($school['doadmin']), $school['title'], "平台");
        }
        //购买用户
        $val['uid'] = getUserSpace($val['uid'], null, '_blank');
        //课程学习状态
        $val['learn_status'] = $learn_status[$val['learn_status']];
        //取得课程名称
        $val['course_name'] = M('zy_teacher_course')->where('course_id=' . $val['video_id'])->getField("course_name");
        $url                = U('course/LineClass/view', array('id' => $val['video_id']));
        $val['order_title'] = getQuickLink($url, $val['course_name'], "未知课程");
        //价格和折扣
        $val['price'] = '<span style="color:red">￥' . $val['price'] . '</span>';
        //购买时间
        $val['ctime'] = date('Y-m-d H:i:s', $val["ctime"]);

        return $val;
    }

    /**
     * 导出
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function export()
    {
        $this->pageKeyList = ['type', 'pay_status', 'id_section'];
        if ($this->open_school) {
            array_splice($this->pageKeyList, 0, 0, ['mhm_id']);
            $school    = D('School', 'school')->getAllSchol('', 'id,title');
            $school[0] = '全部';
            ksort($school);
            $this->opt['mhm_id'] = $school;
        }
        $this->opt['type']       = ['order_course' => '点播订单', 'order_live' => '直播订单', 'order_classes' => '班级订单', 'order_album' => '套餐订单', 'order_teacher' => '线下课订单', 'order_exams' => '考试订单'];
        $this->opt['pay_status'] = [-1 => '全部', 1 => '未支付', 2 => '已取消', 3 => '已支付', 4 => '申请退款', 5 => '退款成功', 6 => '申请退款驳回', 7 => '已失效'];
        $this->savePostUrl       = U('classroom/AdminOrder/doExport');
        $this->submitAlias = '导出';
        $this->displayConfig();
    }

    /**
     * 处理导出
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function doExport()
    {
        if (!$_POST) {
            header('HTTP/1.1 401 Unauthorized');
            header('status: 401 Unauthorized');
        }

        $map = [];
        (isset($_POST['pay_status']) && $_POST['pay_status'] != -1) && $map['pay_status'] = intval($_POST['pay_status']);
        (isset($_POST['mhm_id']) && $_POST['mhm_id'] != 0) && $map['mhm_id']              = intval($_POST['mhm_id']);
        if (OPEN_SCHOOL && $this->school_id > 0) {
            $map['mhm_id'] = $this->school_id;
        }
        //id区间
        (isset($_POST['id_section']) && $_POST['id_section'] != 0) && $id  = t($_POST['id_section']);
        $ids = explode(',',$id);
        if(count($ids) == 2 && $ids[1] - $ids[0] <= 5000){
            $map['id'] = ['between',[$ids[0],$ids[1]]];
        }else if(count($ids) == 1 || $ids[1] - $ids[0] > 5000){
            $map['id'] = ['between',[$ids[0],$ids[0]+5000]];
        }

        $type     = $_POST['type'];
        if($type == 'order_exams'){
            $table = M('exams_paper_order');
        }else{
            $table = M('zy_' . $type);
        }
        $listData = $table->where($map)->order('id desc')->select();
        if (!$listData) {
            $this->error("暂无订单可导出");
        }

        if ($listData) {
            switch ($type) {
                case 'order_course':
                    $xlsCell = [
                        ['id', '订单ID'],
                        ['uid', '购买用户'],
                        ['order_title', '课程名'],
                        ['old_price', '原价'],
                        ['discount', '折扣'],
                        ['discount_type', '折扣类型'],
                        ['price', '订单价格'],
                        ['pay_status', '订单状态'],
                        ['learn_status', '学习状态'],
                        ['term', '课程订单有效天数'],
                        ['time_limit', '有效期至'],
                        ['ctime', '订单生成时间'],
                    ];
                    //整理数据列表
                    foreach ($listData as $key => $val) {
                        $val = $this->formatData($val,false);
                        if ($val['term'] == 0) {
                            $val['term']       = "不限";
                            $val['time_limit'] = "永久";
                        } else {
                            $val['time_limit'] = date('Y-m-d H:i:s', $val['time_limit']);
                        }
                        $listData[$key] = $val;
                    }
                    break;
                case 'order_live':
                    $xlsCell = [
                        ['id', '订单ID'],
                        ['uid', '购买用户'],
                        ['live_id', '直播课程ID'],
                        ['order_title', '直播课程名称'],
                        ['old_price', '原价'],
                        ['discount', '折扣'],
                        ['discount_type', '折扣类型'],
                        ['price', '订单价格'],
                        ['pay_status', '订单状态'],
                        ['learn_status', '学习状态'],
                        ['ctime', '订单生成时间'],
                    ];
                    //整理数据列表
                    foreach ($listData as $key => $val) {
                        $val            = $this->formatData($val,false);
                        $listData[$key] = $val;
                    }
                    break;
                case 'order_classes':
                    $xlsCell = [
                        ['id', '订单ID'],
                        ['uid', '购买用户'],
                        ['order_title', '班级课程名'],
                        ['old_price', '原价'],
                        ['discount', '折扣'],
                        ['discount_type', '折扣类型'],
                        ['price', '订单价格'],
                        ['pay_status', '订单状态'],
                        ['learn_status', '学习状态'],
                        ['term', '课程订单有效天数'],
                        ['time_limit', '有效期至'],
                        ['ctime', '订单生成时间'],
                    ];
                    //整理数据列表
                    foreach ($listData as $key => $val) {
                        $val = $this->formatData($val,false);
                        if ($val['term'] == 0) {
                            $val['term']       = "不限";
                            $val['time_limit'] = "永久";
                        } else {
                            $val['time_limit'] = date('Y-m-d H:i:s', $val['time_limit']);
                        }
                        $listData[$key] = $val;
                    }
                    break;
                case 'order_album':
                    $xlsCell = [
                        ['id', '订单ID'],
                        ['uid', '购买用户'],
                        ['album_id', '套餐ID'],
                        ['order_title', '套餐名称'],
                        ['old_price', '原价'],
                        ['discount', '折扣'],
                        ['discount_type', '折扣类型'],
                        ['price', '订单价格'],
                        ['pay_status', '订单状态'],
                        ['learn_status', '学习状态'],
                        ['ctime', '订单生成时间'],
                    ];
                    //整理数据列表
                    foreach ($listData as $key => $val) {
                        $val            = $this->formatData($val,false);
                        $listData[$key] = $val;
                    }
                    break;
                case 'order_teacher':
                    $xlsCell = [
                        ['id', '订单ID'],
                        ['uid', '购买用户'],
                        ['video_title', '线下课程名称'],
                        ['teacher_name', '讲师名称'],
                        ['price', '订单价格'],
                        ['pay_status', '订单状态'],
                        ['learn_status', '学习状态'],
                        ['ctime', '订单生成时间'],
                    ];
                    foreach ($listData as $key => &$val) {
                        $val['ctime']  = date('Y-m-d H:i:s', $val["ctime"]);
                        $val['uid']    = getUserSpace($val['uid'], null, '_blank');
                        $val['teacher_name'] = M('zy_teacher')->where('id=' . $val['tid'])->getField('name');
                        $course              = M('zy_teacher_course')->where('course_id=' . $val['video_id'])->field("course_name,mhm_id")->find();
                        if (OPEN_SCHOOL) {
                            //课程所属机构信息
                            $school                  = D('School', 'school')->getSchoolFindStrByMap(array('id' => $course['mhm_id']), 'title,doadmin');
                            $val['mhm_title'] = getQuickLink(getDomain($school['doadmin']), $school['title'], "平台");
                        }
                        //课程信息
                        $url                       = U('course/LineClass/view', array('id' => $val['video_id']));
                        $val['video_title'] = getQuickLink($url, $course['course_name'], "未知线下课程");

                        //讲师信息
                        $url                        = U('classroom/Teacher/view', array('id' => $val['tid']));
                        $val['teacher_name'] = getQuickLink($url, $val['teacher_name'], "未知讲师");

                        if ($val['pay_status'] == 1) {
                            $val['pay_status'] = "<span style='color: red;'>未支付</span>";
                        } else if ($val['pay_status'] == 2) {
                            $val['pay_status'] = "<span style='color: #9c9c9c;'>已取消</span>";
                        } else if ($val['pay_status'] == 3) {
                            $val['pay_status'] = "<span style='color: green;'>已支付</span>";
                        } else if ($val['pay_status'] == 4) {
                            $val['pay_status'] = "<span style='color: darkmagenta;'>申请退款</span>";
                        } else if ($val['pay_status'] == 5) {
                            $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
                        } else if ($val['pay_status'] == 6) {
                            $val['pay_status'] = "<span style='color: red;'>申请退款驳回</span>";
                        }
                        if ($val['learn_status'] == 1) {
                            $val['learn_status'] = "<span style='color: #3695ff;'>待完成</span>";
                        } else if ($val['learn_status'] == 2) {
                            $val['learn_status'] = "<span style='color: green;'>已完成</span>";
                        } else {
                            $val['learn_status'] = "<span style='color: #9c9c9c;'>未开始</span>";
                        }

                    }
                    unset($val);
                    break;
                case 'order_exams':
                    $xlsCell = [
                        ['id', '订单ID'],
                        ['uid', '购买用户'],
                        ['paper_title', '试卷名称'],
                        ['pay_price', '订单价格'],
                        ['pay_status', '订单状态'],
                        ['ctime', '订单生成时间'],
                    ];
                    foreach ($listData as $key => &$val) {
                        $val['ctime']  = date('Y-m-d H:i:s', $val["ctime"]);
                        $val['uid']    = getUserSpace($val['uid'], null, '_blank');
                        $exams         = D('ExamsPaper', 'exams')->where('exams_paper_id=' . $val['paper_id'])->field("exams_paper_title,mhm_id")->find();
                        if (OPEN_SCHOOL) {
                            //课程所属机构信息
                            $school                  = D('School', 'school')->getSchoolFindStrByMap(array('id' => $val['mhm_id']), 'title,doadmin');
                            $val['mhm_title'] = getQuickLink(getDomain($school['doadmin']), $school['title'], "平台");
                        }
                        //课程信息
                        $val['paper_title'] = $exams['exams_paper_title'];

                        if ($val['pay_status'] == 1) {
                            $val['pay_status'] = "<span style='color: red;'>未支付</span>";
                        } else if ($val['pay_status'] == 2) {
                            $val['pay_status'] = "<span style='color: #9c9c9c;'>已取消</span>";
                        } else if ($val['pay_status'] == 3) {
                            $val['pay_status'] = "<span style='color: green;'>已支付</span>";
                        } else if ($val['pay_status'] == 4) {
                            $val['pay_status'] = "<span style='color: darkmagenta;'>申请退款</span>";
                        } else if ($val['pay_status'] == 5) {
                            $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
                        } else if ($val['pay_status'] == 6) {
                            $val['pay_status'] = "<span style='color: red;'>申请退款驳回</span>";
                        }

                        //处理纯数字名称
                        $val['paper_title']    = (string) $val['paper_title'] . '　';
                    }
                    unset($val);
                    break;
            }
        }
        if (OPEN_SCHOOL) {
            array_splice($xlsCell, 4, 0, [['mhm_title', '所属机构']]);
        }

        $type_arr = ['order_course' => '点播订单', 'order_live' => '直播订单', 'order_classes' => '班级订单', 'order_album' => '套餐订单', 'order_teacher' => '线下课订单', 'order_exams' => '考试订单'];

        model('Excel')->export("{$type_arr[$type]}订单信息导出", $xlsCell, $listData);

    }

}
