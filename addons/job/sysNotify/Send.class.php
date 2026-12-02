<?php
namespace Job\sysNotify;

use Eduline\Queue;
use Eduline\queue\Job;

class Send
{

    /**
     * 队列执行方法
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-05-21
     * @param    integer        $limit  [description]
     * @param    [type]         $is_del [description]
     * @return   [type]         [description]
     */
    public function fire(Job $obj, $data)
    {
        $group_id   = $data['group_id'];
        $limit      = $data['user_limit']*$data['limit'] . ',' . $data['limit'];
        $content    = $data['content'];

        if($group_id){
            // 指定用户组
            $userList   = M('user')->join(' u INNER JOIN (SELECT `uid` FROM `' . C('DB_PREFIX') . 'user_group_link` WHERE `user_group_id` = ' . $group_id . ' ORDER BY `uid` LIMIT ' . $limit . ' ) AS g ON u.uid = g.uid AND u.is_del = 0')->field('u.uid,u.uname,u.email')->select();
        }else{
            // 全站用户
            $userList = model('User')->field('uid,uname,email')->where('is_del = 0')->limit($limit)->findAll();
        }

        // 设置sql语句
        $msg_sql       = "INSERT INTO " . C('DB_PREFIX') . "notify_message (uid, node, appname, title, body, ctime, is_read) VALUES ";
        // $email_sql     = "INSERT INTO " . C('DB_PREFIX') . "notify_email (uid, node, appname, email, is_send, title, body, ctime, sendtime) VALUES ";
        $msg_sql_arr   = array();
        // $email_sql_arr = array();

        // 设置变量
        $ctime = time();

        foreach ($userList as $v) {
            $avatar = model('Avatar')->init($v['uid'])->getUserAvatar();
            // 替换数据内容
            $search  = array('{uname}', '{uavatar}');
            $replace = array($v['uname'], $avatar['avatar_original']);
            $body    = str_replace($search, $replace, $content);
            // 发私信
            $msg_sql_arr[] = "('" . $v['uid'] . "', 'sys_notify', 'public', '', '" . $body . "', '" . $ctime . "', '0')";
            // 发邮件
            // $email_sql_arr[] = "('" . $v['uid'] . "', 'sys_notify', 'public', '" . $v['email'] . "', '0', '系统群发消息', '" . $body . "', '" . $time . "', '0')";
            unset($body);
        }

        // 添加通知
        $msg_sql .= implode(',', $msg_sql_arr);
        D()->execute($msg_sql);
        // 添加邮件
        // $email_sql .= implode(',', $email_sql_arr);
        // D()->execute($email_sql);
        $obj->delete();
        return ture;
    }

}
