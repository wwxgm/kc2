<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;

/**
 *
 * @author xiewei <master@xiew.net>
 * @version 1.0
 */
class ZyRechargeModel extends Model
{

    public function __construct($name = '')
    {
        parent::__construct($name);
        //自动删除3个月前的
        $time = strtotime('-3 month');
        $this->where("status=0 AND ctime<'{$time}'")->delete();
    }
    /**
     * 判断会员级别
     * @param array $data
     * @return integer 如果大于课程vip等级返回1否则返回0
     */
    public function getUserVipLevel($uid, $vip_level)
    {
        $data = $this->where("type>0 and uid=" . $uid)->order("stime desc")->field("type")->find();
        if ($data && $data["type"] >= $vip_level) {
            return 1;
        } else {
            return 0;
        }
    }
    /**
     * 添加充值记录
     * @param array $data
     * @return integer 如果成功返回记录号
     */
    public function addRechange($data)
    {
        $data['ctime']     = time();
        $data['status']    = 0;
        $data['stime']     = 0;
        $data['pay_order'] = '';
        $data['pay_data']  = '';

        $id                = $this->add($data);
        return $id ? $id : false;
    }

    public function setSuccess($id, $order)
    {
        $data = $this->find($id);
        if (!$data) {
            return false;
        }

        if ($data['status'] == 0) {
            $data['status']    = 1;
            $data['stime']     = time();
            $data['pay_order'] = $order;
            //修改充值记录状态
            $l = D('ZyLearnc', "classroom");
            if (false !== $this->save($data)) {
                if ($data['type']) {
                    //设置VIP
                    $type = $data['type'];
                    $time = $data['vip_length'];
                    if (!$l->setVip($data['uid'], $time, $type)) {
                        return false;
                    }
                    $note = $type ? '充值年费VIP会员' : '充值普通会员';
                } else {
                    //添加学币
                    if (!$l->recharge($data['uid'], $data['money'])) {
                        return false;
                    }
                    $note = '充值学币';
                }
                $s['uid']   = $data['uid'];
                $s['title'] = "充值成功";
                $s['body']  = "成功" . $note . "，花费" . $data['money'] . "元";
                $s['ctime'] = time();
                model('Notify')->sendMessage($s);
                $l->addFlow($data['uid'], 1, $data['money'], $note, $data['id'], 'zy_rechange');
                return true;
            }

        }
        return $data['status'] == 1;
    }

    //修改购买支付记录状态
    public function setPaySuccess($pay_pass_num, $order, $status, $attach)
    {
        $recharge = M('zy_recharge')->where(array('pay_pass_num' => $pay_pass_num))->find();
        if (!$recharge) {
            return false;
        }

        if ($recharge['status'] == 1) {
            return true;
        } else {
            $data['status']    = $status;
            $data['stime']     = time();
            $data['pay_order'] = $order;
            if ($attach) {
                $data['note_wxpay'] = $attach;
            }

            //修改购买记录状态
            $rer = M('zy_recharge')->where(array('pay_pass_num' => $pay_pass_num))->save($data);
            if ($rer) {
                return true;
            } else {
                return false;
            }
        }
    }

    //充值会员/积分成功
    public function setNormalPaySuccess($pay_pass_num, $order, $attach, $is_jiemi = true)
    {
        $res = $this->setPaySuccess($pay_pass_num, $order, 1);

        if ($is_jiemi) {
            $attach = json_decode(jiemi(urldecode($attach)), true);
        }

        if ($res) {
            $recharge         = M('zy_recharge')->where(array('pay_pass_num' => $pay_pass_num))->find();
            $recharge['type'] = explode(',', $recharge['type']);
            if ($recharge['type'][0] == 3) {
                //设置VIP
                $type   = $recharge['type'][1];
                $time   = $recharge['vip_length'];
                $setVip = D('ZyLearnc', 'classroom')->setVip($recharge['uid'], $time, $type);
                if (!$setVip) {
                    return false;
                }
                $title = M('user_vip')->where('id=' . $type . ' and is_del=0')->getField('title');
                $note  = $type ? $title : '会员';
            } elseif ($recharge['type'][0] == 2) {
                $money_arr = array_filter(explode('_+', $attach['money_str']));
                $balance   = floatval($money_arr[0] + $money_arr[1]);
                //添加余额并加相关流水
                $learnc = D('ZyLearnc', 'classroom')->recharge($recharge['uid'], $balance);
                if (!$learnc) {
                    return false;
                }
                D('ZyLearnc', 'classroom')->addFlow($recharge['uid'], 1, $balance, '充值余额：' . $balance, $recharge['id'], 'zy_recharge');
                $note = '余额';
            } elseif ($recharge['type'][0] == 5) {
                //添加积分并加相关流水
                $credit = model('Credit')->recharge($recharge['uid'], $attach['credit']);
                if ($credit) {
                    $credit_flow = model('Credit')->addCreditFlow($recharge['uid'], 1, $attach['credit'], $recharge['id'], $recharge['pay_type'], '充值积分：' . $attach['credit']);
                } else {
                    return false;
                }
                $note = $attach['credit'] . '积分';
            }
            $s['uid']   = $recharge['uid'];
            if($recharge['type'][0] == 4){
                $goods_id = D('GoodsOrder','mall')->where(array('rel_id'=>$recharge['id']))->getField('goods_id');
                $goods_title = D('Goods','mall')->where(array('id'=>$goods_id))->getField('title');

                $s['title'] = "购买商品成功";
                $s['body']  = "购买商品成功：{$goods_title}，花费{$recharge['money']}元";
            } else {
                $s['title'] = "充值{$note}成功";
                $s['body']  = "成功充值{$note}，花费{$recharge['money']}元";
            }

            $s['ctime'] = time();
            model('Notify')->sendMessage($s);
            return true;
        }
        return false;
    }

    public function setThirdPartyNormalPaySuccess($pay_pass_num, $order,$attach)//setNormalPaySuccess2
    {
        $recharge_status = M('zy_recharge')->where(array('pay_pass_num' => $pay_pass_num))->getField('status');
        if ($recharge_status == 0) {
            $data['status']    = 1;
            $data['stime']     = time();
            $data['pay_order'] = $order;
            if ($attach) {
                $data['note_wxpay'] = $attach;
            }
            //修改购买记录状态
            if (false !== M('zy_recharge')->where(array('pay_pass_num' => $pay_pass_num))->save($data)) {
                return true;
            } else {
                return false;
            }
        } else if ($recharge_status == 1) {
            return true;
        } else {
            return false;
        }
    }

}
