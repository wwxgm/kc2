<?php
namespace App\classroom\Lib\Action;

use App\classroom\Lib\Action\CommonAction;

class MessageBoardAction extends CommonAction
{

    /**
     * 留言板
     * @return void
     */
    public function index()
    {
        $prefix = C('DB_PREFIX');
        $data = M('message_board')->where(['is_open'=>1])->order('ctime DESC')->findPage(20);
        foreach ($data['data'] as $key => &$d) {
            $d['uname']  = M('user')->where(['uid'=>$d['uid']])->getField('uname');
            $d['avatar'] = model('Avatar')->init($d['uid'])->getUserAvatar();
            $d['ctime']  = date('Y-m-d H:i:s', $d['ctime']);
            $d['floor']  = $data['count'] - $key;
        }
        unset($d);
        $this->assign('data',$data);
        $this->display();
    }
    /**
     * 
     * @return void
     */
    public function doBoard()
    {
        $return = array('data'=>'留言成功','status'=>1);

        if(trim(t($_POST['content'])) == ''){
            $return['data'] = '内容不可为空';
            $return['status'] = 0;
            echo json_encode($return);exit();
        }
        $data['uid']     = $this->mid;
        $data['content'] = $_POST['content'];
        $is_exist        = M('message_board')->where($data)->getField('id');
        $data['phone']   = $_POST['phone'];
        $data['email']   = $_POST['email'];
        //
        $is_add          = M('message_board')->where($data)->find();
        //
        $data['is_open'] = $_POST['is_open'];
        $data['ctime']   = time();

        if($is_add){
            $return['data'] = '你已提交该留言，请勿重复提交';
            $return['status'] = 0;
            echo json_encode($return);exit();
        }else if($is_exist && !$is_add){
            $res = M('message_board')->where(['id'=>$is_exist])->save($data);
        }else{
            $res = M('message_board')->add($data);
        }
        
        if ($res) {
            echo json_encode($return);exit();
        }else {
            $return['status'] = 0;
            $return['data']   = "留言失败";
            echo json_encode($return);exit();
        }

    }
}