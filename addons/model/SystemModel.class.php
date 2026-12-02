<?php
namespace Model;

use Eduline\Model;

/**
 * 系统模型 - 业务逻辑模型
 * @author liuxiaoqing <liuxiaoqing@zhishisoft.com>
 * @version TS3.0
 */
class SystemModel extends Model
	{

		/**
		 * 获取相关站点数据
		 * @return array 相关站点数据
		 */
		private function _getSiteData()
		{
			$result['site']          = SITE_URL;
			$result['version']       = '3.0';
			$result['output_format'] = '';

			return $result;
		}
	}