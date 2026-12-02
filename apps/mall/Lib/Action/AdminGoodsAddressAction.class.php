<?php
namespace App\mall\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台商城收货地址管理
 * @author wangjun@chuyouyun.com
 * @version chuyouyun1.0
 */
class AdminGoodsAddressAction extends AdministratorAction
{

    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->pageTitle['index']      = '列表';
        $this->pageTitle['addAddress'] = '添加';

        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('mall/AdminGoodsAddress/index'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addAddress', 'url' => U('mall/AdminGoodsAddress/addAddress'));
        parent::_initialize();
    }

    /**
     * 递归取得多维数组的所有值
     * @param array $content 数据数组
     * @return str 数组的值
     */
    public function getreturnContent($content)
    {
        $str = null;
        foreach ($content as $v) {
            if (is_array($v)) {
                $str .= $this->getreturnContent($v);
            } else {
                $str .= $v;
            }
        }
        return $str;
    }

    /**
     * 收货地址列表
     */
    public function index()
    {
        $_REQUEST['tabHash'] = 'index';
        $this->pageKeyList   = array('id', 'uid', 'location', 'address', 'name', 'phone', 'is_del', 'is_default', 'DOACTION');

        $this->searchKey    = array('uid', 'name', 'phone');
        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delAddressAll('delAddress')");
        $this->pageButton[] = array('title' => "导出", 'onclick' => "admin.exportGoodAddress()");
        $map                = array();
        $map['a.is_del']      = ['neq', 2];
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            empty($_POST['uid']) || $map['a.uid']     = $_POST['uid'];
            empty($_POST['name']) || $map['a.name']   = array('LIKE', "%{$_POST['name']}%");
            empty($_POST['phone']) || $map['a.phone'] = array('LIKE', "%{$_POST['phone']}%");
        }

        //机构管理员--显示当前机构数据
        if (OPEN_SCHOOL && $this->school_id) {
            $where = ' AND u.mhm_id=' . $this->school_id;
        }

        $listData = D('Address', 'home')->join('a INNER JOIN ' . C('DB_PREFIX') . 'user u ON u.uid=a.uid  '.$where )->where($map)->field('a.*')->order('a.uid DESC,a.ctime DESC')->findPage(20);

        foreach ($listData['data'] as $key => $val) {
            $data['id']        = array('IN', array($val['province'], $val['city'], $val['area']));
            $location          = model('Area')->where(array('area_id' => $data['id']))->field('title')->findAll();
            $val['location']   = $this->getreturnContent($location);
            $val['is_default'] = $val['is_default'] ? '是' : '否';
            if ($val['is_del'] == '0') {
                $val['DOACTION'] = '<a href="javascript:void(0)" onclick="admin.closeAddress(\'' . $val['id'] . '\')">禁用</a> | ';
            } else {
                $val['DOACTION'] = '<a href="javascript:void(0)" onclick="admin.openAddress(\'' . $val['id'] . '\')">启用</a> | ';
            }
            if ($val['is_del'] == 0) {
                $val['is_del'] = "<span style='color: green;'>正常</span>";
            } else if ($val['is_del'] == 1) {
                $val['is_del'] = "<span style='color: red;'>禁用</span>";
            }
            $val['DOACTION'] .= '<a href="' . U('mall/AdminGoodsAddress/editAddress', array('id' => $val['id'])) . '">编辑</a> | <a href="javascript:admin.delAddress(' . $val['id'] . ');">彻底删除</a>';
            $val['content']         = '<div style="width:500px">' . $val['content'] . '</div>';
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 添加/修改收货地址
     */
    public function addAddress()
    {
        $_REQUEST['tabHash'] = 'addAddress';
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!preg_match(\Model\ValidateModel::get('phone'), t($_POST['phone']))) {
                $this->error("手机号码格式不正确");
            }
            //处理省市区数据
            @list($province, $city, $area) = array_filter(explode(',', $_POST['city_ids_hidden']));
            $location = model('Area')->getAreaName($_POST['city_ids_hidden']);

            //数据验证
            if (empty($_POST['uid']) || empty($city) || empty($_POST['address']) || empty($_POST['name']) || empty($_POST['phone'])) {
                $this->error("请填写完整信息");
            }
            //机构管理员
            $map = ['uid'=>$_POST['uid']];
            if (OPEN_SCHOOL && $this->school_id) {
                $map['mhm_id'] = $this->school_id;
            }
            if (!model('User')->where($map)->getField('uid')) {
                $this->error("用户不存在");
            }
            //判断收货地址是否达到上限
            $count = D('Address', 'home')->where('uid=' . $_POST['uid'])->count();
            if (!$_POST['id'] && $count >= 10) {
                $this->error("收货地址已达上限！");
            }

            //数据组装
            $data = [
                'province'   => $province,
                'city'       => $city,
                'area'       => $area,
                'location'   => $location,
                'address'    => $_POST['address'],
                'name'       => $_POST['name'],
                'phone'      => $_POST['phone'],
                'is_default' => $_POST['is_default'],
                'ctime'      => time(),
            ];
            if ($data['is_default'] == '1') {
                D('Address', 'home')->where('uid=' . $_POST['uid'])->setField('is_default', 0);
            }

            if (empty($_POST['id'])) {
                $data['uid'] = $_POST['uid'];
                if (D('Address', 'home')->add($data)) {
                    $this->assign('jumpUrl', U('mall/AdminGoodsAddress/index'));
                    $this->success('添加成功');
                } else {
                    $this->error('添加失败');
                }
            } else {
                if (D('Address', 'home')->where(array('id' => $_POST['id']))->save($data)) {
                    $this->assign('jumpUrl', U('mall/AdminGoodsAddress/index'));
                    $this->success('修改成功');
                } else {
                    $this->error('修改失败');
                }
            }
        }
        $this->display();
    }

    /**
     * 编辑收货地址
     */
    public function editAddress()
    {
        $_REQUEST['tabHash']            = 'editAddress';
        $this->pageTitle['editAddress'] = '编辑';

        $id   = intval($_REQUEST['id']);
        $data = D('Address', 'home')->find($id);
        if (!$id || !$data) {
            $this->assign('jumpUrl', U('mall/AdminGoodsAddress/index'));
            $this->error('参数错误');
            exit;
        }
        $this->pageTab[] = array('title' => '编辑', 'tabHash' => 'editAddress', 'url' => U('mall/AdminGoodsAddress/editAddress'));

        $this->savePostUrl = U('mall/AdminGoodsAddress/addAddress', array('id' => $id));
        $this->assign('data', $data);
        $this->display('addAddress');
    }

    /*
     *删除收货地址
     */
    public function delAddress()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $ids),
        );
        $defaults = M('address')->where($where)->field('is_default')->select();
        foreach ($defaults as $val) {
            if ($val['is_default'] == '1') {
                $msg['data']   = '不能删除默认地址，请重新选择';
                $msg['status'] = 0;
                echo json_encode($msg);
                exit;
            }
        }
//        $res = M('address')->where($where)->delete();
        $data['is_del'] = 2;
        $res            = M('address')->where($where)->save($data);
        if ($res !== false) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '收货地址';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
            exit;
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
            exit;
        }
    }

    /**
     * 异步请求启用收货地址
     */
    public function openAddress()
    {
        $id = intval($_POST['address_id']);
        if (!$id) {
            $this->ajaxReturn(null, "参数错误", 0);
        }
        $data['is_del'] = 0;
        $res            = D('Address', 'home')->where(array('id' => $id))->save($data);
        if ($res) {
            $this->ajaxReturn(null, "启用成功", 1);
        } else {
            $this->ajaxReturn(null, "启用失败", 0);
        }
    }

    /**
     * 异步请求禁用收货地址
     */
    public function closeAddress()
    {
        $id = intval($_POST['address_id']);
        if (!$id) {
            $this->ajaxReturn(null, "参数错误", 0);
        }
        if (D('Address', 'home')->where(['id' => $id, 'is_default' => 1])->find()) {
            $this->ajaxReturn(null, "不能禁用默认收货地址", 0);
        }
        $data['is_del'] = 1;
        $res            = D('Address', 'home')->where(array('id' => $id))->save($data);
        if ($res) {
            $this->ajaxReturn(null, "禁用成功", 1);
        } else {
            $this->ajaxReturn(null, "禁用失败", 0);
        }
    }

    /**
     * 导出所有地址
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function export()
    {
        $ids                 = $_GET['ids'];
        $map                 = ['a.is_del' => 0];
        $ids && $map['a.id'] = ['in', $ids];
        $listData            = D('Address', 'home')->join('a INNER JOIN ' . C('DB_PREFIX') . 'user u ON u.uid=a.uid AND u.mhm_id=' . $this->school_id)->where($map)->field('a.*')->select();
        if (!$listData) {
            $this->error('暂无地址可导出');
        }
        $xlsCell = [
            ['id', '编号'],
            ['uname', '用户名'],
            ['location', '地区'],
            ['address', '地址'],
            ['name', '姓名'],
            ['phone', '电话'],
            ['is_default', '是否默认地址'],
            ['ctime', '地址修改时间'],
        ];
        if ($listData) {
            foreach ($listData as &$v) {
                $v['uname'] = getUserSpace($v['uid'], null, '_blank');
                $v['ctime'] = date('Y-m-d H:i:s', $v["ctime"]);
                $v['is_default']  = $v['is_default'] == '1' ? '是' : '否';
            }
            unset($v);
        }
        model('Excel')->export('收货地址信息', $xlsCell, $listData);
    }

}
