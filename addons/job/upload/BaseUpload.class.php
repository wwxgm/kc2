<?php
namespace Job\upload;

use Eduline\queue\Job;
use Library\Upload\UploadCloud as Upload;

class BaseUpload
{
    /**
     * 定义可选储存类型
     * @var array
     */
    protected $video_types = [
        '0' => '本地',
        '1' => '七牛云储存',
        '2' => '阿里云OSS',
        '6' => '华为云OBS',
        '7' => '保利威VDO',
    ];

    /**
     * 获取储存空间
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     * @param    string|ingeter $video_type 当前设置的储存类型
     * @return   string 最终分配到的储存空间
     */
    public function getUploadRoom($video_type)
    {
        return in_array($video_type, array_keys($this->video_types)) ? $video_type : getAppConfig('upload_room', 'basic');
    }
}
