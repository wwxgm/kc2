<?php
/**
 * 添加任务到队列
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-08-02
 * @param    namespace                      $job   任务处理方法
 * @param    string|array                   $data  队列附带数据
 * @param    integer                        $delay 队列延迟执行时间
 * @param    string                         $queue 队列名称
 * @param    integer                        $level 队列任务优先级
 * @return
 */
function queue($job, $data = '', $delay = 0, $queue = null, $level = 0)
{
    if ($delay > 0) {
        \Eduline\Queue::later($delay, $job, $data, $queue, $level);
    } else {
        \Eduline\Queue::push($job, $data, $queue, $level);
    }
}
