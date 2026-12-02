<?php
/*
 * 游客访问的黑/白名单，不需要开放的，可以注释掉
 */
return [
    "access" => [
        'basic/Thirdparty/*' => true, // 处理第三方回调业务
        'basic/Qiniu/*'      => true, // 处理七牛业务
        'basic/Passport/*'   => true, // 登录
        'basic/Public/*'     => true, // 公共
        'basic/Qrcode/*'     => true, // 二维码
        'basic/Single/*'     => true, // 单页
        'basic/Register/*'   => true,
    ],
];
