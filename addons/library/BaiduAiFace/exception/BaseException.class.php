<?php
namespace Library\BaiduAiFace\exception;

class BaseException extends \Exception
{
    protected $error_type = '系统出错';
    public function getError()
    {
        return "错误类型:" . $this->error_type . ' 错误信息:' . $this->getMessage();
    }
}
