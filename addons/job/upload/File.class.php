<?php
namespace Job\upload;

use Eduline\queue\Job;
use Job\upload\BaseUpload;
use Library\Upload\UploadCloud as Upload;

class File extends BaseUpload
{

    /**
     * 储存上传后回调数据
     * @var array
     */
    protected $upload_data;

    /**
     * 执行方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-29
     * @return   [type]                         [description]
     */
    public function fire(Job $obj, $data)
    {
        // 跟文件
        $filePath = $data['file'];
        // 文件不存在,删除队列
        if (!file_exists($filePath)) {
            // 已经上传完成,且已经处理,此任务重复
            $obj->delete();
            return true;
        }

        // 获取当前视频上传的储存空间
        $video_type = M('zy_video_data')->where(['videokey' => $data['key']])->getField('video_type');
        if (!is_numeric($video_type)) {
            // 超过30次失败 直接删除
            $obj->attempts() > 30 ? $obj->delete() : $obj->release(60);
            return true;
        }
        $is_upload = false;
        // 当前允许: 本地 阿里云 七牛,否则默认配置
        $upload_room = $this->getUploadRoom($video_type);
        if ($upload_room > 0) {
            // 如果不是本地,则执行上传方法
            $upload = new Upload($upload_room, false);
            // 文件上传
            $is_upload = $upload->putFile($filePath, basename($filePath));
            if ($is_upload !== false && is_array($is_upload)) {
                $this->upload_data = $is_upload;
                $is_upload         = true;
            }
        } else {
            $is_upload = true;
        }

        // 是否全部上传完成
        if (!$is_upload) {
            // 任务重新发布
            $obj->release(60);
            return false;
        }

        // 更新队列处理结果
        $status = $this->uploadData($data, $upload_room);
        // 已经上传完毕,删除上传任务
        if ($status) {
            // 删除源文件
            if ($upload_room != 0) {
                model('Attach')->deleteAttach($data['key'], true);
            }
            $obj->delete();
            return true;
        }
    }

    /**
     * 保存数据信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-25
     * @param    [type]                         $data        [description]
     * @param    [type]                         $upload_room [description]
     * @return   [type]                                      [description]
     */
    public function uploadData($data, $upload_room)
    {
        // 源文件
        $old_file = $data['file'];
        //如果upload_room为7，videokey为上传的视频id
        if ($upload_room == 7) {
            $videokey = $this->upload_data['vid'];
        } else {
            $videokey = basename($old_file);
        }
        // 更新状态
        $saveData = [
            'transcoding_status' => 1,
            'videokey'           => $videokey,
            'filesize'           => filesize($old_file),
            'video_address'      => '',
        ];
        // 如果是本地
        if ($upload_room == '0') {
            $attachInfo                = model('Attach')->getAttachById($data['key']);
            $oldfile                   = str_replace(SITE_PATH, '', UPLOAD_PATH) . '/' . $attachInfo['save_path'] . $attachInfo['save_name'];
            $saveData['video_address'] = $oldfile;
        }

        // 查询是否存在
        if (M('zy_video_data')->where(['videokey' => $data['key']])->count() < 1) {
            // 存储数据
            $transcoding_data = [
                'transcoding_file_key' => $data['key'],
                'transcoding_info'     => json_encode($saveData),
            ];
            $status = M('transcoding')->add($transcoding_data);
        } else {
            $status = M('zy_video_data')->where(['videokey' => $data['key']])->save($saveData);
        }

        return $status ? true : false;
    }
}
