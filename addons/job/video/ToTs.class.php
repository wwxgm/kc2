<?php
namespace Job\video;

use Eduline\Queue;
use Eduline\queue\Job;
use Job\video\Progress;
use Library\Mcrypt\McryptECB;

class ToTs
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
            // 下一步进行切片
            $new_outfile = str_replace('.ts', '', $data['out_file']);
            $fpos        = 'ffmpeg -y -i ' . $data['out_file'];
            $options     = $this->getConfigFpos($data, $fpos);
            if ($options['hls_enc']) {
                // 开启了加密
                $fpos = $options['fpos'] . ' -vsync 0 -max_muxing_queue_size 9999 -hls_time 10 -hls_list_size 0 -hls_enc 1 -hls_segment_filename "' . $new_outfile . '-%03d.ts" ' . $new_outfile . '.m3u8';
            } else {
                // 未开启加密
                // $fpos = $options['fpos'] . ' -f segment -segment_list ' . $new_outfile . '.m3u8 -segment_time 10 ' . $new_outfile . '-%03d.ts';
                $fpos = $options['fpos'] . ' -vsync 0 -max_muxing_queue_size 9999 -hls_time 10 -hls_list_size 0 -hls_enc 0 -hls_segment_filename "' . $new_outfile . '-%03d.ts" ' . $new_outfile . '.m3u8';
            }
            $fpos = str_replace('\\', '/', $fpos);
            // 加入队列,切片,任务优先级调高一级
            $_data = array_merge($data, ['file' => $data['out_file'], 'out_file' => $new_outfile . '.m3u8', 'ext' => 'm3u8', 'fpos' => $fpos]);
            Queue::push('Job\video\Segment', $_data, 'video', 2);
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

    /**
     * 获取处理命令附加参数
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-08-18
     * @param    [type]                         $fpos [description]
     * @return   [type]                               [description]
     */
    protected function getConfigFpos($data, $fpos)
    {
        $config = model('Xdata')->get('classroom_AdminConfig:basic');
        // 是否设置了水印
        if ($config['water_open'] == 1 && $config['water_image']) {
            // 图片是否存在
            $water      = model('Attach')->getAttachById($config['water_image']);
            $water_file = UPLOAD_PATH . DS . $water['save_path'] . $water['save_name'];
            if (is_file($water_file)) {
                // 水印位置
                $water_postion = $config['water_postion'] ?: 'NorthWest';
                // 替换位置参数
                switch ($water_postion) {
                    case 'SouthWest':
                        // 左下角
                        $water_postion = 'x=10:y=main_h-overlay_h';
                        break;
                    case 'NorthEast':
                        // 右上角
                        $water_postion = 'x=main_w-overlay_w:y=10';
                        break;
                    case 'SouthEast':
                        // 右下角
                        $water_postion = 'x=main_w-overlay_w:y=main_h-overlay_h';
                        break;
                    case 'NorthWest':
                    default:
                        //左上角
                        $water_postion = 'x=10:y=10';
                        break;
                }
                // 水印图片缩放比例 宽:高
                // $water_size                          = '100:40';
                // @list($width, $height, $type, $attr) = getimagesize($water_file);
                // $water_size                          = (intval($width) && intval($height)) ? $width . ':' . $height : $water_size;
                // 水印是否为gif图片
                if (($water['type'] == 'image/gif')) {
                    // 如果为gif图片,此处需要添加附加处理命令
                    $fpos .= '-ignore_loop 0 -i ' . $water_file;
                    // 含义:使用filter_complex参数使动态水印图片附着在原视频上,且动态图片一直循环
                    // $fpos .= ' -filter_complex "[1:v]scale=' . $water_size . '[water];[0:v][water]overlay=shortest=1:' . $water_postion . '"';
                    $fpos .= ' -filter_complex "[0:v][1:v]overlay=shortest=1:' . $water_postion . '"';
                } else {
                    // 含义:使用filter_complex参数使静态图片附着在原视频上
                    // $fpos .= ' -i ' . $water_file . ' -filter_complex "[1:v]scale=' . $water_size . '[water];[0:v][water]overlay=' . $water_postion . '"';
                    $fpos .= ' -i ' . $water_file . ' -filter_complex "[0:v][1:v]overlay=' . $water_postion . '"';
                }
            }
        }

        // 是否启用了分辨率转换
        if ($config['is_transcoding']) {
            $size = $config['transcoding_rate'] ?: '';
            $size && $fpos .= ' -s ' . $size;
        }

        // 是否启用了加密
        $hls_enc = 0;
        if ($config['hls_enc']) {
            $hls_enc = 1;
            $fpos    = $fpos . ' ' . $this->getHlsFpos($data);
        }
        return ['hls_enc' => $hls_enc, 'fpos' => $fpos];
    }

    /**
     * 返回hls参数
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-08-21
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    protected function getHlsFpos($data)
    {
        $filename = basename($data['out_file'], '.ts');
        $time     = time();
        $hls_key  = substr(md5($filename . ':' . $time), 0, 16);
        $token    = McryptECB::encrypt($filename . ':' . $time);
        $iv       = md5($time);
        $_fpos    = ' -hls_enc_key "' . $hls_key . '" -hls_enc_iv "' . $iv . '" -hls_enc_key_url "' . $data['website'] . '/getVideoKey/' . $token . '"';

        return $_fpos;
    }
}
