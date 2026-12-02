<?php
namespace App\basic\Lib\Action;

use Eduline\Action;
use Eduline\Addons;

/**
 * 帐号设置控制器
 * @author liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.0
 */
class AccountAction extends Action
{
    private $_profile_model; // 用户档案模型对象字段

    /**
     * 控制器初始化，实例化用户档案模型对象
     * @return void
     */
    protected function _initialize()
    {

        $this->_profile_model = model('UserProfile');
        // 从数据库读取
        $profile_category_list = $this->_profile_model->getCategoryList();

        $tab_list[] = array('field_key' => 'index', 'field_name' => '基本资料');
        $tab_list[] = array('field_key' => 'tag', 'field_name' => '基本资料');
        $tab_lists  = $profile_category_list;

        foreach ($tab_lists as $v) {
            $tab_list[] = $v; // 后台添加的资料配置分类
        }
        $tab_list[]            = array('field_key' => 'avatar', 'field_name' => '头像设置');
        $tab_list[]            = array('field_key' => 'domain', 'field_name' => '个性域名');
        $tab_list[]            = array('field_key' => 'authenticate', 'field_name' => '申请认证');
        $tab_list_preference[] = array('field_key' => 'privacy', 'field_name' => '隐私设置');
        $tab_list_preference[] = array('field_key' => 'notify', 'field_name' => '通知设置');
        $tab_list_preference[] = array('field_key' => 'blacklist', 'field_name' => '黑名单');
        $tab_list_security[]   = array('field_key' => 'security', 'field_name' => '帐号安全');

        //插件增加菜单
        $tab_list_security[]   = array('field_key' => 'bind', 'field_name' => '帐号绑定');

        $this->assign('tab_list', $tab_list);
        $this->assign('tab_list_preference', $tab_list_preference);
        $this->assign('tab_list_security', $tab_list_security);
    }

    /**
     * 基本设置页面
     */
    public function index()
    {
        $this->appCssList[] = 'account.css';
        $user_info          = model('User')->getUserInfo($this->mid);
        $data               = $this->_getUserProfile();
        $data['langType']   = model('Lang')->getLangType();
        // 获取用户职业信息
        $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
        $userCateArray = array();
        if (!empty($userCategory)) {
            foreach ($userCategory as $value) {
                $user_info['category'] .= '<a href="#" class="link btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
            }
        }
        $this->assign('user_info', $user_info);
        $this->assign($data);
        $this->setTitle('基本信息');
        $this->setKeywords('基本信息');
        $user_tag = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags(array($this->mid));
        $this->setDescription(t($user_info['category'] . $user_info['location'] . ',' . implode(',', $user_tag[$this->mid]) . ',' . $user_info['intro']));
        $this->display();
    }

    /**
     * 扩展信息设置页面
     * @param string $extend 扩展类目名称(为插件准备)
     */
    public function _empty($extend)
    {
        $cid         = D('user_profile_setting')->where("field_key='" . ACTION_NAME . "'")->getField('field_id');
        $data        = $this->_getUserProfile();
        $data['cid'] = $cid;
        $this->assign($data);
        $this->display('extend');
    }

    /**
     * 获取登录用户的档案信息
     * @return 登录用户的档案信息
     */
    private function _getUserProfile()
    {
        $data['user_profile']         = $this->_profile_model->getUserProfile($this->mid);
        $data['user_profile_setting'] = $this->_profile_model->getUserProfileSettingTree();

        return $data;
    }

    /**
     * 保存基本信息操作
     * @return json 返回操作后的JSON信息数据
     */
    public function doSaveProfile()
    {
        $res = true;
        // 保存用户表信息
        if (!empty($_POST['sex'])) {
            $save['sex'] = 1 == intval($_POST['sex']) ? 1 : 2;
            //    $save['lang'] = t($_POST['lang']);
            $save['intro'] = t($_POST['intro']);
            // 添加地区信息
            $save['location'] = t($_POST['city_names']);
            $cityIds          = t($_POST['city_ids']);
            $cityIds          = explode(',', $cityIds);
            if (!$cityIds[0] || !$cityIds[1] || !$cityIds[2]) {
                $this->error('请选择完整地区');
            }

            isset($cityIds[0]) && $save['province'] = intval($cityIds[0]);
            isset($cityIds[1]) && $save['city']     = intval($cityIds[1]);
            isset($cityIds[2]) && $save['area']     = intval($cityIds[2]);
            // 修改用户昵称
            $uname         = t($_POST['uname']);
            $oldName       = t($_POST['old_name']);
            $save['uname'] = filter_keyword($uname);
            $res           = model('Register')->isValidName($uname, $oldName);
            if (!$res) {
                $error = model('Register')->getLastError();
                return $this->ajaxReturn(null, model('Register')->getLastError(), $res);
            }
            //如果包含中文将中文翻译成拼音
            if (preg_match('/[\x7f-\xff]+/', $save['uname'])) {
                //昵称和呢称拼音保存到搜索字段
                $save['search_key'] = $save['uname'] . ' ' . model('PinYin')->Pinyin($save['uname']);
            } else {
                $save['search_key'] = $save['uname'];
            }
            $res = model('User')->where("`uid`={$this->mid}")->save($save);
            $res && model('User')->cleanCache($this->mid);
            $user_feeds = model('Feed')->where('uid=' . $this->mid)->field('feed_id')->findAll();
            if ($user_feeds) {
                $feed_ids = getSubByKey($user_feeds, 'feed_id');
                model('Feed')->cleanCache($feed_ids, $this->mid);
            }
        }
        // 保存用户资料配置字段
        (false !== $res) && $res = $this->_profile_model->saveUserProfile($this->mid, $_POST);
        // 保存用户标签信息
        $tagIds                    = t($_REQUEST['user_tags']);
        !empty($tagIds) && $tagIds = explode(',', $tagIds);
        $rowId                     = intval($this->mid);
        if (!empty($rowId)) {
            $registerConfig = model('Xdata')->get('admin_Config:register');
            if (count($tagIds) > $registerConfig['tag_num']) {
                return $this->ajaxReturn(null, '最多只能设置' . $registerConfig['tag_num'] . '个标签', false);
            }
            model('Tag')->setAppName('public')->setAppTable('user')->updateTagData($rowId, $tagIds);
        }
        $result = $this->ajaxReturn(null, $this->_profile_model->getError(), $res);
        return $this->ajaxReturn(null, $this->_profile_model->getError(), $res);
    }

    /**
     * 头像设置页面
     */
    public function avatar()
    {
        model('User')->cleanCache($this->mid);
        $user_info = model('User')->getUserInfo($this->mid);
        $this->assign('user_info', $user_info);

        $this->setTitle('头像设置');
        $this->setKeywords('头像设置');
        // 获取用户职业信息
        $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
        $userCateArray = array();
        if (!empty($userCategory)) {
            foreach ($userCategory as $value) {
                $user_info['category'] .= '<a href="#" class="link btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
            }
        }
        $user_tag = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags(array($this->mid));
        $this->setDescription(t($user_info['category'] . $user_info['location'] . ',' . implode(',', $user_tag[$this->mid]) . ',' . $user_info['intro']));
        $this->display();
    }

    /**
     * 保存登录用户的头像设置操作
     * @return json 返回操作后的JSON信息数据
     */
    public function doSaveAvatar()
    {
        $dAvatar = model('Avatar');
        $dAvatar->init($this->mid); // 初始化Model用户id
        // 安全过滤
        $step = t($_GET['step']);
        if ('upload' == $step) {
            $result = $dAvatar->upload();
        } else if ('save' == $step) {
            $result = $dAvatar->dosave();
        }
        model('User')->cleanCache($this->mid);
        $user_feeds = model('Feed')->where('uid=' . $this->mid)->field('feed_id')->findAll();
        if ($user_feeds) {
            $feed_ids = getSubByKey($user_feeds, 'feed_id');
            model('Feed')->cleanCache($feed_ids, $this->mid);
        }
        $this->ajaxReturn($result['data'], $result['info'], $result['status']);
    }

    /**
     * 保存登录用户的头像设置操作，Flash上传
     * @return string 操作后的反馈信息
     */
    public function doSaveUploadAvatar()
    {
        $data['big']    = base64_decode($_POST['png1']);
        $data['middle'] = base64_decode($_POST['png2']);
        $data['small']  = base64_decode($_POST['png3']);
        if (empty($data['big']) || empty($data['middle']) || empty($data['small'])) {
            exit('error=' . '图片上传失败，请重试');
        }
        if (model('Avatar')->init($this->mid)->saveUploadAvatar($data, $this->user)) {
            exit('success=' . '附件上传成功');
        } else {
            exit('error=' . '图片上传失败，请重试');
        }
    }

    /**
     * 标签设置页面
     */
    public function tag()
    {
        $registerConfig = model('Xdata')->get('admin_Config:register');
        $this->assign('tag_num', $registerConfig['tag_num']);
        $this->display();
    }

    /**
     * 隐私设置页面
     */
    public function privacy()
    {
        $user_privacy = D('UserPrivacy')->getUserSet($this->mid);
        $this->assign('user_privacy', $user_privacy);

        $user = model('User')->getUserInfo($this->mid);
        $this->setTitle('隐私设置');
        $this->setKeywords('隐私设置');
        // 获取用户职业信息
        $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
        $userCateArray = array();
        if (!empty($userCategory)) {
            foreach ($userCategory as $value) {
                $user['category'] .= '<a href="#" class="link btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
            }
        }
        $user_tag = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags(array($this->mid));
        $this->setDescription(t($user['category'] . $user['location'] . ',' . implode(',', $user_tag[$this->mid]) . ',' . $user['intro']));
        $this->display();
    }

    /**
     * 保存登录用户隐私设置操作
     * @return json 返回操作后的JSON信息数据
     */
    public function doSavePrivacy()
    {
        //dump($_POST);exit;
        $res = model('UserPrivacy')->dosave($this->mid, $_POST);
        $this->ajaxReturn(null, model('UserPrivacy')->getError(), $res);
    }

    /**
     * 个性域名设置页面
     */
    public function domain()
    {
        // 是否启用个性化域名
        $user                = model('User')->getUserInfo($this->mid);
        $data['user_domain'] = $user['domain'];
        $this->assign($data);

        $this->setTitle('个性域名');
        $this->setKeywords('个性域名');
        // 获取用户职业信息
        $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
        $userCateArray = array();
        if (!empty($userCategory)) {
            foreach ($userCategory as $value) {
                $user['category'] .= '<a href="#" class="link btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
            }
        }
        $user_tag = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags(array($this->mid));
        $this->setDescription(t($user['category'] . $user['location'] . ',' . implode(',', $user_tag[$this->mid]) . ',' . $user['intro']));
        $this->display();
    }

    /**
     * 保存用户个性域名操作
     * @return json 返回操作后的JSON信息数据
     */
    public function doSaveDomain()
    {
        $domain = t($_POST['domain']);
        // 验证信息
        if (strlen($domain) < 5) {
            $this->ajaxReturn(null, '域名长度不能少于5个字符', 0);
        }
        if (strlen($domain) > 20) {
            $this->ajaxReturn(null, '域名长度不能超过20个字符', 0);
        }
        if (!ereg('^[a-zA-Z][_a-zA-Z0-9]+$', $domain)) {
            $this->ajaxReturn(null, '仅限于英文/数字/下划线，以英文字母开头，不能含有特殊字符', 0);
        }

        $keywordConfig = model('Xdata')->get('keywordConfig');
        $keywordConfig = explode(",", $keywordConfig);
        if (!empty($keywordConfig) && in_array($domain, $keywordConfig)) {
            $this->ajaxReturn(null, '该个性域名已被禁用', 0);
        }

        // 预留域名使用
        $sysDomin = model('Xdata')->getConfig('sys_domain', 'site');
        $sysDomin = explode(",", $sysDomin);
        if (!empty($sysDomin) && in_array($domain, $sysDomin)) {
            $this->ajaxReturn(null, '该个性域名已被禁用', 0);
        }

        if (model('User')->where("uid!={$this->mid} AND domain='{$domain}'")->count()) {
            $this->ajaxReturn(null, '此域名已经被使用', 0);
        } else {
            $user_info = model('User')->getUserInfo($this->mid);
            !$user_info['domian'] && model('User')->setField('domain', "$domain", 'uid=' . $this->mid);
            model('User')->cleanCache($this->mid);
            $this->ajaxReturn(null, '域名设置成功', 1);
        }
    }

    /**
     * 帐号安全设置页面
     */
    public function security()
    {
        $user = model('User')->getUserInfo($this->mid);
        $this->setTitle('帐号安全');
        $this->setKeywords('帐号安全');
        // 获取用户职业信息
        $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
        $userCateArray = array();
        if (!empty($userCategory)) {
            foreach ($userCategory as $value) {
                $user['category'] .= '<a href="#" class="link btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
            }
        }
        $user_tag = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags(array($this->mid));
        $this->setDescription(t($user['category'] . $user['location'] . ',' . implode(',', $user_tag[$this->mid]) . ',' . $user['intro']));
        $this->display();
    }

    /**
     * 修改登录用户帐号密码操作
     * @return json 返回操作后的JSON信息数据
     */
    public function doModifyPassword()
    {
        $_POST['oldpassword'] = t($_POST['oldpassword']);
        $_POST['password']    = t($_POST['password']);
        $_POST['repassword']  = t($_POST['repassword']);
        // 验证信息
        if ($_POST['oldpassword'] === '') {
            $this->error('请输入原密码');
        }
        if ($_POST['password'] === '') {
            $this->error('请输入新密码');
        }
        if ($_POST['repassword'] === '') {
            $this->error('请输入确认密码');
        }
        if ($_POST['password'] != $_POST['repassword']) {
            $this->error('新密码与确认密码不一致');
        }
        if (strlen($_POST['password']) < 6) {
            $this->error('密码太短了，最少6位');
        }
        if (strlen($_POST['password']) > 15) {
            $this->error('密码太长了，最多15位');
        }
        if ($_POST['password'] == $_POST['oldpassword']) {
            $this->error('新密码与旧密码相同');
        }

        $user_model = model('User');
        $map['uid'] = $this->mid;
        $user_info  = $user_model->where($map)->find();

        if ($user_info['password'] == $user_model->encryptPassword($_POST['oldpassword'], $user_info['login_salt'])) {
            $data['login_salt'] = rand(11111, 99999);
            $data['password']   = $user_model->encryptPassword($_POST['password'], $data['login_salt']);
            $res                = $user_model->where("`uid`={$this->mid}")->save($data);
            $info               = $res ? '密码修改成功' : '密码修改失败';
        } else {
            $info = '原始密码错误';
        }
        return $this->ajaxReturn(null, $info, $res);
    }

    /**
     * 申请认证
     * @return void
     */
    public function authenticate()
    {
        $auType = model('UserGroup')->where('is_authenticate=1')->findall();
        $this->assign('auType', $auType);
        $verifyInfo = M('user_verified')->where('uid=' . $this->mid)->find();
        if ($verifyInfo['attach_id']) {
            $a = explode('|', $verifyInfo['attach_id']);
            foreach ($a as $key => $val) {
                if ($val !== "") {
                    $attachInfo = D('attach')->where("attach_id=$a[$key]")->find();
                    $verifyInfo['attachment'] .= $attachInfo['name'] . '&nbsp;<a href="' . getImageUrl($attachInfo['save_path'] . $attachInfo['save_name']) . '" target="_blank">下载</a><br />';
                }
            }
        }
        if ($verifyInfo['other_data']) {
            $a = explode('|', $verifyInfo['other_data']);
            foreach ($a as $key => $val) {
                if ($val !== "") {
                    $attachInfo = D('attach')->where("attach_id=$a[$key]")->find();
                    $verifyInfo['other_data_list'] .= $attachInfo['name'] . '&nbsp;<a href="' . getImageUrl($attachInfo['save_path'] . $attachInfo['save_name']) . '" target="_blank">下载</a><br />';
                }
            }
        }
        // 获取认证分类信息
        if (!empty($verifyInfo['user_verified_category_id'])) {
            $verifyInfo['category']['title'] = M('user_verified_category')->where('user_verified_category_id=' . $verifyInfo['user_verified_category_id'])->getField('title');
        }

        switch ($verifyInfo['verified']) {
            case '1':
                $status = '<i class="ico-ok"></i>已认证 <a href="javascript:void(0);" onclick="delverify()">注销认证</a>';
                break;
            case '0':
                $status = '<i class="ico-wait"></i>已提交认证，等待审核';
                break;
            case '-1':
                // 安全过滤
                $type = t($_GET['type']);
                if ($type == 'edit') {
                    $status = '<i class="ico-no"></i>未通过认证，请修改资料后重新提交';
                    $this->assign('edit', 1);
                    $verifyInfo['attachIds']      = str_replace('|', ',', substr($verifyInfo['attach_id'], 1, strlen($verifyInfo['attach_id']) - 2));
                    $verifyInfo['other_data_ids'] = str_replace('|', ',', substr($verifyInfo['other_data'], 1, strlen($verifyInfo['other_data']) - 2));
                } else {
                    $status = '<i class="ico-no"></i>未通过认证，请修改资料后重新提交 <a href="' . U('basic/Account/authenticate', array('type' => 'edit')) . '">修改认证资料</a>';
                }
                break;
            default:
                //$verifyInfo['usergroup_id'] = 5;
                $status = '未认证';
                break;
        }
        //附件限制
        $attach   = model('Xdata')->get("admin_Config:attachimage");
        $imageArr = array('gif', 'jpg', 'jpeg', 'png', 'bmp');
        foreach ($imageArr as $v) {
            if (strstr($attach['attach_allow_extension'], $v)) {
                $imageAllow[] = $v;
            }
        }
        $attachOption['attach_allow_extension'] = implode(', ', $imageAllow);
        $attachOption['attach_max_size']        = $attach['attach_max_size'];
        $this->assign('attachOption', $attachOption);

        // 获取认证分类
        $category = M('user_verified_category')->findAll();
        foreach ($category as $k => $v) {
            $option[$v['pid']] .= '<option ';
            if ($verifyInfo['user_verified_category_id'] == $v['user_verified_category_id']) {
                $option[$v['pid']] .= 'selected';
            }
            $option[$v['pid']] .= ' value="' . $v['user_verified_category_id'] . '">' . $v['title'] . '</option>';
        }
        //dump($option);exit;
        $this->assign('option', json_encode($option));
        $this->assign('options', $option);
        $this->assign('category', $category);
        $this->assign('status', $status);
        $this->assign('verifyInfo', $verifyInfo);
        //dump($verifyInfo);exit;

        $user = model('User')->getUserInfo($this->mid);
        $this->setTitle('申请认证');
        $this->setKeywords('申请认证');
        // 获取用户职业信息
        $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
        $userCateArray = array();
        if (!empty($userCategory)) {
            foreach ($userCategory as $value) {
                $user['category'] .= '<a href="#" class="link btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
            }
        }
        $user_tag = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags(array($this->mid));
        $this->setDescription(t($user['category'] . $user['location'] . ',' . implode(',', $user_tag[$this->mid]) . ',' . $user['intro']));
        $this->display();
    }

    /**
     * 提交申请认证
     * @return void
     */
    public function doAuthenticate()
    {
        if($this->is_pc){
            $myAdminLevelhidden = getCsvInt(t($_POST['teacher_categoryhidden']), 0, true, true, ','); //处理分类全路径
            $fullcategorypath   = explode(',', $_POST['teacher_categoryhidden']);
            $category           = array_pop($fullcategorypath);
            $category           = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况

            $data['teacher_category'] = '0' ? array_pop($fullcategorypath) : $category;
            $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
        }else{
            $data['teacher_category'] = end(explode(',', rtrim($_POST['cate'], ',')));
            $data['fullcategorypath'] = ',' . $_POST['cate'];
        }
            
        
        $data['name']       = t($_POST['realname']);
        $data['reason']     = filter_keyword(t($_POST['reason']));
        $data['attach_id']  = t($_POST['attach_ids']);

        $Regx1 = '/^[0-9]*$/';
        $Regx2 = '/^[A-Za-z0-9]*$/';
        $Regx3 = '/^[A-Za-z|\x{4e00}-\x{9fa5}]+$/u';

        if (strlen($data['name']) == 0) {
            $this->error('真实姓名不能为空');
        }

        if (strlen($data['reason']) == 0) {
            $this->error('认证理由不能为空');
        }

        if (OPEN_SCHOOL) {
            if (t($_POST['school']) != 0) {
                $data['mhm_id'] = $_POST['school'];
            } else {
                //获取默认机构
                $default_school = D('School', 'school')->getDefaultSchol('id');
                $data['mhm_id'] = $default_school;
            }
        }
        $data['ctime'] = time();
        preg_match_all('/./us', $data['reason'], $matchs); //一个汉字也为一个字符
        if (count($matchs[0]) > 140) {
            echo '认证理由不能超过140个字符';exit;
        }

        $verifyInfo = M('zy_teacher')->where('uid=' . $this->mid)->find();
        if ($verifyInfo) {
            M('zy_teacher')->where('uid=' . $verifyInfo['uid'])->delete();
            //$data['verified_status'] = 0;
            //$res = M('zy_teacher')->where('uid=' . $verifyInfo['uid'])->save($data);
        }

        $data['uid'] = $this->mid;
        $res = M('zy_teacher')->add($data);

        if ($res !== false) {
            model('Notify')->sendNotify($this->mid, 'public_account_doAuthenticate');
            // 若取消注释，将取消adminTeacherAction里unverify(){}的map['mhm_id']
            /*$touid = D('user_group_link')->where('user_group_id=1')->field('uid')->findAll();
            foreach ($touid as $k => $v) {
                model('Notify')->sendNotify($v['uid'], 'verify_audit');
            }*/
            // 给机构管理员发通知
            $touid = M('school')->where(['mhm_id'=>$data['mhm_id']])->getField('uid');
            model('Notify')->sendNotify($touid, 'verify_audit');

            echo json_encode(array('status' => '1'));exit;
        } else {
            echo json_encode(array('status' => '0'));exit;
        }
    }

    /**
     * 注销认证
     * @return bool 操作是否成功  1:成功   0:失败
     */
    public function delverify()
    {
        $res1 = M('zy_teacher')->where('uid=' . $this->mid)->save( array('is_del'=>1) );
        $res2 = M('user_group_link')->where('uid=' . $this->mid . ' and user_group_id=3')->delete();
        if ($res1 && $res2) {
            //清除权限组 用户组缓存
            model('Cache')->rm('perm_user_' . $this->mid);
            model('Cache')->rm('user_group_' . $this->mid);
            model('Notify')->sendNotify($this->mid, 'public_account_delverify');
            echo 1;
        } else {
            echo 0;
        }
    }

    /**
     * 黑名单设置
     * @return void
     */
    public function blacklist()
    {

        $user = model('User')->getUserInfo($this->mid);
        $this->setTitle('黑名单');
        $this->setKeywords('黑名单');
        // 获取用户职业信息
        $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
        $userCateArray = array();
        if (!empty($userCategory)) {
            foreach ($userCategory as $value) {
                $user['category'] .= '<a href="#" class="link btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
            }
        }
        $user_tag = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags(array($this->mid));
        $this->setDescription(t($user['category'] . $user['location'] . ',' . implode(',', $user_tag[$this->mid]) . ',' . $user['intro']));
        $this->display();
    }

    /**
     * 通知设置
     * @return void
     */
    public function notify()
    {
        $user_privacy = D('UserPrivacy')->getUserSet($this->mid);
        $this->assign('user_privacy', $user_privacy);

        $user = model('User')->getUserInfo($this->mid);
        $this->setTitle('通知设置');
        $this->setKeywords('通知设置');
        // 获取用户职业信息
        $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
        $userCateArray = array();
        if (!empty($userCategory)) {
            foreach ($userCategory as $value) {
                $user['category'] .= '<a href="#" class="link btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
            }
        }
        $user_tag = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags(array($this->mid));
        $this->setDescription(t($user['category'] . $user['location'] . ',' . implode(',', $user_tag[$this->mid]) . ',' . $user['intro']));
        $this->display();
    }

    /**
     * 修改用户身份
     */
    public function editUserCategory()
    {
        $this->assign('mid', $this->mid);
        $this->display();
    }

    /**
     * 执行修改用户身份操作
     */
    public function doEditUserCategory()
    {
        $userCategoryIds = t($_POST['user_category_ids']);
        empty($userCategoryIds) && exit($this->error('请至少选择一个职业信息'));
        $userCategoryIds = explode(',', $userCategoryIds);
        $userCategoryIds = array_filter($userCategoryIds);
        $userCategoryIds = array_unique($userCategoryIds);
        $result          = model('UserCategory')->updateRelateUser($this->mid, $userCategoryIds);
        if ($result) {
            // 获取用户身份信息
            $userCategory  = model('UserCategory')->getRelatedUserInfo($this->mid);
            $userCateArray = array();
            if (!empty($userCategory)) {
                foreach ($userCategory as $value) {
                    $category .= '<a href="#" class="btn-cancel"><span>' . $value['title'] . '</span></a>&nbsp;&nbsp;';
                }
            }
            $this->ajaxReturn($category, '保存成功', $result);
        } else {
            $this->ajaxReturn(null, '职业信息保存失败', $result);
        }
    }

    /**
     * 帐号绑定
     */
    public function bind()
    {
        // 邮箱绑定
        //     $user = M('user')->where('uid='.$this->mid)->field('email')->find();
        // $replace = substr($user['email'],2,-3);
        // for ($i=1;$i<=strlen($replace);$i++){
        //     $replacestring.='*';
        // }
        // $data['email'] = str_replace(  $replace, $replacestring ,$user['email'] );

        // 站外帐号绑定
        $bindData = array();
        Addons::hook('account_bind_after', array('bindInfo' => &$bindData));
        $data['bind'] = $bindData;
        $this->assign($data);
        $user = model('User')->getUserInfo($this->mid);
        $this->setTitle('帐号绑定');
        $this->setKeywords('帐号绑定');
        $this->setDescription(t(implode(',', getSubByKey($data['bind'], 'name'))));
        $this->display();
    }
}
