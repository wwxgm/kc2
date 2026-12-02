<?php
namespace Library\BaiduAiFace\exception;

use Library\BaiduAiFace\exception\BaseException;

class ConfigException extends BaseException
{
    protected $error_type = '配置未指定或不合法';
}
