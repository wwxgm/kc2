<?php
/*
 * 游客访问的黑/白名单，不需要开放的，可以注释掉
 */
return [
    "access" => [
        'classroom/Index/*'       => true,
        'classroom/Library/*'     => true,
        'classroom/Pay/*'         => true,
        'classroom/CardReceipt/*' => true,
        'classroom/Note/*'        => true,
        'classroom/Public/*'      => true,
        'classroom/Question/*'    => true,
        'classroom/Index/*'       => true,
        'classroom/Serial/*'      => true,
        'classroom/Search/*'      => true,
        'classroom/Review/*'      => true,
        'classroom/Xunsearch/*'   => true,
        'classroom/Sphinx/*'      => true,
        'classroom/Limit/*'       => true,
        'classroom/Teacher/*'     => true,
        'classroom/Vip/index'     => true, //会员课程
    ],
];
