<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 云课堂(限时打折)后台配置
 * 1.限时打折管理
 * @version CY1.0
 */
class AdminDiscountAction extends AdministratorAction
{
    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
    }

    //套餐列表
    public function index()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageKeyList  = array('event_id', 'course_title', 'course_type', 'event_price', 'status_txt', 'start_time', 'end_time', 'create_time', 'DOACTION');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delEvents()");

        $this->searchKey     = array('id', 'course_type' );
        $this->opt['course_type'] = [0 => '不限',1 => '点播', 2 => '直播', 3 => '套餐'];
        $this->searchPostUrl = U('classroom/AdminDiscount/index');

        $this->_listpk = 'event_id';
        $listData = $this->_getData(20, 0);
        $this->displayList($listData);
    }

    //添加活动
    public function addEvent()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageKeyList = array('start_time', 'end_time','course_type','video_category','course_id', 'event_price','status');
        $this->notEmpty = array('course_id', 'course_type', 'event_price');

        ob_start();
        echo W('CategoryLevel', array('table' => 'zy_currency_category', 'id' => 'video_level'));
        $output_video = ob_get_contents();
        ob_end_clean();
        //$html   = $this->fetch("album");

        $this->opt['course_type']   = [1 => '点播', 2 => '直播', 3 => '套餐'];//4 => '线下课'
        $this->opt['status']        = [0 => '禁用', 1 => '开启'];

        $this->onload[]             = 'admin.hideCategory(1)';
       
        $this->savePostUrl = U('classroom/AdminDiscount/doAddEvent');
        $data['course_type'] = 1;
        //$data['course_id']   = $html;
        $data['video_category']  = $output_video;
        $this->displayConfig($data);
    }

    /**
     * 编辑套餐
     */
    public function editEvent()
    {
        $id = $_GET['id'];
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageTitle['editEvent'] = '编辑';
        $this->pageTab[]              = array('title' => '编辑', 'tabHash' => 'editEvent', 'url' => U('classroom/AdminDiscount/editEvent', ['id'=>$id]));
        $this->pageKeyList = array('id','start_time', 'end_time','course_type','course_title', 'event_price', 'status');
        $this->notEmpty = array('course_id', 'course_type', 'event_price');

        $this->opt['status']        = [0 => '禁用', 1 => '开启'];

        // 查询数据
        $data = D('ZyCourseEvents', 'classroom')->where(['event_id'=>$id])->find();

        switch ($data['course_type']) {
            case 3:
                $type = '套餐';
                $course_title = D('Album','course')->where(['id'=>$data['course_id']])->getField('album_title');
                break;
            default:
                if($data['course_type'] == 1){
                    $type = '点播';
                }else{
                    $type = '直播';
                }
                $course_title = D('ZyVideo','course')->where(['id'=>$data['course_id']])->getField('video_title');
                break;
        }
        $data['course_type']    = $type;
        $data['course_title']   = $course_title;
        $data['start_time']     = date('Y-m-d H:i:s',$data['start_time']);
        $data['end_time']       = date('Y-m-d H:i:s',$data['end_time']);
        $data['id']             = $id;

        $this->savePostUrl = U('classroom/AdminDiscount/doAddEvent', 'id=' . $id);
        $this->displayConfig($data);
    }

    //添加套餐操作
    public function doAddEvent()
    {
        $id = $_GET['id'];
        $post = $_POST;
        if($post['id'] != $id){
            $post['id'] = $id;
        }
        if (!$post['course_type'] && !$post['id']) {
            $this->error('请选择活动课程类型');
        }
        if (!$post['vids'] && !$post['id']) {
            $this->error('请选择活动课程');
        }
        if ($post['event_price'] <= 0) {
            $this->error('活动折扣必须大于0');
        }
        if ($post['event_price'] > 10 || $post['event_price'] < 0) {
            $this->error('请输入0-10的数字');
        }
        if (empty($post['start_time'])) {
            $this->error('请选择活动开始时间');
        }
        if (empty($post['end_time'])) {
            $this->error('请选择活动结束时间');
        }
        $data['start_time'] = $post['start_time'] ? strtotime($post['start_time']) : 0; //开始时间
        $data['end_time']   = $post['end_time'] ? strtotime($post['end_time']) : 0; //结束时间
        // if ($data['start_time'] < time()) {
        //     $this->error('开始时间不能小于当前时间');
        // }
        if ($data['end_time'] < time()) {
            $this->error('结束时间不能小于当前时间');
        }

        //数据整理
        $data['event_type']     = 1;
        $data['event_price']    = round($post['event_price'],2);
        $data['status']         = intval($post['status']);

        if ($post['id']) {
            $data['update_time'] = time();
            $result = D('ZyCourseEvents', 'classroom')->where(['event_id'=>$post['id']])->data($data)->save();
        } else {
            $data['course_type'] = intval($post['course_type']);
            $data['create_time'] = $data['update_time'] = time();
            //课程id处理
            $video_ids           = $post['vids'];//explode(',' , trim($post['video_ids'] ,',' ) );
            if(count($video_ids) > 1){
                $add_count   = 0;
                foreach ($video_ids as $key => $val) {
                    $data['course_id']  = $val;
                    $res         = D('ZyCourseEvents', 'classroom')->data($data)->add();
                    if($res){
                        $add_count++;
                    }
                }
                unset($val);
                if ($add_count > 0) {
                    $result = 1;
                } else {
                    $result = false;
                }
            }else{
                $add_count   = 1;
                $data['course_id']  = $video_ids[0];
                $result             = D('ZyCourseEvents', 'classroom')->data($data)->add();
            }            
        }

        if ($result !== false) {
            unset($data);
            if ($post['id']) {
                $this->success('编辑成功');
            } else {
                $this->success('成功添加' . $add_count . '个活动');
            }
        } else {
            $this->error("系统错误，请稍后再试");
        }
    }


    //批量删除活动
    public function delEvents()
    {
        if (!$_POST['ids']) {
            exit(json_encode(array('status' => 0, 'info' => '请选择要删除的活动')));
        }
        
        if($_POST['event_type'] == 3){
            foreach ($_POST['ids'] as $id) {
                $data = D('ZyCourseEvents', 'classroom')->where(['event_id'=>$id])->find();
                $can  = D('ZyCourseEvents', 'classroom')->canAsbDelOrEdit($data);
                if($can['can_del']){
                    $ids[] = $id;
                }
            }
            $ids = implode(",", $ids);
        }else{
            $ids = implode(",", $_POST['ids']);
        }

        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $where['event_id'] = array('in', $ids);
        
        $res = D('ZyCourseEvents', 'classroom')->where($where)->delete();
        if ($res !== false) {
            //记录日志
            /*if ($data['is_del'] == 1) {
                $name  = getUsername($this->mid);
                $title = '套餐';
                LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            }*/
            exit(json_encode(array('status' => 1, 'info' => '操作成功')));
        } else {
            exit(json_encode(array('status' => 0, 'info' => '操作失败')));
        }
    }

    //获取套餐数据
    private function _getData($limit = 20, $is_del)
    {
        if (isset($_POST)) {
            $_POST['id'] && $map['event_id']             = intval($_POST['id']);
            //$_POST['album_title'] && $map['album_title'] = array('like', '%' . t($_POST['album_title']) . '%');
            $_POST['course_type'] && $map['course_type'] = intval($_POST['course_type']);
        }
        $map['event_type'] = 1;

        $list = D('ZyCourseEvents', 'classroom')->where($map)->order('event_id desc')->findPage($limit);

        foreach ($list['data'] as &$val) {
            switch ($val['course_type']) {
                case 3:
                    $type = '套餐';
                    $course_title = D('Album','course')->where(['id'=>$val['course_id']])->getField('album_title');
                    $url = U('course/Album/view', ['id' => $val['course_id']]);
                    break;
                case 4:
                    $type = '线下课';
                    $course_title = M('zy_teacher_course')->where(['course_id'=>$val['course_id']])->getField('course_name');
                    break;
                default:
                    if($val['course_type'] == 1){
                        $type = '点播';
                        $url = U('course/Video/view', ['id' => $val['course_id'],'is_look'=>1]);
                    }else{
                        $type = '直播';
                        $url = U('live/Index/view', ['id' => $val['course_id'],'is_look'=>1]);
                    }
                    $course_title = D('ZyVideo','course')->where(['id'=>$val['course_id']])->getField('video_title');
                    break;
            }
            $val['course_type'] = $type;
            $val['course_title'] = getQuickLink($url, mStr($course_title, 20), '未知课程');
            
            $val['event_price']  = $val['event_price'] . '折';
            $val['status_txt']   = $val['status'] ? '正常' : '禁用';
            $val['start_time']   = date("Y-m-d H:i:s", $val['start_time']);
            $val['end_time']     = date("Y-m-d H:i:s", $val['end_time']);
            $val['create_time']  = date("Y-m-d H:i:s", $val['create_time']);

            $val['DOACTION'] = '<a href="' . U('classroom/AdminDiscount/editEvent', array('id' => $val['event_id'], 'tabHash' => 'editEvent')) . '">编辑</a> | ';
            $val['DOACTION'] .= '<a onclick="admin.delEvents(' . $val['event_id'] . ');" href="javascript:void(0)">删除</a>';
        }
        unset($val);
        return $list;
    }

    //批量删除活动
    public function choiceVideo()
    {
        // if (!$_POST['ids']) {
        //     exit(json_encode(array('status' => 0, 'info' => '请选择要删除的活动')));
        // }
        
        $type = intval($_POST['type']);

        if($type == 3){
            ob_start();
            echo W('CategoryLevel', array('table' => 'zy_currency_category', 'id' => 'package_level'));
            $output = ob_get_contents();
            ob_end_clean();
        }        
        exit(json_encode(array('status' => 1, 'html' => $output)));
        
    }

    //获取课程列表
    /*public function seachVideo(){
        $key   = t($_POST['key']);
        $type  = intval($_POST['type']);

        $time  = time();
        switch ($type) {
            case 3:
                $table = D('Album', 'course');
                $where = " status=1 AND is_del=0 AND album_title like '%$key%' ";
                $field = 'id,album_title';
                break;
            case 4:
                $table = M('zy_teacher_course');
                $where = "is_del=0 AND is_activity=1 AND uctime>1558774166 AND course_name like  '%$key%'";
                $field = 'course_id,course_name';
                break;
            default:
                $table = D('ZyVideo', 'course');
                $where = "is_del=0 AND is_activity IN (1,5,6,7) AND uctime>$time AND listingtime<$time AND video_title like  '%$key%' AND type=".$type;
                $field = 'id,video_title';
                break;
        }

        $videolist = $table->where($where)->field($field)->select();
        foreach($videolist as $k=>$v){
            if($type == 3){
                $videolist[$k]['video_title'] = $v['album_title'];
            }else if($type == 4){
                $videolist[$k]['id']          = $v['course_id'];
                $videolist[$k]['video_title'] = $v['course_name'];
            }
        }
        $this->assign("list",$videolist);

        $html = $this->fetch("seachVideo");
        echo json_encode($html);exit;
    }*/

    public function seachVideo(){
        $category   = t($_POST['category']);
        $type  = intval($_POST['type']);
        $p     = intval($_POST['p']) ?: 1;
        if($p > 1){
            $_REQUEST['p'] = $p;
        }

        $time  = time();
        switch ($type) {
            case 3:
                $table = D('Album', 'course');
                $where = " status=1 AND is_del=0 ";
                $where .= " AND album_category like '%,$category,%'";
                $field = 'id,album_title';
                break;
            default:
                $table = D('ZyVideo', 'course');
                $where = "is_del=0 AND is_activity IN (1,5,6,7) AND uctime>$time AND listingtime<$time AND type=".$type;
                $where .= " AND fullcategorypath like '%,$category,%'";
                $field = 'id,video_title';
                break;
        }

        $videolist = $table->where($where)->field($field)->order('ctime desc')->findPage(20);
        foreach($videolist['data'] as $k=>$v){
            if($type == 3){
                $videolist['data'][$k]['video_title'] = $v['album_title'];
            }else if($type == 4){
                $videolist['data'][$k]['id']          = $v['course_id'];
                $videolist['data'][$k]['video_title'] = $v['course_name'];
            }
        }
        $this->assign("list",$videolist['data']);
        $this->assign("data",$videolist);
        $this->assign("p",$p);

        $html = $this->fetch("seachVideo");
        //echo json_encode($html);exit;
        exit(json_encode(array('status' => 1, 'html' => $html)));
    }

    // 检查课程是否参与活动
    public function checkVideo(){
        $vid   = intval($_POST['vid']);
        $type  = intval($_POST['type']);
        $start_time  = t($_POST['start_time']);
        $end_time    = t($_POST['end_time']);

        $start_time  = $start_time ? strtotime($start_time) : time(); //开始时间
        $end_time    = $end_time ? strtotime($end_time) : 0; //结束时间

        $map = [
            'course_id'     => $vid,
            'course_type'   => $type,
            'start_time'    => $start_time,
            'end_time'      => $end_time,
        ];
        $res = D('ZyCourseEvents','classroom')->isExistEvents($map);

        $status = $res == true ? 0 : 1; 
        $info   = $status == 0 ? '该课程已有活动，请重新选择' : '';
        exit(json_encode(array('status' => $status, 'info' => $info)));
    }

    /**
     * 套餐后台管理菜单
     * @return void
     */
    private function _initCourseListAdminMenu()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('classroom/AdminDiscount/index'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addEvent', 'url' => U('classroom/AdminDiscount/addEvent'));
    }

    /**
     * 套餐后台的标题
     */
    private function _initCourseListAdminTitle()
    {
        $this->pageTitle['index']    = '列表';
        $this->pageTitle['addAlbum'] = '添加';
    }

}
