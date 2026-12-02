<?php
namespace App\basic\Lib\Action;

use App\classroom\Lib\Action\CommonAction;

/**
 * 单页
 */
class SingleAction extends CommonAction {

    /**
    * 初始化，配置内容标题
    * @return void
    */
    public function _initialize() {
        parent::_initialize();
    }

    /**
     * 首页
     * @return void
     */
    public function info() {
        $id  = t($_GET['id']);
        $map['is_del'] = 0;
        if( is_numeric( $id )) {
            $map['id'] = $id;
        } else {
            $map['key'] = $id;  
        }
        $res = M('single')->where($map)->find();

        if( !$res ) {
            unset( $map['id'] );
            $map['key'] = $id;
            $res = M('single')->where($map)->find();
        }
    	
    	$this->assign('data' , $res);
        $this->display();
    }

    /**
     * 独立的单页
     */
    public function indie(){
        $this->display();
    }

}