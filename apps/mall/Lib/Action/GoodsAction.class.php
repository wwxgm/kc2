<?php
namespace App\mall\Lib\Action;

use Eduline\Action;

/**
 * Eduline积分商城控制器
 * @author Ashang <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class GoodsAction extends Action
{
    protected $payConfig;

    /**
     * 初始化
     */
    public function _initialize()
    {
        $this->payConfig = model('Xdata')->get("admin_Config:payConfig");

        $this->assign('payConfig', $this->payConfig);
    }

    /**
     *积分商城 商城列表方法
     */
    public function index()
    {
        if ($_GET['type']) {
            $ranking_list = D('Goods')->getRankGoods();
            //dump($ranking_list);
            $this->assign('ranking_list', $ranking_list['data']);
        } else {
            $map    = "status=1 AND is_del=0 AND mhm_id=" . $this->mhm_id;
            $orders = array(
                'default'    => 'ctime DESC',
                'price_up'   => 'price ASC',
                'price_down' => 'price DESC',
                'new'        => 'ctime DESC',
            );
            $limit = 20;

            $sort_type = t($_GET['sort_type']);
            //获取分类列表
            $cate_id = t($_GET['cateId']);
            if ($cate_id > 0) {
                $cateId = explode(",", $cate_id);
            }

            $search = t($_GET['search']);
            if ($search) {
                $map .= " AND title like '%$search%'";
            }
            //判断获取分类来源
            if ($this->is_pc) {
                $good_category = D('GoodsCategory', 'mall')->getTopCategory($this->mhm_id);
                $this->assign('good_category', $good_category);
            } else {
                $cateData = model('CategoryTree')->setTable('goods_category')->getNetworkList(0,0,1,$this->mhm_id);
                $this->assign('cateData', $cateData);
            }

            if ($cateId) {
                $title = D('GoodsCategory', 'mall')->where('goods_category_id=' . end($cateId))->getField("title");
                $this->assign('title', $title);
                $this->assign('cate_id_str', $cateId);
                $selCate = M("goods_category")->where(array('pid' => $cateId[0], 'mhm_id'=>$this->mhm_id))->field("goods_category_id,title")->findALL();
                $this->assign('category_two', $selCate);
            }
            if ($cateId[1]) {
                $selChildCate = M("goods_category")->where(array('pid' => $cateId[1], 'mhm_id'=>$this->mhm_id))->field("goods_category_id,title")->findALL();
                $this->assign('category_three', $selChildCate);
            }
            $this->assign('cateId', $cateId[0]);
            $this->assign('cate_id', $cateId[1]);
            $this->assign('cate_ids', $cateId[2]);

            if ($cateId > 0) {
                $good_category = implode(',', $cateId);
                $map .= " AND fullcategorypath like '%,$good_category,%'";
            }
            if ($sort_type) {
                switch ($sort_type) {
                    case 1:
                        $map .= " AND is_best = $sort_type";
                        $order = 'best_sort desc';
                        break;
                    case hot:
                        $order = $orders[$sort_type];
                        break;
                    case price_up:
                        $order = $orders[$sort_type];
                        break;
                    case price_down:
                        $order = $orders[$sort_type];
                        break;
                    default;
                }
            }
            if ($_GET['lower']) {
                list($lower, $toper) = explode(',', $_GET['lower']);
                if ($toper && $lower >= 1) {
                    $map .= " AND (t_price >= $lower AND t_price <= $toper)";
                }
            }
            $data = D('Goods')->getList($map, $order, $limit);

            if ($data['data']) {
                $this->assign('data', $data);
                $this->assign('listData', $data['data']);
            }
        }

        //兑换比例
        $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        unset($split_score['rechange_default']);
        $sple_score       = array_filter(explode(':', $split_score['sple_score']))[1] / array_filter(explode(':', $split_score['sple_score']))[0];

        $this->assign("video", $video);
        $this->assign("guess_you_like", $guess_you_like);
        $this->assign("bestVideo", $bestVideo);
        $this->assign('sort_type', $sort_type);
        $this->assign("sple_score", $sple_score);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html         = $this->fetch('index_w3g_ajax');
            $data['data'] = $html;
            echo json_encode($data);
            exit();
        }

        $this->display();
    }

    /**
     * @name 获取商品详情
     */
    public function view()
    {
        $uid      = intval($this->mid);
        $goods_id = intval($_GET['id']);
        //获取商品详情
        $data = D('Goods')->getInfoByGoodsId($goods_id);

        //设置seo详情
        $this->seo = model('Seo')->installSeo(['_title' => $data['title'], '_keywords' => $data['info']], $this->seo);

        if (!$data['goods_id']) {
            $this->assign('jumpUrl', U('mall/Index/index'));
            $this->error('该商品不存在!');
        }
        //获取商品兑换记录
        $order      = "ctime DESC";
        $goodsOrder = D('GoodsOrder')->getList(array('goods_id' => $goods_id,'pay_status'=>3), $order);
        foreach ($goodsOrder['data'] as $key => $val) {
            $goodsOrder['data'][$key]['uname'] = getUserName($val['uid']);
            $goodsOrder['data'][$key]['ctime'] = date("Y-m-d H:i", $val['ctime']);
        }
        //获取用户收货地址
        $address = M('Address')->where(array('uid' => $uid, 'is_default' => 1, 'is_del' => 0))->field('id,location,address')->find();
        $address = $address ?: M('Address')->where(array('uid' => $uid, 'is_del' => 0))->field('id,location,address')->find();

         //兑换比例
        $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        unset($split_score['rechange_default']);
        $sple_score       = array_filter(explode(':', $split_score['sple_score']))[1] / array_filter(explode(':', $split_score['sple_score']))[0];

        $this->assign('data', $data);
        $this->assign('address', $address);
        $this->assign('goodsOrder', $goodsOrder['data']);
        $this->assign('sple_score', $sple_score);
        $this->display();
    }

    public function getAddress()
    {
        $uid        = intval($this->mid);
        $address_id = intval($_POST['address_id']);
        if ($address_id) {
            $address = D('Address', 'home')->where(array('uid' => $this->mid, 'id' => $address_id, 'is_del' => 0))->field('id,location,address')->find();
            if (!$address) {
                exit(json_encode(array('status' => '0', 'info' => '更换收货地址失败')));
            }

            exit(json_encode(array('status' => '1', 'info' => '更换收货地址成功', 'data' => $address)));
        } else {
            $address_list = D('Address', 'home')->where(array('uid' => $uid, 'is_del' => 0))->field('id,location,address')->findALL();
            $this->assign('address_list', $address_list);
            $this->display('address_list');
        }
    }

    /**
     * 评论操作
     */
    public function addComment()
    {
        $data['uid']           = $this->mid;
        $data['fid']           = intval(t($_POST['to_uid']));
        $data['app_id']        = intval(t($_POST['app_id']));
        $data['app_uid']       = intval(t($_POST['app_uid']));
        $data['app_table']     = t($_POST['app_table']);
        $data['to_comment_id'] = intval(t($_POST['to_comment_id']));

        $model = M('zy_comment');

        $goods_order_num = M('goods_order')->where(['uid' => $this->mid, 'goods_id' => $data['app_id']])->count();

        if ($goods_order_num <= 0) {
            $rtn['status'] = 0;
            $rtn['info']   = '请先兑换商品！';
            exit(json_encode($rtn));
        }

        $goods_comment_num = $model->where(['uid' => $this->mid, 'app_id' => $data['app_id'], 'app_table' => 'goods'])->count();

        if ($goods_comment_num >= $goods_order_num) {
            $rtn['status'] = 0;
            $rtn['info']   = '不能重复评论！';
            exit(json_encode($rtn));
        }

        if (!empty($data['to_comment_id'])) {
            $comment = $model->where(array('id' => $data['to_comment_id'], 'is_del' => 0))->find();
            if (empty($comment)) {
                $rtn['status'] = 0;
                $rtn['info']   = '评论内容不存在！';
                exit(json_encode($rtn));
            }
            $data['info'] = $comment['to_comment'];
        }
        $data['to_comment'] = filter_keyword(h($_POST['content']));
        $data['ctime']      = time();

        $rst = $model->add($data);

        if ($rst) {
//            $credit = M('credit_setting')->where(array('id'=>19,'is_open'=>1))->field('id,name,score,count')->find();
            //            if($credit['score'] > 0){
            //                $type = 6;
            //                $note = '商品点评获得的积分';
            //            }
            //            model('Credit')->addUserCreditRule($this->mid,$type,$credit['id'],$credit['name'],$credit['score'],$credit['count'],$note);

            $rtn['status'] = 1;
            $rtn['info']   = '评论成功！';
        } else {
            $rtn['status'] = 0;
            $rtn['info']   = '评论失败！';
        }
        exit(json_encode($rtn));
    }

    /**
     * @name 添加商品订单
     */
    public function doSaveGoods()
    {
        //查询运费
        $fare = D('Goods','mall')->where(array('id'=>$_POST['goods_id']))->getField('fare');
        $data = array(
            'uid'        => intval($this->mid),
            'goods_id'   => intval($_POST['goods_id']),
            'price'      => intval($_POST['total'])- intval($fare),
            'fare'       => intval($fare),
            'count'      => intval($_POST['count']),
            'address_id' => intval($_POST['address_id']),
            'lastPrice'  => intval($_POST['total']),
            'pay_type'   => t($_POST['pay']),
        );
        //检测地址
        $address = M('Address')->where(['id'=>$data['address_id'],'uid'=>$data['uid']])->getField('id');
        if(!$address){
            $this->error('地址信息错误');
        }
        
        $stock = D('Goods')->where(array('id' => $data['goods_id']))->getField('stock');

        if ($data['count'] > $stock) {
            exit(json_encode(array('status' => '0', 'message' => '仓库剩余商品数量不足！')));
        } else {
            $credit = model('Credit')->getUserCredit($this->mid);
            foreach ($credit['credit'] as $key => $val) {
                $credit = $val['value'];
            }

            if ($credit >= $data['lastPrice']) {
                //$credit = model('Credit')->setUserCredit($data['uid'],array('score'=>"-".$data['price']));
                $credit = model('Credit')->rmfreeze($data['uid'], $data['lastPrice']);
                if ($credit) {
                    $data['pay_status'] = 3;
                    $res   = D('GoodsOrder')->addExchangeGoods($data);
                    $id    = D('GoodsOrder')->getLastInsID();
                    $title = D('Goods')->where(array('id' => $data['goods_id']))->getField('title');
                    $note  = '购买商品' . $title;
                    model('Credit')->addCreditFlow($data['uid'], 0, $data['lastPrice'], $id, 'goods', $note);
                }
                //$datas['goods_count'] = D('GoodsOrder')->where(['goods_id'=>$data['goods_id'],'pay_status'=>3])->sum('count');
                $datas['stock']       = $stock - $data['count'];

                D('Goods')->where(array('id' => $data['goods_id']))->save($datas);
            } else {
                exit(json_encode(array('status' => '0', 'message' => '你的积分不足')));
            }
            if (!$res) {
                exit(json_encode(array('status' => '0', 'message' => '兑换失败')));
            }

            exit(json_encode(array('status' => '1', 'message' => '兑换成功','data'=>$data['goods_id'])));
        }

    }
    /**
     *@name 修改用户收货地址
     */
    public function chargeAddress()
    {
        $uid = intval($this->mid);

        $address = D('Address', 'home')->getList(array('uid' => $uid));
        //dump($address);exit;
        $this->assign('address', $address['data']);
        $this->display('address');
    }

    /**
     * @name 获取商品支付链接
     * 2018-07-05
     */
    public function getPayUrl()
    {
        $count      = intval($_POST['count']);
        $goods_id   = intval($_POST['goods_id']);
        //$address_id = intval($_POST['address_id']);

        if(!$count || !$goods_id ){
            exit(json_encode(array('status' => '0', 'message' => '参数错误，请重试！')));
        }
        $data = jiami("{$goods_id},{$count},goods");
        $pay_url = U('mall/Goods/pay',['vst'=>$data]);

        exit(json_encode(array('status' => '1', 'data' => $pay_url)));
    }

    /**
     *@name 商城订单支付
     * 2018-07-04
     */
    public function pay()
    {
        $pay_config = model('Xdata')->get("admin_Config:payConfig");

        //支付方式处理
        $payopt       = ['支付宝支付' => 'alipay', '微信支付' => 'wxpay', '积分支付' => 'credpay'];
        $payConfigKey = [];
        foreach ($pay_config['pay'] as $k => $v) {
            array_search($v, $payopt) && $payConfigKey[array_search($v, $payopt)] = $v;
        }

        if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') && in_array('wxpay',$pay_config['pay'])) {
            model('WxPay')->getWxUserInfo($_GET['code'], SITE_URL . '/pay/mall_' . $_GET['vst'] . '.html');
        }

        $vst = jiemi($_GET['vst']);
        $vst = explode(',',$vst);
        $uid      = intval($this->mid);
        $goods_id = $vst[0];
        $count    = $vst[1];
        //$address_id   = $vst[2];
        //获取商品详情
        $data = D('Goods')->getInfoByGoodsId($goods_id);

        if (!$data['goods_id']) {
            $this->assign('jumpUrl', U('mall/Index/index'));
            $this->error('该商品不存在!');
        }
        //获取用户购买商品信息
        $data['count'] = $count;
        $data['lastPrice'] = $data['price'] * $count + $data['fare'];

        //获取用户收货地址
        $ad_map = ['is_default'=>1,'uid' => $uid,'is_del' => 0];
        if($_GET['address_id']){
            $ad_map['id'] = $_GET['address_id'];
        }
        $address = M('Address')->where($ad_map)->field('id,location,address,name,phone,is_default')->find();
        unset($ad_map['is_default']);
        $address = $address ?: M('Address')->where($ad_map)->field('id,location,address,name,phone,is_default')->find();
        unset($ad_map);

        if($this->is_pc){
            $address_list = D('Address', 'home')->where(array('uid' => $uid, 'is_del' => 0,'id'=>['neq',$address['id']]))->field('id,location,address,name,phone')->findALL();
        }else{
            $address_list = D('Address', 'home')->where(array('uid' => $uid, 'is_del' => 0))->field('id,location,address,name,phone')->findALL();
        }
        //获取用户积分
        $credit = model('Credit')->getUserCreditInfo($this->mid);

        //兑换比例
        $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        unset($split_score['rechange_default']);
        $sple_score       = array_filter(explode(':', $split_score['sple_score']))[1] / array_filter(explode(':', $split_score['sple_score']))[0];

        if ($this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
            $this->assign('is_wx', true);
        }

        $this->assign('sple_score', $sple_score);
        $this->assign('split_score_pro', $split_score['sple_score']);
        $this->assign($data);
        $this->assign('address', $address);
        $this->assign('address_list', $address_list);
        $this->assign('credit', (int)$credit['score']);
        $this->assign('count', $count);
        $this->assign('payWay', $payConfigKey);
        $this->display();
    }
}
