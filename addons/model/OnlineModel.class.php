<?php
namespace Model;

use Eduline\Model;
use Eduline\Page;

/**
 * 在线统计模型 - 业务逻辑模型
 * @author jason <yangjs17@yeah.net>
 * @version TS3.0
 */
class OnlineModel extends Model
{

    private $today          = 0; // 今日日期字符串
    private $todayTimestamp = 0; // 今日0点的时间戳
    private $check_point    = 0; // 查询在线起始时间点的时间戳
    private $check_step     = 1200; // 检查在线用户步长，10分钟检查一次
    private $stats_step     = 1800; // 统计在线用户步长，30分钟

    /**
     * 初始化方法，数据库配置、连接初始化
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->today          = date('Y-m-d');
        $this->todayTimestamp = strtotime(date('Y-m-d'));
    }

    /**
     * 获取统计列表
     * @param string $where 查询条件
     * @param integer $limit 结果集数目，默认为30
     * @return array 统计列表数据
     */
    public function getStatsList($where = '1', $limit = 30)
    {
        $p        = $_REQUEST['p'] ? $_REQUEST['p'] : 1;
        $start    = ($p - 1) * $limit;
        $sqlCount = "SELECT COUNT(1) as count FROM " . C('DB_PREFIX') . "online_stats WHERE {$where} ";
        if ($count = $this->query($sqlCount)) {
            $count = $count[0]['count'];
        } else {
            $count = 0;
        }

        $sql = "SELECT * FROM " . C('DB_PREFIX') . "online_stats WHERE {$where} LIMIT $start,$limit";

        $data = $this->query($sql);

        $p                    = new Page($count, $limit);
        $output['count']      = $count;
        $output['totalPages'] = $p->totalPages;
        $output['totalRows']  = $p->totalRows;
        $output['nowPage']    = $p->nowPage;
        $output['html']       = $p->show();
        $output['data']       = $data;

        return $output;
    }

    /**
     * 执行统计
     * @return void
     */
    public function dostatus()
    {
        // 获取最大ID
        $sql    = 'SELECT MAX(id) AS max_id FROM ' . C('DB_PREFIX') . 'online_logs WHERE statsed = 0';
        $max_id = $this->query($sql);
        $max_id = @$max_id['0']['max_id'];
        if (empty($max_id)) {
            return false;
        } else {
            $sql = "UPDATE " . C('DB_PREFIX') . "online_logs SET statsed = 1 WHERE id < {$max_id}";
            $this->execute($sql);
        }
        // 开始统计
        // TODO:需要计划任务支持移动上一日数据到备份表，现在在每次统计之后备份今天之前的数据到备份表
        // 从logs累计总的用户数，总的游客数到stats表
        $userDataSql = "SELECT COUNT(1) AS pv, COUNT(DISTINCT uid) AS pu, COUNT(distinct(ip)) AS guestpu, `day`, isGuest
                    FROM `" . C('DB_PREFIX') . "online_logs`
                    WHERE id <= {$max_id}
                    GROUP BY day, isGuest";

        $userData = $this->query($userDataSql);

        if (!empty($userData)) {
            $upData = array();
            foreach ($userData as $v) {
                if ($v['isGuest'] == 0) {
                    // 注册用户
                    $upData[$v['day']]['total_users'] = $v['pu'];
                    $upData[$v['day']]['total_pageviews'] += $v['pv'];
                } else {
                    // 游客
                    $upData[$v['day']]['total_guests'] = $v['guestpu'];
                    $upData[$v['day']]['total_pageviews'] += $v['pv'];
                }
            }
            foreach ($upData as $k => $v) {
                $sql      = "SELECT id FROM " . C('DB_PREFIX') . "online_stats WHERE day = '{$k}'";
                $issetRow = $this->query($sql);
                if (empty($issetRow)) {
                    $sql = "INSERT INTO " . C('DB_PREFIX') . "online_stats (`day`,`total_users`,`total_guests`,`total_pageviews`)
                         VALUES ('{$k}','{$v['total_users']}','{$v['total_guests']}','{$v['total_pageviews']}')";
                } else {
                    $sql = " UPDATE " . C('DB_PREFIX') . "online_stats
                         SET total_users = '{$v['total_users']}',
                         total_guests = '{$v['total_guests']}',
                         total_pageviews = {$v['total_pageviews']}
                         WHERE day = '{$k}'";
                }
                $this->execute($sql);
            }
        }

        // 从online表统计在线用户到most_onine_user表
        $this->checkOnline();
        // // 将logs表中今天之前的的数据移动到bak表
        // $sql = "INSERT INTO " . C('DB_PREFIX') . "online_logs_bak SELECT * FROM `" . C('DB_PREFIX') . "online_logs` WHERE day <='" . date('Y-m-d', strtotime('-1 day')) . "'";
        // $this->execute($sql);
        // 删除logs表中六个月之前的数据
        $sql = " DELETE FROM `" . C('DB_PREFIX') . "online_logs` WHERE day <='" . date('Y-m-d', strtotime('-6 month')) . "'";
        // 统计结束
        $this->execute($sql);
    }

    /**
     * 在线用户检查及入库
     * @return void
     */
    public function checkOnline()
    {
        $startTime = time() - $this->stats_step;
        $day       = date('Y-m-d');
        // 今日统计数据
        $sql     = "SELECT * FROM " . C('DB_PREFIX') . "online_stats WHERE day ='{$day}'";
        $dayData = $this->query($sql);

        if (!empty($dayData)) {
            // 在线注册用户
            $sql        = "SELECT COUNT(1) AS pu FROM " . C('DB_PREFIX') . "online WHERE uid !=0 AND activeTime  >= {$startTime}";
            $onlineData = $this->query($sql);

            $set = array();
            if ($onlineData && $onlineData[0]['pu'] > 0 && $onlineData[0]['pu'] > $dayData[0]['most_online_users']) {
                $set[] = 'most_online_users = ' . $onlineData[0]['pu'];
            }
            // 在线游客
            $sql             = "SELECT COUNT(ip) AS pu FROM " . C('DB_PREFIX') . "online WHERE uid = 0 AND activeTime >= {$startTime}";
            $onlineGuestData = $this->query($sql);
            if ($onlineGuestData && $onlineGuestData[0]['pu'] > 0 && $onlineGuestData[0]['pu'] > $dayData[0]['most_online_guests']) {
                $set[] = ' most_online_guests = ' . $onlineGuestData[0]['pu'];
            }
            $mostUser = intval($onlineData[0]['pu']) + intval($onlineGuestData[0]['pu']);
            if (empty($mostUser)) {
                $mostUser = 1;
            }
            if ($mostUser >= $dayData[0]['most_online']) {
                $set[] = ' most_online = ' . $mostUser;
                $set[] = ' most_online_time  =' . time();
            }

            if (!empty($set)) {
                $sql = " UPDATE " . C('DB_PREFIX') . "online_stats SET " . implode(',', $set) . " WHERE day = '{$day}'";
                $this->execute($sql);
            }
        }
    }

    /**
     * 获取指定用户最后操作的IP地址信息
     * @param array $uids 指定用户ID数组
     * @return array 指定用户最后操作的IP地址信息
     */
    public function getLastOnlineInfo($uids)
    {
        $map['uid'] = array('IN', $uids);
        $data       = D()->table(C('DB_PREFIX') . 'online')->where($map)->getHashList('uid', 'ip');

        return $data;
    }

    /**
     * 获取指定用户的操作日志 - 分页型
     * @param integer $uid 用户ID
     * @param array $map 查询条件
     * @param integer $count 结果集数目，默认为20
     * @param string $order 排序条件，默认为day DESC
     * @return array 指定用户的操作日志 - 分页型
     */
    public function getUserOperatingList($uid, $map, $count = 20, $order = 'id DESC')
    {
        $map['uid'] = $uid;
        $data       = D()->table(C('DB_PREFIX') . 'online_logs_bak')->where($map)->order($order)->findPage($count);

        return $data;
    }

    /**
     * 获取数据看板列表
     * @param string $where 查询条件
     * @return array 统计列表数据
     *
     */
    public function getDataCount($where, $mhm_id, $time)
    {
        $total = [];
        if ($mhm_id) {
            $tid     = D('ZyTeacher', 'classroom')->getSchoolAllTeacher($mhm_id);
            $new_tid = implode(',', $tid);
            $vid     = D('ZyVideo', 'course')->getSchoolAllVideo($mhm_id);
            $new_vid = implode(',', $vid);
            if ($where) {
                $whereOrder   = $where . "AND mhm_id= {$mhm_id}";
                $whereReview  = $where . "AND oid IN ({$new_vid}) ";
                $whereTeacher = $where . "AND tid IN ({$new_tid}) ";
            } else {
                $whereOrder   = " mhm_id= '{$mhm_id}' ";
                $whereTeacher = " tid IN ({$new_tid}) ";
                $whereReview  = " oid IN ({$new_vid}) ";
            }
        } else {
            $whereOrder = $whereTeacher = $whereReview = $where;
        }
        //订单数
        $videoCount   = M('zy_order_course')->where($whereOrder)->count();
        $liveCount    = M('zy_order_live')->where($whereOrder)->count();
        $albumCount   = M('zy_order_album')->where($whereOrder)->count();
        $teacherCount = M('zy_order_teacher')->where($whereTeacher)->count();
        //商品订单
        if (!$mhm_id) {
            $goodsCount = M('goods_order')->where($where)->count();
        }
        //订单总数
        $total['order'] = $videoCount + $liveCount + $albumCount + $teacherCount + $goodsCount ?: 0;

        //获取学员数
        $userCount     = M('user')->where($whereOrder)->count();
        $total['user'] = $userCount ?: 0;

        //课程数
        if ($time) {
            $whereOrder = 'listingtime >' . $time . ' AND type = 1 AND is_activity=1 AND is_del=0 AND mhm_id=' . $mhm_id . ' ';
        } else {
            $whereOrder = 'type = 1 AND is_activity=1 AND is_del=0 AND mhm_id=' . $mhm_id . ' ';
        }
        $courseCount    = M('zy_video')->where($whereOrder)->count();
        $total['video'] = $courseCount ?: 0;

        //评论数
        $reviewCount     = M('zy_review')->where($whereReview)->count();
        $total['review'] = $reviewCount ?: 0;

        //获取提问数
        $commentCount      = M('zy_question')->where($whereReview)->count();
        $total['question'] = $commentCount ?: 0;

        return $total;
    }

    /**
     * 获取学员活跃列表
     * @param string $where 查询条件
     * @return array 统计列表数据
     *
     */
    public function getStudentCount($mhm_id, $time)
    {
        $where = '`ctime` BETWEEN ' . $time[0] . ' AND ' . $time[1];
        $total = 0;
        if ($mhm_id) {
            if (OPEN_SCHOOL) {
                $is_agent = D('School', 'school')->isAgent($mhm_id);
                $default  = D('School', 'school')->getDefaultSchol('id');
            }
            if ($is_agent) {
                $whereOrder = $where . " AND mhm_id={$default} AND agent_mhm_id={$mhm_id}";
            } else {
                $whereOrder = $where . " AND mhm_id= {$mhm_id}";
                if ($default == $mhm_id) {
                    $whereOrder = $whereOrder . " AND agent_mhm_id=0";
                }
            }
            $whereGoods = $where . " AND sid= {$mhm_id}";
        } else {
            $whereOrder = $whereGoods = $where;
        }
        //订单数
        $video = M('zy_order_course')->where($whereOrder)->count();
        $live  = M('zy_order_live')->where($whereOrder)->count();
        $album = M('zy_order_album')->where($whereOrder)->count();
        //商品订单
        $goods   = M('goods_order')->where($whereGoods)->count();
        $classes = M('zy_order_classes')->where($whereOrder)->count();
        // 获取线下课订单/提问数、评论、问答
        if ($mhm_id && !$is_agent) {
            // 线下课订单
            $mapT    = "mhm_id=" . $mhm_id . " AND is_del=0 AND verified_status=1";
            $teacher = 'SELECT `id` FROM `' . C('DB_PREFIX') . 'zy_teacher` WHERE ' . $mapT;
            $joinT   = ' q INNER JOIN (' . $teacher . ') t ON (q.ctime BETWEEN ' . $time[0] . ' and ' . $time[1] . ') AND q.tid=t.id';
            $teacher = M('zy_order_teacher')->join($joinT)->count();
            // 获取提问数、评论、问答
            $map  = "mhm_id=" . $mhm_id . " AND is_del=0 AND is_audit=1 AND is_active=1";
            $user = 'SELECT uid FROM `' . C('DB_PREFIX') . 'user` WHERE ' . $map;
            $join = ' q INNER JOIN (' . $user . ') u ON (q.ctime BETWEEN ' . $time[0] . ' and ' . $time[1] . ') AND q.uid=u.uid';

            $comment = M('zy_question')->join($join)->count();
            $review  = M('zy_review')->join($join)->count();
            $wenda   = M('zy_wenda')->join($join)->count();
        } else {
            $teacher = M('zy_order_teacher')->where($where)->count();
            $comment = M('zy_question')->where($where)->count();
            $review  = M('zy_review')->where($where)->count();
            $wenda   = M('zy_wenda')->where($where)->count();
        }
        $total = (int) $video + (int) $live + (int) $album + (int) $classes + (int) $comment + (int) $review + (int) $wenda + (int) $goods + (int) $teacher;
        return $total;
    }

    /**
     * @name 处理统计数据 -- 合并数组，以二维数组保存数据
     * @param $total_data 已有统计数据
     * @param $data 需要组合的数据
     */
    protected function mergeCountData()
    {
        $data   = func_get_args();
        $return = [];
        $times  = [];
        //合并数据数组key
        foreach ($data as $k => $v) {
            $times      = array_unique(array_merge($times, array_keys($v)));
            $return[$k] = $v;
        }
        unset($data);
        foreach ($times as $k => $v) {
            foreach ($return as &$item) {
                if (array_key_exists($v, $item)) {
                    continue;
                }
                //数据填充
                $item[$v] = 0;
                krsort($item);
            }
        }
        unset($item); //手动释放
        return $return;
    }

    protected function haddleDate($total_data, $data)
    {
        foreach ($data as $k => $v) {
            if (array_key_exists($v['d_time'], $total_data)) {
                $total_data[$v['d_time']] += $v['d_count'];
            } else {
                $total_data[$v['d_time']] = $v['d_count'];
            }
        }

        return $total_data;
    }

    /**
     * @name 递归检测数组是否为空
     */
    public function is_multiArrayEmpty($multiarray)
    {
        if (is_array($multiarray) and !empty($multiarray)) {
            $tmp = array_shift($multiarray);
            if (!$this->is_multiArrayEmpty($multiarray) or !$this->is_multiArrayEmpty($tmp)) {
                return false;
            }

            return true;
        }
        if (empty($multiarray)) {
            return true;
        }

        return false;
    }

}
