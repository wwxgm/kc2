<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台应用管理
 *
 * @author jason
 */
class AppsAction extends AdministratorAction
	{
		public $pageTitle = array(
			'index'         => '已安装应用列表',
			'install'       => '待安装应用列表',
			'onLineApp'     => '在线应用',
			'setPermNode'   => '权限节点设置',
		);

		private $appStatus       = array('0' => '关闭', '1' => '开启');    //应用状态
		private $host_type_alias = array(0 => '本地应用', 1 => '远程应用');    //托管状态
		private $RemoteAppURL    = '';

		public function _initialize()
		{
			$this->pageTitle['index']         = "已安装应用列表";
			$this->pageTitle['install']       = "未安装应用列表";
			$this->pageTitle['setPermNode']   = "权限节点配置";
			$this->appStatus[0]               = "关闭";
			$this->appStatus[1]               = "开启";
			$this->host_type_alias[0]         = "本地应用";
			$this->host_type_alias[1]         = "远程应用";
			$this->RemoteAppURL               = C('TS_UPDATE_SITE');
			parent::_initialize();
		}

		//已安装的应用
		public function index()
		{
			$this->pageTab[] = array('title' => '已安装应用', 'tabHash' => 'index', 'url' => U('admin/Apps/index'));
			//列表key值 DOACTION表示操作
			$this->pageKeyList = array('app_id', 'app_name', 'app_alias', 'status', 'DOACTION');

			$listData = model('App')->findPage(20);

			$inNav = $this->navList;


			foreach ($listData['data'] as &$v) {

				// $v['icon_url'] = empty($v['icon_url']) ? '<img src="'.APPS_URL.'/'.$v['app_name'].'/Appinfo/icon_app.png" >' : "<img src='{$v['icon_url']}'>";
				$v['icon_url'] = '<img src="' . APPS_URL . '/' . $v['app_name'] . '/Appinfo/icon_app.png" >';
				!empty($v['author_homepage_url']) && $v['author_name'] = "<a href='{$v['author_homepage_url']}'>{$v['author_name']}</a>";
				$v['DOACTION'] = "<a href='" . U('admin/Apps/preinstall', array('app_name' => $v['app_name'])) . "'>编辑</a>&nbsp;&nbsp;";
				$v['DOACTION'] .= $v['status'] == 0
					? "<a href='javascript:admin.setAppStatus({$v['app_id']},1)'>开启</a>&nbsp;&nbsp;"
					: "<a href='javascript:admin.setAppStatus({$v['app_id']},0)'>关闭</a>&nbsp;&nbsp;";
				$v['DOACTION'] .= "<a href='" . U('admin/Apps/uninstall', array('app_id' => $v['app_id'])) . "'>卸载</a>";
				$v['status'] = $this->appStatus[$v['status']];    //语义化

			}

			$this->pageButton[] = array('title' => "开启", 'onclick' => "admin.setAppStatus('', 1)");
			$this->pageButton[] = array('title' => "关闭", 'onclick' => "admin.setAppStatus('', 0)");

			$this->_listpk = 'app_id';
			$this->displayList($listData);
		}

		//待安装的应用
		public function install()
		{
			$this->pageTab[]   = array('title' => '未安装应用', 'tabHash' => 'install', 'url' => U('admin/Apps/install'));
			$this->pageKeyList = array('app_name', 'app_alias', 'description', 'host_type_alias', 'company_name', 'DOACTION');

			$listData['data'] = model('App')->getUninstallList();

			foreach ($listData['data'] as &$v) {
				$v['host_type_alias'] = $this->host_type_alias[$v['host_type']];
				!empty($v['author_homepage_url']) && $v['author_name'] = "<a href='{$v['author_homepage_url']}'>{$v['author_name']}</a>";
				$v['icon_url'] = empty($v['icon_url']) ? '<img src="' . APPS_URL . '/' . $v['app_name'] . '/Appinfo/icon_app.png" >' : "<img src='{$v['icon_url']}'>";
				$v['DOACTION'] = "<a href='" . U('admin/Apps/preinstall', array('app_name' => $v['app_name'], 'install' => 1)) . "'>安装</a>";
			}
			$this->allSelected = false;
			$this->displayList($listData);
		}

		//安装 编辑 应用
		public function preinstall($app_name = '', $install = '')
		{
			if (empty($app_name)) {
				$app_name = t($_GET['app_name']);
			}
			if (empty($install)) {
				$install = t($_GET['install']);
			}
			if (empty($app_name))
				$this->error("请先选择要安装的应用");

			$this->pageKeyList = array('app_id', 'app_name', 'app_alias', 'app_entry', 'description', 'status', 'host_type', 'icon_url', 'large_icon_url',
				'admin_entry', 'statistics_entry', 'company_name', 'display_order', 'version', 'api_key', 'secure_key', 'add_front_top', 'add_front_applist',
			);

			if (!empty($install)) {
				$this->submitAlias = "安装";
				$info              = model('App')->__getAppInfo($app_name);
				$this->assign('pageTitle', "安装");
				!empty($info['admin_entry']) && $this->pageKeyList[] = 'add_tonav';
			} else {
				$map['app_name'] = $app_name;
				$info            = model('App')->where($map)->find();
				$this->assign('pageTitle', "编辑应用");
			}

			$this->savePostUrl              = U('admin/Apps/saveApp');
			$this->opt['status']            = $this->appStatus;
			$this->opt['host_type']         = $this->host_type_alias;
			$this->opt['add_tonav']         = array(0 => "否", 1 => "是");
			$this->opt['add_front_top']     = array(0 => "否", 1 => "是");
			$this->opt['add_front_applist'] = array(0 => "否", 1 => "是");
			$this->notEmpty                 = array('app_name', 'app_alias', 'app_entry');
			$this->onsubmit                 = 'admin.checkAppInfo(this)';
			$this->displayConfig($info);
		}

		//安装保存应用
		public function saveApp()
		{
			//app_id 为空为安装 ，否则为修改
			if (empty($_POST['app_name']) || empty($_POST['app_alias']) || empty($_POST['app_entry'])) {
				$this->error("安装失败，必填项不能为空");
			}


			$status = model('App')->saveApp($_POST);

			if ($status === true) {
				$log['app_name'] = $_POST['app_name'];
				if (!empty($_POST['app_id'])) {
					$log['app_id'] = $_POST['app_id'];
				}
				$log['app_alias'] = $_POST['app_alias'];
				$log['k']         = "保存修改编辑后台应用配置";
				LogRecord('admin_extends', 'appManage', $log, true);

				if (!empty($_POST['admin_entry']) && $_POST['add_tonav'] == 1) {
					$this->navList[$_POST['app_name']] = $_POST['admin_entry'];
					model('Xdata')->put('admin_nav:top', $this->navList);
				}
				if ($_POST['app_name'] == 'tipoff') model('UserGroup')->cleanCache();
				$this->assign('jumpUrl', !empty($_POST['app_id']) ? U('admin/Apps/index') : U('admin/Apps/install'));
				$this->success();
			} else {
				$this->error($status);
			}
		}

		//卸载应用
		public function uninstall()
		{
			$app_id = intval($_GET['app_id']);
			if (empty($app_id)) {
				$this->error("ID不能为空");
			}
			$appInfo = model('App')->getAppById($app_id);
			$status  = model('App')->uninstall($app_id);
			if ($status === true) {
				unset($this->navList[$appInfo['app_name']]);
				model('Xdata')->put('admin_nav:top', $this->navList);
				LogRecord('admin_extends', 'appUninstall', array('app_id' => $app_id, 'k1' => "卸载"), true);
				$this->success();
			} else {
				$this->error($status);
			}
		}

		/**
		 * 递归形成权限节点树形结构
		 * @param integer $pid 父菜单ID
		 * @param integer $level 等级
		 * @return array 树形结构
		 */
		private function _PermNodeMakeTree($pid = 0, $level = 0)
		{
			$result = M('permission_node')->where('pid=' . $pid)->order('id ASC')->findAll();
			$list   = [];
			if ($result) {
				foreach ($result as $key => $value) {
					$id               = $value['id'];
					$list[$id]['id']  = $value['id'];
					$list[$id]['pid'] = $value['pid'];
					if ($value['is_autocephaly'] == 1) {
						$list[$id]['is_autocephaly'] = 1;
					}
					$list[$id]['appname'] = $value['appname'];
					$list[$id]['title']   = $value['rulename'];
					$list[$id]['rule']    = $value['rule'];
					$list[$id]['note']    = $value['note'];
					$list[$id]['level']   = $level;
					$child                = $this->_PermNodeMakeTree($value['id'], $level + 1) ?: [];
					$child && $list[$id]['child'] = $child;
				}
			}

			return $list;
		}

		//权限节点设置
		public function setPermNode()
		{
			$tree = $this->_PermNodeMakeTree();
			$this->assign('tree', $tree);
			$this->assign('level', 0);
			$this->assign('extra', '');
			$this->assign('limit', 10);
			$this->display('admin_perm_node');
		}

		/**
		 * 添加权限菜单窗口API
		 * @return void
		 */
		public function addPermTreeCategory()
		{
			$pid   = intval($_GET['id']);
			$limit = intval($_GET['limit']);
			$this->assign('pid', $pid);
			$this->assign('limit', $limit);
			$this->display('categoryBox');
		}

		/**
		 * 编辑权限菜单窗口API
		 * @return void
		 */
		public function upPermTreeCategory()
		{
			$id    = intval($_GET['id']);
			$limit = intval($_GET['limit']);

			$category = M('permission_node')->where(['id' => $id])->find();

			$this->assign('pid', $id);
			$this->assign('limit', $limit);
			$this->assign('category', $category);
			$this->display('categoryBox');
		}

		/**
		 * 编辑权限菜单
		 */
		public function savePermNode(){
			if($_POST){
				$data['rulename']       = t($_POST['rulename']);
				$data['appname']        = t($_POST['appname']);
				$data['rule']           = t($_POST['rule']);
				$data['note']	        = t($_POST['note']);
				$data['is_autocephaly'] = t($_POST['is_autocephaly']);

				if(!$data['appname'] || !$data['rulename'] || !$data['rule']  ){
					$this->mzError('应用名称、菜单名称、权限规则不能有空值');
				}

				if($_POST['id']){
					$map['id']      = intval($_POST['id']);
					$act            ='editPermNode';
					$info           = "编辑";

					$res = D('permission_node')->where($map)->save($data);
				}else{
					$act            = 'addPermNode';
					$info           = "添加";
					$data['pid']    = t($_POST['pid']);

					$res = D('permission_node')->add($data);
				}

				if($res !== false){
					$d['log'] = var_export([$data],true);
					$d['k']   = $info."权限节点";
					LogRecord('admin_extends',$act,$d,true);
					$this->mzSuccess("{$info}成功");
				}else{
					$this->mzError("{$info}失败");
				}
			}
		}

		/**
		 * 删除权限菜单
		 */
		public function delPermNode(){
			$map['id'] = intval($_POST['id']);

			$data = D('permission_node')->where($map)->findAll();

			$res = D('permission_node')->where($map)->delete();
			if($res){
				$d['log'] = var_export($data,true);
				$d['k']   = "删除权限节点";
				LogRecord('admin_extends','delPermNode',$d,true);
				$this->mzSuccess("删除成功");
			}else{
				$this->mzError("删除失败");
			}

		}

		//动态节点设置
		public function setAppStatus(){
			$app_id = $_POST['app_id'];
			$map['app_id'] = is_array($app_id) ? array('in',$app_id):intval($app_id);
			$data['status'] = intval($_POST['status']);
			if($data = D('App')->where($map)->save($data)){

				// 设置缓存
				$appname = D('App')->where($map)->getField('app_name');
				model ( 'Cache' )->set ( 'Appinfo_' . $appname, null );
				model('App')->cleanCache();
				$return['status'] = 1;
				$return['data']   = '设置成功！';
				echo json_encode($return);exit();
			}else{
				$return['status'] = 0;
				$return['data']   = '设置失败！';
				echo json_encode($return);exit();
			}
		}

	}