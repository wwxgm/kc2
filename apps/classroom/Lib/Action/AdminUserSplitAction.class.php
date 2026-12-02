<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 分成列表信息管理控制器
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminUserSplitAction extends AdministratorAction
{
    /**
     * 初始化，访问控制及配置
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();

        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('classroom/AdminUserSplit/index'));
        $this->pageTab[] = array('title' => '流水', 'tabHash' => 'flow', 'url' => U('classroom/AdminUserSplit/flow'));
    }

    /**
     * 分成列表信息管理
     * @return void
     */
    public function index()
    {
        // 页面具有的字段，可以移动到配置文件中！
        $this->pageKeyList  = array('uname', 'realname', 'idcard', 'catagroy', 'balance', 'frozen', 'DOACTION');
        //按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        //搜索项
        $this->searchKey = array('uid');
        if ($this->open_school) {
            array_splice($this->searchKey, 1, 0, ['school_title']);
            $school                    = D('School', 'school')->where(['status'=>['in', '1,2'], 'is_del'=>0])->field('id,title')->findALL();
            $this->opt['school_title'] = $school ? array('0' => '不限') + array_column($school, 'title', 'id') : array('0' => '不限');
        }

        $this->searchPostUrl = U('classroom/AdminUserSplit/index', array('tabHash' => 'index'));
        //根据用户查找
        if (!empty($_POST['uid'])) {
            $_POST['uid'] = t($_POST['uid']);
            $map['uid']   = array('in', $_POST['uid']);
        }
        if (!empty($_POST['school_title'])) {
            $mhm_id     = intval($_POST['school_title']);
            $uid        = model('User')->where('mhm_id=' . $mhm_id)->field('uid')->findALL();
            $new_uid    = getSubByKey($uid, 'uid');
            $map['uid'] = array('in', $new_uid);
        }

        $list = M('zy_split_balance')->where($map)->order('id DESC')->findPage();
        foreach ($list['data'] as &$value) {
            $user        = M('user_verified')->where("uid=" . $value["uid"])->find();
            $user_group  = model('UserGroupLink')->getUserGroup($value['uid']);
            $user_group  = model('UserGroup')->getUserGroup($user_group[$value['uid']]);
            $user_groups = '';
            foreach ($user_group as &$val) {
                $user_groups .= $val['user_group_name'] . '<br/>';
            }
            unset($val);
            $value['realname'] = $user["realname"];
            $value['idcard']   = $user["idcard"];
            $value['catagroy'] = $user_groups;
            $value['uname']    = getUserSpace($value['uid'], null, '_blank');
            $value['balance']  = '<span style="color:green;">￥' . $value['balance'] . '</span>';
            $value['frozen']   = '<span style="color:red;">￥' . $value['frozen'] . '</span>';
            if ($this->open_school) {
                //处理机构信息
                $mhm_id = model('User')->where('uid=' . $value['uid'])->getField('mhm_id');
                $s_map  = array('id' => $mhm_id);
                $school = D('School', 'school')->getSchoolFindStrByMap($s_map, 'title,doadmin');
                if ($school) {
                    $url                   = getDomain($school['doadmin'], $mhm_id);
                    $value['school_title'] = getQuickLink($url, $school['title'], "平台所有");
                } else {
                    $value['school_title'] = "<span style='color: red;'>平台所有</span>";
                }
            }
            $value['DOACTION'] = '<a href="' . U(APP_NAME . '/' . MODULE_NAME . '/edit', array('id' => $value['id'], 'tabHash' => 'edit')) . '">编辑</a>';
            $value['DOACTION'] .= ' | <a href="' . U('classroom/AdminUserSplit/uflow', array('uid' => $value['uid'], 'tabHash' => 'uflow')) . '">TA的收入流水</a>';
        }
        unset($value);
        $this->displayList($list);
    }

    /**
     * 编辑操作
     */
    public function edit()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_balance = floatval($_POST['balance']);
            $_frozen  = floatval($_POST['frozen']);
            $_id      = intval($_POST['id']);
            // 获取用户原有余额和冻结金额
            $data = M('zy_split_balance')->where(['id'=>$_id])->field('uid,balance,frozen')->find();
            // 检查存在未处理提现并获取金额
            $wnum = D('ZyWithdraw', 'classroom')->where(['uid'=>$data['uid'], 'status'=>['in', "0,1"]])->getField('wnum');
            // 操作前判断
            if($_frozen < $wnum){
               $this->error('冻结金额不能小于待处理提现金额' . $wnum); 
            }
            $money = ($_frozen*100 - $data['frozen']*100)/100;
            $set      = array(
                'id'      => $_id,
                'balance' => $_balance - $money,
                'frozen'  => $_frozen,
            );
            if (false !== M('zy_split_balance')->save($set)) {
                // 添加后台操作日志
                $name = getUserName($data['uid']);
                LogRecord('admin_classroom', 'editBalance', ['uname' => $name, 'balance' => $_balance], true);
                // 添加操作流水
                $this->_addFlow($data['uid'], $data['balance'], $_balance, 1);
                $this->_addFlow($data['uid'], $data['frozen'], $_frozen, 2);
                $this->success('保存成功！');
            } else {
                $this->error('保存失败！');
            }
            exit;
        }
        $_GET['id']              = intval($_GET['id']);
        $this->pageTab[]         = array('title' => '查看/修改', 'tabHash' => 'edit', 'url' => U(APP_NAME . '/' . MODULE_NAME . '/edit', array('id' => $_GET['id'], 'tabHash' => 'edit')));
        $this->pageTitle['edit'] = '用户信息查看/修改';
        $this->savePostUrl       = U(APP_NAME . '/' . MODULE_NAME . '/edit');
        $this->submitAlias       = '确 定';
        $this->pageKeyList       = array('id', 'uid', 'balance', 'frozen');
        $data                    = M('zy_split_balance')->find($_GET['id']);
        $data['uid']             = getUserSpace($data['uid'], null, '_blank');
        $this->displayConfig($data);
    }

    /**
     * 添加流水记录
     * @param $uid   被操作用户UID
     * @param $money 被操作用户原收入余额/原冻结金额
     * @param $wnum  被操作用户操作后收入余额/冻结金额
     * @param $type  类型【1:操作余额;2:操作冻结;】
     */
    public function _addFlow($uid, $money, $wnum, $type = 1){
        // 存在修改时添加流水
        if($money != $wnum){
            if($type == 1){
                $type = $money > $wnum ? 4 : 1;
                $num  = abs(($money*100 - $wnum*100)/100);
                $note = ($type == 4 ? '扣除： ' : '充值： ') . $num;
            }else{
                $type = $wnum > $money ? 2 : 3;
                $num  = abs(($money*100 - $wnum*100)/100);
                $note = ($type == 2 ? '冻结： ' : '解冻： ') . $num;
            }
            D('ZySplit','classroom')->addFlow($uid, $type, $num, "管理员" . $note, 0, '');
        }
    }

    /**
     * 流水列表
     */
    public function flow()
    {
        $this->_flow(false);
    }

    /**
     * 用户流水列表
     */
    public function uflow()
    {
        $this->_flow(intval($_GET['uid']));
    }

    public function _flow($uid)
    {

        $this->pageKeyList            = array('id', 'uname', 'realname', 'idcard', 'catagroy', 'type', 'num', 'balance', 'rel_id', 'note', 'ctime');
        $this->pageButton[]           = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageTitle[ACTION_NAME] = $uid ? '账户流水-' . getUserName($uid) : '所有流水记录';
        if ($uid) {
            $this->pageTab[]    = array('title' => '账户流水-' . getUserName($_GET['uid']), 'tabHash' => ACTION_NAME, 'url' => U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME, array('uid' => $uid)));
            $this->searchKey    = array('type', 'note', 'startTime', 'endTime');
        } else {
            $this->searchKey = array('uid', 'type', 'note', 'startTime', 'endTime');
        }

        $this->opt['type']   = array('全部', '消费', '充值', '冻结', '解冻', '冻结扣除', '分成收入');
        $this->searchPostUrl = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME, array('uid' => $uid, 'tabHash' => ACTION_NAME));

        $map = array();
        if ($uid) {
            $map['uid'] = $uid;
        } elseif (!empty($_POST['uid'])) {
            $_POST['uid'] = t($_POST['uid']);
            $map['uid']   = array('in', $_POST['uid']);
        }

        if (!empty($_POST['type']) && $_POST['type'] > 0) {
            $map['type'] = $_POST['type'] - 1;
        }
        if (!empty($_POST['note'])) {
            $map['note'] = array('like', '%' . t($_POST['note']) . '%');
        }
        //时间范围内进行查找
        if (!empty($_POST['startTime'])) {
            $map['ctime'] = array('gt', strtotime($_POST['startTime']));
        }
        if (!empty($_POST['endTime'])) {
            $map['ctime'] = array('lt', strtotime($_POST['endTime']));
        }

        $list     = D('ZySplit','classroom')->flowModel()->where($map)->order('ctime DESC,id DESC')->findPage();
        $relTypes = D('ZySplit','classroom')->getRelTypes();
        foreach ($list['data'] as $key => &$value) {
            $user        = D('user_verified')->where("uid=" . $value["uid"])->find();
            $user_group  = model('UserGroupLink')->getUserGroup($value['uid']);
            $user_group  = model('UserGroup')->getUserGroup($user_group[$value['uid']]);
            $user_groups = '';
            foreach ($user_group as &$val) {
                $user_groups .= $val['user_group_name'] . '<br/>';
            }
            unset($val);
            $value['realname'] = $user["realname"];
            $value['idcard']   = $user["idcard"];
            $value['catagroy'] = $user_groups;
            $value['uname']    = getUserSpace($value['uid'], null, '_blank');
            $type_arr          = [
                0 => "扣除",
                1 => "增加",
                2 => "冻结",
                3 => "解冻",
                4 => "冻结扣除",
                5 => "分成收入",
                8 => "分销收入"
            ];
            $value['type']      = $type_arr[$value['type']];
            
            if ($value['ctime'] == 0) {
                $value['ctime'] = '-';
            } else {
                $value['ctime'] = date('Y-m-d H:i:s', $value['ctime']);
            }

            $value['num']     = '<span style=color:red>￥' . $value['num'] . '</span>';
            $value['balance'] = '<span style=color:green>￥' . $value['balance'] . '</span>';
            $value['rel_id']  = $value['rel_id'] > 0 ? $value['rel_id'] : '-';
            if (isset($relTypes[$value['rel_type']]) && $value['rel_id'] > 0) {
                $value['rel_id'] = $relTypes[$value['rel_type']] . '-ID:' . $value['rel_id'];
            }
        }
        unset($value);
        $this->displayList($list);
    }

}
