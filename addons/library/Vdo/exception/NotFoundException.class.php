<?php
use Library\Vdo\exception\VdoException;

class NotFoundException extends VdoException
{
	protected $error_type = '不存在';
}
