<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;
/**
 * 分成管理模型
 * @author dengjb <dengjiebin@higher-edu.cn>
 * @version GJW2.0
 */
class ZySplitModel extends Model {

    protected $tableName = 'zy_split_balance'; //映射到分成表
    public $flowModel = null;//分成流水模型对象

    /**
     * 模型初始化
     * @return void
     */
    public function _initialize(){
        $this->flowModel = M('zy_split_balance_flow');
    }

    //关联ID的类型描述
    protected static $relTypes = array(
        'zy_order'       => '课程订单',
        'zy_order_album' => '套餐订单',
        'zy_withdraw'    => '提现记录',
        'zy_recharge'    => '充值记录'
    );

    /**
     * 检查一个用户的余额/冻结的数量是否够支配
     * @param integer $uid 用户ID
     * @param integer $num 需要支配的数量
     * @param string $fieid balance or frozen
     * @return boolean 够支配返回true，不够支配则返回false
     */
    public function isSufficient($uid, $num, $fieid = 'balance'){
        $total = $this->where(array('uid'=>$uid))->getField($fieid);
        return $total >= $num ? true : false;
    }

    /**
     * 余额转冻结
     * @param integer $uid 用户ID
     * @param integer $num 需要冻结的数量
     * @return 如果成功则返回true，失败返回false
     */
    public function freeze($uid, $num){
        //取得用户
        $user = $this->getUser($uid);
        //检查用户的余额是否够支配
        if(!$user || $num > $user['balance']){
            return false;
        }
        //余额转冻结
        $user['balance'] -= $num;
        $user['frozen']  += $num;
        //保存并返回结果
        $result = $this->save($user);
        return $result !== true;
    }



    /**
     * 冻结转余额
     * @param integer $uid 用户ID
     * @param integer $num 需要解冻的数量
     * @return 如果成功则返回true，失败返回false
     */
    public function unfreeze($uid, $num){
        //取得用户
        $user = $this->getUser($uid);
        //检查用户的冻结是否够支配
        if(!$user || $num > $user['frozen']){
            return false;
        }
        //冻结转余额
        $user['balance'] += $num;
        $user['frozen']  -= $num;
        //保存并返回结果
        $result = $this->save($user);
        return $result !== true;
    }

    /**
     * 余额消费/扣除
     * @param integer $uid 用户ID
     * @param integer $num 需要扣除的余额数量
     * @return 如果成功则返回true，失败返回false
     */
    public function consume($uid, $num){
        //取得用户
        $user = $this->getUser($uid);
        //检查用户的余额是否够支配
        if(!$user || $num > $user['balance']){
            return false;
        }
        //余额扣除
        $user['balance'] -= $num;
        //保存并返回结果
        $result = $this->save($user);
        return $result !== true;
    }

    /**
     * 冻结扣除
     * @param integer $uid 用户ID
     * @param integer $num 需要扣除冻结的数量
     * @return 如果成功则返回true，失败返回false
     */
    public function rmfreeze($uid, $num){
        //取得用户
        $user = $this->getUser($uid);
        //检查用户的冻结是否够支配
        if(!$user || $num > $user['frozen']){
            return false;
        }
        //冻结扣除
        $user['frozen']  -= $num;
        //保存并返回结果
        $result = $this->save($user);
        return $result !== true;
    }

    /**
     * 余额充值
     * @param integer $uid 用户ID
     * @param integer $num 需要充值的数量
     * @return 如果成功则返回true，失败返回false
     */
    public function recharge($uid, $num){
        //取得用户
        $user = $this->getUser($uid);
        if(!$user) return false;

        //余额充值
        $user['balance']  += $num;
        //保存并返回结果
        $result = $this->save($user);
        return $result !== true;
    }

    /**
     * 添加分成/收益
     * @param integer $uid 用户ID
     * @param integer $num 需要添加分成/收益的数量
     * @return 如果成功则返回true，失败返回false
     */
    public function income($uid, $num){
        return $this->recharge($uid, $num);
    }

    /**
     * 添加一条流水记录
     * @param integer $uid 用户ID
     * @param integer $type 流水类型(0:消费,1:充值,2:冻结,3:解冻,4:冻结扣除,5:分成收入)
     * @param integer $num 变动数量
     * @param string $note 业务备注
     * @param integer $relId 关联ID
     * @param string $relType 关联类型
     * @return 如果成功则返回true，失败返回false
     */
    public function addFlow($uid, $type, $num, $note = '', $relId = 0, $relType = ''){
        //取得用户
        $user = $this->getUser($uid);
        if(!$user) return false;
        $data['uid']      = $uid;
        $data['type']     = $type;
        $data['num']      = $num;
        $data['balance']  = $user['balance'];
        $data['rel_id']   = $relId;
        $data['rel_type'] = $relType;
        $data['note']     = $note;
        $data['ctime']    = time();
        return $this->flowModel()->add($data)?  : false;
    }

    /**
     * 添加多条流水记录
     * @param integer $uid 用户ID
     * @param integer $type 流水类型(0:扣除,1:增加,2:冻结,3:解冻,4:冻结扣除,5:分成收入)
     * @param integer $num 变动数量
     * @param array   $data 多条数据参数
     * @param string $relType 关联类型
     * @return 如果成功则返回true，失败返回false
     */
    public function addOldFlows($uid, $type, $num, $data, $relType = ''){
        //取得用户
        $user = $this->getUser($uid);
        if(!$user) return false;
        $time = time();
        $insert_value = '';
        foreach($data as $key=>$val){
            $insert_value .= "('" . $uid . "','" . $type . "','" . $num . "',' 购买课程<" .  $val['video_title'] . "> ','" . $val['id'] . "','" . $relType . "','" . $time . "','" . $user['balance'] . "'),";
        }
        $query = "INSERT INTO " . C("DB_PREFIX") . "zy_split_balance_flow (`uid`,`type`,`num`,`note`,`rel_id`,`rel_type`,`ctime`,`balance`) VALUE " . trim($insert_value, ',');
        return M('zy_split_balance_flow')->query($query)? true : false;
    }

    /**
     * 添加多条流水记录 并给分成用户加钱
     * @param integer $uid 购买用户ID
     * @param integer $vid 购买课程id
     * @param integer $type 流水类型(0:扣除,1:增加,2:冻结,3:解冻,4:冻结扣除,5:分成收入)
     * @param string $relType 关联类型
     * @param integer $rel_id 关联id 第三方购买记录id
     * @return 如果成功则返回true，失败返回false
     */
    public function addVideoFlows( $map, $type, $relType = ''){
        $field = 'id,pid,platform_sum,relation_sum,relation_percent,sid,school_sum,mount_id,mount_sum,st_id,school_teacher_sum,share_id,share_sum,note';
        if ($relType == 'zy_video_order' || $relType == 'zy_order_course'){
            $split_model    = M('zy_split_course');
        } else if($relType == 'zy_album_order' || $relType == 'zy_order_album'){
            $field          = str_replace('st_id,school_teacher_sum,', '', $field);
            $split_model    = M('zy_split_album');
        } else if($relType == 'zy_live_order' || $relType == 'zy_order_live'){
            $split_model    = M('zy_split_live');
        } else if($relType == 'zy_classes_order' || $relType == 'zy_order_classes'){
            $split_model    = M('zy_split_classes');
        }else if($relType == 'zy_teacher_order' || $relType == 'zy_order_teacher'){
            $split_model    = M('zy_split_teacher');
        }

        $data = $split_model->where($map)->order('id desc')->field($field)->find();
        $note = stristr($data['note'],'。',true);
        $rel_id = $data['id'];

        unset($data['id']);
        unset($data['note']);

        if(!$data){
            return false;
        }

        // 平台分成
        if( $data['pid'] && $data['platform_sum'] && $data['platform_sum'] != 0 ){
            $list[0]['uid'] = $data['pid'];
            $list[0]['num'] = $data['platform_sum']-$data['relation_sum'];
        }
        // 机构分成
        if( $data['sid'] && $data['school_sum'] && $data['school_sum'] != 0 ){
            $list[1]['uid'] = $data['sid'];
            $list[1]['num'] = $data['school_sum'];
        }
        // 讲师分成
        if( $data['st_id'] && $data['school_teacher_sum'] && $data['school_teacher_sum'] != 0 ){
            $list[2]['uid'] = $data['st_id'];
            $list[2]['num'] = $data['school_teacher_sum'];
        }
        // 挂载机构分成
        if( $data['mount_id'] && $data['mount_sum'] && $data['mount_sum'] != 0 ){
            $list[3]['uid'] = M('school')->where(['id'=>$data['mount_id']])->getField('uid');
            $list[3]['num'] = $data['mount_sum'];
        }
        // 分享者ID
        if( $data['share_id'] && $data['share_sum'] && $data['share_sum'] != 0 ){
            $list[4]['uid'] = $data['share_id'];
            $list[4]['num'] = $data['share_sum'];
        }
        //获取上级用户ID
        $b_uid = model('User')->getBindingUids($map['uid']);
        // 分销分成
        if($b_uid && $data['relation_sum'] && $data['relation_sum'] != 0 ){
            if( count($b_uid) > 1 ){
                $per = explode(':', $data['relation_percent']);
                $list[5]['uid'] = $b_uid[0];
                $list[5]['num'] = round( $data['relation_sum'] * $per[0]/array_sum($per), 2 );
                $list[6]['uid'] = $b_uid[1];
                $list[6]['num'] = ($data['relation_sum']*100 - $list[5]['num']*100)/100;
            } elseif ( count($b_uid) == 1 ){
                $list[5]['uid'] = $b_uid[0];
                $list[5]['num'] = $data['relation_sum'];
            }
        }

        if($type == 0){
            $split_model->where($map)->save(['is_del'=>1]);
            $num = [];
            foreach ($list as $k => &$v) {
                $balance        = M('zy_split_balance')->where(array('uid'=>$v['uid']))->getField('balance');
                $num[$v['uid']] = $num[$v['uid']] + $v['num'];
                $v['balance']   = $balance - $num[$v['uid']];//变动后余额
                $v['type']      = 0;
            }
            unset($v);
        }elseif($type == 5){
            $num = [];
            foreach ($list as $k => &$v) {
                $balance        = M('zy_split_balance')->where(array('uid'=>$v['uid']))->getField('balance');
                $num[$v['uid']] = $num[$v['uid']] + $v['num'];
                $v['balance']   = $balance + $num[$v['uid']];   //变动后余额
                $v['type']      = ($k == 5 || $k == 6) ? 8:5;
            }
            unset($v);
        }

        $insert = "";
        $query  = '';
        foreach ($list as $key => $val){
            $insert .= "('" . $val['uid'] . "','" . $val['balance'] . "','" . time() . "'),";
            $query  .= "('" . $val['uid'] . "','" . $val['type'] . "','" . $val['num'] . "','" .  $note . "','" . $rel_id . "','" . $relType . "','" . time() . "','" . $val['balance'] . "'),";
        }
        $sql1 = "replace into ".C('DB_PREFIX')."zy_split_balance (`uid`,`balance`,`ltime`) values " . trim($insert, ',');
        $sql2 = "INSERT INTO " . C("DB_PREFIX") . "zy_split_balance_flow (`uid`,`type`,`num`,`note`,`rel_id`,`rel_type`,`ctime`,`balance`) VALUE " . trim($query, ',');
        M()->startTrans();
        $res_b = M('zy_split_balance')->execute($sql1)? true : false;
        $res_f = M('zy_split_balance_flow')->execute($sql2)? true : false;
        if( $res_b && $res_f){
            M()->commit();
            return true;
        }else{
            M()->rollback();
            return false;
        }
    }

    /**
     * 取得一个用户的扩展信息
     * @param integer $uid 用户UID
     * @return array
     */
    public function getUser($uid){
        return $this->where(array('uid'=>$uid))->find();
    }

    /**
     * 初始化一个用户的扩展信息
     * @param integer $uid 用户UID
     * @param array $data 初始化数据
     * @param boolean $isForce 是否强制初始化，强制初始化将删除之前的信息，谨慎操作
     * @return boolean 成功返回true或失败返回false
     */
    public function initUser($uid, $data = null, $isForce = false){
        if($isForce){
            if(false === $this->delUser($uid)) return false;
        }
        if($isForce || !$this->userExists($uid)){
            static $init = array(
                'balance' => 0,
                'frozen'  => 0,
            );
            $init['uid'] = $uid;
            $init['ltime'] = time();
            if(is_array($data)){
                $data = array_merge($init, $data);
            }else{
                $data = $init;
            }
            return $this->add($data)? true : false;
        }
        return true;
    }

    /**
     * 查询用户扩展信息是否存在
     * @param integer $uid 用户UID
     * @return boolean 存在返回true，不存在返回false
     */
    public function userExists($uid){
        return $this->where(array('uid'=>$uid))->count()>0?true:false;
    }

    /**
     * 删除用户扩展信息，不可恢复，谨慎操作
     * @param integer $uid 用户UID
     * @return boolean 成功返回true，失败返回false
     */
    public function delUser($uid){
        return $this->where(array('uid'=>$uid))->delete()!==false ? true : false;
    }

    /**
     * 取得rel_type 的描述
     * @return array
     */
    public function getRelTypes(){
        return self::$relTypes;
    }

    /**
     * 取得流水记录模型对象
     * return Model
     */
    public function flowModel(){
        return $this->flowModel;
    }

}