<?php
namespace Job\office;

use Eduline\Queue;
use Eduline\queue\Job;

class ToPdf
{
    protected $ext = [
        'wp', 'sword', 'excel', 'ppt', 'xls', 'xlsx', 'doc', 'docx', 'pptx', 'txt',
    ];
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

        // 查询是否存在文件
        $progress = 0;
        if (is_file($data['out_file'])) {
            $progress = 100;
        }
        // 如果没有处理
        if ($progress == 0) {
            // 执行命令,添加进度报告
            $log_file = $data['out_file'] . '.log';
            $fpos     = $data['fpos'] . ' -progress ' . $log_file;
            if (IS_WIN) {
                pclose(popen('start /wait /B ' . $fpos, 'r'));
            } else {
                $cmd = 'PATH=$PATH unoconv -l -f pdf ' . $data['file'] . '> /dev/null';
                exec($cmd);
            }
            // 查询是否处理完成
            if (is_file($data['out_file'])) {
                $progress = 100;
            }
        }

        if ($progress >= 100) {
            // 删除本次任务
            $obj->delete();
            // 加入上传队列
            Queue::push('Job\upload\Office', $data, 'upload');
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
