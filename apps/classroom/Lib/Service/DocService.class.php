<?php
namespace App\classroom\Lib\Service;

use Eduline\Service;

/**
 * API接口-文库
 * @author martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class DocService extends Service
{
    protected $mod = ''; //当前操作的模型

    /**
     * 初始化模型
     */
    public function _initialize()
    {
        $this->mod      = D('Doc','classroom');
        $this->mod->mid = $this->mid;
    }
    /**
     * @name 获取文库列表
     */
    public function getList()
    {
        $map['status']                                   = 1;
        (int) $this->doc_category_id && $map['category'] = (int) $this->doc_category_id;
        $this->keyword               && $map['title']    = array('like', '%' . h($this->keyword) . '%');
        $order                                           = 'ctime DESC';
        if($this->order && $this->order == 1){
            $map['is_re']                                = 1;
            $order                                       = 're_sort DESC';
        }elseif($this->order && $this->order == 'hot'){
            $order                                       = 'down_nums DESC'; 
        }
        //如果是机构--只查询机构内容
        $map['mhm_id'] = $this->mhm_id ?: 0;
        $data                                            = $this->mod->getList($map, $order, $this->count);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 获取文库分类
     */
    public function getCategory()
    {
        $cate_id = (int) $this->cate_id ?: 0;
        //如果是机构--只查询机构内容
        $mhm_id  = $this->mhm_id ?: 0;
        $list    = D('DocCategory','classroom')->getCategoryList($cate_id, $mhm_id);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 积分兑换文库
     */
    public function exchange()
    {
        if (!is_numeric($this->doc_id)) {
            return $this->parseToData(['error_code' => 400], 0, '请选择要兑换的文库', 200);
        }
        //检测是否已经兑换
        if ($this->mod->isExchange($this->mid, $this->doc_id)) {
            return $this->parseToData(['error_code' => 409], 0, '你已兑换该文库', 200);
        }
        $info = $this->mod->getDocById($this->doc_id);
        if ($info['status'] !== 1) {
            return $this->parseToData(['error_code' => 404], 0, '该文库不存在或已被删除', 200);
        }

        $this->mod->startTrans();
        //检测用户积分是否足够
        $creditModel = model('Credit');
        $account     = $creditModel->getUserCredit($this->mid);
        $score       = $account['credit']['score']['value'];
        $price       = $info['price'];
        if ($score - $price < 0) {
            return $this->parseToData(['error_code' => 409], 0, '你的积分不足', 200);
        }
        //兑换--扣除兑换者积分
        $creditModel->setUserCredit($this->mid, ['score' => -$price]);
        //兑换--添加文库作者积分
        $creditModel->setUserCredit($info['uid'], ['score' => $price]);
        $data = [
            'uid'   => $this->mid,
            'cid'   => $this->doc_id,
            'price' => $price,
        ];
        // 添加兑换的文库
        $re_add = $this->mod->addExchange($data);
        // 添加消费记录
        $re = $creditModel->addCreditFlow($this->mid, 0, $price, $this->doc_id, 'doc', '下载文库消费的积分');
        if ($re_add && $re) {
            $info['is_buy'] = 1;
            $this->mod->commit();
            return $this->parseToData($info, 1, '兑换成功', 200);
        }
        $this->mod->rollback();
        return $this->parseToData(['error_code' => 409], 0, '兑换失败', 200);
    }

    /**
     * @name 获取我的文库
     */
    public function getMyList()
    {
        $map                                             = [];
        (int) $this->doc_category_id && $map['category'] = (int) $this->doc_category_id;
        $this->keyword               && $map['title']    = array('like', '%' . h($this->keyword) . '%');
        $data                                            = $this->mod->getUserDoc($this->mid, $map);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }
}
