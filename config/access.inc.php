<?php
/*
 * 游客访问的黑/白名单，不需要开放的，可以注释掉
 * 应用的游客配置，转移到apps/app_name/Conf/access.inc.php下
 * 此处只配置不能后台修改的项目
 */
return [
    "access" => [
        'page/Index/index' => true, // 自定义页面
        'basic/Widget/*'   => true,
    ],
    'validate' => [
    	'widget/Upload/save',
    	'home/User/doAddVideo',
    	'home/User/doAddLive',
    	'home/User/doteacherDeatil',
        'home/User/doAddTeacherCourse',
    ]
];
