<?php
namespace App\mall\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use Library\Sms\Service as SmsService;

/**
 * 后台商城管理
 * @author wangjun@chuyouyun.com
 * @version chuyouyun1.0
 */
class AdminGoodsOrderAction extends AdministratorAction
{

    /**
     * 初始化
     */
    public function _initialize()
    {
        $this->pageTitle['index'] = '订单列表';

        parent::_initialize();
    }

    /**
     * 订单列表
     */
    public function index()
    {
        $this->pageTab[]     = array('title' => '列表', 'tabHash' => 'index', 'url' => U('mall/AdminGoodsOrder/index'));
        $_REQUEST['tabHash'] = 'index';

        $this->pageKeyList = array('id', 'uname', 'sname', 'goods_id', 'goods_name', 'price', 'count', 'fare', 'pay_type', 'pay_price', 'location', 'ctime', 'DOACTION');
        //搜索字段
        $this->searchKey    = array('id', 'uid', 'goods_id', 'price', 'fare', array('ctime', 'ctime1'));
        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.delGoodsOrder()");
        $this->pageButton[] = array('title' => "导出", 'onclick' => "admin.exportGoodOrder()");
        // 数据的格式化
        $order = 'id desc';
        $list  = $this->_getGoodsOrderList('index', 20, $order);

        $this->displayList($list);
    }

    /**
     * 订单详情
     */
    public function viewGoodsOrderInfo()
    {
        $_REQUEST['tabHash'] = 'viewGoodsOrderInfo';

        $id = intval($_GET['id']);
        // if(!$id){
        //     $this->error("参数错误");
        // }
        $goods_order = M('goods_order')->where(array('id' => $id))->find();
        if ($goods_order['sid'] == 0) {
            $goods_order['sid'] = "";
        }
        $good_name                 = D('Goods')->findGoodsInfo(array('id' => $goods_order['goods_id']));
        $goods_order['ctime']      = date('Y-m-d H:i:s', $goods_order["ctime"]);
        $goods_order['goods_name'] = $good_name['title'];
        if ($this->open_school) {
            $goods_order['s_name'] = D('School', 'school')->where('id=' . $goods_order['sid'])->getField('title');
        }
        $goods_order['uname'] = getUserSpace($goods_order['uid'], null, '_blank');

        $address                 = D('Address', 'home')->where('id=' . $goods_order['address_id'])->field('name,phone,location,address')->find();
        $goods_order['name']     = $address['name'];
        $goods_order['phone']    = $address['phone'];
        $goods_order['location'] = $address['location'];
        $goods_order['address']  = $address['address'];
        //支付方式
        if($goods_order['pay_type'] == 'alipay'){
            $goods_order['pay_type'] = '支付宝';
        }else if($goods_order['pay_type'] == 'wxpay'){
            $goods_order['pay_type'] = '微信';
        }else{
            $goods_order['pay_type'] = '积分';
        }
        $goods_order['pay_price']    = '￥'.$goods_order['pay_price'];

        $this->pageKeyList                     = array('id', 'uid', 'uname', 'sid', 's_name', 'goods_id', 'goods_name', 'price', 'count', 'fare', 'pay_type', 'pay_price', 'name', 'phone', 'location', 'address', 'ctime');
        $this->pageTitle['viewGoodsOrderInfo'] = '商品订单_ID:' . $goods_order['id'];

        $this->pageTab[] = array('title' => '订单列表', 'tabHash' => 'index', 'url' => U('mall/AdminGoodsOrder/index'));
        $this->pageTab[] = array('title' => '商品订单 - 查看详细', 'tabHash' => 'viewGoodsOrderInfo', 'url' => U('mall/AdminGoodsOrder/viewGoodsOrderInfo', array('id' => $id)));

        //点击按钮返回来源页面
        $this->submitAlias = '返 回';
        $this->onsubmit    = 'admin.pageBack()';
        $this->savePostUrl = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME);

        $this->displayConfig($goods_order);
    }

    /**
     * 解析订单列表数据
     * @param integer $type 状态
     * @param integer $limit 结果集数目，默认为20
     * @param integer $order 排序方式
     * @param         $order 排序
     * @return array 解析后的商品列表数据
     */
    private function _getGoodsOrderList($type, $limit, $order, $map)
    {
        if (isset($_POST)) {
            $_POST['id'] && $map['id']   = intval($_POST['id']);
            $_POST['uid'] && $map['uid'] = intval($_POST['uid']);
            // $_POST['sid'] && $map['sid']           = intval($_POST['sid']);
            $_POST['goods_id'] && $map['goods_id'] = intval($_POST['goods_id']);
            $_POST['stock'] && $map['stock']       = intval($_POST['stock']);
            $_POST['fare'] && $map['fare']         = floatval($_POST['fare']);
            $_POST['price'] && $map['price']       = floatval($_POST['price']);
            if (!empty($_POST['ctime'][0]) && !empty($_POST['ctime'][1])) {// 时间区间条件
                $map['ctime'] = array(
                    'BETWEEN', array(
                        strtotime($_POST['ctime'][0]),
                        strtotime($_POST['ctime'][1]),
                    ),
                );
            } else if (!empty($_POST['ctime'][0])) {// 时间大于条件
                $map['ctime'] = array('GT', strtotime($_POST['ctime'][0]));
            } elseif (!empty($_POST['ctime'][1])) {// 时间小于条件
                $map['ctime'] = array('LT', strtotime($_POST['ctime'][1]));
            }
        }
        $map['is_del']    = 0;
        $map['pay_status']= 3;
        $goods_order_info = D('Goods', 'mall')->_getGoodsOrderList($limit, $order, $map, $this->school_id);

        foreach ($goods_order_info['data'] as $key => $val) {
            $goods_order_info['data'][$key]['uname'] = getUserSpace($val['uid'], null, '_blank');
            $goods_order_info['data'][$key]['ctime'] = date('Y-m-d H:i:s', $val["ctime"]);
            $good_name                               = D('Goods')->findGoodsInfo(array('id' => $val['goods_id']));
            // $goods_order_info['data'][$key]['goods_name'] = $good_name['title'];
            $url                                          = U('mall/Goods/view', array('id' => $val['goods_id']));
            $goods_order_info['data'][$key]['goods_name'] = getQuickLink($url, mStr($good_name['title'], 15), "未知商品");

            if ($this->open_school) {
                $goods_order_info['data'][$key]['sname'] = D('School', 'school')->where('id=' . $val['sid'])->getField('title');
            }
            //支付方式
            if($val['pay_type'] == 'alipay'){
                $goods_order_info['data'][$key]['pay_type'] = '支付宝';
            }else if($val['pay_type'] == 'wxpay'){
                $goods_order_info['data'][$key]['pay_type'] = '微信';
            }else{
                $goods_order_info['data'][$key]['pay_type'] = '积分';
            }
            $goods_order_info['data'][$key]['pay_price']    = '￥'.$val['pay_price'];

            $goods_order_info['data'][$key]['location'] = D('Address', 'home')->where('id=' . $val['address_id'])->getField('location');

            $goods_order_info['data'][$key]['DOACTION'] = '<a href="' . U('mall/AdminGoodsOrder/viewGoodsOrderInfo', array('id' => $val['id'])) . '">查看详细</a> ';
            //收货地址管理
            if ($goods_order_info['data'][$key]['pay_status'] == 3 && $goods_order_info['data'][$key]['address_id'] > 0) {
                $goods_order_info['data'][$key]['DOACTION'] .= ' | <a href="' . U(APP_NAME . '/' . MODULE_NAME . '/deliveryManagement', array('id' => $val['id'], 'tabHash' => 'deliveryManagement')) . '">发货管理</a>';
            }

            switch (strtolower($type)) {
                case 'index':
                    break;
            }
        }
        return $goods_order_info;
    }

    //批量删除商品订单
    public function delGoodsOrder()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $where = array(
            'id' => array('in', $ids),
        );

        $data['is_del'] = 1;
        $res            = M('goods_order')->where($where)->save($data);
        if ($res !== false) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '商品订单';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    /**
     * 查看发货管理
     * @return void
     */
    public function deliveryManagement()
    {
        //不允许更改
        /*if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $url = U(APP_NAME . '/' . MODULE_NAME . '/index');
        $this->redirect($url);
        exit;
        }*/
        $id = intval($_GET['id']);

        if (isset($_POST['express_code'])) {
            if ($_POST['express_code'] == 0) {
                $this->error("请输入快递单号");
            }
            //判断是否60秒内重复发送
            $verifytime = $_SESSION['expresstime'];
            $nowtime    = time();
            if ($nowtime < $verifytime) {
                $xctime = $verifytime - $nowtime;
                $this->error("请" . $xctime . "秒后重新操作！");
                exit();
            }
            $data = ['order_number' => $_POST['express_code'], 'company_code' => $_POST['express_company']];
            $res  = D('GoodsOrder')->where(['id' => $id])->save($data);
            if ($res !== false) {
                $this->assign('jumpUrl', U('mall/AdminGoodsOrder/index'));
                //给用户发送快递单号
                $order       = D('GoodsOrder')->where(['id' => $id])->field('uid,goods_id,address_id,ctime')->find();

                //快递公司名称
                $express_company = M('kuaidi')->where(['id'=>$_POST['express_company']])->getField('name');
                $goods_title = D('Goods', 'mall')->where(['id' => $order['goods_id']])->getField('title');
                $s['uid']    = $order['uid'];
                $s['title']  = "您购买的商品已经发货，请注意查收";
                $s['body']   = "您购买的商品：{$goods_title}已从平台发货，快递公司为：{$express_company}，快递单号为：{$_POST['express_code']},请注意查收";
                $s['ctime']  = time();
                model('Notify')->sendMessage($s);

                //发送短信给收货人
                $phone = D('Address', 'home')->where(['id'=>$order['address_id']])->getField('phone');
                //$content = json_encode(['goods_title'=>$goods_title,'express_company'=>$express_company,'express_code'=>$_POST['express_code']]);
                //处理订单号
                $order_code = getOrderNumberByTime($order['ctime'],$id,'YmdH',10);
                $status = SmsService::send($phone, [
                    'goods_title'     => $goods_title,
                    'express_company' => $express_company,
                    'express_code'    => $_POST['express_code'],
                    'order_code'      => $order_code,
                ], 'goods_notify');
                //将获取时间存入session
                if($sendres){
                    $nowtime+=60;
                    $_SESSION['expresstime']=$nowtime;
                }

                $this->success("保存成功");
            } else {
                $this->error("保存失败，请稍后重试");
            }
        }

        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('mall/AdminGoodsOrder/index'));
        $this->pageTab[] = array('title' => '发货管理-ID:' . $id, 'tabHash' => 'deliveryManagement', 'url' => U('mall/AdminGoodsOrder/deliveryManagement', array('id' => $id)));
        //显示字段
        $this->pageKeyList = array('ctime', 'uid', 'goods_title', 'price', 'pay_status', 'express_uname', 'express_phone', 'express_location', 'express_address', 'express_company', 'express_code');
        //点击按钮返回来源页面
        $this->submitAlias                     = '保 存';
        $this->pageTitle['deliveryManagement'] = '发货管理';
        $this->savePostUrl                     = U('mall/AdminGoodsOrder/deliveryManagement', array('id' => $id));

        $data = D('GoodsOrder')->where(['id' => $id, 'pay_status' => 3, 'address_id' => ['neq', 0]])->find();
        if (!$data) {
            $this->error('没有找到对应的订单记录');
        }

        //快递公司选择
        $company                      = M('kuaidi')->field('id,name')->select();
        $this->opt['express_company'] = array_column($company, 'name', 'id');

        //数据解析
        if ($data['pay_status'] == 3) {
            $data['pay_status'] = "<span style='color: green;'>已支付</span>";
        }
        $data['express_company'] = $data['company_code'];
        //购买用户
        $data['uid'] = getUserSpace($data['uid'], null, '_blank');
        //取得课程名称
        $data['goods_title'] = D('Goods')->where(['id' => $data['goods_id']])->getField('title');
        //判断支付方式
        //价格和折扣
        if($data['pay_type'] == 'alipay' || $data['pay_type'] == 'wxpay'){
            $data['price'] = '<span style="color:red">￥' . $data['pay_price'] . '</span>';
        }else{
            $data['price'] = '<span style="color:red">' . $data['price'] . '积分</span>';
        }
        
        //购买时间
        $data['ctime'] = date('Y-m-d H:i', $data["ctime"]);
        //收件人信息
        $address                  = D('Address', 'home')->getAddressById($data['address_id']);
        $data['express_uname']    = $address['name'];
        $data['express_phone']    = $address['phone'];
        $data['express_location'] = $address['location'];
        $data['express_address']  = $address['address'];
        $data['express_code']     = $data['order_number'];

        $this->displayConfig($data);
    }

    /**
     * 导出所有卡号
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function export()
    {
        $ids                 = $_GET['ids'];
        $map                 = ['o.is_del' => 0,'o.pay_status'=>3];
        $ids && $map['o.id'] = ['in', $ids];
        $listData            = M('goods_order')->join('o INNER JOIN ' . C('DB_PREFIX') . 'goods g ON g.id = o.goods_id AND g.mhm_id=' . $this->school_id)->field('o.*')->where($map)->select();
        if (!$listData) {
            $this->error('暂无订单可导出');
        }
        $xlsCell = [
            ['id', '编号'],
            ['uname', '用户名'],
            ['goods_id', '商品ID'],
            ['goods_name', '商品名称'],
            ['price', '兑换价格(积分)'],
            ['count', '兑换数量'],
            ['fare', '运费(积分)'],
            ['location', '地址'],
            ['ctime', '下单时间'],

        ];
        if ($listData) {
            foreach ($listData as &$v) {
                $v['uname']      = getUserSpace($v['uid'], null, '_blank');
                $v['ctime']      = date('Y-m-d H:i:s', $v["ctime"]);
                $good_name       = D('Goods')->findGoodsInfo(array('id' => $v['goods_id']));
                $v['goods_name'] = $good_name['title'];
                $v['location']   = D('Address', 'home')->where('id=' . $v['address_id'])->getField('location');
            }
            unset($v);
        }
        model('Excel')->export('商城订单信息', $xlsCell, $listData);
    }
}
