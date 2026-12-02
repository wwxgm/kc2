<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 订单管理
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */

class AdminApplirefundAction extends AdministratorAction
{

    //课程订单模型对象
    protected $order = null;

    /**
     * 初始化，配置页面标题；创建模型对象
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->pageTab[] = array('title' => '点播订单', 'tabHash' => 'index', 'url' => U('classroom/AdminApplirefund/index'));
        $this->pageTab[] = array('title' => '直播订单', 'tabHash' => 'live', 'url' => U('classroom/AdminApplirefund/live'));
        $this->pageTab[] = array('title' => '班级订单', 'tabHash' => 'classes', 'url' => U('classroom/AdminApplirefund/classes'));
        $this->pageTab[] = array('title' => '套餐订单', 'tabHash' => 'album', 'url' => U('classroom/AdminApplirefund/album'));
        $this->pageTab[] = array('title' => '线下课订单', 'tabHash' => 'teachercourse', 'url' => U('classroom/AdminApplirefund/teachercourse'));
        $this->pageTab[] = array('title' => '考试订单', 'tabHash' => 'exams', 'url' => U('classroom/AdminApplirefund/exams'));

        $this->pageTitle['index'] = '点播订单 - 申请退款交易记录';
        $this->pageTitle['album'] = '套餐订单 - 申请退款交易记录';
        $this->pageTitle['live']  = '直播课堂订单 - 申请退款交易记录';

        $this->pageTitle['teachercourse'] = '线下课订单 - 交易记录';
        $this->pageTitle['exams']         = '考试订单 - 申请退款交易记录';

        //默认搜索提交地址
        $this->searchPostUrl = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME, array('tabHash' => ACTION_NAME));

        //实例化模型
        $this->order = D('ZyOrderCourse');
    }

    /**
     * 课程订单列表
     */
    public function index()
    {
        //显示字段
        $this->pageKeyList = array(
            'id', 'uid', 'video_id', 'old_price', 'discount',
            'discount_type', 'price', 'album_title', 'pay_status', 'learn_status', 'term', 'time_limit', 'ctime', 'DOACTION',
        );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_course')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'video_id', 'order_album_id', 'startTime', 'endTime');
        if ($this->open_school) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_id', 'mhm_title']);
            array_splice($this->searchKey, 4, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = $school;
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
                $map['ctime'][] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'][] = array('lt', strtotime($_POST['endTime']));
            }
        }
        $map['pay_status'] = array('in', array(4, 5, 6));

        $order = 'id desc';
        //取得数据列表
        $listData = M('zy_order_course')->where($map)->order($order)->findPage(15);
        //整理数据列表
        foreach ($listData['data'] as $key => $val) {

            $val['DOACTION']             = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_course', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $type                        = "course";
            $val                         = $this->formatData($val, $type);
            $val['time_limit']           = $val['term'] ? date('Y-m-d H:i:s', $val['time_limit']) : "-";
            $val['term'] ?: $val['term'] = "永久有效";
            $listData['data'][$key]      = $val;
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
        //搜索字段
        $this->searchKey = array('id', 'uid', 'album_id', 'startTime', 'endTime');
        if ($this->open_school) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_title']);
            array_splice($this->searchKey, 3, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = $school;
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
            if ($this->open_school && !empty($_POST['mhm_id'])) {
                $map['mhm_id'] = $_POST['mhm_id'];
            }
            //开始时间
            if (!empty($_POST['startTime'])) {
                $map['ctime'][] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'][] = array('lt', strtotime($_POST['endTime']));
            }
        }
        $map['pay_status'] = array('in', array(4, 5, 6));
        //取得数据列表
        $listData = M('zy_order_album')->where($map)->order('ctime DESC,id DESC')->findPage();
        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $s_map['id']                     = $val['mhm_id'];
            $listData['data'][$key]['ctime'] = date('Y-m-d H:i:s', $val["ctime"]);
            $val['DOACTION']                 = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_album', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $type                            = "album";
            $val                             = $this->formatData($val, $type);

            $listData['data'][$key]                = $val;
            $listData['data'][$key]['album_title'] = getAlbumNameForID($val['album_id']);
            $url                                   = U('course/Album/view', array('id' => $val['album_id']));
            $listData['data'][$key]['album_title'] = getQuickLink($url, $listData['data'][$key]['album_title'], "未知套餐");
        }
        $this->displayList($listData);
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
            'discount_type', 'price', 'pay_status', 'learn_status', 'ctime', 'DOACTION',
        );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_live')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'live_id', 'startTime', 'endTime');
        if ($this->open_school) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_id', 'mhm_title']);
            array_splice($this->searchKey, 3, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = $school;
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
            if ($this->open_school && !empty($_POST['mhm_id'])) {
                $map['mhm_id'] = $_POST['mhm_id'];
            }
            //开始时间
            if (!empty($_POST['startTime'])) {
                $map['ctime'][] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'][] = array('lt', strtotime($_POST['endTime']));
            }
        }
        $map['pay_status'] = array('in', array(4, 5, 6));
        //取得数据列表
        $listData = M('zy_order_live')->where($map)->order('ctime DESC,id DESC')->findPage(20);

        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $s_map['id']                     = $val['mhm_id'];
            $listData['data'][$key]['ctime'] = date('Y-m-d H:i:s', $val["ctime"]);
            $val['DOACTION']                 = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_live', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $type                            = "live";
            $val                             = $this->formatData($val, $type);

            $listData['data'][$key]               = $val;
            $listData['data'][$key]['live_title'] = M('zy_video')->where(array('id' => $val['live_id']))->getField('video_title');
            $url                                  = U('live/Index/view', array('id' => $val['live_id']));
            if ($val['course_hour_id']) {
                $course_hour_title = mStr(D('Live', 'live')->findLiveSectionInfo($val['course_hour_id'], 'subject')['subject'], 10);
            }
            $course_hour_title                    = $course_hour_title ? " - 课时：" . $course_hour_title : '';
            $listData['data'][$key]['live_title'] = getQuickLink($url, mStr($listData['data'][$key]['live_title'], 10), "未知直播") . $course_hour_title;
        }
        $this->displayList($listData);
    }
/**
 * 班级课订单列表
 */
    public function classes()
    {
        //显示字段
        $this->pageKeyList = array(
            'id', 'uid', 'classes_id', 'old_price', 'discount',
            'discount_type', 'price', 'pay_status', 'learn_status', 'term', 'time_limit', 'ctime', 'DOACTION',
        );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_classes')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'classes_id', 'startTime', 'endTime');
        if ($this->open_school) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_title']);
            array_splice($this->searchKey, 3, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = $school;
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
                $map['ctime'][] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'][] = array('lt', strtotime($_POST['endTime']));
            }
        }
        $map['pay_status'] = array('in', array(4, 5, 6));

        $order = 'id desc';
        //取得数据列表
        $listData = M('zy_order_classes')->where($map)->order($order)->findPage(15);
        //整理数据列表
        foreach ($listData['data'] as $key => $val) {

            $val['DOACTION']             = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_classes', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $val                         = $this->formatData($val, 'classes');
            $val['time_limit']           = $val['term'] ? date('Y-m-d H:i:s', $val['time_limit']) : "-";
            $val['term'] ?: $val['term'] = "永久有效";
            $listData['data'][$key]      = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 线下课订单列表
     * @return void
     */
    public function teachercourse()
    {
        //显示字段
        $this->pageKeyList = array(
            'id', 'uid', 'video_title', 'price', 'pay_status', 'learn_status', 'ctime', 'DOACTION',
        );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delOrders('zy_order_teacher')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'video_id', 'startTime', 'endTime');
        if ($this->open_school) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_title']);
            array_splice($this->searchKey, 3, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = $school;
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
            if (!empty($_POST['video_id'])) {
                $map['video_id'] = $_POST['video_id'];
            }
            //机构ID
            if ($this->open_school && !empty($_POST['mhm_id'])) {
                $map['mhm_id'] = $_POST['mhm_id'];
            }
            //开始时间
            if (!empty($_POST['startTime'])) {
                $map['ctime'][] = array('gt', strtotime($_POST['startTime']));
            }
            //结束时间
            if (!empty($_POST['endTime'])) {
                $map['ctime'][] = array('lt', strtotime($_POST['endTime']));
            }
        }
        $map['pay_status'] = array('in', array(4, 5, 6));
        //取得数据列表
        $listData = M('zy_order_teacher')->where($map)->order('ctime DESC,id DESC')->findPage(20);

        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $s_map['id']                     = $val['mhm_id'];
            $listData['data'][$key]['ctime'] = date('Y-m-d H:i:s', $val["ctime"]);
            $val['DOACTION']                 = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'zy_order_teacher', 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            //学习状态
            $learn_status = array('未开始', '学习中', '已完成');
            if ($val['pay_status'] == 4) {
                $val['pay_status'] = "<span style='color: darkmagenta;'>申请退款</span>";
                $val['DOACTION']   = '<a href="javascript:void(0)" onclick="admin.doThroughAudit(' . $val['id'] . ',\'teacher\')">通过</a> - ';
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doOverruleAudit(' . $val['id'] . ',\'teacher\')">驳回</a>  ';
            } else if ($val['pay_status'] == 5) {
                $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
            } else if ($val['pay_status'] == 6) {
                $val['pay_status'] = "<span style='color: red;'>申请退款驳回</span>";
            }
            if ($this->open_school) {
                //课程所属机构信息
                $school           = D('School', 'school')->getSchoolFindStrByMap($s_map, 'title,doadmin');
                $val['mhm_title'] = getQuickLink(getDomain($school['doadmin']), $school['title'], "未知机构");
            }
            //购买用户
            $val['uid'] = getUserSpace($val['uid'], null, '_blank');
            //课程学习状态
            $val['learn_status'] = $learn_status[$val['learn_status']];
            //取得课程名称
            $url                = U('course/LineClass/view', array('id' => $val['video_id']));
            $video_title        = D('ZyLineClass', 'course')->getLineclassTitleById($val['video_id']);
            $val['video_title'] = getQuickLink($url, $video_title, "未知课程");
            // //购买时间
            $val['ctime'] = date('Y-m-d H:i:s', $val["ctime"]);

            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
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
        //搜索字段
        $this->searchKey = array('id', 'uid', 'paper_id', 'startTime', 'endTime');

        // 数据的格式化
        $order             = 'id desc';
        $map['pay_status'] = array('in', array(4, 5, 6));
        if (isset($_POST)) {
            $_POST['id'] && $map['id']             = intval(t($_POST['id']));
            $_POST['uid'] && $map['uid']           = array('in', t((string) $_POST['uid']));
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

        $list = M('exams_paper_order')->where($map)->order("ctime DESC")->findPage(20);
        foreach ($list['data'] as $key => &$val) {
            $val['ctime'] = date('Y-m-d H:i:s', $val["ctime"]);
            $val['uid']   = getUserSpace($val['uid'], null, '_blank');
            $paper        = D('ExamsPaper', 'exams')->where('exams_paper_id=' . $val['paper_id'])->field("exams_paper_title,exams_module_id")->find();
            //试卷信息
            $url                = U('exams/Index/paper', ['c' => 0, 'module_id' => $paper['exams_module_id']]);
            $val['paper_title'] = getQuickLink($url, mStr($paper['exams_paper_title'], 10), "未知考试");

            $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'], 'type' => 'exams_paper_order', 'tabHash' => 'viewOrder')) . '">查看详细</a>';

            if ($val['pay_status'] == 4) {
                $val['pay_status'] = "<span style='color: darkmagenta;'>申请退款</span>";
                $val['DOACTION']   = '<a href="javascript:void(0)" onclick="admin.doThroughAudit(' . $val['id'] . ',\'exams\')">通过</a> - ';
                $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doOverruleAudit(' . $val['id'] . ',\'exams\')">驳回</a>  ';
            } else if ($val['pay_status'] == 5) {
                $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
            } else if ($val['pay_status'] == 6) {
                $val['pay_status'] = "<span style='color: red;'>申请退款驳回</span>";
            }

        }
        unset($val);

        $this->_listpk     = 'id';
        $this->allSelected = true;
        array_values($list);
        $this->displayList($list);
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

        $this->pageTab[] = array('title' => '查看课程订单-套餐订单ID:' . $_GET['id'], 'tabHash' => 'albumOrderList', 'url' => U('classroom/AdminApplirefund/albumOrderList', array('id' => $_GET['id'])));
        //页面按钮
        $this->pageButton[]                = array('title' => '&lt;&lt;&nbsp;返回来源页', 'onclick' => "admin.pageBack()");
        $this->pageTitle['albumOrderList'] = '套餐订单 - 查看课程订单';
        //取得套餐ID
        $albumId = D('ZyOrderCourse', 'course')->order_album->getAlbumIdById($_GET['id']);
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

    public function viewOrder()
    {
        //不允许更改
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $url = U(APP_NAME . '/' . MODULE_NAME . '/index');
            $this->redirect($url);
            exit;
        }

        $id = intval($_GET['id']);
        switch ($_GET['type']) {
            case 'zy_order_course':
                $type        = "点播";
                $refund_type = 0;
                $table       = "zy_order_course";
                break;
            case 'zy_order_album':
                $type        = "套餐";
                $refund_type = 1;
                $table       = "zy_order_album";
                break;
            case 'zy_order_live':
                $type        = "直播课程";
                $refund_type = 2;
                $table       = "zy_order_live";
                break;
            case 'zy_order_teacher':
                $type        = "线下课";
                $refund_type = 3;
                $table       = "zy_order_teacher";
                break;
            case 'exams_paper_order':
                $type        = "考试";
                $refund_type = 4;
                $table       = "exams_paper_order";
                break;
            case 'zy_order_classes':
                $type        = "班级";
                $refund_type = 6;
                $table       = "zy_order_classes";
                break;
            default;
        }

        $this->pageTab[] = array('title' => '查看' . $type . '退款-ID:' . $_GET['id'], 'tabHash' => 'viewOrder', 'url' => U('classroom/AdminApplirefund/viewOrder', array('id' => $id, 'type' => $_GET['type'])));
        //显示字段
        $this->pageKeyList = array('id', 'refund_type', 'refund_reason', 'refund_note', 'voucher', 'refund_status', 'ctime', 'htime');

        $order_info   = M($table)->where(['id' => $id])->field('price,rel_id')->find();
        $pay_type     = M('zy_recharge')->where(['pay_pass_num' => $order_info['rel_id']])->getField('pay_type');
        $data         = M('zy_order_refund')->where(['refund_type' => $refund_type, 'order_id' => $id])->find();
        $refundConfig = model('Xdata')->get('admin_Config:refundConfig');

        $data['refund_type'] = $type;

        $refund_reason_arr     = ['讲师不专业', '课程不是想学习的', "{$refundConfig['refund_numday']}天无理由退款", '其他原因'];
        $data['refund_reason'] = $refund_reason_arr[$data['refund_reason'] - 1];

        $pay_arr               = ['alipay' => '支付宝支付', 'wxpay' => '微信支付', 'app_wxpay' => '微信app支付', 'unionpay' => '银联支付', 'lcnpay' => '余额支付'];
        $data['pay_type']      = $pay_arr[$pay_type];
        $refund_status_arr     = ['0' => '等待审核', '1' => '审核通过', '2' => '审核驳回'];
        $data['refund_status'] = $refund_status_arr[$data['refund_status']];

        $data['ctime'] = date('Y-m-d H:i:s', $data["ctime"]);
        $data['htime'] = $data["htime"] ? date('Y-m-d H:i:s', $data["htime"]) : "暂未处理";

        $data['voucher'] = array_filter(explode('|', $data['voucher']));
        $voucher         = '';
        foreach ($data['voucher'] as $key => $value) {
            $voucher .= "<a href='" . U('widget/Upload/down', ['attach_id' => $value]) . "'><img src=" . getCover($value) . "></a><br/><br/>";
        }
        $data['voucher'] = $voucher;

        //点击按钮返回来源页面
        $this->submitAlias            = '返 回';
        $this->onsubmit               = 'admin.pageBack()';
        $this->pageTitle['viewOrder'] = $type . '订单  - 查看详细';
        $this->savePostUrl            = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME);

        $this->displayConfig($data);
    }

    /**
     * 数据显示格式化
     * @param $val 一个结果集数组
     * @return array
     */
    protected function formatData($val, $type)
    {
        //学习状态
        $learn_status = array('未开始', '学习中', '已完成');
        //折扣类型
        $discount_type = array('<span style="color:gray">无折扣</span>', '会员折扣', '限时优惠');
        //取得套餐订单的套餐ID
        if ($val['order_album_id'] > 0) {
            $url                = U('course/Album/view', array('id' => $val['order_album_id']));
            $val['album_title'] = getAlbumNameForID($val['order_album_id']);
            $val['album_title'] = getQuickLink($url, $val['album_title'], "未知套餐");
        } else {
            $val['album_title'] = ACTION_NAME == 'albumOrderList' ? '<span style=color:gray>单独购买</span>' : '-';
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
            $val['DOACTION']   = '<a href="javascript:void(0)" onclick="admin.doThroughAudit(' . $val['id'] . ',\'' . $type . '\')">通过</a> - ';
            $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doOverruleAudit(' . $val['id'] . ',\'' . $type . '\')">驳回</a>  ';

        } else if ($val['pay_status'] == 5) {
            $val['pay_status'] = "<span style='color: green;'>退款成功</span>";
        } else if ($val['pay_status'] == 6) {
            $val['pay_status'] = "<span style='color: red;'>申请退款驳回</span>";
        }
        if ($this->open_school) {
            //课程所属机构信息
            $school           = D('School', 'school')->getSchoolFindStrByMap($s_map, 'title,doadmin');
            $val['mhm_title'] = getQuickLink(getDomain($school['doadmin']), $school['title'], "未知机构");

        }
        //购买用户
        $val['uid'] = getUserSpace($val['uid'], null, '_blank');
        //课程学习状态
        $val['learn_status'] = $learn_status[$val['learn_status']];

        if ($val['course_hour_id']) {
            $course_hour_title = mStr(D('VideoSection', 'course')->findVideoSectionInfo($val['course_hour_id'], 'title')['title'], 18);
        }

        if ($type != 'classes') {
            //取得课程名称
            $url                = U('course/Video/view', array('id' => $val['video_id']));
            $course_hour_title  = $course_hour_title ? " - 课时：" . $course_hour_title : '';
            $val['video_title'] = getVideoNameForID($val['video_id']) . $course_hour_title;
            $val['video_id']    = getQuickLink($url, mStr($val['video_title'], 18), "未知课程");
        } else {
            //取得班级名称
            $url                  = U('course/Classes/view', array('id' => $val['classes_id']));
            $course_hour_title    = $course_hour_title ? " - 课时：" . $course_hour_title : '';
            $val['classes_title'] = getVideoNameForID($val['classes_id']) . $course_hour_title;
            $val['classes_id']    = getQuickLink($url, mStr($val['classes_title'], 18), "未知课程");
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
        //        $val['ctime'] = ACTION_NAME == 'viewOrder' ? date('Y-m-d H:i:s') : friendlyDate($val['ctime']);
        $val['ctime'] = date('Y-m-d H:i:s', $val["ctime"]);

        return $val;
    }

    /**
     * 订单通过窗口
     */
    public function doThroughAudit()
    {
        $refundConfig = model('Xdata')->get('admin_Config:refundConfig');

        $id         = $_GET['id'];
        $order_type = $_GET['type'];
        $field      = ',price';
        if ($order_type == 'course') {
            $data['refund_type'] = "0";
            $table               = "zy_order_course";
        } elseif ($order_type == 'album') {
            $data['refund_type'] = "1";
            $table               = "zy_order_album";
        } elseif ($order_type == 'live') {
            $data['refund_type'] = "2";
            $table               = "zy_order_live";
        } elseif ($order_type == 'teacher') {
            $data['refund_type'] = "3";
            $table               = "zy_order_teacher";
        } elseif ($order_type == 'classes') {
            $data['refund_type'] = "6";
            $table               = "zy_order_classes";
        }elseif ($order_type == 'exams') {
            $data['refund_type'] = "4";
            $table               = "exams_paper_order";
            $field               = ',pay_price';
        }
        $order_info = M($table)->where(['id' => $id])->field('rel_id' . $field)->find();
        $pay_type   = M('zy_recharge')->where(['pay_pass_num' => $order_info['rel_id']])->getField('pay_type');

        if ($pay_type == 'alipay') {
            $pay_type = '支付宝支付';
        } else if ($pay_type == 'wxpay') {
            $pay_type = '微信支付';
        } else if ($pay_type == 'app_wxpay') {
            $pay_type = '微信app支付';
        } else if ($pay_type == 'unionpay') {
            $pay_type = '银联支付';
        } else if ($pay_type == 'lcnpay') {
            $pay_type = '余额支付';
        }

        $data            = M('zy_order_refund')->where(['order_id' => $id, 'refund_type' => $data['refund_type']])->find();
        $data['price']   = $order_info['price'] ?: $order_info['pay_price'];
        $data['voucher'] = array_filter(explode('|', $data['voucher']));

        $this->assign($data);
        $this->assign('pay_type', $pay_type);
        $this->assign('orderid', $id);
        $this->assign('refundConfig', $refundConfig);
        $this->assign('type', $order_type);
        $this->display();
    }

    /****
     * 订单驳回窗口
     */
    public function doOverruleAudit()
    {
        $id   = $_GET['id'];
        $type = $_GET['type'];
        $this->assign('id', $id);
        $this->assign('type', $type);
        $this->display();
    }

    /****
     * 申请退款通过-订单
     * 后期优化代码 可参照addons/job/assebmle/Check
     */
    public function doRefundOrderThrough()
    {
        $id         = $_POST['orderid'];
        $order_type = $_POST['type'];

        //根据类型判断订单相关信息
        if ($order_type == 'course') {
            $data['refund_type'] = "0";
            $table               = "zy_order_course";
            $field               = 'video_id';
            $field_hour          = ',course_hour_id';
            $note                = "课程：";
        } elseif ($order_type == 'album') {
            $data['refund_type'] = "1";
            $table               = "zy_order_album";
            $field               = 'album_id';
            $field_hour          = '';
            $note                = "套餐：";
        } elseif ($order_type == 'live') {
            $data['refund_type'] = "2";
            $table               = "zy_order_live";
            $field               = 'live_id';
            $field_hour          = ',course_hour_id';
            $note                = "直播课程：";
        } elseif ($order_type == 'teacher') {
            $data['refund_type'] = "3";
            $table               = "zy_order_teacher";
            $field               = 'video_id';
            $field_hour          = '';
            $note                = "线下课：";
        } elseif ($order_type == 'classes') {
            $data['refund_type'] = "6";
            $table               = "zy_order_classes";
            $field               = 'classes_id';
            $field_hour          = ',course_hour_id';
            $note                = "班级课：";
        }elseif ($order_type == 'exams') {
            $data['refund_type'] = "4";
            $table               = "exams_paper_order";
            $field               = 'paper_id';
            $field_hour          = '';
            $note                = "考试：";
        }
        $order_info    = M($table)->where('id =' . $id)->find();
        // ->field('id,uid,rel_id,pay_status,' . $field . $field_hour)
        $recharge_info = M('zy_recharge')->where(['pay_pass_num' => $order_info['rel_id']])->find();

        if ($recharge_info['pay_type'] == 'lcnpay') {
            $pay_order = $recharge_info['id'];
        } else {
            $pay_order = $recharge_info['pay_order'];
        }
        if (!$pay_order) {
            $this->mzError("查询退款订单记录失败");
        }
        if ($order_info['pay_status'] == 5) {
            $this->mzError("订单已经退款");
        }

        if ($recharge_info['pay_type'] == 'alipay') {
            //设置支付的Data信息
            $bizcontent = array(
                "refund_amount" => "{$recharge_info['money']}",
                "trade_no"      => "{$recharge_info['pay_order']}",
                "out_trade_no"  => "{$recharge_info['pay_pass_num']}",
            );
            if (!$bizcontent['trade_no']) {
                unset($bizcontent['trade_no']);
            }
            if (!$bizcontent['out_trade_no']) {
                unset($bizcontent['out_trade_no']);
            }
            $result = model('AliPay')->aliPayArouse($bizcontent, 'refund');

            $responseNode = str_replace(".", "_", $result[0]->getApiMethodName()) . "_response";
            $resultCode   = $result[1]->$responseNode->code;
            $htime        = strtotime($result[1]->$responseNode->gmt_refund_pay);
            if (!empty($resultCode) && $resultCode == 10000) {
                $refund_status = true;
            } else {
                $this->mzError($result[1]->$responseNode->sub_msg);
            }
        } elseif ($recharge_info['pay_type'] == 'wxpay' || $recharge_info['pay_type'] == 'app_wxpay') {
            $htime = time();
            //设置支付的Data信息
            $refund = [
                'refund_amount'  => $recharge_info['money'] * 100,
                "transaction_id" => "{$recharge_info['pay_order']}",
                "out_trade_no"   => "{$recharge_info['pay_pass_num']}",
                "out_refund_no"  => $htime,
            ];
            if (!$refund['transaction_id']) {
                unset($refund['out_trade_no']);
            }
            if (!$refund['out_trade_no']) {
                unset($refund['transaction_id']);
            }
            if ($recharge_info['pay_type'] == 'app_wxpay') {
                $from = 'api';
            }

            $response = model('WxPay')->wxRefund($refund, $from);

            if (($response['return_code'] == 'SUCCESS' && $response['result_code'] == 'SUCCESS') || $response['err_code_des'] == '订单已全额退款') {
                $refund_status = true;
            } else {
                $this->mzError($response['err_code_des']);
            }
        } elseif ($recharge_info['pay_type'] == 'lcnpay') {
            //退款返还余额并加相关流水
            $learnc = D('ZyLearnc', 'classroom')->recharge($recharge_info['uid'], $recharge_info['money']);

            if ($learnc) {
                if ($table == 'zy_order_course' || $table == 'zy_order_live') {
                    $note_title = M('zy_video')->where(array('id' => $order_info[$field]))->getField('video_title');
                } else if ($table == 'zy_order_album') {
                    $note_title = M('album')->where(array('id' => $order_info[$field]))->getField('album_title');
                } else if ($table == 'zy_order_teacher') {
                    $note_title = D('ZyLineClass', 'course')->getLineclassTitleById($order_info[$field]);
                } else if ($table == 'exams_paper_order') {
                    $note_title = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $order_info[$field]])->getField('exams_paper_title');
                }
                D('ZyLearnc', 'classroom')->addFlow($recharge_info['uid'], 1, $recharge_info['money'], $note . $note_title . '退款成功,退款余额：' . $recharge_info['money'], $order_info['id'], $table);

                $refund_status = true;
            } else {
                $refund_status = false;
            }
            $htime = time();
        }

        if ($order_info['course_hour_id'] && in_array($order_type,['course','classes'])) {
            $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($order_info['course_hour_id'], 'zy_video_section_id,title,vid,course_hour_price');
        } else if ($order_info['course_hour_id'] && $order_type == 'live') {
            $course_hour_info          = D('Live', 'live')->findLiveSectionInfo($order_info['course_hour_id'], 'id,subject,course_hour_price');
            $course_hour_info['title'] = $course_hour_info['subject'];
        }

        if ($refund_status) {
            // 修改订单支付状态
            M($table)->where('id =' . $id)->save(['pay_status' => 5]);
            M('zy_order_refund')->where(['order_id' => $id])->save(['refund_status' => 1, 'htime' => $htime]);
            // 套餐订单需要删除相应的课程订单状态
            if ($table == 'zy_order_album') {
                // 查询套餐内课程ID
                $vids = M('album_video_link')->where(['album_id' => $order_info['album_id']])->getField('id,video_id');
                $vids = implode(',', $vids);
                // 删除对应的课程订单状态
                $omap['uid']            = $order_info['uid'];
                $omap['video_id']       = ['in', $vids];
                $omap['order_album_id'] = $order_info['album_id'];
                M('zy_order_course')->where($omap)->delete();
                unset($omap['video_id']);
                $omap['live_id'] = ['in', $vids];
                M('zy_order_live')->where($omap)->delete();
            }

            $map['uid'] = intval($order_info['uid']); //购买用户ID
            $map['vid'] = intval($order_info[$field]);
            if ($field_hour != '') {
                $map['section_id'] = $order_info['course_hour_id'];
            }
            $map['status'] = 1;
            if ($table == "zy_order_live") {
                $map['lid'] = $map['vid'];
                unset($map['vid']);
            }
            if ($table == "zy_order_album") {
                $map['aid'] = $map['vid'];
                unset($map['vid']);
            }

            // if(!$course_hour_info){
            //添加多条流水记录 并给扣除用户分成 通知购买用户
            if ($table != 'exams_paper_order') {
                D('ZySplit', 'classroom')->addVideoFlows($map, 0, $table);
            }
            // }

            if ($order_type == 'course') {
                $video_info = M('zy_video')->where(array('id' => $order_info['video_id']))->getField('video_title');
            } elseif ($order_type == 'album') {
                $video_info = M('album')->where(array('id' => $order_info['album_id']))->getField('album_title');
            } elseif ($order_type == 'live') {
                $video_info = M('zy_video')->where(array('id' => $order_info['live_id']))->getField('video_title');
            } elseif ($order_type == 'teacher') {
                $video_info = D('ZyLineClass', 'course')->getLineclassTitleById($order_info['video_id']);
            } elseif ($order_type == 'classes') {
                $video_info = M('zy_video')->where(array('id' => $order_info['classes_id']))->getField('video_title');
            } elseif ($order_type == 'exams') {
                $info       = "考试";
                $video_info = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $order_info['paper_id']])->getField('exams_paper_title');
            }
            $s['uid']   = $order_info['uid'];
            $s['title'] = "{$note}：{$video_info} 退款成功";
            if ($course_hour_info) {
                $s['body'] = "您购买的{$note}-课时：{$video_info} -  {$course_hour_info['title']} 退款成功。届时，您将无法继续学习该{$note}，欢迎您再次购买";
            } else {
                $s['body'] = "您购买的{$note}：{$video_info} 退款成功。届时，您将无法继续学习该{$note}，欢迎您再次购买";
            }
            $s['ctime'] = time();
            model('Notify')->sendMessage($s);

            if ($course_hour_info) {
                $this->mzSuccess("退款成功");
            }
            //积分操作
            if ($order_type == 'course') {
                $credit = M('credit_setting')->where(array('id' => 41, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $otype = 7;
                    $note  = '课程退款扣除的积分';
                    $uid   = M('zy_order_course')->where('id =' . $id)->getField('uid');
                }
            }
            if ($order_type == 'album') {
                $credit = M('credit_setting')->where(array('id' => 43, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $otype = 7;
                    $note  = '套餐退款扣除的积分';
                    $uid   = M('zy_order_album')->where('id =' . $id)->getField('uid');
                }
            }
            if ($order_type == 'live') {
                $credit = M('credit_setting')->where(array('id' => 42, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $otype = 7;
                    $note  = '直播退款扣除的积分';
                    $uid   = M('zy_order_live')->where('id =' . $id)->getField('uid');
                }
            }
            if ($order_type == 'teacher') {
                $credit = M('credit_setting')->where(array('id' => 57, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $otype = 7;
                    $note  = '线下课退款扣除的积分';
                    $uid   = M('zy_order_teacher')->where('id =' . $id)->getField('uid');
                }
            }

            model('Credit')->addUserCreditRule($uid, $otype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            // 砍价相关调整
            if($order_info['event_id']){
                $event_type = M('zy_course_events')->where(['event_id'=>$order_info['event_id']])->getField('event_type');
                if($event_type == 4){
                    M('zy_course_bargain')->where(['sponsor_uid'=>$uid, 'event_id'=>$order_info['event_id']])->delete();
                }
            }
            $this->mzSuccess("退款成功");
        } else {
            $this->mzError("退款失败");
        }
    }

    /****
     * 申请退款驳回-订单
     */
    public function doRefundOrderOverrule()
    {

        $id                  = $_POST['id'];
        $data['reject_info'] = $_POST['reason'];
        $data['pay_status']  = 6;
        $order_type          = t($_POST['type']);

        if ($order_type == 'course') {
            $refund_type = "0";
            $table       = "zy_order_course";
        } elseif ($order_type == 'album') {
            $refund_type = "1";
            $table       = "zy_order_album";
        } elseif ($order_type == 'live') {
            $refund_type = "2";
            $table       = "zy_order_live";
        } elseif ($order_type == 'teacher') {
            $refund_type = "3";
            $table       = "zy_order_teacher";
        } elseif ($order_type == 'exams') {
            $refund_type = "4";
            $table       = "exams_paper_order";
        } elseif ($order_type == 'classes') {
            $refund_type = "6";
            $table       = "zy_order_classes";
        }
        $res = M($table)->where('id =' . $id)->save($data);

        if ($res) {
            M('zy_order_refund')->where(['order_id' => $id, 'refund_type' => $refund_type])->save(['refund_status' => 2]);
            $this->success('驳回成功');
        } else {
            $this->error('驳回成功');
        }
    }

}
