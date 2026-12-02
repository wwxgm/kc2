<?php

namespace Eduline;

/**
 * 第三方服务支持类
 */
class ThirdService
{
    protected $basepath;
    protected $service_path;
    public function __construct()
    {
        $this->basepath = CORE_LIB_PATH . DS . 'Api';
    }

    /**
     * 设置第三方接口目录
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-03-12
     * @param    string  $path 第三方服务存放目录
     */
    public function setPath($path = '')
    {
        $this->service_path = $path;
        return $this;
    }

    /**
     * 导入文件
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-03-12
     * @param    string    $filename    基础类
     * @param    array     $include_arr 支持类[即为同步引入的类],支持使用`.`语法表示目录结构
     * @param    string    $ext         文件后缀名,默认为系统后缀名,或为.php,如果为其他,请指定该参数
     * @return   boolean   是否引入成功
     */
    public function import($filename = '', $include_arr = [], $ext = EXT,$is_class = true)
    {
        $filepath = $this->basepath . DS . $this->service_path . DS . $filename;
        if (is_file($filepath . $ext)) {
            require_cache($filepath . $ext);
        } elseif (is_file($filepath . '.php')) {
            require_cache($filepath . '.php');
            $ext = '.php';
        } else {
            return false;
        }

        if (!empty($include_arr)) {
            foreach ($include_arr as $file) {
                $file     = str_replace(['/', '\\', '.'], DS, $file);
                $filepath = $this->basepath . DS . $this->service_path . DS . $file . $ext;
                require_cache($filepath);
            }
        }
        if ($is_class && class_exists(ucfirst($filename))) {
            return true;
        }elseif($is_class === false){
            return true;
        }
        return false;
    }
}
