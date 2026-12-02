<?php
namespace Job\notify;

use Eduline\Queue;
use Eduline\queue\Job;

class Check
{
    /**
     * 计划任务
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2018-10-12
     * @param    integer        $limit  [description]
     * @param    [type]         $is_del [description]
     * @return   [type]         [description]
     */
    public function fire()
    {
        //
        $conf_time        = model('Xdata')->get('live_AdminConfig:baseConfig');
        $is_notify_open   = $conf_time['is_notify_open'];
        file_put_contents(LOG_PATH.'live_notify.txt', json_encode($conf_time));
        if($is_notify_open){
            // 获取即将开课的直播信息
            $time             = time();
            $atime            = time() + $conf_time['notify_time']*60;
            $map['is_del']    = 0;
            $map['is_active'] = 1;
            $map['startDate'] = [['lt', $atime], ['gt', $time], 'and'];
            //获取即将开始的直播课时id
            $lids             = M('zy_live_thirdparty')->where($map)->getField('id,live_id');

            if ($lids) {
                foreach ($lids as $tid => $lid) {   // $tid课时id，$lid课程id
                    // $uids        = M('zy_live_notified')->where(['lid'=>$tid])->getField('uid,uid');
                    // $uids        = implode(',', $uids);

                    // 查询订购该课程的学员uid和phone以及课程名称
                    $prefix = C('DB_PREFIX');
                    $userOrder = M('zy_order_live as l')->join('join '.$prefix.'user AS u ON u.uid = l.uid')->join(' join '.$prefix.'zy_video AS v ON v.id = l.live_id')->where(['l.live_id' => $lid])->field('u.uid,phone,v.video_title')->findAll();
                    $userInfo  = [];
                    // 重组数组并去重
                    foreach ($userOrder as $k => $u) {
                        $userInfo[$u['uid']]['phone'] = $u['phone'];
                        $userInfo[$u['uid']]['title'] = $u['video_title'];
                        $userInfo[$u['uid']]['url']   = '/live/' . $lid . '.html';
                    }
                    // 去除已发送该课时提醒的用户
                    foreach ($userInfo as $uid => $val) {
                        // 避免讲师临时修改开播时间
                        // $startDate    = M('zy_live_thirdparty')->where(['id'=>$tid])->getField('id,startDate');
                        // $exist        = M('zy_live_notified')->where(['tid'=>$tid, 'uid'=>$uid, 'startDate'=>$startDate])->count();
                        $exist        = M('zy_live_notified')->where(['tid'=>$tid, 'uid'=>$uid])->count();
                        
                        if($exist){
                            unset($userInfo[$uid]);
                        }else{
                            $startDate          = M('zy_live_thirdparty')->where(['id'=>$tid])->getField('startDate');
                            // $add['startDate']   = $startDate;
                            
                            $add['tid']         = $tid;
                            $add['uid']         = $uid;
                            $add['ctime']       = time();
                            // 添加直播课提醒记录
                            M('zy_live_notified')->add($add);
                            // 加入邮件发送队列
                            Queue::push('Job\notify\Send', [
                                'to'     => $uid,
                                'phone'  => $val['phone'],
                                'title'  => $val['title'],
                                // 'url'    => $val['url'],
                                'stop_time' => $startDate,
                                // 'stop_time' => time()+60*$conf_time['notify_time'],// 停止推送时间
                                'status' => [
                                    'notify_message' => 0,
                                    'sms'            => 0,
                                    'wx_notes'       => 0,
                                ],
                            ], 'notify');
                        }
                    }
                }
            }
        }
            
    }
}
