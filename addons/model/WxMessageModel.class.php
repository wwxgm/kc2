<?php
namespace Model;

use Eduline\Addons;

/**
 * 微信消息处理模型
 */
class WxMessageModel
{
    protected $message;
    protected $app;
    /**
     * 设置App
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-10
     * @param    [type]                         $app [description]
     */
    public function setApp($app)
    {
        $this->app = $app;
        return $this;
    }
    /**
     * 设置服务器推送的消息体
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-10
     * @param    [type]                         $message [description]
     */
    public function setMessage($message)
    {
        $this->message = $message;
        return $this;
    }
    /**
     * 处理消息入口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-10
     * @return   [type]                         [description]
     */
    public function haddle()
    {
        switch ($this->message->MsgType) {
            case 'event':
                // 处理事件消息
                $res = $this->haddleEventMessage();
                // $res = '收到事件消息';
                break;
            case 'text':
                $res = $this->haddleTextMessage();
                break;
            // case 'image':
            //     $res = '收到图片消息';
            //     break;
            // case 'voice':
            //     $res = '收到语音消息';
            //     break;
            // case 'video':
            //     $res = '收到视频消息';
            //     break;
            // case 'location':
            //     $res = '收到坐标消息';
            //     break;
            // case 'link':
            //     $res = '收到链接消息';
            //     break;
            // // ... 其它消息
            default:
                // $res = '收到其它消息';
                $res = '';
                break;
        }
        return $res;
    }

    /**
     * 事件处理
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-26
     * @return   [type]                         [description]
     */
    public function haddleEventMessage()
    {
        switch ($this->message->Event) {
            case 'subscribe':
                // 订阅
                // 获取用户的unionid
                $user    = $this->app->user->get($this->message->FromUserName);
                $unionid = $user->unionid;
                // 查看有无绑定账号
                $data = M('login')->where(['type_uid' => $unionid, 'type' => 'weixin'])->find();
                if ($data) {
                    $res = "欢迎回来!";
                    // 绑定一个账号信息
                    $open = ['type' => 1, 'open_id' => $this->message->FromUserName, 'uid' => $data['uid']];
                    if (!M('user_openid')->where($open)->find()) {
                        M('user_openid')->add($open);
                    }
                    $noteConfig = model('Xdata')->get('admin_Config:wxNotes');
                    // 推送开关
                    if ($noteConfig['message_push']) {
                        // 检测是否有APP下载地址
                        $appConfig = model("Xdata")->get('admin_Config:appConfig');
                        if($appConfig['download_url'] || $appConfig['download_url_ios']){
                            $res .= "你可以点击以下链接下载官方APP: \n\n";
                            $appConfig['download_url'] && $res .= "☞☞ Android 版本: ".$appConfig['download_url']." \n\n";
                            $appConfig['download_url_ios'] && $res .= "☞☞ iPhone 版本: ".$appConfig['download_url_ios'];
                        }
                    }
                    
                } else {
                    $res = '欢迎你,' . $user->nickname . ',你需要绑定平台账号哦~~,<a href="' . Addons::createAddonShow('Login', 'login_sync_other', array('type' => 'weixin')) . '">点击绑定</a>';
                }
                break;
            case 'unsubscribe':
                // 取消订阅
                $res = '';
                break;
            default:
                $res = '';
                break;
        }

        return $res;
    }
    /**
     * 文字消息处理
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-26
     * @return   [type]                         [description]
     */
    public function haddleTextMessage()
    {
        switch ($this->message->Content) {
            default:
                $res = '';
                break;
        }
        return $res;
    }
}
