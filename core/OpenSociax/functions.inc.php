<?php
/**
 * 优化的require_once
 * @param string $filename 文件地址
 * @return boolean
 */
function require_cache($filename)
{

    static $_importFiles = array();
    if (!isset($_importFiles[$filename])) {
        if (file_exists_case($filename)) {
            require_once $filename;
            $_importFiles[$filename] = true;
        } else {
            $_importFiles[$filename] = false;
        }
    }
    return $_importFiles[$filename];
}

/**
 * 区分大小写的文件存在判断
 * @param string $filename 文件明
 * @return bool
 */
function file_exists_case($filename)
{
    if (is_file($filename)) {
        if (IS_WIN) {
            if (basename(realpath($filename)) != basename($filename)) {
                return false;
            }

        }
        return true;
    }
    return false;
}

// // 定义优先按照顺序加载的文件
// $start_files = [
//     'functions/system.php',
// ];

// // 拼接完整的目录
// $start_files    = array_map(function ($file) {
//     return __DIR__ . '/Helpers/' . $file;
// }, $start_files);

// 获取所有函数文件
$function_files = glob(__DIR__ . '/Helpers/functions/*.php');

// 去重
// $function_files = array_unique(array_merge($start_files, $function_files));

// 加载函数文件
foreach ($function_files as $functions_file) {
    require_cache($functions_file);
}

function config($name){
    return C($name);
}
