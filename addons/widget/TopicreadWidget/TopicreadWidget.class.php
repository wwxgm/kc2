<?php
namespace Widget\TopicreadWidget;

use Eduline\Widget;

class TopicreadWidget extends Widget {
	
	
	public function render($data) {
		
		$template = 'read.html';
		$var = D('Topics','news')->getTjlist($data['limit'], $data['mhm_id']);
		//渲染模版
        $content = $this->renderFile(dirname(__FILE__)."/".$template,$var);
        unset($var,$data);
        //输出数据
        return $content;
	}
	
	
	
	
}