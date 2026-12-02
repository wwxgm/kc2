<?php
namespace App\mall\Lib\Action;

use Eduline\Action;

/**
 * Eduline积分商城控制器
 * @author Ashang <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class IndexAction extends Action
{
    /**
     * Eduline积分商城首页方法
     * @return void
     */
    public function index() {
        //加载首页头部轮播广告位
        if ($this->is_pc) {
            $ad_map = array('is_active' => 1, 'display_type' => 3, 'place' => 5);
        }else{
            $ad_map = array('is_active' => 1, 'display_type' => 3, 'place' => 26);
        }
        $ad_list = M('ad')->where($ad_map)->order('display_order DESC')->find();

        //序列化广告内容
        $ad_list = unserialize($ad_list['content']);

        //最新公告
        $new_suggest = M('suggest')->where(['type'=>1])->order('ctime DESC,id DESC')->getField('content');

        $credit = model('Credit')->getUserCredit($this->mid);
        foreach ($credit['credit'] as $key => $val) {
            $credit = $val['value'];
        }
        $vip = D('ZyLearnc','classroom')->getUserVip($this->mid);

        //获取顶部分类下的所有数据
        $good_category = D('Goods')->getListForCate( array('is_best'=>1) , -1,4,0);

        //获取兑换排行榜数据
        $ranking_list =  D('Goods')->getRankGoods(8);

        //获取最新商品
        $new_goods = D('Goods')->where(array('status'=>1,'is_del'=>0))->order('ctime desc')->limit(8)->select();
        foreach ($new_goods as &$value) {
            $value['num'] = M('goods_order')->where('goods_id='.$value['id'] .' and pay_status=3')->count();
        }
        unset($value);
        $this->assign('ad_list',$ad_list);
        $this->assign('new_suggest',$new_suggest);
        $this->assign('credit',$credit);
        $this->assign('vip',$vip);
        $this->assign('good_category',$good_category);
        $this->assign('ranking_list',$ranking_list['data']);
        $this->assign('ranking',$ranking_list);
        $this->assign('new_goods',$new_goods);
        $this->display();
    }

    //首页查看更多兑换排行榜
    public function getRankingList(){
        $data =  D('Goods')->getRankGoods();

        $this->assign("data", $data['data']);
        $data['data'] = $this->fetch('ranking_list');
        echo json_encode($data);
        exit;
    }
    /*
    *获取商品列表
    */
    public function getGoodsList() {

        $data = D('Goods')->getListForCate(array() ,-1,8);
        if ($data['data']) {
            $html = $this->fetch('index_list');
        }else{
            $html="<div style=\"margin-top:20px;\">暂时没有数据。。</div>";
        }
        $data['data'] = $html;
        echo json_encode($data);
        exit;
    }
}

