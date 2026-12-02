<?php
/*
 * 游客访问的黑/白名单，不需要开放的，可以注释掉
 */
return [
    "access" => [
        'course/PayVideo/*'  => true,
        'course/Album/*'     => true,
        'course/Video/*'     => true,
        'course/LineClass/*' => true,
        'course/Classes/*'   => true,
    ],
];
