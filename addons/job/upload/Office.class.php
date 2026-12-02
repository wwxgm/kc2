<?php
namespace Job\upload;

use Eduline\queue\Job;
use Job\upload\BaseUpload;
use Library\Upload\UploadCloud as Upload;

class Office extends BaseUpload
{
    /**
     * 执行方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-29
     * @return   [type]                         [description]
     */
    public function fire(Job $obj, $data)
    {
        // 文件
        $filePath = $data['out_file'] ?: $data['file'];
        // 文件不存在,删除队列
        if (!file_exists($filePath)) {
            $obj->delete();
            if (M('zy_video_data')->where(['transcoding_status' => 2, 'videokey' => $data['key']])->count() < 1) {
                return true;
            }
            // 更新状态
            $saveData = [
                'transcoding_status' => 0,
                'duration'           => '00:00:00',
                'filesize'           => 0,
                'video_address'      => '',
            ];

            // 查询是否存在
            if (M('zy_video_data')->where(['videokey' => $data['key']])->count() < 1) {
                // 存储数据
                $transcoding_data = [
                    'transcoding_file_key' => $data['key'],
                    'transcoding_info'     => json_encode($saveData),
                ];
                M('transcoding')->add($transcoding_data);
            } else {
                M('zy_video_data')->where(['videokey' => $data['key']])->save($saveData);
            }

            return true;
        }
        // 获取当前视频上传的储存空间
        $video_type = M('zy_video_data')->where(['videokey' => $data['key']])->getField('video_type');
        if (!is_numeric($video_type)) {
            // 超过30次失败 直接删除
            $obj->attempts() > 30 ? $obj->delete() : $obj->release(60);
            return true;
        }
        // 当前允许: 本地 阿里云 七牛
        $upload_room = $this->getUploadRoom($video_type);
        if ($upload_room > 0) {
            // 如果不是本地,则执行上传方法
            $upload = new Upload($upload_room, true);
            // 文件上传
            $is_upload = $upload->putFile($filePath, basename($filePath));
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
        $this->uploadData($data, $filePath, $upload_room);
        // 删除生成的附件
        if (substr(strrchr($data['file'], '.'), 1) != 'pdf') {
            @unlink($data['file']);
        }

        // $_files = glob(str_replace('.' . $data['ext'], '.*', $filePath));
        // foreach ($_files as $file) {
        //     // 如果为本地,则保留文件
        //     if ($upload_room == 0 && substr(strrchr($file, '.'), 1) == 'pdf') {
        //         continue;
        //     }
        //     @unlink($file);
        // }
        $obj->delete();
        return true;
    }

    /**
     * 保存数据信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-30
     * @param    [type]                         $data     [description]
     * @param    [type]                         $filePath [description]
     * @return   [type]                                   [description]
     */
    public function uploadData($data, $filePath, $upload_room)
    {
        // 更新状态
        $saveData = [
            'transcoding_status' => 1,
            'videokey'           => basename($filePath),
            'video_address'      => '',
        ];

        // 如果是本地
        if ($upload_room == '0') {
            $attachInfo                = model('Attach')->getAttachById($data['key']);
            $oldfile                   = str_replace(SITE_PATH, '', UPLOAD_PATH) . '/' . $attachInfo['save_path'] . $attachInfo['save_name'];
            $saveData['video_address'] = str_replace(basename($oldfile), $saveData['videokey'], $oldfile);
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
