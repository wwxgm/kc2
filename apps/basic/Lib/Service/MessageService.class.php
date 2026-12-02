<?php
namespace App\basic\Lib\Service;

use Eduline\Service;
use Model\MessageModel;

/**
 * 私信相关API
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */

class MessageService extends Service
{

    /**
     * 私信列表
     * @return void
     */
    public function getList()
    {
        $list = $this->getMessageListByUid($this->mid, 1);
        // 设置信息已读(在右上角提示去掉),
        model('Message')->setMessageIsRead(t($this->data['id']), $this->mid, 0);
        $userInfo = model('User')->getUserInfo($this->mid);
        $list     = array_values($list);
        foreach ($list as $k => $v) {
            $info                     = current($v['to_user_info']);
            $list[$k]['to_user_info'] = $info ? $info : (object) array();
        }

        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    /**
     *
     * 获取私信列表 - 分页型
     * @param integer $uid 用户UID
     * @param integer $type 私信类型，1表示一对一私信，2表示多人聊天，默认为1
     * @return array 私信列表信息
     */
    public function getMessageListByUid($uid, $type = 1)
    {
        // $uid  = intval($uid);
        // $type = is_array($type) ? ' IN (' . implode(',', $type) . ')' : "={$type}";
        // $list = M('message_member')->Table("`" . C('DB_PREFIX') . "message_member` AS `mb`")
        //     ->join("`" . C('DB_PREFIX') . "message_list` AS `li` ON `mb`.`list_id`=`li`.`list_id`")
        //     ->where("`mb`.`member_uid`={$uid} AND `li`.`type`{$type} AND `mb`.`is_del` = 0 AND mb.message_num > 0")
        //     ->order('`mb`.`new` DESC,`mb`.`list_ctime` DESC')
        //     ->limit($this->_limit())->select();
        // model('Message')->_parseMessageList($list, $uid); // 引用
        // return $list;

        $list = model('Message')->getMessageListByUid($this->mid, array(MessageModel::ONE_ON_ONE_CHAT, MessageModel::MULTIPLAYER_CHAT));

        return $list['data'];
    }

    /**
     * 删除私信
     * @return integer 1=成功 0=失败
     */
    public function delete()
    {
        $res = model('Message')->deleteMessageByListId($this->mid, t($_REQUEST['ids']));
        if ($res) {
            return $this->parseToData([], 1, '删除成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '删除失败', 200);
    }


    /**
     * 获取指定私信列表中的私信内容
     * @return void
     */
    public function getInfo()
    {
        $message = model('Message')->getMessageByListId(intval($this->list_id), $this->mid, intval($this->since_id), intval($this->max_id));
        if (!$message) {
            return $this->parseToData(['error_code' => 404], 0, '未找到相关信息', 200);
        }
        model('Message')->setMessageIsRead(intval($this->list_id), $this->mid, 0);
        // 临时解决方案
        foreach ($message['data'] as &$v) {
            $v['uid'] = $this->mid;
        }
        unset($v);
        return $this->parseToData($message['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * 回复私信
     * @return void
     */
    public function doReply()
    {
        $_POST['reply_content'] = t($this->data['reply_content']);
        $_POST['id']            = intval($this->data['id']);

        if (!$_POST['id'] || empty($_POST['reply_content'])) {
            return $this->parseToData(['error_code' => 400], 0, '处理异常', 200);
        }
        // 图片附件信息
        if (trim(t($_POST['attach_ids'])) != '') {
            $_POST['attach_ids'] = explode('|', $_POST['attach_ids']);
            $_POST['attach_ids'] = array_filter($_POST['attach_ids']);
            $_POST['attach_ids'] = array_unique($_POST['attach_ids']);
        }

        $res = model('Message')->replyMessage($_POST['id'], $_POST['reply_content'], $this->mid, $_POST['attach_ids']);
        if ($res) {
            return $this->parseToData([], 1, '操作成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '处理失败,请重试', 200);
        }
    }

    /**
     * 发送私信
     * @return void
     */
    public function send()
    {
        if (empty($this->data['to'])) {
            return $this->parseToData(['error_code' => 400], 0, '请选择接收用户', 200);
        }
        // if ( !CheckPermission('core_normal','send_message') ) {
        //           return $this->parseToData(['error_code'=>400], 0, '你还没有权限发送私信', 200);
        //     $this->exitJson( array() ,10038,'你还没有权限发送私信哦');
        // }
        if (trim(t($this->data['content'])) == '') {
            return $this->parseToData(['error_code' => 400], 0, '请输入私信内容', 200);
        }
        $message['to'] = trim(t($this->data['to']), ',');
        $to_num = explode(',', $message['to']);
        !in_array($this->data['type'], array(\Model\MessageModel::ONE_ON_ONE_CHAT, \Model\MessageModel::MULTIPLAYER_CHAT)) && $this->data['type'] = array();
        $this->data['content'] = filter_keyword(h($this->data['content']));
        // 图片附件信息
        if (trim(t($this->data['attach_ids'])) != '') {
            $this->data['attach_ids'] = explode('|', $this->data['attach_ids']);
            $this->data['attach_ids'] = array_filter($this->data['attach_ids']);
            $this->data['attach_ids'] = array_unique($this->data['attach_ids']);
        }
        $message_mod = model('Message');
        $res         = $message_mod->postMessage($this->data, $this->mid);
        if ($res) {
            return $this->parseToData([], 1, '发送成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, $message_mod->getError(), 200);
        }
    }

    //加载评论消息
    public function comment()
    {
        $comsg = M('ZyComment')->where(array('fid' => $this->mid, 'is_del' => 0))->order("ctime DESC")->limit($this->_limit())->select();
        //循环格式化数据
        $ids = "";
        foreach ($comsg as &$val) {
            $ids            = $ids . $val['id'] . ",";
            $val['uidinfo'] = model('User')->getUserInfo($val['uid']) ?:(object)[];
            $val['fidinfo'] = model('User')->getUserInfo($val['fid']) ?:(object)[];
            if ($val['app_table'] == "wenda") {
                if ($val['fid'] != $val['app_uid']) {
                    $val['app_name'] = "评论";
                } else {
                    $val['app_name'] = "问答";
                }

            } else {
                //判断评论的是套餐还是课程
                if ($val['app_uid'] == 1) {
                    $app             = "video";
                    $val['app_name'] = "课程";
                } else {
                    $val['app_name'] = "套餐";
                    $app             = "album";
                }
            }
        }
        unset($val);
        //设置为已读系统消息
        $ids             = trim($ids, ",");
        $where['id']     = array('in', $ids);
        $data['is_read'] = 1;
        M('ZyComment')->where($where)->save($data);
        return $this->parseToData($comsg ?: [], 1, '获取成功', 200);
    }

    //删除我是收到的评论接口
    public function deleteComment()
    {
        $id             = intval($this->data['id']);
        $data['is_del'] = 1;
        $res            = M('ZyComment')->where(array('id' => $id))->save($data);
        if ($res !== false) {
            $this->exitJson(true);
            return $this->parseToData([], 1, '删除成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '删除失败', 200);
        }
    }

    //系统消息
    public function systemNotify()
    {
        $list = D('notify_message', 'classroom')->where('uid=' . $this->mid)->order('ctime desc')->limit($this->_limit())->select();
        foreach ($list as &$v) {
            if ($appname != 'basic') {
                $v['app'] = model('App')->getAppByName($v['appname']);
            }
            if($v['node'] == 'live_notify'){
                $url = SITE_URL;
                $v['body'] = str_replace("{SITE_URL}" , "{$url}" , $v['body']);
            }
        }
        unset($v);
        model('Notify')->setRead($this->mid);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

}
