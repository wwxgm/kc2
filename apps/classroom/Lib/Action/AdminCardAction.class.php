<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 银行卡号信息管理配置
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminCardAction extends AdministratorAction
{

    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
    }

    /**
     * 银行卡号列表管理
     * @return void
     */
    public function index()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('classroom/AdminCard/index'));
        // 页面具有的字段，可以移动到配置文件中！！！
        $this->pageKeyList = array('id', 'uid', 'accountmaster', 'accounttype', 'account', 'location', 'bankofdeposit', 'tel_num', 'DOACTION');

        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.BankCardEdit('','delbankcard','删除','银行卡号')");
        $this->pageButton[] = array('title' => '导出', 'onclick' => "admin.exportCard()");
        $this->searchKey    = array('uid', 'account', 'accountmaster');

        $list = D('ZyBcard', 'classroom')->getBCardList(20, $map);
        foreach ($list['data'] as $key => $value) {
            $list['data'][$key]['uid'] = getUserSpace($value['uid'], null, '_blank');
            // if ($value['is_school'] == 1) {
            //     $list['data'][$key]['is_school'] = '机构';
            // } else {
            //     $list['data'][$key]['is_school'] = '用户';
            // }
            // if ($value['accounttype'] == 'alipay') {

            // }
            $list['data'][$key]['DOACTION'] = '<a href="javascript:admin.BankCardEdit(' . $value['id'] . ',\'delbankcard\',\'删除\',\'银行卡号\');">删除</a>';
        }

        $this->_listpk     = 'id';
        $this->allSelected = true;

        $this->assign('pageTitle', '卡号列表');

        $this->displayList($list);
    }

    /**
     * 删除银行卡号
     * @return void
     */
    public function delbankcard()
    {
        $return = D('ZyBcard', 'classroom')->doDeleteBankCard($_POST['ids']);

        if ($return['status'] == 1) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '银行卡号';
            $ids  = is_array($_POST['ids']) ? implode(',',$_POST['ids']) : $_POST['ids'];
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);

            $return['data'] = '删除成功';
        } elseif ($return['status'] === false) {
            $return['data'] = '删除失败';
        } elseif ($return['status'] == 100001) {
            $return['data'] = '存在提现记录';
        } elseif ($return['status'] == 100003) {
            $return['data'] = '请选择要删除的内容';
        } else {
            $return['data'] = '操作错误';
        }
        echo json_encode($return);
        exit();
    }

    /**
     * 导出所有卡号
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function export()
    {
        $ids               = $_GET['ids'];
        $map               = [];
        $ids && $map['id'] = ['in', $ids];
        $listData          = D('ZyBcard', 'classroom')->where($map)->select();
        if (!$listData) {
            $this->error('暂无卡号可导出');
        }

        $xlsCell = [
            ['id', '序号'],
            ['uid', '持卡者'],
            ['accountmaster', '姓名'],
            ['accounttype', '开户行'],
            ['account', '账号'],
            ['location', '省市'],
            ['bankofdeposit', '开户行地址'],
            ['tel_num', '联系人手机'],
        ];

        if ($listData) {
            foreach ($listData as &$v) {
                $v['uid'] = getUserSpace($v['uid'], null, '_blank');
            }
            unset($v);
        }
        model('Excel')->export('卡号信息导出', $xlsCell, $listData);
    }

}
