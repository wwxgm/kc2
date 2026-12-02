<?php
namespace Job\upload;

use Eduline\queue\Job;
use Job\upload\BaseUpload;
use Library\Upload\UploadCloud as Upload;

class Video extends BaseUpload
{
    /**
     * 执行方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-29
     * @return   [type]                         [description]
     */
    public function fire(Job $obj, $data)
    {
        // 跟文件
        $filePath  = $data['out_file'];
        $extension = $data['ext'];
        // 是否跳过上传
        $skip_upload = false;
        // 文件不存在,删除队列
        if (!file_exists($filePath) && is_file($filePath . '.log')) {
            // 可能为上传成功,但最终处理失败
            $skip_upload = true;
        } elseif (!file_exists($filePath)) {
            // 已经上传完成,且已经处理,此任务重复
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
        if (!$skip_upload) {
            $fileList = [];
            if ($extension == 'm3u8') {
                // 获取文件列表
                $fileList = glob(str_replace('.m3u8', '-*.ts', $filePath));
            }
            // 上传文件
            $fileList['bast_file'] = $filePath;
            // 获取当前视频上传的储存空间
            $video_type = M('zy_video_data')->where(['videokey' => $data['key']])->getField('video_type');
            if (!is_numeric($video_type)) {
                // 超过30次失败 直接删除
                $obj->attempts() > 30 ? $obj->delete() : $obj->release(60);
                return true;
            }
            $upload_room = $this->getUploadRoom($video_type);

            if ($upload_room > 0) {
                // 如果不是本地,则执行上传方法
                $upload = new Upload($upload_room, true);
                // 多文件上传
                $fileList = $upload->putFiles($fileList, $extension);
            }
        } else {
            $fileList = [];
        }
        // 是否全部上传完成
        if ($upload_room > 0 && count($fileList) > 0) {
            // 任务重新发布
            $obj->release(60);
            return false;
        }

        // 更新队列处理结果
        $this->uploadData($data, $filePath, $upload_room);
        // 删除原附件
        model('Attach')->deleteAttach($data['key'], true);
        // 删除转码过程中生成的转码文件
        $dirname  = dirname($filePath);
        $basename = basename($filePath, '.' . $data['ext']);
        // 删除相关附件
        $dels = glob($dirname . DS . $basename . '.*');
        foreach ($dels as $file) {
            // 如果为本地,则保留m3u8文件以及切片文件
            if ($upload_room == 0 && substr(strrchr($file, '.'), 1) == 'm3u8') {
                continue;
            }
            @unlink($file);
        }
        // 删除所有日志
        $logs = glob($dirname . DS . $basename . '.*.log');
        array_walk($logs, function ($del) {
            @unlink($del);
        });

        $obj->delete();
        return true;
    }

    /**
     * 格式化时间
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-30
     * @param    [type]                         $times [description]
     * @return   [type]                                [description]
     */
    public function secToTime($times)
    {
        $result = '00:00:00';
        if ($times > 0) {
            $hour = floor($times / 3600);
            if ($hour < 10) {
                $hour = "0" . $hour;
            }
            $minute = floor(($times - 3600 * $hour) / 60);
            if ($minute < 10) {
                $minute = "0" . $minute;
            }
            $second = floor((($times - 3600 * $hour) - 60 * $minute) % 60);
            if ($second < 10) {
                $second = "0" . $second;
            }
            $result = $hour . ':' . $minute . ':' . $second;
        }
        return $result;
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
        // 时长
        $old_file = str_replace('.m3u8', '.mp4', $filePath);
        if (IS_WIN) {
            ob_start();
            $cmd = "ffmpeg  -i " . $old_file . ' 2>&1';
            passthru($cmd);
            $info = ob_get_contents();
            ob_end_clean();
            if (preg_match("/Duration: (.*?), start: (.*?), bitrate: (\d*) kb\/s/", $info, $match)) {
                $time = [$match[1]]; //播放时间
            }
        } else {
            $cmd = "ffmpeg -i " . $old_file . " 2>&1 | grep 'Duration' | cut -d ' ' -f 4 | sed s/,//";
            exec($cmd, $time);
        }

        $time     = explode(":", $time[0]);
        $time_s   = $time[0] * 3600 + $time[1] * 60 + round($time[2]); //转化为秒
        $duration = $this->secToTime($time_s);
        // 更新状态
        $saveData = [
            'transcoding_status' => 1,
            'videokey'           => basename($filePath),
            'duration'           => $duration,
            'filesize'           => filesize($old_file),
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
