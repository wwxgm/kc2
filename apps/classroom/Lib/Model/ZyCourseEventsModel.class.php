<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;

class ZyCourseEventsModel extends Model
{
    public $tableName = 'zy_course_events';
    /**
     * 根据条件获取活动详情 可以查询到 未开始、已开始但未结束(有余量或结束时间未到) 的活动
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-05-25
     * @param    array      $map        条件数组
     * @param    float      $price      课程价格,如果不传,当活动类型为打折时,返回的价格将为0
     * @param    boolean    $parse      是否解析数据
     * @param    boolean    $detail     是否获取详情
     * @param    array      $ext_share  分享参数
     * @return   array
     */
    public function getEventInfo($map = [], $price = null, $parse = true, $detail = false, $ext_share = [] )
    {  
        // 状态
        if (!isset($map['status'])) {
            $map['status'] = 1;
        }

        // 开始时间
        if (isset($map['start_time'])) {
            $map['start_time'] = ['elt', $map['start_time']];
        }

        // 结束时间
        if (!isset($map['end_time'])) {
            $end_time = '(end_time >= ' . time() . ' OR end_time = 0)';
        }

        // 限制数量
        $map['_string'] = $end_time . ' AND (`total_count` > `rest_count` OR `total_count` = 0)';

        $data           = $this->where($map)->order('start_time ASC')->find();
        $detail && $data = $this->getEventDetail($data, $ext_share, $map);
        return $parse ? $this->_parseData($data, $price) : $data;
    }

    /**
     * 获取活动详情
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-06-28
     * @param    array  $data        从数据库中获取到的数据
     * @param    intval $ext_share   分享的参数
     * @return  array
     */
    public function getEventDetail($data, $ext_share, $map)
    {
        // 分享参数
        $asb_id = $bgn_id = 0;
        if($ext_share){
            $asb_id = $ext_share['asb'];
            $bgn_id = $ext_share['bgn'];
        }

        if (!$data || !is_array($data)) {
            // 拼团活动结束但是未退款
            $asb_map  = ['course_type'=>$map['course_type'], 'course_id'=>$map['course_id'], 'event_type'=>3, 'end_time'=>['lt',time()]];
            $asb_data = $this->where($asb_map)->find();
            $asb_data && $user_asb          = $this->getUserAsbData($asb_data);
            if($user_asb){
                $data['user_asb']   = $user_asb;
                $data['event_type'] = 3;
                $data['event_end']  = true;
            }
            return $user_asb ? $data : [];
        }

        // 获取此课程的拼团详情 多拼团
        if($data['event_type'] == 3) {
            $data['asb'] = $this->getAssembleList($data['event_id'], $asb_id);
            // 获取用户的开、参团情况
            $data['user_asb'] = $this->getUserAsbData($data);
        }
        // 获取此课程的砍价情况
        if($data['event_type'] == 4) {
            $data['bargain_info'] = $this->getUserBargainInfo($data['event_id'], $bgn_id, $data);
        }
        return $data;
    }

    /**
     * 获取此课程的拼团列表 
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-06-28
     * @param    intval $event_id    活动ID
     * @param    intval $asb_id      分享的拼团ID
     * @param    intval $course_type 列表数量
     * @return  array
     */
    public function getAssembleList($event_id, $asb_id, $limit = 8)
    {
        $asb = [];
        if($asb_id){
            $re_info   = M('zy_assemble')->where(['id'=>$asb_id,'ltime'=>['gt',time()]])->find();
            $re_info && $asb[] = $re_info;
        }else{
            $asb_map = [
                'event_id'  => $event_id, 
                'ltime'     => ['gt',time()],
                'status'    => 1,
                '_string'   => "`total_count` > `join_count`",
            ];
            $re_info = M('zy_assemble')->where($asb_map)->order('join_count DESC')->limit($limit)->select();
            $re_info && $asb = $re_info;
        }
        if(!empty($asb)){
            foreach ($asb as &$a) {
                $a['epo']        = jiami($a['id']);
                $a['rest_count'] = $a['total_count'] - $a['join_count'];
                $a['timespan']   = $a['ltime'] - time() - 1;
                $a['avatar']     = getUserFace($a['uid'],'b');
            }
            unset($a);
        }
        
        return $asb ? : [];
    }

    /**
     * 获取用户的开、参团情况 
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-06-28
     * @param    array  $data  活动信息
     * @param    intval $mid   用户ID
     * @return  array
     */
    public function getUserAsbData($data, $mid = 0)
    {
        $event_id    = $data['event_id'];
        $course_id   = $data['course_id'];
        $course_type = $data['course_type'];
        // 只能查询到参团中、失败未退款和成功的数据，失败已退款将不存在（已删除）
        $c_map = $j_map = [
            'uid'       => $mid?:$this->mid,
            'event_id'  => $event_id,
            'status'    => 1
        ];
        // $c_map['ltime']    = ['gt', time()];    // 过滤失效拼团
        // $c_map['_string'] = "`total_count` > `join_count`";

        // 开团
        $is_create = M('zy_assemble')->where($c_map)->order('id DESC')->getField('id');
        // 参团
        $is_join = M('zy_assemble_data')->where($j_map)->order('id DESC')->getField('asb_id');

        if($is_create){
            $ua_map = $c_map;
        }elseif($is_join){
            $ua_map = ['id'=>$is_join];
        }else{
            $ua_map = ['id'=>0];
        }
        $user_asb = M('zy_assemble')->where($ua_map)->order('id DESC')->find();
        if($user_asb){
            // 检查是否退款 若再次购买拼团 asb_id 条件下将不存在该订单（被覆盖）
            $ot_arr = [
                1 => 'zy_order_course',
                2 => 'zy_order_live',
                3 => 'zy_order_album',
            ];
            $pay_map = [
                'uid'       => $this->mid,
                'event_id'  => $event_id,
                'asb_id'    => $user_asb['id']
            ];
            $pay_status             = M($ot_arr[$course_type])->where($pay_map)->getField('pay_status');
            $user_asb['is_refund']  = $pay_status?( ($pay_status == 5)?1:0 ):1;

            // 拼团分享链接
            $share_str  = jiami($user_asb['id']);
            $url_ext    = array('id' => $course_id, 'asb' => $share_str);
            $url_arr    = [
                1 => U('course/Video/view', $url_ext),
                2 => U('live/Index/view', $url_ext),
                3 => U('course/Album/view', $url_ext)
            ];
            $user_asb['share_url']= $url_arr[$course_type];
            
            $user_asb['complete'] = ($user_asb['join_count']>=$user_asb['total_count'])?1:0;
            $user_asb['progress'] = ceil(round($user_asb['join_count']/$user_asb['total_count'],2)*100) . "%";
            $user_asb['faild']    = ($user_asb['ltime'] < time() && $user_asb['join_count'] < $user_asb['total_count'])?1:0;
            $user_asb['timespan'] = $user_asb['field'] == 0 ? ($user_asb['ltime'] - time() - 1) : 0;
            $user_asb['joc']      = $is_create?'已开团':($is_join?'已拼团':'');
        }
        return $user_asb;
    }

    /**
     * 获取用户的砍价信息 
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-10-30
     * @param    intval $event_id    活动ID
     * @param    string $course_type 课程类型
     * @param    intval $course_id   课程ID
     * @return  array
     */
    public function getUserBargainInfo($event_id, $bgn_id, $event)
    {
        $bgnmod     = M('zy_course_bargain');
        $map        = ['event_id' => $event_id,'sponsor_uid'=>$this->mid];
        $mine       = $bgnmod->where($map)->order('id DESC')->select();
        $re['mine'] = $this->_returnBgn($mine, $event);
        // 帮好友砍价
        if($bgn_id){
            // 检测是否已帮好友砍价
            $map['sponsor_uid'] = $bgn_id;
            $map['this_uid']    = $this->mid;
            $bgned              = $bgnmod->where($map)->find();
            if($bgned){
                $re['bgn']['msg']    = '已砍价';
                $re['bgn']['status'] = 9;
            }else{
                unset($map['this_uid']);
                $bgn       = $bgnmod->where($map)->order('id DESC')->select();
                $re['bgn'] = $this->_returnBgn($bgn);
            }
        }

        return $re;
    }

    /**
     * 砍价信息返回 
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-10-30
     * @param    intval $data    砍价列表数据
     * @return  array
     */
    private function _returnBgn($data = null, $event = null)
    {
        if($event){
            $ext = ['id'=>$event['course_id'], 'bgn'=>jiami($this->mid)];
            $url_arr = [
                1=>U('course/Video/view', $ext),
                2=>U('live/Index/view', $ext),
                3=>U('course/Classes/view', $ext),
            ];
            $return['share_url']  = $url_arr[$event['course_type']];
        }
        if($data){
            if ( $data[0]['remain_nums'] == 0 && $data[0]['remain_price'] == 0 ) {
                $return['msg']    = '砍价成功';
                $return['status'] = 2;
            } else {
                $return['msg']    = '砍价中';
                $return['status'] = 1;
            }
            foreach ($data as &$v) {
                $v['avatar'] = getUserFace($v['this_uid'], 'm');
            }
            unset($v);
            $return['my_avt'] = getUserFace($this->mid, 'b');
            $return['list']   = $data;
        }else{
            $return['msg']    = '未砍价';
            $return['status'] = 0;
            $return['list']   = [];
        }
        return $return;
    }

    /**
     * 解析数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-05-25
     * @param    array $data    从数据库中获取到的数据
     * @param    float $price   课程价格,如果不传,当活动类型为打折时,返回的价格将为0
     * @return  array
     */
    private function _parseData($data, $price = null)
    {
        if (!$data || !is_array($data)) {
            return [];
        }

        // 修正数量,防止为负数
        $data['rest_count'] = $data['rest_count'] <= 0 ? 0 : $data['rest_count'];
        // 解析活动是否已经开始
        $data['is_start'] = $data['start_time'] <= time() ? 1 : 0;
        // 计算时间差
        if ($data['is_start']) {
            // 活动已经开始
            if ($data['end_time'] && $data['end_time'] > time()) {
                // 指定了结束时间,活动未结束
                $data['timespan'] = $data['end_time'] - time();
            } else {
                // 活动未指定时间,长期活动
                $data['timespan'] = -1;
            }
        } else {
            // 活动还未开始,计算距离开始时间
            $data['timespan'] = $data['start_time'] - time();
        }
        // 是否限时限量
        $data['event_type_info'] = $this->getEventType($data);
        // 如果是限量抢购,则计算抢购量百分比
        $data['progress'] = $data['event_type_info']['type_code'] == 3 ? ceil($data['rest_count'] / $data['total_count'] * 100) : 0;
        // 计算活动价格
        if ($data['event_type'] == 1) {
            // 打折,计算折后价
            $data['discount']    = $data['event_price'];
            $data['event_price'] = $price !== null ? $this->getEventPrice($data, $price) : 0;
        } else {
            $data['discount'] = '10';
        }
        return $data;
    }

    /**
     * 获取活动价格
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-05-29
     * @param    array $eventInfo 活动信息
     * @param    float $price     课程价格,如果不传,当活动类型为打折时,返回的价格将为0
     * @return   float
     */
    public function getEventPrice($eventInfo, $price = null)
    {
        if (!$eventInfo) {
            return $price;
        }

        // 根据类型判断
        if ($eventInfo['event_type'] == 1) {
            $price = round($eventInfo['event_price'] * $price / 10, 2);
        } else {
            $price = $eventInfo['event_price'];
        }

        return $price;
    }

    /**
     * 获取活动类型文字
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-05-25
     * @param    array $data 单条活动数据
     * @return   array 活动类型信息
     */
    public function getEventType(array $data)
    {
        $text = [
            1 => ['type_code' => 1, 'text' => '限时打折'],
            3 => ['type_code' => 6, 'text' => '拼团'],
            4 => ['type_code' => 7, 'text' => '砍价'],
        ];

        if (array_key_exists($data['event_type'], $text)) {
            return $text[$data['event_type']];
        } elseif ($data['event_type'] == 2) {
            // 限时与限量
            $text = [
                '00' => ['type_code' => 2, 'text' => '抢购'],
                '01' => ['type_code' => 3, 'text' => '限量抢购'],
                '10' => ['type_code' => 4, 'text' => '限时抢购'],
                '11' => ['type_code' => 5, 'text' => '秒杀'],
            ];
            $is_limittime  = $data['end_time'] == 0 ? 0 : 1;
            $is_limitcount = $data['total_count'] > 0 ? 1 : 0;

            return $text[$is_limittime . $is_limitcount];
        }

        //其他类型请后续补充
        return [];
    }

    /**
     * 检测是否存在活动
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-05-27
     * @param    array $map 条件数组
     * @return   boolean 是否存在
     */
    public function isExistEvents(array $map)
    {
        $start_time = $map['start_time'];
        $end_time   = $map['end_time'];
        unset($map['start_time'], $map['end_time']);

        if ($end_time > 0) {
            // 是否存在永久活动课程
            if ($this->where(array_merge(['end_time' => 0], $map))->count() > 0) {
                // 考虑数据库中存在end_time 为 0 的情况
                $map['_string'] = $end_time . ' > ' . 'start_time';
            } else {
                // 限制结束时间
                // 设置的时间段范围在已有时间段内
                $_where = '(start_time < ' . $start_time . ' AND ' . $start_time . ' < end_time)';
                // 设置的结束时间大于已有开始时间,且设置的结束时间小于已有结束时间
                $_where .= ' OR (' . $end_time . ' > start_time AND ' . $end_time . ' < end_time)';
                // 已有范围在设置范围内
                $_where .= ' OR (' . $start_time . ' < start_time AND ' . $end_time . ' > end_time)';
                $map['_string'] = $_where;
            }

        } else {
            // 不限结束时间
            // 是否存在永久活动课程
            if ($this->where(array_merge(['end_time' => 0], $map))->count() > 0) {
                // 考虑数据库中存在end_time 为 0 的情况,此时不能再添加活动
                return true;
            }
            // 设置的开始时间小于结束时间
            $_where         = $start_time . ' < end_time';
            $map['_string'] = $_where;
        }

        // 活动存在的情况为:
        // 区间表示 a:存在开始时间 b:存在结束时间 c:设置开始时间 d:设置结束时间
        /** 结束时间不为0 **/
        // 1. ---------++++++++++------------- 设置的时间段范围在已有时间段内 => a<c<d<b
        // 2. +++++++++----------+++++++++++++ 设置的时间段范围大于已有时间 => c<a<b<d
        // 3. +++++++----------+++++---------- 设置的开始时间小于已有开始时间,且设置的结束时间小于已有结束时间 => c<a<d<b
        // 4. -------++++++++++-----++++++++++ 设置的开始时间大于已有开始时间,切设置的结束时间大于已有结束时间 => a<c<b<d
        // 总结
        // 1和4,开始时间在已有范围内
        // 3结束时间在已有范围内
        // 2已有范围在设置范围内
        /** 结束时间为0 **/
        // 1. ---------++++++++++------------- 设置的开始时间和结束时间均大于已有开始时间
        // 2. +++++++++---------++++++-------- 设置的开始时间小于已有开始时间,但结束时间大于开始时间
        // 总结: 结束时间在已有开始时间之前
        //
        // 如果当前设置的结束时间为0
        // 1.--------+++++----++++++++ 设置的开始时间小于已有结束时间
        // 2.++++++-----------++++++++ 设置的开始时间小于已有开始时间
        // 总结:设置的开始时间小于结束时间
        // 如果数据库为0
        // 不能再添加永久的活动

        return $this->where($map)->count() > 0 ? true : false;
    }

    /**
     * 检测活动是否正在进行
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-05-30
     * @param array $map 条件数组
     * @return   boolean 是否有活动正在进行
     */
    public function hasEventing(array $map)
    {
        $event = $this->getEventInfo($map, null, false);
        return $event ? true : false;
    }

    /**
     * 添加/减少活动销售额
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-06-01
     * @param    $course_id 课程ID
     * @param    $type      1:增加;0:减少;默认为增加
     * @return   boolean
     */
    public function dealRestCount($course_id, $course_type, $type = 1)
    {
        $type = $type ? '+' : '-';
        if ($type == '-') {
            // 查询数量
            $res = $this->where(['course_type' => $course_type, 'course_id' => $course_id, 'rest_count' => ['gt', 0], '_string' => 'end_time>' . time() . ' OR end_time=0'])->find();
            if (!$res) {
                // 数量不足 直接返回成功,防止数量为负数
                return true;
            }
        }else{
            // 查询数量
            $map = [
                'course_type' => $course_type,
                'course_id'   => $course_id,
                'rest_count'  => ['exp',' >=total_count'],
                'total_count' => ['gt',0],
                '_string'     => 'end_time>' . time() . ' OR end_time=0',
            ];
            $res = $this->where($map)->getField('event_id');
            if ($res) {
                // 数量达到最大值 直接返回成功,防止数量超出
                return true;
            }
        }
        $sql = "UPDATE " . C('DB_PREFIX') . "zy_course_events SET `rest_count`=`rest_count`" . $type . "1 WHERE `course_id`=" . $course_id . " AND `course_type` = " . $course_type . " AND (`end_time` > " . time() . ' OR `end_time` = 0)'; //  AND `total_count`>0
        $re  = $this->execute($sql);
        return $re ? true : false;
    }

    /**
     * 检查课程是否是活动期
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-06-02
     * @param    $course_id 课程ID
     * @return   boolean
     */
    public function isNowEvent($course_type, $course_id, $field = 'event_id')
    {
        $map['course_type'] = $course_type;
        $map['course_id']   = $course_id;
        $map['start_time']  = ['elt', time()];
        $map['end_time']    = array(['gt', time()], ['eq', 0], 'or');

        $map['_string']     = '(`total_count` > `rest_count` OR `total_count` = 0)';
        $map['status']      = 1;
        $re                 = $this->where($map)->field($field)->find();
        if($field == 'event_id'){
            return $re ? (int) $re['event_id'] : 0;
        }else{
            return $re ? $re : [];
        }
    }


    /**     
     * 检查当前拼团是否可以编辑或删除
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-11-20
     * @param    $event_id 课程ID
     * @return   boolean
     */
    public function canAsbDelOrEdit($event)
    {
        // 定义拼团活动可以编辑和删除
        $can_del = $can_edit = true;
        // 拼团人数及有效期
        $ext_data = json_decode($event['ext_data'], true);
        $num = $ext_data['num'];

        $map['event_id']    = $event['event_id'];
        $map['join_count']  = ['lt', $num];
        // 存在数据将不能删除，退款后会删除zy_assemble表对应数据
        $re1 = M('zy_assemble')->where($map)->find();
        $re1 && $can_del = false;
        // 有效期内不能编辑
        $map['ltime']       = ['gt', time()];
        $re2 = M('zy_assemble')->where($map)->find();
        $re2 && $can_edit = false;

        return ['can_edit'=>$can_edit, 'can_del'=>$can_del];
    }

}
