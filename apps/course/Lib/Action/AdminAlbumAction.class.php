<?php
namespace App\course\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 云课堂播(套餐)后台配置
 * 1.套餐管理 - 目前支持1级分类
 * @version CY1.0
 */
class AdminAlbumAction extends AdministratorAction
{
    protected $is_agent = 0;
    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
        OPEN_SCHOOL && $this->is_agent  = D('School', 'school')->isAgent($this->school_id);
    }

    //套餐列表
    public function index()
    {
        $this->pageKeyList  = array('id', 'album_title', 'cover', 'price', 'order_count', 'order_count_mark', 'user_title', 'ctime', 'status', 'DOACTION');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");

        $this->searchKey     = array('id', 'album_title');
        $this->searchPostUrl = $url = U('course/AdminAlbum/index');

        if($this->is_agent){
            $this->pageButton[] = array('title' => '取消代理', 'onclick' => "admin.cancelAgent('', {$this->is_agent}, 3)");
            $listData = $this->_getAgentData($this->is_agent);
        }else{
            $this->_initCourseListAdminMenu();
            $this->_initCourseListAdminTitle();
            $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delAlbumAll('delAlbums','0')");
            if (OPEN_SCHOOL && !$this->school_id) {
                $this->pageButton[] = array('title' => '允许分销', 'onclick' => "admin.enableMount(0,'Album')");
                $this->pageButton[] = array('title' => '禁止分销', 'onclick' => "admin.disableMount(0,'Album')");
                //机构搜索
                array_splice($this->pageKeyList, 4, 0, ['mhm_title']);
                array_splice($this->searchKey, 2, 0, ['mhm_id']);
                $school              = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
                $this->opt['mhm_id'] = $school ? [0 => '请选择'] + $school : [0 => '请选择'];
            }
            $this->pageButton[] = array('title' => '销量排行', 'onclick' => "admin.courseSaleSort(1, '$url')");
            $this->pageButton[] = array('title' => '业绩排行', 'onclick' => "admin.courseSaleSort(2, '$url')");
            $listData = $this->_getData(10, 0);
        }
        
        $this->displayList($listData);
    }

    /**
     * 套餐-课程列表
     */
    public function video()
    {
        $this->_initCourseListAdminMenu();

        $id    = t($_GET['id']);
        $limit = 20;

        $this->pageTitle['video'] = '套餐课程';
        $this->pageTab[]          = array('title' => '套餐课程', 'tabHash' => 'video', 'url' => U('course/AdminAlbum/video', array('id' => $id, 'tabHash' => 'video')));
        $this->pageKeyList        = array('id', 'video_title', 'cover', 'v_price', 'user_title', 'teacher_id', 'teacher_name', 'ctime', 'DOACTION');
        $this->pageButton[]       = array('title' => '搜索课程', 'onclick' => "admin.fold('search_form')");

        $this->searchKey     = array('id', 'video_title');
        $this->searchPostUrl = U('course/AdminAlbum/video', array('id' => $id));

        if (empty($id)) {
            $this->error('参数错误');
        }
        $vIds = M('album_video_link')->where(array('album_id' => $id))->getField('video_id,video_id');
        if (!empty($vIds)) {
            $map['id']          = array('in', $vIds);
            $map['is_activity'] = 1;
            if (isset($_POST)) {
                $_POST['id'] && $map['id']                   = intval($_POST['id']);
                $_POST['video_title'] && $map['video_title'] = array('like', '%' . t($_POST['video_title']) . '%');
            }

            $list = M('zy_video')->where($map)->order('ctime desc,id desc')->findPage($limit);
            foreach ($list['data'] as &$value) {
                $value['video_title'] = mStr($value['video_title'], 20);
                if ($value['type'] == 1) {
                    $url                  = U('course/Video/view', array('id' => $value['id']));
                    $value['video_title'] = getQuickLink($url, $value['video_title'], "未知课程");
                } else {
                    $url                  = U('live/Index/view', array('id' => $value['id']));
                    $value['video_title'] = getQuickLink($url, $value['video_title'], "未知直播");
                    //讲师信息
                    //$value['teacher_id'] = $this->teacher($value['live_type'],$value['id']);
                }

                $value['user_title'] = getUserSpace($value['uid'], null, '_blank');
                $teacher_name        = M('zy_teacher')->where(array('id' => $value['teacher_id']))->getField('name');

                $url = U('classroom/Teacher/view', array('id' => $value['teacher_id']));

                $value['teacher_name'] = getQuickLink($url, $teacher_name, "未知讲师");
                $value['ctime']        = date("Y-m-d H:i:s", $value['ctime']);
                $value['cover']        = "<img src=" . getCover($value['cover'], 60, 60) . " width='60px' height='60px'>";

                if ($value['type'] == 1) {
                    $value['DOACTION'] = '<a target="_blank" href=" ' . U('course/Video/watch', array('id' => $value['id'], 's_id' => $s_id)) . ' ">查看</a> ';
                } else {
                    $value['DOACTION'] = '<a target="_blank" href=" ' . U('live/Index/view', array('id' => $value['id'])) . ' ">查看</a> ';
                }
            }
            unset($value);
        } else {
            $list = array();
        }

        $this->displayList($list);
    }

    //添加套餐
    public function addAlbum()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        //获取会员等级
        $vip_levels = M('user_vip')->where('is_del=0')->order('sort desc')->getField('id,title');
        $vip_levels = $vip_levels ? array('0' => '无') + $vip_levels : array('0' => '无');

        $this->opt['vip_level']                 = $vip_levels;
        $this->opt['is_best']                   = array('1' => '设置为精选');

        $this->notEmpty = array('album_title', 'album_intro', 'album_category', 'cover', 'mhm_id');

        echo W('CategoryLevel', array('table' => 'zy_currency_category', 'id' => 'package_level', 'default' => $fullcategorypaths));
        $this->assign('school_id', $this->school_id);
        $output = ob_get_contents();
        $html   = $this->fetch("album");
        ob_end_clean();

        $this->pageKeyList = array('album_category', 'album_title', 'vip_level', 'price', 'order_count_mark', 'view_nums_mark', 'album_html', 'cover', 'show_place', 'album_intro');

        if (OPEN_SCHOOL && !$this->school_id) {
        //超级管理员
            array_splice($this->pageKeyList, 2, 0, ['mhm_id']);
            $all_school            = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
            $all_school            = $all_school ? array('0' => '请选择') + $all_school : array('0' => '请选择');
            $this->opt['mhm_id']   = $all_school;
            $this->pageKeyList[]   = 'is_mount';
            $this->opt['is_mount'] = [0 => '否', 1 => '是'];
            $this->opt['show_place'] = array('0' => '机构和平台', '1' => '平台', '2' => '机构');
        } else if ($this->school_id) {
            $this->pageKeyList = delValInArray($this->pageKeyList, 'order_count_mark');
            $this->opt['show_place'] = array('0' => '机构和平台', '2' => '机构');
        } else if (!OPEN_SCHOOL) {
            $this->pageKeyList = delValInArray($this->pageKeyList, 'show_place');
        }

        $this->savePostUrl = U('course/AdminAlbum/doAddAlbum');
        $open_school       = OPEN_SCHOOL;
        $this->onsubmit    = "admin.SubmitCheck($open_school)";
        $this->displayConfig(array('album_category' => $output, 'album_html' => $html));
    }

    //添加套餐操作
    public function doAddAlbum()
    {
        $post = $_POST;
        if (mb_strlen(t($post['album_title']), "utf-8") > 15) {
            $this->error('套餐标题超出限制');
        }
        $data['album_title']    = t($post['album_title']); //套餐名称
        $data['album_intro']    = h($post['album_intro']); //套餐简介
        $data['price']          = $post['price']; //套餐价格
        $myAdminLevelhidden     = getCsvInt(t($post['package_levelhidden']), 0, true, true, ','); //处理分类全路径
        $data['album_category'] = $myAdminLevelhidden; //分类全路径
        $data['cover']          = intval($post['cover']); //封面id

        $data['mhm_id'] = OPEN_SCHOOL ? ($this->school_id ? $this->school_id : intval($_POST['mhm_id'])) : 0;

        $data['vip_level']        = intval($post['vip_level']);         // 会员等级
        $data['order_count_mark'] = intval($post['order_count_mark']);  // 订单量
        $data['view_nums_mark']   = intval($post['view_nums_mark']);    // 浏览人数营销
        // $data['is_best']          = isset($post['is_best']) ? intval($post['is_best']) : 0; //编辑精选
        OPEN_SCHOOL && $data['show_place'] = intval($post['show_place']); //显示位置

        //$video_ids                 = explode(',' , trim($post['video_ids'] ,',' ) );
        $video_ids = $post['video'];

        if (!$data['album_category']) {
            $this->error('请选择套餐分类');
        }

        if (!$data['album_title']) {
            $this->error('套餐标题不能为空');
        }

        if (!$data['album_intro']) {
            $this->error('套餐简介不能为空');
        }

        if ($this->open_school && !$data['mhm_id']) {
            $this->error('机构不能为空');
        }

        if (!$video_ids) {
            $this->error('请选择课程');
        }

        if (!$data['cover']) {
            $this->error('还没有上传封面');
        }

        $data['is_mount'] = intval($post['is_mount']);

        if ($post['id']) {
            $result = M('album')->where('id = ' . $post['id'])->data($data)->save();
        } else {
            $data['ctime']                      = time();
            $data['uid']                        = $this->mid;
            $this->school_id && $data['mhm_id'] = $this->school_id;
            $result                             = M('album')->data($data)->add();
        }

        if ($result !== false) {
            unset($data);
            //处理标签和课程
            if ($post['id']) {
                //删除旧课程
                M('album_video_link')->where('album_id=' . $post['id'])->delete();
                //添加套餐课程关联
                $sql = 'insert into ' . C('DB_PREFIX') . 'album_video_link (`album_id`,`video_id`) values';
                foreach ($video_ids as $val) {
                    $sql .= '(' . $post['id'] . ',' . $val . '),';
                }
                M()->query(trim($sql, ','));
            } else {
                //添加套餐课程关联
                $sql = 'insert into ' . C('DB_PREFIX') . 'album_video_link (`album_id`,`video_id`) values';
                foreach ($video_ids as $val) {
                    $sql .= '(' . $result . ',' . $val . '),';
                }
                M()->query(trim($sql, ','));
            }
            if ($post['id']) {
                $this->success('编辑成功');
            } else {
                $this->success('添加成功');
            }
        } else {
            $this->error("系统错误，请稍后再试");
        }
    }

    /**
     * 编辑套餐
     */
    public function editAlbum()
    {
        $this->_initCourseListAdminMenu();

        $this->pageTitle['editAlbum'] = '编辑';
        $this->pageTab[]              = array('title' => '编辑', 'tabHash' => 'editAlbum', 'url' => U('course/AdminAlbum/editAlbum'));
        $this->pageKeyList            = array('id', 'myAdminLevelhidden', 'album_title', 'vip_level', 'price', 'order_count_mark', 'view_nums_mark', 'album_html', 'cover', 'show_place', 'album_intro');

        //获取会员等级
        $vip_levels = M('user_vip')->where('is_del=0')->order('sort desc')->getField('id,title');
        $vip_levels = $vip_levels ? array('0' => '无') + $vip_levels : array('0' => '无');

        $this->opt['vip_level']                 = $vip_levels;
        $this->opt['is_best']                   = array('1' => '设置为精选');

        $this->notEmpty = array('album_title', 'album_intro', 'myAdminLevelhidden', 'cover');

        $data                     = D("Album", "course")->getAlbumById($_GET['id']);
        $data['fullcategorypath'] = trim($data['album_category'], ',');
        $this->assign('school_id', $this->school_id);
        ob_start();
        echo W('CategoryLevel', array('table' => 'zy_currency_category', 'id' => 'package_level', 'default' => $data['fullcategorypath']));
        $output = ob_get_contents();
        ob_end_clean();

        $data['myAdminLevelhidden'] = $output;

        if (OPEN_SCHOOL && !$this->school_id) {
        //超级管理员
            array_splice($this->pageKeyList, 3, 0, ['mhm_id']);
            $all_school            = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
            $all_school            = $all_school ? $all_school : array('0' => '请选择');
            $this->opt['mhm_id']   = $all_school;
            $this->pageKeyList[]   = 'is_mount';
            $this->opt['is_mount'] = [0 => '否', 1 => '是'];
            $this->opt['show_place'] = array('0' => '机构和平台', '1' => '平台', '2' => '机构');
        } else if ($this->school_id) {
            $this->pageKeyList = delValInArray($this->pageKeyList, 'order_count_mark');
            $this->opt['show_place'] = array('0' => '机构和平台', '2' => '机构');
        } else if (!OPEN_SCHOOL) {
            $this->pageKeyList = delValInArray($this->pageKeyList, 'show_place');
        }

        //查询套餐包含的课程
        $video_data = M('album_video_link')->where('album_id=' . $_GET['id'])->getField('video_id,video_id');
        $video_ids  = implode(',', $video_data);

        $this->assign("data", $video_data);
        $this->assign("videos", $video_ids);
        $html               = $this->fetch("album");
        $data['album_html'] = $html;

        $this->savePostUrl = U('course/AdminAlbum/doAddAlbum');
        $this->onsubmit    = "admin.SubmitCheck()";
        $this->displayConfig($data);
    }

    //批量删除套餐(隐藏)
    public function delAlbums()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $where['id'] = array('in', $ids);
        if ($_POST['status'] == 3) {
            $data['is_del'] = 1;
        } else {
            $data['status'] = $_POST['status'];
        }
        $data['is_mount'] = intval($post['is_mount']);
        $res              = M('album')->where($where)->save($data);
        if ($res !== false) {
            //记录日志
            if ($data['is_del'] == 1) {
                $name  = getUsername($this->mid);
                $title = '套餐';
                LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            }
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    //删除套餐(隐藏)
    public function delAlbum()
    {
        if (!$_POST['id']) {
            exit(json_encode(array('status' => 0, 'info' => '请选择要删除的对象!')));
        }

        $map['id']      = intval($_POST['id']);
        $data['status'] = $_POST['is_del'] ? 0 : 1; //传入参数并设置相反的状态

        if (M('album')->where($map)->data($data)->save()) {
            exit(json_encode(array('status' => 1, 'info' => '操作成功')));
        } else {
            exit(json_encode(array('status' => 1, 'info' => '操作失败')));
        }
    }

    //套餐回收站(被隐藏的套餐)
    public function recycle()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageKeyList  = array('id', 'album_title', 'user_title', 'ctime', 'DOACTION');
        $this->pageButton[] = array('title' => '彻底删除', 'onclick' => "admin.delAlbumAll('delAlbums',3)");

        $listData = $this->_getData(20, 1);
        $this->displayList($listData);
    }

    //获取套餐数据
    private function _getData($limit = 20, $is_del)
    {
        $order     = 'id desc';
        $sale_sort = false;
        if (isset($_POST)) {
            $_POST['id']          && $map['id']          = intval($_POST['id']);
            $_POST['mhm_id']      && $map['mhm_id']      = intval($_POST['mhm_id']);
            $_POST['album_title'] && $map['album_title'] = array('like', '%' . t($_POST['album_title']) . '%');
            if ($sort = $_POST['sale_sort']) {
                if($sort == 1){
                    $order = 'order_count DESC';
                }elseif($sort == 2){
                    $sale_sort = true;
                }
            }
        }

        $map['status']                     = $is_del ? array('eq', 0) : array('neq', 0); //搜索非隐藏内容
        $map['is_del']                     = 0;
        $this->school_id && $map['mhm_id'] = $this->school_id;
        if($sale_sort){
            $join = 'a LEFT JOIN '. C('DB_PREFIX'). 'zy_order_album o ON o.album_id=a.id';
            $map  = addMapPrefix($map,'a');
            $list = M('album')->join($join)->field('a.*,sum(o.price) as sum')->where($map)->group('a.id')->order('sum DESC')->findPage($limit);
        }else{
            $list = M('album')->where($map)->order($order)->findPage($limit);
        }

        foreach ($list['data'] as &$value) {
            $value['album_title'] = mStr($value['album_title'], 20);
            $url                  = U('course/Album/view', array('id' => $value['id']));
            $value['album_title'] = getQuickLink($url, $value['album_title'], "未知套餐");
            $value['user_title']  = getUserSpace($value['uid'], null, '_blank');
            $value['price']       = $value['price'] . '元';
            $value['ctime']       = date("Y-m-d H:i:s", $value['ctime']);
            $value['cover']       = "<img src=" . getCover($value['cover'], 60, 60) . " width='60px' height='60px'>";
            $value['DOACTION']    = '<a href="' . U('course/AdminAlbum/reviewAlbum', array('tabHash' => 'reviewAlbum', 'id' => $value['id'])) . '">评价</a> | ';
            if (OPEN_SCHOOL && !$this->school_id) {
                // 启动关闭分销
                if ($value['is_mount']) {
                    $value['DOACTION'] .= '<a href="javascript:admin.disableMount(' . $value['id'] . ',\'Album\')">禁止分销</a> | ';
                } else {
                    $value['DOACTION'] .= '<a href="javascript:admin.enableMount(' . $value['id'] . ',\'Album\')">允许分销</a> | ';
                }
                //机构信息
                $s_map['id']       = $value['mhm_id'];
                $school_info       = D('School', 'school')->where($s_map)->field('title,doadmin')->find();
                $value['mhm_title'] = getQuickLink(getDomain($school_info['doadmin']), $school_info['title'], '未知机构');
            }
            $value['DOACTION'] .= ($value['status'] == 0) ? '<a href="' . U('course/AdminAlbum/editAlbum', array('id' => $value['id'], 'tabHash' => 'editAlbum')) . '">编辑</a> |
                    <a onclick="admin.delObject(' . $value['id'] . ',\'Album\',' . $value['status'] . ');" href="javascript:void(0)">恢复</a>  | ' : '<a href="' . U('course/AdminAlbum/editAlbum', array('id' => $value['id'], 'tabHash' => 'editAlbum')) . '">编辑</a> | ';
            if ( ACTION_NAME == 'index') {//!$this->school_id
                $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/albumUser', array('id' => $value['id'], 'tabHash' => 'albumUser')) . '">学员</a> | ';
                // $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/addCourseOrder', array('id' => $value['id'], 'type' => 4, 'tabHash' => 'addCourseOrder')) . '">添加</a> | ';
            }
            $value['DOACTION'] .= '<a onclick="admin.delAlbums(' . $value['id'] . ',\'Album\',' . $value['status'] . ');" href="javascript:void(0)">删除</a>';
        }
        unset($value);
        return $list;
    }

    //获取代理套餐数据
    private function _getAgentData($sid, $limit = 20)
    {
        $map['status'] = 1; //搜索非隐藏内容
        $map['is_del'] = 0;
        $map['id']     = ['IN', "SELECT aid FROM " . C("DB_PREFIX") . "zy_video_mount WHERE mhm_id={$sid} AND is_del=0"]; 
        if (isset($_POST)) {
            $_POST['id']            && $map['id']          = intval($_POST['id']);
            $_POST['album_title']   && $map['album_title'] = array('like', '%' . t($_POST['album_title']) . '%');
        }
        $list = M('album')->where($map)->order('id desc')->findPage($limit);

        foreach ($list['data'] as &$v) {
            $url              = U('course/Album/view', array('id' => $v['id']));
            $v['album_title'] = getQuickLink($url, mStr($v['album_title'], 20), "未知套餐");
            $v['user_title']  = getUserSpace($v['uid'], null, '_blank');
            $v['price']       = $v['price'] . '元';
            $v['ctime']       = date("Y-m-d H:i:s", $v['ctime']);
            $v['cover']       = "<img src=" . getCover($v['cover'], 60, 60) . " width='60px' height='60px'>";
            $v['DOACTION']    = '<a href="' . U('course/AdminCourseOrder/albumUser', array('id' => $v['id'], 'tabHash' => 'albumUser')) . '">学员 | </a> ';
            $v['DOACTION']   .= '<a href="javascript:;" onclick="admin.cancelAgent(' . $v['id'] . ', ' . $sid . ', 3)" >取消代理</a>';
        }
        unset($v);
        return $list;
    }

    /**
     * 套餐对应的提问
     */
    public function askAlbum()
    {
        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();

        $this->pageTab[]             = array('title' => '套餐提问列表', 'tabHash' => 'askAlbum', 'url' => U('course/AdmimAlbum/askAlbum'));
        $this->pageTitle['askAlbum'] = '套餐问题列表';

        if (!$_GET['id']) {
            $this->error('请选择要查看的套餐');
        }

        $field             = 'id,uid,oid,qst_title,qst_comment_count';
        $this->pageKeyList = array('id', 'qst_title', 'uid', 'oid', 'qst_comment_count', 'DOACTION');

        $map['oid']       = intval($_GET['id']);
        $map['parent_id'] = 0; //父类id为0
        $map['type']      = 2;

        $data = D('ZyQuestion', 'course')->getListForId($map, 20, $field);

        foreach ($data['data'] as $key => &$vo) {
            $vo['oid']      = D('Album', 'course')->getAlbumTitleById($vo['oid']);
            $vo['uid']      = getUserName($vo['uid']);
            $vo['DOACTION'] = '<a href="' . U('course/AdminAlbum/answerAlbum', array('oid' => $vo['oid'], 'id' => $vo['id'], 'tabHash' => 'answerAlbum')) . '">查看回答</a> | <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Album\',\'ask\')">删除(连带删除回答及回答的评论)</a>';
        }

        $this->displayList($data);
    }

    /**
     * 提问对应的回答
     */
    public function answerAlbum()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的问题');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();

        $this->pageTab[]                = array('title' => '回答列表', 'tabHash' => 'answerAlbum', 'url' => U('course/AdminAlbum/answerAlbum'));
        $this->pageTitle['answerAlbum'] = '回答列表';
        $this->pageKeyList              = array('id', 'uid', 'oid', 'qst_description', 'DOACTION');
        $this->pageButton[]             = array('title' => '删除提问', 'onclick' => "admin.mzQuestionEdit('delquestion')");

        $field = 'id,uid,oid,qst_description';

        $map['parent_id'] = intval($_GET['id']); //父类id为问题id
        $map['oid']       = intval($_GET['oid']);
        $map['type']      = 2;

        $data = D('ZyQuestion', 'course')->getListForId($map, 20, $field);

        foreach ($data['data'] as $key => &$vo) {
            $vo['oid']      = D('Album', 'course')->getAlbumTitleById($vo['oid']);
            $vo['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $vo['DOACTION'] = '<a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Album\',\'ask\')">删除</a>';
        }
        unset($vo);
        $this->displayList($data);
    }

    //获取机构课程列表
    public function getVideoList()
    {
        $mhm_id = OPEN_SCHOOL ? ($this->school_id?:intval($_POST['mhm_id'])) : 0;
        $time   = time();
        $ids    = rtrim( $_POST['ids'] , ',') ?: '';
        $map  = ['id' => ['in', $ids], '_string' => "is_del=0 AND `mhm_id`=$mhm_id AND is_activity=1 AND uctime>$time AND listingtime<$time"];
        $list = D('ZyVideo', 'course')->where($map)->field('id,video_title')->select();
        echo json_encode($list);exit;
    }

    //选择更多课程
    public function chooseMoreCourse()
    {
        $mhm_id  = OPEN_SCHOOL?$_GET['id']:null;
        $cate_id = end(explode(',', $_GET['cid']));

        $time    = time();
        $map     = [
            "is_del"            => 0, 
            'is_activity'       => 1,
            'uctime'            => ['GT', $time],
            'listingtime'       => ['LT', $time],
            'fullcategorypath'  => ['like', '%,' . $cate_id . ',%'],
            'type'              => ['IN', '1,2']
        ];
        $mhm_id && $map['mhm_id'] = $mhm_id;

        $data    = D('ZyVideo', 'course')->where($map)->order('id desc')->field('id,video_title,teacher_id')->findAll();
        foreach ($data as $key => &$val) {
            $teacher            = M('zy_teacher')->where('id='.$val['teacher_id'])->getField('name');
            $val['video_title'] = $val['video_title'].'-'.$teacher;
        }
        unset($val);
        $this->assign('mhm_id', $mhm_id);
        $this->assign('data', $data);
        $this->display();
    }

    //检索套餐列表
    public function seachVideo()
    {
        $key    = t($_POST['key']);
        $mhm_id = intval(t($_POST['mhm_id']));
        $time   = time();
        $where  = "is_del=0 AND `mhm_id`=$mhm_id AND is_activity=1 AND uctime>$time AND listingtime<$time AND video_title like '%$key%'";

        $videolist = D('ZyVideo', 'course')->where($where)->select();

        $this->assign("list", $videolist);
        $html = $this->fetch("seachVideo");
        echo json_encode($html);exit;
    }

    /**
     * 对回答的评论
     */
    public function commentAlbum()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的回答');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();

        $field = 'id,uid,oid,qst_title';

        $this->pageTab[]                 = array('title' => '评论列表', 'tabHash' => 'commentAlbum', 'url' => U('course/AdminAlbum/commentAlbum'));
        $this->pageTitle['commentAlbum'] = '评论列表';
        $this->pageKeyList               = array('id', 'qst_title', 'uid', 'oid', 'DOACTION');

        $map['parent_id'] = intval($_GET['id']); //父类id为问题id
        $map['oid']       = intval($_GET['oid']);
        $map['type']      = 2;

        $data = D('ZyQuestion', 'course')->getListForId($map, 20, $field);

        foreach ($data['data'] as $key => &$vo) {
            $vo['oid']      = D('Album', 'course')->getAlbumTitleById($vo['oid']);
            $vo['uid']      = getUserName($vo['uid']);
            $vo['DOACTION'] = '<a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Album\',\'ask\')">删除</a>';
        }
        unset($vo);
        $this->displayList($data);
    }

    /******************************************提问结束，笔记开始 ************/

    /**
     * 套餐对应的笔记
     */
    public function noteAlbum()
    {
        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();

        $this->pageTab[]              = array('title' => '套餐笔记列表', 'tabHash' => 'noteAlbum', 'url' => U('course/AdminAlbum/noteAlbum'));
        $this->pageTitle['noteAlbum'] = '套餐笔记列表';

        if (!$_GET['id']) {
            $this->error('请选择要查看的套餐');
        }

        $this->pageKeyList = array('id', 'note_title', 'uid', 'oid', 'note_comment_count', 'DOACTION');

        $map['oid']       = intval($_GET['id']);
        $map['parent_id'] = 0; //父类id为0
        $map['type']      = 2;
        $field            = 'id,uid,oid,note_title,note_comment_count';

        $data = D('ZyNote', 'course')->getListForId($map, 20, $field);

        foreach ($data['data'] as $key => &$vo) {
            $vo['oid']      = D('Album', 'course')->getAlbumTitleById($vo['oid']);
            $vo['uid']      = getUserName($vo['uid']);
            $vo['DOACTION'] = '<a href="' . U('course/AdminAlbum/noteCommentAlbum', array('oid' => $vo['oid'], 'id' => $vo['id'], 'tabHash' => 'noteCommentAlbum')) . '">查看评论</a> | <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Alubm\',\'note\')">删除(连带删除回答及回答的评论)</a>';
        }
        unset($vo);
        $this->displayList($data);
    }

    /**
     * 笔记对应的评论
     */
    public function noteCommentAlbum()
    {

        if (!$_GET['id']) {
            $this->error('请选择要查看的评论');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();

        $this->pageTab[]                     = array('title' => '评论列表', 'tabHash' => 'noteCommentAlbum', 'url' => U('course/AdminAlbum/noteCommentAlbum'));
        $this->pageTitle['noteCommentAlbum'] = '评论列表';
        $this->pageKeyList                   = array('id', 'uid', 'note_description', 'type', 'oid', 'DOACTION');
        $this->pageButton[]                  = array('title' => '删除笔记', 'onclick' => "admin.delNoteAllEdit('delnote')");

        $map['parent_id'] = intval($_GET['id']); //父类id为问题id
        $map['oid']       = intval($_GET['oid']);
        //    $map['type'] = 2;
        $field = 'id,uid,oid,type,note_description';

        $data = D('ZyNote', 'course')->getListForId($map, 20, $field);

        foreach ($data['data'] as $key => &$vo) {
            $vo['type'] = $vo['type'];
            if ($vo['type'] == 1) {
                $vo['oid'] = getVideoNameForID($vo['oid']);
            } else if ($vo['type'] == 2) {
                $vo['oid'] = getAlbumNameForID($vo['oid']);
            } else {
                $vo['oid'] = '不存在';
            }
            $vo['oid']              = '<div style="width:200px;height:30px;overflow:hidden;">' . $vo['oid'] . '</div>';
            $vo['type']             = ($vo['type'] == 1) ? '课程' : '套餐';
            $vo['uid']              = getUserSpace($vo['uid'], null, '_blank');
            $vo['note_description'] = $vo['note_description'];
            $vo['DOACTION']         = '<a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Album\',\'note\')">删除</a>';
        }
        unset($vo);
        $this->_listpk     = 'id';
        $this->allSelected = true;

        $this->displayList($data);
    }

    /**
     * 对笔记评论的回复
     */
    public function noteReplayAlbum()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的评论');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageTitle['noteReplayAlbum'] = '回复列表';
        $this->pageTab[]                    = array('title' => '回复列表', 'tabHash' => 'noteReplayAlbum', 'url' => U('course/AdminAlbum/noteReplayAlbum'));
        $this->pageKeyList                  = array('id', 'note_title', 'uid', 'oid', 'DOACTION');

        $map['parent_id'] = intval($_GET['id']); //父类id为问题id
        $map['oid']       = intval($_GET['oid']);
        $map['type']      = 2;
        $field            = 'id,uid,oid,note_title';
        $data             = D('ZyNote', 'course')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => &$vo) {
            $vo['oid']      = D('Album', 'course')->getAlbumTitleById($vo['oid']);
            $vo['uid']      = getUserName($vo['uid']);
            $vo['DOACTION'] = '<a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Album\',\'note\')">删除</a>';
        }
        unset($vo);
        $this->displayList($data);
    }

    /*******************************************笔记操作结束,评论开始******************/
    /**
     * 套餐对应的评价
     */
    public function reviewAlbum()
    {
        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        if (!$_GET['id']) {
            $this->error('请选择要查看的评价');
        }

        $this->pageTab[]                = array('title' => '套餐评价列表', 'tabHash' => 'reviewAlbum', 'url' => U('course/AdminAlbum/reviewAlbum', array('id' => intval($_GET['id']))));
        $this->pageTitle['reviewAlbum'] = '套餐评价列表';

        $field                = 'id,uid,app_id,to_comment';
        $this->pageKeyList    = array('id', 'to_comment', 'uid', 'app_id', 'DOACTION');
        $map['app_id']        = intval($_GET['id']);
        $map['to_comment_id'] = 0; //父类id为0
        $map['is_del']        = 0;
        $map['app_table']     = 'album';
        $order                = "id DESC";
        $limit                = 20;
        $data                 = M('ZyComment')->where($map)->order($order)->field($field)->findPage($limit);
        foreach ($data['data'] as $key => &$vo) {
            $vo['uid']      = getUserName($vo['uid']);
            $vo['DOACTION'] = '<a href="' . U('course/AdminAlbum/reviewCommentAlbum', array('app_id' => $vo['app_id'], 'id' => $vo['id'], 'tabHash' => 'reviewCommentAlbum')) . '">查看评论</a> | <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Album\',\'comment\')">删除(连带删除回复)</a>';            
            $vo['app_id']   = D('Album', 'course')->getAlbumTitleById($vo['app_id']);
        }
        unset($vo);
        $this->displayList($data);
    }

    /**
     * 评价对应的回复
     */
    public function reviewCommentAlbum()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的评论');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageTitle['reviewCommentAlbum'] = '评论列表';
        $this->pageTab[]                       = array('title' => '评论列表', 'tabHash' => 'reviewCommentAlbum', 'url' => U('course/AdminAlbum/reviewCommentAlbum', array('app_id' => $_GET['app_id'], 'id' => $_GET['id'])));
        $this->pageKeyList                     = array('id', 'uid', 'to_comment', 'app_id', 'DOACTION');
        $this->pageButton[]                    = array('title' => '删除回复', 'onclick' => "admin.delCommentAll('delcommenthuifu')");

        $field                = 'id,uid,app_id,to_comment';
        $map['to_comment_id'] = intval($_GET['id']); //父类id为问题id
        $map['app_id']        = intval($_GET['app_id']);
        $map['is_del']        = 0;
        $map['app_table']     = 'album';
        $order                = "id DESC";
        $limit                = 20;
        $data                 = M('ZyComment')->where($map)->order($order)->field($field)->findPage($limit);
        foreach ($data['data'] as $key => &$vo) {
            $vo['app_id']   = D('Album', 'course')->getAlbumTitleById($vo['app_id']);
            $vo['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $vo['DOACTION'] = "<a href=javascript:admin.commenthuifu(" . $vo['id'] . ",'delcommenthuifu');>删除回复</a>";
        }
        unset($vo);
        $this->displayList($data);
    }

    /**
     * 删除点评
     * @return void
     */
    public function delComment()
    {

        $ids = implode(",", $_POST['ids']);

        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg         = array();
        $where['id'] = array('in', $ids);
        $res         = M('zy_comment')->where($where)->delete();
        if ($res !== false) {
            $msg['data']   = "刪除成功！";
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data'] = "删除失败!";
            echo json_encode($msg);
        }
    }

    //删除问答回复
    public function delcommenthuifu()
    {
        $ids = implode(",", $_POST['ids']);

        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg         = array();
        $where['id'] = array('in', $ids);
        $res         = M('zy_comment')->where($where)->delete();
        if ($res !== false) {
            $msg['data']   = "刪除成功！";
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data'] = "删除失败!";
            echo json_encode($msg);
        }
    }
    //****************************评论结束***********************//
    /**
     * 删除提问、回答、评论
     *
     */
    public function delProperty()
    {
        if (!$_POST['id']) {
            exit(json_encode(array('status' => 0, 'info' => '错误的参数')));
        }

        if (!$_POST['property'] || !in_array($_POST['property'], array('ask', 'note', 'review', 'comment'))) {
            exit(json_encode(array('status' => 0, 'info' => '参数错误')));
        }

        if ($_POST['property'] == 'ask') {
            $result = D('ZyQuestion', 'course')->doDeleteQuestion(intval($_POST['id']));
        } else if ($_POST['property'] == 'note') {
            $result = D('ZyNote', 'course')->doDeleteNote(intval($_POST['id']));
        } else if ($_POST['property'] == 'review') {
            $result = D('ZyReview', 'classroom')->doDeleteReview(intval($_POST['id']));
        } else if ($_POST['property'] == 'comment') {
            $pid     = intval($_POST['id']);
            $myIds[] = $pid;
            $this->_getPids($pid, $myIds);
            $myIds = $myIds ? implode(',', $myIds) : 0;
            //开始删除提问
            $res = M('zy_comment')->where(array('id' => array('in', (string) $myIds)))->delete();
            if ($res !== false) {
                $result['status'] = 1;
            }
        }
        if ($result['status'] == 1) {
            exit(json_encode(array('status' => 1, 'info' => '删除成功')));
        } else {
            exit(json_encode(array('status' => 0, 'info' => '删除失败，请稍后再试')));
        }
    }

    //先找到这个提问下面的所有子项
    private function _getPids($_ids, &$myIds = array())
    {
        $ids  = array();
        $pids = M('zy_comment')->where(array('to_comment_id' => array('in', (string) $_ids)))->field('id')->select();

        foreach ($pids as $value) {
            $ids[]   = $value['id'];
            $myIds[] = $value['id'];
        }
        $ids = $ids ? implode(',', $ids) : 0;
        if (count($pids)) {
            $this->_getPids($ids, $myIds);
        }
        return null;
    }

    /**
     * 套餐后台管理菜单
     * @return void
     */
    private function _initCourseListAdminMenu()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('course/AdminAlbum/index'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addAlbum', 'url' => U('course/AdminAlbum/addAlbum'));
        $this->pageTab[] = array('title' => '回收站', 'tabHash' => 'recycle', 'url' => U('course/AdminAlbum/recycle'));
        $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('course/AdminAlbum/export'));
    }

    /**
     * 套餐后台的标题
     */
    private function _initCourseListAdminTitle()
    {
        $this->pageTitle['index']    = '列表';
        $this->pageTitle['addAlbum'] = '添加';
        $this->pageTitle['recycle']  = '回收站';
        $this->pageTitle['export']   = '导出';
    }

    /**
     * 挂载套餐
     */
    public function openMount()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['id']     = $id;
        $data['atime'] = time();
        $result        = M('album')->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, '挂载失败', 0);
            return;
        }

        $this->ajaxReturn(null, '挂载成功', 1);
    }

    /**
     * 取消挂载套餐
     */
    public function closeMount()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['id'] = $id;
        $result    = M('album')->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, '取消挂载失败', 0);
            return;
        }

        $this->ajaxReturn(null, '取消挂载成功', 1);
    }

    /**
     * 导出
     */
    public function export()
    {
        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageKeyList = ['type', 'album', 'id_section'];
        $this->opt['type'] = [1 => '套餐', 2 => '课程'];
        $album             = M('album')->where(['is_del' => 0, 'status' => 1, 'mhm_id'=>$this->school_id])->order('ctime desc,id desc')->getField('id,album_title');
        foreach ($album as &$v) {
            $v = mStr($v, 10);
        }
        unset($v);
        $this->opt['album'] = $album;
        $this->savePostUrl  = U('course/AdminAlbum/doExport');
        $this->submitAlias  = '导出';
        $this->displayConfig(['type' => 1]);

    }

    /**
     * 处理导出
     */
    public function doExport()
    {

        if (!$_POST) {
            header('HTTP/1.1 401 Unauthorized');
            header('status: 401 Unauthorized');
        }
        //id区间
        (isset($_POST['id_section']) && $_POST['id_section'] != 0) && $id = t($_POST['id_section']);
        $ids                                                              = explode(',', $id);
        if (count($ids) == 2 && $ids[1] - $ids[0] <= 5000) {
            $map['id'] = ['between', [$ids[0], $ids[1]]];
        } else if (count($ids) == 1 || $ids[1] - $ids[0] > 5000) {
            $map['id'] = ['between', [$ids[0], $ids[0] + 5000]];
        }
        //导出类型
        $type = intval($_POST['type']);
        switch ($type) {
            case 1:
                $xlsCell = [
                    ['id', '编号'],
                    ['album_title', '套餐名称'],
                    ['price', '价格'],
                    ['ocount', '学习人数'],
                    ['mcount', '学习人数(营销)'],
                    ['uid', '创建者'],
                    ['ctime', '创建时间'],
                ];
                $eTitle  = '套餐课';
                $xlsData = $this->_getAlbumData($map);
                break;
            case 2:
                $xlsCell = [
                    ['id', '编号'],
                    ['video_title', '课程名称'],
                    ['v_price', '价格'],
                    ['uid', '上传者'],
                    ['teacher_id', '讲师名称'],
                    ['ctime', '创建时间'],
                ];
                $album_title = M('album')->where(['id' => $_POST['album']])->getField('album_title');
                $eTitle      = '《' . $album_title . '》-- 课程';
                $xlsData     = $this->_getCourseData($map, $_POST['album']);
                break;

        }
        if (!$xlsData) {
            $this->error('暂无数据可导出');exit;
        }
        model('Excel')->export($eTitle, $xlsCell, $xlsData);
    }

    //获取套餐数据
    private function _getAlbumData($map)
    {
        $this->school_id && $map['mhm_id'] = $this->school_id;
        $map['status']                     = 1;
        $map['is_del']                     = 0;
        $field                             = 'id,album_title,price,order_count,order_count_mark,uid,ctime';
        $list                              = M('album')->where($map)->field($field)->order('ctime desc,id desc')->findAll();

        foreach ($list as &$v) {
            $v['album_title'] = mStr($v['album_title'], 10);
            $v['uid']         = getUserName($v['uid']);
            $v['price']       = $v['price'] . '元';
            $v['ctime']       = date("Y-m-d H:i:s", $v['ctime']);
            $v['ocount']      = $v['order_count'];
            $v['mcount']      = $v['order_count_mark'];
            unset($v['order_count_mark'], $v['order_count']);
        }
        unset($v);
        return $list;
    }

    /**
     * 套餐-课程列表
     */
    private function _getCourseData($map, $album_id)
    {
        $link = M('album_video_link')->where(array('album_id' => $album_id))->select();
        $vIds = array_column($link, 'video_id');
        if (!empty($vIds)) {
            $map['id']          = array('in', $vIds);
            $map['is_activity'] = 1;
            $field              = 'id,uid,video_title,v_price,teacher_id,ctime';
            $list               = M('zy_video')->where($map)->field($field)->order('ctime desc,id desc')->findAll();
            foreach ($list as &$value) {
                $value['video_title'] = mStr($value['video_title'], 10);
                $value['uid']         = getUserName($value['uid']);
                $value['teacher_id']  = M('zy_teacher')->where(array('id' => $value['teacher_id']))->getField('name');
                $value['ctime']       = date("Y-m-d H:i:s", $value['ctime']);
            }
            unset($value);
        } else {
            $list = array();
        }
        return $list;
    }
}
