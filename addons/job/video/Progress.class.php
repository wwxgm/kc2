<?php
namespace Job\video;

class Progress
{
    /**
     * 计算转码进度
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-29
     * @param    [type]                         $old_file [description]
     * @param    [type]                         $new_file [description]
     * @return   [type]                                   [description]
     */
    public static function getProgress($old_file, $new_file)
    {
        // 进度报告地址
        $log_file = $new_file.'.log';
        if(is_file($log_file)){
            $log = file_get_contents($log_file);
            // 从报告中检测是否存在处理完成字段
            if(preg_match('/progress=end/',$log)){
                return 100;
            }
            // 从进度报告中获取已经处理的时间
            preg_match_all('/out_time=(\d{2}:\d{2}:\d{2})/',$log,$match);
            if($match[1]){
                $haddleTime = [end($match[1])];
            }
            
        }else{
            // 从命令中获取
            if (IS_WIN) {
                ob_start();
                $cmd = "ffmpeg  -i " . $new_file . ' 2>&1';
                passthru($cmd);
                $info2 = ob_get_contents();
                ob_end_clean();
                if (preg_match("/Duration: (.*?), start: (.*?), bitrate: (\d*) kb\/s/", $info2, $match)) {
                    $haddleTime = [$match[1]]; //播放时间
                }
            } else {
                $cmd2 = 'PATH=$PATH' . " ffmpeg -i " . $new_file . " 2>&1 | grep 'Duration' | cut -d ' ' -f 4 | sed s/,//";
                exec($cmd2, $haddleTime);
            }
        }

        // 从命令中获取原视频长度
        if (IS_WIN) {
            ob_start();
            $cmd = "ffmpeg  -i " . $old_file . ' 2>&1';
            passthru($cmd);
            $info1 = ob_get_contents();
            ob_end_clean();
            if (preg_match("/Duration: (.*?), start: (.*?), bitrate: (\d*) kb\/s/", $info1, $match)) {
                $totalTime = [$match[1]]; //播放时间
            }
        } else {
            $cmd = 'PATH=$PATH' . " ffmpeg -i " . $old_file . " 2>&1 | grep 'Duration' | cut -d ' ' -f 4 | sed s/,//";
            exec($cmd, $totalTime);
        }
        
        $totalTime   = explode(":", $totalTime[0]);
        $totalTime_ss = $totalTime[0] * 3600 + $totalTime[1] * 60 + round($totalTime[2]); //转化为秒
        $haddleTime   = explode(":", $haddleTime[0]);
        $haddleTime_ss = $haddleTime[0] * 3600 + $haddleTime[1] * 60 + round($haddleTime[2]); //转化为秒
        if ($totalTime_ss == 0 || $haddleTime_ss == 0) {
            $progress = 0;
        }else{
            $progress = ($haddleTime_ss / $totalTime_ss) * 100;
        }
		
		// 允许存在写入时间误差趋于1.
        return $progress >= 99 ? 100 : $progress;
    }

    /**
     * 等待获取文件进度
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-08-03
     * @param    [type]                         $old_file [description]
     * @param    [type]                         $new_file [description]
     * @return   [type]                                   [description]
     */
    public static function getWaitProgress($old_file, $new_file)
    {
        // 最大执行5次
        $maxCount      = 5;
        $runCount      = 0;
        $last_progress = 0;
        while ($runCount <= $maxCount) {
            // 每隔6秒获取一次
            sleep(6);
            $progress = self::getProgress($old_file, $new_file);
            // 没有处理进度
            if (!$progress || $progress == $last_progress) {
                $runCount++;
            } elseif ($progress >= 100) {
                break;
            } else {
                $runCount = 0;
                $last_progress == $progress;
            }
        }

        return $progress;
    }
}
