<?php
namespace App\mall\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台商城管理
 * @author wangjun@chuyouyun.com
 * @version chuyouyun1.0
 */
class AdminGoodsCateAction extends AdministratorAction
{

    protected $base_config = array();

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->pageTitle['index'] = '分类';

        parent::_initialize();
    }

    /**
     * 商品分类列表
     */
    public function index()
    {
        $this->pageTab[] = array('title' => '分类', 'tabHash' => 'index', 'url' => U('mall/AdminGoodsCate/index'));
        $treeData = model('CategoryTree')->setTable('goods_category')->getNetworkList(0,0,1);
        $this->displayTree($treeData, 'goods_category', 3);
    }

}