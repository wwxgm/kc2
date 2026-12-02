<?php
use Library\Vdo\exception\VdoException;

class ArgumentException extends VdoException
{
	protected $error_type = '参数未指定或非法';
}
