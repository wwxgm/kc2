<?php
namespace App\mall\Lib\Model;

use Eduline\Model;

use GuzzleHttp\Client;
/**
 * @name 积分商品模型
 * @author martinsun
 * @version v1.0
 */
class GoodsOrderModel extends Model
{
    public static $CUSTOMER;
    public static $KEY;
    public $tableName = 'goods_order'; //映射到表

    /**
     * 初始化
     */
    public function _initialize()
    {
        $config = model('Xdata')->get('admin_Config:kuaidiConfig');

        self::$CUSTOMER = $config['customer'];//公司编号
        self::$KEY      = $config['key'];// KEY

        parent::_initialize();
    }


    /**
     * @name 获取列表
     */
    public function getList(array $map, $order, $limit = 10)
    {
        $list = $this->order($order)->where($map)->findPage($limit);
        if ($list['data']) {
            $goods_model = D('Goods', 'mall');
            foreach ($list['data'] as &$v) {
                $v['goods_order_id'] = (int) $v['id'];
                $v['goods_info']     = $goods_model->getInfoByGoodsId($v['goods_id']);
                unset($v['goods_id'], $v['id'], $v['is_del']);
            }
            unset($v);
        }
        return $list;
    }

    /**
     * @name 添加兑换的商品
     */
    public function addExchangeGoods(array $info)
    {
        if (!is_array($info)) {
            return 0;
        }
        $info['ctime'] = time();
        return $this->add($info);
    }

    /**
     * @name 获取特定用户兑换商品记录
     * @uid 用户ID
     */
    public function getUserGoodsList($uid, $order, $limit = 10)
    {
        $map  = array('uid' => $uid, 'is_del' => 0,'pay_status'=>3);
        $list = $this->order($order)->where($map)->findPage($limit);
        if ($list['data']) {
            $goods_model   = D('Goods', 'mall');
            $address_model = D('Address','home');
            foreach ($list['data'] as &$v) {
                $v['price_post']     = (int)$v['price'] + (int)$v['fare'];
                $v['goods_order_id'] = (int) $v['id'];
                $v['goods_info']     = $goods_model->getInfoByGoodsId($v['goods_id']);
                $v['address_info']   = $address_model->getAddressById($v['address_id']);
                if($v['order_number']){
                    $v['order_code']     = date('YmdH',$v['ctime']).str_pad($v['id'],10,'0',STR_PAD_LEFT);
                }                
                unset($v['goods_id'], $v['id'], $v['is_del'], $v['address_id']);
            }
            unset($v);
        }
        return $list;
    }

    /**
     * 获取快递公司编码
     * @param string $code 快递单号
     * @return json 物流信息
     */
    public function getCompanyCode($code = '') {
        $client = new Client();
        $post_params = [
            'query' => [
                'num' => (string)$code,
                'key' => (string)self::$KEY,
            ]
        ];
        $res = $client->get('http://www.kuaidi100.com/autonumber/auto',$post_params);
        $res_content = $res->getBody()->getContents();
        $content = json_decode($res_content);
        $data = $this ->getOrderLogistics($content[0]->comCode,$code);
        if($data){
            $data['company'] = M('kuaidi')->where(['company_code'=>strtolower($data['com'])])->getField('name');
        }
        return $data ?: [];
    }

    /**
     * 获取快递物流信息参数列表
     * @param string $com 快递还是编码
     * @param string $code 快递单号
     * @return json 物流信息
     */
    private function getOrderLogistics($com = '' ,$code = '') {
        $client = new Client();
        // 组装数据
        $param = json_encode([
            'com' => $com,
            'num' => $code,
        ]);
        $post_params = [
            'form_params' => [
                'customer' => (string)self::$CUSTOMER,
                'sign' => (string)strtoupper(md5($param.self::$KEY.self::$CUSTOMER)),
                'param' => (string)$param,

            ]
        ];
        $res = $client->post('http://poll.kuaidi100.com/poll/query.do',$post_params);
        $res_content = $res->getBody()->getContents();
        return json_decode($res_content,true);
    }
}
