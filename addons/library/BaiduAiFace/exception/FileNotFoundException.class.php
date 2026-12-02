<?php
namespace Library\BaiduAiFace\exception;

use Library\BaiduAiFace\exception\BaseException;

class FileNotFoundException extends BaseException
{
    protected $error_type = '附件不存在';
}
