<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * @author   Martinsun<syh@sunyonghong.com>
 * @version Eduline4.0
 */
class AdminTeacherAction extends AdministratorAction
{
    protected $cc_video_config = array();

    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
    }

    /**
     * 初始化专题配置
     *
     * @return void
     */
    private function _initTab()
    {
        // Tab选项
        $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('classroom/AdminTeacher/index'));
        // $this->pageTab[] = array('title' => '禁用', 'tabHash' => 'dellist', 'url' => U('classroom/AdminTeacher/dellist'));
        $this->pageTab[] = array('title' => '待审', 'tabHash' => 'unverify', 'url' => U('classroom/AdminTeacher/unverify'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'add', 'url' => U('classroom/AdminTeacher/add'));
        $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('classroom/AdminTeacher/export'));
    }

    public function index()
    {
        $this->_initTab();
        $this->pageTitle['index'] = '已审';
        //$_REQUEST['tabHash'] = 'index';
        $name   = t($_POST['name']); //获取讲师姓名
        $uname  = t($_POST['uname']); //获取用户名
        $mhm_id = intval($_POST['mhm_id']); //获取机构id
        $best   = t($_POST['is_best']); //获取讲师简介

        // 页面具有的字段，可以移动到配置文件中！！！
        $this->pageKeyList  = array('id', 'face', 'name', 'uname', 'info', 'ctime', 'DOACTION');    // 'is_del',
        $this->searchKey    = array('name','uname', 'is_best');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delTeacherAll('disableTeacher','teacher')");

        $this->opt['is_best'] = array('0' => '不限', '1' => '是', '2' => '否');
        if ($this->open_school) {
            array_splice($this->searchKey, 4, 0, ['school_title']);
            array_splice($this->searchKey, 2, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
            $this->opt['mhm_id'] = array('0' => '不限');
            if ($school) {
                $this->opt['mhm_id'] += $school;
            }
        }

        $map           = [];
        $map['is_del'] = 0;

        if (!empty($uname)) {
            $map['uid'] = $uname;
        }
        if (!empty($name)) {
            $map['name'] = array("like", "%$name%");
        }
        if (!empty($mhm_id)) {
            $map['mhm_id'] = $mhm_id;
        }
        if (!empty($best)) {
            if ($best == 2) {
                $map['is_best'] = 0;
            } else {
                $map['is_best'] = $best;
            }

        }

        $this->school_id && $map['mhm_id'] = $this->school_id;
        $map['verified_status'] = 1;
        $order                  = 'id DESC';

        $trlist = M('zy_teacher')->where($map)->order($order)->findPage(20);
        foreach ($trlist['data'] as &$val) {
            $val['name']  = '<a href="' . U('classroom/Teacher/about', array('id' => $val['id'])) . '" target="_bank">' . $val['name'] . '</a>';
            $val['info']  = mStr(t($val['info']), 15);
            $val['uname'] = getUserSpace($val['uid'], null, '_blank');
            if (OPEN_SCHOOL) {
                //处理机构信息
                $s_map  = array('id' => $val['mhm_id']);
                $school = D('School', 'school')->getSchoolFindStrByMap($s_map, 'title,doadmin');
                if ($school) {
                    $url                 = getDomain($school['doadmin'], $val['mhm_id']);
                    $val['school_title'] = getQuickLink($url, $school['title'], "平台所有");
                } else {
                    $val['school_title'] = "<span style='color: red;'>平台所有</span>";
                }
            }
            $val['ctime'] = date("Y-m-d H:i:s", $val['ctime']);
            $val['face']  = $val['head_id'] ? "<img src=" . getAttachUrlByAttachId($val['head_id']) . " width='60px' height='60px'>" : "<img src=" . getUserFace($val['uid']) . " width='60px' height='60px'>";

            // if ($val['is_del'] == 1) {
            //     $val['DOACTION'] = '<a href="javascript:admin.mzTeacherEdit(' . $val['id'] . ',\'closeTeacher\',\'启用\',\'讲师\',\'teacher\');">启用</a>';
            //     $val['is_del']   = "<span style='color: red;'>禁用</span>";
            // } else {
            //     $val['DOACTION'] = '<a href="javascript:admin.mzTeacherEdit(' . $val['id'] . ',\'closeTeacher\',\'禁用\',\'讲师\',\'teacher\');">禁用</a>';
            //     $val['is_del']   = "<span style='color: green;'>正常</span>";
            // }

            $val['DOACTION'] = '<a href="javascript:;" onclick="admin.delTeacherAll(\'disableTeacher\', \'teacher\', ' . $val['id'] . ')">删除</a>';
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminTeacher/add', array('id' => $val['id'], 'tabHash' => 'add')) . ";>编辑</a>";
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminTeacher/courseShow', array('id' => $val['id'], 'tabHash' => 'courseShow')) . ";>课程展示</a>";
        }
        unset($val);
        $this->_listpk = 'id';
        $this->displayList($trlist);
    }

    /**
     * 讲师管理 - 禁用列表
     */
    public function dellist()
    {
        // $this->_initTab();
        // $_REQUEST['tabHash']        = 'dellist';
        // $this->pageTitle['dellist'] = '禁用';

        // // 页面具有的字段，可以移动到配置文件中！！！
        // $this->pageKeyList  = array('id', 'face', 'name', 'uname', 'info', 'ctime', 'is_del', 'DOACTION');
        // $this->searchKey    = array('name','uname', 'is_best');
        // $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        // $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delTeacherAll('disableTeacher','teacher')");

        // $this->opt['is_best'] = array('0' => '不限', '1' => '是', '2' => '否');
        // if ($this->open_school) {
        //     array_splice($this->searchKey, 4, 0, ['school_title']);
        //     array_splice($this->searchKey, 2, 0, ['mhm_id']);
        //     $school              = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
        //     $this->opt['mhm_id'] = array('0' => '不限');
        //     if ($school) {
        //         $this->opt['mhm_id'] += $school;
        //     }
        // }

        // $map           = [];
        // $map['is_del'] = 1;

        // if (!empty($uname)) {
        //     $map['uid'] = $uname;
        // }
        // if (!empty($name)) {
        //     $map['name'] = array("like", "%$name%");
        // }
        // if (!empty($mhm_id)) {
        //     $map['mhm_id'] = $mhm_id;
        // }
        // if (!empty($best)) {
        //     if ($best == 2) {
        //         $map['is_best'] = 0;
        //     } else {
        //         $map['is_best'] = $best;
        //     }

        // }

        // $this->school_id && $map['mhm_id'] = $this->school_id;
        // $map['verified_status'] = 1;
        // $order                  = 'id DESC';

        // $trlist = M('zy_teacher')->where($map)->order($order)->findPage(20);
        // foreach ($trlist['data'] as &$val) {
        //     $val['name']  = '<a href="' . U('classroom/Teacher/about', array('id' => $val['id'])) . '" target="_bank">' . $val['name'] . '</a>';
        //     $val['info']  = mStr(t($val['info']), 15);
        //     $val['uname'] = getUserSpace($val['uid'], null, '_blank');
        //     if (OPEN_SCHOOL) {
        //         //处理机构信息
        //         $s_map  = array('id' => $val['mhm_id']);
        //         $school = D('School', 'school')->getSchoolFindStrByMap($s_map, 'title,doadmin');
        //         if ($school) {
        //             $url                 = getDomain($school['doadmin'], $val['mhm_id']);
        //             $val['school_title'] = getQuickLink($url, $school['title'], "平台所有");
        //         } else {
        //             $val['school_title'] = "<span style='color: red;'>平台所有</span>";
        //         }
        //     }
        //     $val['ctime'] = date("Y-m-d H:i:s", $val['ctime']);
        //     $val['face']  = $val['head_id'] ? "<img src=" . getAttachUrlByAttachId($val['head_id']) . " width='60px' height='60px'>" : "<img src=" . getUserFace($val['uid']) . " width='60px' height='60px'>";

        //     if ($val['is_del'] == 1) {
        //         $val['DOACTION'] = '<a href="javascript:admin.mzTeacherEdit(' . $val['id'] . ',\'closeTeacher\',\'启用\',\'讲师\',\'teacher\');">启用</a>';
        //         $val['is_del']   = "<span style='color: red;'>禁用</span>";
        //     } else {
        //         $val['DOACTION'] = '<a href="javascript:admin.mzTeacherEdit(' . $val['id'] . ',\'closeTeacher\',\'禁用\',\'讲师\',\'teacher\');">禁用</a>';
        //         $val['is_del']   = "<span style='color: green;'>正常</span>";
        //     }
        //     $val['DOACTION'] .= " | <a href=" . U('classroom/AdminTeacher/add', array('id' => $val['id'], 'tabHash' => 'add')) . ";>编辑</a>";
        //     $val['DOACTION'] .= " | <a href=" . U('classroom/AdminTeacher/courseShow', array('id' => $val['id'], 'tabHash' => 'courseShow')) . ";>课程展示</a>";
        // }
        // unset($val);
        // $this->_listpk = 'id';
        // $this->displayList($trlist); 
    }

    public function unverify()
    {
        $this->_initTab();
        $this->pageTitle['unverify'] = '待审';
        //$_REQUEST['tabHash'] = 'index';
        $name = t($_POST['name']); //获取讲师姓名
        $best = t($_POST['is_best']); //获取讲师简介

        // 页面具有的字段，可以移动到配置文件中！！！
        $this->pageKeyList  = array('id', 'face', 'name', 'info', 'reason', 'certification', 'ctime', 'DOACTION');
        $this->searchKey    = array('name', 'is_best');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delTeacherAll('disableTeacher','teacher')");

        $this->opt['is_best'] = array('-1' => '不限', '0' => '否', '1' => '是');
        if ($this->open_school) {
            array_splice($this->searchKey, 3, 0, ['school_title']);
            array_splice($this->searchKey, 1, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = array('0' => '不限');
            if ($school) {
                $this->opt['mhm_id'] += $school;
            }
        }

        $map           = [];
        $map['is_del'] = 0;

        if (!empty($name)) {
            $map['name'] = array("like", "%$name%");
        }

        if (OPEN_SCHOOL && !$this->school_id) {//管理员&运营人员
            //默认机构
            $default_school = M('school')->where('is_default=1')->getField('id');
            $map['mhm_id']  = $default_school;
        } else if ($this->school_id ){//机构管理员
            $map['mhm_id'] = $this->school_id;
        } else {//单机构
            $map['mhm_id'] = 0;
        }

        $map['verified_status'] = 0;
        $order                  = 'id DESC';

        $trlist                 = M('zy_teacher')->where($map)->order($order)->findPage(20);

        foreach ($trlist['data'] as &$val) {
            $val['name']   = '<a href="' . U('classroom/Teacher/about', array('id' => $val['id'])) . '" target="_bank">' . $val['name'] . '</a>';
            $val['info']   = mStr(t($val['info']), 50);
            $val['reason'] = mStr(t($val['reason']), 30);

            if (OPEN_SCHOOL) {
                //处理机构信息
                $s_map  = array('id' => $val['mhm_id']);
                $school = D('School', 'school')->getSchoolFindStrByMap($s_map, 'title,doadmin');
                if ($school) {
                    $url                 = getDomain($school['doadmin'], $val['mhm_id']);
                    $val['school_title'] = getQuickLink($url, $school['title'], "平台所有");
                } else {
                    $val['school_title'] = "<span style='color: red;'>平台所有</span>";
                }
            }

            if ($val['attach_id']) {
                $a                    = explode('|', $val['attach_id']);
                $val['certification'] = "";
                foreach ($a as $key => $v) {
                    if ($v !== "") {
                        $attachInfo = D('attach')->where("attach_id=$a[$key]")->find();
                        $val['certification'] .= mStr($attachInfo['save_name'], 25) . '&nbsp;<a href="' . getImageUrl($attachInfo['save_path']) . $attachInfo['save_name'] . '" target="_blank">下载</a><br />';
                    }
                }
                unset($a);
            }

            $val['ctime']    = date("Y-m-d H:i:s", $val['ctime']);
            $val['face']     = $val['head_id'] ? "<img src=" . getAttachUrlByAttachId($val['head_id']) . " width='60px' height='60px'>" : "<img src=" . getUserFace($val['uid']) . " width='60px' height='60px'>";
            $val['DOACTION'] = '<a href="javascript:void(0)" onclick="admin.verify(' . $val['id'] . ',1)">通过</a> - ';
            $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.getVerifyBox(' . $val['id'] . ')">驳回</a>';
        }
        unset($val);
        $this->_listpk = 'id';
        $this->displayList($trlist);
    }

    /**
     * 添加讲师
     * Enter description here ...
     */
    public function add()
    {
        $this->_initTab();
        $this->pageTitle['add'] = '添加';
        $_REQUEST['tabHash']    = 'add';
        $id                     = intval($_GET['id']);
        if ($id) {
            $this->pageKeyList = array('category', 'name', 'title_category','keyws','description', 'head_id', 'info', 'is_best', 'best_sort');
            $this->notEmpty    = array('name');
        } else {
            $this->pageKeyList = array('category', 'name', 'title_category','keyws','description', 'email', 'phone', 'password', 'sex', 'head_id', 'info', 'is_best', 'best_sort');
            $this->notEmpty    = array('email', 'phone', 'name', 'password');
        }
        $zyTeacher         = M('zy_teacher')->where('id=' . $id)->find();
        if ($this->open_school) {
            array_unshift($this->pageKeyList, ['mhm_id']);
            if($id){
                $this->opt['mhm_id'] = M('school')->where(['id'=>$zyTeacher['mhm_id']])->getField('id,title');
            }else{
                $schoolInfo = D('School', 'school')->getAllSchol(array('status'=>1, 'is_del'=>0, 'is_agent'=>0), 'id,title');
                $this->opt['mhm_id'] = $schoolInfo ? [0=>'请选择'] + $schoolInfo : [0=>'请选择'];
            }
        }
        $title_category = M('zy_teacher_title_category')->where('is_del=0')->order('sort asc')->findAll();
        $this->opt['title_category'] = array_column($title_category, 'title', 'zy_teacher_title_category_id') ;
        // 字段选项配置
        $this->opt['sex']     = array('1' => '男', '2' => '女');
        $this->opt['is_best'] = array('0' => '否', '1' => '是');

        $this->savePostUrl = U('classroom/AdminTeacher/doAdd', 'id=' . $id);
        $this->onsubmit    = "admin.SubmitCheck($id)";
        
        $mhm_id = $id?$zyTeacher['mhm_id']:$this->school_id;
        $_POST['mhm_id'] && $mhm_id = $_POST['mhm_id']; // 切换机构
        ob_start();
        echo W('CategoryLevel', array('table' => 'zy_teacher_category', 'id' => 'teacher_level', 'default' => trim($zyTeacher['fullcategorypath'], ','), 'mhm_id'=>$mhm_id));
        $output = ob_get_contents();
        ob_end_clean();
        if($this->isAjax()){    // 切换机构同步讲师分类
            echo json_encode(['html'=>$output,'status'=>1]);exit;
        }
        $zyTeacher['category'] = $output;
        $this->onload[] = 'admin.onTeacherCateWithSchool()';
        $this->displayConfig($zyTeacher);
    }

    /**
     * 提交添加讲师
     * @return void
     */
    public function doAdd()
    {
        $id                       = intval($_GET['id']);
        $myAdminLevelhidden       = getCsvInt(t($_POST['teacher_levelhidden']), 0, true, true, ','); //处理分类全路径
        $fullcategorypath         = explode(',', $_POST['teacher_levelhidden']);
        $category                 = array_pop($fullcategorypath);
        $category                 = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况
        $data['teacher_category'] = '0' ? array_pop($fullcategorypath) : $category;
        $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
        $data['name']             = t($_POST['name']);
        $data['title_category']   = intval($_POST['title_category']);
        $data['head_id']          = intval($_POST['head_id']);
        $data['info']             = $_POST['info'];
        $data['is_best']          = intval($_POST['is_best']);
        $data['best_sort']        = intval($_POST['best_sort']);
        $data['verified_status']  = 1;
        $data['mhm_id']           = $this->open_school ? intval($_POST['mhm_id']) : $this->school_id;

        if($this->open_school){
            if (!$data['mhm_id']) {
                $this->error('请选择机构');
            }
        }        
        if (!$data['teacher_category']) {
            $this->error('请选择分类');
        }
        if (!$data['name']) {
            $this->error('请输入讲师姓名');
        }
        $data['keyws']             = t($_POST['keyws']);
        $data['description']             = t($_POST['description']);
        if ($id) { //修改
            $res = M('zy_teacher')->where("id=$id")->save($data);
            if ($res !== false) {
                $this->success("修改成功");
            } else {
                $this->error("修改失败");
            }
        } else {
            $data['name']     = t($_POST['name']);
            $data['phone']    = t($_POST['phone']);
            $data['email']    = t($_POST['email']);
            $data['password'] = t($_POST['password']);
            $data['sex']      = intval($_POST['sex']);
            $data['ctime']    = time();
            if (empty($data['email'])) {
                $this->error("请输入邮箱");
            }
            $email = preg_match("/^\w+((-\w+)|(\.\w+))*\@[A-Za-z0-9]+((\.|-)[A-Za-z0-9]+)*\.[A-Za-z0-9]+$/", $data['email']);
            if ($email == 0) {
                $this->error("邮箱格式错误");
            }

            if (empty($data['phone'])) {
                $this->error("请输入手机号");
            }

            $phone = preg_match(\Model\ValidateModel::get('phone'), $data['phone']);

            if (strlen($_POST['phone']) !== 11 || $phone == 0) {
                $this->error("请输入正确的手机号");
            }
            if (empty($data['password'])) {
                $this->error("请输入密码");
            }
            if (strlen($data['password']) < 6 || strlen($data['password']) > 20) {
                $this->error("密码长度为6-20位");
            }

            $user         = model('User');
            $map          = $user->create();
            $map['uname'] = $data['name'];
            // 审核与激活修改
            $map['is_active'] = 1;
            $map['is_audit']  = 1;
            $map['is_init']   = 1;
            $map['mhm_id']    = $data['mhm_id'];

            if ($_uid = $user->addUser($map)) {
                $uid                   = $_uid;
                $maps['uid']           = $uid;
                $maps['user_group_id'] = 3;
                $exist                 = D('user_group_link')->where($maps)->find();
                if (!$exist) {
                    D('user_group_link')->add($maps);
                    model('User')->cleanCache($uid);
                    // 清除用户组缓存
                    model('Cache')->rm('user_group_' . $uid);
                    // 清除权限缓存
                    model('Cache')->rm('perm_user_' . $uid);
                }
                $data['uid'] = $_uid;
            } else {
                $this->error($user->getError());
            }

            $res = M('zy_teacher')->add($data);
            if ($res) {
                $this->success("添加成功");
            } else {
                $user->trueDeleteUsers($data['uid']);
                $this->error("添加失败");
            }
        }
    }

    /**
    *批量禁用 讲师文章/经历/风采
    */
    public function disableTeacher(){
        $ids = implode(",",$_POST['ids']);
        $ids = trim(t($ids),",");
        if($ids==""){
            $ids= $_POST['ids'];
        }
        $msg = array();
        $where['id'] = array('in',$ids);

        $data['is_del'] = 2;
        $res = M('zy_teacher')->where($where)->save($data);

        if( $res !== false){
            //记录日志
            if($data['is_del'] == 2){
                $name = getUsername($this->mid);
                $title = '讲师';
                LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            }
            //删除用户讲师用户组
            $uids   = M('zy_teacher')->where($where)->field('uid')->findAll();
            foreach ($uids as $k => $val) {
                $group_id = model('UserGroupLink')->getUserGroup($val['uid']);
                $group_id = $group_id[$val['uid']];
                $key = array_search('3',$group_id);
                if ($key !== false){
                    array_splice($group_id, $key, 1);
                    model('UserGroupLink')->domoveUsergroup($val['uid'], implode(',', $group_id));
                }
            }
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        }else{
            $msg['data'] = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    /**
     * 驳回理由窗口
     * @return void
     */
    public function getVerifyBox()
    {
        $id = intval($_GET['id']);
        $this->assign('id', $id);
        $this->display('verifyBox');
    }

    /**
     * 执行认证
     * @return json 返回操作后的JSON信息数据
     */
    public function doVerify()
    {
        $id                      = $_POST['id'];
        $data['verified_status'] = intval($_POST['status']);
        if ($data['verified_status'] == 2) {
            //驳回
            $data['reason_no'] = t($_POST['reason']);
        }

        $res = M('zy_teacher')->where('id=' . $id)->save($data);
        if ($res != false) {
            $return['status'] = 1;
            $return['data']   = "操作成功";
            if ($data['verified_status'] == 1) {
                $verifyInfo            = M('zy_teacher')->where('id=' . $id)->find();
                $maps['uid']           = $verifyInfo['uid'];
                $maps['user_group_id'] = 3;
                $exist                 = D('user_group_link')->where($maps)->find();
                if (!$exist) {
                    D('user_group_link')->add($maps);
                    // 清除用户组缓存
                    model('Cache')->rm('user_group_' . $verifyInfo['uid']);
                    // 清除权限缓存
                    model('Cache')->rm('perm_user_' . $verifyInfo['uid']);

                    model('Notify')->sendNotify($verifyInfo['uid'], 'admin_user_doverify_ok');
                }
                // 讲师认证后修改用户机构
                $u_map['uid']       = $verifyInfo['uid'];
                $u_data['mhm_id']   = $verifyInfo['mhm_id'];
                M('user')->where($u_map)->save($u_data);
                //添加积分操作
                $credit = M('credit_setting')->where(array('id' => 39, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] > 0) {
                    $ztype = 6;
                    $note  = '申请成为讲师获得的积分';
                }
                model('Credit')->addUserCreditRule($u_map['uid'], $ztype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            }
        } else {
            $return['status'] = 1;
            $return['data']   = "操作失败";
        }
        echo json_encode($return);exit();
    }

    /**
     * 讲师课程展示
     * Enter description here ....
     */
    public function courseShow()
    {
        $this->pageTab[] = array('title' => '课程展示', 'tabHash' => 'courseShow', 'url' => U('course/AdminTeacher/courseShow'));

        $id = intval($_GET['id']);

        $_REQUEST['tabHash'] = 'courseShow';

        $this->pageKeyList = array('video_title', 'cover', 't_price', 'video_collect_count', 'video_comment_count', 'video_question_count', 'video_note_count', 'video_score', 'video_order_count');
        $this->searchKey   = array('video_title');

        $map['type']       = 1;
        $map['teacher_id'] = $id;
        $res               = M('zy_video')->where($map)->findPage(20);
        foreach ($res['data'] as &$value) {
            $url                  = U('course/Video/view', array('id' => $value['id']));
            $value['video_title'] = getQuickLink($url, $value['video_title'], "未知课程");
            $value['cover']       = "<img src=" . getCover($value['cover'], 60, 60) . " width='60px' height='60px'>";
        }
        unset($value);
        $this->assign('pageTitle', '课程展示');
        $this->_listpk     = 'id';
        $this->allSelected = true;
        $this->displayList($res);
    }
    /**
     * 禁用/启用 讲师/文章/经历/相册/相册详情
     */
    public function closeTeacher()
    {
        $id       = implode(",", $_POST['id']);
        $category = t($_POST['category']);
        $id       = trim(t($id), ",");
        if ($id == "") {
            $id = $_POST['id'];
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $id),
        );
        $map = array(
            'pic_id' => array('in', $id),
        );
        if ($category == 'teacher') {
            $is_del = M('zy_teacher')->where($where)->getField('is_del');
        } else if ($category == 'article') {
            $is_del = M('zy_teacher_article')->where($where)->getField('is_del');
        } else if ($category == 'details') {
            $is_del = M('zy_teacher_details')->where($where)->getField('is_del');
        } else if ($category == 'style') {
            $is_del = M('zy_teacher_photos')->where($where)->getField('is_del');
        } else if ($category == 'photoDeatils') {
            $is_del = M('zy_teacher_photos_data')->where($map)->getField('is_del');
        }

        if ($is_del == 1) {
            $data['is_del'] = 0;
        } else {
            $data['is_del'] = 1;
        }

        if ($category == 'teacher') {
            $res = M('zy_teacher')->where($where)->save($data);
        } else if ($category == 'article') {
            $res = M('zy_teacher_article')->where($where)->save($data);
        } else if ($category == 'details') {
            $res = M('zy_teacher_details')->where($where)->save($data);
        } else if ($category == 'style') {
            $res = M('zy_teacher_photos')->where($where)->save($data);
            $res = M('zy_teacher_photos_data')->where('photo_id=' . $id)->save($data);
        } else if ($category == 'photoDeatils') {
            $res = M('zy_teacher_photos_data')->where($map)->save($data);
        }

        if ($res !== false) {
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    // /**
    //  * 评价对应的回复
    //  */
    // public function reviewCommentAlbum()
    // {
    //     if (!$_GET['id']) {
    //         $this->error('请选择要查看的评论');
    //     }
    //     // dump($_GET);exit;
    //     $this->_initClassroomListAdminTitle();
    //     $this->_initClassroomListAdminMenu();

    //     $this->pageTab[]                       = array('title' => '评论列表', 'tabHash' => 'reviewCommentAlbum', 'url' => U('course/AdminLineClass/reviewCommentAlbum', array('oid' => $_GET['oid'], 'id' => $_GET['id'])));
    //     $this->pageButton[]                    = array('title' => '删除回复', 'onclick' => "admin.delReviewAll('delReview')");
    //     $this->pageTitle['reviewCommentAlbum'] = '评论列表';

    //     $field             = 'id,uid,oid,review_description';
    //     $this->pageKeyList = array('id', 'uid', 'review_description', 'oid', 'DOACTION');

    //     $map['parent_id'] = intval($_GET['id']); //父类id为问题id
    //     $map['oid']       = intval($_GET['oid']);
    //     $map['type']      = 4;

    //     $data = D('ZyReview', 'classroom')->getListForId($map, 20, $field);

    //     foreach ($data['data'] as $key => $vo) {
    //         $data['data'][$key]['oid']      = D('ZyVideo','course')->getVideoTitleById($vo['oid']);
    //         $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
    //         $data['data'][$key]['DOACTION'] = "<a href=javascript:admin.reviewhuifu(" . $vo['id'] . ",'delreviewhuifu');>删除回复</a>";
    //     }

    //     $this->displayList($data);
    // }

    // /**
    //  * 课程后台管理菜单
    //  * @return void
    //  */
    // private function _initClassroomListAdminMenu()
    // {
    //     $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminLineClass/index'));
    //     $this->pageTab[] = array('title'=>'待审','tabHash'=>'unauditList','url'=>U('course/AdminLineClass/unauditList'));
    //     $this->pageTab[] = array('title' => '回收站', 'tabHash' => 'recycle', 'url' => U('course/AdminLineClass/recycle'));
    //     $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addVideo', 'url' => U('course/AdminLineClass/addVideo'));
    // }

    // /**
    //  * 课程后台的标题
    //  */
    // private function _initClassroomListAdminTitle()
    // {
    //     $this->pageTitle['index']    = '已审';
    //     $this->pageTitle['recycle']  = '回收站';
    //     $this->pageTitle['addVideo'] = '添加';
    // }
    /**
     * 导出
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function export()
    {
        $this->_initTab();
        $this->pageKeyList = ['status','id_section'];
        if ($this->open_school) {
            array_splice($this->pageKeyList, 0, 0, ['mhm_id']);
            $school    = D('School', 'school')->getAllSchol('', 'id,title');
            $school[0] = '全部';
            ksort($school);
            $this->opt['mhm_id'] = $school;
        }
        $this->opt['status'] = [-1 => '全部', 0 => '待审核', 1 => '已审核', 2 => '未通过审核'];
        $this->savePostUrl   = U('classroom/AdminTeacher/doExport');
        $this->submitAlias   = '导出';
        $this->displayConfig(['status' => -1]);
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
        (isset($_POST['status']) && $_POST['status'] != -1) && $map['verified_status'] = intval($_POST['status']);
        (isset($_POST['mhm_id']) && $_POST['mhm_id'] != 0) && $map['mhm_id']           = intval($_POST['mhm_id']);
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

        $listData = D('ZyTeacher', 'classroom')->where($map)->order('id desc')->select();
        if (!$listData) {
            $this->error("暂无讲师可导出");
        }
        $xlsCell = [
            ['id', '讲师编号'],
            ['name', '讲师姓名'],
            ['course_count', '课程总数'],
            ['views', '讲师浏览量'],
            ['is_best', '是否精选讲师'],
            ['verified_status', '讲师认证状态'],
            ['ctime', '讲师注册时间'],
        ];
        if (OPEN_SCHOOL) {
            array_splice($xlsCell, 4, 0, [['mhm_id', '所属机构']]);
        }
        if ($listData) {
            $status = [0 => '待审核', 1 => '已审核', 2 => '审核未通过'];
            foreach ($listData as &$v) {
                $v['is_best']         = $v['is_best'] == 1 ? '是' : "否";
                $v['verified_status'] = $status[$v['verified_status']];
                if (OPEN_SCHOOL) {
                    $v['mhm_id'] = $v['mhm_id'] ? D('School', 'school')->getSchooldStrByMap(['id' => $v['mhm_id']], 'title') : '';
                }
                $v['ctime'] = date("Y-m-d H:i:s", $v['ctime']);
                // 获取讲师的课程数量
                $v_count           = (int) D('ZyVideo', 'course')->where(['teacher_id' => $v['id'], 'is_del' => 0])->count();
                $zy_teacher_course = (int) M('zy_teacher_course')->where(['teacher_id' => $v['id'], 'is_del' => 0])->count();
                $v['course_count'] = $v_count + $zy_teacher_course;
            }
            unset($v);
        }
        model('Excel')->export('讲师信息导出', $xlsCell, $listData);

    }

}
