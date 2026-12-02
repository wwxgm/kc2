<?php
namespace App\basic\Lib\Action;

use Eduline\Action;
use Model\MessageModel;
use Eduline\Response;

/**
 * MessageAction 消息模块
 * @version TS3.0
 */
class MessageAction extends Action
{
    /**
     * 模块初始化
     * @return void
     */
    function _initialize(){
    
    }

    /**
     * 私信列表
     * @return void
     */
    public function index() {
        $and_uid = $_GET['and_uid'] ? :'';

        $dao = model('Message');
        $list = $dao->getMessageListByUid($this->mid, array(MessageModel::ONE_ON_ONE_CHAT, MessageModel::MULTIPLAYER_CHAT), $and_uid);

        $this->assign($list);
        if(isAjax()){
            Response::create(['status'=>1,'data'=>['html'=>$this->fetch('index_w3g_ajax')]],'json')->code(200)->send();exit;
        }
        // 设置信息已读(在右上角提示去掉),
        $dao->setMessageIsRead(t($POST['id']), $this->mid, 1);
        $this->setTitle('我的私信');
        $userInfo = model('User')->getUserInfo($this->mid);

        $this->setKeywords($userInfo['uname'].'的私信');
        $this->display();
    }

    /**
     * 系统通知
     * @return void
     */ 
    public function notify() {
        //$list = model('Notify')->getMessageList($this->mid);     //2012/12/27
        $map['uid']  = $this->mid;
        $map['node'] = ['neq', 'live_notify'];
        $list = D('notify_message')->where($map)->order('ctime desc')->findpage(20);
        foreach($list['data'] as $k=>&$v){
            if($appname !='public'){
                $list['data'][$k]['app'] = model('App')->getAppByName($v['appname']);
            }
            if($v['node'] == 'live_notify' && strpos($v['body'],"{SITE_URL}")){
                $v['body'] = str_replace("{SITE_URL}", SITE_URL, $v['body']);
            }
        }
        unset($v);
        model('Notify')->setRead($this->mid);

        $this->assign('list',$list);
        if(isAjax()){
            Response::create(['status'=>1,'data'=>['html'=>$this->fetch('mynotify_w3g_ajax')]],'json')->code(200)->send();exit;
        }
        $this->setTitle('系统消息');
        $this->setKeywords('系统消息');
        $this->display('mynotify');
    }

    /**
     * 开课提醒
     * @return void
     */ 
    public function liveNotify() {
        $map['uid']  = $this->mid;
        $map['node'] = 'live_notify';
        $list = D('notify_message')->where($map)->order('ctime desc')->findpage(20);
        foreach($list['data'] as $k=>&$v){
            $v['body'] = str_replace("{SITE_URL}", SITE_URL, $v['body']);
        }
        unset($v);
        model('Notify')->setRead($this->mid, '', 'live_notify');

        $this->assign('list',$list);

        $this->setTitle('系统消息');
        $this->setKeywords('系统消息');
        $this->display('mynotify');
    }

    /**
     * 获取指定应用指定用户下的消息列表
     * @return void
     */
    public function notifyDetail() {    
        $appname = t($_REQUEST['appname']);
        //设置为已读
        //model('Notify')->setRead($this->mid,$appname);
        $this->assign('appname',$appname);
        if($appname !='public'){
            $appinfo = model('App')->getAppByName($appname);
            $this->assign('appinfo',$appinfo);
        }
        $list = model('Notify')->getMessageDetail($appname,$this->mid);
        $this->assign($list);
        $this->display();
    }

    /**
     * 删除私信
     * @return void
     */
    public function delnotify() {
        model('Notify')->deleteNotify(t($_REQUEST['id']));
    }

    /**
     * 私信详情
     * @return void
     */ 
    public function detail()
    {
        $message = model('Message')->isMember(t($_GET['id']), $this->mid, true);

        // 验证数据
        if(empty($message)) {            
            $this->error('私信不存在');
        }
        $message['member'] = model('Message')->getMessageMembers(t($_GET['id']), 'member_uid');
        $message['to'] = array();
        // 添加发送用户ID
        foreach($message['member'] as $v) {
            $this->mid != $v['member_uid'] && $message['to'][] = $v;
        }
        // 设置信息已读(私信列表页去掉new标识)
        model('Message')->setMessageIsRead(t($_GET['id']), $this->mid, 0);
        $message['since_id'] = model('Message')->getSinceMessageId($message['list_id'],$message['message_num']);
        
        $this->assign('message', $message);
        $this->assign('type', intval($_GET['type']));

        $this->setTitle('与'.$message['to'][0]['user_info']['uname'].'的私信对话');
        $this->setKeywords('与'.$message['to'][0]['user_info']['uname'].'的私信对话');
        $this->display();
    }

    /**
     * 获取指定私信列表中的私信内容
     * @return void
     */
    public function loadMessage() {
        $message = model('Message')->getMessageByListId(intval($_POST['list_id']), $this->mid, intval($_POST['since_id']), intval($_POST['max_id']));
        // 临时解决方案
        foreach ($message['data'] as &$value) {
            if ($value['content'] == t($value['content'])) {
                $value['content'] = replaceUrl($value['content']);
            }
        }
        unset($value);
        $this->assign('message', $message);
        $this->assign('type', intval($_POST['type']));

        $message['data'] = $message['data'] ? $this->fetch() : null;
        echo json_encode($message);
    }

    /**
     * 发送私信弹窗
     * @return void
     */
    public function post() {
        $touid = t($_GET['touid']);
        $max = $_REQUEST['max'] ? intval($_REQUEST['max']) : 10;
        $this->assign('max',$max);
        $this->assign('touid',$touid);
        // 是否能够编辑用户
        $editable = intval($_REQUEST['editable']) == 0 ? 0 : 1;
        $this->assign('editable', $editable);
        
        $this->display();
    }

    /**
     * 发送私信
     * @return void
     */
    public function doPost() {
        $return = array('data'=>'发送成功','status'=>1);
        if ( empty($_POST['to']) ) {
            $return['data']='收信人不能为空';
            $return['status'] = 0;
            echo json_encode($return);exit();
        }
        if(trim(t($_POST['content'])) == ''){
            $return['data'] = '内容不可为空';
            $return['status'] = 0;
            echo json_encode($return);exit();
        }
        $_POST['to'] = trim(t($_POST['to']),',');
        $to_num = explode(',', $_POST['to']);
        if( sizeof($to_num)>10 ){
            $return['data'] = '';
            $return['status'] = 0;
            echo json_encode($return);exit();
        }
        !in_array($_POST['type'], array(MessageModel::ONE_ON_ONE_CHAT, MessageModel::MULTIPLAYER_CHAT)) && $_POST['type'] = null;
        $_POST['content'] = h($_POST['content']);
        // 图片附件信息
        if (trim(t($_POST['attach_ids'])) != '') {
            $_POST['attach_ids'] = explode('|', $_POST['attach_ids']);
            $_POST['attach_ids'] = array_filter($_POST['attach_ids']);
            $_POST['attach_ids'] = array_unique($_POST['attach_ids']);
        }
		$dtime = date('Y-m-d H:i:s',$_POST['ctime']);
		$nowboject =$_POST['nowboject'];
		$videotype =$_POST['videotype'];
		$dotype =$_POST['dotype'];
		$dodel = $_POST['dodel'];
		$dotitle = $_POST['dotitle'];
		$school = $_POST['school'];

		if($nowboject && $dotype) {
			$_POST['content'] = "您好,您在" . $dtime . "时刻发表的" . $nowboject . " " . $_POST['content'] . "　已被管理员" . $dotype;
		}

		if($dodel) {
			$_POST['content'] = "您好,您的账号已被管理员".$dodel;
		}

		if($dotitle) {
			$_POST['content'] = "您好,您的".$dotitle.$dotype;
		}

		if($school) {
			$_POST['content'] = "您好,您绑定的机构已经被管理员".$dotype;
		}
		
		$_POST['body'] = $_POST['content'];
		$_POST['uid'] = $_POST['to'];

        if($videotype != "课程") {
            //$res = model('Notify')->sendMessage($_POST, $this->mid);
            $res = model('Message')->postMessage($_POST, $this->mid);
        }
        if ($res) {
            echo json_encode($return);exit();
        }else {
            $return['status'] = 0;
            $return['data']   = model('Message')->getError();;
            echo json_encode($return);exit();
        }

    }

    /**
     * 回复私信
     * @return void
     */
    public function doReply() {
        $_POST['reply_content'] = t($_POST['reply_content']);
        $_POST['id']  = intval($_POST['id'] );

        if ( !$_POST['id'] || empty($_POST['reply_content']) ) {
            echo json_encode(array('status'=>0,'data'=>'内容不可为空'));
            exit;
        }

        // 图片附件信息
        if (trim(t($_POST['attach_ids'])) != '') {
            $_POST['attach_ids'] = explode('|', $_POST['attach_ids']);
            $_POST['attach_ids'] = array_filter($_POST['attach_ids']);
            $_POST['attach_ids'] = array_unique($_POST['attach_ids']);
        }

        $res = model('Message')->replyMessage( $_POST['id'], $_POST['reply_content'], $this->mid, $_POST['attach_ids']);
        if ($res) {
            echo json_encode(array('status'=>1,'data'=>'私信发送成功'));
        }else {
            echo json_encode(array('status'=>0,'data'=>'私信发送失败'));
        }
        exit();
    }

    //加载评论消息
    public function comment(){
        $comsg=M('ZyComment')->where(array('fid'=>$this->mid,'is_del'=>0))->order("ctime DESC")->findPage(10);
        //循环格式化数据
        $ids="";
        foreach($comsg['data'] as &$val){
            $ids=$ids.$val['id'].",";
            $val['uidinfo']=model('User')->getUserInfo($val['uid']);
            $val['fidinfo']=model('User')->getUserInfo($val['fid']);
            //问答方法
            if($val['app_table']=="wenda"){
                if($val['fid']!=$val['app_uid']){
                    $val['app_name']="回复我的评论：";
                }else{
                    $val['app_name']="回复我的问答：";
                }
                $val['url']=U('wenda/Index/detail',array('id'=>$val['app_id'],'commentid'=>$val['comment_id']));
            }else if($val['app_table']=="group"){
                $gid=M('GroupTopic')->where(array('id'=>$val['app_id']))->getField('gid');
                  $val['app_name']="小组评论";
                 $val['url']=U('group/Topic/topic',array('gid'=>$gid,'tid'=>$val['app_id']));
             }else if($val['app_table']=="event"){
                $uid=M('event')->where(array('id'=>$val['app_id']))->getField('uid');
                  $val['app_name']="活动评论";
                 $val['url']=U('event/Index/eventDetail',array('id'=>$val['app_id'],'uid'=>$uid));
             }else if($val['app_table']=="ZyTopic"){
                $uid=M('event')->where(array('id'=>$val['app_id']))->getField('uid');
                  $val['app_name']="资讯评论";
                 $val['url']=U('news/Topic/view',array('ids'=>$val['app_id']));
            }else if($val['app_table']=="crowdfunding"){
                if(!empty($val['to_comment_id'])){
                    $val['app_name']="回复我的众筹评论：";
                }else{
                    $val['app_name']="众筹评论";
                }
                 $val['url']=U('classroom/Crow/view',array('id'=>$val['app_id']));
            }
            else if($val['app_table']=="zy_topic") {
                if(!empty($val['to_comment_id'])){
                    $val['app_name']="回复我的资讯评论：";
                }else{
                    $val['app_name']="资讯评论";
                }
                $val['url']=U('news/Topic/view',array('id'=>$val['app_id']));
            }
            else{
                //判断评论的是套餐还是课程
                if($val['app_uid']==1){
                    $app="video";
                    $val['app_name']="回复我的课程：";
                }else{
                    $val['app_name']="回复我的套餐：";
                    $app="album";
                }
                $val['url']=U("course/".$app."/view",array('id'=>$val['app_id']));
            }
        }
        unset($val);
        //设置为已读系统消息
        $ids=trim($ids,",");
        $where['id']=array('in',$ids);
        $data['is_read']=1;
        D('ZyComment')->where($where)->save($data);
        $this->assign("data",$comsg);
        if(isAjax()){
            Response::create(['status'=>1,'data'=>['html'=>$this->fetch('comment_w3g_ajax')]],'json')->code(200)->send();exit;
        }
        $this->display();

    }

    //删除评论消息
    public function delComsg(){
        $id=$_POST['id'];
        $data['is_del']=1;
        $res=M('ZyComment')->where(array('id'=>$id))->save($data);
        if($res!==false){
            echo 200;
            exit;
        }else{
            echo 500;
            exit;
        }
    }

    /**
     * 设置指定私信为已读
     * @return integer 1=成功 0=失败
     */
    public function doSetIsRead() {
        $res = model('Message')->setMessageIsRead(t($_POST['ids']), $this->mid);
        if ($res) echo 1;
        else      echo 0;
    }

    /**
     * 删除私信
     * @return integer 1=成功 0=失败
     */
    public function doDelete() {
        $res = model('Message')->deleteMessageByListId($this->mid, t($_POST['ids']));
        if ($res) echo 1;
        else      echo 0;
    }

    /**
     * 删除用户指定私信会话
     * @return integer 1=成功 0=失败
     */
    public function doDeleteSession() {    
        $res = model('Message')->deleteSessionById($this->mid, t($_POST['ids']));
        if ($res) echo 1;
        else      echo 0;
    }
    
    public function doSendFeedMail(){
        //手动执行邮件任务
        model('Message')->doSendFeedMail();
    }

}