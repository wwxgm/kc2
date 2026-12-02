<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台公共方法
 * @author zivss <in_link@yeah.net>
 * @version Eduline1.0
 */
class PublicAction extends AdministratorAction
{

    public function _initialize()
    {
        if (!in_array(ACTION_NAME, array('login', 'doLogin', 'logout', 'selectDepartment'))) {
            parent::_initialize();
        }
        $this->assign('isAdmin', 1); //是否后台
    }

    /**
     * 登录
     * Enter description here ...
     */
    public function login()
    {
        if ($_SESSION['adminLogin'] || $_SESSION['mid']) {
            redirect(U('admin/Index/index'));
            exit();
        }
        $this->setTitle('登录-后台管理');
        $this->display();
    }

    /**
     * 处理登录-后台
     */
    public function doLogin()
    {
        if (!t($_POST['email']) || !t($_POST['password'])) {
            $this->error('帐号或密码不能为空');
        }

        //检查验证码
        if (!captcha_check($_POST['verify'])) {
            $this->error('验证码错误');
        }
        
        $passport_model = model('Passport');
        $login = $passport_model->adminLogin();

        if ($login) {
            if (CheckPermission('admin_login')) {
                $this->success("登录成功");
            } else {
                $this->assign('jumpUrl', SITE_URL);
                $this->error("您没有后台管理权限");
            }
        } else {
            $this->error($passport_model->getError());
        }
    }

    /**
     * 退出登录
     * Enter description here ...
     */
    public function logout()
    {
        model('Passport')->adminLogout();
        U('admin/Public/login', '', true);
    }

    //发送测试邮件
    public function test_email()
    {
        //$data['sendto_email'] = t($_POST['sendto_email']);
        $data   = $_POST;
        $result = model('Mail')->test_email($data);
        if ($result === false) {
            echo model('Mail')->message;
        } else {
            echo 1;
        }
    }

    /**
     * 添加分类窗口API
     * @return void
     */
    public function addTreeCategory()
    {
        $cid      = intval($_GET['cid']);
        $stable   = t($_GET['stable']);
        $limit    = intval($_GET['limit']);
        $isAttach = t($_GET['attach']);
        $type     = isset($_GET['type']) ? intval($_GET['type']) : 0;
        $this->assign('pid', $cid);
        $this->assign('stable', $stable);
        $this->assign('limit', $limit);
        $this->assign('isAttach', $isAttach);
        $this->assign('type',$type);
        $this->display('categoryBox');
    }

    /**
     * 添加分类操作API
     * @return json 返回相关的JSON信息
     */
    public function doAddTreeCategory()
    {
        $pid        = intval($_POST['pid']);
        $title      = t($_POST['title']);
        $next_name  = t($_POST['next_name']);
        $stable     = t($_POST['stable']);
        isset($_POST['attach_id']) && $data['attach_id'] = intval($_POST['attach_id']);
        if(intval($_POST['type']) > 0){
            $data['type'] = intval($_POST['type']);
        }
        if($_POST['type'] > 0){
            $data['type'] = intval($_POST['type']);
        }
        if($_POST['is_del']){
            $data['is_del'] = intval($_POST['is_del']);
        }
        if(intval($_POST['middle_ids'])) {
            $data['middle_ids'] = intval($_POST['middle_ids']);
        }
        if(intval($_POST['is_choice_pc'])) {
            $data['is_choice_pc'] = intval($_POST['is_choice_pc']);
        }
        if(intval($_POST['is_choice_app'])) {
            $data['is_choice_app'] = intval($_POST['is_choice_app']);
        }
        if(intval($_POST['is_choice_ranking'])) {
            $data['is_choice_ranking'] = intval($_POST['is_choice_ranking']);
        }
        if(intval($_POST['is_h5_and_app'])) {
            $data['is_h5_and_app'] = intval($_POST['is_h5_and_app']);
        }
        if(intval($_POST['is_nav_left'])) {
            $data['is_nav_left'] = intval($_POST['is_nav_left']);
        }
        if(trim($next_name)){
            $data['next_name'] = $next_name;
        }
        if(t($_POST['category_url'])){
            $data['url'] = t($_POST['category_url']);
        }
        if($pid != 0){
            $zy_currency_category_grandson = M('zy_currency_category')->where(array('zy_currency_category_id'=>$pid))->field('zy_currency_category_id,pid,title,is_choice_pc,is_choice_app')->find();
            if($zy_currency_category_grandson['pid'] == 0 && $zy_currency_category_grandson['zy_currency_category_id']){
                $data['is_choice_pc']  = $zy_currency_category_grandson['is_choice_pc'];
                $data['is_choice_app'] = $zy_currency_category_grandson['is_choice_app'];
            }
            if($zy_currency_category_grandson['pid']){
                $zy_currency_category_son = M('zy_currency_category')->where(array('zy_currency_category_id'=>$zy_currency_category_grandson['pid']))->field('zy_currency_category_id,pid,title,is_choice_pc,is_choice_app')->find();
                if($zy_currency_category_son['pid'] == 0 && $zy_currency_category_son['zy_currency_category_id']){
                    $data['is_choice_pc']  = $zy_currency_category_son['is_choice_pc'];
                    $data['is_choice_app'] = $zy_currency_category_son['is_choice_app'];
                }
                if($zy_currency_category_son['pid']) {
                    $zy_currency_category_pid = M('zy_currency_category')->where(array('zy_currency_category_id' => $zy_currency_category_son['pid']))->field('zy_currency_category_id,pid,title,is_choice_pc,is_choice_app')->find();
                    if($zy_currency_category_pid['pid'] == 0 && $zy_currency_category_pid['zy_currency_category_id']){
                        $data['is_choice_pc']  = $zy_currency_category_pid['is_choice_pc'];
                        $data['is_choice_app'] = $zy_currency_category_pid['is_choice_app'];
                    }
                }
            }
        }

        $result = model('CategoryTree')->setTable($stable)->addTreeCategory($pid, $title, $data);
        $res = array();
        if($result) {
            $res['status'] = 1;
            $res['data'] = '添加分类成功';
        } else {
            $res['status'] = 0;
            $res['data'] = '添加分类失败';
        }
        exit(json_encode($res));
    }

    /**
     * 编辑分类窗口API
     * @return void
     */
    public function upTreeCategory()
    {
        $cid = intval($_GET['cid']);
        $this->assign('pid', $cid);
        $stable = t($_GET['stable']);
        $this->assign('stable', $stable);
        $limit = intval($_GET['limit']);
        $this->assign('limit', $limit);
        $isAttach = t($_GET['attach']);
        $this->assign('isAttach', $isAttach);
        // 获取该分类的信息
        $category = model('CategoryTree')->setTable($stable)->getCategoryById($cid);
        if(isset($category['attach_id']) && !empty($category['attach_id'])) {
            $attach = model('Attach')->getAttachById($category['attach_id']);
            $this->assign('attach', $attach);
        }
        $type = isset($_GET['type']) ? intval($_GET['type']) : 0;
        $this->assign('type',$type);
        $this->assign('category', $category);

        $this->display('categoryBox');
    }

    /**
     * 编辑分类操作API
     * @return json 返回相关的JSON信息
     */
    public function doUpTreeCategory()
    {
        $cid = intval($_POST['cid']);
        $title = t($_POST['title']);
        $next_name = t($_POST['next_name']);
        $data['url'] = t($_POST['category_url']);
        $stable = t($_POST['stable']);
        if($_POST['attach_id'] != 'NaN') {
            $data['attach_id'] = intval($_POST['attach_id']);
        }
        if($_POST['type'] > 0){
            $data['type'] = intval($_POST['type']);
        }
        $data['middle_ids'] = intval($_POST['middle_ids']);
        $data['is_choice_pc'] = $child_data['is_choice_pc'] = intval($_POST['is_choice_pc']);
        $data['is_choice_app'] = $child_data['is_choice_app'] = intval($_POST['is_choice_app']);
        $data['is_choice_ranking'] = intval($_POST['is_choice_ranking']);
        $data['is_h5_and_app'] = intval($_POST['is_h5_and_app']);
        $data['is_nav_left'] = intval($_POST['is_nav_left']);
        $data['is_del'] = intval($_POST['is_del']);
        $data['re_sort'] = intval($_POST['re_sort']);
        if(trim($next_name)){
            $data['next_name'] = $next_name;
        }
        $zy_currency_category_pid = M('zy_currency_category')->where(array('zy_currency_category_id'=>$cid))->getField('pid');
        if($zy_currency_category_pid != 0 && $stable == 'zy_currency_category'){
            //unset($data['is_choice_pc']);
            unset($data['is_choice_app']);
        }

        $result = model('CategoryTree')->setTable($stable)->upTreeCategory($cid, $title, $data);

        $res = array();
        if($result) {
            //针对zy_currency_category的推荐功能
            if($data['is_choice_pc'] || $data['is_choice_app']  && $zy_currency_category_pid != 0 && $stable == 'zy_currency_category'){
                $zy_currency_idss = '';
                $zy_currency_category_id_arr = M('zy_currency_category')->where(array('pid'=>$cid))->field('zy_currency_category_id')->select();
                $zy_currency_category_ids = trim(implode(',', getSubByKey($zy_currency_category_id_arr , 'zy_currency_category_id')),',');
                $zy_currency_idss .= implode(',',getSubByKey($zy_currency_category_id_arr , 'zy_currency_category_id')).',';
                $maps['zy_currency_category_id'] = array('in',$zy_currency_category_ids);
                $result = M('zy_currency_category')->where($maps)->field('zy_currency_category_id')->select();
                foreach ($result as $key => $val){
                    $zy_currency_category_child_id_arr = M('zy_currency_category')->where(array('pid'=>$val['zy_currency_category_id']))->field('zy_currency_category_id')->select();
                    $zy_currency_category_child_ids = trim(implode(',', getSubByKey($zy_currency_category_child_id_arr , 'zy_currency_category_id')),',');

                    $child_map['zy_currency_category_id'] = array('in',$zy_currency_category_child_ids);
                    $child_result[] = M('zy_currency_category')->where($child_map)->field('zy_currency_category_id')->select();
                }
                foreach ($child_result as $k => $v){
                    $zy_currency_idss .= implode(',', getSubByKey($v , 'zy_currency_category_id')).',';
                }
                $all_map['zy_currency_category_id'] = array('in',trim($zy_currency_idss,','));
                $child_result = M('zy_currency_category')->where($all_map)->save($child_data);
                if($child_result) {
                    $res['status'] = 1;
                    $res['data'] = '编辑分类成功!';
                } else {
                    $res['status'] = 0;
                    $res['data'] = '编辑分类失败!';
                }
            }
            $res['status'] = 1;
            $res['data'] = '编辑分类成功';
        } else {
            $res['status'] = 0;
            $res['data'] = '编辑分类失败';
        }

        exit(json_encode($res));
    }

    /**
     * 删除分类API
     * @return json 返回相关的JSON信息
     */
    public function rmTreeCategory()
    {
        $cid = intval($_POST['cid']);
        $stable = t($_POST['stable']);
        $app = t($_POST['_app']);
        $module = t($_POST['_module']);
        $method = t($_POST['_method']);
        $mod = model('CategoryTree')->setApp($app)->setTable($stable);
        $result = $mod->rmTreeCategory($cid, $module, $method);
        $msg = $mod->getMessage();
        $res = array();
        if($result) {
            $res['status'] = 1;
            $res['data'] = $msg;
        } else {
            $res['status'] = 0;
            $res['data'] = $msg;
        }

        exit(json_encode($res));
    }

    /*** 分类模板接口 ***/
    /**
     * 移动分类顺序API
     * @return json 返回相关的JSON信息
     */
    public function moveTreeCategory()
    {
        $cid = intval($_POST['cid']);
        $type = t($_POST['type']);
        $stable = t($_POST['stable']);
        $result = model('CategoryTree')->setTable($stable)->moveTreeCategory($cid, $type);
        // 处理返回结果
        if($result) {
            $res['status'] = 1;
            $res['data'] = '分类排序成功';
        } else {
            $res['status'] = 0;
            $res['data'] = '分类排序失败';
        }

        exit(json_encode($res));
    }

    public function movePermTreeCategory(){
        $id = intval(t($_POST['id']));
        $type = t($_POST['type']);
        if ($type == 'up' || $type == 'down'){
            $this->MoveUpDown($type,C('DB_PREFIX').'permission_node',$id,'id','sort',"id = {$id}");
            $this->mzSuccess("操作成功");
        } else {
            $this->mzSuccess("操作失败");
        }
    }

    /**
     * $UpDown //移动方向，up或down
     * $table //表名
     * $id //当前移动的ID
     * $id_col //ID字段的名称
     * $oc_col //排序字段的名称
     * $where //条件
     */
    public function MoveUpDown($UpDown,$table,$id,$id_col='id',$oc_col='sort',$where='')
    {
        if($UpDown=='up'){$op='<';$desc='desc';}else{$op='>';$desc='';}
        if($where!='') $where="$where and";
        $rs=mysql_query("select {$id_col},{$oc_col} from $table where $where {$oc_col}{$op}=(select {$oc_col} from {$table} where {$id_col}={$id}) order by {$oc_col} {$desc} limit 2");
        if($row=mysql_fetch_array($rs)){$id1=$row[$id_col];$oc1=$row[$oc_col];}
        if($row=mysql_fetch_array($rs)){$id2=$row[$id_col];$oc2=$row[$oc_col];}
        mysql_free_result($rs);
        if(isset($id1)){
            mysql_query("update {$table} set {$oc_col}= {$oc2} where {$id_col}={$id1}");
        }
        if(isset($id2)){
            mysql_query("update {$table} set {$oc_col}= {$oc1} where {$id_col}={$id2}");
        }
    }

}
