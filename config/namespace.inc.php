<?php
return [
    // 自动加载命名空间 格式: 根命名 => 对应的路径目录
    'AUTOLOAD_NAMESPACE' => [
        'App'     => APPS_PATH,
        'Library' => ADDON_PATH . DS . 'library',
        'Model'   => ADDON_PATH . DS . 'model',
        'Plugin'  => ADDON_PATH . DS . 'plugin',
        'Widget'  => ADDON_PATH . DS . 'widget',
        'Job'     => ADDON_PATH . DS . 'job',
		'Console' => ADDON_PATH . DS .'console',
    ],
];
