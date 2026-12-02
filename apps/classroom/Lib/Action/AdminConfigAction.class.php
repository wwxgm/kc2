<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 云课堂设置项
 * 注意，请勿随意改动：配置项所在的Tab，Tab名称，配置名称，以免影响程序中现有配置调用
 * @author   Martinsun<syh@sunyonghong.com>
 * @version Eduline4.0
 */
class AdminConfigAction extends AdministratorAction
{

    protected $tabs = array(
        'basic'     => array(
            'name'    => '基本设置',
            'keyList' => array(
                'upload_room', //上传空间
                'is_drag', //是否允许拖动
                'video_free_time', //课程免费观看时长
                'segment_open', //启用切片
                'water_open', // 水印开关
                'water_image', // 视频水印
                'water_postion', // 视频水印位置
                'is_transcoding', //是否开启
                'transcoding_rate', //分辨率
                'hls_enc', // 是否加密
            ),
        ),

        'ccyun'     => array(
            'name'    => 'Eduline存储配置',
            'keyList' => array(
                'cc_userid',
                'cc_apikey',
                'cc_apiurl',
                'cc_delid',
            ),
        ),

        //七牛云设置
        'qiniuyun'  => array(
            'name'    => '七牛云存储配置',
            'keyList' => array(
                'qiniu_AccessKey',
                'qiniu_SecretKey',
                'qiniu_Domain',
                'qiniu_Bucket',
                // 'qiniu_Pipeline',
            ),
        ),
        
        'aliyunoss' => [
            'name'    => '阿里云oss',
            'keyList' => [
                'accessKey_id',
                'accessKey_secret',
                'bucket',
                'endpoint',
            ],
        ],
        'huaweiobs'=>[
            'name'=>'华为云OBS',
            'keyList'=>[
                'access_key',
                'secret_key',
                'bucket',
                'endpoint'
            ]
        ],
        'baidudoc'=>[
            'name'=>'百度DOC',
            'keyList'=>[
                'open',
                'ak',
                'sk',
                'bucket'
            ]
        ],
        'baoliweivdo'=>[
            'name'=>'保利威VDO',
            'keyList'=>[
                'userid',
                'readtoken',
                'writetoken',
                'secretkey',
            ]
        ],
        
    );

    /**
     * 初始化选项卡和页面标题
     * @return void
     */
    public function _initialize()
    {
        $third_open  = model('Xdata')->get('admin_Config:thirdOpen');
        if( $third_open['is_open'] == 0 ){
            unset($this->tabs['qiniuyun']);
            unset($this->tabs['aliyunoss']);
            unset($this->tabs['huaweiobs']);
            unset($this->tabs['baoliweivdo']);
        }
        //设置选项卡和页面标题
        foreach ($this->tabs as $key => $val) {
            
            //选项卡
            $this->pageTab[] = array(
                'title'   => $val['name'],
                'tabHash' => $key,
                'url'     => U('classroom/AdminConfig/' . $key),
            );

            if( $third_open['is_open'] == 1 ){
                $this->opt['upload_room'] = array('4' => 'Eduline云存储','0' => '本地', '1' => '七牛', '2' => '阿里云OSS', '6'=>'华为云OBS','7'=>'保利威VDO');
            } else {
                $this->opt['upload_room'] = array('4' => 'Eduline云存储','0' => '本地');
            }
            
             $this->opt['is_drag'] = array('0' => '否', '1' => '是');
            //页面标题
            $this->pageTitle[$key] = '云课堂 - ' . $val['name'];

            if ($key == 'basic') {
                $this->opt['water_postion'] = [
                    'NorthWest' => '左上角',
                    'SouthWest' => '左下角',
                    'NorthEast' => '右上角',
                    'SouthEast' => '右下角',
                ];
                $this->opt['segment_open']     = [0 => '关闭', 1 => '开启'];
                $this->opt['water_open']       = [0 => '关闭', 1 => '开启'];
                $this->opt['is_transcoding']   = [0 => '关闭', 1 => '开启'];
                $this->opt['hls_enc']          = [0 => '关闭', 1 => '开启'];
                $this->opt['transcoding_rate'] = [
                    '320x240'  => 'sd240（320x240) ',
                    '640x480'  => 'sd480（640x480）',
                    '1080x720' => 'sd（1080x720）',
                    'hd1080'   => 'hd（1920x1080) ',
                    // '2k' => '2K（2048x1080）',
                    // '4k' => '4K（4096x2160）',
                ];
            }elseif($key == 'baidudoc'){
                $this->opt['open'] = [0=>'关闭',1=>'启用'];
            }
        }

        parent::_initialize();
    }

    /**
     * 云课堂配置分类实现
     * @return void
     */
    public function _empty($method, $parms = null)
    {
        if (!isset($this->tabs[$method])) {
            $this->error('没有这个配置类！');
            getAppConfig();
        }

        if (isset($this->tabs[$method]['saveUrl'])) {
            $this->savePostUrl = $this->tabs[$method]['saveUrl'];
        }

        $this->pageKeyList = $this->tabs[$method]['keyList'];

        $this->displayConfig();
    }

    /**
     * 云课堂基本设置调用，请勿修改
     * @return void
     */
    public function index()
    {
        //此处一定要是跳转，不能直接调用
        $this->redirect(APP_NAME . '/' . MODULE_NAME . '/basic');
    }

    public function ccyun()
    {
        //CC设置
        $this->pageKeyList = array(
            'cc_userid',
            'cc_apikey',
            'cc_apiurl',
            'cc_delid',
            'cc_category_id',
        );
        $config = model('Xdata')->get('classroom_AdminConfig:ccyun');
        if($config['cc_userid'] && $config['cc_apikey']){
            $this->pageKeyList[] = 'cc_manager';
            $url = 'http://pay.51eduline.com/manager/'.$config['cc_userid'].'/'.$config['cc_apikey'];
            $config['cc_manager'] = "<a target='_blank' href=".$url.">进入管理平台</a>";
        }
        $this->savePostUrl = U('classroom/AdminConfig/saveCcyunConfig');
        $this->displayConfig($config);
    }

    public function saveCcyunConfig()
    {
        $apiclient_cert = implode(DIRECTORY_SEPARATOR, array(SITE_PATH, 'api', 'cc', 'spark_config.php'));
        //$spark_config数组是经过特定排序拼接，请勿随意修改
        $spark_config = "<?php\n" .
            '   $spark_config' . " = array(\n" .
            "       'user_id' => " . "'{$_POST['cc_userid']}'" . ",//CC视频用户id\n" .
            "       'key' => " . "'{$_POST['cc_apikey']}'" . ",//CC视频用户key\n" .
            "       'charset' => 'utf-8',\n" .
            "       'api_videos' => 'http://spark.bokecc.com/api/videos',//api获取多个视频信息接口\n" .
            "       'api_user' => 'http://spark.bokecc.com/api/user',//api获取用户信息接口\n" .
            "       'api_playcode' => 'http://spark.bokecc.com/api/video/playcode',//api获取视频播放代码接口\n" .
            "       'api_deletevideo' => 'http://spark.bokecc.com/api/video/delete',//api删除视频接口\n" .
            "       'api_editvideo' => 'http://spark.bokecc.com/api/video/update',//api编辑视频接口\n" .
            "       'api_video' => 'http://spark.bokecc.com/api/video',//api获取单一视频接口\n" .
            "       'api_category' => 'http://spark.bokecc.com/api/video/category',//api获取视频分类接口\n" .
            "       'notify_url' => '" . 'http://' . $_SERVER['HTTP_HOST'] . '/api/cc/notify.php\',//验证地址' . "\n" .
            '   );';
        file_put_contents($apiclient_cert, $spark_config);
        $this->saveConfigData();
    }
}
