<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

//+----------------------------------------------------------------------
// | Sociax [ WE CAN DO IT JUST THINK IT ]
// +----------------------------------------------------------------------
// | Copyright (c) 2012 http://www.thinksns.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: jason <yangjs17@yeah.net>
// +----------------------------------------------------------------------
// 

/**
 * +------------------------------------------------------------------------------
 * 内容管理
 * +------------------------------------------------------------------------------
 *
 * @author    jason <yangjs17@yeah.net>
 * @version   1.0
 * +------------------------------------------------------------------------------
 */
class ContentAction extends AdministratorAction
{
    /**附件管理
     * @param int $isRec
     */
    public function attach($isRec = 0)
    {
        $this->_listpk = 'attach_id';
        //搜索区别
        $_POST['rec'] = $isRec = isset($_REQUEST['rec']) ? t($_REQUEST['rec']) : $isRec;

        $this->pageKeyList = array('attach_id', 'name', 'size', 'uid', 'ctime', 'from', 'DOACTION');
        $this->searchKey   = array('attach_id', 'name', 'from');

        $this->opt['from'] = array_merge(array('-1' => "全部"), $this->from);
        $this->pageTab[]   = array('title' => "附件管理", 'tabHash' => 'list', 'url' => U('admin/Content/attach'));
        $this->pageTab[]   = array('title' => "回收站", 'tabHash' => 'rec', 'url' => U('admin/Content/attachRec'));

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        if ($isRec == 0) {
            $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.ContentEdit('','delAttach','删除','附件');");
        } else {
            $this->pageButton[] = array('title' => "彻底删除", 'onclick' => "admin.ContentEdit('','deleteAttach','彻底删除','附件')");
        }

        $isRec == 1 && $_REQUEST['tabHash'] = 'rec';
        $this->assign('pageTitle', $isRec ? "回收站" : "附件管理");
        $map['is_del'] = $isRec == 1 ? 1 : 0;    //未删除的
        !empty($_POST['attach_id']) && $map['attach_id'] = array('in', explode(',', $_POST['attach_id']));
        $_POST['from'] > 1 && $map['from'] = t($_POST['from']);
        !empty($_POST['name']) && $map['name'] = array('like', '%' . t($_POST['name']) . '%');

        $listData = model('Attach')->getAttachList($map, '*', 'attach_id desc', 10);

        //$listData = model('Comment')->getCommentList($map,'comment_id desc',20);
        $image = array('png', 'jpg', 'gif', 'jpeg', 'bmp');

        foreach ($listData['data'] as &$v) {

            $user          = model('User')->getUserInfo($v['uid']);
            $v['uid']      = $user['space_link'];
            $v['name']     = in_array($v['extension'], $image)
                ? '<a href="' . U('widget/Upload/down', array('attach_id' => $v['attach_id'])) . '">' .
                "<img src='" . getImageUrl($v['save_path'] . $v['save_name'], 225) . "' width='100'><br/>{$v['name']}</a>"
                : '<a href="' . U('widget/Upload/down', array('attach_id' => $v['attach_id'])) . '">' . $v['name'] . '</a>';
            $v['size']     = byte_format($v['size']);
            $v['from']     = $this->from[$v['from']];
            $v['ctime']    = date('Y-m-d H:i:s', $v['ctime']);
            $v['DOACTION'] = $isRec == 0 ? "<a href='javascript:void(0)' onclick='admin.ContentEdit({$v['attach_id']},\"delAttach\",\"删除\",\"附件\");'>删除</a>"
                : "<a href='javascript:void(0)' onclick='admin.ContentEdit({$v['attach_id']},\"AttachRecover\",\"恢复\",\"附件\")'>恢复</a>";
        }
        unset($v);
        $this->displayList($listData);
    }

    //附件管理-回收站
    public function attachRec()
    {
        $this->pageKey       = APP_NAME . '_' . MODULE_NAME . '_attach';
        $this->searchPageKey = 'S_' . $this->pageKey;
        $this->attach(1);
    }

    //附件管理-恢复
    public function attachRecover()
    {
        echo json_encode(model('Attach')->doEditAttach($_POST['id'], 'attachRecover', "恢复"));
    }

    //附件管理-假删除
    public function delAttach()
    {
        echo json_encode(model('Attach')->doEditAttach($_POST['id'], 'delAttach', "删除"));
    }

    //附件管理-真删除
    public function deleteAttach()
    {
        echo json_encode(model('Attach')->doEditAttach($_POST['id'], 'deleteAttach', "彻底删除"));
    }

    /**
     * 私信管理列表
     * @param integer $isRec [description]
     * @return void
     */
    public function message ($isRec = 0) {
        // 搜索区别
        $_POST['rec'] = $isRec = isset($_REQUEST['rec']) ? t($_REQUEST['rec']) : $isRec;
        // 列表字段配置
        $this->pageKeyList = array('message_id','fuid','from_uid','mix_man','content','mtime','DOACTION');
        // 搜索字段配置
        $this->searchKey = array('from_uid','mix_man','content');
        // Tab标签配置
        $this->pageTab[] = array('title'=>'列表','tabHash'=>'list','url'=>U('admin/Content/message'));
        $this->pageTab[] = array('title'=>"回收站",'tabHash'=>'rec','url'=>U('admin/Content/messageRec'));
        // 批量操作按钮配置
        $this->pageButton[] = array('title'=>'搜索','onclick'=>"admin.fold('search_form')");
        if($isRec == 0) {
            $this->pageButton[] = array('title'=>'删除','onclick'=>"admin.ContentEdit('','delMessage','删除','私信');");
        } else {
            $this->pageButton[] = array('title'=>"彻底删除",'onclick'=>"admin.ContentEdit('','deleteMessage','"."彻底删除"."','私信')");
        }
        $isRec == 1 &&  $_REQUEST['tabHash'] = 'rec';
        $this->assign('pageTitle', $isRec ? "回收站" : '列表');
        // 未删除的
        $map['a.is_del'] = ($isRec == 1) ? 1 : 0;
        !empty($_POST['from_uid']) && $map['a.from_uid'] = intval(t($_POST['from_uid']));
        !empty($_POST['mix_man']) && $map['c.member_uid'] = intval(t($_POST['mix_man']));
        !empty($_POST['content']) && $map['a.content'] = array('like','%'.t($_POST['content']).'%');
        $map['b.type'] = array('neq',3);
        // 获取列表信息
        $listData = model('Message')->getDetailList($map);
        // 整理列表数据
        foreach ($listData['data'] as &$v) {
            $uids = explode('_',$v['min_max']);
            $map = array();
            $map['uid'] = array('in',$uids);
            $uname = model('User')->where($map)->getHashList('uid','uname');

            $v['mix_man'] = implode(',',$uname);

            if($v['fuid'] == '1'){
                $v['fuid'] = '系统';
            }else{
                $v['fuid'] = $uname[$v['fuid']];
            }

            if($v['from_uid'] == '1'){
                $v['from_uid'] = '系统';
            }else{
                $v['from_uid'] = $uname[$v['from_uid']];
            }

            $v['content']  = '<div style="width:500px">'.mStr($v['content'],120).'</div>';// 截取120字
            $v['mtime']    = date('Y-m-d H:i:s',$v['mtime']);
            $v['DOACTION'] = $isRec==0 ? "<a href='javascript:void(0)' onclick='admin.ContentEdit({$v['message_id']},\"delMessage\",\""."删除"."\",\"私信\");'>"."删除"."</a>"
                :"<a href='javascript:void(0)' onclick='admin.ContentEdit({$v['message_id']},\"MessageRecover\",\"恢复\",\"私信\")'>恢复</a>";
        }
        unset($v);
        // 设置操作主键
        $this->_listpk = 'message_id';
        $this->displayList($listData);
    }

    //回收站
    public function messageRec(){
        $this->pageKey = APP_NAME.'_'.MODULE_NAME.'_message';
        $this->searchPageKey = 'S_'.$this->pageKey ;
        $this->message(1);
    }

    //恢复
    public function messageRecover(){
        echo json_encode( model('Message')->doEditMessage($_POST['id'],'messageRecover',"恢复"));
    }

    //假删除
    public function delMessage(){
        echo json_encode( model('Message')->doEditMessage($_POST['id'],'delMessage',"删除"));
    }

    //真删除
    public function deleteMessage(){
        echo json_encode( model('Message')->doEditMessage($_POST['id'],'deleteMessage',"彻底删除"));
    }
}
