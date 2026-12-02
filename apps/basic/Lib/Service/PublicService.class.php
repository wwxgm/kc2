<?php
namespace App\basic\Lib\Service;

use Eduline\Service;

/**
 * api接口-系统公用
 */
class PublicService extends Service
{

    /**
     * 初始化检测方法
     * @Author   Martinsun<in_link@yeah.net>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    protected function _initialize()
    {

    }

    /**
     * 获取关于我们HTML信息
     *
     * @author Medz Seven <in_link@yeah.net>
     **/
    public function showAbout()
    {
        ob_end_clean();
        ob_start();
        header('Content-Type:text/html;charset=utf-8');
        echo '<!DOCTYPE html>',
        '<html lang="zh">',
        '<head><title>关于我们</title></head>',
        '<body>',
        json_decode(json_encode(model('Xdata')->get('admin_Config:about')), false)->about,
        '</body>',
        '</html>';
        ob_end_flush();
        exit;
    }

    /**
     * 获取单页
     *
     **/
    public function single()
    {
        $key  = t($this->data['key']);
        $map['key']    = $key;
        $map['is_del'] = 0;
        $res = M('single')->where($map)->find();
        if($res ) {
            ob_end_clean();
            ob_start();
            header('Content-Type:text/html;charset=utf-8');
            echo '<!DOCTYPE html>',
                 '<html lang="zh">',
                    '<head><title>'.$res['title'].'</title></head>',
                    '<body>',
                    '<h2 style="text-align: center;">'.$res['title'].'</h2>',
                    '<div style="white-space: normal; padding:15px;">',
                    $res['text'],
                    '</div>',
                    '</body>',
                 '</html>';
            ob_end_flush(); 
        }
		exit;
    }

}
