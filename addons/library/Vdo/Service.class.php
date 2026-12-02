<?php
namespace Library\Vdo;

use GuzzleHttp\Client;
use Library\Vdo\exception\ArgumentException;
use Library\Vdo\exception\ConfigException;
use Library\Vdo\exception\NotFoundException;
use OSS\Core\OssException;
use OSS\OssClient;

class Service
{
    /**
     * 保利威视用户ID
     * @var string
     */
    private $_userid;
    /**
     * 阅读密钥
     * @var string
     */
    private $_readtoken;
    /**
     * 写入口令
     * @var string
     */
    private $_writetoken;
    /**
     * 加密密钥
     * @var string
     */
    private $_privatekey;
    /**
     * 是否进行签名
     * @var boolean
     */
    private $_sign;

    /**
     * 保利威视初始化后返回的配置
     * @var array
     */
    private $baoliweiOssConfig;
    /**
     * 当前文件所读取的流数据
     * @var null
     */
    // protected $read_stream = null;
    /**
     * 保利威视接口服务器service地址
     * @var string
     */
    private $polyv_uri = 'http://v.polyv.net/uc/services/';
    /**
     * 初始化方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-06
     * @param    string $readtoken  阅读密钥
     * @param    string $writetoken 写入密钥
     * @param    string $privatekey 加密密钥
     */
    public function __construct($userid = null, $readtoken = null, $writetoken = null, $privatekey = null)
    {
        $this->_userid     = $userid;
        $this->_readtoken  = $readtoken;
        $this->_writetoken = $writetoken;
        $this->_privatekey = $privatekey;
        $this->_sign       = true;
    }

    /**
     * 设置是否需要签名
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @param    boolean  $sign 是否需要签名
     */
    public function setSign($sign = true)
    {
        $this->_sign = $sign;
    }

    /**
     * 获取签名状态
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @return   boolean
     */
    public function getSign()
    {
        return $this->_sign;
    }

    /**
     * 获取sha1签名
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-16
     * @param    array                          $data [description]
     * @return   string
     */
    public function getSignBySha1(array $data)
    {
        ksort($data);
        $str = '';
        foreach ($data as $key => $value) {
            if (!empty($value)) {
                $str .= $key . "=" . $value . "&";
            }
        }
        $str = substr($str, 0, strlen($str) - 1) . $this->_privatekey;
        return strtoupper(sha1($str));
    }

    /**
     * 设置阅读密钥
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @param    string  $readtoken 阅读密钥
     */
    public function setReadtoken($readtoken)
    {
        $this->_readtoken = $readtoken;
    }

    /**
     * 获取阅读密钥
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @return   string
     */
    public function getReadtoken()
    {
        return $this->_readtoken;
    }

    /**
     * 设置上传密钥
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @param    string  $writetoken 上传密钥
     */
    public function setWritetoken($writetoken)
    {
        $this->_writetoken = $writetoken;
    }

    /**
     * 获取上传密钥
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @return   string
     */
    public function getWritetoken()
    {
        return $this->_writetoken;
    }

    /**
     * 设置加密密钥
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @param    string  $privatekey 加密密钥
     */
    public function setPrivatekey($privatekey)
    {
        $this->_privatekey = $privatekey;
    }

    /**
     * 获取加密密钥
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @return   string
     */
    public function getPrivatekey()
    {
        return $this->_privatekey;
    }

    /**
     * 上传文件入口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @param    [type]                         $title  [description]
     * @param    [type]                         $desc   [description]
     * @param    [type]                         $tag    [description]
     * @param    [type]                         $cataid [description]
     * @param    [type]                         $file   [description]
     * @return   [type]                                 [description]
     */
    public function uploadFile($title, $desc, $tag, $cataid, $file)
    {
        // 传入参数不能为空
        if (!$title || !$file) {
            throw new ArgumentException("argument is invalid");

        }
        // 配置检测
        $this->checkConfig();
        // 文件检测
        $this->isFile($file);

        // 获取文件数据
        // $file_stream = $this->getFileStream($file);
        // 初始化保利威视
        $this->initBaoliweiOssConfig($title, $cataid, $file);

        $ret = $this->putVideo($file);
        // 上传完成释放
        // $this->freeFileStream();

        return $ret;
    }

    /**
     * 检测配置是否完整
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @return   boolean
     */
    public function checkConfig()
    {
        if (!$this->getReadtoken() || !is_string($this->getReadtoken())) {
            throw new ConfigException("readtoken is invalid.");
        }
        if (!$this->getWritetoken() || !is_string($this->getWritetoken())) {
            throw new ConfigException("writetoken is invalid.");
        }
        if (!$this->getPrivatekey() || !is_string($this->getPrivatekey())) {
            throw new ConfigException("privatekey is invalid.");
        }

        if (!is_bool($this->getSign())) {
            throw new ConfigException("sign is invalid.");
        }
    }

    /**
     * 检测是否为文件
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-05
     * @param    string  $file 文件路径
     * @return   boolean
     */
    public function isFile($file)
    {
        if (!file_exists($file) || !is_file($file)) {
            throw new NotFoundException("file does not exist");
        }
    }

    /**
     * 初始化保利威视oss
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-16
     * @param    [type]                         $title  [description]
     * @param    [type]                         $cataid [description]
     * @param    [type]                         $file   [description]
     * @return   [type]                                 [description]
     */
    private function initBaoliweiOssConfig($title, $cataid, $file)
    {
        $url    = 'http://api.polyv.net/v2/uploadvideo/' . $this->_userid . '/';
        $client = new Client([
            'base_uri' => $url,
        ]);
        $post_data = array(
            'ptime'      => time() * 1000, //当前时间毫秒级时间戳，13位
            'autoid'     => 1, //固定值
            'uploadType' => 'open_chunk_v1', //固定值
            'isSts'      => 'Y', //固定值
            'title'      => '视频1', //视频标题
            'cataid'     => 1, //视频目录
        );
        $post_data['sign'] = $this->getSignBySha1($post_data);
        $result            = $client->post('init', [
            'form_params' => $post_data,
        ]);

        $response_data           = $result->getBody()->getContents();
        $response_data           = json_decode($response_data, true);
        $this->baoliweiOssConfig = $response_data['data'];
    }

    // /**
    //  * 获取文件流
    //  * @Author   Martinsun<syh@sunyonghong.com>
    //  * @DateTime 2019-09-05
    //  * @param    [type]                         $file [description]
    //  * @return   [type]                               [description]
    //  */
    // protected function getFileStream($file)
    // {
    //     $read_file_handle  = fopen($file, 'r');
    //     $this->read_stream = $read_file_handle;
    //     return $read_file_handle;
    // }

    // /**
    //  * 释放文件资源
    //  * @Author   Martinsun<syh@sunyonghong.com>
    //  * @DateTime 2019-09-05
    //  */
    // protected function freeFileStream()
    // {
    //     if ($this->read_stream && is_resource($this->read_stream)) {
    //         fclose($this->read_stream);
    //     }
    // }

    /**
     * 处理上传
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-06
     * @param    string $title      [description]
     * @param    string $desc       [description]
     * @param    string $tag        [description]
     * @param    string $cataid     [description]
     * @param    string $file 文件
     * @return   string|false
     */
    private function putVideo($file)
    {
        if (!is_array($this->baoliweiOssConfig)) {
            return false;
        }
        $ossObj = new OssClient($this->baoliweiOssConfig['accessId'], $this->baoliweiOssConfig['accessKey'], $this->baoliweiOssConfig['endpoint'], false, $this->baoliweiOssConfig['token']);
        try {
            $options = [OssClient::OSS_CALLBACK => $this->baoliweiOssConfig['callback']];
            $save_as = $this->baoliweiOssConfig['dir'] . $this->baoliweiOssConfig['vid'] . '.' . pathinfo($file)['extension'];
            $result  = $ossObj->uploadFile($this->baoliweiOssConfig['bucketName'], $save_as, $file, $options); //直传
            return $this->baoliweiOssConfig['vid'];
        } catch (OssException $e) {
            return false;
        }
    }

    /**
     * 根据视频ID获取视频信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-06
     * @param    string  $vid 存在保利威视服务器上的视频vid
     * @return   integer or array 当返回整数时,表示返回的错误码,数组为视频的信息
     */
    public function getById($vid)
    {
        $hash = '';
        if ($this->getSign()) {
            $hash = sha1('readtoken=' . $this->getReadtoken() . '&vid=' . $vid . $this->getPrivatekey());
        }

        $client = new Client([
            'base_uri' => $this->polyv_uri,
        ]);
        $url           = 'rest?readtoken=' . $this->getReadtoken() . '&method=getById&vid=' . $vid . '&sign=' . $hash;
        $result        = $client->get($url);
        $response_data = $result->getBody()->getContents();
        $response_data = @json_decode($response_data);
        if ($response_data->error == '0') {
            // 解析返回数据
            $ret = $this->makeVideo($response_data->data[0]);

            return $ret;
        } else {

            return (int) $response_data->error;
        }

    }

    /**
     * 通过视频标题获取信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-06
     * @param    [type]                         $keyword    [description]
     * @param    [type]                         $pageNum    [description]
     * @param    [type]                         $numPerPage [description]
     * @return   [type]                                     [description]
     */
    public function searchByTitle($keyword, $pageNum, $numPerPage)
    {
        $hash = '';
        if ($this->getSign()) {
            $hash = sha1('keyword=' . $keyword . '&numPerPage=' . $numPerPage . '&pageNum=' . $pageNum . '&readtoken=' . $this->getReadtoken() . $this->getPrivatekey());
        }
        $client = new Client([
            'base_uri' => $this->polyv_uri,
        ]);
        $url           = 'rest?readtoken=' . $this->getReadtoken() . '&method=searchByTitle&keyword=' . $keyword . '&pageNum=' . $pageNum . '&numPerPage=' . $numPerPage . '&sign=' . $hash;
        $result        = $client->get($url);
        $response_data = $result->getBody()->getContents();
        $response_data = @json_decode($response_data);
        if ($response_data->error == '0') {
            // 解析返回数据
            $ret = [];
            foreach ($response_data->data as $video) {
                $ret[] = $this->makeVideo($video);
            }

            return $ret;
        } else {
            return (int) $response_data->error;
        }

    }

    /**
     * 组装视频数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-09-06
     * @param    object $video 视频数据对象信息
     * @return   array
     */
    private function makeVideo($video)
    {
        return [
            'vid'         => (string) $video->vid,
            'hlsIndex'    => (string) $video->hlsIndex,
            'swf_link'    => (string) $video->swf_link,
            'ptime'       => (string) $video->ptime,
            'status'      => (int) $video->status,
            'df'          => (int) $video->df,
            'first_image' => (string) $video->first_image,
            'title'       => (string) $video->title,
            'desc'        => (string) $video->context,
            'duration'    => (string) $video->duration,
            'flv1'        => (string) $video->flv1,
            'flv2'        => (string) $video->flv2,
            'flv3'        => (string) $video->flv3,
            'mp4_1'       => (string) $video->mp4_1,
            'mp4_2'       => (string) $video->mp4_2,
            'mp4_3'       => (string) $video->mp4_3,
            'hls_1'       => (string) $video->hls[0],
            // 'hls_2'       => (string) $video->hls_2,
            // 'hls_3'       => (string) $video->hls_3,
            'seed'        => (string) $video->seed,
        ];
    }

}
