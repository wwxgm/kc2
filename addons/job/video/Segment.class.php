<?php
namespace Job\video;

use Eduline\Queue;
use Eduline\queue\Job;
use Job\video\Progress;

class Segment
{
    public function fire(Job $obj, $data)
    {
        if (!is_file($data['file'])) {
            // 删除本次任务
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
        // 查询进度,防止重复执行
        $progress = Progress::getProgress($data['file'], $data['out_file']);
        // 如果没有处理
        if ($progress == 0) {
            // 执行命令,添加进度报告
            $log_file = $data['out_file'] . '.log';
            $fpos     = $data['fpos'] . ' -progress ' . $log_file;
            if (IS_WIN) {
                pclose(popen('start /wait /B ' . $fpos, 'r'));
            } else {
                $cmd = 'PATH=$PATH ' . $fpos . ' >/dev/null >/dev/null 2>/var/log/ffmpeg.log';
                exec($cmd);
            }

            // 获取最新处理进度
            $progress = Progress::getProgress($data['file'], $data['out_file']);
        }

        // 尝试重新获取
        if ($progress < 100) {
            $progress = Progress::getWaitProgress($data['file'], $data['out_file']);
        }
        if ($progress >= 100) {
            // 删除本次任务
            $obj->delete();
            // 这是切片的最后异步,如果处理完成,则需要更改状态为0,并加入上传队列
            Queue::push('Job\upload\Video', $data, 'upload');
            return true;
        } elseif ($obj->attempts() > 10) {
            // 当前任务失败次数超过10次,判定为任务失败
            $obj->delete();
            // 查询是否存在
            if (M('zy_video_data')->where(['videokey' => $data['key']])->count() < 1) {
                // 存储数据
                $transcoding_data = [
                    'transcoding_file_key' => $data['key'],
                    'transcoding_info'     => json_encode([
                        'transcoding_status' => 0,
                    ]),
                ];
                $status = M('transcoding')->add($transcoding_data);
            } else {
                $status = M('zy_video_data')->where(['videokey' => $data['key']])->save(['transcoding_status' => 0]);
            }
        } else {
            // 重新发布
            $obj->release();
        }
    }
}
