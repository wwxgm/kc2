<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 留言板管理
 */
class MessageBoardAction extends AdministratorAction
{

    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
    }

    /**
     * 留言板列表
     * $isRec   1:回收站 0：列表
     * @return void
     */
    public function index($isRec = 0)
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('admin/MessageBoard/index'));
        $this->pageTab[] = array('title' => "回收站", 'tabHash'=>'rec', 'url' => U('admin/MessageBoard/rec'));
        //页面配置
        $this->pageKeyList = array('id', 'uid', 'phone', 'email', 'content','is_open', 'ctime', 'DOACTION');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        // $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delMsg()");

        $this->searchKey = array('id', 'uid', 'phone', 'email', 'content');

        if($isRec == 0) {
            $this->pageButton[] = array('title'=>'删除','onclick'=>"admin.delMsg('',0);");
        } else {
            $this->pageButton[] = array('title'=>"彻底删除",'onclick'=>"admin.delMsg('',1)");
        }
        $isRec == 1 &&  $_REQUEST['tabHash'] = 'rec';
        $this->assign('pageTitle', $isRec ? "回收站" : '列表');

        $map['is_del'] = ($isRec == 1) ? 1 : 0;
            if (!empty($_POST['id'])) {
                $map['id']      = t($_POST['id']);
            }
            if (!empty($_POST['uid'])) {
                $_POST['uid']   = t($_POST['uid']); 
                $map['uid']     = array('in', $_POST['uid']);
            }
            if (!empty($_POST['phone'])) {
                $_POST['phone'] = t($_POST['phone']);
                $map['phone']   = ['like', "%{$_POST['phone']}%"];
            }
            if (!empty($_POST['email'])) {
                $_POST['email'] = t($_POST['email']);
                $map['email']   = ['like', "%{$_POST['email']}%"];
            }
            if (!empty($_POST['content'])) {
                $_POST['content'] = htmlspecialchars($_POST['content'], ENT_QUOTES, 'UTF-8');
                $map['content']   = array('like', "%{$_POST['content']}%");
            }

        //数据列表
        $listData = M('message_board')->where($map)->order('id DESC')->findPage(20);
        foreach ($listData['data'] as &$val) {
            $val['ctime']       = friendlyDate($val['ctime']);
            $val['uid']         = $val['uid'] ? getUserSpace($val['uid'], null, '_blank') : '游客';
            $val['is_open']     = $val['is_open'] == '0' ? '<span style="color:red">否</span>' : '<span style="color:green">是</span>';
            // $val['DOACTION']    = '<a href="javascript:;" onclick="admin.delMsg(' . $val['id'] . ');">删除</a>';
            $val['DOACTION']    = $isRec==0 ? "<a href='javascript:;' onclick='admin.delMsg(" . $val['id'] . ");'>删除</a>"
                :"<a href='javascript:void(0)' onclick='admin.recMsg(" . $val['id'] . ");'>恢复</a>";
            $val['content']     = '<div style="width:500px">' . $val['content'] . '</div>';
        }
        unset($val);
        $this->displayList($listData);
    }

    /**
     * 删除留言信息
     * @return void
     */
    public function delMsg()
    {
        if (is_array($_POST['id'])) {
            $_POST['id'] = implode(',', $_POST['id']);
        }
        $truedel = $_POST['truedel'];
        $id = $_POST['id'];
        if($truedel){
            $res = M('message_board')->where("id IN($id)")->delete();
        }else{
            $res = M('message_board')->where("id IN($id)")->save(['is_del'=>1]);
        }
        if ($res) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '意见反馈';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $id), true);
            
            $this->ajaxReturn(null, "删除成功", 1);
        } else {
            $this->ajaxReturn(null, "删除失败", 0);
        }
    }

    /**
     * 恢复留言信息
     * @return void
     */
    public function recMsg()
    {
        if (is_array($_POST['id'])) {
            $_POST['id'] = implode(',', $_POST['id']);
        }

        $id = $_POST['id'];
        $res = M('message_board')->where("id IN($id)")->save(['is_del'=>0]);
        if ($res) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '意见反馈';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $id), true);
            
            $this->ajaxReturn(null, "恢复成功", 1);
        } else {
            $this->ajaxReturn(null, "恢复失败", 0);
        }
    }


    //回收站
    public function rec(){
        $this->pageKey = APP_NAME.'_'.MODULE_NAME.'_message';
        $this->searchPageKey = 'S_'.$this->pageKey ;
        $this->index(1);
    }

}