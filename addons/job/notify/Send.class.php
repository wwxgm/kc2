<?php
namespace Job\notify;

use EasyWeChat\Foundation\Application;
use Eduline\Queue;
use Eduline\queue\Job;
use Library\Sms\Service as SmsService;

class Send
{

    /**
     * 队列执行方法
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2018-10-12
     * @param    integer        $limit  [description]
     * @param    [type]         $is_del [description]
     * @return   [type]         [description]
     */
    public function fire(Job $obj, $data)
    {
        // 检测时间是否过期
        if($data['stop_time'] && $data['stop_time'] <= time()){
            $obj->delete();
            return true;
        }
        $status = $data['status'];
        array_walk($status, function ($v, $key) use (&$status, $data) {
            if ($v === 1) {
                return true;
            }
            $fun = 'send' . parse_name($key, 1);
            // 调用对应的方法进行消息处理
            if (is_callable([$this, $fun]) && $this->$fun($data)) {
                $status[$key] = 1;
            }
        });
        if (!in_array(0, $status)) {
            // 如果都发送完成,则删除任务
            $obj->delete();
        } else if ($obj->attempts() > 3) {
            // 当前任务失败次数超过3次,判定为任务失败
            $obj->delete();
        } else {
            // 更新状态
            $data['status'] = $status;
            $obj->setRawBodyData($data);
            // 延迟30秒重发
            $obj->release(30);
        }

    }
    /**
     * 发送站内信
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2018-10-26
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    private function sendNotifyMessage($data)
    {
        $uid   = $data['to'];
        $title = $data['title'];
        $url   = $data['url'];
        $conf  = model('Notify')->getNode('live_notify');

        $s['uid']     = $uid;
        $s['node']    = $conf['node'];
        $s['appname'] = $conf['appname'];
        $s['title']   = $conf['title_key'];
        $shor = ['{live_title}','{live_url}'];
        $repl = [$title,$url];
        $s['body']    = str_replace($shor,$repl,$conf['content_key']);

        $exist        = M('notify_message')->where($s)->count();
        if (!$exist) {
            $s['ctime']   = time();
            $s['is_read'] = 0;
            $exist        = M('notify_message')->add($s);
        }
        return $exist ? true : false;

        // $live_data['live_title'] = $data['title'];
        // $live_data['live_url']   = $data['url'];
        // $send_notify             = model('Notify')->sendNotify($data['to'], 'live_notify', $live_data, '');
        // return $send_notify ? true : false;
    }

    /**
     * 发送短信
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2018-10-26
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    private function sendSms($data)
    {
        $smsConfig    = model('Xdata')->get('admin_Config:sms');
        // 推送开关
        if (!$smsConfig['live_notice']) {
            return true;
        }
        
        $phone = $data['phone'];
        // $url   = $data['url'];
        if(!$phone){
            return true;
        }
        $title = $data['title'];

        $sendres = SmsService::send($phone,[
            'title' => $title
        ],'notify');
        
        return $sendres ? true : false;
    }

    /**
     * 发送微信通知
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-26
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    private function sendWxNotes($data)
    {
        $noteConfig = model('Xdata')->get('admin_Config:wxNotes');
        // 推送开关
        if (!$noteConfig['message_push']) {
            return true;
        }
        $uid      = $data['to'];
        $title    = "《" . $data['title'] . '》';
        $noteHtml = "【直播开课通知】 \n\n ";
        $noteHtml .= "你购买的课程: ".$title."即将开课，请使用电脑登录网站学习。";
        // 检测是否有APP下载地址
        $appConfig = model("Xdata")->get('admin_Config:appConfig');
        if($appConfig['download_url'] || $appConfig['download_url_ios']){
            $noteHtml .= "\n\n 你也可以点击以下链接下载APP学习: \n\n";
            $appConfig['download_url'] && $noteHtml .= "☞☞ Android 版本: ".$appConfig['download_url']." \n\n";
            $appConfig['download_url_ios'] && $noteHtml .= "☞☞ iPhone 版本: ".$appConfig['download_url_ios'];
        }
        try {
            $noteConfig = model('Xdata')->get('admin_Config:wxNotes');
            if ($noteConfig['message_push']) {
                // 获取用户的Openid
                $openid = M('user_openid')->where(['uid' => $uid, 'type' => 1])->getField('open_id');
                if(!$openid){
                    return true;
                }
                // 开启了消息通知
                $config  = model('Xdata')->get('admin_Config:weixin');
                $options = [
                    'debug'  => false,
                    'app_id' => $config['app_id'],
                    'secret' => $config['secret'],
                    'token'  => $config['token'],
                ];
                // 安全模式
                if ($config['aes_key']) {
                    $options['aes_key'] = $config['aes_key'];
                }

                $app = new Application($options);
                // 发送一个客服消息
                $staff = $app->staff;
                
                $staff->message($noteHtml)->to($openid)->send();
            }
        } catch (\Exception $e) {
            return false;
        }
        return true;
    }
}
