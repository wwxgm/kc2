<?php
namespace App\live\Lib\Model;

use Eduline\Model;
use GuzzleHttp\Client;
use Obs\Common\ObsException;
use Obs\ObsClient;
use OSS\Core\OssException;
use OSS\OssClient;
use Qiniu\Auth as QiniuAuth;

/**
 * 直播模型 - 业务逻辑模型
 * @author   Martinsun<syh@sunyonghong.com>
 * @version Eduline4.0
 */
class LiveModel extends Model
{
    protected $tableName = 'zy_video';
    public $liveRoom     = null;
    public $mid          = 0; //当前登录用户ID

    protected $zshd_config   = array(); //展视互动
    protected $cc_config     = array(); //CC
    protected $wh_config     = array(); //微吼
    protected $eeo_xbkConfig = array(); //eeo
    protected $tk_config     = array(); //拓课云
    protected $zshdWebcast_config = []; // 展示互动-webcast
    protected $bjy_config    = []; // 百家云

    /**
     * 模型初始化
     * @return void
     */
    public function _initialize()
    {
        $this->liveRoom = M('zy_live_thirdparty');
        $this->mid      = $_SESSION['mid'];

        $this->zshd_config   = model('Xdata')->get('live_AdminConfig:zshdConfig');
        $this->cc_config     = model('Xdata')->get('live_AdminConfig:ccConfig');
        $this->wh_config     = model('Xdata')->get('live_AdminConfig:whConfig');
        $this->eeo_xbkConfig = model('Xdata')->get('live_AdminConfig:eeo_xbkConfig');
        $this->tk_config     = model('Xdata')->get('live_AdminConfig:tkConfig');
        $this->zshdWebcast_config = model('Xdata')->get('live_AdminConfig:zshdWebcastConfig');
        if ($this->zshdWebcast_config['api_url'] && substr($this->zshdWebcast_config['api_url'], -1, 1) != '/') {
            $this->zshdWebcast_config['api_url'] = $this->zshdWebcast_config['api_url'] . '/';
        }
        $this->bjy_config    = model('Xdata')->get('live_AdminConfig:bjyConfig');
    }

    /**
     * 根据条件获取所有的直播课堂信息
     * @param $limit
     *            结果集数目，默认为20
     */
    public function getLiveInfo($limit, $order, $map)
    {
        $map = $this->getMap($map);
        //unset($map['uctime']);
        $data = $this->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    /**
     * 根据条件获取所有的直播课堂信息
     * @param $limit
     *            结果集数目，默认为20
     */
    public function getAllLiveInfo($limit, $order, $map)
    {
        $data = $this->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    /**
     * 根据条件查单个直播课堂信息
     */
    public function findLiveAInfo($map, $field)
    {
        $map  = $this->getMap($map);
        $data = $this->where($map)->field($field)->find();
        return ($data);
    }

    public function findLiveInfo($map, $field)
    {
        $map['type'] = 2;
        $data        = $this->where($map)->field($field)->find();
        return ($data);
    }

    public function updateLiveInfo($map, $data)
    {
        $data = $this->where($map)->save($data);
        return ($data);
    }

    private function getMap($map = [])
    {
        $default = [
            'type'        => 2,
            'is_activity' => 1,
            'is_del'      => 0,
            'uctime'      => array('GT', time()),
        ];
        return array_merge($default, $map);
    }
    /**
     * 展视互动
     *————————————————————————————————————
     * 根据条件获取所有的展视互动直播间信息
     * @param $limit 分页
     *            结果集数目，默认为20
     */
    public function getZshdLiveInfo($order, $limit, $map)
    {
        $map['type'] = isset($map['type']) ? 9 : 1;
        $data        = $this->liveRoom->order($order)->where($map)->findPage($limit);
        return ($data);
    }
    public function getZshdLiveRoomInfo($map, $field)
    {
        $map['type'] = isset($map['type']) ? 9 : 1;
        $data        = $this->liveRoom->where($map)->field($field)->find();
        return ($data);
    }

    public function updateZshdLiveInfo($map, $data)
    {
        $map['type'] = isset($map['type']) ? 9 : 1;
        $data        = $this->liveRoom->where($map)->save($data);
        return ($data);
    }

    /**
     * 光慧
     *————————————————————————————————————
     * 根据条件获取所有的光慧直播间信息
     * @param $limit 分页
     *            结果集数目，默认为20
     */
    public function getGhLiveInfo($order, $map, $limit)
    {
        $map['type'] = 3;
        $data        = $this->liveRoom->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    public function updateGhLiveInfo($map, $data)
    {
        $map['type'] = 3;
        $data        = $this->liveRoom->where($map)->save($data);
        return ($data);
    }

    /**
     * @name 获取直播列表
     */
    public function getLiveList(array $map, $order = 'ctime desc', $limit = 10)
    {
        $data = $this->getLiveInfo($limit, $order, $map);
        if ($data['data']) {
            $data['data'] = $this->haddleData($data['data']);
        }
        return $data;
    }

    /**
     * CC
     *————————————————————————————————————
     * 根据条件获取所有的CC直播间信息
     * @param $limit 分页
     *            结果集数目，默认为20
     */
    public function getCcLiveInfo($order, $map, $limit)
    {
        $map['type'] = 4;
        $data        = $this->liveRoom->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    /**
     * 微吼
     *————————————————————————————————————
     * 根据条件获取所有的微吼直播间信息
     * @param $limit 分页
     *            结果集数目，默认为20
     */
    public function getWhLiveInfo($order, $map, $limit)
    {
        $map['type'] = 5;
        $data        = $this->liveRoom->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    /**
     * CC小班课
     *————————————————————————————————————
     * 根据条件获取所有的CC直播间信息
     * @param $limit 分页
     *            结果集数目，默认为20
     */
    public function getCcXbkLiveInfo($order, $map, $limit)
    {
        $map['type'] = 6;
        $data        = $this->liveRoom->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    /**
     * eeo小班课
     *————————————————————————————————————
     * 根据条件获取所有的CC直播间信息
     * @param $limit 分页
     *            结果集数目，默认为20
     */
    public function getEeoXbkLiveInfo($order, $map, $limit)
    {
        $map['type'] = 7;
        $data        = $this->liveRoom->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    /**
     * 拓课云
     *————————————————————————————————————
     * 根据条件获取所有的拓课云直播间信息
     * @param $limit 分页
     * 结果集数目，默认为20
     */
    public function getTkLiveInfo($order, $map, $limit)
    {
        $map['type'] = 8;
        $data        = $this->liveRoom->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    /**
     * 百家云
     *————————————————————————————————————
     * 根据条件获取所有的百家云直播间信息
     * @param $limit 分页
     *            结果集数目，默认为20
     */
    public function getBjyLiveInfo($type,$order, $map, $limit)
    {
        $map['type'] = $type;
        $data        = $this->liveRoom->order($order)->where($map)->findPage($limit);
        return ($data);
    }

    public function getTkLiveUri($usertype, $pwd, $serial, $user_name, $live_id)
    {
        $tk_config = model('Xdata')->get('live_AdminConfig:tkConfig');

        $ChairmanPWD = bin2hex(mcrypt_encrypt(MCRYPT_RIJNDAEL_128, $tk_config['api_key'], $pwd, MCRYPT_MODE_ECB));

        $join_arr['domain']       = $tk_config['api_domain'];
        $join_arr['serial']       = $serial;
        $join_arr['username']     = $user_name;
        $join_arr['usertype']     = $usertype;
        $join_arr['ts']           = time();
        $join_arr['auth']         = md5($tk_config['api_key'] . $join_arr['ts'] . $join_arr['serial'] . $join_arr['usertype']);
        $join_arr['userpassword'] = $ChairmanPWD;
        $join_arr['jumpurl']      = U('live/Index/view', ['id' => $live_id]);

        return $join_url = $tk_config['api_url'] . "/WebAPI/entry?" . getDataByUrl($join_arr);
    }

    /**
     * 根据直播id获取直播进度
     * @param $live_type 直播课时类型
     * @param $id 直播id
     * @return mixed $live_data_info now为已直播的课时数 count为总直播课时数
     */
    public function liveSpeed($live_type, $id)
    {
        $count     = 0;
        $live_data = $this->liveRoom->where(array('live_id' => $id, 'is_del' => 0, 'is_active' => 1))->order('invalidDate asc')->select();

        if ($live_data) {
            foreach ($live_data as $item => $value) {
                if ($value['invalidDate'] < time()) {
                    $count = $count + 1;
                }
            }
        } else {
            $live_data = array();
            $count     = 0;
        }

        $live_data_info['count'] = count($live_data);
        $live_data_info['now']   = $count;

        return $live_data_info;
    }

    /**
     * 根据直播id获取直播课时详情
     * @param $live_type
     * @param $id
     * @return mixed
     */
    public function liveMenu($live_type, $id, $live_price, $mount_data)
    {
        $map['live_id']   = $id;
        $map['type']      = $live_type;
        $map['is_del']    = 0;
        $map['is_active'] = 1;
        $end_count        = 0;

        $live_data = $this->liveRoom->where($map)->order('invalidDate asc')->select();

        if ($live_data) {
            $is_buy = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $id);

            foreach ($live_data as $key => $val) {
                if (!$is_buy) {
                    if ($val['course_hour_price'] > 0 && $live_price > 0) {
                        $is_buy_hour                = D('ZyOrderCourse', 'course')->isBuyLiveHour($this->mid, $id, $val['id']);
                        $live_data[$key]['is_buy_'] = $is_buy_hour ?: false;
                        if (!$is_buy_hour) {
                            $live_data[$key]['pay_url'] = jiami("{$id},zy_live,00,{$val['id']},".$mount_data[0].','.$mount_data[1]);
                            $free_note                  = "<span class='free' style='padding: 1px 5px;margin-right: 5px;background-color: #ee5347;    width: 40px;border-radius: 4px;color: #fff;text-align: right;font-weight: 400;line-height: 44px;'>¥{$val['course_hour_price']}</span>";
                        }
                    }
                }
                if (!$this->mid) {
                    $pay_str = "href='javascript:;' onclick='reg_login()'";
                } else {
                    $pay_str = "href='" . U('course/PayVideo/index', ['vst' => $live_data[$key]['pay_url']]) . "'";
                }
                if ($val['startDate'] > time()) {
                    $note_time                     = $val['startDate'] - time();
                    $note_time_str                 = secondsToHour($note_time, 1);
                    $live_data[$key]['count_down'] = 1;
                    if ($live_data[$key]['pay_url']) {
                        $live_data[$key]['free_note'] = $free_note;
                        $live_data[$key]['note']      = "<p style='height: 20px;color: #9d9e9e;'>距开课还剩：</p><p id='countDown_{$val['id']}' data-time='{$note_time}'
                                style='height: 40px;color: #fc7272;' >{$note_time_str}</p><a class='on colorOn lijimove' {$pay_str} target='_blank' > 直接购买</a>";
                    } else {
                        $live_data[$key]['note'] = "<p style='height: 20px;color: #9d9e9e;'>距开课还剩：</p><p id='countDown_{$val['id']}' data-time='{$note_time}'
                                style='height: 40px;color: #fc7272;' >{$note_time_str}</p>";
                    }
                    $live_data[$key]['notestate'] = 0;
                } elseif ($val['invalidDate'] > time() && $val['startDate'] < time()) {
                    $live_data[$key]['qrcode'] = U('live/Index/watch', ['id' => $id]);
                    if ($live_data[$key]['pay_url']) {
                        $live_data[$key]['free_note'] = $free_note;
                        $live_data[$key]['note']      = "<a {$pay_str} class='on colorOn ' target='_blank' title='正在直播，可直接购买观看直播'>直接购买<img src='__APP__/images/live.gif' alt='live' /></a>";
                    } else {
                        $live_data[$key]['note'] = "<a href='" . U('live/Index/watch', ['id' => $id]) . "' class='on colorOn' target='_blank' title='正在直播，可直接观看'>直播中<img src='__APP__/images/live.gif' alt='live' /></a>";
                    }
                    $live_data[$key]['notestate'] = 1;
                } elseif ($val['invalidDate'] < time()) {
                    //if ($is_buy) {

                    if ($live_data[$key]['is_playback'] || $live_data[$key]['cid']) {
                        $live_data[$key]['qrcode'] = U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 1, 'ac' => 'in']);
                        if ($live_data[$key]['pay_url']) {
                            $live_data[$key]['free_note'] = $free_note;
                            $live_data[$key]['note']      = "<a class='on colorOn ' {$pay_str} title='已生成回放，可直接购买观看回放'>直接购买</a>";
                        } else {
                            $live_data[$key]['note'] = "<a class='on colorOn' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 1, 'ac' => 'in']) . "' title='已生成回放，可直接观看回放'>观看回放</a>";
                        }
                    } else {
                        $live_data[$key]['note'] = '已结束';
                    }

                    //} else {
                    //$live_data[$key]['note'] = "<a class='on colorOn' target='_blank' href='" . U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 1, 'ac' => 'in']) . "' title='观看回放'>观看回放</a>";
                    //$live_data[$key]['note'] = '已结束';
                    //}
                    $end_count += 1;
                    $live_data[$key]['notestate'] = 1;
                }
                $live_data[$key]['endTime']   = $live_data[$key]['invalidDate'];
                $live_data[$key]['beginTime'] = $live_data[$key]['startDate'];
                $live_data[$key]['title']     = $live_data[$key]['subject'];
            }
            $liveCount             = count($live_data);
            $end                   = $liveCount - 1;
            $live_data['end']      = $live_data[$end];
            $live_data['bef']      = $live_data[0];
            $live_data['count']    = $liveCount;
            $live_data['endCount'] = $this->liveRoom->where($map)->field('id')->count();
        }

        return $live_data;
    }

    /**
     * 获取单个直播课程的课时信息
     * @param        $course_hour_id
     * @param string $field
     * @return mixed
     */
    public function findLiveSectionInfo($course_hour_id, $field = 'id,subject,course_hour_price')
    {

        $map['id']        = $course_hour_id;
        $map['is_del']    = 0;
        $map['is_active'] = 1;

        $course_hour_info = $this->liveRoom->where($map)->field($field)->find();

        return $course_hour_info ?: false;

    }

    /**
     * 当前时间后几天直播预告
     * @param $time 当前时间
     * @param array $map
     * @param int $day_num 天数
     * @param int $count 查询次数 至增
     * @return array
     */
    public function getLiveListByTime($time, $map = [], $day_num = 4, &$count = 0)
    {
        $initial_time       = strtotime(date('Y-m-d', $time));
        $where['is_del']    = 0;
        $where['is_active'] = 1;
        $end_time           = $initial_time + 86400;
        $where['_string']   = "invalidDate > $time AND startDate < $end_time";

        $live_list  = $this->liveRoom->where($where)->field('live_id')->order('startDate ASC')->DISTINCT('live_id')->findALL() ?: [];
        $live_count = $this->liveRoom->where(array('is_del' => 0, 'is_active' => 1, 'invalidDate' => ['gt', $end_time]))->count() ?: 0;

        $list = [];
        if (count($live_list) != 0) {
            foreach ($live_list as $k => $val) {
                $live_list[$k]['startDate'] = $initial_time;

                $map['id'] = $val['live_id'];
                if (M('zy_video')->where($map)->getField('id') == '') {
                    unset($live_list[$k]);
                };
            }

            if (count($live_list) == 0) {
                unset($live_list);
            }
            $live_list = array_column($live_list, 'startDate', 'live_id');
            if ($count < $day_num) {
                $list[$count] = array_slice($live_list, 0, 4, true);
                $initial_time += 86400;
                $count += 1;
                $list = array_merge($list, $this->getLiveListByTime($initial_time, $map, $day_num, $count));
            }
        } else if ($live_count > 0) {
            $initial_time += 86400;
            return $this->getLiveListByTime($initial_time, $map, $day_num, $count);
        }
        return array_values(array_filter($list));
    }

    /**
     * 获取正在直播的直播
     * @param bool $return_type true返回直播课程id 否则返回直播课程数据
     * @param $order
     * @param $field
     * @param int $limit
     * @return array
     */
    public function getNowLive($return_type = false, $order, $field, $limit = 20, $is_platform = null)
    {
        $where['is_del']    = 0;
        $where['is_active'] = 1;
        $time               = time();
        $where['_string']   = "startDate < $time and invalidDate > $time";

        $live_room = $this->liveRoom->where($where)->getField('live_id,live_id');
        $live_ids  = trim(implode(',', array_unique(array_filter($live_room))), ',');

        if ($return_type) {
            return $live_ids;
        }

        $livemap['type']        = 2;
        $livemap['is_del']      = 0;
        $livemap['is_activity'] = 1;
        $livemap['listingtime'] = array('lt', $time);
        $livemap['uctime']      = array('gt', $time);
        $livemap['id']          = array('in', $live_ids);
        if(OPEN_SCHOOL){
            if (true === $is_platform) {
                $livemap['show_place'] = ['neq', 2];
            } elseif (false === $is_platform) {
                $livemap['show_place'] = ['neq', 1];
            }
        }

        $live_now_data = M('zy_video')->where($livemap)->order($order)->field($field)->findPage($limit);

        return $live_now_data;
    }

    //直播主讲教师id 老版讲师为课时的数据
    protected function teacher($live_type, $id)
    {
        $map              = array();
        $map['live_id']   = $id;
        $map['is_active'] = 1;
        $map['is_del']    = 0;
        $map['type']      = $live_type;
        $live_data        = D('Live', 'live')->liveRoom->where($map)->field('speaker_id')->select();
        if (!$live_data) {
            $maps                = array();
            $maps['live_id']     = $id;
            $maps['is_del']      = 0;
            $maps['invalidDate'] = array('gt', time());
            $live_data           = D('Live', 'live')->liveRoom->where($maps)->order('invalidDate asc')->find();
        }

        return $live_data['speaker_id'];
    }

    /**
     * @name 数据解析
     * @param array $data 初始数据
     * @param boolean $has_user_info 是否需要获取用户信息
     * @param boolean $getOldPrice 是否指定获取原价
     * @return array 解析后的数据
     */
    protected function haddleData($data = array(), $has_user_info = true)
    {
        if (!is_array($data) || empty($data)) {
            return [];
        }
        $_category = M('zy_currency_category');
        foreach ($data as &$v) {
            $v['cover']                  = getCover($v['cover'], 580, 320);
            $has_user_info && $v['user'] = model('User')->formatForApi(array(), $v['uid'], $this->mid);
            $v['live_id']                = (int) $v['id'];
            $v['live_type']              = (int) $v['live_type'];
            //$v['score'] = (int)$v['video_score'];
            $val['is_buy']      = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $v['id']) ?: 0;
            $star               = M('ZyReview')->where(array('oid' => $v['live_id']))->Avg('star');
            $star               = $star ? round($star) : 100;
            $v['score']         = round($star / 20) ?: 5;
            $v['live_category'] = $_category->where(['zy_currency_category_id' => $v['cate_id']])->getField('title') ?: '';
            if ($this->open_school) {
                //获取直播所属机构
                $v['school_info'] = D('School', 'school')->getSchoolInfoById($v['mhm_id']);
            }
            $live_map['live_id']   = $v['live_id'];
            $live_map['type']      = $v['live_type'];
            $live_map['is_del']    = 0;
            $live_map['is_active'] = 1;

            $min_start_date   = $this->liveRoom->where($live_map)->min('startDate');
            $max_invalid_date = $this->liveRoom->where($live_map)->max('invalidDate');

            $v['beginTime']    = $min_start_date;
            $v['endTime']      = $max_invalid_date;
            $v['is_buy']       = $this->isBuy($v['live_id'], $v) ? 1 : 0;
            $v['price']        = getPrice($v, $this->mid);
            $v['mz_price']     = getPrice($v, $this->mid, true, true);
            $v['is_collect']   = D('ZyCollection', 'classroom')->isCollect($v['live_id'], 'zy_video', intval($this->mid));
            $v['imageurl']     = $v['cover'];
            $v['section_num']  = (int) M('zy_live_thirdparty')->where('live_id=' . $v['live_id'])->count();
            $v['teacher_name'] = D('ZyTeacher', 'classroom')->getField('name') ?: '';
            // 查询活动
            $event = D('ZyCourseEvents', 'classroom')->getEventInfo(['course_type' => $v['type'], 'course_id' => $v['id']]);
            if ($event) {
                $v['has_event']       = 1;
                $v['event_type_info'] = $event['event_type_info'];
            }
            unset($v['id'], $v['uid'], $v['term'], $v['cate_id']);
        }
        unset($v);
        return $data;
    }

    protected function getTeacher($type, $live_id)
    {
        $teacher_id = $this->liveRoom->where(['live_id' => $live_id, 'type' => $type])->order('invalidDate asc')->getField('speaker_id');

        return intval($teacher_id);
    }

    public function isBuy($live_id = 0, $data = [])
    {
        // 是否已购买
        return D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $live_id); //$this->is_free($live_id,$data) ||
    }
    /**
     * @name 获取单个直播课程的详情
     * @param int $live_id 直播课程ID
     * @param boolean $has_user_info 是否需要获取用户
     * @return array 数据信息
     */
    public function getLiveInfoById($live_id = 0, $has_user_info = false)
    {
        $data = [];
        if ($live_id) {
            $info[0] = $this->where(['id' => $live_id, 'is_del' => 0])->find();
            if ($info[0]) {
                $data             = $this->haddleData($info, $has_user_info)[0];
                $data['sections'] = $this->getSections($live_id, 0, $data);
            }
        }
        return $data;
    }

    /**
     * @name 检测是否为免费课程
     */
    public function is_free($vid = 0, $data = array())
    {
        if (empty($data)) {
            $map['id']   = $vid;
            $map['type'] = 2;
            $data        = $this->where($map)->find();
        }
        if ($data['is_charge'] == 1 || $data['t_price'] == '0.00') {
            return true;
        }
        return false;
    }
    /**
     * @name 获取指定直播课程的课程章节信息
     * @param int $live_id 直播课程ID
     * @param int $pid 课程章节父ID  default:0 表示获取所有的章节列表
     * @return array 课程章节列表
     */
    public function getSections($live_id = 0, $pid = 0, $info = array(), $map = array())
    {
        $info = !empty($info) ? $info : $this->where('id=' . $live_id)->find();

        $map['live_id']   = $info['id'] ?: $info['live_id'];
        $map['type']      = $info['live_type'];
        $map['is_del']    = 0;
        $map['is_active'] = 1;

        $data = $this->liveRoom->where($map)->order('invalidDate asc')->findAll();

        foreach ($data as &$val) {
            $val['title'] = $val['subject'];
            if ($val['startDate'] <= time() && $val['invalidDate'] >= time()) {
                $val['note'] = '直播中';
            }

            if ($val['startDate'] > time()) {
                $val['note'] = '未开始';
            }

            if ($val['invalidDate'] < time()) {
                if ($val['is_playback'] == 1) {
                    $val['note'] = '观看回放';
                } else {
                    $val['note'] = '已结束';
                }
            }
            $val['section_id'] = intval($val['id']);
            $val['is_buy']     = D('ZyOrderCourse', 'course')->isBuyLiveHour($this->mid, $info['live_id'], $val['id']) == false ? 0 : 1;
        }
        unset($val);
        return $data ?: [];
    }
    /**
     * @name 根据直播课程章节ID获取直播播放地址信息
     * @param int | string $section_id 直播课程章节ID
     * @return array 播放地址列表数据
     */
    public function getLiveUrlBySectionId($live_id = 0, $section_id = 0, $is_api = false)
    {
        $map   = $this->getMap(['id' => $live_id]);
        unset($map['uctime']);
        $video = $this->where($map)->find();
        if (!$video) {
            $this->error = '直播课程不存在或已被删除';
            return false;
        }

        $isBuyLiveHour = D('ZyOrderCourse', 'course')->isBuyLiveHour($this->mid, $live_id, $section_id);
        if (!$isBuyLiveHour && !$this->isBuy($live_id)) {
            $this->error = '请先购买直播课程';
            return false;
        }

        if ($video) {
            //获取当前章节的播放地址信息
            $data = $this->getLiveUrlBySectionData($video, $section_id, $is_api);
            return $data ?: [];
        } else {
            $this->error = '未能获取到直播信息';
            return false;
        }

    }
    /**
     * @name 分析单个章节数据并获取直播地址
     * @param 单个章节的数据信息
     * @return string $url 地址
     */
    private function getLiveUrlBySectionData($data = [], $section_id = 0, $is_api = false)
    {
        $return = [];

        $res = $this->liveRoom->where(['id' => $section_id, 'type' => $data['live_type']])->find();

        if (!$res) {
            $this->error = '未能获取到直播信息';
            return false;
        }
        if ($res['startDate'] >= (time() + 60 * 10)) {
            $this->error = '还未到直播时间';
            return false;
        }

        $time = time();

        if($res['cid']){
            $video_data = M('zy_video_data')->where('id=' . $res['cid'] . ' and status=1 and is_del=0')->field('video_address,videokey,video_type,type,is_transcoding,transcoding_status')->find();
            // 转码状态,转码完成
            if ($video_data['transcoding_status'] == 1) {
                switch ($video_data['video_type']) {
                    case '1':
                        // 七牛
                        $qiniuauth = new QiniuAuth(getAppConfig('qiniu_AccessKey', 'qiniuyun'), getAppConfig('qiniu_SecretKey', 'qiniuyun'));
                        // 自动检测是否为HTTPS访问
                        $host = IS_HTTPS ? 'https://' : "http://";
                        // 获取配置的访问域名
                        $domain = getAppConfig('qiniu_Domain', 'qiniuyun');
                        if ($video_data['type'] == 1) {
                            // 视频
                            if ($video_data['is_transcoding']) {
                                $t   = 86400 * 3;
                                $url = $host . $domain . '/' . $video_data['videokey'] . '?pm3u8/0/expires/' . $t;
                            } else {
                                // 未转码
                                $url = $host . $domain . '/' . $video_data['videokey'];
                            }
                        } elseif (in_array($video_data['type'], [2, 4])) {
                            // 音频 文档
                            $url = $host . $domain . '/' . $video_data['videokey'];
                        }
                        $video_address = $qiniuauth->privateDownloadUrl($url, 3600);
                        break;
                    case '2':
                        // 阿里云oss
                        $aliyunoss       = model('Xdata')->get('classroom_AdminConfig:aliyunoss');
                        $accessKeyId     = $aliyunoss['accessKey_id'];
                        $accessKeySecret = $aliyunoss['accessKey_secret'];
                        $endpoint        = $aliyunoss['endpoint'];
                        $bucket          = $aliyunoss['bucket'];
                        $object          = $video_data['videokey'];
                        $options         = [];
                        if ($video_data['type'] == 1 && $video_data['is_transcoding']) {
                            // 视频
                            $options = ['x-oss-process' => 'hls/sign'];
                        }
                        try {
                            $ossClient     = new OssClient($accessKeyId, $accessKeySecret, $endpoint);
                            $video_address = $ossClient->signUrl($bucket, $object, 3600 * 10, 'GET', $options);
                        } catch (OssException $e) {
                            $video_address = '';
                        }
                        break;
                    case '4':
                        // cc
                        $cc_video_config     = model('Xdata')->get('classroom_AdminConfig:ccyun');
                        $client              = new Client(['base_uri' => "http://union.bokecc.com/"]);
                        $info_map['videoid'] = urlencode(t($video_data['videokey']));
                        $info_map['userid']  = urlencode($cc_video_config['cc_userid']);
                        $info_map['format']  = urlencode('json');

                        $time = time();

                        $video_hash_str = createVideoHashedQueryString($info_map, $time);
                        if($video_data['type'] == 2){
                            $cc_url = 'api/audio?';
                        }else{
                            $cc_url = 'api/mobile?';
                        }
                        $info_url      = $cc_url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];
                        $playback_res  = json_decode($client->get($info_url, [])->getBody()->getContents());
                        if($video_data['type'] == 2){
                            $video_address = $playback_res->audio->copy[0]->url;
                        }else{
                            $video_address = $playback_res->video->copy[0]->playurl;
                        }
                        break;
                    case "6":
                        // 华为云储存
                        $huaweiobs_config = model('Xdata')->get('classroom_AdminConfig:huaweiobs');
                        try {
                            $client = new ObsClient([
                                'key'      => $huaweiobs_config['access_key'],
                                'secret'   => $huaweiobs_config['secret_key'],
                                'endpoint' => $huaweiobs_config['endpoint'],
                            ]);
                            $resp = $client->createSignedUrl([
                                'Method'  => 'GET', // 请求方式
                                'Bucket'  => $huaweiobs_config['bucket'], // 桶名称
                                'Key'     => $video_data['videokey'], // key
                                'Expires' => 3600 * 10,
                            ]);
                            $video_address = $resp['SignedUrl'];
                        } catch (ObsException $obsException) {
                            $video_address = '';
                        }
                        break;
                    default:
                        if ($video_data['type'] == 5) {
                            //视频链接
                            $video_address = $video_data['video_address'];
                        } else {
                            $video_address = $video_data['video_address'];
                            $secret        = $_SERVER['HTTP_HOST']; // 密钥
                            $url_info      = parse_url($video_address);
                            $path          = $url_info['path']; // 下载文件
                            if ($path) {
                                if ($video_data['type'] != 3) {
                                    // 下载到期时间,time是当前时间,300表示300秒,也就是说从现在到300秒之内文件不过期
                                    $expire = time() + 3600;
                                    // 用文件路径、密钥、过期时间生成加密串
                                    $md5 = base64_encode(md5($secret . $path . $expire, true));
                                    $md5 = strtr($md5, '+/', '-_');
                                    $md5 = str_replace('=', '', $md5);

                                    $video_address = $video_address . '?m=' . $md5 . '&e=' . $expire;

                                    // 替换访问域名
                                    $video_address = preg_replace('/\w+:\/\/[^\/:]+(:\d+)?/', SITE_URL, $video_address);
                                    if (!\Model\ValidateModel::is('url', $video_address)) {
                                        $video_address = SITE_URL . $video_address;
                                    }
                                }

                            }
                        }
                        break;
                }
            } else {
                $video_address = '';
            }

            // 检测是否为https
            $video_address = IS_HTTPS ? str_replace('http://', 'https://', $video_address) : $video_address;

            $return   = [
                'live_url' => $video_address,
                'type'     => 0,
                'body'     => [],
            ];

        }else{
            if ($data['live_type'] == 1) {  // 展示互动直播training
                $zshd = model('Xdata')->get('live_AdminConfig:zshdConfig');

                if ($res['clientJoin'] != 1) {
                    $this->error = '该直播不允许客户端观看';
                    return false;
                }
                //如果当前直播课程ID 不在 当前模型下已经购买的课程里
                // $tid = M('ZyTeacher')->where("uid=" . $this->mid)->getField('id');

                $field    = 'uname';
                $userInfo = model('User')->findUserInfo($this->mid, $field);
                $uname    = $userInfo['uname'];
                $url      = $res['studentJoinUrl'] . "?nickname=" . $uname . "&token=" . $res['studentClientToken'];
                $return   = [
                    'live_url' => $url,
                    'type'     => 1,
                    'body'     => [
                        'uid'      => (int) $this->mid,
                        'domain'   => $res['studentJoinUrl'],
                        'account'  => $uname,
                        'pwd'      => $res['studentClientToken'],
                        'join_pwd' => $res['studentClientToken'],
                        'number'   => $res['number'],
                        'is_live'  => 1,
                    ],
                ];

                if ($res['invalidDate'] <= $time) {

                    $list_url = $zshd['api_url'] . '/courseware/list?';

                    $param    = 'roomId=' . $res['roomid'];
                    $hash     = $param . '&loginName=' . $zshd['api_key'] . '&password=' . md5($zshd['api_pwd']) . '&sec=true';
                    $list_url = $list_url . $hash;

                    $list_live = getDataByUrl($list_url);
                    $return['body']['is_live']      = 0;
                    $return['body']['livePlayback'] = $list_live['coursewares'][0]['url'] . "?nickname=" . getUsername($this->mid) . "&token={$list_live['coursewares'][0]['token']}";//$list_live['coursewares'][0];
                }
            } elseif ($data['live_type'] == 4) {    // cc直播
                $cc = model('Xdata')->get('live_AdminConfig:ccConfig');

                if ($res['clientJoin'] != 1) {
                    $this->error = '该直播不允许客户端观看';
                    return false;
                }

                $field    = 'uname';
                $userInfo = model('User')->findUserInfo($this->mid, $field);
                $uname    = $userInfo['uname'];
                $url      = $res['studentJoinUrl'] . "&nickname=" . $uname . "&token=" . $res['studentClientToken'];
                $return   = [
                    'live_url' => $url,
                    'type'     => 4,
                    'body'     => [
                        'uid'      => (int) $this->mid,
                        'domain'   => $res['studentJoinUrl'],
                        'account'  => $uname,
                        'pwd'      => $res['studentClientToken'],
                        'join_pwd' => $res['studentClientToken'],
                        'number'   => $res['number'],
                        'roomid'   => $res['roomid'],
                        'userid'   => $cc['user_id'],
                        'is_live'  => 1,
                    ],
                ];
                if ($res['invalidDate'] <= $time) {
                    $return['body']['is_live']      = 0;
                    $return['body']['livePlayback'] = $this->getLivePlayback_Old($section_id);
                }
            } elseif ($data['live_type'] == 5) {    // 微吼直播
                $wh = model('Xdata')->get('live_AdminConfig:whConfig');

                //处理加密url
                $wh_auth_value                             = jiami($this->mid . "," . $res['roomid'] . "," . $time);
                $auth_list                                 = S('wh_auth_key');
                $wh_auth_key_array                         = $auth_list ?: [];
                $wh_auth_key_array['wh_key_' . $this->mid] = $wh_auth_value;
                S('wh_auth_key', $wh_auth_key_array);

                //验证key
                $client = new Client(['base_uri' => 'http://e.vhall.com']);
                $url    = '/api/vhallapi/v2/webinar/whole-auth-url?';

                $query_data['exist_3rd_auth'] = 1;
                $query_data['auth_url']       = SITE_URL . '/auth_whlive.html';
                $query_data['failure_url']    = SITE_URL . "/whlive_fail.html";
                $query_data['auth_type']      = 2;
                $query_data['app_key']        = t($wh['api_key']);
                $query_data['signed_at']      = $time;
                $query_data['sign']           = createSignQueryString($query_data);

                $auth_res = json_decode($client->get($url, ['query' => $query_data])->getBody()->getContents());

                if ($auth_res->code == 200) {
                    $user_info                                 = M('user')->where("uid={$this->mid}")->field('uname,email')->find();
                    $user_info['email'] ?: $user_info['email'] = "eduline@eduline.com";
                    $url                                       = "{$res['studentJoinUrl']}?email={$user_info['email']}&name={$user_info['uname']}";
                    $return                                    = [
                        'live_url' => $url,
                        'type'     => 5,
                        'body'     => [
                            'uid'          => (int) $this->mid,
                            'number'       => $res['roomid'],
                            'api_key'      => $wh['api_key'],
                            'appSecretKey' => $wh['appSecretKey'],
                            'k'            => $wh_auth_value,
                            'is_live'      => 1,
                        ],
                    ];
                    if ($res['invalidDate'] <= $time) {
                        $return['body']['is_live']      = 0;
                        $return['body']['livePlayback'] = 1;
                    }
                } else {
                    $this->error = '第三方直播验证失败';
                }
            } elseif ($data['live_type'] == 6) {    // CC小班课
                $cc = model('Xdata')->get('live_AdminConfig:ccConfig');

                $field    = 'uname';
                $userInfo = model('User')->findUserInfo($this->mid, $field);
                $uname    = $userInfo['uname'];
                if (is_teacher($this->mid)) {
                    $uname      = M('zy_teacher')->where(['uid' => $this->mid])->getField('name');
                    $is_teacher = 1;
                }
                $return = [
                    'type' => 6,
                    'body' => [
                        'uid'              => (int) $this->mid,
                        'account'          => $uname,
                        'is_teacher'       => $is_teacher ?: 0,
                        'teacher_join_pwd' => $res['teacherToken'],
                        'teacher_join_url' => "{$res['teacherJoinUrl']}&autoLogin=true&username={$uname}&password={$res['teacherToken']}",
                        'student_join_pwd' => $res['studentClientToken'],
                        'student_join_url' => "{$res['studentJoinUrl']}&autoLogin=true&username={$uname}&password={$res['studentClientToken']}",
                        'roomid'           => $res['roomid'],
                        'userid'           => $cc['user_id'],
                        'is_live'          => 1,
                    ],
                ];
                if ($res['invalidDate'] <= $time) {

                    $return['body']['is_live']      = 0;
                    $return['body']['livePlayback'] = $this->getLivePlayback_Old($section_id);
                }
            } elseif ($data['live_type'] == 7) {    // eeo直播课
                $eeo_xbk = model('Xdata')->get('live_AdminConfig:eeo_xbkConfig');

                //如果当前直播课程ID 不在 当前模型下已经购买的课程里
                $tid = M('ZyTeacher')->where("uid=" . $this->mid)->getField('id');

                $field    = 'uname';
                $userInfo = model('User')->findUserInfo($this->mid, $field);
                $uname    = $userInfo['uname'];
                if (is_teacher($this->mid)) {
                    $uname      = M('zy_teacher')->where(['uid' => $this->mid])->getField('name');
                    $is_teacher = 1;
                }
                $return = [
                    'type' => 7,
                    'body' => [
                        'uid'              => (int) $this->mid,
                        'account'          => $uname,
                        'is_teacher'       => $is_teacher ?: 0,
                        'teacher_join_pwd' => "",
                        'teacher_join_url' => "",
                        'student_join_pwd' => "",
                        'student_join_url' => "",
                        //'number' => $res['number'],
                        'roomid'           => $res['roomid'],
                        'userid'           => $eeo_xbk['user_id'],
                        'is_live'          => 1,
                    ],
                ];
                if ($res['invalidDate'] <= $time) {

                    $return['body']['is_live']      = 0;
                    $return['body']['livePlayback'] = $this->getLivePlayback_Old($section_id);
                }
            } elseif ($data['live_type'] == 8) {    // 拓课云直播
                $tk    = model('Xdata')->get('live_AdminConfig:tkConfig');
                $uname = model('User')->where(['uid' => $this->mid])->getField('uname');
                $role  = 2;
                if (is_teacher($this->mid)) {
                    $uname = M('zy_teacher')->where(['uid' => $this->mid])->getField('name');
                    $role  = 0;
                }
                $url = $this->getTkLiveUri(2, $res['studentClientToken'], $res['roomid'], $uname, $res['id']);
                $return   = [
                    'type'  => 8,
                    'body'  => [
                        'uid'     => (int) $this->mid,
                        'account' => $uname,
                        'domain'  => $role ? $res['studentJoinUrl']:$res['teacherJoinUrl'],
                        'role'    => $role,
                        'pwd'     => $role ? $res['studentClientToken']:$res['teacherToken'],
                        'roomid'  => $res['roomid'],
                        'number'  => $res['number'],
                        'is_live' => 1,
                        'url'     => $url,
                        'scene'   => $res['scene'],
                    ], 
                ];

                if ($res['invalidDate'] <= $time) {
                    $return['body']['is_live']      = 0;
                    $tk_config = model('Xdata')->get('live_AdminConfig:tkConfig');
                    $client = new Client(['base_uri' => $tk_config['api_url']]);
                    $url    = '/WebAPI/getrecordlist?';

                    $playback_map['key']    = $tk_config['api_key'];
                    $playback_map['serial'] = $res['roomid'];

                    $playback_res = json_decode($client->get($url, ['query' => $playback_map])->getBody()->getContents());
                    $url_header   = str_replace('https:', 'http:', $tk_config['api_url']) . ":8081";
                    $return['body']['livePlayback'] = ($is_api ? $url_header : $tk_config['api_url']) . $playback_res->recordlist[0]->recordpath;
                }
            } elseif ($data['live_type'] == 9) {    // 展示互动直播webcast
                //展视互动-webcast模式
                $uname = getUserName($this->mid);

                $url = $res['studentJoinUrl'] . "?nickName=" . $uname . "&token=" . $res['studentToken'];
                $url = str_replace("http://", "https://", $url);
                $return   = [
                    'live_url' => $url,
                    'type'     => 9,
                    'body'     => [
                        'uid'      => (int) $this->mid,
                        'domain'   => $res['studentJoinUrl'],
                        'account'  => $uname,
                        'pwd'      => $res['studentToken'],
                        'join_pwd' => $res['studentToken'],
                        'number'   => $res['number'],
                        'is_live'  => 1,
                    ],
                ];

                if ($res['invalidDate'] <= $time && $res['playback_url']) {
                    $return['body']['is_live']      = 0;
                    $return['body']['livePlayback'] = $res['playback_url'];
                }
            } elseif ($data['live_type'] == 10 || $data['live_type'] == 11) {    // 百家云直播
                //百家云
                $uname = getUserName($this->mid);

                //进入课堂链接处理
                //数据组装
                $api_url = $this->bjy_config['api_url'] . '/web/room/enter?';
                $query_map['room_id']       = $res['roomid'];
                $query_map['user_number']   = $this->mid;
                $query_map['user_name']     = $uname;
                $query_map['user_avatar']   = getUserFace($this->mid,'m');
                $query_map['user_role']     = 0;//学生
                //进入直播参数处理
                $param = '';
                foreach ($query_map as $key => $value) {
                    if($key == 'user_name' || $key == 'user_avatar'){
                        $value = urlencode($value);
                    }
                    $param .= $key . '=' . $value . '&';
                }
                $param_code = trim($param, '&');
                //sign签名处理
                $live_hash_str = createBjyLiveHashedQueryString($query_map);
                $url           = $api_url . $param_code .'&sign=' . $live_hash_str['hash'];
                $url           = str_replace("http://", "https://", $url);

                $return   = [
                    'live_url' => $url,
                    'type'     => $data['live_type'],
                    'body'     => [
                        'uid'      => (int) $this->mid,
                        'domain'   => $this->bjy_config['api_url'],
                        'account'  => $uname,
                        'pwd'      => $res['studentToken'],
                        'join_pwd' => $res['studentToken'],
                        'number'   => $res['number'],
                        'is_live'  => 1,
                        'roomid'   => $res['roomid'],
                        'sign'     => $live_hash_str['hash'],
                    ],
                ];

                if ($res['invalidDate'] <= $time && $res['playback_url']) {
                    $return['body']['is_live']      = 0;
                    $return['body']['livePlayback'] = $res['playback_url'];
                }
            }

        }
        
        return $return;
    }

    /**
     * @name 获取我购买的直播课程列表
     */
    public function getMyLiveList($map, $count)
    {
        $data = $this->where($map)->join("as d INNER JOIN `" . C('DB_PREFIX') . "zy_order_live` o ON o.live_id = d.id AND o.pay_status = 3 AND o.uid = " . $this->mid)->field('*,d.id as id')->order("o.id DESC")->findPage($count);
        if ($data['data']) {
            $data['data'] = $this->haddleData($data['data']);
        }
        return $data;
    }

    /**
     * @name 获取我的授课（讲师）
     */
    public function getTeacherLiveList($map, $count)
    {
        $data = $this->where($map)->findPage($count);
        if ($data['data']) {
            $data['data'] = $this->haddleData($data['data']);
        }
        return $data;
    }

    /**
     * @name 获取指定直播课程指定用户可以使用的优惠券
     */
    public function getCanuseCouponList($live_id = 0, $canot = 0)
    {
        if ($live_id) {
            $fields = $this->where(['id' => $live_id])->field(['t_price', 'mhm_id'])->find();
            $price  = $fields['t_price'];
            if ($canot == 1) {
                $coupons = D('Coupon', 'classroom')->getCanuseCouponList($this->mid, [1, 2]);
            } else {
                $coupons = D('Coupon', 'classroom')->getCanuseCouponList($this->mid, [1, 2], 'AND c.sid = ' . $fields['mhm_id']);
            }
            if ($coupons) {
                if (!$canot) {
                    //过滤全额抵消的优惠券
                    foreach ($coupons as $k => $v) {
                        switch ($v['type']) {
                            case "1":
                                //价格低于门槛价 || 至少支付0.01
                                if ($v['maxprice'] != '0.00' && $price < $v['maxprice'] || $price - $v['price'] <= 0) {
                                    unset($coupons[$k]);
                                }
                                break;
                            case "2":
                            default:
                                break;
                        }
                    }
                } else {
                    foreach ($coupons as $k => $v) {
                        if ($v['mhm_id'] == $fields['mhm_id']) {
                            switch ($v['type']) {
                                case "1":
                                    //价格低于门槛价 || 至少支付0.01
                                    if ($v['maxprice'] != '0.00' && $price >= $v['maxprice']) {
                                        unset($coupons[$k]);
                                    }
                                    break;
                                case "2":
                                    unset($coupons[$k]);
                                    break;
                                default:
                                    break;
                            }
                        }
                    }
                }
            }
        }
        return $coupons ? array_values($coupons) : [];
    }
    /**
     * @name 搜索直播
     */
    public function getListBySearch($map, $limit = 20, $order = 'ctime desc')
    {
        if ($map['vip_level']) {
            //获取vip的模式
            $vip_pattern_config = model('Xdata')->get('admin_Config:vipPatternConfig');
            if ($vip_pattern_config['vip_switch'] == 1) {
                //阶梯模式
                $vip_map['is_del'] = 0;
                $vip_map['sort']   = array('elt', M('user_vip')->where('is_del=0 and id=' . $map['vip_level'])->getField('sort'));
                $user_vip      = M('user_vip')->where($vip_map)->field('id')->findAll();
                $user_vip      = getSubByKey($user_vip, 'id');
                $user_vip      = implode(',', $user_vip);
                unset($map['vip_level']);
                $map['_string'] = " vip_level in ($user_vip) ";
            }
        }
        $list         = $this->getLiveInfo($limit, $order, $map);
        $list['data'] = $this->haddleData($list['data'], true);
        return $list;
    }
    /**
     * @name 获取最近直播
     */
    public function getLatelyLive($limit = 10)
    {
        $time = time();
        $list = $this->liveRoom->where(['startDate' => ['elt', $time], 'invalidDate' => ['egt', $time], 'is_del' => 0, 'is_active' => 1])->limit($limit)->order('startDate asc')->select();
        $res  = array();
        if ($list) {
            static $liveInfo;
            foreach ($list as $k => $v) {
                if (!$liveInfo[$v['live_id']]) {
                    $info[0] = $this->where(['id' => $v['live_id'], 'is_del' => 0, 'is_activity' => 1, 'type' => 2, 'uctime' => array('GT', time())])->find();
                } else {
                    $info[0] = $liveInfo[$v['live_id']];
                }
                if ($info[0]) {
                    $data = $this->haddleData($info, false)[0];
                    unset($data['school_info']);
                    $liveInfo[$v['live_id']] = $data;
                    $data['sections']        = $this->getSections($v['live_id'], 0, $data, array('id' => $v['id']));
                    array_push($res, $data);
                    unset($data);
                }
            }
        }
        return $res;
    }

    /**
     * 获取指定时间段内的直播
     */
    public function getLiveByTimespan($stime = 0, $etime = 0, $limit = 10, $page = 1)
    {
        $where = ['startDate' => ['elt', $stime], 'invalidDate' => ['egt', $etime], 'is_del' => 0, 'is_active' => 1];
        $start = ($page - 1) * $limit;

        $list = $this->liveRoom->where($where)->limit($start . ',' . $limit)->select();

        $res = array();
        if ($list) {
            static $liveInfo;
            foreach ($list as $k => $v) {
                if (!$liveInfo[$v['live_id']]) {
                    $info[0] = $this->where(['id' => $v['live_id'], 'is_del' => 0, 'is_activity' => 1, 'type' => 2, 'uctime' => array('GT', time())])->find();
                } else {
                    $info[0] = $liveInfo[$v['live_id']];
                }
                if ($info[0]) {
                    $data                    = $this->haddleData($info, false)[0];
                    $liveInfo[$v['live_id']] = $data;
                    $data['sections']        = $this->getSections($v['live_id'], 0, $data, array('id' => $v['sid']));
                    array_push($res, $data);
                    unset($data);
                }
            }

        }
        return $res;
    }
    /**
     * 获取指定时间段内的直播
     */
    public function getLiveByTime($time = 0, $limit = 10)
    {
        $initial_time       = strtotime(date('Y-m-d', $time));
        $where['is_del']    = 0;
        $where['is_active'] = 1;
        $end_time           = $initial_time + 86400;
        $where['_string']   = "(startDate < $end_time && invalidDate >= $end_time)";

        $live_list = $this->liveRoom->where($where)->field('live_id,startDate')->findALL() ?: [];

        $list               = [];
        $map['is_del']      = 0;
        $map['is_activity'] = 1;
        $map['uctime']      = array('GT', time());
        $map['listingtime'] = array('LT', time());
        if (count($live_list) != 0) {
            foreach ($live_list as $k => $val) {
                $map['id'] = $val['live_id'];
                if (D('ZyVideo', 'course')->where($map)->getField('id') == '') {
                    unset($live_list[$k]);
                };
            }
            if (count($live_list) == 0) {
                unset($live_list);
            }
            $live_list = array_column($live_list, 'startDate', 'live_id');
            asort($live_list);
        }
        $live_id      = implode(',', array_keys($live_list));
        $map['id']    = ['in', $live_id];
        $info         = D('ZyVideo', 'course')->where($map)->findPage($limit);
        $info['data'] = $this->haddleData($info['data'], false);
        foreach ($info['data'] as $key => $val) {
            $info['data'][$key]['sections'] = $this->getSections($val['id'], 0, $val);
            array_push($list, $info['data'][$key]);
            unset($info['data'][$key]);
        }
        return $list;
    }

    /**
     * 获取CC直播回放
     */
    public function getLivePlayback_Old($live_id = 0)
    {
        $cc        = model('Xdata')->get('live_AdminConfig:ccConfig');
        $live_info = $this->liveRoom->where('id=' . $live_id)->field('roomid,studentClientToken,playback_url')->find();

        $info_url = $cc['api_url'] . '/live/info?';

        $if_map['roomid'] = urlencode($live_info['roomid']);
        $if_map['userid'] = urlencode($cc['user_id']);

        $time = time();

        $live_hash_str = createLiveHashedQueryString($if_map, $time);
        $info_url      = $info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

        $info_res = getDataByUrl($info_url);
        //处理没有回放的数据
        unset($v);
        foreach($info_res['lives'] as $k=>$v){
            if($v['recordVideoStatus'] == 0){
                unset($info_res['lives'][$k]);
            }
        }
        unset($v);
        
        if ($info_res['result'] == "OK") {
            $playback_url = $info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl'] . "&viewername=currency_playback&autoLogin=true&viewertoken={$live_info['studentClientToken']}";
            $playback_url = str_replace("http://", "https://", $playback_url);
            if (!$info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl']) {
                $res = 0;
            } else {
                $res = $info_res['lives'][max(array_keys($info_res['lives']))]['id'];
            }
            if (!$live_info['playback_url']) {
                $this->liveRoom->where('id=' . $live_id)->save(['playback_url' => $playback_url]);
            }
        } else {
            $res = 0;
        }
        return $res;
    }

    public function getLivePlayback($live_room_id)
    {
        $live_room_info = $this->liveRoom->where('id=' . intval($live_room_id))->field('live_id,roomid,studentClientToken,playback_url,type,is_playback')->find();

        $liveInfo = M('zy_video')->where('type=2 and id=' . $live_room_info['live_id'])->find();
        if (!$liveInfo) {
            $this->error = '课程不存在';
            return false;
        }
        if (!$live_room_info) {
            $this->error = '直播课时不存在';
            return false;
        }

        if ($live_room_info['invalidDate'] >= time()) {
            $this->error = '直播暂未结束';
            return false;
        }

        $time = time();
        if ($live_room_info['type'] == 1) {
            //正则匹配展示互动URL
            $api_url   = $this->zshd_config['api_url'];
            $url_match = "/^(http:\/\/|https:\/\/)?([a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,6}/";
            $match     = preg_match($url_match, $api_url, $matches);
            if ($match == 1) {
                $zshd_url = $matches[0];
            } else {
                $this->error = "额 服务器查询失败了。。";
                return false;
            }
            $client = new Client(['base_uri' => $zshd_url]);
            $url    = '/integration/site/training/courseware/list?';

            $query_data['roomId']    = $live_room_info['roomid'];
            $query_data['loginName'] = $this->zshd_config['api_key'];
            $query_data['password']  = md5($this->zshd_config['api_pwd']);
            $query_data['sec']       = 'true';

            $list_live = json_decode($client->get($url, ['query' => $query_data])->getBody()->getContents());

            if ($list_live->code == 0) {
                if (!$list_live->coursewares[0]->url) {
                    $this->error = "该直播课时还没有回放。。";
                    return false;
                }
                $playback_url = $list_live->coursewares[0]->url . "?nickname=currency_playback&token={$list_live->coursewares[0]->token}";

                $playback_url = str_replace("http://", "https://", $playback_url);

                $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);

                if ($playback_res) {
                    return true;
                } else {
                    $this->error = "发布失败";
                    return false;
                }
            } else {
                $this->error = "额 服务器查询失败了。。";
                return false;
            }
        } else if ($live_room_info['type'] == 4) {

            $info_url = $this->cc_config['api_url'] . '/live/info?';

            $if_map['roomid'] = urlencode($live_room_info['roomid']);
            $if_map['userid'] = urlencode($this->cc_config['user_id']);

            $time = time();

            $live_hash_str = createLiveHashedQueryString($if_map, $time);
            $info_url      = $info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $info_res = getDataByUrl($info_url);

            //处理没有回放的数据
            unset($v);
            foreach($info_res['lives'] as $k=>$v){
                if($v['recordVideoStatus'] == 0){
                    unset($info_res['lives'][$k]);
                }
            }
            unset($v);

            if ($info_res['result'] == "OK") {
                $playback_url = $info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl'] . "&viewername=currency_playback&autoLogin=true&viewertoken={$live_room_info['studentClientToken']}";
                $playback_url = str_replace("http://", "https://", $playback_url);
                if (!$info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl']) {
                    $this->error = "该直播课时还没有回放。。";
                    return false;
                }
                $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);

                if ($playback_res) {
                    return true;
                } else {
                    $this->error = "发布失败";
                    return false;
                }
            } else {
                $this->error = "额 服务器查询失败了。。";
                return false;
            }
        } else if ($live_room_info['type'] == 5) {
            $user_info = M('user')->where("uid={$this->mid}")->field('uname,email')->find();

            //处理加密url
            $wh_auth_value                             = jiami($this->mid . "," . $live_room_info['roomid'] . "," . $time);
            $auth_list                                 = S('wh_auth_key');
            $wh_auth_key_array                         = $auth_list ?: [];
            $wh_auth_key_array['wh_key_' . $this->mid] = $wh_auth_value;
            S('wh_auth_key', $wh_auth_key_array);

            //验证key
            $client = new Client(['base_uri' => $this->wh_config['api_url']]);
            $url    = '/api/vhallapi/v2/webinar/whole-auth-url?';

            $query_data['exist_3rd_auth'] = 1;
            $query_data['auth_url']       = SITE_URL . '/auth_whlive.html';
            $query_data['failure_url']    = SITE_URL . '/whlive_fail.html';
            $query_data['auth_type']      = 2;
            $query_data['app_key']        = t($this->wh_config['api_key']);
            $query_data['signed_at']      = time();
            $query_data['sign']           = createSignQueryString($query_data);

            $auth_res = json_decode($client->get($url, ['query' => $query_data])->getBody()->getContents());

            if ($auth_res->code == 200) {
                $user_info['email'] ?: $user_info['email'] = "eduline@eduline.com";

                //验证key
                $pack_url = '/api/vhallapi/v2/record/list';

                $pl_data['webinar_id'] = $live_room_info['roomid'];
                $pl_data['auth_type']  = $find_data['auth_type']  = 2;
                $pl_data['app_key']    = $find_data['app_key']    = t($this->wh_config['api_key']);
                $pl_data['signed_at']  = $find_data['signed_at']  = time();
                $pl_data['sign']       = createSignQueryString($pl_data);

                $info_res = json_decode($client->get($pack_url, ['query' => $query_data])->getBody()->getContents());

                $playback_url = '';
                if ($info_res->code == 200) {
                    $playback_data = $info_res->data->lists;
                    foreach ($playback_data as $key => $val) {
                        if ($val->is_default == 1) {
                            $playback_url .= $val->url;
                        }
                    }
                    $playback_url = $this->wh_config['api_url'] . "/webinar/inituser/{$live_room_info['roomid']}?k={$wh_auth_value}";

                    $playback_url = str_replace("http://", "https://", $playback_url);

                    $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);

                    if ($playback_res) {
                        return true;
                    } else {
                        $this->error = "发布失败";
                        return false;
                    }
                } else if ($info_res->code == 10019) {
                    $this->error = "该直播课时还没有回放。。";
                    return false;
                } else {
                    $this->error = "额 服务器查询失败了。。";
                    return false;
                }
            } else {
                $this->error = "第三方直播验证失败";
                return false;
            }
        } else if ($live_room_info['type'] == 6) {
            $this->error = "暂不支持直播回放";
            return false;

            $info_url = $this->cc_config['api_url'] . '/live/info?';

            $if_map['roomid'] = urlencode($live_room_info['roomid']);
            $if_map['userid'] = urlencode($this->cc_config['user_id']);

            $time = time();

            $live_hash_str = createLiveHashedQueryString($if_map, $time);
            $info_url      = $info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $info_res = getDataByUrl($info_url);

            if ($info_res['result'] == "OK") {
                $playback_url = $info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl'] . "&viewername=currency_playback&autoLogin=true&viewertoken={$live_room_info['studentClientToken']}";
                if (!$info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl']) {
                    $this->error = "该直播课时还没有回放。。";
                    return false;
                }

                $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);

                if ($playback_res) {
                    return true;
                } else {
                    $this->error = "发布失败";
                    return false;
                }
            } else {
                $this->error = "额 服务器查询失败了。。";
                return false;
            }
        } else if ($live_room_info['type'] == 7) {
            $user_url = $this->eeo_xbkConfig['api_url'] . "getClassVideo";

            $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . time());
            $query_public_data['timeStamp'] = time();
            $live_playback_data['courseId'] = $liveInfo['live_course_id'];
            $live_playback_data['classId']  = $live_room_info['roomid'];

            $live_user_res = getDataByPostUrl($user_url, array_merge($query_public_data, $live_playback_data));

            if ($live_user_res->error_info->errno == 1) {
                $playback_url = $live_user_res->data->VodInfo->FileList[0]->Playset[0]->Url;
            } else {
                $this->error = "该直播课时还没有回放。。";
            }

            $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);

            if ($playback_res) {
                return true;
            } else {
                $this->error = "发布失败";
                return false;
            }
        } else if ($live_room_info['type'] == 8) {
            $client = new Client(['base_uri' => $this->tk_config['api_url']]);
            $url    = '/WebAPI/getrecordlist?';

            $playback_map['key']    = $this->tk_config['api_key'];
            $playback_map['serial'] = $live_room_info['roomid'];

            $playback_res = json_decode($client->get($url, ['query' => $playback_map])->getBody()->getContents());

            $playback_url = $playback_res->recordlist[0]->playpath;

            if($playback_url){
                $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);
            }

            if ($playback_url && $playback_res) {
                return true;
            } else {
                $this->error = "发布失败";
                return false;
            }
        } elseif ($live_room_info['type'] == 9) {
            // 查找是否已经保存了回放地址
            if ($live_room_info['playback_url']) {
                // 存在地址,直接更改状态
                $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1]);
            } else {
                // 请求获取回放地址
                $client      = new Client(['base_uri' => $this->zshdWebcast_config['api_url']]);
                $post_params = [
                    'webcastId' => $live_room_info['roomid'],
                    'sec'       => 'true',
                    'loginName' => $this->zshdWebcast_config['api_key'],
                    'password'  => md5($this->zshdWebcast_config['api_pwd']),
                ];
                $result = $client->post('record/info', ['form_params' => $post_params]);
                $result = $result->getBody()->getContents();
                $live   = @json_decode($result, true);
                if ($live['code'] != 0 || !$live['recordList']) {
                    $playback_res = false;
                } else {
                    $playback_url = $live['recordList'][0]['url'] . '?nickName=[username]&token=' . $live['recordList'][0]['password'];
                    $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);
                }
            }
            if ($playback_res) {
                return true;
            } else {
                $this->error = "发布失败";
                return false;
            }
        } elseif ($live_room_info['type'] == 10 || $live_room_info['type'] == 11) {
            // 请求获取回放地址
            //直播方数据组装
            $url = $this->bjy_config['api_url'] . '/openapi/playback/getPlayerToken?';
            
            $client      = new Client();
            $post_params = [
                'partner_id' => $this->bjy_config['partner_id'],
                'room_id'    => $live_room_info['roomid'],
                'expires_in' => 0,
                'timestamp'  => time(),
            ];
            //sign签名处理
            $live_hash_str = createBjyLiveHashedQueryString($post_params);
            $post_params['sign'] = $live_hash_str['hash'];

            $result = $client->post($url, ['form_params' => $post_params]);
            $result = $result->getBody()->getContents();
            $live   = @json_decode($result, true);
            
            if ($live['code'] != 0) {
                $playback_res = false;
            } else {
                $playback_url = $this->bjy_config['api_url'] . '/web/playback/index?' . 'classid='. $live_room_info['roomid'] .'&token='. $live['data']['token'];
                $playback_url = str_replace("http://", "https://", $playback_url);
                $playback_res = $this->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);
            }
            if ($playback_res) {
                return true;
            } else {
                $this->error = "发布失败";
                return false;
            }
        }
    }

    //制造微吼用户
    public function operWhUser($mid)
    {

        $wh_config = model('Xdata')->get('live_AdminConfig:whConfig');

        $query_data['auth_type'] = $find_data['auth_type'] = 2;
        $query_data['app_key']   = $find_data['app_key']   = t($wh_config['api_key']);
        $query_data['signed_at'] = $find_data['signed_at'] = time();

        $user_info = model('User')->where(['uid' => $mid])->field('uid,uname,email,phone')->find();

        $url                         = $wh_config['api_url'] . '/api/vhallapi/v2/user/get-user-id';
        $query_data['third_user_id'] = $user_info['uid'];
        $query_data['sign']          = createSignQueryString($query_data);

        $find_live_user = getDataByPostUrl($url, $query_data);
        unset($query_data['sign']);

        $rund_pwdstr = rand(10000, 99999);
        //$rund_encry_pwdstr = McryptECB::encrypt("eduline-wh".$user_info['uid'].$rund_pwdstr);
        $rund_encry_pwdstr = "eduline-wh" . $user_info['uid'] . $rund_pwdstr;

        if ($find_live_user->code != 200) {
            //新增用户
            $url = $wh_config['api_url'] . '/api/vhallapi/v2/user/register';

            $query_data['pass']                        = $rund_encry_pwdstr;
            $query_data['name']                        = $user_info['uname'];
            $user_info['email'] ? $query_data['email'] = $user_info['email'] : '';
            $user_info['phone'] ? $query_data['phone'] = $user_info['phone'] : '';
            $query_data['sign']                        = createSignQueryString($query_data);

            $live_user_res = getDataByPostUrl($url, $query_data);

            if ($live_user_res->code == 200) {
                $user_id = $live_user_res->data->user_id;
            } else if ($live_user_res->code == 10034) {
                return 404;
            }
        } else {
            $uri                                       = $wh_config['api_url'] . '/api/vhallapi/v2/user/update';
            $query_data['third_user_id']               = $user_info['uid'];
            $query_data['pass']                        = $rund_encry_pwdstr;
            $query_data['name']                        = $user_info['uname'];
            $user_info['email'] ? $query_data['email'] = $user_info['email'] : '';
            $user_info['phone'] ? $query_data['phone'] = $user_info['phone'] : '';
            $query_data['sign']                        = createSignQueryString($query_data);

            $live_user_res = getDataByPostUrl($uri, $query_data);

            if ($live_user_res->code == 200) {
                $user_id = $live_user_res->data->user_id;
            } else if ($live_user_res->code == 10074) {
                unset($query_data['pass'], $query_data['phone'], $query_data['sign']);
                $query_data2          = $query_data;
                $rund_pwdstr          = rand(10000, 99999);
                $rund_encry_pwdstr    = "eduline-wh" . $user_info['uid'] . $rund_pwdstr;
                $query_data2['pass']  = $rund_encry_pwdstr;
                $query_data2['phone'] = '';
                $query_data2['sign']  = createSignQueryString($query_data2);
                $live_user_res2       = getDataByPostUrl($uri, $query_data2);
                $user_id              = $live_user_res2->data->user_id;
            } else if ($live_user_res->code == 10034) {
                return 404;
            }
        }

        $data['user_id']           = $user_info['uid'] ?: 0;
        $data['pwd_str']           = $rund_pwdstr;
        $data['rund_encry_pwdstr'] = $rund_encry_pwdstr;
        $data['name']              = $user_info['uname'] ?: "";
        $data['email']             = $user_info['email'] ?: "";
        $data['phone']             = $user_info['phone'] ?: "";

        return $data;
    }

}
