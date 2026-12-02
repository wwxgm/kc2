<?php
namespace App\mall\Lib\Service;

use Eduline\Service;

/**
 * api接口-积分商城API
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class GoodsService extends Service
{
    protected $mod = ''; //当前操作的模型

    /**
     * 初始化模型
     */
    public function _initialize()
    {
        //$this->mod      = D('ZyGoods','classroom');
        $this->mod      = D('Goods', 'mall');
        $this->mod->mid = $this->mid;
    }
    /**
     * @name 获取积分商品列表
     */
    public function getList()
    {
        $map['status']                  = 1;
        //如果是机构--只查询机构内容
        $map['mhm_id'] = $this->mhm_id ?: 0;
        $this->keyword && $map['title'] = array('like', '%' . h($this->keyword) . '%');
        if ($this->goods_category) {
            $cate                  = D('GoodsCategory', 'mall')->getChildsCategory($this->goods_category);
            $cate                  = $this->getValues($cate, 'goods_category_id');
            $map['goods_category'] = ['in', $cate . $this->goods_category];
        }
        $data = $this->mod->getList($map, 'ctime desc', $this->count);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }

        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }
    /**
     * @name 递归取的多维数组的值
     */
    public function getValues($data = [], $field = [], $symbol = ',')
    {
        $field = is_array($field) ? $field : explode(',', $field);
        if (is_array($data)) {
            foreach ($data as $k => $v) {
                if (is_array($v)) {
                    $resStr .= $this->getValues($v, $field, $symbol);
                } else {
                    if ($field) {
                        in_array($k, $field) && $resStr .= $v . $symbol;
                    } else {
                        $resStr .= $v . $symbol;
                    }
                }
            }
        }
        return $resStr;
    }
    /**
     * @name 积分兑换商品
     */
    public function exchange()
    {
        if (!is_numeric($this->goods_id) || !$g_status = $this->mod->getStatusByGoodsId($this->goods_id)) {
            return $this->parseToData(['error_code' => 404], 0, '该积分商品已下架', 200);
        }
        //检测库存
        $exchange_num = (int) $this->num ?: 1;
        if (true !== $this->mod->checkGoodsNum($this->goods_id, $this->num)) {
            return $this->parseToData(['error_code' => 409], 0, '该积分商品库存不足', 200);
        }
        //检测用户积分是否足够
        $creditModel = model('Credit');
        $account     = $creditModel->getUserCredit($this->mid);
        $score       = $account['credit']['score']['value'];
        $goods_price = $this->mod->getPriceByGoodsId($this->goods_id);
        //运费
        $fare        = $this->mod->where(['id' => $this->goods_id])->getField('fare') ?: 0;
        $total_price = $exchange_num * $goods_price;
        $lastPrice   = $total_price + $fare;
        if ($score - $lastPrice < 0) {
            return $this->parseToData(['error_code' => 409], 0, '你的积分不足', 200);
        }
        if (!$this->address_id) {
            return $this->parseToData(['error_code' => 409], 0, '请选择收获地址', 200);
        }

        //兑换商品商品
        $creditModel->setUserCredit($this->mid, ['score' => -$lastPrice]);
        $data = [
            'uid'        => $this->mid,
            'sid'        => 0, //待设置
            'goods_id'   => $this->goods_id,
            'price'      => $lastPrice,
            'fare'       => $fare,
            'pay_status' => 3,
            'count'      => $exchange_num,
            'address_id' => $this->address_id,
        ];
        if ($id = D('GoodsOrder', 'mall')->addExchangeGoods($data)) {
            $map['id'] = $id;
            // 更新库存
            $this->mod->setStockDesc($this->goods_id, $exchange_num);
            $data = D('GoodsOrder', 'mall')->getList($map, 1);
            return $this->parseToData([], 1, '兑换成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '兑换失败,请重新尝试', 200);
    }
    /**
     * @name 获取兑换的商品列表
     */
    public function getMyGoodsList()
    {
        $map['uid']                     = $this->mid;
        $map['is_del']                  = 0;
        $this->keyword && $map['title'] = array('like', '%' . h($this->keyword) . '%');
        $data                           = D('GoodsOrder', 'mall')->getList($map, $this->count);
        if ($data['gtLastPage'] === true) {
            $this->exitJson((object) [], 1, '暂时没有更多积分商品');
        }
        $data['data'] ? $this->exitJson($data['data'], 1) : $this->exitJson((object) [], 1, '暂时没有积分商品');
    }
    /**
     * 获取积分商品分类
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-16
     * @return   [type]                         [description]
     */
    public function getCategory()
    {
        $cate_id = (int) $this->goods_category_id ?: 0;
        //如果是机构--只查询机构内容
        $mhm_id = $this->mhm_id ?: 0;
        $data    = D('GoodsCategory', 'mall')->getChildsCategory($cate_id, $mhm_id);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 获取首页
     */
    public function index()
    {
        $type = ['rank', 'list'];
        if (in_array($this->type, $type)) {
            $type = [$this->type];
        }
        //如果是机构--只查询机构内容
        $mhm_id = $this->mhm_id ?: 0;
        $data = [];
        foreach ($type as $v) {
            $list = [];
            switch ($v) {
                case 'rank':
                    $rank = $this->mod->getRankGoods($this->count,$mhm_id);
                    if ($rank['data'] && $rank['gtLastPage'] !== true) {
                        $list = $rank['data'];
                    }
                    break;
                case 'list':
                default:
                    //$list = $this->mod->getListForCate($this->floor_count, $this->count, $this->cate_id);
                    $map['status']                  = 1;
                    $this->keyword && $map['title'] = array('like', '%' . h($this->keyword) . '%');
                    if ($this->goods_category) {
                        $cate                  = D('GoodsCategory', 'mall')->getChildsCategory($this->goods_category);
                        $cate                  = $this->getValues($cate, 'goods_category_id');
                        $map['goods_category'] = ['in', $cate . $this->goods_category];
                    }
                    $map['mhm_id'] = $mhm_id;
                    $datas = $this->mod->getList($map, 'ctime desc', $this->count);
                    if ($datas['gtLastPage'] === true) {
                        $list = [];
                    } else {
                        $list = $datas['data'] ?: [];
                    }
            }
            $data[$v] = $list;
        }
        return $this->parseToData($data ?: [], 1, '获取成功', 200);

    }

    /**
     * @name 获取积分详情
     */
    public function getDetail()
    {
        $good_id = intval($this->goods_id);
        if ($good_id) {
            $info = $this->mod->getGoodsById($good_id);
        }
        $info ? $this->exitJson($info, 1) : $this->exitJson((object) array(), 0, '未能查询到积分商品详情');
    }

    /*
     *  获取积分支付开关配置
     * @return status 1=开启 0=关闭
     */
    public function credpayConf()
    {
        $credpay = 0;
        $payConf = model('Xdata')->get("admin_Config:payConfig");
        if(in_array('credpay',$payConf['pay'])){
            $credpay = 1;
        }
        $split_score = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        //整合状态及比例
        $credpayConf = [
            'status'      => $credpay,
            'split_score' => $split_score ? $split_score['sple_score'] : 0,
            'pay_type'    => $payConf['pay'],
        ];
        return $this->parseToData($credpayConf, 1, '积分支付开关配置获取成功', 200);
    }

    /*
     *  商品支付界面信息（支付宝、微信）
     */
    public function buyGoods()
    {
        $post     = $this->data;
        $goods_id = $post['goods_id']; // 商品id
        $uid      = $this->mid;
        $count    = $post['count'];
        $address  = $post['address_id'];
        $pay      = $post['pay'];

        //获取商品详情
        $fields = 'title,stock,price,fare';
        $good = D('Goods','mall')->where(['id' => $goods_id])->field($fields)->find();
        if (!$good) {
            return $this->parseToData(['error_code' => 400], 0, '商品信息错误', 200);
        }
        //检测地址
        if(!$address){
            return $this->parseToData(['error_code' => 400], 0, '请选择或填写地址', 200);
        }
        //检查库存
        $stock = $good['stock'];
        if($count > $stock) {
            return $this->parseToData(['error_code' => 400], 0, '仓库剩余商品数量不足', 200);
        }
        $title = $good['title'];

        $re = D('ZyRecharge','classroom');
        $pay_pass_num = thirdpartyOrderNum();
        $money = $good['price']*$count+$good['fare'];
        //$money = $post['money'];
        //获取积分兑换比例并计算
        $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $scale_arr = explode(':',$split_score['sple_score']);
        $money = ($money/$scale_arr[1])*$scale_arr[0];
        if($money != $post['money']) {
            return $this->parseToData(['error_code' => 400], 0, '商品价格计算错误', 200);
        }
        //测试实际记录金额
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if($tpay_switch['tpay_switch']){
            $money  = '0.01';
        }

        //购买订单生成成功
        $pay_id = $re->addRechange(array(
            'uid'      => $this->mid,
            'type'     => "4",
            'money'    => $money,
            'note'     => "{$this->site['site_keyword']}在线教育-购买商品：{$title}",
            'pay_type' => $pay,
            'pay_pass_num'=>$pay_pass_num,
        ));
        if(!$pay_id) {
            return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);
        }
        //添加未支付订单
        $data = array(
            'uid'        => $uid,
            'goods_id'   => $goods_id,
            'price'      => 0,
            'fare'       => 0,
            'count'      => $count,
            'address_id' => $address,
            'pay_type'   => $pay,
            'pay_price'  => $money,
            'pay_status' => 1,
        );
        // 判断是否加入订单
        $goods_order_id = D('GoodsOrder','mall')->where($data)->getField('id');
        $data['rel_id'] = $pay_id;
        if (!$goods_order_id){
            $sign = D('GoodsOrder','mall')->addExchangeGoods($data);
        }else{
            $sign = D('GoodsOrder','mall')->where(['id'=>$goods_order_id])->save($data);
        }

        if($sign != false){
            if($pay == 'alipay'){
                $pay_data['alipay'] = $this->alipay(array(
                    'out_trade_no' => $pay_pass_num,
                    'subject'      => "{$this->site['site_keyword']}在线教育-购买商品：{$title}",
                    'total_fee'    => $money,
                ), "goods");
            }elseif($pay == 'wxpay'){
                $pay_data['wxpay'] = $this->wxpay(array(
                    'out_trade_no'  => $pay_pass_num,
                    'total_fee'     => $money * 100,//单位：分
                    'subject' => "{$this->site['site_keyword']}在线教育-购买商品：{$title}",
                ), "goods");
            }
            return $this->parseToData($pay_data, 1, '请继续支付', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '订单生成失败', 200);
    }

    /*
     *  商品评论详情
     */
    public function getGoodsComment()
    {
        $map['to_comment_id']   = 0;
        $map['is_del']          = 0;
        $map['app_id']          = $this->goods_id;
        $map['app_table']       = 'goods';

        $limit = $this->limit?:20;
        $order = '`ctime` DESC';
        $list  = M('zy_comment')->where($map)->order($order)->findPage($limit);
        if($list['data']){
            /*查询子评论*/
            $comment_ids = getSubByKey($list['data'],'id');
            if($comment_ids){
                $arr = array();
                $map['to_comment_id'] = array('in',$comment_ids);
                $child = M('zy_comment')->where($map)->order($order)->select();
                foreach ($child as $key=>$val){
                    $val['uidInfo'] = model('User')->getUserInfo($val['uid']);
                    $val['ctime']   = date('Y-m-d H:i',$val['ctime']);
                    $arr[$val['to_comment_id']][] = $val;
                }
            }
            foreach ($list['data'] as $keys=>&$vals){
                $vals['uidInfo'] = model('User')->getUserInfo($vals['uid']);
                $vals['ctime']   = date('Y-m-d H:i',$vals['ctime']);
                // $vals['zan_num'] = M('zy_vote')->where(array('source_id'=>$vals['id'],'source_table_name'=>'album'))->count();
                // $is_zan = M('zy_vote')->where(array('source_id'=>$vals['id'],'source_table_name'=>'album','uid'=>$this->mid))->find();
                // $vals['is_zan'] = $is_zan ? 1 : 0;
                // $vals['zan_title'] = $is_zan ? '取消点赞' : '点赞';
                if(isset($arr[$vals['id']])){
                    $vals['child'] = $arr[$vals['id']];
                }else{
                    $vals['child'] = array();
                }
            }
            unset($vals);
            //$list['data'] = array2tree($list['data'],'id','to_comment_id','child');
            // dump($arr);
            // dump($list['data']);exit;
            // $list['username'] = getUserName($this->mid);
            // $list['userface'] = $this->mid ? getUserFace($this->mid, 'm') : THEME_URL.'/_static/images/noavatar/middle.jpg';
            // $list['user_src'] = U('home/UserShow/index','uid='.$this->mid);
            // $list['mid'] = $this->mid;
            // $list['fid'] = $fid;
        }
        return $this->parseToData($list['data']?:[], 1, 'success', 200);
    }

    /*
     *  评价商品
     */
    public function comment()
    {
        $goods_order_num = M('goods_order')->where(['uid' => $this->mid, 'goods_id' => $this->goods_id])->count();
        if ($goods_order_num <= 0) {
            return $this->parseToData(['code'=>0], 0, '请先兑换商品！', 200);
        }

        $map['to_comment_id']   = 0;
        $map['is_del']          = 0;
        $map['app_id']          = $this->goods_id;
        $map['app_table']       = 'goods';
        $map['uid']             = $this->mid;
        $is_commented  = M('zy_comment')->where($map)->find();
        if($is_commented){
            return $this->parseToData(['code'=>0], 0, '不能重复评价', 200);
        }

        $data['uid']            = $this->mid;
        $data['fid']            = 0;   //  二级评论时修改
        $data['app_id']         = $this->goods_id;
        $data['app_table']      = 'goods';
        $data['comment_id']     = 0;
        $data['to_comment_id']  = 0;   //  二级评论时修改
        // $data['info']           = $this->info;   //  二级评论使用
        $data['to_comment']     = $this->comment;
        $data['ctime']          = time();

        $re = M('zy_comment')->add($data);
        if($re){
            return $this->parseToData([], 1, '评价成功', 200);
        }
        return $this->parseToData([], 0, '评论失败', 200);
    }


}
