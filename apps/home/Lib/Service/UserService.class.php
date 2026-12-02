<?php
namespace App\home\Lib\Service;

use Eduline\Service;
use Model\UserProfileModel;

/**
 * 用户信息api
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class UserService extends Service
{
    protected $error; // 存储错误提示信息

    /**
     * 按用户UID或昵称返回用户资料，同时也将返回用户的最新发布的微博
     *
     */
    public function getInfo()
    {
        $this->user_id = $this->user_id ?: $this->mid;
        //用户基本信息
        if (!$this->user_id && !$this->user_name) {
            return $this->parseToData(['error_code' => 400], 0, '用户不存在', 200);
        }
        if (!$this->user_id) {
            $data          = model('User')->getUserInfoByName($this->user_name);
            $this->user_id = $data['uid'];
        } else {
            $data = model('User')->getUserInfo($this->user_id);
            unset($data['only_login_key']);
        }
        if (empty($data)) {
            return $this->parseToData(['error_code' => 404], 0, '用户不存在', 200);
        }
        $data['sex'] = $data['sex'] == 1 ? '男' : '女';
        if (!$data['intro'] || $data['intro'] == 'null') {
            $data['intro'] = '';
        }

        $data['profile'] = model('UserProfile')->getUserProfileForApi($this->user_id);

        $profileHash              = model('UserProfile')->getUserProfileSetting();
        $data['profile']['email'] = array('name' => '邮箱', 'value' => $data['email']);
        foreach (UserProfileModel::$sysProfile as $k) {
            if (!isset($data['profile'][$k])) {
                $data['profile'][$k] = array('name' => $profileHash[$k]['field_name'], 'value' => '');
            }
        }
        //用户统计信息
        $defaultCount = array('following_count' => 0, 'follower_count' => 0, 'feed_count' => 0, 'favorite_count' => 0, 'unread_atme' => 0, 'weibo_count' => 0);
        $count        = model('UserData')->getUserData($this->user_id);
        if (empty($count)) {
            $count = array();
        }
        $data['count_info'] = array_merge($defaultCount, $count);
        //用户标签
        $data['user_tag'] = model('Tag')->setAppName('User')->setAppTable('user')->getAppTags($this->user_id);
        $data['user_tag'] = empty($data['user_tag']) ? '' : implode('、', $data['user_tag']);
        //关注情况
        $followState          = model('Follow')->getFollowState($this->mid, $this->user_id);
        $data['follow_state'] = $followState;
        //最后一条微博
        $lastFeed          = model('Feed')->getLastFeed($this->user_id);
        $data['last_feed'] = $lastFeed;
        // 判断用户是否被登录用户收藏通讯录
        $data['isMyContact'] = 0;
        if ($this->user_id != $this->mid) {
            $cmap['uid']         = $this->mid;
            $cmap['contact_uid'] = $this->user_id;
            $myCount             = D('Contact', 'contact')->where($cmap)->count();
            if ($myCount == 1) {
                $data['isMyContact'] = 1;
            }
        }
        // 判断用户是否为讲师
        $data['is_teacher'] = is_teacher($this->user_id) ? true : false;
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /**
     * 上传头像 API
     * 传入的头像变量 $_FILES['filedata']
     */
    public function uploadFace()
    {
        $dAvatar = model('Avatar');
        $dAvatar->init($this->mid); // 初始化Model用户id
        $res = $dAvatar->upload(true);
        if ($res['status'] == 1) {
            $data['picurl']   = $res['data']['picurl'];
            $data['picwidth'] = $res['data']['picwidth'];
            $scaling          = 5;
            $data['w']        = $res['data']['picwidth'] * $scaling;
            $data['h']        = $res['data']['picheight'] * $scaling;
            $data['x1']       = $data['y1']       = 0;
            $data['x2']       = $data['w'];
            $data['y2']       = $data['h'];
            $r                = $dAvatar->dosave($data);
            if ($r['status'] == 1) {
                unset($r['status']);
                $r = $r['data'];
                return $this->parseToData($r, 1, '修改头像成功', 200);
            }

            return $this->parseToData(['error_code' => 409], 0, '修改头像失败', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '不是有效的图片格式，请重新选择后上传', 200);
        }
    }

    /**
     * 关注一个用户
     */
    public function follow()
    {
        $user_id    = intval($this->data["user_id"]);
        $teacher_id = intval($this->data["teacher_id"]);
        if ((!$this->mid) || (!$user_id) || (!$teacher_id)) {
            return $this->parseToData(['error_code' => 400], 0, '关注失败', 200);
        }
        $f_mod = model('Follow');
        if ($this->mid == intval($this->data["user_id"])) {
            return $this->parseToData(['error_code' => 409], 0, '自己不能关注自己', 200);
        }

        /*$res = $f_mod->getFollowState($this->mid, $this->user_id);
        if ($res['following'] == 1) {
        return $this->parseToData([], 1, '关注成功', 200);
        } else {
        $r = $f_mod->doFollow($this->mid, $this->data["user_id"]);
        if ($r) {
        $res = $f_mod->getFollowState($this->mid, $this->user_id);
        return $this->parseToData([], 1, '关注成功', 200);
        } else {
        return $this->parseToData(['error_code' => 409], 0, $f_mod->getError(), 200);
        }
        }*/
        $res = $f_mod->doFollow($this->mid, $user_id, $teacher_id);
        if ($res) {
            return $this->parseToData([], 1, '关注成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, $f_mod->getError(), 200);
        }
    }

    /**
     * 取消关注
     */
    public function unfollow()
    {
        if (!$this->mid || !$this->user_id) {
            return $this->parseToData(['error_code' => 400], 0, '取消关注失败', 200);
        }

        $r = model('Follow')->unFollow($this->mid, $this->user_id);
        if (!$r) {
            return $this->parseToData(['error_code' => 400], 0, '取消关注失败', 200);
        }
        $res = model('Follow')->getFollowState($this->mid, $this->user_id);
        return $this->parseToData($res, 1, '取消成功', 200);
    }

    /**
     * 用户粉丝列表
     */
    public function followersList()
    {
        $this->user_id = $this->user_id ?: $this->mid;
        // 清空新粉丝提醒数字
        if ($this->user_id == $this->mid) {
            $udata = model('UserData')->getUserData($this->mid);
            $udata['new_folower_count'] > 0 && model('UserData')->setKeyValue($this->mid, 'new_folower_count', 0);
        }
        $res = model('Follow')->getFollowerListForApi($this->mid, $this->user_id, $this->since_id, $this->max_id, $this->count, $this->page);
        return $this->parseToData($res ?: [], 1, '获取成功', 200);
    }

    /**
     * 获取用户关注的人列表
     */
    public function followingList()
    {
        $this->user_id = $this->user_id ?: $this->mid;
        $res           = model('Follow')->getFollowingListForApi($this->mid, $this->user_id, $this->since_id, $this->max_id, $this->count, $this->page);
        return $this->parseToData($res ?: [], 1, '获取成功', 200);
    }

    //用户账户余额(余额，收入，积分）
    public function accountInfo()
    {
        $account['learn'] = D('ZyLearnc', 'classroom')->where(['uid' => $this->mid])->getField('balance') ?: 0;
        $account['split'] = D('ZySplit', 'classroom')->where(['uid' => $this->mid])->getField('balance') ?: 0;
        $account['score'] = M('credit_user')->where('uid = ' . $this->mid)->getField('score') ?: 0;

        return $this->parseToData($account, 1, '获取成功', 200);
    }

    /**
     * 用户账户余额流水
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function getBalanceList()
    {
        $learncoin_info = M('zy_learncoin')->where('uid = ' . $this->mid)->find();

        //选择模版
        $tab  = intval($this->tab);
        $tpls = array('integral_list');
        if (!isset($tpls[$tab])) {
            $tab = 0;
        }

        $map = array('uid' => $this->mid); //获取用户id

        $limit = intval($this->limit) ?: 5;
        $st    = t($this->st) ?: 0;
        $et    = t($this->et) ?: 0;

        if ($this->st) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($this->et) {
            $map['ctime'][] = array('lt', $et);
        }
        $data = D('ZyLearnc', 'classroom')->flowModel->where($map)->order('ctime DESC,id DESC')->findPage($limit);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        foreach ($data['data'] as $key => $value) {
            switch ($value['type']) {
                case 0:$data['data'][$key]['type'] = "消费";
                    break;
                case 1:$data['data'][$key]['type'] = "充值";
                    break;
                case 2:$data['data'][$key]['type'] = "冻结";
                    break;
                case 3:$data['data'][$key]['type'] = "解冻";
                    break;
                case 4:$data['data'][$key]['type'] = "冻结扣除";
                    break;
                case 5:$data['data'][$key]['type'] = "分成收入";
                    break;
                case 6:$data['data'][$key]['type'] = "增加积分";
                    break;
                case 7:$data['data'][$key]['type'] = "扣除积分";
                    break;
            }
        }
        $total = D('ZyLearnc', 'classroom')->flowModel->where($map)->sum('num') ?: 0;

        $flow_data['total'] = $total;
        $flow_data['list']  = $data['data'] ?: [];
        unset($data);

        $flow_data['balance'] = $learncoin_info['balance'] ?: 0;

        return $this->parseToData($flow_data, 1, '获取成功', 200);
    }

    /**
     * 账户余额配置和当前余额
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function balanceConfig()
    {
        $learncoin_info           = M('zy_learncoin')->where(['uid' => $this->mid])->find();
        $config['learncoin_info'] = $learncoin_info;
        //读取系统设置的支付方式&支付配置
        $split_score      = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $rechange_default = array_filter(explode("\r\n", $split_score['rechange_default']));
        foreach ($rechange_default as &$val) {
            $rechange_arr        = array_filter(explode('=>', $val));
            $val_arr['rechange'] = trim($rechange_arr[0]) ?: 0;
            $val_arr['give']     = trim($rechange_arr[1]) ?: 0;
            $val                 = $val_arr;
        }
        unset($val);
        $config['rechange_default'] = $rechange_default;
        $rechange_iphone            = array_filter(explode("\r\n", $split_score['rechange_iphone']));
        $iphone_config              = [];
        foreach ($rechange_iphone as $v) {
            $rechange_iphone    = array_filter(explode(':', $v));
            $item['product_id'] = trim($rechange_iphone[0]) ?: 0;
            $product_info       = array_filter(explode('=>', $rechange_iphone[1]));
            $item['rechange']   = trim($product_info[0]) ?: 0;
            $item['give']       = trim($product_info[1]) ?: 0;
            $iphone_config[]    = $item;
        }
        $config['rechange_iphone'] = $iphone_config;
        $payConfig                 = model('Xdata')->get("admin_Config:payConfig");
        $config['pay']             = $payConfig['pay'];
        $config['pay_note']        = "1元人民币=1余额";

        return $this->parseToData($config ?: [], 1, '获取成功', 200);
    }

    /**
     * 收入详情及其配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function spiltConfig()
    {
        $spilt_info           = D('ZySplit', 'classroom')->where('uid = ' . $this->mid)->find();
        $config['spilt_info'] = $spilt_info ?: (object) [];
        $card_list            = D('ZyBcard', 'classroom')->getUserBcard($this->mid, 'id,accounttype,account,accountmaster');
        if ($card_list) {
            foreach ($card_list as $key => &$val) {
                $val['card_info'] = $val['accounttype'] . " " . substr($val['account'], -4); //$val['accounttype']."(".hideStar($val['account']).")";//$val['accounttype'].substr($val['account'],-4)
            }
            unset($val);
        } else {
            $card_list = [];
            $card_info = "未绑定";
        }

        if ($card_list) {
            foreach ($card_list as $key => &$val) {
                $val['card_info'] = $val['accounttype'] . " " . substr($val['account'], -4); //$val['accounttype']."(".hideStar($val['account']).")";//$val['accounttype'].substr($val['account'],-4)
            }
            unset($val);
        }
        $config['pay_type'] = [
            ['pay_num' => 'unionpay', 'pay_type_note' => "{$card_info}", 'card_list' => $card_list],
        ];
        //支付方式判断
        $payConf = model('Xdata')->get("admin_Config:payConfig");
        if (in_array('lcnpay', $payConf['pay'])) {
            $account_balance      = M('zy_learncoin')->where('uid = ' . $this->mid)->getField('balance');
            $config['pay_type'][] = ['pay_num' => 'lcnpay', 'pay_type_note' => "当前账户余额¥{$account_balance}", 'learn_balance' => $account_balance];
        }
        if (in_array('wxpay', $payConf['pay'])) {
            $config['pay_type'][] = ['pay_num' => 'wxpay', 'pay_type_note' => ''];
        }
        if (in_array('alipay', $payConf['pay'])) {
            $alipay_info = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->field('id,account,accountmaster')->find();

            if ($alipay_info) {
                $alipay_info['accountmaster'] = hideStar($alipay_info['accountmaster']);
                $alipay_info['account']       = hideStar($alipay_info['account']);

            } else {
                $alipay_info['account'] = "";
            }
            $config['pay_type'][] = ['pay_num' => 'alipay', 'pay_type_note' => $alipay_info['account']];
        }
        //重置索引
        $config['pay_type'] = array_values($config['pay_type']);

        $recharge_intoConfig        = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $config['pay_note']         = "注：提现到余额后不能再转至银行卡或支付宝,转账比例为1：1";
        $config['withdraw_basenum'] = $recharge_intoConfig['withdraw_basenum'];

        return $this->parseToData($config, 1, '获取成功', 200);
    }

    //用户账户收入余额
    public function getSpiltList()
    {
        $spilt_info = D('ZySplit', 'classroom')->where('uid = ' . $this->mid)->find();

        $map = array('uid' => $this->mid); //获取用户id

        $limit = intval($this->limit) ?: 5;
        $st    = t($this->st) ?: 0;
        $et    = t($this->et) ?: 0;

        if ($this->st) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($this->et) {
            $map['ctime'][] = array('lt', $et);
        }
        $data = D('ZySplit', 'classroom')->flowModel->where($map)->order('ctime DESC,id DESC')->findPage($limit);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        foreach ($data['data'] as $key => $value) {
            switch ($value['type']) {
                case 0:$data['data'][$key]['type'] = "消费";
                    break;
                case 1:$data['data'][$key]['type'] = "充值";
                    break;
                case 2:$data['data'][$key]['type'] = "冻结";
                    break;
                case 3:$data['data'][$key]['type'] = "解冻";
                    break;
                case 4:$data['data'][$key]['type'] = "冻结扣除";
                    break;
                case 5:$data['data'][$key]['type'] = "分成收入";
                    break;
                case 6:$data['data'][$key]['type'] = "增加积分";
                    break;
                case 7:$data['data'][$key]['type'] = "扣除积分";
                    break;
            }
        }
        $total = D('ZySplit', 'classroom')->flowModel->where($map)->sum('num') ?: 0;

        $res['total'] = $total ?: 0;
        $res['list']  = $data['data'] ?: [];
        unset($data);
        $res['balance'] = $spilt_info['balance'] ?: 0;

        return $this->parseToData($res, 1, '操作成功', 200);

    }

    /**
     * 提现配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    protected function withdrawConfig()
    {
        $card = D('ZyBcard', 'classroom')->getUserOnly($this->mid);
        if (!$card) {
            return $this->parseToData(['error_code' => 409], 0, '请先绑定银行卡', 200);
        }
        $info_data    = D('ZyWithdraw', 'classroom')->getUnfinished($this->mid, 2);
        $data['data'] = $info_data[0];
        unset($info_data);

        $recharge_intoConfig = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $withdraw_basenum    = $recharge_intoConfig['withdraw_basenum'];

        $data['withdraw_basenum'] = $withdraw_basenum;
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * 提现记录列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function getWithdrawList()
    {
        $map['uid']   = $this->mid;
        $map['wtype'] = 2;

        $limit = intval($this->limit) ?: 5;
        $st    = t($this->st) ?: 0;
        $et    = t($this->et) ?: 0;

        if ($st) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($et) {
            $map['ctime'][] = array('lt', $et);
        }

        $data = D('ZyWithdraw', 'classroom')->order('ctime DESC')->where($map)->findPage($limit);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        $total = D('ZyWithdraw', 'classroom')->where(array('uid' => $this->mid, 'status' => 2, 'wtype' => 2))->sum('wnum');

        $flow_data['total'] = $total ?: 0;
        $flow_data['list']  = $data['data'] ?: [];
        unset($data);
        $spilt_info           = D('ZySplit', 'classroom')->where('uid = ' . $this->mid)->find();
        $flow_data['balance'] = $spilt_info['balance'] ?: 0;

        return $this->parseToData($flow_data, 1, '获取成功', 200);
    }

    //处理收入 转为余额/提现
    public function applySpiltWithdraw()
    {
        $tw_type          = t($this->type);
        $exchange_balance = floatval(t($this->exchange_balance));

        if ($tw_type == 'lcnpay') {
            //收入兑换余额
            $balance = D('ZySplit', 'classroom')->where(['uid' => $this->mid])->getField('balance');

            if ($exchange_balance < 1) {
                return $this->parseToData(['error_code' => 409], 0, '兑换的数量最少为1', 200);
            }

            if (!floatval($balance)) {
                return $this->parseToData(['error_code' => 409], 0, '您暂无可兑换的收入', 200);
            }

            unset($balance);

            if (!D('ZySplit', 'classroom')->isSufficient($this->mid, $exchange_balance)) {
                return $this->parseToData(['error_code' => 409], 0, '您的收入余额不够此次兑换的数量', 200);
            }

            //扣除分成收入
            $consume = D('ZySplit', 'classroom')->consume($this->mid, $exchange_balance);
            if (!$consume) {
                return $this->parseToData(['error_code' => 409], 0, '出错了,请稍后再试', 200);
            }
            $split_flow = D('ZySplit', 'classroom')->addFlow($this->mid, 0, $exchange_balance, '转账为余额：' . $exchange_balance, '', 'zy_learncoin_flow');

            //添加余额并加相关流水
            $learnc = D('ZyLearnc', 'classroom')->recharge($this->mid, $exchange_balance);
            if ($learnc) {
                $learnc_flow = D('ZyLearnc', 'classroom')->addFlow($this->mid, 1, $exchange_balance, '收入转账为余额：' . $exchange_balance, $split_flow, 'zy_split_balance');
                D('ZySplit', 'classroom')->flowModel->where(['id' => $split_flow])->save(['rel_id' => $learnc_flow]);
                return $this->parseToData(['status' => 1], 1, '转账成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '转账失败', 200);
            }
        } else if ($tw_type == 'unionpay') {
            //申请提现-银行卡
            $card = D('ZyBcard', 'classroom')->getUserOnly($this->mid);
            if (!$card[0]) {
                return $this->parseToData(['error_code' => 409], 0, '请先绑定银行卡', 200);
            }
            $card_id = intval($this->card_id);

            $recharge_intoConfig = model('Xdata')->get("admin_Config:rechargeIntoConfig");
            $withdraw_basenum    = $recharge_intoConfig['withdraw_basenum'];

            if ($exchange_balance < 0 || $exchange_balance < $withdraw_basenum || $exchange_balance % $withdraw_basenum != 0) {
                return $this->parseToData(['error_code' => 409], 0, "只允许提现为{$withdraw_basenum}的倍数", 200);
            }

            $result = D('ZyService', 'classroom')->applySpiltWithdraw($this->mid, $exchange_balance, $card_id);

            if (true === $result) {
                return $this->parseToData(['status' => 1], 1, '提现申请成功,请等待审核', 200);
            } else {
                switch ($result) {
                    case 1:
                        $info = "申请提现的收入余额不是系统指定的倍数，或小于0";
                        break;
                    case 2:
                        $info = "没有找到用户对应的提现银行卡/账户";
                        break;
                    case 3:
                        $info = "有未完成的提现记录，需要等待完成";
                        break;
                    case 4:
                        $info = "余额转冻结失败：可能是余额不足";
                        break;
                    case 5:
                        $info = "提现记录添加失败";
                        break;
                }
                return $this->parseToData(['error_code' => 409], 0, $info, 200);
            }
        } else if ($tw_type == 'alipay') {
            $card = D('ZyBcard', 'classroom')->getUserOnlyAliAccount($this->mid);
            if (!$card) {
                return $this->parseToData(['error_code' => 409], 0, '请先绑定支付宝', 200);
            }

            $recharge_intoConfig = model('Xdata')->get("admin_Config:rechargeIntoConfig");
            $withdraw_basenum    = $recharge_intoConfig['withdraw_basenum'];

            if ($exchange_balance < 0 || $exchange_balance < $withdraw_basenum || $exchange_balance % $withdraw_basenum != 0) {
                return $this->parseToData(['error_code' => 409], 0, "只允许提现为{$withdraw_basenum}的倍数", 200);
            }

            $result = D('ZyService', 'classroom')->applySpiltWithdraw($this->mid, $exchange_balance, $card['id']);

            if (true === $result) {
                return $this->parseToData([], 1, '提现申请成功，请等待审核', 200);
            } else {
                switch ($result) {
                    case 1:
                        $info = "申请提现的收入余额不是系统指定的倍数，或小于0";
                        break;
                    case 2:
                        $info = "没有找到用户对应的提现银行卡/账户";
                        break;
                    case 3:
                        $info = "有未完成的提现记录，需要等待完成";
                        break;
                    case 4:
                        $info = "余额转冻结失败：可能是余额不足";
                        break;
                    case 5:
                        $info = "提现记录添加失败";
                        break;
                }
                return $this->parseToData(['error_code' => 409], 0, $info, 200);
            }
        } else if ($tw_type == 'wxpay') {
            // 微信提现
            if (!$this->wx_openid || !$this->wx_nickname) {
                return $this->parseToData(['error_code' => 409], 0, '请重新授权微信提现账号', 200);
            }
            $ext_arr = [
                'wallet_code' => 1,
                'ext_data'    => [
                    'is_app'        => 1,
                    'type_text'     => '微信',
                    'account'       => $this->wx_openid,
                    'accountmaster' => $this->wx_nickname,
                ],
            ];
            $result = D('ZyService', 'classroom')->applySpiltWithdraw($this->mid, $exchange_balance, 0, 2, $ext_arr);
            if (true === $result) {
                return $this->parseToData([], 1, '提现申请成功，请等待审核', 200);
            } else {
                $info = $this->getResultText($result);
                return $this->parseToData(['error_code' => 409], 0, $info, 200);
            }
        }
    }

    protected function getResultText($result_code)
    {
        switch ($result_code) {
            case 1:
                $info = "申请提现的收入余额不是系统指定的倍数，或小于0";
                break;
            case 2:
                $info = "没有找到用户对应的提现银行卡/账户";
                break;
            case 3:
                $info = "有未完成的提现记录，需要等待完成";
                break;
            case 4:
                $info = "余额转冻结失败：可能是余额不足";
                break;
            case 5:
                $info = "提现记录添加失败";
                break;
        }
        return $info;
    }

    /**
     * 取消提现
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function cancleWithdraw()
    {
        $id = intval($this->id);
        if (!$id) {
            return $this->parseToData(['error_code' => 400], 0, '操作出错', 200);
        }
        $result = D('ZyService', 'classroom')->setWithdrawStatus($id, $this->mid, 4);
        if ($result === true) {
            return $this->parseToData([], 1, '取消成功', 200);
        }

        switch ($result) {
            case 1:
                return $this->parseToData(['error_code' => 409], 0, '设置的状态不存在', 200);
                break;
            case 2:
                return $this->parseToData(['error_code' => 409], 0, '没有找到对应的提现记录', 200);
                break;
            case 3:
                return $this->parseToData(['error_code' => 409], 0, '收入余额冻结扣除失败', 200);
                break;
            case 4:
                return $this->parseToData(['error_code' => 409], 0, '学币解冻失败', 200);
                break;
            case 5:
                return $this->parseToData(['error_code' => 409], 0, '提现记录状态改变失败', 200);
                break;
            case 6:
                return $this->parseToData(['error_code' => 409], 0, '提现已完成或已经关闭', 200);
                break;
        }
    }

    /**
     * 获取用户积分与相关配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function creditConfig()
    {
        $credit_info           = M('credit_user')->where('uid = ' . $this->mid)->find();
        $config['credit_info'] = $credit_info;
        $account['learn']      = D('ZyLearnc', 'classroom')->where(['uid' => $this->mid])->getField('balance') ?: 0;
        $account['split']      = D('ZySplit', 'classroom')->where(['uid' => $this->mid])->getField('balance') ?: 0;
        $split_score           = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $sple_score            = array_filter(explode(':', $split_score['sple_score']))[1] / array_filter(explode(':', $split_score['sple_score']))[0];

        $config['pay_type'] = [
            ['pay_num' => 'lcnpay', 'pay_type_note' => "当前余额¥{$account['learn']}", 'balance' => $account['learn']],
            ['pay_num' => 'spipay', 'pay_type_note' => "当前收入¥{$account['split']}", 'balance' => $account['split']],
            ['pay_num' => 'alipay', 'pay_type_note' => "", 'balance' => 0],
            ['pay_num' => 'wxpay', 'pay_type_note' => "", 'balance' => 0],
        ];
        //支付方式判断
        $payConf = model('Xdata')->get("admin_Config:payConfig");
        if (!in_array('lcnpay', $payConf['pay'])) {
            unset($config['pay_type'][0]);
        }
        if (!in_array('alipay', $payConf['pay'])) {
            unset($config['pay_type'][2]);
        }
        if (!in_array('wxpay', $payConf['pay'])) {
            unset($config['pay_type'][3]);
        }
        //重置索引
        $config['pay_type'] = array_values($config['pay_type']);

        $config['pay_note'] = "注：余额&收入与积分的兑换比例为 1：{$sple_score}";

        return $this->parseToData($config, 1, '获取成功', 200);
    }
    /**
     * 用户账户积分流水列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function getCreditList()
    {
        $credit_info = M('credit_user')->where('uid = ' . $this->mid)->find();

        $map = array('uid' => $this->mid); //获取用户id

        $limit = intval($this->limit) ?: 5;
        $st    = t($this->st) ?: 0;
        $et    = t($this->et) ?: 0;

        if ($this->st) {
            $map['ctime'][] = array('gt', $st);
        }
        if ($this->et) {
            $map['ctime'][] = array('lt', $et);
        }
        $data = M('credit_user_flow')->where($map)->order('ctime DESC')->findPage($limit);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        foreach ($data['data'] as $key => $value) {
            switch ($value['type']) {
                case 0:$data['data'][$key]['type'] = "消费";
                    break;
                case 1:$data['data'][$key]['type'] = "充值";
                    break;
                case 2:$data['data'][$key]['type'] = "冻结";
                    break;
                case 3:$data['data'][$key]['type'] = "解冻";
                    break;
                case 4:$data['data'][$key]['type'] = "冻结扣除";
                    break;
                case 5:$data['data'][$key]['type'] = "分成收入";
                    break;
                case 6:$data['data'][$key]['type'] = "增加积分";
                    break;
                case 7:$data['data'][$key]['type'] = "扣除积分";
                    break;
            }
        }
        $total = M('credit_user_flow')->where($map)->sum('num');

        $flow_data['total'] = $total ?: 0;
        $flow_data['list']  = $data['data'] ?: [];
        unset($data);

        $flow_data['score'] = $credit_info['score'] ?: 0;

        return $this->parseToData($flow_data, 1, '获取成功', 200);
    }

    //充值积分
    public function rechargeScore()
    {
        $type           = t($this->type);
        $exchange_score = intval(t($this->exchange_score));

        //系统设置的计算分成、余额与积分的比例值
        $split_score = model('Xdata')->get("admin_Config:rechargeIntoConfig");
        $sple_score  = array_filter(explode(':', $split_score['sple_score']))[1] / array_filter(explode(':', $split_score['sple_score']))[0];

        //需要扣除的余额/收入
        $exchange_balance = $exchange_score / $sple_score;

        if ($type == 'lcnpay') {
            $balance = D('ZyLearnc', 'classroom')->where(['uid' => $this->mid])->getField('balance');

            if ($exchange_score < 1) {
                return $this->parseToData(['error_code' => 400], 0, '充值的数量最少为1', 200);
            }

            if (!floatval($balance)) {
                return $this->parseToData(['error_code' => 409], 0, '您暂无可充值的余额', 200);
            }
            unset($balance);

            if (!D('ZyLearnc', 'classroom')->isSufficient($this->mid, $exchange_balance)) {
                return $this->parseToData(['error_code' => 409], 0, '您的余额不够此次充值的数量', 200);
            }

            //扣除账号余额
            $consume = D('ZyLearnc', 'classroom')->consume($this->mid, $exchange_balance);
            if (!$consume) {
                return $this->parseToData(['error_code' => 409], 0, '出错了,请稍后再试', 200);
            }

            $lnc_flow = D('ZyLearnc', 'classroom')->addFlow($this->mid, 0, $exchange_balance, '充值为积分：' . $exchange_score, '', 'credit_user_flow');

            //添加积分并加相关流水
            $credit = model('Credit')->recharge($this->mid, $exchange_score);
            if ($credit) {
                $credit_flow = model('Credit')->addCreditFlow($this->mid, 1, $exchange_score, $lnc_flow, 'zy_split_balance', '余额充值积分：' . $exchange_score);
                D('ZyLearnc', 'classroom')->flowModel->where(['id' => $lnc_flow])->save(['rel_id' => $credit_flow]);
                return $this->parseToData([], 1, '充值成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '充值失败', 200);
            }
        } else if ($type == 'spipay') {
            $balance = D('ZySplit', 'classroom')->where(['uid' => $this->mid])->getField('balance');

            if ($exchange_score < 1) {
                return $this->parseToData(['error_code' => 409], 0, '充值的数量最少为1', 200);
            }

            if (!floatval($balance)) {
                return $this->parseToData(['error_code' => 409], 0, '您暂无可充值的收入', 200);
            }
            unset($balance);

            if (!D('ZySplit', 'classroom')->isSufficient($this->mid, $exchange_balance)) {
                return $this->parseToData(['error_code' => 409], 0, '您的收入余额不够此次充值的数量', 200);
            }

            //扣除分成收入
            $consume = D('ZySplit', 'classroom')->consume($this->mid, $exchange_balance);
            if (!$consume) {
                return $this->parseToData(['error_code' => 409], 0, '出错了,请稍后再试', 200);
            }

            //加相关分成扣除流水
            $split_flow = D('ZySplit', 'classroom')->addFlow($this->mid, 0, $exchange_balance, '充值为积分：' . $exchange_score, '', 'credit_user_flow');

            //添加积分并加相关流水
            $credit = model('Credit')->recharge($this->mid, $exchange_score);
            if ($credit) {
                $credit_flow = model('Credit')->addCreditFlow($this->mid, 1, $exchange_score, $split_flow, 'zy_split_balance', '收入充值积分：' . $exchange_score);
                D('ZySplit', 'classroom')->flowModel->where(['id' => $split_flow])->save(['rel_id' => $credit_flow]);
                return $this->parseToData([], 1, '充值成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '充值失败', 200);
            }
        } else if ($type == 'alipay' || $type == 'wxpay') {
            if ($exchange_score < 1) {
                return $this->parseToData(['error_code' => 409], 0, '充值的数量最少为1', 200);
            }

            $re           = D('ZyRecharge', 'classroom');
            $pay_pass_num = thirdpartyOrderNum();
            $money        = $exchange_balance;

            //测试实际记录金额
            $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
            if ($tpay_switch['tpay_switch']) {
                $money = '0.01';
            }

            $id = $re->addRechange(array(
                'uid'          => $this->mid,
                'type'         => 5,
                'money'        => $money,
                'note'         => "{$this->site['site_keyword']}-积分充值：{$exchange_score}分",
                'pay_type'     => $type,
                'pay_pass_num' => $pay_pass_num,
            ));
            if (!$id) {
                return $this->parseToData(['error_code' => 409], 0, '订单生成失败', 200);
            }

            $params = [
                'out_trade_no' => $pay_pass_num,
                'total_fee'    => $money,
                'credit'       => $exchange_score,
                'subject'      => "{$this->site['site_keyword']}-积分充值",
                're_type'      => 'credit',
            ];

            if ($type == 'alipay') {
                $pay_data['alipay'] = $this->alipay($params, 'credit');
            } elseif ($type == 'wxpay') {
                $params['total_fee'] = $money * 100; //单位：分
                $pay_data['wxpay']   = $this->wxpay($params, 'credit');
            }
            return $this->parseToData($pay_data, 1, '请继续支付', 200);
        }
    }

    //IPhone内购积分验证
    public function verifyIPhoneScore()
    {
        $receipt_data = $this->receipt_data;
        return $this->IPhoneScore($receipt_data, 1);
    }

    //IPhone内购积分
    public function IPhoneScore($receipt_data, $istest = null)
    {
        $apple_receipt = $receipt_data; // 苹果内购的验证收据,由客户端传过来
        $jsonData      = json_encode(array('receipt-data' => $apple_receipt));
        $response      = $this->_httpPostData($istest, $jsonData);
        /**
         * 服务器二次验证代码
         * 21000 App Store不能读取你提供的JSON对象
         * 21002 receipt-data域的数据有问题
         * 21003 receipt无法通过验证
         * 21004 提供的shared secret不匹配你账号中的shared secret
         * 21005 receipt服务器当前不可用
         * 21006 receipt合法，但是订阅已过期。服务器接收到这个状态码时，receipt数据仍然会解码并一起发送
         * 21007 receipt是Sandbox receipt，但却发送至生产系统的验证服务
         * 21008 receipt是生产receipt，但却发送至Sandbox环境的验证服务
         */
        if ($response->status == 21007) {
            $response = $this->_httpPostData(1, $jsonData);
        } else if ($response->status == 21008) {
            $response = $this->_httpPostData(0, $jsonData);
        }
        if (intval($response->status) === 0) {
            $score  = 0;
            $in_app = $response->receipt->in_app;
            if (!is_array($in_app) || empty($in_app)) {
                return $this->parseToData(['error_code' => 409], 1, '充值失败');
            }
            // 计算充值金额
            $products        = [];
            $split_score     = model('Xdata')->get("admin_Config:rechargeIntoConfig");
            $rechange_iphone = array_filter(explode("\r\n", $split_score['rechange_iphone']));
            foreach ($rechange_iphone as $v) {
                $rechange_iphone       = array_filter(explode(':', $v));
                $product_id            = trim($rechange_iphone[0]) ?: 0;
                $product_info          = array_filter(explode('=>', $rechange_iphone[1]));
                $products[$product_id] = $product_info;
                // if ($product_id == $buy_product_id) {
                // $product_info = array_filter(explode('=>', $rechange_iphone[1]));
                // $item         = [];
                // $item[]       = trim($product_info[0]) ?: 0;
                // $item[]       = trim($product_info[1]) ?: 0;
                // $score        = array_sum($item);
                // break;
                // }
            }
            // data定义空对象
            $data  = (object) [];
            $score = 0;
            foreach ($in_app as $data) {
                if (!array_key_exists($data->product_id, $products)) {
                    continue;
                }

                $product_info = $products[$data->product_id];
                $item         = [];
                $item[]       = trim($product_info[0]) ?: 0;
                $item[]       = trim($product_info[1]) ?: 0;
                $score        = array_sum($item);
                break;
            }

            if (!$data || !$score) {
                return $this->parseToData(['error_code' => 409], 1, '充值失败');
            }
            // $data   = $in_app[0];
            // 获取购买的商品ID
            // $buy_product_id = $data->product_id;

            if (D('ZyLearnc', 'classroom')->flowModel()->where(['rel_type' => 'zy_recharge', 'rel_id' => $data->transaction_id])->count() > 0) {
                return $this->parseToData(['error_code' => 409], 0, '该订单已处理完成');
            }
            //添加余额并加相关流水
            $learnc = D('ZyLearnc', 'classroom')->recharge($this->mid, $score);
            if (!$learnc) {
                return $this->parseToData(['error_code' => 409], 0, '充值失败');
            }

            D('ZyLearnc', 'classroom')->addFlow($this->mid, 1, $score, '充值余额：' . $score, $data->transaction_id, 'zy_recharge');
            return $this->parseToData(['status' => 1], 1, '充值成功');

        }
        // else {
        //     $result = array(
        //         'status'  => 0,
        //         'message' => '购买失败 status:' . $response->status,
        //     );

        // }

        return $this->parseToData(['error_code' => 409], 1, '充值失败');
    }

    /**
     * сurl请求苹果арр_store验证地址
     * @param unknown $url
     * @param unknown $data_ string
     */

    private function _httpPostData($istest, $data_string)
    {
        if ($istest) {
            // 测试验证地址
            $url = 'https://sandbox.itunes.apple.com/verifyReceipt';
        } else {
            // 正式验证地址
            $url = 'https://buy.itunes.apple.com/verifyReceipt';
        }
        $curl_handle = curl_init();
        curl_setopt($curl_handle, CURLOPT_URL, $url);
        curl_setopt($curl_handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl_handle, CURLOPT_HEADER, 0);
        curl_setopt($curl_handle, CURLOPT_POST, true);
        curl_setopt($curl_handle, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($curl_handle, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl_handle, CURLOPT_SSL_VERIFYPEER, 0);
        $response_json = curl_exec($curl_handle);
        $response      = json_decode($response_json);
        curl_close($curl_handle);
        return $response;
    }
    //支付宝账户
    public function alipayInfo()
    {
        $alipay_info = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->field('id,account,accountmaster')->find();

        if ($alipay_info) {
            $alipay_info['account']       = hideStar($alipay_info['account']);
            $alipay_info['accountmaster'] = hideStar($alipay_info['accountmaster']);
        }

        return $this->parseToData($alipay_info ?: (object) [], 1, '获取成功', 200);
    }

    //绑定、修改支付宝账号
    public function saveAlipay()
    {
        $real_name      = t($this->real_name);
        $alipay_account = t($this->alipay_account);
        if (!$real_name) {
            return $this->parseToData(['error_code' => 400], 0, '请输入真实姓名', 200);
        }
        if (!$alipay_account) {
            return $this->parseToData(['error_code' => 400], 0, '请输入支付宝账号', 200);
        }

        $email = "/^[a-z0-9]+([._\\-]*[a-z0-9])*@([a-z0-9]+[-a-z0-9]*[a-z0-9]+.){1,63}[a-z0-9]+$/";
        if (!preg_match(\Model\ValidateModel::get('phone'), $alipay_account) && !preg_match($email, $alipay_account)) {
            return $this->parseToData(['error_code' => 409], 0, '请输入正确的支付宝账号', 200);
        }

        $data['uid']           = $this->mid;
        $data['account']       = $alipay_account;
        $data['accountmaster'] = $real_name;
        $data['accounttype']   = "alipay";

        $is_bond = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->getField('id');

        if (!$is_bond) {
            $res = D('ZyBcard', 'classroom')->add($data);
        } else {
            $res = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->save($data);
        }
        if ($res) {
            return $this->parseToData([], 1, '绑定成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '绑定失败', 200);
        }
    }

    //删除绑定支付宝账号
    public function doBondAlipay()
    {
        $bond = D('ZyBcard', 'classroom')->where(['uid' => $this->mid, 'accounttype' => 'alipay'])->delete();

        if ($bond) {
            return $this->parseToData([], 1, '解绑成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '解绑失败', 200);
        }
    }

    /**
     * 获取支持添加的银行卡数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-29
     * @return   [type]                         [description]
     */
    public function getBankList()
    {
        $data = D('ZyBcard', 'classroom')->getBanks();
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    //银行卡列表
    public function bankCardList()
    {
        $card_list = D('ZyBcard', 'classroom')->getUserBcard($this->mid, 'id,accounttype,account,accountmaster');
        if ($card_list) {
            foreach ($card_list as $key => &$val) {
                $val['card_info_endnum'] = substr($val['account'], -4);
                $val['card_info_abb']    = hideStar($val['account']);
            }
            unset($val);
        }

        return $this->parseToData($card_list ?: [], 1, '获取成功', 200);
    }

    //添加银行卡方法
    public function addBankCard()
    {
        $id            = intval($this->data['id']);
        $account       = $this->data['account']; //获取银行卡号
        $accountmaster = $this->data['accountmaster']; //获取姓名
        $accounttype   = $this->data['accounttype']; //获取账号类型
        $bankofdeposit = $this->data['bankofdeposit']; //开户行地址
        $location      = $this->data['location']; //省市区名称
        $province      = $this->data['province']; //省ID
        $city          = $this->data['city']; //市ID
        $area          = $this->data['area']; //区ID
        $tel_num       = $this->data['tel_num']; //获取银行预留手机号
        $userAuthInfo  = D('user_verified')->where('verified=1 AND uid=' . $this->mid)->find();

        if ($account == "") {
            return $this->parseToData(['error_code' => 400], 0, '请输入账号', 200);
        }

        if ($accountmaster == "") {
            return $this->parseToData(['error_code' => 400], 0, '请输入开户姓名', 200);
        }

        if (strlen($account) < 16) {
            return $this->parseToData(['error_code' => 400], 0, '银行卡号不合法', 200);
        }

        if ($accounttype == "") {
            return $this->parseToData(['error_code' => 400], 0, '银行卡类型不合法', 200);
        }

        $card_count = D('ZyBcard', 'classroom')->where(array('uid' => $this->mid, 'is_school' => 0, 'accounttype' => ['neq', 'alipay']))->field('id')->count();
        if ($card_count >= 10) {
            return $this->parseToData(['error_code' => 409], 0, '最多绑定10张银行卡', 200);
        }

        if (empty($id)) {
            $res = M("zy_bcard")->where(['account' => $account, 'uid' => $this->mid])->find();

            if ($res) {
                return $this->parseToData(['error_code' => 409], 0, '该账号已存在,请重新输入', 200);
            }
        }
        if (!preg_match(\Model\ValidateModel::get('phone'), $tel_num)) {
            return $this->parseToData(['error_code' => 400], 0, '手机号不合法', 200);
        }

        $res = M("zy_bcard")->where(['account' => $account, 'uid' => $this->mid])->find();
        if ($res) {
            return $this->parseToData(['error_code' => 409], 0, '该账号已存在,请重新输入', 200);
        }

        $data = array(
            'account'       => $account,
            'accountmaster' => $accountmaster,
            'accounttype'   => $accounttype,
            'bankofdeposit' => $bankofdeposit,
            'location'      => $location,
            'province'      => $province,
            'city'          => $city,
            'area'          => $area,
            'tel_num'       => $tel_num,
            'uid'           => $this->mid,
        );

        $res = M('ZyBcard')->add($data);

        if ($res) {
            return $this->parseToData([], 1, '绑定成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '绑定失败', 200);
    }

    //解绑银行卡
    public function deleteBankCard()
    {
        $id = intval($this->id);

        $bond = D('ZyBcard', 'classroom')->where(['id' => $id, 'uid' => $this->mid, 'accounttype' => ['neq', 'alipay']])->delete();

        if ($bond) {
            return $this->parseToData([], 1, '解绑成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '解绑失败', 200);
        }
    }

    //修改用户资料
    public function saveUserInfo()
    {
        $uname = filter_keyword(t($this->data['uname']));
        $sex   = intval($this->data['sex']) ? intval($this->data['sex']) : 1;
        $intro = filter_keyword(t($this->data['intro']));
        if ($uname == "") {
            return $this->parseToData(['error_code' => 400], 0, '请输入用户名', 200);
        }

        if (strlen($uname) < 4) {
            return $this->parseToData(['error_code' => 400], 0, '用户名不合法', 200);
        }

        $res = M('user')->where(array('uname' => $uname, array('uid' => array('neq', $this->mid))))->find();
        if ($res) {
            return $this->parseToData(['error_code' => 409], 0, '此用户名已被使用', 200);
        }
        // 小程序 地区修改
        if ($this->region) {
            $region                                = explode(' ', $this->region);
            $province                              = model('Area')->where(['title' => $region[0]])->getField('area_id');
            $region[0] == $region[1] && $region[1] = '市辖区';
            $city                                  = model('Area')->where(['title' => $region[1], 'pid' => $province])->getField('area_id');
            $area                                  = model('Area')->where(['title' => $region[2], 'pid' => $city])->getField('area_id');
            $map['location']                       = $this->region;
            $map['province']                       = $province;
            $map['city']                           = $city;
            $map['area']                           = $area;
        }
        $map['uname'] = $uname;
        $map['sex']   = $sex;
        $map['intro'] = $intro;
        $id           = M('user')->where(array('uid' => $this->mid))->save($map);
        if ($id !== false && $this->region) {
            $user = M('user')->where(['uid' => $this->mid])->find();
            unset($user['password'], $user['login_salt']);
            // 头像
            $user['userface'] = getUserFace($user['uid'], 'm');
            // token
            $token                      = M('login')->where(['type' => 'location', 'uid' => $this->mid])->find();
            $user['oauth_token']        = $token['oauth_token'];
            $user['oauth_token_secret'] = $token['oauth_token_secret'];
            // 去缓存
            model('User')->cleanCache($this->mid);
            return $this->parseToData($user, 1, '修改成功', 200);
        } else if ($id !== false) {
            model('User')->cleanCache($this->mid);
            return $this->parseToData([], 1, '修改成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '修改失败', 200);
        }
    }

    //用户统计接口
    public function getUserCount()
    {
        //获取用户id
        $userid = intval($this->data['uid']) ? intval($this->data['uid']) : $this->mid;
        //获取我购买的课程总数
        $data['videocont']     = (int) D('ZyOrderCourse', 'course')->where(array('uid' => $this->mid, 'is_del' => 0))->count(); //加载我购买的课程总数
        $data['wdcont']        = (int) M('ZyWenda')->where(array('uid' => $this->mid, 'is_del' => 0))->count(); //加载我的问答数量
        $data['note']          = (int) M('ZyNote')->where(array('uid' => $this->mid))->count(); //加载笔记总数
        $data['follow']        = (int) M('UserFollow')->where(array('uid' => $userid))->count(); //加载关注数量
        $data['fans']          = (int) M('UserFollow')->where(array('fid' => $userid))->count(); //加载关注数量
        $data['collect_video'] = (int) M('zy_collection')->where(array('uid' => $userid, 'source_table_name' => 'zy_video'))->count(); //我收藏的课程
        $data['collect_album'] = (int) M('zy_collection')->where(array('uid' => $userid, 'source_table_name' => 'album'))->count(); //我收藏的班级
        $data['card']          = (int) M('zy_bcard')->where('uid=' . $this->mid)->count(); //我的银行卡
        $intr                  = M('user')->where('uid=' . $this->mid)->getField('intro'); //我的简介
        $data['intr']          = ($intr && $intr != 'null') ? $intr : '你什么都还没说哦';
        $data['balance']       = intval(M('zy_learncoin')->where('uid=' . $this->mid)->getField('balance')); //我的余额
        //未读评论数量
        $data['no_read_comment'] = (int) M('ZyComment')->where(array('fid' => $this->mid, 'is_del' => 0, 'is_read' => 0))->count();
        //未读系统消息数量
        $data['no_read_notify'] = (int) M('notify_message')->where(array('uid' => $this->mid, 'is_read' => 0))->count();
        //未读私信数量
        // $data['no_read_message'] = intval(M('notify_message')->where('uid=' . $this->mid . ' and is_read=0')->count());
        // $data['no_read_message'] = intval ( M('message_member')->where( array('member_uid'=>$this->mid,'is_del'=>0) )->sum('new') );
        $data['no_read_message'] = (int) model('Message')->getUnreadMessageCount($this->mid);
        //获取用户剩余积分
        $credit        = model('Credit')->getUserCredit($userid);
        $data['score'] = $credit['credit']['score']['value'] ?: 0;
        if ($data) {
            return $this->parseToData($data, 1, '获取成功', 200);
            $this->exitJson($data);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '没有获取到相应的数据', 200);
        }
    }
    //获取最近访客
    public function getUserVisitor()
    {
        $this->mid = intval($this->data['uid']) ? intval($this->data['uid']) : $this->mid;
        $data      = M('ZyUserVisitor')->where(array('fuid' => $this->mid))->limit(5)->select();
        foreach ($data as &$val) {
            $val['userinfo'] = model('User')->getUserInfo($val['uid']);
        }
        unset($val);
        $this->exitJson($data);
    }

    /**
     * @name 添加用户学习记录
     */
    public function addRecord()
    {
        $map = [
            'uid'  => $this->mid,
            'vid'  => (int) $this->vid,
            'sid'  => (int) $this->sid,
            'type' => (int) $this->type,
        ];
        $data = [
            'time'  => intval($this->time) ?: 0,
            'ctime' => time(),
        ];
        if (!$map['vid'] || !$map['sid']) {
            return $this->parseToData(['error_code' => 400], 0, '请指定学习的课程与章节', 200);
        }
        if ($this->totaltime) {
            $totaltime = (int) $this->totaltime; //视频总时长
        }

        //特殊用户不需要顺序学习限制（管理员，机构管理员，讲师）
        $video_data = D('ZyVideo')->where('id=' . $map['vid'])->field('teacher_id,mhm_id,is_order')->find();
        $tuid       = M('zy_teacher')->where('id =' . $video_data['teacher_id'])->getField('uid');
        if ($this->open_school) {
            $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $data['uid']) || ($tuid == is_teacher($this->mid)) || ($video_data['mhm_id'] == is_school($this->mid)));
        } else {
            $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $data['uid']) || ($tuid == is_teacher($this->mid)));
        }

        //有序播放模式解锁操作
        if ($video_data['is_order'] == 1 && $is_true == false) {
            //判断是否可以解锁下一课时
            if ($map['type'] == 1 || $map['type'] == 2 || $map['type'] == 5) {
                $percentum = M('zy_video_section')->where(['zy_video_section_id' => $map['sid']])->getField('percentum');
                if ($percentum == 0) {
                    if ($data['time'] > $totaltime - 4) {
                        $data['finish'] = 1;
                    }
                } else {
                    if (round($data['time'] / $totaltime, 2) >= $percentum / 100) {
                        $data['finish'] = 1;
                    }
                }
            } else {
                $data['finish'] = 1;
            }
        }

        $id = M('learn_record')->where($map)->getField('id');
        if ($id) {
            $res = M('learn_record')->where($map)->save($data);
        } else {
            $id = $res = M('learn_record')->add(array_merge($map, $data));
        }
        if ($res) {
            return $this->parseToData([], 1, '添加记录成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '添加记录失败', 200);
    }

    /**
     * @name 获取学习记录
     */
    public function getRecordList()
    {
        $map['is_del'] = 0;
        $map['uid']    = $this->mid;
        if ($this->learn_time == 1) {
            $map['ctime'] = ['egt', time() - 86400 * 3];
        } else if ($this->learn_time == 2) {
            $map['ctime'] = ['lt', time() - 86400 * 3];
        }
        //是否完成判断
        if ($this->status == 1) {
            $map['learnfinish'] = 0;
        }
        $data = M('learn_record')->where($map)->order('ctime desc')->findPage($this->count);
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        if ($data['data']) {
            foreach ($data['data'] as &$v) {
                $v['sid']           = (int) $v['sid'];
                $v['vid']           = (int) $v['vid'];
                $v['record_id']     = (int) $v['id'];
                $v['video_info']    = $this->_videoInfo($v['vid']);
                $v['video_section'] = $this->_getSessionInfo($v['sid'], $v['video_info']['type']);
                unset($v['id'], $v['uid'], $v['is_del']);
            }
            unset($v);
        }

        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }

    /*
     * @name 批量删除学习记录
     */
    public function deleteRecord()
    {
        $ids = trim(t($this->sid), ",");
        if ($ids == "") {
            $ids = t($this->sid);
        }
        $where = array(
            'id' => array('in', $ids),
        );
        $where['uid']   = $this->user_id ?: $this->mid;
        $data['is_del'] = 1;
        $res            = M('learn_record')->where($where)->save($data);
        if ($res) {
            return $this->parseToData([], 1, '删除记录成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '删除记录失败', 200);
    }

    /**
     * @name 获取课程的信息
     */
    private function _videoInfo($video_id = 0)
    {
        $data = [];
        if ($video_id) {
            static $video_list;
            if (isset($video_list[$video_id])) {
                $data = $video_list[$video_id];
            } else {
                $map['id']     = $video_id;
                $data          = D('ZyVideo', 'course')->where($map)->field('video_title,cover,type')->find();
                $data['cover'] = getCover($data['cover'], 280, 160);
                // 处理数据
                /*$data['video_score']         = round($data['video_score'] / 20); // 四舍五入
                $data['vip_level']           = intval($data['vip_level']);
                $data['reviewCount']         = D('ZyReview', 'classroom')->getReviewCount(1, intval($data['id']));
                $data['video_category_name'] = getCategoryName($data['video_category'], true);
                $data['cover']               = getCover($data['cover'], 280, 160);
                $data['iscollect']           = D('ZyCollection', 'classroom')->isCollect($data['id'], 'zy_video', intval($this->mid));
                $data['follower_count']      = (int) D('ZyCollection', 'classroom')->where(['source_table_name' => 'zy_video', 'source_id' => $data['id']])->count() ?: 0;
                $data['mz_price']            = getPrice($data, $this->mid, true, true);
                $data['isSufficient']        = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $data['mz_price']['price']);
                $data['isBuy']               = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $video_id) ? 1 : 0;
                $data['is_play_all']         = ($data['isBuy'] || floatval($data['mz_price']['price']) <= 0) ? 1 : 0;
                if ($this->open_school) {
                $data['school_info'] = D('School', 'school')->getSchoolInfoById($data['mhm_id']);
                }*/
                $video_list[$video_id] = $data;
            }
        }
        return $data;
    }

    /**
     * @name 获取视频章节信息
     */
    private function _getSessionInfo($sid = 0, $type = 0)
    {
        $data = [];
        if ($sid) {
            static $session_list;
            if (isset($session_list[$sid])) {
                $data = $session_list[$sid];
            } else {
                // $data                  = D('VideoSection', 'course')->setTable('zy_video_section')->getCategoryInfo($sid);
                // $data['video_address'] = M('zy_video_data')->where('status =1 and is_del=0 and id=' . $data['cid'])->getField('video_address') ?: '';
                $sec_model = M('zy_video_section');
                $sec       = $sec_model->where(array('zy_video_section_id' => $sid))->field('pid,title,vid')->find();
                //查询科目数据
                if ($type == 6) {
                    $top_id           = D('VideoSection', 'course')->setTable('zy_video_section')->getTopSectionId($sec['vid'], $sid);
                    $data['top_cate'] = $sec_model->where(array('zy_video_section_id' => $top_id))->getField('title') ?: '';
                } else {
                    $data['top_cate'] = '';
                }
                //拼接章节分类
                $next_cate         = $sec_model->where(array('zy_video_section_id' => $sec['pid']))->getField('title');
                $data['next_cate'] = $next_cate ? ($next_cate . ' | ' . $sec['title']) : $sec['title'];
                //判断是否显示科目
                if ($data['top_cate'] == $data['next_cate']) {
                    $data['top_cate'] = '';
                }
            }
        }
        return $data;
    }

    /**
     * @name 获取我创建的小组信息
     */
    public function getGroupList()
    {
        $this->user_id = $this->user_id ?: $this->mid;

        $map['uid']    = $this->user_id;
        $map['is_del'] = 0;
        $group         = M('group')->where($map)->order('ctime desc')->findpage(9);

        foreach ($group['data'] as $key => $val) {
            $group['data'][$key]['logo'] = $this->logo_path_to_url($val['logo']);
            $group['data'][$key]['cid0'] = M('group_category')->where('id =' . $val['cid0'])->getField('title');
        }
        return $group['data'];
    }

    /**
     * @name 获取我加入的小组信息
     */
    public function getJoinGroupList()
    {
        $this->user_id = $this->user_id ?: $this->mid;
        $map['uid']    = $this->user_id;
        $map['status'] = 1;
        $map['level']  = ['gt', 1];

        $gids = M('group_member')->where($map)->field('gid')->findAll();
        $gid  = getSubByKey($gids, 'gid');

        $mapGroup['is_del'] = 0;
        $mapGroup['id']     = ['in', $gid];
        $group              = M('group')->where($mapGroup)->order('ctime desc')->findpage(9);
        foreach ($group['data'] as $key => $val) {
            $group['data'][$key]['logo'] = $this->logo_path_to_url($val['logo']);
            $group['data'][$key]['cid0'] = M('group_category')->where('id =' . $val['cid0'])->getField('title');
        }
        return $group['data'];
    }

    private function logo_path_to_url($save_path, $width = 186, $height = 186)
    {
        $path = getImageUrl($save_path, $width, $height, true);
        if ($save_path != 'default.png') {
            return $path;
        } else {
            return SITE_URL . '/apps/group/_static/images/default.png';
        }

    }

    //所有会员等级
    public function getUserVipList()
    {
        $map['is_del'] = 0;
        $vip_data      = M('user_vip')->where($map)->order('sort asc')->select();
        foreach ($vip_data as &$value) {
            $value['cover'] = getCover($value['cover'], 100, 100);
        }
        unset($value);
        return $this->parseToData($vip_data, 1, '获取成功', 200);
    }

    //获取当前用户vip等级
    public function getUserVip()
    {
        $user_vip_data = M('zy_learncoin')->where(array('uid' => $this->mid))->find();
        unset($user_vip_data['balance']);
        unset($user_vip_data['frozen']);

        $vip_info                      = M('user_vip')->where('is_del=0 and id=' . $user_vip_data['vip_type'])->find();
        $user_vip_data['vip_type_txt'] = $vip_info['title'] ?: "开通会员";
        $user_vip_data['cover']        = getCover($vip_info['cover'], 100, 100);

        return $this->parseToData($user_vip_data, 1, '获取成功', 200);
    }

    //获取最新的会员用户
    public function getNewUserVipList()
    {
        $limit    = $this->limit ?: 6;
        $vip_uids = M('zy_learncoin')->where(['vip_type' => ['neq', 0], 'vip_expire' => ['egt', time()]])->order('ctime desc')->limit($limit)->field('uid')->findAll();
        // $vip_uid  = array_filter(getSubByKey($vip_uid, 'uid'));
        if ($vip_uids) {
            $list = [];
            foreach ($vip_uids as $v) {
                $item                       = model('User')->where(['uid' => $v['uid']])->field('uid,uname')->find();
                $item['user_head_portrait'] = getUserFace($value['uid'], 'm') ?: model('User')->getUserInfo($v['uid'])['avatar_middle'];
                $list[]                     = $item;
            }

            $vip_uids = $list;
        }

        return $this->parseToData($list ?: [], 1, '获取成功', 200);

        // $vip_user = model('User')->where(['uid' => ['in', $vip_uid]])->limit($limit)->field('uid,uname')->select();
        // foreach ($vip_user as $key => $value) {
        //     $vip_user[$key]['user_head_portrait'] = getUserFace($value['uid'], 'm');
        // }

        // return $this->parseToData($vip_user ?: [], 1, '获取成功', 200);
    }

    //充值
    public function rechargeBalance()
    {
        $pay_list = array('alipay', 'unionpay', 'wxpay', 'cardpay');
        if (!in_array($this->pay_for, $pay_list)) {
            return $this->parseToData(['error_code' => 400], 0, '支付方式错误', 200);
        }

        $money_str = t($this->data['money']);
        $money     = array_filter(explode('=>', $money_str))[0] ?: 0;

        if ($this->pay_for != 'cardpay' && $money <= 0) {
            return $this->parseToData(['error_code' => 400], 0, '请选择或填写充值金额', 200);
        }

        $re           = D('ZyRecharge', 'classroom');
        $pay_pass_num = thirdpartyOrderNum();

        if ($this->pay_for == 'cardpay') {
            $note = "{$this->site['site_keyword']}-余额充值：充值卡 " . t($this->card_number);

            $coupon_info = D('Coupon', 'classroom')->where(['code' => t($this->card_number)])->field('id,type,coupon_type')->find();

            if ($coupon_info['coupon_type'] != 1) {
                return $this->parseToData(['error_code' => 400], 0, '该卡券不属于实体卡', 200);
            }
            if ($coupon_info['type'] != 4) {
                return $this->parseToData(['error_code' => 400], 0, '该卡券不为充值卡', 200);
            }
        } else {
            $note = "{$this->site['site_keyword']}-余额充值：{$money_str}元";
        }

        //测试实际记录金额
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if ($tpay_switch['tpay_switch']) {
            $money = '0.01';
        }

        //添加充值记录
        $pay_id = $re->addRechange(array(
            'uid'          => $this->mid,
            'type'         => 2,
            'money'        => $money,
            'note'         => $note,
            'pay_type'     => $this->pay_for == 'wxpay' ? 'app_wxpay' : $this->pay_for,
            'pay_pass_num' => $pay_pass_num,
        ));
        if (!$pay_id) {
            //$pay_id === false
            return $this->parseToData(['error_code' => 400], 0, '操作异常', 200);
        }

        $pay_for = in_array($this->pay_for, array('alipay', 'wxpay', 'cardpay')) ? [$this->pay_for] : ['alipay', 'wxpay', 'cardpay'];
        foreach ($pay_for as $p) {
            switch ($p) {
                case "alipay":
                    $pay_data['alipay'] = $this->alipay(array(
                        'out_trade_no' => $pay_pass_num,
                        'total_fee'    => $money,
                        'subject'      => "{$this->site['site_keyword']}-余额充值",
                        'money_str'    => $money_str,
                    ), 'account');
                    break;
                case "wxpay":
                    $pay_data['wxpay'] = $this->wxpay([
                        'out_trade_no' => $pay_pass_num,
                        'total_fee'    => $money * 100,
                        'subject'      => "{$this->site['site_keyword']}-余额充值",
                        'money_str'    => $money_str,
                    ], 'account');
                    break;
                case 'cardpay':
                    $res = $this->cardpay([
                        'out_trade_no' => $pay_pass_num,
                        'card_number'  => t($this->card_number),
                        'subject'      => "{$this->site['site_keyword']}-充值卡充值余额",
                    ], 'account');
                    if ($res === true) {
                        return $this->parseToData((object) [], 1, '充值成功', 200);
                    } else {
                        return $this->parseToData(['error_code' => 409], 0, $res, 200);
                    }
                    break;
            }
        }

        return $this->parseToData($pay_data, 1, '请完成支付', 200);
    }

    //充值
    public function rechargeVip()
    {
        $pay_list = array('alipay', 'unionpay', 'wxpay', 'lcnpay');
        if (!in_array($this->pay_for, $pay_list)) {
            return $this->parseToData(['error_code' => 400], 0, '支付方式错误', 200);
        }

        $type = intval($this->user_vip);

        $vip = M('user_vip')->where('id=' . $type)->find();

        $vip_type_time = $this->vip_type_time;
        $vip_time      = $this->vip_time >= 1 ? $this->vip_time : 1;
        if ($vip_type_time == 'year') {
            $vip_length      = "+{$vip_time} year";
            $real_money      = $money      = $vip['vip_year'] * $vip_time;
            $vip_length_info = "{$vip_time}年";
        } else {
            $vip_length      = "+{$vip_time} month";
            $real_money      = $money      = $vip['vip_month'] * $vip_time;
            $vip_length_info = "{$vip_time}月";
        }

        $re           = D('ZyRecharge', 'classroom');
        $pay_pass_num = thirdpartyOrderNum();

        //测试实际记录金额
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if ($tpay_switch['tpay_switch']) {
            $money = '0.01';
        }

        $id = $re->addRechange(array(
            'uid'          => $this->mid,
            'type'         => "3,{$type}",
            'vip_length'   => $vip_length,
            'money'        => $money,
            'note'         => "{$this->site['site_keyword']}-{$vip['title']}充值+$vip_length_info",
            'pay_type'     => $this->pay_for == 'wxpay' ? 'app_wxpay' : $this->pay_for,
            'pay_pass_num' => $pay_pass_num,
        ));
        if (!$id) {
            return $this->parseToData(['error_code' => 400], 0, '操作异常', 200);
        }

        if ($this->pay_for == 'alipay') {
            $pay_data['alipay'] = $this->alipay(array(
                'out_trade_no' => $pay_pass_num,
                'subject'      => "{$this->site['site_keyword']}-{$vip['title']}充值",
                'total_fee'    => $money,
            ), 'vip');
        } elseif ($this->pay_for == 'unionpay') {
            $this->unionpay(array(
                'out_trade_no' => $pay_pass_num,
                'money'        => $money,
                'subject'      => "{$this->site['site_keyword']}-{$vip['title']}充值",
            ), 'vip');
        } elseif ($this->pay_for == 'wxpay') {
            $pay_data['wxpay'] = $this->wxpay(array(
                'out_trade_no' => $pay_pass_num,
                'total_fee'    => $money * 100, //单位：分
                'subject'      => "{$this->site['site_keyword']}-{$vip['title']}充值",
            ), 'vip');
        } elseif ($this->pay_for == 'lcnpay') {
            $pay_data['lcnpay'] = $this->lcnpay(array(
                'out_trade_no' => $pay_pass_num,
                'money'        => $real_money,
                'subject'      => "{$this->site['site_keyword']}-{$vip['title']}充值",
                'rel_id'       => $id,
                'vip_type'     => $type,
                'expire'       => $vip_type_time,
                'time'         => $vip_time,
            ));
            if ($pay_data['lcnpay'] === true) {
                return $this->parseToData((object) [], 1, '购买成功', 200);
            } else if ($pay_data['lcnpay'] == 1001) {
                return $this->parseToData(['error_code' => 409], 0, '修改购买记录状态失败', 200);
            } else if ($pay_data['lcnpay'] == 1002) {
                return $this->parseToData(['error_code' => 409], 0, '你的余额不足，请及时充值', 200);
            } else if ($pay_data['lcnpay'] == 1003) {
                return $this->parseToData(['error_code' => 409], 0, '余额扣除失败', 200);
            } else if ($pay_data['lcnpay'] == 1004) {
                return $this->parseToData(['error_code' => 409], 0, '流水添加失败', 200);
            }

        }
        return $this->parseToData($pay_data, 1, '请完成支付', 200);
    }
    /**
     * VIP课程
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-23
     * @return   [type]                         [description]
     */
    public function userVipCourse()
    {
        $time  = time();
        $order = '';
        $where = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time";

        if (t($this->vip_id)) {
//获取vip的模式
            $vip_pattern_config = model('Xdata')->get('admin_Config:vipPatternConfig');
            if ($vip_pattern_config['vip_switch'] == 1) {
//阶梯模式
                $map['is_del'] = 0;
                $map['sort']   = array('elt', M('user_vip')->where('is_del=0 and id=' . $this->vip_id)->getField('sort'));
                $user_vip      = M('user_vip')->where($map)->field('id')->findAll();
                $user_vip      = getSubByKey($user_vip, 'id');
                $user_vip      = implode(',', $user_vip);
                $where .= " AND vip_level in ($user_vip)";
            } else {
                $where .= " AND vip_level = {$this->vip_id}";
            }
        }

        $limit = $this->limit ?: 4;
        $data  = M('zy_video')->where($where)->order($order)->limit($limit)->field("id,uid,video_title,cover,mhm_id,teacher_id,v_price,t_price,vip_level,type,endtime,starttime,limit_discount,uid,teacher_id,video_order_count,video_order_count_mark")->select();

        foreach ($data as &$value) {
            $value['price']        = getPrice($value, $this->mid); // 计算价格
            $value['imageurl']     = getCover($value['cover'], 280, 160);
            $value['video_score']  = round($value['video_score'] / 20); // 四舍五入
            $value['teacher_name'] = D('ZyTeacher', 'classroom')->getField('name');
            // $value['buy_count']     = (int) D('ZyOrderCourse', 'course')->where(array('video_id' => $value['id']))->count();
            $value['section_count'] = (int) M('zy_video_section')->where(['vid' => $value['id'], 'pid' => ['neq', 0]])->count();
        }
        unset($value);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    //第三方绑定状态
    public function bindData()
    {
        $bindData = [
            'qzone'  => 0,
            'sina'   => 0,
            'weixin' => 0,
        ];
        $type                  = [];
        @list($token, $secret) = explode(':', $_SERVER['HTTP_OAUTH_TOKEN']);
        $uid                   = M('login')->where(['oauth_token' => $token, 'oauth_token_secret' => $secret])->getField('uid');
        if ($uid) {
            $type = M('login')->where(['uid' => $uid, 'type' => ['neq', '']])->field('type')->select();
            if ($type) {
                foreach ($type as $v) {
                    $bindData[$v['type']] = 1;
                }
            }
        }
        return $this->parseToData($bindData ?: [], 1, 'success', 200);
    }

    //第三方绑定
    public function bind()
    {
        @list($token, $secret) = explode(':', $_SERVER['HTTP_OAUTH_TOKEN']);
        $u_info                = M('login')->where(['oauth_token' => $token, 'oauth_token_secret' => $secret])->field('uid,is_sync')->find();
        $type_uid              = $this->type_uid;
        $type                  = $this->type;
        $uid                   = M('login')->where(['type_uid' => $type_uid])->getField('uid');
        if ($uid) {
            return $this->parseToData(['error_code' => 409], 0, '已绑定其他用户', 401);
        } else {
            $data['uid']                = $this->mid ?: $u_info['uid'];
            $data['type_uid']           = $type_uid;
            $data['type']               = $type;
            $data['oauth_token']        = $token;
            $data['oauth_token_secret'] = $secret;
            $data['is_sync']            = $u_info['is_sync'];
            $re                         = M('login')->add($data);
            if ($re) {
                return $this->parseToData([], 1, '绑定成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '绑定失败', 400);
            }
        }

    }

    //解除第三方绑定
    public function bindDel()
    {
        @list($token, $secret) = explode(':', $_SERVER['HTTP_OAUTH_TOKEN']);
        $type                  = $this->type;
        $res                   = M('login')->where(['type' => $type, 'uid' => $this->mid])->delete();
        if ($res !== false) {
            return $this->parseToData([], 1, '解除绑定成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '解除绑定失败', 400);
        }

    }

    /**
     * 我推荐的会员(我的推荐)
     * 2018-11-21
     *
     */
    public function member()
    {
        if ($this->data['uid']) {
            $uid   = jiemi($this->data['uid']);
            $level = 2;
        } else {
            $uid   = $this->mid;
            $level = 1;
        }
        //推荐会员
        $where = " is_active=1 AND is_audit=1 AND is_init=1 AND is_del=0 AND binding_uid=" . $uid;
        $field = "uid,uname,ctime";

        //获取用户数据
        if ($uid > 0) {
            $member = model('User')->where($where)->field($field)->findPage($this->count);
            if ($member['data']) {
                foreach ($member['data'] as &$m) {
                    //下级的推荐人数
                    $m['userCount'] = model("User")->where("binding_uid=" . $m['uid'])->field($field)->count();
                    //声明下级所带来的收入
                    $m['num'] = 0;
                    // 用户层级
                    $m['level'] = $level;
                    // 用户uid加密
                    $m['new_uid'] = jiami($m['uid']);
                }
                //当前用户的收入信息
                $member['data'] = $this->getMemberFlow($member['data'], $this->mid);
            }
        }

        return $this->parseToData($member['data'] ?: [], 1, '获取成功', 200);

    }

    private function getMemberFlow($member, $uid)
    {
        $map['uid']  = $uid;
        $map['type'] = 8;
        //获取下级用户uid
        $uids = getSubByKey($member, 'uid');
        $flow = D('zy_split_balance_flow')->where($map)->findAll();
        if ($flow) {
            $flow = replaceValue($flow, 'zy_video_order', 'zy_split_course');
            $flow = replaceValue($flow, 'zy_live_order', 'zy_split_live');
            $flow = replaceValue($flow, 'zy_teacher_order', 'zy_split_teacher');
            $flow = replaceValue($flow, 'zy_album_order', 'zy_split_album');
            $num  = array(); //声明下级带来的收入存入数组

            foreach ($flow as $v) {
                // 查询退款记录并删除
                $where = [
                    'uid'    => $uid,
                    'type'   => 0,
                    'num'    => $v['num'],
                    'rel_id' => $v['rel_id'],
                ];
                $is_exist = D('zy_split_balance_flow')->where($where)->getField('id');
                if ($is_exist) {
                    unset($flow[$k]);
                    continue;
                }

                $cate_uid = D($v['rel_type'], 'course')->where("id=" . $v['rel_id'])->field('uid')->find()['uid'];
                //判断此用户id是否是上级用户的推荐人员，成功返回$member中对应的key,
                $nk = -1;
                if ($cate_uid) {
                    $nk = returnKey($member, $cate_uid);
                }

                if ($nk != -1) {
                    //将收入存入$member
                    $num[$nk]           = floatval($v['num']);
                    $member[$nk]['num'] = ($member[$nk]['num'] * 100 + $num[$nk] * 100) / 100;
                }
            }
        }
        unset($m);
        return $member;
    }

    //显示二维码
    public function showQrCode()
    {
        //邀请码
        $code               = model('User')->where(['uid' => $this->mid])->getField('invite_code');
        $data['invite_url'] = U('basic/Passport/reg', ['invite_code' => $code]);

        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * 获取用户收藏的资讯/机构
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-02-26
     * @sourse   D('Home', 'home')->collect();
     * @return   [type]   [description]
     */
    public function getUserCollect()
    {
        $limit      = $this->count ?: 9;
        $map['uid'] = $school_map['uid'] = $this->mid;

        if ($this->type == 'topic') {

            $map['source_table_name'] = "zy_topic";
            $topic_data               = M('zy_collection')->where($map)->findPage($limit);

            foreach ($topic_data['data'] as $key => &$value) {
                $topic = M('zy_topic')->where('id = ' . $value['source_id'])->field('`id`,`title`,`desc`,`readcount`,`dateline`,`image`,`text`')->find();
                if (!$topic) {
                    unset($topic_data['data'][$key]);
                }
                $value['id']        = $topic['id'];
                $value['title']     = mStr($topic['title'], 18);
                $value['desc']      = mStr($topic['desc'], 18);
                $value['dateline']  = friendlyDate($topic['dateline']);
                $value['readcount'] = $topic['readcount'];
                $value['image']     = getCover($topic['image'], 280, 145);
                $value['text']      = $topic['text'];

                $commentmap['row_id']  = $value['source_id'];
                $commentmap['table']   = 'zy_topic';
                $commentmap['is_del']  = '0';
                $value['commentcount'] = M('comment')->where($commentmap)->count();
            }
            unset($value);
            return $this->parseToData($topic_data['data'] ?: [], 1, '获取成功', 200);

        } else if ($this->open_school && $this->type == 'school') {

            $school_map['source_table_name'] = 'school';
            $school_data                     = M('zy_collection')->where($school_map)->findPage($limit);
            // $school_data                     = D('school', 'school')->getFollowList($this->mid, '', $limit);
            foreach ($school_data['data'] as &$val) {
                $school           = D('School', 'school')->where(['id' => $val['source_id']])->field('id,title,doadmin,info,cover')->find();
                $val['title']     = $school['title'];
                $val['info']      = mStr($school['info'], 25);
                $val['cover']     = getCover($school['cover'], 60, 60);
                $val['domain']    = getDomain($school['doadmin'], $school['id']);
                $val['school_id'] = $val['source_id'];
                $val['count']     = D('School', 'school')->getSchoolCountById($val['school_id']);
            }
            unset($val);
            return $this->parseToData($school_data['data'] ?: [], 1, '获取成功', 200);

        }

    }

    /**
     * 获取用户分享列表
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-02-26
     * @sourse   D('Home', 'home')->share();
     * @return   [type]   [description]
     */
    public function getUserShare()
    {
        $limit       = $this->count ?: 10;
        $video_share = M('zy_video_share')->where(array('uid' => $this->mid))->order('ctime desc')->findPage($limit);
        foreach ($video_share['data'] as &$val) {
            if ($val['type'] == 0 || $val['type'] == 2) {
                $val['title'] = M('zy_video')->where(['id' => $val['video_id']])->getField('video_title');
                $val['cover'] = M('zy_video')->where(['id' => $val['video_id']])->getField('cover');
            } else if ($val['type'] == 1) {
                $val['title'] = M('album')->where(['id' => $val['video_id']])->getField('album_title');
                $val['cover'] = M('album')->where(['id' => $val['video_id']])->getField('cover');
            } else if ($val['type'] == 3) {
                $val['title'] = M('zy_teacher_course')->where(['course_id' => $val['video_id']])->getField('course_name');
                $val['cover'] = M('zy_teacher_course')->where(['course_id' => $val['video_id']])->getField('cover');
            }
            $val['cover']      = getAttachUrlByAttachId($val['cover']);
            $val['qrcode_url'] = qrcode_src($val['share_url'], ['margin' => 0]);
        }
        unset($val);
        return $this->parseToData($video_share['data'] ?: [], 1, '获取成功', 200);

    }

    /**
     * 获取用户关注列表
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-02-26
     * @sourse   D('Home', 'home')->follow();
     * @return   [type]   [description]
     */
    public function getUserFollow()
    {
        $limit      = $this->count ?: 10;
        $order      = 'ctime DESC';
        $map['uid'] = intval($this->mid);
        if ($this->type == 'teacher') {

            $map['tid']   = array('gt', '0');
            $teacher_data = model('Follow')->where($map)->order($order)->findPage($limit);
            foreach ($teacher_data['data'] as &$value) {
                $teacher              = D('ZyTeacher', 'classroom')->getTeacherInfo($value['tid']);
                $value['name']        = $teacher['name'];
                $value['title']       = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $teacher['title_category'])->getField('title') ?: '普通讲师';
                $value['head_id']     = getCover($teacher['head_id'], 90, 90);
                $value['info']        = mStr($teacher['info'], 20) . "...";
                $value['strtime']     = friendlyDate($value['ctime']);
                $value['follow_nums'] = (int) model('Follow')->where(['fid' => $value['fid']])->count();
            }
            unset($value);
            return $this->parseToData($teacher_data['data'] ?: [], 1, '获取成功', 200);

        } else if ($this->type == 'user') {

            $map['tid'] = 0;
            $data       = model('Follow')->where($map)->order($order)->findPage($limit);
            foreach ($data['data'] as &$rs) {
                $rs['user'] = model('User')->getUserInfo($rs['fid']) ?: null;
                unset($rs['user']['only_login_key']);
                $rs['follow_nums'] = (int) model('Follow')->where(['fid' => $rs['fid']])->count();
            }
            unset($rs);
            return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
        }

        return $this->parseToData(['error_code' => 409], 0, '获取失败', 200);
    }

    /**
     * 余额充值会员
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-07-02
     * @return   [type]   [description]
     */
    protected function lcnpay($args)
    {
        M()->startTrans();
        //修改购买记录状态
        $data['status'] = 1;
        $data['stime']  = time();
        $r_re           = M('zy_recharge')->where(array('pay_pass_num' => $args['out_trade_no']))->save($data);

        if (false == $r_re) {
            M()->rollback();
            return 1001;
        }
        //余额扣除
        $user = D('ZyLearnc', 'classroom')->getUser($this->mid);
        //检查用户的余额是否够支配
        if (!$user || $args['money'] > $user['balance']) {
            M()->rollback();
            return 1002;
        }

        $expire = 3600 * 24 * 30 * $args['time'];
        if ($args['expire'] == 'year') {
            $expire = 3600 * 24 * 365 * $args['time'];
        }

        if ($user['vip_type'] == $args['vip_type']) {
            $vipdata['vip_expire'] = $user['vip_expire'] > time() ? $user['vip_expire'] + $expire : time() + $expire;
        } else {
            $vipdata['vip_expire'] = time() + $expire;
        }
        $vipdata['vip_type'] = $args['vip_type'];
        $vipdata['balance']  = $user['balance'] - $args['money'];

        $l_re = M('zy_learncoin')->where(['uid' => $this->mid])->save($vipdata);
        if (!$l_re) {
            M()->rollback();
            return 1003;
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
            M()->rollback();
            return 1004;
        }

        //购买成功
        if ($f_re && $l_re && $r_re) {
            M()->commit();
            return true;
        }
    }

    /**
     * 个人中心-获取评论接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-11-02
     * @return
     */
    public function getCommentList()
    {
        $map['uid']       = intval($this->mid);
        $map['parent_id'] = 0;
        $map['type']      = intval($this->type);
        $zyReviewMod      = D('ZyReview', 'classroom');
        $review_data      = $zyReviewMod->where($map)->order('ctime DESC')->findPage($this->count);
        if (!$review_data['data'] || $review_data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }

        $data = $review_data['data'];
        foreach ($data as &$val) {
            $val['star']               = $val['star'] / 20;
            $val['review_description'] = mStr($val['review_description'], 150);
            $val['qcount']             = (int) $zyReviewMod->where(array('parent_id' => array('eq', $val['id'])))->count();

            $_map['id'] = array('eq', $val['oid']);
            //找到评论的内容
            if ($val['type'] == 1) {
                $val['video_title'] = M('ZyVideo')->where($_map)->getField('video_title');
                $val['video_type']  = (int) M('ZyVideo')->where($_map)->getField('type');
            } else if ($val['type'] == 2) {
                $val['video_title'] = M('Album')->where($_map)->getField('album_title');
                $val['video_type']  = 5;
            } else if ($val['type'] == 3) {
                $map_new['course_id'] = array('eq', $val['oid']);
                $val['video_title']   = D('ZyLineClass', 'course')->where($map_new)->getField('course_name');
                $val['video_type']    = 3;
            } else if ($val['type'] == 4) {
                $val['video_title'] = M('ZyTeacher')->where($_map)->getField('name');
                $val['video_type']  = 4;
            } else if ($val['type'] == 6) {
                $val['video_title'] = M('ZyVideo')->where($_map)->getField('video_title');
                $val['video_type']  = 6;
            }
        }
        unset($val, $map);

        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * 个人中心-获取提问列表接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-11-02
     * @return
     */
    public function getQuestionList()
    {
        $limit         = $this->count;
        $zyQuestionMod = D('ZyQuestion', 'course');
        $type          = intval($this->type) ?: 1;
        if ($type == 1) {
            // 我的提问
            $map['uid']       = intval($this->mid);
            $map['parent_id'] = 0;
            $wenti_data       = $zyQuestionMod->where($map)->order('ctime DESC')->findPage($limit);
            if (!$wenti_data['data'] || $wenti_data['gtLastPage'] === true) {
                $data = [];
            } else {
                foreach ($wenti_data['data'] as &$val) {
                    $val['qcount'] = (int) $zyQuestionMod->where(array('parent_id' => array('eq', $val['id'])))->count();
                    if ($val['type'] == 1 || $val['type'] == 6) {
                        $val['video_title'] = M('ZyVideo')->where('id=' . $val['oid'])->getField('video_title');
                        $val['video_type']  = (int) M('ZyVideo')->where('id=' . $val['oid'])->getField('type');
                    } else if ($val['type'] == 2) {
                        $val['video_title'] = M('Album')->where('id=' . $val['oid'])->getField('album_title');
                        $val['video_type']  = 5;
                    }
                }
                unset($val);
                $data = $wenti_data['data'];
            }
        } else if ($type == 2) {
            // 我的回复
            $huif_data = $zyQuestionMod->myAnswer($limit, intval($this->mid));
            if (!$huif_data['data'] || $huif_data['gtLastPage'] === true) {
                $data = [];
            } else {
                foreach ($huif_data['data'] as &$val) {
                    $val['qcount'] = $zyQuestionMod->where(array('parent_id' => array('eq', $val['id'])))->count();
                    if ($val['type'] == 1 || $val['type'] == 6) {
                        $val['video_title'] = M('ZyVideo')->where('id=' . $val['oid'])->getField('video_title');
                        $val['video_type']  = (int) M('ZyVideo')->where('id=' . $val['oid'])->getField('type');
                    } else if ($val['type'] == 2) {
                        $val['video_title'] = M('Album')->where('id=' . $val['oid'])->getField('album_title');
                        $val['video_type']  = 5;
                    }
                }
                unset($val);
                $data = $huif_data['data'];
            }
        }

        return $this->parseToData($data, 1, '获取成功', 200);
    }

}
