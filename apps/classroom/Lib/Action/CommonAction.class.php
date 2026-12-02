<?php
namespace App\classroom\Lib\Action;

use Eduline\Action;

/**
 * Eduline前台公共控制器
 * @author   Martinsun<syh@sunyonghong.com>
 * @version Eduline4.0
 */
class CommonAction extends Action
{
    public $school_id = 0;
    /**
     * 初始化
     * @return void
     */
    public function _initialize()
    {
        $this->twcont    = D('ZyQuestion', 'course')->where(array('uid' => $this->mid))->count(); //加载提问数量
        $this->videocont = D('ZyOrderCourse', 'course')->where(array('uid' => $this->mid, 'is_del' => 0))->count(); //加载我的课程总数
        $this->commcont  = M("ZyWendaComment")->where(array('uid' => $this->mid, 'is_del' => 0))->count(); //加载我的评论
        $this->wdcont    = M('ZyWenda')->where(array('uid' => $this->mid, 'is_del' => 0))->count(); //加载我的问答数量
        $this->note      = M('ZyNote')->where(array('uid' => $this->mid))->count();
        if ($this->open_school && is_school($this->mid)) {
            //储存机构ID
            !$_SESSION['school_id'] && $_SESSION['school_id'] = D('School', 'school')->where(['uid' => $this->mid])->getField('id');
            $this->school_id                                  = $_SESSION['school_id'];
        }
    }
}
