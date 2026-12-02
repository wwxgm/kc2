<?php
/*
 * 游客访问的黑/白名单，不需要开放的，可以注释掉
 */
return [
    "access" => [
        'exams/Index/index' => true, //考试
        'exams/Index/paper' => true, //试卷列表
    ],
];
