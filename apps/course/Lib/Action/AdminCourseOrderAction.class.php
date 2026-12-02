<?php
namespace App\course\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
/**
 * 添加订单管理
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */


class AdminCourseOrderAction extends AdministratorAction {

    //课程订单模型对象
    protected $order = null;
    protected $live_order = null;

    /**
     * 初始化，配置页面标题；创建模型对象
     * @return void
     */
    public function _initialize() {
		//实例化模型
		$this->order = D('ZyOrderCourse');
		$this->live_order = D('ZyOrderCourse','course')->order_live;

		parent::_initialize();
    }

	protected function titleTab($type){
		if($type == 1){
			$this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminVideo/index'));
		} else if ($type == 2) {
			$this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('live/AdminLive/index'));
		} else if ($type == 3) {
			$this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminLineClass/index'));
		} else if ($type == 4) {
			$this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminAlbum/index'));
		}
		$this->pageTab[] = array('title' => '点播添加记录', 'tabHash' => 'index_', 'url' => U('course/AdminCourseOrder/index_'));
		$this->pageTab[] = array('title' => '直播添加记录', 'tabHash' => 'indexLive', 'url' => U('course/AdminCourseOrder/indexLive'));
		$this->pageTab[] = array('title' => '线下课添加记录', 'tabHash' => 'indexCourseLine', 'url' => U('course/AdminCourseOrder/indexCourseLine'));
		$this->pageTab[] = array('title' => '套餐课添加记录', 'tabHash' => 'indexAlbum', 'url' => U('course/AdminCourseOrder/indexAlbum'));
		// $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder'));
	}

    /**
     * 课程订单列表
     */
    public function index_()
    {
		$_REQUEST['tabHash'] = 'index_';

		$type = t($_GET['type']);

		if($type == 2){
			U('course/AdminCourseOrder/indexLive',['type'=>2],true);
		} else if($type == 3){
			U('course/AdminCourseOrder/indexCourseLine',['type'=>3],true);
		} else if($type == 4){
			U('course/AdminCourseOrder/indexAlbum',['type'=>4],true);
		}

		$this->titleTab(t($_GET['type']));

        //显示字段
        $this->pageKeyList = array( 'id', 'uid', 'video_id', 'old_price', 'discount', 'discount_type', 'price', 'learn_status', 'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'video_id');

        //where
        $map = array();
        if (!empty($_POST['id'])) {
            $map['id'] = $_POST['id'];
        } else {
            //根据用户查找
            if (!empty($_POST['uid'])) {
                $_POST['uid'] = t($_POST['uid']);
                $map['uid'] = array('in', $_POST['uid']);
            }
            //根据商家查找
            if (!empty($_POST['muid'])) {
                $_POST['muid'] = t($_POST['muid']);
                $map['muid'] = array('in', $_POST['muid']);
            }
            //课程ID
            if (!empty($_POST['video_id'])) {
                $map['video_id'] = $_POST['video_id'];
            }
            //专辑订单ID
            if (!empty($_POST['order_album_id'])) {
                $map['order_album_id'] = $_POST['order_album_id'];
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
        $map['discount_type'] = 4;
        if (OPEN_SCHOOL && $this->school_id){
            $map['mhm_id'] = $this->school_id;
        }
        //取得数据列表
        $listData = $this->order->where($map)->order('ctime DESC,id DESC')->findPage();
        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $val = $this->formatData($val,1);
            $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>1, 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $val['discount_type'] = '系统添加';
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 课程订单列表
     */
    public function indexLive()
    {
		$_REQUEST['tabHash'] = 'indexLive';

		$this->titleTab(t($_GET['type']));

        //显示字段
        $this->pageKeyList = array( 'id', 'uid', 'video_id', 'old_price', 'discount', 'discount_type', 'price', 'learn_status', 'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'video_id');

        //where
        $map = array();
        if (!empty($_POST['id'])) {
            $map['id'] = $_POST['id'];
        } else {
            //根据用户查找
            if (!empty($_POST['uid'])) {
                $_POST['uid'] = t($_POST['uid']);
                $map['uid'] = array('in', $_POST['uid']);
            }
            //课程ID
            if (!empty($_POST['video_id'])) {
                $map['live_id'] = $_POST['video_id'];
            }
        }
        $map['discount_type'] = 4;
        if (OPEN_SCHOOL && $this->school_id){
            $map['mhm_id'] = $this->school_id;
        }
        //取得数据列表
        $listData = $this->live_order->where($map)->order('ctime DESC,id DESC')->findPage();

        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
			$val['video_id'] = $val['live_id'];
            $val = $this->formatData($val,2);
            $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>2, 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $val['discount_type'] = '系统添加';
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 课程订单列表
     */
    public function indexCourseLine()
    {
		$_REQUEST['tabHash'] = 'indexCourseLine';

		$this->titleTab(t($_GET['type']));

        //显示字段
        $this->pageKeyList = array( 'id', 'uid', 'course_name', 'old_price', 'discount', 'discount_type', 'price', 'learn_status', 'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'video_id');

        //where
        $map = array();
        if (!empty($_POST['id'])) {
            $map['id'] = $_POST['id'];
        } else {
            //根据用户查找
            if (!empty($_POST['uid'])) {
                $_POST['uid'] = t($_POST['uid']);
                $map['uid'] = array('in', $_POST['uid']);
            }
            //课程ID
            if (!empty($_POST['video_id'])) {
                $map['video_id'] = $_POST['video_id'];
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
        $map['discount_type'] = 4;
        if (OPEN_SCHOOL && $this->school_id){
            $map['mhm_id'] = $this->school_id;
        }
        //取得数据列表
        $listData = M('zy_order_teacher')->where($map)->order('ctime DESC,id DESC')->findPage();
        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
			$course_line         = M('zy_teacher_course')->where(['course_id'=>$val['video_id']])->field('course_name,course_price')->find();
			$val['course_name']  = $course_line['course_name'];
			$val['old_price']    = $course_line['course_price'];
            $val                 = $this->formatData($val);
            $val['DOACTION']     = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>3, 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $val['discount_type'] = '系统添加';
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 课程订单列表
     */
    public function indexAlbum()
    {
		$_REQUEST['tabHash'] = 'indexAlbum';

		$this->titleTab(t($_GET['type']));

        //显示字段
        $this->pageKeyList = array( 'id', 'uid', 'video_id', 'discount', 'discount_type', 'price', 'learn_status', 'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        //搜索字段
        $this->searchKey = array('id', 'uid', 'video_id');

        //where
        $map = array();
        if (!empty($_POST['id'])) {
            $map['id'] = $_POST['id'];
        } else {
            //根据用户查找
            if (!empty($_POST['uid'])) {
                $_POST['uid'] = t($_POST['uid']);
                $map['uid'] = array('in', $_POST['uid']);
            }
            //课程ID
            if (!empty($_POST['video_id'])) {
				$map['album_id'] = $_POST['video_id'];
			}
        }
        $map['discount_type'] = 4;
        if (OPEN_SCHOOL && $this->school_id){
            $map['mhm_id'] = $this->school_id;
        }
        //取得数据列表
        $listData = M('zy_order_album')->where($map)->order('ctime DESC,id DESC')->findPage();
        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
			$val['video_id'] = M('album')->where(['id'=>$val['album_id']])->getField('album_title');
            $val             = $this->formatData($val,4);
            $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>4, 'tabHash' => 'viewOrder')) . '">查看详细</a>';
            $val['discount_type']   = '系统添加';
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    public function addCourseOrder(){
		$_REQUEST['tabHash'] = 'addCourseOrder';

        $id     = t($_GET['id']);
        $type   = t($_GET['type']);

		//$this->titleTab($type);
        switch ($type) {
            case 1:
                $this->pageTab[] = array('title' => '列表', 'tabHash' => 'courseUser', 'url' => U('course/AdminCourseOrder/courseUser' ,array('id'=>$id)));
                $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>1)));
                break;
            case 2:
                $this->pageTab[] = array('title' => '列表', 'tabHash' => 'liveUser', 'url' => U('course/AdminCourseOrder/liveUser' ,array('id'=>$id)));
                $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>2)));
                break;
            case 3:
                $this->pageTab[] = array('title' => '列表', 'tabHash' => 'classesUser', 'url' => U('course/AdminCourseOrder/classesUser' ,array('id'=>$id)));
                $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>3)));
                break;
            case 4:
                $this->pageTab[] = array('title' => '列表', 'tabHash' => 'albumUser', 'url' => U('course/AdminCourseOrder/albumUser' ,array('id'=>$id)));
                $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>4)));
                break;
            case 5:
                $this->pageTab[] = array('title' => '列表', 'tabHash' => 'lineUser', 'url' => U('course/AdminCourseOrder/lineUser' ,array('id'=>$id)));
                $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>5)));
                break;
            default:
                $this->pageTab[] = array('title' => '列表', 'tabHash' => 'courseUser', 'url' => U('course/AdminCourseOrder/courseUser' ,array('id'=>$id)));
                $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>1)));
                break;
        }
        // 前端搜索用户时 限制用户所属机构，包括 被赠送的机构 和 代理机构
        $this_school = 0;

        if($type == 4){
            //套餐课
			$album_data = D('Album')->where(['id'=>$id])->field('id,status,is_del,album_title,mhm_id')->find();

			if (!$album_data)$this->error("套餐课程不存在");
			if ($album_data['status'] == 0) $this->error("套餐课程待审核");
			if ($album_data['is_del'] == 1) $this->error("套餐课程被禁用");
			$this->assign($album_data);
			$this->assign('video_title',$album_data['album_title']);
            $this->assign('act','albumUser');
            // 课程所属机构不等于当前机构（一般情况是被赠送机构和代理机构），此时传入当前机构参数，从而限制前端搜索
            if ($album_data['mhm_id'] !== $this->school_id) {
                $this_school = $this->school_id;
            }
		} else if ($type == 5) {
            //线下课
			$line_class = D('ZyLineClass','course')->where(['course_id'=>$id])->field('course_id,course_name,is_activity,is_del')->find();

			if (!$line_class)$this->error("线下课程不存在");
			if ($line_class['is_activity'] == 0) $this->error("线下课程待审核");
			if ($line_class['is_del'] == 1) $this->error("线下课程被禁用");

			$this->assign('id',$line_class['course_id']);
			$this->assign('video_title',$line_class['course_name']);
            $this->assign('act','lineUser');
		} else {
            //点播或直播或班级
			$videores = M('zy_video')->where(['id'=>$id])->field('id,video_title,video_binfo,listingtime,uctime,is_activity,type,mhm_id')->find();

			if (!$videores)$this->error("课程不存在");
			if ($videores['is_activity'] == 0) $this->error("课程待审核");
			if ($videores['is_del'] == 1) $this->error("课程被禁用");
			//if ($videores['listingtime'] > time()) $this->error("课程未上架");
			//if ($videores['uctime'] < time()) $this->error("课程已下架");
            // 课程所属机构不等于当前机构（一般情况是被赠送机构和代理机构），此时传入当前机构参数，从而限制前端搜索
            if ($videores['mhm_id'] !== $this->school_id) {
                $this_school = $this->school_id;
            }
			$this->assign($videores);
			$type = $videores['type'];
            if($type == 1){
                $this->assign('act','courseUser');
            }elseif($type == 2){
                $this->assign('act','liveUser');
            }else{
                $this->assign('act','classesUser');
            }
            
		}
        $mhm_id     = is_school($this->mid) ?: 0;
        $is_agent   = OPEN_SCHOOL ? D('School', 'school')->isAgent($this->school_id) : 0;
        // 暂时代理机构不使用用户组，若使用，将$mhm_id替换为$defaultSchoolId
        // $is_agent && $defaultSchoolId = D('School', 'school')->getDefaultSchol('id');
        $user_group = $is_agent ? [] : M('user_group')->where( 'mhm_id='. $mhm_id)->findAll();
		$this->assign('type',$type);
		$this->assign('pattern',1);
        $this->assign('is_agent',$is_agent);
        $this->assign('user_group', $user_group);
        $this->assign('this_school', $this_school);
        $this->display();
    }

    public function seachCourse(){
        $key = $_POST['key'];

        $time  = time();
        $where = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time AND video_title like  '%$key%'";

        $videolist = D('ZyVideo')->where($where)->field('id,video_title')->select();

        $this->assign("list",$videolist);
        $this->assign("type",1);

        $html = $this->fetch("seachCourse");
        echo json_encode($html);exit;
    }

    public function doCourseOrder(){
        $video_id = trim($_POST['video_ids'],',');
        if(!$video_id){
            $this->ajaxReturn('',"请选择课程",0);
        }

		$type = t($_POST['course_type']);
        // 限制用户所属机构，包括 被赠送的机构 和 代理机构
        $this_school = $_POST['this_school'] ? : 0;

		if ($type == 5){
			$line_class = D('ZyLineClass','course')->where(['course_id'=>$video_id])->field('course_id,course_name,course_price,mhm_id,teacher_id,is_activity,is_del')->find();

			if (!$line_class)$this->error("线下课程不存在");
			if ($line_class['is_activity'] == 0) $this->error("线下课程待审核");
			if ($line_class['is_del'] == 1) $this->error("线下课程被禁用");
		} else if ($type == 4){
			$album = D('Album')->where(['id'=>$video_id])->field('id,status,is_del,album_title,price,mhm_id')->find();

			if (!$album)$this->error("套餐课程不存在");
			if ($album['status'] == 0) $this->error("套餐课程待审核");
			if ($album['is_del'] == 1) $this->error("套餐课程被禁用");
		} else {
			//取得课程
			$video = M('zy_video')->where(array('id' => $video_id,))->field("id,uid,video_title,teacher_id,v_price,t_price,mhm_id,vip_level,uctime,listingtime,endtime,starttime,limit_discount,mhm_id,term,type,is_del,is_activity")->find();

			if (!$video){$this->ajaxReturn('',"课程不存在",0);}
			if ($video['is_activity'] == 0) {$this->ajaxReturn('',"课程待审核",0);}
			if ($video['is_del'] == 1) {$this->ajaxReturn('',"课程被禁用",0);}
			//if ($video['listingtime'] > time()) {$this->ajaxReturn('',"课程未上架",0);}
			//if ($video['uctime'] < time()) {$this->ajaxReturn('',"课程已下架",0);}

			$type = $video['type'];
		}

        if($_POST['pattern'] == 1){
            if(!t($_POST['uids']) && !t($_POST['file_ids'])){
                $this->ajaxReturn('',"请选择用户",0);
            }
            $uids = array_filter(explode(',',$_POST['uids']));
        }else if($_POST['pattern'] == 2){
            if(!t($_POST['user_group'])){
                $this->ajaxReturn('',"请选择用户组",0);
            }
            $uids = getSubByKey ( D ( 'user_group_link' )->where ( 'user_group_id=' . intval ( $_POST ['user_group'] ) )->findAll (), 'uid' );
        }else if($_POST['pattern'] == 3){
            if(!t($_POST['file_ids'])){
                $this->ajaxReturn('',"请上传导入附件",0);
            }
            //用户导入操作
            $attach_id = trim($_POST['file_ids'], '|') ?: 0;
            if ($attach_id) {
                $attach = model('Attach')->getAttachById($attach_id);
                if (!in_array($attach['extension'], ['xls', 'xlsx'])) {
                    $this->error('请重新上传导入附件');
                } else {
                    //检测文件是否存在
                    $file_path   = implode(DIRECTORY_SEPARATOR, array(SITE_PATH, 'data', 'upload', $attach['save_path'] . $attach['save_name']));
                    $excel       = model('Excel')->import($file_path,false);
                    $sheet = $excel->getActiveSheet(0);
                    $data = $sheet->toArray();
                    $list = []; // 储存成功添加用户的ID
                    $add_count   = 0;
                    $total_count = 0;
                    $user_data   = [];
                    if (!empty($data)) {
                        foreach ($data as $key => $value) {
                            if ($key > 0) {
                                $total_count++;

                                unset($user_map);
                                //查询用户
                                if($value[0]){
                                    $user_map['uname'] = $value[0];
                                }else{
                                    $user_map['phone'] = $value[1];
                                }
                                $this_school && $user_map['mhm_id'] = $this_school;
                                $user_uid = model('User')->where($user_map)->getField('uid');
                                if($user_uid){
                                    $user_data[$key] = $user_uid;
                                    $add_count++;
                                }
                            }
                        }
                    }
                    if ($add_count > 0) {
                        $uids = $user_data;
                        //去重处理
                        $uids = array_unique($uids);
                    } else {
                        $this->ajaxReturn('',"请重新上传用户",0);
                    }
                }
            }
        }

		$time = time();

		$is_buy_status = false;
        // 代理机构代理金额检测
        $is_agent   = OPEN_SCHOOL ? D('School', 'school')->isAgent($this->school_id) : 0;
        if($is_agent){
            $agent_balance = D('School', 'school')->where(['id'=>$is_agent])->getField('agent_balance');
            // 课程金额
            if($type == 5){
                $t_price = M('zy_teacher_course')->where(['course_id'=>$video_id])->getField('course_price');
            }elseif($type == 4){
                $t_price = M('album')->where(['id'=>$video_id])->getField('price');
            }else{
                $t_price = M('zy_video')->where(['id'=>$video_id])->getField('t_price');
            }
            // 计算赠送人数
            $data_arr = [
                1=>['zy_order_course',  'video_id'],
                2=>['zy_order_live',    'live_id'],
                5=>['zy_order_teacher', 'video_id'],
                4=>['zy_order_album',   'album_id'],
                6=>['zy_order_classes', 'video_id'],
            ];
            $count_map = [
                'uid'               => ["IN", implode(",", $uids)],
                $data_arr[$type][1] => $video_id,
                'pay_status'        => ['IN', '3,4,6']
            ];
            if(in_array($type,[1,2])){
                $count_map['course_hour_id'] = 0;
            }
            $is_buy_count = M($data_arr[$type][0])->where($count_map)->count();
            $count = count($uids)-$is_buy_count;
            // 检测金额是否足够
            if($count*$t_price > $agent_balance){
                $this->ajaxReturn('',"代理金额不足",0);
            }else{
                $agent_balance_new = $agent_balance-$count*$t_price;
            }
        }

        //添加操作
		if($type == 1){
			$insert_course_value = '';
			$term                = $video['term'] ? : 0;
			$time_limit          = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

			$pay_data            = [ 'pay_status'=>3, 'order_album_id'=>0, 'rel_id'=>0, 'ptime'=>$time, 'discount_type'=>4, 'price'=>0.00, 'term'=>$term, 'time_limit'=>$time_limit ];

			foreach ($uids as $key => $val) {
				$video_pay_status = M('zy_order_course')->where(['uid'=>$val,'video_id'=>$video_id,'course_hour_id'=>0])
                    ->field('id,pay_status')->find();

				if( in_array($video_pay_status['pay_status'], [3,6]) ){
					unset($val);
				} else {
                    $s['uid']   = $val;
                    $s['title'] = "收到系统添加课程：{$video['video_title']}";
                    $s['body']  = "收到系统添加课程：{$video['video_title']},<a href='".U('course/Video/view',["id"=>$video_id])."' style='color: #3b5999;'>点我去学习！</a>";
                    $s['ctime'] = time();
                    model('Notify')->sendMessage($s);
                    M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count');
                    if ( in_array($video_pay_status['pay_status'], [1,2,5]) ){
                        $save_re = D("ZyOrderCourse",'course')->where(array('uid'=>$val, 'id'=>$video_pay_status['id']))->save($pay_data);
                        $is_buy_status = true;
                    } else {
                        $insert_course_value .= "('" . $val . "','" . $video['uid'] . "','" . $video_id . "','" . $video['v_price'] . "','" . $video['v_price'] . "','4','0.00','0','0','3','$time','$time','0','0','$term','$time_limit',{$video['mhm_id']}),";
                    }
                    unset($val);
                }   
			}

			if($insert_course_value){
				$course_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_course (`uid`,`muid`,`video_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`learn_status`,`pay_status`,`ptime`,`ctime`,`is_del`,`rel_id`,`term`,`time_limit`,`mhm_id`) VALUE " . trim($insert_course_value, ',');
				$order_res = M()->execute($course_order_sql)? true : false;
			} else if($is_buy_status === true) {
				$order_res = true;
			} else {
				$this->ajaxReturn('',"添加的用户已经可以学习此课程了",0);
			}
		} else if($type == 2) {
			$insert_live_value   = '';
            $term                = $video['term'] ? : 0;
            $time_limit          = $term ? $time + (86400 * floatval($term)) : 0;

			$pay_data            = [ 'pay_status'=>3, 'order_album_id'=>0, 'rel_id'=>0, 'ptime'=>$time, 'discount_type'=>4, 'price'=>0.00, 'term'=>$term, 'time_limit'=>$time_limit ];

			foreach ($uids as $key => $val) {
				$live_pay_status = M('zy_order_live')->where(['uid'=>$val,'live_id'=>$video_id,'course_hour_id'=>0])->field('id,pay_status')->find();

				if( in_array($live_pay_status['pay_status'], [3,6]) ){
					unset($val);
				} else {
                    $s['uid']   = $val;
                    $s['title'] = "收到系统添加直播课程：{$video['video_title']}";
                    $s['body']  = "收到系统添加直播课程：{$video['video_title']},<a href='".U('live/Index/view',["id"=>$video_id])."' style='color: #3b5999;'>点我去学习！</a>";
                    $s['ctime'] = time();
                    model('Notify')->sendMessage($s);
                    M('zy_video')->where(array('id' => $video_id))->setInc('video_order_count');
                    if ( in_array($live_pay_status['pay_status'], [1,2,5]) ){
                        M('zy_order_live')->where(array('uid'=>$val, 'id'=>$live_pay_status['id']))->save($pay_data);
                        $is_buy_status = true;
                    } else {
                        $insert_live_value .= "('" . $val . "','" . $video_id . "','" . $video['v_price'] . "','" . $video['v_price'] . "','4','0.00','0','0','3','$time','$time','0','0',{$video['mhm_id']},{$video['term']},{$time_limit}),";
                    }
                    unset($val);
                }
			}

			if($insert_live_value){
				$live_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_live (`uid`,`live_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`learn_status`,`pay_status`,`ptime`,`ctime`,`is_del`,`rel_id`,`mhm_id`,`term`,`time_limit`) VALUE " . trim($insert_live_value, ',');
				$order_res = M('zy_order_live')->execute($live_order_sql)? true : false;
			} else if($is_buy_status === true) {
				$order_res = true;
			} else {
				$this->ajaxReturn('',"添加的用户可直接可以学习此课程了",0);
			}
		} else if($type == 5){
			$insert_course_line_value = '';

            $pay_data = ['pay_status'=>3,'rel_id'=>0,'ptime'=>$time,'discount_type'=>4,'price'=>0.00,'tid'=>$line_class['teacher_id']];

            foreach ($uids as $key => $val) {
                $course_line_pay_status = M('zy_order_teacher')->where(['uid'=>$val,'video_id'=>$video_id])->field('id,pay_status')->find();

                if( in_array($course_line_pay_status['pay_status'], [3,6]) ){
                    unset($val);
                } else {
                    $s['uid']   = $val;
                    $s['title'] = "收到系统添加线下课程：{$line_class['course_name']}";
                    $s['body']  = "收到系统添加线下课程：{$line_class['course_name']},<a href='".U('course/LineClass/view',["id"=>$video_id])."' style='color: #3b5999;'>点我去学习！</a>";
                    $s['ctime'] = time();
                    model('Notify')->sendMessage($s);
                    M('zy_teacher_course')->where(array('course_id' => $video_id))->setInc('course_order_count');
                    if ( in_array($course_line_pay_status['pay_status'], [1,2,5,7]) ){
                        M('zy_order_teacher')->where(['uid'=>$val, 'id'=>$course_line_pay_status['id']])->save($pay_data);
                        $is_buy_status = true;
                    } else {
                        $insert_course_line_value .= "('" . $val . "','" . $video_id . "','" . $line_class['course_price'] . "','4','0.00','0','3','$time','$time','0','0',{$line_class['mhm_id']},{$line_class['teacher_id']}),";
                    }
                    unset($val);
                }
                    
            }

            if($insert_course_line_value){
                $course_line_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_teacher (`uid`,`video_id`,`discount`,`discount_type`,`price`,`learn_status`,`pay_status`,`ptime`,`ctime`,`is_del`,`rel_id`,`mhm_id`,`tid`) VALUE " . trim($insert_course_line_value, ',');
                $order_res = M('zy_order_teacher')->execute($course_line_order_sql)? true : false;
            } else if($is_buy_status === true) {
                $order_res = true;
            } else {
                $this->ajaxReturn('',"添加的用户可直接可以学习此课程了",0);
            }
		} else if($type == 4){
            //$uids = array_filter(explode(',',$_POST['uids']));

            //无过期非法信息则生成状态为已支付的订单数据
            $data = array(
                'album_id'      => $video_id,
                'old_price'     => $album['price'],
                'discount'      => $album['price'],
                'discount_type' => 4,
                'price'         => 0.00,//$album['now_price'],
                'learn_status'  => 0,
                'ctime'         => time(),
                'is_del'        => 0,
                'pay_status'    => 3,
                'mhm_id'        => $album['mhm_id'],
            );

            //记录成功次数
            $add_count   = 0;
            $buy_count   = 0;
            foreach ($uids as $key => $val) {
    			$this_mid = $val;

    			$is_buy = D('ZyOrderCourse','course')->isBuyAlbum($this_mid ,$video_id );
    			if($is_buy){
                    $buy_count++;
                    continue;
    				$this->mzError("添加的用户可直接学习该套餐课程");
    			}

                $data['uid'] = $this_mid;
                $order_id = D('ZyOrderCourse','course')->order_album->where(array('uid'=>$this_mid,'album_id'=>$video_id))->getField('id');

                if($order_id){
                    $id = D('ZyOrderCourse','course')->order_album->where(array('uid'=>$this_mid,'album_id'=>$video_id))->save($data);
                }else{
                    $id = D('ZyOrderCourse','course')->order_album->add($data);
                }

                //批量添加套餐下课程订单
                if ($id) {
                    $add_count++;

                    $video_ids      = trim(D("Album",'course')->getVideoId($video_id), ',');
                    $v_map['id']        = array('in', array($video_ids));
                    $v_map["is_del"]    = 0;
                    $album_info         = M("zy_video")->where($v_map)->field("id,uid,video_title,mhm_id,teacher_id,
                                              v_price,t_price,discount,vip_level,endtime,starttime,limit_discount,type,term")
                        ->select();
                    M('album')->where(array('id' => $video_id))->setInc('order_count');
                    M('album')->where(array('id' => $video_id))->setInc('order_count_mark');
                    $a_map['id']      = array('in', array($video_ids));
                    M('zy_video')->where($a_map)->setInc('video_order_count');
                    //M('zy_video')->where($a_map)->setInc('video_order_count_mark');

                    $insert_live_value = "";
                    $insert_course_value = "";
                    $time = time();

                    $pay_data = ['pay_status'=>3,'order_album_id'=>$video_id,'rel_id'=>$id,'ptime'=>$time,'discount_type'=>4,'price'=>0.00];

                    foreach ($album_info as $key => $video) {
                        //如果已经购买 则销毁，已有订单则改为支付
                        if($video['type'] == 1) {
                            $video_pay_status = D("ZyOrderCourse",'course')->where(array('uid'=>$this_mid, 'video_id'=>$video['id']))->field('id,pay_status')->find();
                            if( in_array($video_pay_status['pay_status'], [3,6]) ){
                                unset($video);
                            } else if ( in_array($video_pay_status['pay_status'], [1,2,5]) ){
                                $pay_data['term'] = $video['term'] ? : 0;
                                $pay_data['time_limit'] = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                                D("ZyOrderCourse",'course')->where(array('uid'=>$this_mid, 'id'=>$video_pay_status['id']))->save($pay_data);
                                unset($video);
                            }
                        }

                        if($video['type'] == 2) {
                            $video_pay_status = D('ZyOrderCourse', 'course')->order_live->where(array('uid'=>$this_mid, 'live_id'=>$video['id']))->field('id,pay_status')->find();

                            if( in_array($video_pay_status['pay_status'], [3,6]) ){
                                unset($video);
                            }elseif( in_array($video_pay_status['pay_status'], [1,2,5]) ){
                                $pay_data['term'] = $video['term'] ? : 0;
                                $pay_data['time_limit'] = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                                D('ZyOrderCourse', 'course')->order_live->where(array('uid'=>$this_mid, 'id'=>$video_pay_status['id']))->save($pay_data);
                                unset($video);
                            }
                        }

                        $album_info[$key] = $video;
                    }
                    $album_info = array_filter($album_info);

                    foreach ($album_info as $key => $video) {
                        $video['term'] = $video['term'] ? : 0;
                        $time_limit = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;

                        if($video['type'] == 2){
                            $insert_live_value .= "('" . $this_mid . "','" . $video['id'] . "','" . $video['t_price'] . "','0.00','4','" . $video['price']['price'] . "','" . $video_id . "','0','3','$time','" .$album['mhm_id']."','$time','0','".$data['rel_id']."',{$video['term']},{$time_limit}),";
                        }else{
                            $insert_course_value .= "('" . $this_mid . "','" . $video['uid'] . "','" . $video['id'] . "','" . $video['v_price'] . "','" . ($video['price']['discount'] / 10) . "','4','" . $video['price']['price'] . "','" . $video_id . "','0','3','$time','" .$album['mhm_id']."','$time','0','".$data['rel_id']."',{$video['term']},{$time_limit}),";
                        }
                    }
                    if($insert_live_value){
                        $live_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_live (`uid`,`live_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`learn_status`,`pay_status`,`ptime`,`mhm_id`,`ctime`,`is_del`,`rel_id`,`term`,`time_limit`) VALUE " . trim($insert_live_value, ',');
                        M()->execute($live_order_sql)? true : false;
                    }
                    if($insert_course_value){
                        $course_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_course (`uid`,`muid`,`video_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`learn_status`,`pay_status`,`ptime`,`mhm_id`,`ctime`,`is_del`,`rel_id`,`term`,`time_limit`) VALUE " . trim($insert_course_value, ',');
                        M()->execute($course_order_sql)? true : false;
                    }

                    $order_res = true;
                } else {
                    continue;
                    $order_res = false;
                }

            }

            if($add_count > 0){
                $order_res = true;
            }else if($buy_count > 0){
                $this->mzError("添加的用户可直接学习该套餐课程");
            }
		} else if($type == 6){
            $insert_classes_value = '';
            $term                 = $video['term'] ? : 0;
            $time_limit           = $video['term'] ? $time + (86400 * floatval($video['term'])) : 0;
            $pay_data             = [ 'pay_status'=>3, 'order_album_id'=>0, 'rel_id'=>0, 'ptime'=>$time, 'discount_type'=>4, 'price'=>0.00, 'term'=>$term, 'time_limit'=>$time_limit ];

            foreach ($uids as $key => $val) {
                $classes_pay_status = M('zy_order_classes')->where(['uid'=>$val,'classes_id'=>$video_id])->field('id,pay_status')->find();

                if(in_array($classes_pay_status['pay_status'], [3,6])){
                    unset($val);
                } else{
                    $s['uid']   = $val;
                    $s['title'] = "收到系统添加班级课程：{$video['video_title']}";
                    $s['body']  = "收到系统添加班级课程：{$video['video_title']},<a href='".U('course/Classes/view',["id"=>$video_id])."' style='color: #3b5999;'>点我去学习！</a>";
                    $s['ctime'] = time();
                    model('Notify')->sendMessage($s);
                    M('zy_video')->where(array('course_id' => $video_id))->setInc('course_order_count');
                    if ( in_array($classes_pay_status['pay_status'], [1,2,5]) ){
                        M('zy_order_classes')->where(['uid'=>$val, 'id'=>$classes_pay_status['id']])->save($pay_data);
                        $is_buy_status = true;
                    } else {
                        $insert_classes_value .= "('" . $val . "','" . $video['uid'] . "','" . $video_id . "','" . $video['v_price'] . "','" . $video['v_price'] . "','4','0.00','0','3','$time','$time','0','0','$term','$time_limit',{$video['mhm_id']}),";
                    }
                    unset($val);
                } 
            }

            if($insert_classes_value){
                $classes_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_order_classes (`uid`,`muid`,`classes_id`,`old_price`,`discount`,`discount_type`,`price`,`learn_status`,`pay_status`,`ptime`,`ctime`,`is_del`,`rel_id`,`term`,`time_limit`,`mhm_id`) VALUE " . trim($insert_classes_value, ',');
                $order_res = M()->execute($classes_order_sql)? true : false;
                // echo M()->getLastSql();exit;
            } else if($is_buy_status === true) {
                $order_res = true;
            } else {
                $this->ajaxReturn('',"添加的用户可直接可以学习此课程了",0);
            }
        }

        if($order_res){
            $is_agent && D('School', 'school')->where(['id'=>$is_agent])->save(['agent_balance'=>$agent_balance_new]);
            $this->ajaxReturn('',"添加成功",1);
        } else {
            $this->ajaxReturn('',"添加失败",0);
        }
        exit;
    }

    /**
     * 查看课程订单
     * @return void
     */
    public function viewOrder() {
		$type = t($_GET['type']);
		$this->titleTab($type);

		//不允许更改
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $url = U(APP_NAME . '/' . MODULE_NAME . '/index');
            $this->redirect($url);
            exit;
        }

        $_GET['id'] = intval($_GET['id']);

		if($type == 1){
			$video_title = "课程";
			$table = $this->order;
		} else if($type == 2) {
			$video_title = "直播课程";
			$table = $this->live_order;
		} else if($type == 3) {
			$video_title = "线下课程";
			$table = M('zy_order_teacher');
		} else if($type == 4) {
			$video_title = "套餐课程";
			$table = M('zy_order_album');
		}

        $this->pageTab[] = array('title' => "查看{$video_title}订单-ID:" . $_GET['id'], 'tabHash' => 'viewOrder', 'url' => U('course/AdminCourseOrder/viewOrder', array('id' => $_GET['id'])));
        //显示字段
        $this->pageKeyList = array(
            'id', 'ctime', 'uid', 'video_id', 'old_price', 'discount',
            'discount_type', 'price');
        //点击按钮返回来源页面
        $this->submitAlias = '返 回';
        $this->onsubmit = 'admin.zyPageBack()';
        $this->pageTitle['viewOrder'] = "{$video_title}订单  - 查看详细";
        $this->savePostUrl = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME);

        $data = $table->find($_GET['id']);

		if($type == 2) {
            $data['video_id'] = $data['live_id'];
        } else if($type == 4) {
			$data['video_id'] = M('album')->where(['id'=>$data['album_id']])->getField('album_title');
		} else if ($type == 3){
			$course_line = M('zy_teacher_course')->where(['course_id'=>$data['video_id']])->field('course_name,course_price')->find();
			$data['video_id'] = $course_line['course_name'];
			$data['old_price'] = $course_line['course_price'];
		}

        if (!$data)
            $this->error('没有找到对应的订单记录');

        $data = $this->formatData($data,$type);
        $this->displayConfig($data);
    }

    /**
     * 数据显示格式化
     * @param $val 一个结果集数组
     * @return array
     */
    protected function formatData($val,$type) {
        //学习状态
        $learn_status = array('未开始', '学习中', '已完成');
        //折扣类型
        $discount_type = array('<span style="color:gray">无折扣</span>', '会员折扣', '限时优惠','','系统添加');
        //取得专辑订单的专辑ID
        if ($val['order_album_id'] > 0) {
            $val['album_title'] = getAlbumNameForID($val['order_album_id']);
        } else {
            $val['album_title'] = ACTION_NAME == 'albumOrderList' ? '<span style=color:gray>单独购买</span>' : '-';
        }
        //购买用户
        $val['uid'] = getUserSpace($val['uid'], null, '_blank');
        //课程卖家|商家
        $val['muid'] = getUserSpace($val['muid'], null, '_blank');
        //课程学习状态
        $val['learn_status'] = $learn_status[$val['learn_status']];

		if($type == 1 || $type == 2){
			//取得课程名称
			$val['video_id'] = '<div style="width:300px;">' . getVideoNameForID($val['video_id']) . '</div>';
		}

		//价格和折扣
        $val['old_price'] = '<span style="text-decoration:line-through;">￥' . $val['old_price'] . '</span>';
        $val['price'] = '<span style="color:red">￥' . $val['price'] . '</span>';
        $val['discount_type'] = $discount_type[$val['discount_type']];
        if ($val['discount_type'] > 0) {
            $val['discount'] = $val['discount'] . '折';
        } else {
            $val['discount'] = '-';
        }

        //购买时间
        $val['ctime'] = friendlyDate($val['ctime']);

        return $val;
    }

    //获取点播课程的学员
    public function courseUser(){
        $id = $_GET['id'];
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'courseUser', 'url' => U('course/AdminCourseOrder/courseUser' ,array('id'=>$id)));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>1)));
        //显示字段
        $this->pageKeyList = array( 'id', 'uname',  'discount_type',  'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '移除', 'onclick' => "admin.delCourseUser(1)");
        $list = $this->getCourseUser($id , 1);
        $this->displayList($list);
    }

    //获取直播课程的学员
    public function liveUser(){
        $id = $_GET['id'];
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'liveUser', 'url' => U('course/AdminCourseOrder/liveUser' ,array('id'=>$id)));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>2)));
        //显示字段
        $this->pageKeyList = array( 'id', 'uname',  'discount_type',  'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '移除', 'onclick' => "admin.delCourseUser(2)");
        $list = $this->getCourseUser($id , 2);
        $this->displayList($list);
    }

    //获取班级课程的学员
    public function classesUser(){
        $id = $_GET['id'];
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'classesUser', 'url' => U('course/AdminCourseOrder/classesUser' ,array('id'=>$id)));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>3)));
        //显示字段
        $this->pageKeyList = array( 'id', 'uname',  'discount_type',  'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '移除', 'onclick' => "admin.delCourseUser(3)");
        $list = $this->getCourseUser($id , 3);
        $this->displayList($list);
    }

    //获取套餐课程的学员
    public function albumUser(){
        $id = $_GET['id'];
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'albumUser', 'url' => U('course/AdminCourseOrder/albumUser' ,array('id'=>$id)));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>4)));
        //显示字段
        $this->pageKeyList = array( 'id', 'uname',  'discount_type',  'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '移除', 'onclick' => "admin.delCourseUser(4)");
        $list = $this->getCourseUser($id , 4);
        $this->displayList($list);
    }

    //获取线下课程的学员
    public function lineUser(){
        $id = $_GET['id'];
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'lineUser', 'url' => U('course/AdminCourseOrder/lineUser' ,array('id'=>$id)));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseOrder', 'url' => U('course/AdminCourseOrder/addCourseOrder' ,array('id'=>$id , 'type'=>5)));
        //显示字段
        $this->pageKeyList = array( 'id', 'uname',  'discount_type',  'ctime', 'DOACTION' );
        //页面按钮
        $this->pageButton[] = array('title' => '移除', 'onclick' => "admin.delCourseUser(5)");
        $list = $this->getCourseUser($id , 5);
        $this->displayList($list);
    }

    /**
     * 获取指定课程的学员
     * $id  课程id
     * $type 课程类型
     * @return void
     */
    //
    protected function getCourseUser($id , $type){
        $map['pay_status']      = ['in','3,4,6'];
        // $map['discount_type']   = 4;
        $vmap                   = "o.pay_status IN ('3,4,6') AND u.mhm_id=" . $this->school_id;
        switch ($type) {
            //点播课
            case 1:
                $map['video_id'] = $id; //$map['is_del'] = 0;
                $mhm_id          = D('ZyVideo')->where(['id'=>$id])->getField('mhm_id');
                if($this->school_id > 0 && $this->school_id != $mhm_id){
                    $vmap       .= " AND o.video_id=" . $id;
                    $listData    = M('zy_order_course o')->join("`" . C('DB_PREFIX') . "user` u ON u.uid = o.uid")->where($vmap)->order('o.ctime DESC,o.id DESC')->findPage(20);
                }else{
                   $listData = M('zy_order_course')->where($map)->order('ctime DESC,id DESC')->findPage(20); 
                }
                //格式化数据列表
                foreach ($listData['data'] as &$val) {
                    $val['uname']         = getUserName($val['uid']);
                    $val['discount_type'] = ($val['discount_type'] == 4) ? '系统添加' : '购买';
                    $val['ctime']         = date('Y-m-d H:i' , $val['ctime']);
                    // $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>1, 'tabHash' => 'viewOrder')) . '">学习记录</a>';
                    $val['DOACTION'] .= '<a href="javascript:;" onclick="admin.delCourseUser(1,\'' . $val['id'] . '\')">移除</a>';
                }
                unset($val);
                break;
            //直播课
            case 2:
                $map['live_id'] = $id;  //$map['is_del'] = 0;
                $mhm_id         = D('ZyVideo')->where(['id'=>$id])->getField('mhm_id');
                if($this->school_id > 0 && $this->school_id != $mhm_id){
                    $vmap      .= " AND o.live_id=" . $id;
                    $listData   = M('zy_order_live o')->join("`" . C('DB_PREFIX') . "user` u ON u.uid = o.uid")->where($vmap)->order('o.ctime DESC,o.id DESC')->findPage(20);
                    // echo M()->getLastSql();exit;
                }else{
                   $listData = M('zy_order_live')->where($map)->order('ctime DESC,id DESC')->findPage(20); 
                }
                //格式化数据列表
                foreach ($listData['data'] as &$val) {
                    $val['uname']         = getUserName($val['uid']);
                    $val['discount_type'] = ($val['discount_type'] == 4) ? '系统添加' : '购买';
                    $val['ctime']         = date('Y-m-d H:i' , $val['ctime']);
                    // $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>1, 'tabHash' => 'viewOrder')) . '">学习记录</a>';
                    $val['DOACTION'] .= '<a href="javascript:;" onclick="admin.delCourseUser(2,\'' . $val['id'] . '\')">移除</a>';
                }
                unset($val);
                break;
            //班级课
            case 3:
                $map['classes_id']  = $id;  //$map['is_del'] = 0;
                $mhm_id             = D('ZyVideo')->where(['id'=>$id])->getField('mhm_id');
                if($this->school_id > 0 && $this->school_id != $mhm_id){
                    $vmap      .= " AND o.classes_id=" . $id;
                    $listData   = M('zy_order_classes o')->join("`" . C('DB_PREFIX') . "user` u ON u.uid = o.uid")->where($vmap)->order('o.ctime DESC,o.id DESC')->findPage(20);
                }else{
                   $listData = M('zy_order_classes')->where($map)->order('ctime DESC,id DESC')->findPage(20); 
                }
                //格式化数据列表
                foreach ($listData['data'] as &$val) {
                    $val['uname']         = getUserName($val['uid']);
                    $val['discount_type'] = ($val['discount_type'] == 4) ? '系统添加' : '购买';
                    $val['ctime']         = date('Y-m-d H:i' , $val['ctime']);
                    // $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>1, 'tabHash' => 'viewOrder')) . '">学习记录</a>';
                    $val['DOACTION'] .= '<a href="javascript:;" onclick="admin.delCourseUser(3,\'' . $val['id'] . '\')">移除</a>';
                }
                unset($val);
                break;
            //套餐课
            case 4:
                $map['album_id'] = $id;
                //$map['is_del'] = 0;
                $listData = M('zy_order_album')->where($map)->order('ctime DESC,id DESC')->findPage(20);
                //格式化数据列表
                foreach ($listData['data'] as &$val) {
                    $val['uname']         = getUserName($val['uid']);
                    $val['discount_type'] = ($val['discount_type'] == 4) ? '系统添加' : '购买';
                    $val['ctime']         = date('Y-m-d H:i' , $val['ctime']);
                    // $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>1, 'tabHash' => 'viewOrder')) . '">学习记录</a>';
                    $val['DOACTION'] .= '<a href="javascript:;" onclick="admin.delCourseUser(4,\'' . $val['id'] . '\')">移除</a>';
                }
                unset($val);
                break;
            //线下课
            case 5:
                $map['video_id'] = $id;
                //$map['is_del'] = 0;
                $listData = M('zy_order_teacher')->where($map)->order('ctime DESC,id DESC')->findPage(20);
                //格式化数据列表
                foreach ($listData['data'] as &$val) {
                    $val['uname']         = getUserName($val['uid']);
                    $val['discount_type'] = ($val['discount_type'] == 4) ? '系统添加' : '购买';
                    $val['ctime']         = date('Y-m-d H:i' , $val['ctime']);
                    // $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>1, 'tabHash' => 'viewOrder')) . '">学习记录</a>';
                    $val['DOACTION'] .= '<a href="javascript:;" onclick="admin.delCourseUser(5,\'' . $val['id'] . '\')">移除</a>';
                }
                unset($val);
                break; 
            //点播课         
            default:
                $map['video_id'] = $id;
                //$map['is_del'] = 0;
                $listData = M('zy_order_course')->where($map)->order('ctime DESC,id DESC')->findPage(20);
                //格式化数据列表
                foreach ($listData['data'] as &$val) {
                    $val['uname']         = getUserName($val['uid']);
                    $val['discount_type'] = ($val['discount_type'] == 4) ? '系统添加' : '购买';
                    $val['ctime']         = date('Y-m-d H:i' , $val['ctime']);
                    // $val['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/viewOrder', array('id' => $val['id'],'type'=>1, 'tabHash' => 'viewOrder')) . '">学习记录</a>';
                    $val['DOACTION'] .= '<a href="javascript:;" onclick="admin.delCourseUser(1,\'' . $val['id'] . '\')">移除</a>';
                }
                unset($val);
                break;
        }
        return $listData;

    }

    //移除学员
    public function delCourseUser(){
        $type = intval ($_POST['type']);
        if (is_array($_POST['id'])) {
            $_POST['id'] = implode(',', $_POST['id']);
        }
        $id = "'" . str_replace(array("'", ','), array('', "','"), $_POST['id']) . "'";

        if (!$id) {
            $this->ajaxReturn(null, "请选择要移除的用户", 0);
        }
        $table_arr = [
            1=>'zy_order_course',
            2=>'zy_order_live',
            3=>'zy_order_classes',
            4=>'zy_order_album',
            5=>'zy_order_teacher',
        ];
        $table  = $table_arr[$type] ? : 'zy_order_course';
        $res    = M($table)->where("id IN($id)")->delete();

        if ($res !== false) {
            $this->ajaxReturn(null, "移除成功", 1);
        } else {
            $this->ajaxReturn(null, "移除失败", 0);
        }
    }
}
