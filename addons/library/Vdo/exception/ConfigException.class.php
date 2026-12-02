<?php
use Library\Vdo\exception\VdoException;

class ConfigException extends VdoException
{
	protected $error_type = '配置未指定或非法';
}
