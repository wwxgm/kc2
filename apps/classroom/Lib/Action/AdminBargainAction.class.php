<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 云课堂(砍价)后台配置
 * @version CY1.0
 */
class AdminBargainAction extends AdministratorAction
{
    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
    }

    //列表
    public function index()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageKeyList  = array('event_id', 'course_title', 'course_type', 'event_price', 'event_price_other', 'num', 'status_txt', 'start_time', 'end_time', 'create_time', 'DOACTION');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delEvents()");

        $this->searchKey     = array('id', 'course_type' );
        $this->opt['course_type'] = [0 => '不限',1 => '点播', 2 => '直播', 3 => '套餐'];
        $this->searchPostUrl = U('classroom/AdminBargain/index');

        $this->_listpk = 'event_id';
        $listData = $this->_getData(20, 0);
        $this->displayList($listData);
    }

    //添加活动
    public function addEvent()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageKeyList = array('start_time', 'end_time', 'course_type', 'video_category', 'course_id', 'event_price_other', 'num', 'status');
        $this->notEmpty    = array('course_id', 'course_type', 'event_price', 'event_price_other');

        $this->opt['course_type']   = [1 => '点播', 2 => '直播'];   // , 3 => '套餐'
        $this->opt['status']        = [0 => '禁用', 1 => '开启'];

        ob_start();
        echo W('CategoryLevel', array('table' => 'zy_currency_category', 'id' => 'video_level'));
        $output_video = ob_get_contents();
        ob_end_clean();

        $this->onload[]          = 'admin.hideCategory(1)';
        $this->savePostUrl       = U('classroom/AdminBargain/doAddEvent');
        $data['course_type']     = 1;
        $data['video_category']  = $output_video;
        $this->displayConfig($data);
    }

    /**
     * 编辑
     */
    public function editEvent()
    {
        $id = $_GET['id'];
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageTitle['editEvent'] = '编辑';
        $this->pageTab[]              = array('title' => '编辑', 'tabHash' => 'editEvent', 'url' => U('classroom/AdminBargain/editEvent', ['id'=>$id]));
        $this->pageKeyList   = array('start_time', 'end_time', 'course_type', 'course_title', 'event_price_other', 'num', 'status');
        $this->notEmpty      = array('course_id', 'course_type', 'event_price', 'event_price_other');
        $this->opt['status'] = [0 => '禁用', 1 => '开启'];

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
        $data['end_time']       = $data['end_time'] == 0?'':date('Y-m-d H:i:s',$data['end_time']);
        $ext_data               = json_decode($data['ext_data'] , true);
        $data['num']            = $ext_data['num'];
        $data['id']             = $id;
        $ext_data               = json_decode($data['ext_data'], true);
        $data['num']            = $ext_data['num'];
        $this->savePostUrl      = U('classroom/AdminBargain/doAddEvent', 'id=' . $id);
        $this->displayConfig($data);
    }

    //添加活动操作
    public function doAddEvent()
    {
        $id   = $_GET['id'];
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
        if ($post['event_price_other'] <= 0) {
            $this->error('砍价金额必须大于0');
        }
        if ($post['num'] <= 1) {
            $this->error('砍价人数必须大于1');
        }
        if (empty($post['start_time'])) {
            $this->error('请选择活动开始时间');
        }
        if (empty($post['end_time'])) {
            $this->error('请选择活动结束时间');
        }

        if($post['id'] && $post['start_time']){
            // 编辑
            $data['start_time'] = strtotime($post['start_time']);
        }else if(!$post['id']){
            // 添加
            $data['start_time'] = $post['start_time'] ? strtotime($post['start_time']) : time(); //开始时间
        }
        $data['end_time']   = $post['end_time'] ? strtotime($post['end_time']) : 0; //结束时间

        if ($data['end_time'] && $data['end_time'] < time()) {
            $this->error('结束时间不能小于当前时间');
        }
        $data['ext_data']   = json_encode(['num'=>$post['num']]);
        $data['event_type'] = 4;
        $data['status']     = intval($post['status']);

        $bargain_persent    = 0;
        $bargain_price      = $post['event_price_other'];
        if(substr($bargain_price,-1) == "%" && is_numeric(substr($bargain_price, 0, -1)) ){
            $bargain_persent = round(floatval($bargain_price)/100, 4);
        }
        !$bargain_persent && $data['event_price_other'] = round($bargain_price, 2);

        if ($post['id']) {
            $data['update_time'] = time();
            $vid                 = D('ZyCourseEvents', 'classroom')->where(['event_id'=>$post['id']])->getField('course_id');
            $price               = M('zy_video')->where(['id'=>$vid])->getField('t_price');
            $bargain_persent && $data['event_price_other'] = round($price*$bargain_persent, 2);
            if($data['event_price_other'] >= $price){
                $this->error('砍价金额必须小于课程价格');
            }
            $data['event_price'] = ($price*100 - $data['event_price_other']*100)/100; 
            // 已结束的砍价活动再编辑时删除未成功的砍价
            $etime  = D('ZyCourseEvents', 'classroom')->where(['event_id'=>$post['id']])->getField('end_time');
            $re_del = false;
            $result = false;
            if($etime < time()){
                $re_del = M('zy_course_bargain')->where(['event_id'=>$post['id'], 'done'=>0])->delete();
            }else{
                $re_del = true;
            }
            if(false !== $re_del){
                $result = D('ZyCourseEvents', 'classroom')->where(['event_id'=>$post['id']])->data($data)->save();
            }
        } else {
            $data['course_type'] = intval($post['course_type']);
            $data['create_time'] = $data['update_time'] = time();
            //课程id处理
            $video_ids           = $post['vids'];
            if(count($video_ids) > 1){
                $add_count   = 0;
                foreach ($video_ids as $key => $val) {
                    $data['course_id']   = $val;
                    $price               = M('zy_video')->where(['id'=>$val])->getField('t_price');
                    $bargain_persent && $data['event_price_other'] = round($price*$bargain_persent, 2);
                    if($data['event_price_other'] >= $price){
                        $this->error('砍价金额必须小于课程价格');
                    }
                    $data['event_price'] = ($price*100 - $data['event_price_other']*100)/100; 
                    $res                 = D('ZyCourseEvents', 'classroom')->data($data)->add();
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
                $add_count          = 1;
                $data['course_id']  = $video_ids[0];
                $price              = M('zy_video')->where(['id'=>$video_ids[0]])->getField('t_price');
                $bargain_persent && $data['event_price_other'] = round($price*$bargain_persent, 2);
                if($data['event_price_other'] >= $price){
                    $this->error('砍价金额必须小于课程价格');
                }
                $data['event_price'] = ($price*100 - $data['event_price_other']*100)/100;
                //检测课程是否已经有活动
                $result              = D('ZyCourseEvents', 'classroom')->data($data)->add();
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
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $where['event_id'] = array('in', $ids);

        $res = D('ZyCourseEvents', 'classroom')->where($where)->delete();
        if ($res !== false) {
            //记录日志
            $name  = getUsername($this->mid);
            $title = '活动';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);

            exit(json_encode(array('status' => 1, 'info' => '操作成功')));
        } else {
            exit(json_encode(array('status' => 0, 'info' => '操作失败')));
        }
    }

    //获取活动数据
    private function _getData($limit = 20, $is_del)
    {
        if (isset($_POST)) {
            $_POST['id']          && $map['event_id']    = intval($_POST['id']);
            $_POST['course_type'] && $map['course_type'] = intval($_POST['course_type']);
        }
        $map['event_type'] = 4;

        $list = D('ZyCourseEvents', 'classroom')->where($map)->order('event_id desc')->findPage($limit);

        foreach ($list['data'] as &$val) {
            if($val['course_type'] == 1){
                $type = '点播';
                $url = U('course/Video/view', ['id' => $val['course_id'],'is_look'=>1]);
            }else{
                $type = '直播';
                $url = U('live/Index/view', ['id' => $val['course_id'],'is_look'=>1]);
            }
            $course_title = D('ZyVideo','course')->where(['id'=>$val['course_id']])->getField('video_title');
            $not_done     = M('zy_course_bargain')->where(['event_id'=>$val['event_id'], 'done'=>0])->getField('id');
            $is_over      = $val['end_time'] == 0?0:($val['end_time']<time()?1:0);
            $val['course_type']       = $type;
            $val['course_title']      = getQuickLink($url, mStr($course_title, 15), '未知课程');
            $val['event_price']       = $val['event_price'] . '元';
            $val['event_price_other'] = $val['event_price_other'] . '元';
            $ext_data                 = json_decode($val['ext_data'], true);
            $val['num']               = $ext_data['num'] . "人";
            $val['status_txt']        = $val['status'] ? '正常' : '禁用';
            $val['start_time']        = date("Y/m/d H:i:s", $val['start_time']) ;
            $val['end_time']          = $val['end_time'] == 0?'不限':date("Y/m/d H:i:s", $val['end_time']);
            $val['create_time']       = date("Y/m/d H:i", $val['create_time']);
            $val['DOACTION']          = ($is_over || !$not_done) ? '<a href="' . U('classroom/AdminBargain/editEvent', array('id' => $val['event_id'], 'tabHash' => 'editEvent')) . '">编辑</a> | ' : "<a href='javascript:;' title='用户正在参与活动' style='color:gray;'>编辑</a> | ";
            $val['DOACTION'] .= '<a onclick="admin.delEvents(' . $val['event_id'] . ');" href="javascript:void(0)">删除</a>';
        }
        unset($val);
        return $list;
    }

    /**
     * 套餐后台管理菜单
     * @return void
     */
    private function _initCourseListAdminMenu()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('classroom/AdminBargain/index'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addEvent', 'url' => U('classroom/AdminBargain/addEvent'));
    }

    /**
     * 套餐后台的标题
     */
    private function _initCourseListAdminTitle()
    {
        $this->pageTitle['index']    = '列表';
        $this->pageTitle['addEvent'] = '添加';
    }

}
