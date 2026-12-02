<?php
namespace Library\Upload;

use Library\Vdo\Service as BaoliweishiVdo;
use Obs\ObsClient;
use OSS\OssClient;
use Qiniu\Auth as QiniuAuth;
use Qiniu\Storage\UploadManager;

final class UploadCloud
{
    /**
     * 储存空间类型编号-数字
     * 0:本地 1:七牛 2:阿里云 6:华为云OBS 7保利威VDO
     * @var integer
     */
    protected $type_code;
    /**
     * 储存空间类型-英文
     * @var string
     */
    protected $type;
    /**
     * 当前上传实例
     * @var object
     */
    protected $upload_manager;
    /**
     * 储存生成的token令牌,目前仅仅用于七牛
     * @var string
     */
    protected $token;

    /**
     * 当前储存空间
     * @var string
     */
    protected $bucket;
    /**
     * 储存当前错误信息
     * @var string
     */
    protected $error;

    /**
     * 是否删除文件
     * @var boolean
     */
    protected $delete_file = false;
    /**
     * 初始化方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @param    integer $type 上传储存空间  0:本地 1:七牛 2:阿里云 6:华为云 7：保利威VDO
     * @param      boolean $delete 上传完成后是否删除服务器上的文件
     */
    public function __construct($type = 0, $delete = false)
    {
        set_time_limit(0);
        $this->type_code   = $type;
        $this->type        = $this->getType($type);
        $this->delete_file = $delete;
        $init              = '_initManagerFor' . $this->type;

        if (is_callable([$this, $init])) {
            return $this->$init();
        } else {
            return false;
        }
    }

    /**
     * 获取类型
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @param    integer $type 上传储存空间  0:本地 1:七牛 2:阿里云 6:华为云
     * @return   string
     */
    public function getType($type = 0)
    {
        $type_funs = [
            1 => 'qiniu',
            2 => 'aliyun',
            6 => 'huawei',
            7 => 'baoliwei',
        ];

        return isset($type_funs[$type]) ? ucfirst($type_funs[$type]) : 'Local';
    }

    /**
     * 获取错误信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @return   string
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * 本地,无需操作
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @return  this
     */
    private function _initManagerForLocal()
    {
        $this->uploadManager = null;
        return $this;
    }
    /**
     * 初始化七牛上传
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @return   this
     */
    private function _initManagerForQiniu()
    {
        $qiniu_conf = model('Xdata')->get('classroom_AdminConfig:qiniuyun');
        if (!$qiniu_conf) {
            return false;
        }
        try {
            $auth = new QiniuAuth($qiniu_conf['qiniu_AccessKey'], $qiniu_conf['qiniu_SecretKey']);
            //生成上传凭证
            $this->bucket = $qiniu_conf['qiniu_Bucket'];
            // 生成上传 Token
            $this->token          = $auth->uploadToken($this->bucket);
            $this->upload_manager = new UploadManager();
            return $this;
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * 上传至七牛
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @param    string                         $value [description]
     * @return   [type]                                [description]
     */
    public function uploadToQiniu($file_path, $save_as = null)
    {
        // 储存名
        $save_as = !$save_as ? basename($file_path) : $save_as;
        // 执行上传
        try {
            @list($ret, $err) = $this->upload_manager->putFile($this->token, $save_as, $file_path);
            if ($err === null) {
                // 是否配置了上传后自动删除源文件
                if ($this->delete_file) {
                    @unlink($file_path);
                }

                return true;
            } else {
                $this->error = $err;
                return false;
            }
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    /**
     * 初始化阿里云OSS上传
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @return   [type]                         [description]
     */
    private function _initManagerForAliyun()
    {
        $aliyunoss_config = model('Xdata')->get('classroom_AdminConfig:aliyunoss');
        if (!$aliyunoss_config) {
            return false;
        }
        // 授权信息
        $accessKeyId     = $aliyunoss_config['accessKey_id'];
        $accessKeySecret = $aliyunoss_config['accessKey_secret'];
        // 访问节点
        $endpoint = $aliyunoss_config['endpoint'];
        // 存储空间名称
        $this->bucket         = $aliyunoss_config['bucket'];
        $this->upload_manager = new OssClient($accessKeyId, $accessKeySecret, $endpoint);
        return $this;
    }

    /**
     * 上传至阿里云OSS
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @param    string                         $value [description]
     * @return   [type]                                [description]
     */
    public function uploadToAliyun($file_path, $save_as = null)
    {
        // 储存名
        $save_as = !$save_as ? basename($file_path) : $save_as;
        // 执行上传
        try {
            $this->upload_manager->uploadFile($this->bucket, $save_as, $file_path);
            // 是否配置了上传后自动删除源文件
            if ($this->delete_file) {
                @unlink($file_path);
            }
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            return false;
        }

        return true;
    }

    /**
     * 初始化华为OBS上传
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @return   [type]                         [description]
     */
    private function _initManagerForHuawei()
    {
        $huaweiobs_config = model('Xdata')->get('classroom_AdminConfig:huaweiobs');
        if (!$huaweiobs_config) {
            return false;
        }
        // 授权信息
        $access_key = $huaweiobs_config['access_key'];
        $secret_key = $huaweiobs_config['secret_key'];
        // 访问节点
        $endpoint = $huaweiobs_config['endpoint'];
        // 存储空间名称
        $this->bucket         = $huaweiobs_config['bucket'];
        $this->upload_manager = new ObsClient([
            'key'      => $access_key,
            'secret'   => $secret_key,
            'endpoint' => $endpoint,
        ]);
        return $this;
    }

    /**
     * 上传至华为云OBS
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @param    string                         $value [description]
     * @return   [type]                                [description]
     */
    public function uploadToHuawei($file_path, $save_as = null)
    {
        // 储存名
        $save_as = !$save_as ? basename($file_path) : $save_as;
        // 执行上传
        try {
            $this->upload_manager->putObject([
                'Bucket'     => $this->bucket,
                'Key'        => $save_as,
                'SourceFile' => $file_path,
            ]);

            // 是否配置了上传后自动删除源文件
            if ($this->delete_file) {
                @unlink($file_path);
            }

        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            return false;
        }

        return true;
    }

    /**
     * 初始化保利威VDO上传
     * @Author   zhoujun
     * @DateTime 2019-08-16
     * @return   [type]                         [description]
     */
    private function _initManagerForBaoliwei()
    {
        $baoliwei_config = model('Xdata')->get('classroom_AdminConfig:baoliweivdo');
        if (!$baoliwei_config) {
            return false;
        }
        // 授权信息
        $_userid     = $baoliwei_config['userid'];
        $_readtoken  = $baoliwei_config['readtoken'];
        $_writetoken = $baoliwei_config['writetoken'];
        $_privatekey = $baoliwei_config['secretkey'];
        $_sign       = true;
        // 存储空间名称
        $this->upload_manager = new BaoliweishiVdo($_userid, $_readtoken, $_writetoken, $_privatekey);
        $this->upload_manager->setSign($_sign);
        return $this;
    }

    /**
     * 上传至保利威VDO
     * @Author   zhoujun
     * @DateTime 2019-08-16
     * @param    string                         $value [description]
     * @return   [type]                                [description]
     */
    public function uploadToBaoliwei($file_path, $save_as = null)
    {
        // 储存名
        $save_as = !$save_as ? basename($file_path) : $save_as;
        //视频描述
        $desc = '点播视频';
        //视频标签
        $tag = '点播';
        // 表示用户上传空间的根目录
        $cataid = 1;
        // 执行上传
        try {
            $result = $this->upload_manager->uploadFile($save_as, $desc, $tag, $cataid, $file_path);
            // 是否上传成功
            if ($result === false) {
                $this->error = '上传出错';
                return false;
            }
            // 是否配置了上传后自动删除源文件
            if ($this->delete_file) {
                @unlink($file_path);
            }

            return ['vid' => $result];
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            return false;
        }
        return true;
    }

    public function checkFileList($fileList, $bast_file_extension = '')
    {
        // 如果上传到七牛,且主文件后缀名是m3u8,替换m3u8文件内容
        if ($this->type_code == '1' && $bast_file_extension == 'm3u8') {
            // 处理m3u8文件,七牛m3u8文件要求必须有个 / 开头
            $content = file_get_contents($fileList['bast_file']);
            $name    = str_replace('.m3u8', '', basename($fileList['bast_file']));
            @unlink($fileList['bast_file']);
            // 执行写入
            file_put_contents($fileList['bast_file'], preg_replace('/\/{0,}' . $name . '(-.*\.ts)/', '/' . $name . '$1', $content));
            // 防止文件写入缓慢
            while (true) {
                if (is_file($fileList['bast_file'])) {
                    break;
                }
                sleep(10);
            }
        }

        return $fileList;
    }

    /**
     * 提交上传文件
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-01
     * @param    [type]                         $file_path [description]
     * @param    [type]                         $save_as   [description]
     * @return   [type]                                    [description]
     */
    public function putFile($file_path, $save_as = null)
    {
        if (!$this->upload_manager) {
            return false;
        }

        $upload_fun = 'uploadTo' . $this->type;

        return $this->$upload_fun($file_path, $save_as);
    }

    public function putFiles($file_list, $bast_file_extension)
    {
        // 初始化失败或没有进行初始化
        if (!$this->upload_manager) {
            return $file_list;
        }

        $file_list = $this->checkFileList($file_list, $bast_file_extension);

        try {
            // 执行上传
            foreach ($file_list as $k => $file) {
                if (!file_exists($file)) {
                    unset($file_list[$k]);
                    continue;
                }
                $saveas = basename($file);
                $res    = $this->putFile($file, $saveas);
                if ($res === true) {
                    unset($file_list[$k]);
                } else {
                    break;
                }
            }
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            return false;
        }

        return $file_list;
    }

}
