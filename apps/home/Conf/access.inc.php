<?php
/*
 * 游客访问的黑/白名单，不需要开放的，可以注释掉
 */
return [
    "access" => [
        'home/UserShow/*'               => true,
        'home/Repwd/*'                  => true,
        'home/Home/getBuyVideosList'    => true,
        'home/Home/getBuyLivesList'     => true,
        'home/User/showQrCode'     		=> true,
    ],
];
