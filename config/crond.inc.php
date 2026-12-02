<?php
/**
 * 定义计划任务
 * Martinsun<syh@sunyonghong.com>
 */
return [
    // 计划任务时间解析配置
    'crond_time' => [
        '*', /*每分钟*/
        '*:i', /*每小时 某分*/
        'H:i', /*每天 某时:某分*/
        '@-w H:i', /*每周-某天 某时:某分  0=周日*/
        '*-d H:i', /*每月-某天 某时:某分*/
        'm-d H:i', /*某月-某日 某时-某分*/
        'Y-m-d H:i', /*某年-某月-某日 某时-某分*/
    ],
    // 计划任务配置
    'crond'      => [
        // 每分钟执行的计划任务
        '*'     => [
            // 添加发送邮件/短信/平台的队列任务
            'Job\notify\Check',
            // 每分钟检测消息通知队列,如果不存在,每隔1秒检测一次,超过3秒未加入任务,则退出
            'cmd::queue:listen --queue=notify --sleep=1 --tries=0 --timeout=null --sleeptime=3',
            // 每分钟检测消息通知队列,如果不存在,每隔10秒检测一次,超过3秒未加入任务,则退出
            'cmd::queue:listen --queue=sys_notify --sleep=10 --tries=0 --timeout=null --sleeptime=3',
            // 监听是否有默认的队列任务
            // 'cmd::queue:work --queue=default --sleep=3 --tries=0',
        ],
        // 每小时执行
        '*:00'  => [
            'Job\order\Invalid',    // 处理订单失效任务
            'Job\assemble\Check',   // 处理拼团失败退款任务
        ],
    ],

];
