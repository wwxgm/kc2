<?php
namespace App\classroom\Lib\Action;

use App\classroom\Lib\Action\CommonAction;

class PayAction extends CommonAction
{
    protected $error;

    /**
     * 初始化
     */
    public function _initialize()
    {
        $this->error = '错误信息为空';

        parent::_initialize();
    }

    /**
     * 充值余额
     */
    public function recharge(){
        ini_set('display_errors', '1');
        if($_SERVER['REQUEST_METHOD']!='POST') exit;

        //使用后台提示模版
        $this->assign('isAdmin', 1);

        //必须要先登录才能进行操作
        if($this->mid <= 0) $this->error('请先登录在进行充值');

        //检查支付方式
        $pay_list = array('alipay','unionpay','wxpay','cardpay');
        if(!in_array($_POST['pay'],$pay_list)){
            $this->error('支付方式错误');
        }

        $money_str = t($_POST['money']);
        $money = array_filter(explode(':',$money_str))[0] ? : 0;
        if ($_POST['pay'] != 'cardpay' && $money <= 0) {
            $this->error('请选择或填写充值金额');
        }

        //读取系统设置的支付方式&支付配置
        $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $rechange_default = array_filter(explode("\r\n", $split_score['rechange_default']));
        foreach ($rechange_default as $key => $val) {
            $money_val = array_filter(explode('=>', $val));
            if($money == $money_val[0] && $money_val[1]){
                $money = "$money=>$money_val[1]";
            }
        }

        if(strstr($money_str,':' && !in_array($money,$rechange_default))){
            $this->error('请勿篡改充值金额');
        }

        if ($_POST['pay'] == 'cardpay'){
            $coupon = D('Coupon','classroom')->where(['code'=>$_POST['card_number'],'coupon_type'=>1])->getField('id,start_time');
            if(!$coupon){
                $this->error('未查询到卡券');
            }elseif(current($coupon) > time()){
                $this->error('该卡券还未到使用时间');
            }
            $note = "{$this->site['site_keyword']}-余额充值：充值卡 ".t($_POST['card_number']);
        }else{
            $money_zh = str_replace("=>","送",$money);
            $money_str = $money;
            $note = "{$this->site['site_keyword']}-余额充值：{$money_zh}元";

            //再次校验
            $money = array_filter(explode('=>',$money))[0] ? : 0;
            if ($_POST['pay'] != 'cardpay' && $money <= 0) {
                $this->error('请选择或填写充值金额');
            }
        }

        $re = D('ZyRecharge','classroom');
        $pay_pass_num = thirdpartyOrderNum();

        //测试实际记录金额
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if($tpay_switch['tpay_switch']){
            $money  = '0.01';
        }

        $id = $re->addRechange(array(
            'uid'      => $this->mid,
            'type'     => 2,
            'money'    => $money,
            'note'     => $note,
            'pay_type' => $_POST['pay'],
            'pay_pass_num'=>$pay_pass_num,
        ));
        if(!$id) $this->error("操作异常");

        if($_POST['pay'] == 'alipay'){
            $this->alipay(array(
                'out_trade_no'  => $pay_pass_num,
                'total_fee'     => $money,
                'subject'       => "{$this->site['site_keyword']}-余额充值",
                'money_str'     => $money_str,
                're_type'       => 'account',
            ));
        }elseif($_POST['pay'] == 'unionpay'){
            $this->unionpay(array(
                'out_trade_no'  => $pay_pass_num,
                'money'         => $money,
                'subject'       => "{$this->site['site_keyword']}-余额充值",
                'money_str'     => $money_str,
            ));
        }elseif($_POST['pay'] == 'wxpay'){
            $wxpay_res = $this->wxpay(array(
                'out_trade_no'  => $pay_pass_num,
                'total_fee'     => $money * 100,//单位：分
                'subject'       => "{$this->site['site_keyword']}-余额充值",
                'money_str'     => $money_str,
            ));
            if($wxpay_res){
                if($this->is_pc){
                    $this->assign('url',$wxpay_res);
                    $html = $this->fetch('wxpay');
                    $data = array('status'=>1,'data'=>['html'=>$html,'pay_pass_num'=>$pay_pass_num]);
                    echo json_encode($data);
                    exit;
                }else{
                    if (strpos( $_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                        $data = array('status'=>1,'data'=>['html'=>$wxpay_res,'pay_pass_num'=>$pay_pass_num]);
                        echo json_encode($data);
                    }else {
                        $redirect_url = SITE_URL . "/my/account/" . jiami(rand(100, 999)) . "/{$pay_pass_num}.html";
                        $data = array('status' => 1, 'data' => ['html' => $wxpay_res . "&redirect_url={$redirect_url}", 'pay_pass_num' => $pay_pass_num]);
                        echo json_encode($data);
                        exit;
                    }
                }
            }else{
                //调试模式
                $tpay_switch = model('Xdata')->get("admin_Config:payConfig")['tpay_switch'];

                if ($tpay_switch) {
                    $wxpay_info = "微信支付异常，请稍后再试";
                } else {
                    $wxpay_info = $this->error;
                }
                $data = array('status' => 0, 'info' =>$wxpay_info);
                echo json_encode($data);
                exit;
            }
        } elseif ($_POST['pay'] == 'cardpay'){
            $res = $this->cardpay(array(
                'out_trade_no' => $pay_pass_num,
                'card_number'  => t($_POST['card_number']),
                'subject'      => "{$this->site['site_keyword']}-充值卡充值余额",
            ));
            echo json_encode($res);exit;
        }
    }

    /**
     * 充值VIP
     */
    public function rechargeVip(){
        if($_SERVER['REQUEST_METHOD']!='POST') exit;

        //使用后台提示模版
        $this->assign('isAdmin', 1);

        //必须要先登录才能进行操作
        if($this->mid <= 0) $this->error('请先登录在进行充值');

        //检查支付方式
        $pay_list = array('alipay','unionpay','wxpay','cardpay','lcnpay');
        if(!in_array($_POST['pay'],$pay_list)){
            $this->error('支付方式错误');
        }

        //检查充值类型
        if($_POST['type']!=1 && $_POST['type']!=0){
            $this->error('支付类型错误');
        }
        $type = intval($_POST['user_vip']);
        
        $vip = M('user_vip')->where('id=' . $type)->find();

        $vip_type_time  = $_POST['vip_type_time'];
        $vip_time       = $_POST['vip_time'] >= 1 ? $_POST['vip_time'] : 1 ;
        if($vip_type_time == 'year'){
            $vip_length = "+{$vip_time} year";
            $real_money = $money = $vip['vip_year']*$vip_time;
            $vip_length_info = "{$vip_time}年";
        } else {
            $vip_length = "+{$vip_time} month";
            $real_money = $money = $vip['vip_month']*$vip_time;
            $vip_length_info = "{$vip_time}月";
        }

        $re = D('ZyRecharge','classroom');
        $pay_pass_num = thirdpartyOrderNum();

        //测试实际记录金额
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if($tpay_switch['tpay_switch']){
            $money  = '0.01';
        }

        $id = $re->addRechange(array(
            'uid'      => $this->mid,
            'type'     => "3,{$type}",
            'vip_length' => $vip_length,
            'money'    => $money,
            'note'     => "{$this->site['site_keyword']}-{$vip['title']}充值+$vip_length_info",
            'pay_type' => $_POST['pay'],
            'pay_pass_num'=>$pay_pass_num,
        ));
        if(!$id) $this->error("操作异常");

        if($_POST['pay'] == 'alipay'){
            $this->alipay(array(
                'out_trade_no' => $pay_pass_num,
                'subject'      => "{$this->site['site_keyword']}-{$vip['title']}充值",
                'total_fee'    => $money,
            ));
        }elseif($_POST['pay'] == 'unionpay'){
            $this->unionpay(array(
                'out_trade_no' => $pay_pass_num,
                'money' => $money,
                'subject' => "{$this->site['site_keyword']}-{$vip['title']}充值",
            ));
        }elseif($_POST['pay'] == 'wxpay'){
            $wxpay_res = $this->wxpay(array(
                'out_trade_no'  => $pay_pass_num,
                'total_fee'     => $money * 100,//单位：分
                'subject' => "{$this->site['site_keyword']}-{$vip['title']}充值",
            ));
            if($wxpay_res){
                if($this->is_pc){
                    $this->assign('url',$wxpay_res);
                    $html = $this->fetch('wxpay');
                    $data = array('status'=>1,'data'=>['html'=>$html,'pay_pass_num'=>$pay_pass_num]);
                    echo json_encode($data);
                    exit;
                }else{
                    if (strpos( $_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                        $data = array('status'=>1,'data'=>['html'=>$wxpay_res,'pay_pass_num'=>$pay_pass_num]);
                        echo json_encode($data);
                    }else {
                        $redirect_url = SITE_URL . "/my/recharge/" . jiami(rand(100, 999)) . "/{$pay_pass_num}.html";
                        $data = array('status' => 1, 'data' => ['html' => $wxpay_res . "&redirect_url={$redirect_url}", 'pay_pass_num' => $pay_pass_num]);
                        echo json_encode($data);
                        exit;
                    }
                }
            }else{
                //调试模式
                $tpay_switch = model('Xdata')->get("admin_Config:payConfig")['tpay_switch'];

                if ($tpay_switch) {
                    $wxpay_info = "微信支付异常，请稍后再试";
                } else {
                    $wxpay_info = $this->error;
                }
                $data = array('status' => 0, 'data' =>$wxpay_info);
                echo json_encode($data);
                exit;
            }
        }elseif($_POST['pay'] == 'lcnpay'){
            $this->lcnpay(array(
                'out_trade_no' => $pay_pass_num,
                'money' => $real_money,
                'subject' => "{$this->site['site_keyword']}-{$vip['title']}充值",
                'rel_id' => $id,
                'vip_type'=> $type,
                'expire'=> $vip_type_time,
                'time'=> $vip_time,
            ));
        }
    }

    /**
     * 充值积分
     */
    public function rechargeScore(){
        ini_set('display_errors', '1');
        if($_SERVER['REQUEST_METHOD']!='POST') exit;

        // 重定义
        $money =  floatval($_POST['money']);
        $credit = intval($_POST['credit']);

        //使用后台提示模版
        $this->assign('isAdmin', 1);

        //必须要先登录才能进行操作
        if($this->mid <= 0) $this->error('请先登录在进行充值');

        //检查支付方式
        $pay_list = array('alipay','unionpay','wxpay','cardpay');
        if(!in_array($_POST['pay'],$pay_list)){
            $this->error('支付方式错误');
        }

        //读取系统设置的支付方式&支付配置
        $split_score = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $sple_score  = explode(':', $split_score['sple_score']);
        if( $credit*$sple_score[0]/$sple_score[1] != $money){
            $this->error('请勿篡改充值金额');
        }

        $re = D('ZyRecharge','classroom');
        $pay_pass_num = thirdpartyOrderNum();

        //测试实际记录金额
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if($tpay_switch['tpay_switch']){
            $money  = '0.01';
        }

        $id = $re->addRechange(array(
            'uid'      => $this->mid,
            'type'     => 5,
            'money'    => $money,
            'note'     => "{$this->site['site_keyword']}-积分充值：{$credit}分",
            'pay_type' => $_POST['pay'],
            'pay_pass_num'=>$pay_pass_num,
        ));
        if(!$id) $this->error("操作异常");

        $params = [
            'out_trade_no'  => $pay_pass_num,
            'total_fee'     => $money,
            'credit'     => $credit,
            'subject'       => "{$this->site['site_keyword']}-积分充值",
            're_type'       => 'credit',
        ];
        if($_POST['pay'] == 'alipay'){
            $this->alipay($params);
        }elseif($_POST['pay'] == 'wxpay'){
            $params['total_fee'] = $money * 100;//单位：分
            $wxpay_res = $this->wxpay($params);

            if($wxpay_res){
                if($this->is_pc){
                    $this->assign('url',$wxpay_res);
                    $html = $this->fetch('wxpay');
                    $data = array('status'=>1,'data'=>['html'=>$html,'pay_pass_num'=>$pay_pass_num]);
                    echo json_encode($data);
                    exit;
                }else{
                    if (strpos( $_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                        $data = array('status'=>1,'data'=>['html'=>$wxpay_res,'pay_pass_num'=>$pay_pass_num]);
                        echo json_encode($data);
                    }else {
                        $redirect_url = SITE_URL . "/my/credit.html";
                        $data = array('status' => 1, 'data' => ['html' => $wxpay_res . "&redirect_url={$redirect_url}", 'pay_pass_num' => $pay_pass_num]);
                        echo json_encode($data);
                        exit;
                    }
                }
            }else{
                //调试模式
                $tpay_switch = model('Xdata')->get("admin_Config:payConfig")['tpay_switch'];

                if ($tpay_switch) {
                    $wxpay_info = "微信支付异常，请稍后再试";
                } else {
                    $wxpay_info = $this->error;
                }
                $data = array('status' => 0, 'info' =>$wxpay_info);
                echo json_encode($data);
                exit;
            }
        }
    }

    /**
     * 购买积分商品
     * 2018/7/5
     */
    public function buyGoods(){

        if($_SERVER['REQUEST_METHOD']!='POST') exit;

        $goods_order_id = t($_POST['goods_order_id']);

        //使用后台提示模版
        $this->assign('isAdmin', 1);

        //必须要先登录才能进行操作
        if($this->mid <= 0) $this->error('请先登录在进行操作');

        //检查支付方式
        if($_POST['pay']!='alipay'&& $_POST['pay']!='wxpay'){
            $this->error('支付方式错误');
        }

        //检测商品
        if(!$_POST['goods_id']){
            $this->error('商品信息错误');
        }
        //检测地址
        if(!$_POST['address_id']){
            $this->error('请选择或填写地址');
        }
        $address = M('Address')->where(['id'=>$_POST['address_id'],'uid'=>$this->mid])->getField('id');
        if(!$address){
            $this->error('地址信息错误');
        }
        //检查订单
        /*if (!empty($goods_order_id)){
            $goods_order_data = D('GoodsOrder','mall')->where(['id'=>$goods_order_id])->find();
            if (!$goods_order_data){
                $this->error('订单不存在');
            }
        }*/

        //检查库存
        $stock = D('Goods','mall')->where(array('id'=>$_POST['goods_id']))->getField('stock');

        if($_POST['count'] > $stock) {
            $this->error('仓库剩余商品数量不足');
        }
        $title = D('Goods','mall')->where(array('id'=>$_POST['goods_id']))->getField('title');

        $re = D('ZyRecharge','classroom');
        $pay_pass_num = date('YmdHis',time()).mt_rand(1000,9999).mt_rand(1000,9999);
        $money = intval($_POST['total'])+intval($_POST['fare']);
        //获取积分兑换比例并计算
        $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $scale_arr = explode(':',$split_score['sple_score']);
        $money = ($money/$scale_arr[1])*$scale_arr[0];
        //测试实际记录金额
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if($tpay_switch['tpay_switch']){
            $money  = '0.01';
        }

        $id = $re->addRechange(array(
            'uid'      => $this->mid,
            'type'     => "4",
            'money'    => $money,
            'note'     => "{$this->site['site_keyword']}在线教育-购买商品：{$title}",
            'pay_type' => $_POST['pay'],
            'pay_pass_num'=>$pay_pass_num,
        ));

        if(!$id) $this->error("操作异常");
        //查询运费
        $fare = D('Goods','mall')->where(array('id'=>$_POST['goods_id']))->getField('fare');
        //添加未支付订单
        $data = array(
            'uid' => intval($this->mid),
            'sid' => M('user')->where(['uid'=>$this->mid])->getField('mhm_id'),
            'goods_id' => intval($_POST['goods_id']),
            'price' => 0,//intval($_POST['total']) - intval($fare),
            'fare' => 0,//intval($fare),
            'count' => intval($_POST['count']),
            'address_id' => intval($_POST['address_id']),
            //'lastPrice' =>intval($_POST['total'])+intval($_POST['fare']),
            'pay_type'   => t($_POST['pay']),
            'pay_price'  => $money,
        );
        // 判断是否加入订单
        $data['pay_status'] = 1;
        $goods_order_id = D('GoodsOrder','mall')->where($data)->getField('id');
        $data['rel_id'] = $id;
        if (!$goods_order_id){
            $sign = D('GoodsOrder','mall')->addExchangeGoods($data);
        }else{
            $sign = D('GoodsOrder','mall')->where(['id'=>$goods_order_id])->save($data);
        }

       // if ($sign){
       //     $stock = model('Goods')->where(array('id'=>$_POST['goods_id']))->getField('stock');
       //     $stock -= $_POST['count'] ? $_POST['count'] : 0;

       //     $sign =  model('Goods')->where(array('id'=>$_POST['goods_id']))->save(['stock'=>$stock]);
       //     if (!$sign){
       //         echo json_encode(['status'=>0,'data'=>"整理库存出错"]);
       //         exit;
       //     }
       // }

        if($_POST['pay'] == 'alipay'){
            $this->alipay(array(
                'out_trade_no' => $pay_pass_num,
                'subject'      => "{$this->site['site_keyword']}在线教育-购买商品：{$title}",
                'total_fee'    => $money,
            ));
        }elseif($_POST['pay'] == 'wxpay'){
            $wxpay_res = $this->wxpay(array(
                'out_trade_no'  => $pay_pass_num,
                'total_fee'     => $money * 100,//单位：分
                'subject' => "{$this->site['site_keyword']}在线教育-购买商品：{$title}",
            ));
            if($wxpay_res){
                if($this->is_pc){
                    $this->assign('url',$wxpay_res);
                    $html = $this->fetch('wxpay');
                    $data = array('status'=>1,'data'=>['html'=>$html,'pay_pass_num'=>$pay_pass_num]);
                    echo json_encode($data);
                    exit;
                }else{
                    if (strpos( $_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                        $data = array('status'=>1,'data'=>['html'=>$wxpay_res,'pay_pass_num'=>$pay_pass_num]);
                        echo json_encode($data);
                    }else {
                        $redirect_url = SITE_URL.'/mall/'.intval($_POST['goods_id']).'.html';
                        $data = array('status' => 1, 'data' => ['html' => $wxpay_res . "&redirect_url={$redirect_url}", 'pay_pass_num' => $pay_pass_num]);
                        echo json_encode($data);
                        exit;
                    }
                }
            }else{
                //调试模式
                $tpay_switch = model('Xdata')->get("admin_Config:payConfig")['tpay_switch'];

                if (!$tpay_switch) {
                    $wxpay_info = "微信支付异常，请稍后再试";
                } else {
                    $wxpay_info = $this->error;
                }
                $data = array('status' => 0, 'data' =>$wxpay_info);
                echo json_encode($data);
                exit;
            }
        }
    }

    protected function alipay($args){
        $notify_url = SITE_URL.'/alipay_alinu_scvp.html';//异步地址
        $return_url = SITE_URL.'/alipay_aliru_scvp.html?re_type='.$args['re_type'];//同步地址

        if($args['money_str']){
            $args['money_str'] = str_replace("=>","_+",$args['money_str']);
        }
        $passback_params = urlencode(jiami(json_encode(array('money_str'=>$args['money_str']))));
        // 积分参数
        if($args['credit']){
            $passback_params = urlencode(jiami(json_encode(['credit'=>$args['credit']])));
        }
        //设置支付的Data信息
        $bizcontent  = array(
            "body"          => $args['subject'],//订单描述,
            "subject"       => $args['subject'],//订单名称
            "out_trade_no"  => $args['out_trade_no'],//商户网站订单系统中唯一订单号，必填
            "total_amount"  =>  "{$args['total_fee']}",//(string)$args['total_fee'],//付款金额 新版
            'passback_params' => $passback_params,//自定义参数 仅服务端异步可以接收
        );
        if($this->is_pc){
            $bizcontent['product_code'] = 'FAST_INSTANT_TRADE_PAY';//销售产品码，与支付宝签约的产品码名称。 注：目前仅支持FAST_INSTANT_TRADE_PAY
            $alipay_type = 'pc';
        }elseif($this->is_wap){
            $bizcontent["product_code"] = 'QUICK_WAP_WAY';//销售产品码，与支付宝签约的产品码名称。 注：目前仅支持QUICK_WAP_WAY
            $alipay_type = 'wap';
        }

        $response = model('AliPay')->aliPayArouse($bizcontent,$alipay_type,$notify_url,$return_url);

        echo $response;
        exit;
    }

    public function alinu(){
        //获取阿里回调到服务器异步的参数
        $response = model('AliPay')->aliNotify();
        file_put_contents(LOG_PATH.'alipayre_success_account.txt',json_encode($response));

        //商户订单号
        $out_trade_no = t($response['out_trade_no']);
        //支付宝交易号
        $trade_no = $response['trade_no'];
        //交易状态
        $trade_status = $response['trade_status'];

        $re = D('ZyRecharge','classroom');
        if ($trade_status == 'TRADE_SUCCESS'|| $trade_status == 'TRADE_FINISHED') {

            //获取rel_id
            $recharge = $re->where(array('pay_pass_num' => $out_trade_no))->field('id,type')->find();
            if($recharge['type'] == 4){
                //取得商品id和购买数量
                $goods_info = D('GoodsOrder','mall')->where(array('rel_id'=>$recharge['id']))->field('goods_id,count')->find();

                //取得库存
                $stock = D('Goods','mall')->where(array('id'=>$goods_info['goods_id']))->getField('stock');
                $goods_info['count'] ? $stock -= $goods_info['count'] : $stock -= 0;
                $stock < 0 ? 0 : $stock;//处理库存为0的情况

                //如果剩余库存大于等于0执行存储操作
                if ($stock >= 0){
                    D('GoodsOrder','mall')->where(array('rel_id'=>$recharge['id']))->save(['pay_status'=>3]);
                    $sign =  D('Goods','mall')->where(array('id'=>$goods_info['goods_id']))->save(['stock'=>$stock]);
                }else {
                    $sign = 0;
                }
            }else{
                $sign = 1;
            }
            //库存整理成功后执行订单状态操作
            if ($sign > 0){
                $res = $re->setNormalPaySuccess($out_trade_no,$trade_no,$response['passback_params']);
                if($res){
                    echo 'success';
                }else{
                    echo 'fail';
                }
            }else{
                echo 'fail';
            }
        }
    }

    public function aliru(){
        unset($_GET['app'],$_GET['mod'],$_GET['act']);
        $re_data = D('ZyRecharge','classroom')->where(array('pay_pass_num' => $_GET['out_trade_no']))->field('id,type')->find();
        $type = $re_data['type'];
        $reId = $re_data['id'];
        $gid  = D('GoodsOrder','mall')->where(['rel_id'=>$reId])->getField('goods_id');

        if($type == 4){
            $this->assign('jumpUrl', U('mall/Goods/view',['id'=>$gid]));
        }elseif($type == 5){
            $this->assign('jumpUrl', U('home/User/credit'));
        }else{
            if(t($_GET['re_type']) == 'account'){
                $this->assign('jumpUrl', U('home/User/account'));
            } else {
                $this->assign('jumpUrl', U('classroom/Vip/index'));
            }
        }
        
        //商户订单号
        $out_trade_no = $_GET['out_trade_no'];
        //支付宝交易号
        $trade_no = $_GET['trade_no'];

        $re = D('ZyRecharge','classroom');
        $result = $re->setPaySuccess($out_trade_no,$trade_no);

        if($type == 4){
            if($result){
                $this->success('购买商品成功！');
            }else{
                $this->error('购买商品失败！');
            }
        }else{
            if($result){
                $this->success('充值成功！');
            }else{
                $this->error('充值失败！');
            }
        }
    }

    /**
     * @name 微信支付
     * @packages protected
     */
    protected function wxpay($data)
    {
        if ($data) {
            $notifyUrl = SITE_URL.'/wxpay_success.html';

            if($this->is_pc){
                $from = 'pc';
            }else{
                if (strpos( $_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                    $from = 'jsapi';
                }else{
                    $from = 'wap';
                }
            }
            if($data['money_str']){
                $data['money_str'] = str_replace("=>","_+",$data['money_str']);
            }
            $attr = urlencode(jiami(json_encode(array('money_str'=>$data['money_str']))));
            // 积分处理
            if($data['credit']){
                $attr = urlencode(jiami(json_encode(array('credit'=>$data['credit']))));
            }
            $attributes = [
                'body'          => isset($data['subject']) ? $data['subject'] : '充值中心',
                'out_trade_no'  => "{$data['out_trade_no']}",
                'total_fee'     => "{$data['total_fee']}",
                'attach'        => $attr,//自定义参数 仅服务端异步可以接收9
            ];

            $wxPay = model('WxPay')->wxPayArouse($attributes, $from, $notifyUrl);

            if($wxPay['return_code'] === 'FAIL'){
                $this->error = $wxPay['return_msg'];
                return false;
            }

            if($this->is_pc && $wxPay['code_url']){
                if($wxPay['code_url']){
                    return $wxPay['code_url'];
                }
            }elseif($this->is_wap){
                if (strpos( $_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
                    return $wxPay;
                }else{
                    return $wxPay['mweb_url'];
                }
            }
        }
    }

    protected function lcnpay($args)
    {
        M()->startTrans();
        //修改购买记录状态
            $data['status'] = 1;
            $data['stime']  = time();
            $r_re           = M('zy_recharge')->where(array('pay_pass_num' => $args['out_trade_no']))->save($data);
            
            if (false == $r_re) {
                echo json_encode(['status' => 0, 'info' => "修改购买记录状态失败"]);
                M()->rollback();
            }
        //余额扣除
            $user       = D('ZyLearnc', 'classroom')->getUser($this->mid);
            //检查用户的余额是否够支配
            if (!$user || $args['money'] > $user['balance']) {
               echo json_encode(['status' => 0, 'info' => "你的余额不足，请及时充值"]);exit;
            }
            
            $expire             = 3600*24*30*$args['time'];
            if($args['expire'] == 'year'){
                $expire         = 3600*24*365*$args['time'];
            }
            
            if( $user['vip_type']   == $args['vip_type']){
                $user['vip_expire'] = $user['vip_expire']>time()?$user['vip_expire']+$expire:time()+$expire;
            }else{
                $user['vip_expire'] = time()+$expire;
                $user['ctime']      = time();
            }
            $user['vip_type']   = $args['vip_type'];
            $user['balance']   -= $args['money'];

            $l_re = M('zy_learncoin')->save($user);
            if (!$l_re) {
                echo json_encode(['status' => 0, 'info' => "余额扣除失败"]);
                M()->rollback();
            }
        //流水记录
            unset($data);
            $data['uid']      = $this->mid;
            $data['type']     = 0;
            $data['num']      = $args['money'];
            $data['note']     = "购买{$args['subject']}";
            $data['rel_id']   = $args['rel_id'];
            $data['rel_type'] = "zy_recharge";
            $data['ctime']    = time();
            $data['balance']  = $user['balance'];
            $f_re             = M('zy_learncoin_flow')->add($data);
            if (!$f_re) {
                echo json_encode(['status' => 0, 'info' => "流水添加失败"]);
                M()->rollback();
            }
        
        //购买成功
        if($f_re && $l_re && $r_re){
            echo json_encode(['status' => 1, 'info' => "购买成功"]);
            M()->commit();
        }
    }

    /**
     * @name 微信app支付回调
     */
    public function appWxpaySuccess(){
        //获取微信回调到服务器异步的参数
        $response = model('WxPay')->appWxNotify();
        //file_put_contents(LOG_PATH.'wxpayre_success_app_pay.txt',json_encode($response));

        //商户订单号out_tr ade_no
        if($response["return_code"] == "SUCCESS" && $response["result_code"] == "SUCCESS"){
            //获取rel_id
            $recharge = D('ZyRecharge','classroom')->where(array('pay_pass_num' => $response['out_trade_no']))->field('id,type')->find();
            if($recharge['type'] == 4){
                //取得商品id和购买数量
                $goods_info = D('GoodsOrder','mall')->where(array('rel_id'=>$recharge['id']))->field('goods_id,count')->find();

                //取得库存
                $stock = D('Goods','mall')->where(array('id'=>$goods_info['goods_id']))->getField('stock');
                $goods_info['count'] ? $stock -= $goods_info['count'] : $stock -= 0;
                $stock < 0 ? 0 : $stock;//处理库存为0的情况

                //如果剩余库存大于等于0执行存储操作
                if ($stock >= 0){
                    D('GoodsOrder','mall')->where(array('rel_id'=>$recharge['id']))->save(['pay_status'=>3]);
                    $sign =  D('Goods','mall')->where(array('id'=>$goods_info['goods_id']))->save(['stock'=>$stock]);
                }else {
                    $sign = 0;
                }
            }else{
                $sign = 1;
            }
            //库存整理成功后执行订单状态操作
            if ($sign > 0){
                D('ZyRecharge','classroom')->setNormalPaySuccess($response['out_trade_no'], $response['transaction_id'],$response['attach']);
            }
        }
    }

    /**
     * @name 微信回调
     */
    public function wxpaySuccess()
    {
        //获取微信回调到服务器异步的参数
        $response = model('WxPay')->wxNotify();
        //file_put_contents(LOG_PATH.'wxpayre_success_pay.txt',json_encode($response));

        //商户订单号
        if($response["return_code"] == "SUCCESS" && $response["result_code"] == "SUCCESS"){
            //获取rel_id
            $recharge = D('ZyRecharge','classroom')->where(array('pay_pass_num' => $response['out_trade_no']))->field('id,type')->find();
            if($recharge['type'] == 4){
                //取得商品id和购买数量
                $goods_info = D('GoodsOrder','mall')->where(array('rel_id'=>$recharge['id']))->field('goods_id,count')->find();

                //取得库存
                $stock = D('Goods','mall')->where(array('id'=>$goods_info['goods_id']))->getField('stock');
                $goods_info['count'] ? $stock -= $goods_info['count'] : $stock -= 0;
                $stock < 0 ? 0 : $stock;//处理库存为0的情况

                //如果剩余库存大于等于0执行存储操作
                if ($stock >= 0){
                    D('GoodsOrder','mall')->where(array('rel_id'=>$recharge['id']))->save(['pay_status'=>3]);
                    $sign =  D('Goods','mall')->where(array('id'=>$goods_info['goods_id']))->save(['stock'=>$stock]);
                }else {
                    $sign = 0;
                }
            }else{
                $sign = 1;
            }
            //库存整理成功后执行订单状态操作
            if ($sign > 0){
                D('ZyRecharge','classroom')->setNormalPaySuccess($response['out_trade_no'], $response['transaction_id'],$response['attach']);
            }
        }
    }

    /**
     * @name 查询支付状态
     */
    public function getPayStatus(){
        $pay_pass_num = $_POST['pay_pass_num'];
        $status_info = D('ZyRecharge','classroom')->where(['pay_pass_num'=>$pay_pass_num])->field('id,status,type')->find();

        if($status_info['type'] == 4){
            //商品信息
            $reId = $status_info['id'];
            $gid  = D('GoodsOrder','mall')->where(['rel_id'=>$reId])->getField('goods_id');
            $url  = U("mall/Goods/view",['id'=>$gid]);
        }elseif($status_info['type'] == 5){
            $url = U("home/User/credit");
        }elseif($status_info['type'] == 2){
            $url = U("home/User/account");
        }else{
            $url = U("home/User/recharge");
        }

        if($status_info['status'] == 1){
            echo json_encode(['status'=>1,'info'=>"",'data'=>$url]);exit;
        }else{
            echo json_encode(['status'=>0]);exit;
        }
    }

    protected function cardpay($arge){
        $coupon_model = D('Coupon','classroom');
        $res = $coupon_model->grantCouponByCode($arge['card_number']);

        if($res){
            $coupon_info = $coupon_model->where(['code'=>$arge['card_number']])->field('id,recharge_price')->find();
            //添加余额并加相关流水
            $learnc = D('ZyLearnc','classroom')->recharge($this->mid,$coupon_info['recharge_price']);
            if(!$learnc) {
                return false;
            }
            //D('ZyLearnc','classroom')->addFlow($this->mid, 1, $coupon_info['recharge_price'], '充值卡充值余额：' . $coupon_info['recharge_price'], $coupon_info['id'], 'coupon');
            D('ZyLearnc','classroom')->addFlow($this->mid, 1, $coupon_info['recharge_price'], '充值卡充值余额：' . $coupon_info['recharge_price'], $arge['out_trade_no'], 'zy_recharge');

            M('coupon_user')->where(['cid'=>$coupon_info['id']])->setField('status',1);

            $s['uid']   = $this->mid;
            $s['title'] = "使用充值卡充值余额成功";
            $s['body']  = "使用充值卡充值余额{$coupon_info['recharge_price']}成功";
            $s['ctime'] = time();
            model('Notify')->sendMessage($s);

            return ['status'=>1,'info'=>"充值成功",'data'=>''];
        }else{
            return ['status'=>0,'info'=>$coupon_model->getError(),'data'=>''];
        }
    }

    public function unionnu(){
        include SITE_PATH.'/api/pay/unionpay/quickpay_service.php';
        try {
            $response = new quickpay_service($_POST, quickpay_conf::RESPONSE);
            if ($response->get('respCode') != quickpay_service::RESP_SUCCESS) {
                $err = sprintf("Error: %d => %s", $response->get('respCode'), $response->get('respMsg'));
                throw new Exception($err);
            }

            $arr_ret = $response->get_args();
            $id = $arr_ret['orderNumber']-10000000;
            $qid = $arr_ret['qid'];
            $re = D('ZyRecharge','classroom');
            $result = $re->setSuccess($id, $qid);
            if($result){
                echo 'success';
            }else{
                echo 'fail';
            }
        }catch(Exception $exp) {
            exit('fail');
            //后台通知出错
            //file_put_contents('notify.txt', var_export($exp, true));
        }
    }

    public function unionru(){
        include SITE_PATH.'/api/pay/unionpay/quickpay_service.php';
        $this->assign('isAdmin', 1);
        $this->assign('jumpUrl', U('home/User/recharge'));
        try {
            $response = new quickpay_service($_POST, quickpay_conf::RESPONSE);
            if ($response->get('respCode') != quickpay_service::RESP_SUCCESS) {
                $err = sprintf("Error: %d => %s", $response->get('respCode'), $response->get('respMsg'));
                throw new Exception($err);
            }
            $arr_ret = $response->get_args();
            $id = $arr_ret['orderNumber']-10000000;
            $qid = $arr_ret['qid'];
            $re = D('ZyRecharge','classroom');
            $result = $re->setSuccess($id, $qid);
            if($result){
                $this->success('充值成功！');
            }else{
                $this->error('充值失败！');
            }
        }catch(Exception $exp) {
            $this->error('操作异常！');
            //$str .= var_export($exp, true);
            //die("error happend: " . $str);
        }
    }

    protected function unionpay($args){
        include SITE_PATH.'/api/pay/unionpay/quickpay_service.php';
        $param['transType']     = quickpay_conf::CONSUME;  //交易类型，CONSUME or PRE_AUTH
        $param['commodityName'] = $args['subject'];
        $param['orderAmount']   = $args['money']*100;        //交易金额
        $param['orderNumber']   = $args['id']+10000000; //订单号，必须唯一
        $param['orderTime']     = date('YmdHis');   //交易时间, YYYYmmhhddHHMMSS
        $param['orderCurrency'] = quickpay_conf::CURRENCY_CNY;  //交易币种，CURRENCY_CNY=>人民币
        $param['customerIp']    = get_client_ip();//客户端的IP地址
        //$param['frontEndUrl']   = SITE_URL.'/classroom/Pay/unionru';    //前台回调URL
        //$param['backEndUrl']    = SITE_URL.'/classroom/Pay/unionnu';    //后台回调URL
        $param['frontEndUrl']   = U('classroom/Pay/unionru');    //前台回调URL
        $param['backEndUrl']    = U('classroom/Pay/unionnu');    //后台回调URL
        //print_r($param);exit;
        $pay_service = new quickpay_service($param, quickpay_conf::FRONT_PAY);
        $html = $pay_service->create_html();
        header("Content-Type: text/html; charset=" . quickpay_conf::$pay_params['charset']);
        echo $html; //自动post表单
    }

    protected function getAlipayConfig($config){
        $conf = unserialize(M('system_data')->where("`list`='admin_Config' AND `key`='alipay'")->getField('value'));
        if(is_array($conf)){
            $config = array_merge($config, array(
                'partner'=>$conf['alipay_partner'],
                'key'=>$conf['alipay_key'],
                'seller_email'=> $conf['seller_email'],
            ));
        }
        return $config;
    }
}
