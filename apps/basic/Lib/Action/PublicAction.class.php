<?php
namespace App\basic\Lib\Action;

use Eduline\Action;
use Library\Mcrypt\McryptECB;

/**
 * 公共控制器
 * @author liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.0
 */
class PublicAction extends Action
{
    protected $cc_video_config = array();

    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        $this->cc_video_config = model('Xdata')->get('classroom_AdminConfig:ccyun');
    }
    /**
     * 获取表情操作
     * @return json 表情相关的JSON数据
     */
    public function getSmile()
    {
        exit(json_encode(model('Expression')->getAllExpression()));
    }

    /**
     * 视频播放key获取
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-08-21
     * @return   [type]                         [description]
     */
    public function getVideoKey()
    {
        $str = McryptECB::decrypt($_GET['token']);
        if ($str) {
            echo substr(md5($str),0,16);
        } else {
            echo 'Invalid filename.';
            http_response_code(503);
        }
        exit;
    }

    //cc上传
    public function ccUpload(){
        $query['userid'] = urlencode($this->cc_video_config['cc_userid']);
        $query['categoryid'] = urlencode($this->cc_video_config['cc_category_id']);
        $time            = time();
        $video_hash_str  = createVideoHashedQueryString( $query , $time);
        $upload_url      = $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];
        echo $upload_url;
    }

    //回调cc视频信息
    public function notify()
    {
        if ($_GET['status'] == 'OK') {
            $videokey       = t($_GET['videoid']);
            $id = M('zy_video_data')->where( array('videokey'=>$videokey) )->getField('id');
            if ( $id ) {
                $find_url = $this->cc_video_config['cc_apiurl'] . 'video/v2?';

                $query['videoid'] = urlencode($videokey);
                $query['userid']  = urlencode($this->cc_video_config['cc_userid']);
                $query['format']  = urlencode('json');

                $time = time();
                //获取视频的详细信息
                $video_hash_str = createVideoHashedQueryString($query, $time);
                $find_url       = $find_url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];
                $info_res       = getDataByUrl($find_url);
                
                $file_size     = $info_res['video']['definition'][3]['filesize'] ?: 0;
                $duration = $_GET['duration'];
                $duration = secondsToHour($duration);

                $data['duration']           = $duration;
                $data['filesize']           = $file_size;
                $data['transcoding_status'] = 1;
                if (!$duration || !$video_address || !$file_size) {
                    $result = 'err';
                }

                $res = M('zy_video_data')->where( array('videokey'=>$videokey) )->save($data);
                if ($res !== false) {
                    $result = 'ok';
                } else {
                    $result = 'err';
                }
            } else {
                $result = 'err';
            }
        }
        header('Content-Type: text/xml');
        echo "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n";
        echo "<video>{$result}</video>";
    }

}
