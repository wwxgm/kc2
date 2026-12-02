<?php
namespace Library\BaiduAiFace\exception;

use Library\BaiduAiFace\exception\BaseException;

class ResponseException extends BaseException
{
    protected $error_type = '返回错误信息';
}
