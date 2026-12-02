<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台，用户管理控制器
 * @author liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.0
 */
class UserAction extends AdministratorAction
{

    public $pageTitle = array();
    public $all_user_group = [];
    /**
     * 初始化，初始化页面表头信息，用于双语
     */
    public function _initialize()
    {
        $this->user = model("UserGroupLink")->where("uid=" . $this->mid)->find();
        parent::_initialize();
    }

    /**
     * 用户管理 - 用户列表
     */
    public function index()
    {
        $_REQUEST['tabHash'] = 'index';
        // 初始化用户列表管理菜单
        $this->_initUserListAdminMenu('index');
        $this->pageTitle['index'] = '列表';
        // 数据的格式化与listKey保持一致
        is_admin($this->mid) && $this->opt['user_group'] = $this->all_user_group ? [0 => '不限'] + $this->all_user_group:[0 => '不限'];
        $listData = $this->_getUserList('20', ['is_del'=>0], 'index');

        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");

        if ($this->open_school) {
            $this->pageButton[] = array('title' => '转移用户组', 'onclick' => "admin.changeUserGroup()");
            // $this->pageButton[] = array('title' => '导出', 'onclick' => "admin.exportUser()");
            $this->pageButton[] = array('title' => '禁用', 'onclick' => "admin.delUser()");
            $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.del1User()");
        }
        if ($this->open_school && !$this->school_id) {
            array_splice($this->searchKey, 3, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = $school ? [0 => '请选择'] + $school : [0 => '请选择'];
        }
        $this->displayList($listData);
    }

    /**
     * 用户管理 - 待审列表
     */
    public function pending()
    {
        $_REQUEST['tabHash'] = 'pending';
        // 初始化审核列表管理菜单
        $this->_initUserListAdminMenu('pending');
        // 数据的格式化与listKey保持一致
        $listData = $this->_getUserList(20, array('is_audit' => 0, 'is_del' => '0'), 'pending');
        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '通过', 'onclick' => "admin.auditUser('',1)");

        $this->displayList($listData);
    }

    public function importUser()
    {
        $this->pageTitle['importUser'] = '导入';

        $this->_initUserListAdminMenu();

        $this->pageKeyList = array('file');

        // 表单URL设置
        $this->savePostUrl = U('admin/User/doImportUser');

        $this->displayConfig();

    }

    public function doImportUser()
    {
        $attach_id = trim($_POST['file_ids'], '|') ?: 0;
        if ($attach_id) {
            $attach = model('Attach')->getAttachById($attach_id);
            if (!in_array($attach['extension'], ['xls', 'xlsx'])) {
                $this->error('请重新上传导入附件');
            } else {
                //检测文件是否存在
                $file_path = implode(DIRECTORY_SEPARATOR, array(SITE_PATH, 'data', 'upload', $attach['save_path'] . $attach['save_name']));
                $excel     = model('Excel')->import($file_path, false);
                $sheet     = $excel->getActiveSheet(0);
                $data      = $sheet->toArray();
                //循环获取excel中的值
                $add_count   = 0;
                $total_count = 0;
                if (!empty($data)) {
                    $mod             = model('User');
                    $_register_model = model('Register');
                    //获取默认机构
                    $default_school = $this->open_school ? D('School', 'school')->getDefaultSchol('id') : $this->school_id;
                    
                    foreach ($data as $key => $value) {
                        if ($key > 0 && $value[0]) {
                            $total_count++;
                            $password = $value[1] ?: '123456';
                            $add      = array(
                                'uname' => t($value[0]),
                                'name' => t($value[10]),
                                'sex'   => $value[4] == '男' ? 1 : 2,
                                'intro' => $value[8] ?: '',
                                'idcard' => $value[5] ?: '',
                        		'comp' => $value[6] ?: '',
                        		'job' => $value[7] ?: '',

                            );
                            // 用户名检测
                            if (!$_register_model->isValidName($add['uname'])) {
                                continue;
                            }
                            $map['uname'] = $add['uname'];
                            // 邮箱
                            if ($value[2] != '' && $_register_model->isValidEmail($value[2])) {
                                $add['email']         = $add['login']         = $value[2];
                                $add['mail_activate'] = 0;
                                $map['email']         = $map['login']         = $value[2];
                            }
                            // 手机
                            if ($value[3] != '' && M('user')->where(array('phone' => $value[3]))->count() < 1) {
                                $add['phone'] = $add['login'] = $value[3];
                                $map['phone'] = $add['phone'];
                            }

                            if (!$add['login']) {
                                //continue;
                            }

                            if ($mod->where(array('uname' => $add['uname']))->count() > 0) {
                                continue;
                            }
                            $login_salt = rand(11111, 99999);

                            $ext_data = array(
                                // 'update_time' => time(),
                                'password'    => md5(md5($password) . $login_salt),
                                'reg_ip'      => get_client_ip(),
                                'ctime'       => time(),
                                'is_audit'    => 1,
                                'is_active'   => 1,
                                'is_init'     => 1,
                                'login_salt'  => $login_salt,
                                'mhm_id'      => $this->open_school ? $default_school : $this->school_id,
                            );
                            $ext_data['first_letter'] = getFirstLetter($add['uname']);
                            //如果包含中文将中文翻译成拼音
                            if (preg_match('/[\x7f-\xff]+/', $add['uname'])) {
                                //昵称和呢称拼音保存到搜索字段
                                $ext_data['search_key'] = $add['uname'] . ' ' . model('PinYin')->Pinyin($add['uname']);
                            } else {
                                $ext_data['search_key'] = $add['uname'];
                            }
                            $add = array_merge($add, $ext_data);
                            if ($uid = $mod->add($add)) {
                                $add_count++;
                                model('User')->cleanCache($uid); //先清一次用户缓存 防止信息更新没有同步
                                // 添加积分
                                model('Credit')->setUserCredit($uid, 'init_default');
                                //判断用户组是否存在
                                $group_name = t($value[9]);
                                if(is_numeric($this->school_id) && $group_name){
                                    $userGroup = model('UserGroup')->where(['user_group_name'=>$group_name,'mhm_id'=>$this->school_id])->getField('user_group_id') ?: 0;
                                }
                                
                                // 添加至默认的用户组
                                if(!$userGroup){
                                    $userGroup = model('Xdata')->get('admin_Config:register');
                                    $userGroup = empty($userGroup['default_user_group']) ? C('DEFAULT_GROUP_ID') : $userGroup['default_user_group'];
                                    $userGroup = implode(',', $userGroup);
                                }
                                model('UserGroupLink')->domoveUsergroup($uid, $userGroup);
                                $auth['oauth_token']        = getOAuthToken($uid); //添加app认证
                                $auth['oauth_token_secret'] = getOAuthTokenSecret();
                                $auth['type']               = t($this->data['type_oauth']);
                                $auth['type_uid']           = t($this->data['type_uid']);
                                $auth['uid']                = $uid;
                                M('login')->add($auth);
                            }
                        }
                    }
                }
                if ($add_count > 0) {
                    $this->jumpUrl = U('admin/User/index');
                    $this->success('共计' . $total_count . '个用户,本次成功导入' . $add_count . '个用户');
                } else {
                    $this->error('导入失败,请检查数据格式或用户是否重复导入');
                }
            }

        }
        $this->error('请重新上传导入附件');
    }

    /**
     * 用户管理 - 禁用列表
     */
    public function dellist()
    {
        $_REQUEST['tabHash']        = 'dellist';
        $this->pageTitle['dellist'] = '禁用';

        // 初始化禁用列表管理菜单
        $this->_initUserListAdminMenu('dellist');

        // 数据的格式化与listKey保持一致
        $listData = $this->_getUserList(20, array('is_del' => '1'), 'dellist');

        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '恢复', 'onclick' => "admin.rebackUser()");
        // $this->pageButton[] = array('title' => '彻底删除', 'onclick' => "admin.trueDelUser()");

        $this->_listpk = 'uid';
        $this->displayList($listData);
    }

    /**
     * 初始化用户列表管理菜单
     * @param string $type 列表类型，index、pending、dellist
     */
    private function _initUserListAdminMenu($type)
    {
        // tab选项
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('admin/User/index'));
        //if ($this->open_school) {
            $this->pageTab[] = array('title' => '禁用', 'tabHash' => 'dellist', 'url' => U('admin/User/dellist'));
        //}
        // $this->pageTab[] = array('title'=>'在线用户列表','tabHash'=>'online','url'=>U('admin/User/online'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addUser', 'url' => U('admin/User/addUser'));
        $this->pageTab[] = array('title' => '导入', 'tabHash' => 'importUser', 'url' => U('admin/User/importUser'));
        $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('admin/User/export'));
        // 搜索选项的key值
        // $this->searchKey = array('uid','uname','email','sex','department','user_group',array('ctime','ctime1'));
        $this->searchKey = array('id', 'uid', 'email', 'phone', 'sex', 'user_group', array('ctime', 'ctime1'));

        // 针对搜索的特殊选项
        $this->opt['sex']      = array('0' => "不限", '1' => "男", '2' => "女");
        $this->opt['identity'] = array('0' => "不限", '1' => "个人", '2' => "组织");
        //$this->opt['user_group'] = array_merge(array('0'=>"不限"),model('UserGroup')->getHashUsergroup());
            
        if($this->isAjax()){
            $mhm_id     = $_POST['mhm_id']?:0;
            $with_plat  = $_POST['mhm_id']?true:false;
            $ug         = model('UserGroup')->getHashUsergroup($mhm_id, $with_plat);
            $html       = '';
            $ug         = delValInArray($ug, ['教师', '机构']);
            foreach ($ug as $k => $v) {
                $html .= '<label><input type="checkbox" name="user_group[]" value="' . $k . '">' . $v . ' </label>';
            }
            $this->opt['user_group'] = $ug;
            echo json_encode($ug?['html'=>$html, 'status'=>1]:['status'=>0]);exit;
        }else{
            $uid       = intval($_GET['uid']) ?:0;
            $mhm_id    = $uid ? M('user')->where(['uid'=>$uid])->getField('mhm_id'):$this->school_id;
            $with_plat = is_admin($this->mid) ? true:false;
            $this->opt['user_group'] = model('UserGroup')->getHashUsergroup($mhm_id, $with_plat);
        }
        $this->all_user_group = model('UserGroup')->getHashUsergroup(-1);

        if( OPEN_SCHOOL && is_school($this->mid) ){
            $this->opt['user_group'] = [2=>'学生', 3=>'教师', 4=>'机构'] + $this->opt['user_group'];
        }
        // $this->opt['user_group'][0] = "不限";

        $map['pid'] = array('NEQ', 0);

        // 列表key值 DOACTION表示操作
        switch (strtolower($type)) {
            case 'index':
            case 'dellist':
                $this->pageKeyList = array('uid', 'uname','name', 'phone', 'user_group', 'location', 'is_audit', 'is_active', 'is_init', 'browser_and_ver', 'os', 'place', 'ctime', 'reg_ip', 'idcard', 'job', 'comp', 'DOACTION');
                if ($this->open_school) {
                    array_splice($this->pageKeyList, 5, 0, ['mhm_id']);
                }
                break;
            case 'pending':
                $this->pageKeyList = array('uid', 'uname', 'location', 'browser_and_ver', 'os', 'place', 'ctime', 'reg_ip', 'DOACTION');
                if ($this->open_school) {
                    array_splice($this->pageKeyList, 3, 0, ['mhm_id']);
                }
                break;
        }

        /*        if(!empty($_POST['_parent_dept_id'])) {
    $this->onload[] = "admin.departDefault('".implode(',', $_POST['_parent_dept_id'])."','form_user_department')";
    }*/
    }

    public function exportUser()
    {
        $uids       = explode(",", $_GET["uid"]);
        $map["uid"] = array("in", $uids);
        $listData   = model('User')->where($map)->field("uid,uname,email,phone,sex,mhm_id,reg_ip,ctime")->order('uid desc')->select();
        if (!$listData) {
            $this->error("暂无用户可导出");
        }
        $xlsCell = [
            ['uid', '用户ID'],
            ['uname', '用户昵称'],
            ['email', '邮箱'],
            ['phone', '电话号码'],
            ['sex', '性别'],
            ['reg_ip', '注册IP'],
            ['ctime', '注册时间'],
        ];
        if (OPEN_SCHOOL) {
            array_splice($xlsCell, 4, 0, [['mhm_id', '所属机构']]);
        }
        if ($listData) {
            foreach ($listData as &$v) {
                $v['sex'] = $v['sex'] == 1 ? "男" : "女";
                if (OPEN_SCHOOL) {
                    $v['mhm_id'] = $v['mhm_id'] ? D('School', 'school')->getSchooldStrByMap(['id' => $v['mhm_id']], 'title') : '';
                }
                $v['ctime'] = date("Y-m-d H:i:s", $v['ctime']);
            }
            unset($v);
        }
        model('Excel')->export('用户信息导出', $xlsCell, $listData);
    }

    /**
     * 解析用户列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param array   $map 查询条件
     * @param string  $type 格式化数据类型，index、pending、dellist
     * @return array 解析后的用户列表数据
     */
    private function _getUserList($limit = 20, $map = array(), $type = 'index')
    {
        // 设置列表主键
        $this->_listpk = 'uid';
        if ($_POST['id']) {
            $_POST['uid'] = $_POST['id'];
        }
        $_POST['mhm_id'] && $map['mhm_id']           = intval($_POST['mhm_id']);

        $this->school_id && $map['mhm_id'] = $this->school_id;

        $listData = model('User')->getUserList($limit, $map);

        // 数据格式化
        foreach ($listData['data'] as $k => $v) {
            if (OPEN_SCHOOL && $v['mhm_id']) {
                $school_info                    = D('School', 'school')->where('id = ' . $v['mhm_id'])->field('title,doadmin')->find();
                $listData['data'][$k]['mhm_id'] = getQuickLink(getDomain($school_info['doadmin']), $school_info['title'], '平台用户');
            }
            $listData['data'][$k]['browser_and_ver'] = $v['browser'] . " " . $v['browser_ver'];
            //$listData['data'][$k]['place']           = getRegion($v['reg_ip']) ?: '<span style="color: red;">未知地区</span>';
            if ($v["parent_id"] > 0) {
                $parent                         = M("user")->where("uid=" . $v["parent_id"])->find();
                $listData['data'][$k]['parent'] = $parent["uname"];
            } else {
                $listData['data'][$k]['parent'] = "没有父级";
            }
            // 获取用户身份信息
            $userTag       = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags($v['uid']);
            $userTagString = '';
            $userTagArray  = array();
            if (!empty($userTag)) {
                $userTagString .= '<p>';
                foreach ($userTag as $value) {
                    $userTagArray[] = '<span style="color:blue;cursor:auto;">' . $value . '</span>';
                }
                $userTagString .= implode('&nbsp;', $userTagArray) . '</p>';
            }

            $listData['data'][$k]['uname'] = '<a href="' . U('admin/User/editUser', array('tabHash' => 'editUser', 'uid' => $v['uid'])) . '">' . $v['uname'] . ' <br/>' . $v['email'] . ' ' . $userTagString;
            $listData['data'][$k]['ctime'] = date('Y-m-d H:i:s', $v['ctime']);
            // 屏蔽部门信息，若要开启将下面的注释打开
            /*            $department = model('Department')->getUserDepart($v['uid']);
            $listData['data'][$k]['department'] = str_replace('|', ' - ',trim($department[$v['uid']],'|'));*/
            $listData['data'][$k]['identity'] = ($v['identity'] == 1) ? "个人" : "组织";
            switch (strtolower($type)) {
                case 'index':
                case 'dellist':
                    // 列表数据
                    $listData['data'][$k]['is_active'] = ($v['is_active'] == 1) ? '<span style="color:blue;cursor:auto;">已激活</span>' : '<a href="javascript:void(0)" onclick="admin.activeUser(\'' . $v['uid'] . '\',1)" style="color:red">未激活</a>';
                    $listData['data'][$k]['is_audit']  = ($v['is_audit'] == 1) ? '<span style="color:blue;cursor:auto;">通过审核</span>' : '<a href="javascript:void(0)" onclick="admin.auditUser(\'' . $v['uid'] . '\',1)" style="color:red">未过审核</a>';
                    $listData['data'][$k]['is_init']   = ($v['is_init'] == 1) ? '<span style="cursor:auto;">是</span>' : '<span style="cursor:auto;">否</span>';
                    // 用户组数据
                    if (!empty($v['user_group'])) {
                        $group = array();
                        foreach ($v['user_group'] as $gid) {
                            $group[] = $this->all_user_group[$gid];
                        }
                        $listData['data'][$k]['user_group'] = implode('<br/>', $group);
                    } else {
                        $listData['data'][$k]['user_group'] = '';
                    }

                $listData['data'][$k]['DOACTION'] = '<a href="' . U('admin/User/editUser', array('tabHash' => 'editUser', 'uid' => $v['uid'])) . '">' . '编辑' . '</a> - ';
                if (!$this->school_id) {
                        // 操作数据
                    $listData['data'][$k]['DOACTION'] .= '<a href=" ' . U('admin/User/learn', array('uid' => $v['uid'])) . ' ">学习记录</a> - ';
                }
                    $listData['data'][$k]['DOACTION'] .= $v['is_del'] == 1 ? '<a href="javascript:void(0)" onclick="admin.rebackUser(\'' . $v['uid'] . '\')">恢复</a> - ' : '<a href="javascript:void(0)" onclick="admin.delUser(\'' . $v['uid'] . '\')">' . '禁用' . '</a> - ';
                    
                    $listData['data'][$k]['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.del1User(\'' . $v['uid'] . '\')">' . '删除' . '</a> - ';
                    
                    
                    $listData['data'][$k]['DOACTION'] .= '<a onclick="ui.sendmessage(\'' . $v['uid'] . '\', 0)" href="javascript:void(0)"  event-node="postMsg" class="sx">发私信</a> ';
                    break;
                case 'pending':
                    // 操作数据
                    $listData['data'][$k]['DOACTION'] = '<a href="javascript:void(0)" onclick="admin.auditUser(\'' . $v['uid'] . '\', 1)">通过审核</a>';
                    break;
            }
        }

        return $listData;
    }

    //学习记录
    public function learn($limit = 20)
    {
        $this->_initUserListAdminMenu();
        $_REQUEST['tabHash'] = 'learn';
        $uid                 = intval($_GET['uid']);
        $this->pageButton[]  = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[]  = array('title' => '删除', 'onclick' => "admin.mzLearnEdit('','delLearnRecord','删除','学习记录')");
        $this->pageKeyList   = array('id', 'user_title', 'video_title', 'sid', 'ctime', 'DOACTION');
        $this->searchKey     = array('id', 'uid', 'video_title', 'sid');
        $this->searchPostUrl = $this->searchPostUrl . '&uid=' . $uid;

        $map['uid']          = $uid;
        $_POST['id']         && $map['id']          = $_POST['id'];
        if($_POST['video_title']){
            $vmap['video_title'] = ['like','%' . $_POST['video_title'] . '%'];
            $map['vid'] = M('zy_video')->where($vmap)->getField('id');
        }

        $learn = M('learn_record')->where($map)->order("ctime DESC")->findPage($limit);
        foreach ($learn['data'] as &$val) {
            $val['ctime']       = date('Y-m-d H:i:s', $val['ctime']);
            $val['user_title']  = getUserSpace($val['uid']);
            $val['video_title'] = M('zy_video')->where(array('id' => $val['vid']))->getField('video_title');
            if ($val['is_del'] == 1) {
                $val['DOACTION'] = '<a href="javascript:admin.mzLearnEdit(' . $val['id'] . ',\'closelearn\',\'显示\',\'学习记录\');">显示</a>';
            } else {
                $val['DOACTION'] = '<a href="javascript:admin.mzLearnEdit(' . $val['id'] . ',\'closelearn\',\'隐藏\',\'学习记录\');">隐藏</a>';
            }
        }
        unset($val);
        $this->_listpk = 'id';
        $this->assign('pageTitle', '用户：[ ' . M('user')->where('uid=' . $uid)->getField('uname') . ' ] 学习记录');
        $this->displayList($learn);
    }

    /**
     * 用户管理 - 添加用户
     */
    public function addUser()
    {
        // 初始化用户列表管理菜单
        $this->_initUserListAdminMenu();
        $this->pageTitle['addUser'] = '添加';
        //注册配置(添加用户页隐藏审核按钮)
        $regInfo = model('Xdata')->get('admin_Config:register');

        $this->pageKeyList = array('uname','name', 'email', 'phone', 'password', 'sex', 'user_group','idcard','job','comp');

        if ($regInfo['register_audit'] == 1) {
            $this->pageKeyList     = array_merge($this->pageKeyList, array('is_audit'));
            $this->opt['is_audit'] = array('1' => '是', '2' => '否');
        }
        if ($regInfo['need_active'] == 1) {
            $this->pageKeyList      = array_merge($this->pageKeyList, array('is_active'));
            $this->opt['is_active'] = array('1' => '是', '2' => '否');
        }

        // 字段选项配置
        $this->opt['type'] = array('2' => "字段");
        $this->opt['sex']  = array('1' => "男", '2' => "女");
        if ($this->open_school) {//多机构平台添加
            $this->opt['school']     = D('School', 'school')->getAllSchol('', 'id,title');
            $this->pageKeyList       = delValInArray($this->pageKeyList, 'user_group');
            $this->pageKeyList       = array_merge($this->pageKeyList, array('school', 'user_group'));
            // $this->opt['user_group'] = delValInArray($this->opt['user_group'], ['教师', '机构']);
            unset($this->opt['user_group'][3], $this->opt['user_group'][4]);
            $this->onload[] = "admin.onUserGroupWithSchool(1)";
        }elseif(!OPEN_SCHOOL){//单机构
            // $this->opt['user_group'] = delValInArray($this->opt['user_group'], '教师');
            unset($this->opt['user_group'][3]);
        }else{//多机构机构后台添加
            // $this->opt['user_group'] = delValInArray($this->opt['user_group'], ['教师', '机构']);
            unset($this->opt['user_group'][3], $this->opt['user_group'][4]);
            $this->opt['user_group'] = $this->opt['user_group']?:array('2'=>'学生');
        }

        // 表单URL设置
        $this->savePostUrl = U('admin/User/doAddUser');
        $this->notEmpty    = array('uname', 'password', 'user_group');
        $this->onsubmit    = 'admin.addUserSubmitCheck(this)';

        $this->displayConfig();
    }

    /**
     * 根据group_id 获取所有用户组的id
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-05-22
     * @param  integer $group_id 用户组ID
     * @return array
     */
    public function getAllUserGroupId($group_id = 0)
    {
        $list      = [$group_id];
        $group_ids = M('user_group')->where(['pid' => $group_id, 'user_group_id' => ['neq', 3]])->field('user_group_id')->select();
        if ($group_ids) {
            foreach ($group_ids as $group_id) {
                $list[] = $group_id['user_group_id'];
                $list   = array_merge($list, $this->getAllUserGroupId($group_id['user_group_id']));
            }
        }

        return array_filter(array_unique($list));
    }

    /**
     * 添加新用户操作
     */
    public function doAddUser()
    {
        $user = model('User');
        $map  = $user->create();
        // 审核与激活修改
        $map['is_active'] = ($map['is_active'] == 2) ? 0 : 1;
        $map['is_audit']  = ($map['is_audit'] == 2) ? 0 : 1;
        $map['is_init']   = ($map['is_init'] == 2) ? 0 : 1;
        $map['mhm_id']    = $this->open_school ? intval($_POST['school']) : $this->school_id;

        //检查map返回值，有表单验证
        $result = $user->addUser($map);
        if ($result) {
            $this->assign('jumpUrl', U('admin/User/index'));
            $this->success("添加成功");
        } else {
            $this->error($user->getLastError());
        }
    }

    /**
     * 编辑用户页面
     */
    public function editUser()
    {
        // 初始化用户列表管理菜单
        $this->_initUserListAdminMenu();

        $this->pageTitle['editUser'] = '编辑';

        // 列表key值 DOACTION表示操作
        $this->pageKeyList = array('uid', 'uname','name', 'email', 'phone', 'password', 'sex', 'user_group','idcard','job','comp');

        //获取用户资料
        $uid = intval($_GET['uid']) ?: intval($_REQUEST['uid']);
        model('User')->cleanCache($uid); //先清一次用户缓存 防止信息更新没有同步
        $userInfo = model('User')->getUserInfo($uid);

        unset($userInfo['password']);
        //获取用户组信息
        $userInfo['user_group'] = model('UserGroupLink')->where(['uid'=>$uid])->getField('id,user_group_id');
        $userInfo['school']     = $userInfo['mhm_id'];
        if (!$userInfo) {
            $this->error("获取用户信息失败");
        }

        if ($this->open_school) {//多机构平台后台
            unset($this->opt['user_group'][3], $this->opt['user_group'][4]);
            // $this->opt['user_group'] = delValInArray($this->opt['user_group'], ['教师', '机构']);
            if( !array_intersect([1,3,4], $userInfo['user_group']) ){
                $this->pageKeyList   = array_merge($this->pageKeyList, array('school'));
                $this->opt['school'] = D('School', 'school')->getAllSchol('', 'id,title');
            }
        }elseif(!OPEN_SCHOOL){//单机构
            // $this->opt['user_group'] = delValInArray($this->opt['user_group'], '教师');
            unset($this->opt['user_group'][3]);
        }else{//多机构机构后台
            // $this->opt['user_group'] = delValInArray($this->opt['user_group'], ['教师', '机构']);
            unset($this->opt['user_group'][3], $this->opt['user_group'][4]);
            $this->opt['user_group'] = $this->opt['user_group']?:array('2'=>'学生');
        }

        $this->opt['type'] = array('2' => "字段");
        // 字段选项配置
        $this->opt['sex'] = array('1' => "男", '2' => "女");

        $this->opt['is_active']  = array('1' => "是", '0' => "否");

        $this->assign('pageTitle', "编辑用户");
        $this->savePostUrl = U('admin/User/doUpdateUser');

        $this->notEmpty = array('uname', 'user_group');
        $this->onsubmit = 'admin.checkUser(this)';

        $this->displayConfig($userInfo);
    }

    /**
     * 更新用户信息
     */
    public function doUpdateUser()
    {
        $uid  = intval($_POST['uid']);
        $user = model('User');
        // 验证用户名称是否重复
        $oldUname      = $user->where('uid=' . $uid)->getField('uname');
        $vmap['uname'] = t($_POST['uname']);
        if ($oldUname != $vmap['uname']) {
            $isExist = $user->where($vmap)->count();
            if ($isExist > 0) {
                $this->error('用户昵称已存在，请使用其他昵称');
                return false;
            }
        }

        $map          = $user->create();

        if($_POST['email']){
            $map['login'] = t($_POST['email']);
        } else if($_POST['phone']){
            $map['login'] = t($_POST['phone']);
        } else {
            $map['login'] = t($_POST['uname']);
        }
        unset($map['password']);
        if (isset($_POST['password']) && !empty($_POST['password']) && ( strlen($_POST['password']) < 6 || strlen($_POST['password']) > 20) ){
            $this->error("密码长度为6-20位");
        }
        // 生成新密码
        if (isset($_POST['password']) && !empty($_POST['password'])) {
            $map['login_salt'] = rand(11111, 99999);
            $map['password']   = md5(md5($_POST['password']) . $map['login_salt']);
        }
        $map['first_letter'] = getFirstLetter($map['uname']);
        // 如果包含中文将中文翻译成拼音
        if (preg_match('/[\x7f-\xff]+/', $map['uname'])) {
            // 昵称和呢称拼音保存到搜索字段
            $map['search_key'] = $map['uname'] . ' ' . model('PinYin')->Pinyin($map['uname']);
        } else {
            $map['search_key'] = $map['uname'];
        }

        if($_POST['school']){
            $map['mhm_id'] = $_POST['school'];
        }

        // 检查map返回值，有表单验证
        $result = $user->where("uid=" . $uid)->save($map);

        if (OPEN_SCHOOL && !$this->school_id) {//管理员&运营人员
            $post = $_POST['user_group']?:[];
            if(is_school($uid)){
                array_push($post,4);
            }
            if(is_teacher($uid)){
                array_push($post,3);
            }
            if (count($post) == 0) {
                $this->error('用户组不能为空');
            }
            $r = model('UserGroupLink')->domoveUsergroup($uid, implode(',', $post));
        } else if ($this->school_id ){//机构管理员
            $post = $_POST['user_group']?:[];
            if(is_school($uid)){
                array_push($post,4);
            }
            if(is_teacher($uid)){
                array_push($post,3);
            }
            if (count($post) == 0) {
                $this->error('用户组不能为空');
            }
            $r = model('UserGroupLink')->domoveUsergroup($uid, implode(',', $post));
        } else {//单机构
            $post = $_POST['user_group']?:[];
            if(is_teacher($uid)){
                array_push($post,3);
            }
            if (count($post) == 0) {
                $this->error('用户组不能为空');
            }
            $r = model('UserGroupLink')->domoveUsergroup($uid, implode(',', $post));
        }

        if (false != $result || false != $r) {
            model('User')->cleanCache($uid);
            // 清除权限缓存
            model('Cache')->rm('perm_user_' . $uid);
            // 保存用户组的信息
            $this->assign('jumpUrl', U('admin/User/editUser', array('uid' => $uid, 'tabHash' => 'editUser')));
            $this->success('操作成功');
        } else {
            $this->error('操作失败');
        }
    }

    /*
     * 新增资料字段/分类
     * @access public
     *
     */
    public function doActiveUser()
    {
        if (empty($_POST['id'])) {
            $return['status'] = 0;
            $return['data']   = '';
            echo json_encode($return);
            exit();
        }
        //设置激活状态id可以是多个，类型只能是0或1
        $result = model('User')->activeUsers($_POST['id'], $_POST['type']);
        if (!$result) {
            $return['status'] = 0;
            $return['data']   = '操作失败';
        } else {
            $return['status'] = 1;
            $return['data']   = '操作成功';
        }
        echo json_encode($return);
        exit();
    }

    public function doAuditUser()
    {
        if (empty($_POST['id'])) {
            $return['status'] = 0;
            $return['data']   = '';
            echo json_encode($return);
            exit();
        }
        //设置激活状态id可以是多个，类型只能是0或1
        $result = model('Register')->audit($_POST['id'], $_POST['type']);
        if (!$result) {
            $return['status'] = 0;
            $return['data']   = model('Register')->getLastError();
        } else {
            $return['status'] = 1;
            $return['data']   = model('Register')->getLastError();
        }
        echo json_encode($return);
        exit();
    }

    /**
     * 用户帐号禁用操作
     * @return json 操作后的JSON数据
     */
    public function doDeleteUser()
    {
        if (empty($_POST['id'])) {
            $return['status'] = 0;
            $return['data']   = '';
            exit(json_encode($return));
        }

		if($_POST['del']&&$_POST['del']==1)$result=model('User')->delete1Users($_POST['id']);
		else $result = model('User')->deleteUsers($_POST['id']);
        if (!$result) {
            $return['status'] = 0;
            $return['data']   = '操作失败';
        } else {
            // 关联删除用户其他信息，执行删除用户插件.
            $return['status'] = 1;
            $return['data']   = '操作成功';
        }
        exit(json_encode($return));
    }

    /**
     * 彻底删除用户帐号操作
     * @return json 操作后的JSON数据
     */
    public function doTrueDeleteUser()
    {
        if (empty($_POST['id'])) {
            $return['status'] = 0;
            $return['data']   = '';
            exit(json_encode($return));
        }

        //$result = model('User')->trueDeleteUsers(intval($_POST['id']));
        // 进行用户删除
        $uid = $_POST['id'];
        foreach ($uid as $key => $val) {
            $userGroup = model('UserGroupLink')->where(['uid'=>$val])->count();
            if($userGroup > 1){
                unset($uid[$key]);
            }
        }
        unset($val);
        if($uid){
            $map['uid'] = array(
                'IN',
                $uid,
            );

            $result = model('User')->where($map)->delete();
        }

        if (!$result) {
            $return['status'] = 0;
            $return['data']   = '操作失败';
        } else {
            // 关联删除用户其他信息，执行删除用户插件.
            model('User')->cleanCache($uid_array);
            model('User')->deleteUserWeiBoData($uid_array);
            model('User')->dealUserAppData($uid_array);
            model('UserGroupLink')->where($map)->delete();
            $return['status'] = 1;
            $return['data']   = '操作成功';
        }
        exit(json_encode($return));
    }

    /**
     * 用户帐号恢复操作
     * @return json 操作后的JSON数据
     */
    public function doRebackUser()
    {
        if (empty($_POST['id'])) {
            $return['status'] = 0;
            $return['data']   = '';
            exit(json_encode($return));
        }

        $result = model('User')->rebackUsers($_POST['id']);
        if (!$result) {
            $return['status'] = 0;
            $return['data']   = '操作失败'; // 操作失败
        } else {
            //关联删除用户其他信息，执行删除用户插件.
            $return['status'] = 1;
            $return['data']   = '操作成功'; // 操作成功
        }
        exit(json_encode($return));
    }

    /**
     * 转移用户组
     * Enter description here ...
     */
    public function moveDepartment()
    {
        $this->display();
    }

    public function domoveDepart()
    {
        $return = array('status' => '0', 'data' => '操作失败');
        if (!empty($_POST['uid']) && !empty($_POST['topid'])) {
            if ($res = model('User')->domoveDepart($_POST['uid'], $_POST['topid'])) {
                $return = array('status' => 1, 'data' => '操作成功');
                //TODO 记录日志
            } else {
                $return['data'] = model('User')->getError();
            }
        }
        echo json_encode($return);
        exit();
    }

    public function moveGroup()
    {
        $usergroupHash = model('UserGroup')->getHashUsergroupNoncertified();
        $this->assign('user_group', $usergroupHash);
        $this->display();
    }

    public function domoveUsergroup()
    {
        $return = array('status' => '0', 'data' => '操作失败');
        if (!empty($_POST['uid']) && !empty($_POST['user_group_id'])) {
            if ($res = model('UserGroupLink')->domoveUsergroup($_POST['uid'], $_POST['user_group_id'])) {
                $return = array('status' => 1, 'data' => '操作成功');
                //TODO 记录日志
            } else {
                $return['data'] = model('UserGroup')->getError();
            }
        }
        echo json_encode($return);
        exit();
    }

    /**
     * 导出
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function export()
    {
        $this->_initUserListAdminMenu();
        $this->pageKeyList = ['is_del','uid_section'];
        if ($this->open_school) {
            array_splice($this->pageKeyList, 0, 0, ['mhm_id']);
            $school    = D('School', 'school')->getAllSchol('', 'id,title');
            $school[0] = '全部';
            ksort($school);
            $this->opt['mhm_id'] = $school;
        }
        $this->opt['is_del'] = [-1 => '全部', 0 => '正常用户', 1 => '禁用用户'];
        $this->savePostUrl   = U('admin/User/doExport');
        $this->submitAlias   = '导出';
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

        $map                                                                  = [];
        (isset($_POST['is_del']) && $_POST['is_del'] != -1) && $map['is_del'] = intval($_POST['is_del']);
        (isset($_POST['mhm_id']) && $_POST['mhm_id'] != 0) && $map['mhm_id']  = intval($_POST['mhm_id']);
        //uid区间
        (isset($_POST['uid_section']) && $_POST['uid_section'] != 0) && $uid  = t($_POST['uid_section']);
        $uids = explode(',',$uid);
        if(count($uids) == 2 && $uids[1] - $uids[0] <= 1000 && $uids[0] > 0){
            $map['uid'] = ['between',[$uids[0],$uids[1]]];
        }else if((count($uids) == 1 || $uids[1] - $uids[0] > 1000) && $uids[0] > 0){
            $map['uid'] = ['between',[$uids[0],$uids[0]+1000]];
        }

        if (OPEN_SCHOOL && $this->school_id > 0) {
            $map['mhm_id'] = $this->school_id;
        }
        $listData = model('User')->where($map)->field("uid,uname,name,email,phone,sex,mhm_id,reg_ip,idcard,comp,job,ctime")->order('uid desc')->select();
        if (!$listData) {
            $this->error("暂无用户可导出");
        }
        $xlsCell = [
            ['uid', '用户ID'],
            ['uname', '用户昵称'],
            ['name', '姓名'],
            ['email', '邮箱'],
            ['phone', '电话号码'],
            ['sex', '性别'],
            ['idcard', '身份证号'],
            ['comp', '公司'],
            ['job', '职务'],
            ['reg_ip', '注册IP'],
            ['ctime', '注册时间'],
            
        ];
        if (OPEN_SCHOOL) {
            array_splice($xlsCell, 4, 0, [['mhm_id', '所属机构']]);
        }
        if ($listData) {
            foreach ($listData as &$v) {
                $v['sex'] = $v['sex'] == 1 ? "男" : "女";
                if (OPEN_SCHOOL) {
                    $v['mhm_id'] = $v['mhm_id'] ? D('School', 'school')->getSchooldStrByMap(['id' => $v['mhm_id']], 'title') : '';
                }
                $v['ctime'] = date("Y-m-d H:i:s", $v['ctime']);
            }
            unset($v);
        }
        model('Excel')->export('用户信息导出', $xlsCell, $listData);

    }

    /**
     * 用户档案管理-合作伙伴功能
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @return   [type]                         [description]
     */
    public function profileInfo()
    {
        $this->pageTab[]     = array('title' => '列表', 'tabHash' => 'profileInfo', 'url' => U('admin/User/profileInfo'));
        $this->pageButton[]  = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageKeyList   = array('name','sex', 'type', 'px_way', 'birthday' ,'ctime','DOACTION');
        $this->searchKey     = array('uid', 'type' ,'px_way');
        $this->searchPostUrl = U('admin/User/profileInfo');
        $this->opt['type']   = array('1' => '特种作业', '2' => '其他作业');
        $this->opt['px_way'] = array('1' => '新训', '2' => '复训' ,'3'=>'复训换证');
        if($_POST){
            $_POST['uid'] && $map['uid']       = intval($_POST['uid']);
            $_POST['type'] && $map['type']     = intval($_POST['type']);
            $_POST['px_way'] && $map['px_way'] = intval($_POST['px_way']);
        }
        if( OPEN_SCHOOL && is_school($this->mid) ) {
            $this->pageTab[] = array('title' => '配置', 'tabHash' => 'profileConfig', 'url' => U('admin/User/profileConfig'));
            $map['mhm_id'] = $this->school_id;
        }
        $listData = M('zy_cert_info')->where($map)->order('ctime desc')->findPage(20);

        if($listData['data']){
            foreach ($listData['data'] as &$v) {
                $v['sex']  = $v['sex'] = 1 ? '男' : '女';
                $v['type']  = $v['type'] = 1 ? '特种作业' : '其他作业';
                
                $v['birthday']  = date('Y-m-d H:i',$v['birthday']);
                $v['ctime']     = date('Y-m-d H:i:s',$v['ctime']);
                if($v['px_way'] == 1){
                    $v['px_way']  = '新训';
                } else if($v['px_way'] == 2){
                    $v['px_way']  = '复训';
                } else {
                    $v['px_way']  = '复训换证';
                }
                $v['DOACTION']        = '<a target="_blank" href="' . U('home/User/profileQuery', array('id'=>$v['id']) ) . '">查看</a>';
            }
            unset($v);
        }
        $this->displayList($listData);
    }

    /**
     *档案管理配置
     */
    public function profileConfig()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'profileInfo', 'url' => U('admin/User/profileInfo'));
        $this->pageTab[] = array('title' => '配置', 'tabHash' => 'profileConfig', 'url' => U('admin/User/profileConfig'));
        $this->pageKeyList = array(
            'is_open',
        );
        $this->opt['is_open'] = ['1' => '开启', '0' => '关闭'];

        $this->displayConfig();
    }

    /**
     * 学时证明
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @return   [type]                         [description]
     */
    public function courseCert()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'courseCert', 'url' => U('admin/User/courseCert'));
        //$this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseCert', 'url' => U('admin/User/addCourseCert'));
        $this->pageButton[]  = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        if( OPEN_SCHOOL ){//多机构
            $this->pageKeyList   = array('uid', 'course_id','cert_code', 'mhm_id' ,'ctime','DOACTION');
            $this->searchKey     = array('uid', 'course_id' ,'mhm_id');
            if(is_school($this->mid)){
                $this->searchKey = delValInArray($this->searchKey, 'mhm_id');
            }
        } else {
            $this->pageKeyList   = array('uid', 'course_id','cert_code' ,'ctime','DOACTION');
            $this->searchKey     = array('uid', 'course_id' ); 
        }
        $this->searchPostUrl = U('admin/User/courseCert');
        $this->opt['mhm_id'] = M('school')->where('is_del=0')->getField('id,title');
        if($_POST){
            $_POST['uid']       && $map['uid']       = intval($_POST['uid']);
            $_POST['course_id'] && $map['course_id'] = intval($_POST['course_id']);
            $_POST['mhm_id']    && $map['mhm_id']    = intval($_POST['mhm_id']);
        }
        if( OPEN_SCHOOL && is_school($this->mid) ){
            $map['mhm_id'] = $this->school_id;
        }
        $listData = M('zy_course_cert')->where($map)->order('ctime desc')->findPage(20);

        if($listData['data']){
            foreach ($listData['data'] as &$v) {
                $uid            = $v['uid'];
                $v['uid']       = getUserName($v['uid']);
                $v['course_id'] = M('zy_video')->where('id='.$v['course_id'])->getField('video_title');
                $user_mhm_id    = model('User')->where(['uid'=>$uid])->getField('mhm_id');
                $v['mhm_id']    = M('school')->where('id='.$user_mhm_id)->getField('title') ?: '平台';
                $v['ctime']     = date('Y-m-d H:i:s',$v['ctime']);
                $v['DOACTION']  = '<a target="_blank" href="' . U('home/User/courseCertQuery', array('id'=>$v['id']) ) . '">查看</a>  |   ';
                $v['DOACTION'] .= '<a onclick="admin.delCourseCert (' . $v['id'] . ');" href="javascript:void(0)">删除</a> ';
            }
            unset($v);
        }
        $this->pageTitle['courseCert'] = '学时证明列表';
        $this->displayList($listData);
    }

    /**
     * 添加学时证明
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @return   [type]                         [description]
     */
    public function addCourseCert()
    {
        if (isset($_POST)) {
            $mhm_id     = $_POST['mhm_id'];    
            $user_group = $_POST['user_group'];    
            $course_id  = $_POST['course_id'];   
            $uids = getSubByKey ( M( 'user_group_link' )->where ( 'user_group_id=' . intval ( $user_group ) )->findAll (), 'uid' );
            foreach ($uids as $key => $value) {
                if( M('zy_course_cert')->where('uid='.$value.' and course_id='.$course_id)->find() ){
                    unset($value);
                }
                if( M('user')->where('is_del = 0 and uid='.$value .' and mhm_id= '.$mhm_id)->getField('uid') ){
                    $insert_value .= "('" . date('YmdHi') . mt_rand(1000, 9999) . "','" . $value . "','" . $mhm_id . "','" . $course_id . "','" . time() . "'),";
                }
            }
            if($insert_value){
                $insert_value_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_course_cert (`cert_code`,`uid`,`mhm_id`,`course_id`,`ctime`) VALUE " . trim($insert_value, ',');
                $res = M()->execute($insert_value_sql) ? true : false;
                if ($res) {
                    $this->success("添加成功");
                } else {
                    $this->error("添加失败");
                }
            } else{
                $this->error("请检查该用户组是否有学员或已经添加");
            }
        } else{
            $this->pageTab[] = array('title' => '列表', 'tabHash' => 'courseCert', 'url' => U('admin/User/courseCert'));
            $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addCourseCert', 'url' => U('admin/User/addCourseCert'));
            $this->pageKeyList = array('mhm_id' , 'user_group' , 'course_id');
            if ( OPEN_SCHOOL ) {
                //机构
                $all_school          = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
                $this->opt['mhm_id'] = $all_school;
            }
            is_admin($this->mid) && $this->opt['user_group'] = model('UserGroup')->getHashUsergroup(-1);
            $this->opt['course_id'] = M('zy_video')->where('is_del=0')->order('id desc')->getField('id,video_title');
            $this->savePostUrl = U('admin/User/addCourseCert');
            $this->displayConfig();
        }
        
    }
    
    //删除学时证明
    public function delCourseCert(){
        if (is_array($_POST['id'])) {
            $_POST['id'] = implode(',', $_POST['id']);
        }
        $id = "'" . str_replace(array("'", ','), array('', "','"), $_POST['id']) . "'";

        if (!$id) {
            $this->ajaxReturn(null, "参数错误", 0);
        }
        $res = M('zy_course_cert')->where("id IN($id)")->delete();
        if ($res) {
            $this->ajaxReturn(null, "删除成功", 1);
        } else {
            $this->ajaxReturn(null, "删除失败", 0);
        }
    }

}
