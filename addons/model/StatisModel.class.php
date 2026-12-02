<?php
namespace Model;

use Eduline\Model;

class StatisModel extends Model
{

    /**
     * 获取X轴的字段
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-06-12
     * @param  string $time 筛选时间-响应的英文描述
     * @return array
     */
    public static function getxAxis($time = '')
    {
        $xAxis = [
            'step' => 0,
            'data' => [],
        ];
        $type = $time;
        // 匹配是否为时间区间
        if (preg_match('/\d{4}-\d{2}-\d{2}(.*)? ~ \d{4}-\d{2}-\d{2}(.*)?/', $time)) {
            $type = 'timespan';
        }

        switch ($type) {
            // 当天
            case 'today':
                $h = date('H');
                for ($i = 0; $i <= $h; $i++) {
                    array_push($xAxis['data'], $i . ":00");
                }
                break;
            // 时间区域
            case 'timespan':
                list($start_time, $end_time) = explode(' ~ ', $time);
                $end_time                    = strtotime($end_time);
                $end_time                    = $end_time > time() ? time() : $end_time;
                $start_time                  = strtotime($start_time);
                $limit                       = ceil(($end_time - $start_time) / 86400);
                if ($limit <= 1) {
                    // 按小时分段
                    $start_h      = date('H', $start_time);
                    $start_d      = date('Y-m-d', $start_time);
                    $end_h        = date('H', $end_time);
                    $xAxis['day'] = $start_d;
                    for ($start_h; $start_h <= $end_h; $start_h++) {
                        array_push($xAxis['data'], $start_h . ":00");
                    }
                } else {
                    // 按天分段
                    $step = 1;
                    for ($limit; $limit > 0; $limit -= $step) {
                        array_push($xAxis['data'], date('Y-m-d', $end_time - 86400 * ($limit - 1)));
                    }
                    $xAxis['step'] = $step;
                }
                break;
            default:
                // 时间区节点
                $timespan = strtotime(date('Y-m-d', strtotime(str_replace('~', ' ', $time))));
                $h        = strtotime(date('Y-m-d'));
                $limit    = ceil(($h - $timespan) / 86400) - 1;
                $step     = 1;
                for ($limit; $limit > 0; $limit -= $step) {
                    array_push($xAxis['data'], date('Y-m-d', strtotime('-' . $limit . ' day')));
                }
                $xAxis['data'][] = date('Y-m-d');
                $xAxis['step']   = $step;
                break;

        }
        return $xAxis;
    }
    /**
     * 获取Y轴的值
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-06-12
     * @param  array $xAxis 当前X周数据
     * @param  string $type 获取的数据类型
     * @param  array $ext_map 附加条件
     * @return array
     */
    public static function getyAxis($xAxis = [], $type = '', $mhm_id = '', $ext_map = [])
    {
        $yData     = [];
        $step      = intval($xAxis['step']) ?: 0;
        $school_id = is_school($_SESSION['mid']);

        if (!$mhm_id) {
            $mhm_id = (OPEN_SCHOOL && $school_id) ? $school_id : 0;
        }
        if (OPEN_SCHOOL) {
            $is_agent = D('School', 'school')->isAgent($mhm_id);
            $default  = D('School', 'school')->getDefaultSchol('id');
        }
        foreach ($xAxis['data'] as $x) {
            if ($step == 0) {

                if ($xAxis['day']) {
                    $wTime = strtotime($xAxis['day'] . ' ' . $x);
                } else {
                    $wTime = strtotime(date('Y-m-d') . ' ' . $x);
                }
                $whereTime = [$wTime, $wTime + 3600];
            } else {
                $whereTime = [strtotime($x), strtotime($x) + 86400 * $step - 1];
            }
            switch ($type) {
                case 'visitor':
                    // 访问量
                    $yData['login_user'][] = M('online_logs')->where(['uid' => ['gt', 0], 'create_time' => ['between', $whereTime]])->count();
                    $yData['guest_user'][] = M('online_logs')->where(['uid' => ['eq', 0], 'create_time' => ['between', $whereTime]])->count();
                    break;
                case 'active':
                    // 活跃度
                    $yData[] = model('Online')->getStudentCount($mhm_id, $whereTime);
                    break;
                case 'courseSales':
                    // 课程销量
                    $map['ctime'] = ['between', $whereTime];
                    // $mhm_id && $map['mhm_id'] = $mhm_id;
                    if ($mhm_id) {
                        if ($is_agent) {
                            $map['mhm_id']       = $default;
                            $map['agent_mhm_id'] = $mhm_id;
                        } else {
                            if ($default == $mhm_id) {
                                $map['agent_mhm_id'] = 0;
                            }
                            $map['mhm_id']   = $mhm_id;
                            $teachers        = D('ZyTeacher', 'classroom')->where($map)->field(['id', 'name'])->select();
                            $var['teachers'] = $teachers;
                        }
                    }
                    $map['pay_status'] = 3;

                    $builder_course                    = D('ZyOrderCourse', 'course');
                    $builder_live                      = D('ZyOrderCourse', 'course')->order_live;
                    !$is_agent && $builder_line_course = D('ZyOrderCourse', 'course')->order_line_course;
                    $builder_album                     = D('ZyOrderCourse', 'course')->order_album;
                    !$is_agent && $builder_classes     = D('ZyOrderCourse', 'course')->order_classes;
                    if (isset($ext_map['v.teacher_id'])) {
                        $prefix                                = C('DB_PREFIX');
                        $builder_course                        = $builder_course->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.video_id');
                        $builder_live                          = $builder_live->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.live_id');
                        !$is_agent && $builder_line_course     = $builder_line_course->join(' o INNER JOIN ' . $prefix . 'zy_teacher_course as v ON v.course_id=o.video_id');
                        $builder_album                         = $builder_album->join(' o INNER JOIN ' . $prefix . 'album as v ON v.id=o.album_id');
                        !$is_agent && $builder_classes         = $builder_classes->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.classes_id');
                        $ext_map['o.ctime']                    = $map['ctime'];
                        $map['mhm_id'] && $ext_map['o.mhm_id'] = $map['mhm_id'];
                        $ext_map['o.pay_status']               = $map['pay_status'];
                        $map                                   = $ext_map;
                    }
                    $yData['course'][]                  = $builder_course->where($map)->count();
                    $yData['live'][]                    = $builder_live->where($map)->count();
                    !$is_agent && $yData['lineClass'][] = $builder_line_course->where($map)->count();
                    !$is_agent && $yData['classes'][]   = $builder_classes->where($map)->count();
                    unset($map['v.teacher_id']);
                    $yData['album'][] = $builder_album->where($map)->count();
                    break;
                case 'vipUserCount':
                    // 会员开通情况
                    $prefix                   = C("DB_PREFIX");
                    $map                      = ['r.ctime' => ['between', $whereTime]];
                    $map['vip_type']          = ['neq', 0];
                    $mhm_id && $map['mhm_id'] = $mhm_id;
                    $yData[]                  = D('ZyLearnc', 'classroom')->join(' r INNER JOIN ' . $prefix . 'user as u ON u.uid = r.uid')->where($map)->count();
                    break;
                case 'regCount':
                    // 用户注册量
                    $map                      = ['ctime' => ['between', $whereTime]];
                    $mhm_id && $map['mhm_id'] = $mhm_id;
                    $yData[]                  = model('User')->where($map)->count();
                    break;
                case 'orderCount':
                    // 销量变化
                    $map['ctime']             = ['between', $whereTime];
                    $mhm_id && $map['mhm_id'] = $mhm_id;
                    if ($mhm_id) {
                        if ($is_agent) {
                            $map['mhm_id']       = $default;
                            $map['agent_mhm_id'] = $mhm_id;
                        } else {
                            if ($default == $mhm_id) {
                                $map['agent_mhm_id'] = 0;
                            }
                            $map['mhm_id'] = $mhm_id;
                        }
                    }
                    $course_count    = D('ZyOrderCourse', 'course')->where($map)->count();
                    $live_count      = D('ZyOrderCourse', 'course')->order_live->where($map)->count();
                    $lineClass_count = D('ZyOrderCourse', 'course')->order_line_course->where($map)->count();
                    $album_count     = D('ZyOrderCourse', 'course')->order_album->where($map)->count();
                    $casses_count    = D('ZyOrderCourse', 'course')->order_classes->where($map)->count();
                    $yData[]         = $course_count + $live_count + $lineClass_count + $album_count + $casses_count;
                    break;
                case 'profit':
                    // 课程收益
                    $map['ctime']      = ['between', $whereTime];
                    $map['pay_status'] = 3;
                    // $mhm_id && $map['mhm_id'] = $mhm_id;
                    if ($mhm_id) {
                        if ($is_agent) {
                            $map['mhm_id']       = $default;
                            $map['agent_mhm_id'] = $mhm_id;
                        } else {
                            if ($default == $mhm_id) {
                                $map['agent_mhm_id'] = 0;
                            }
                            $map['mhm_id']   = $mhm_id;
                            $teachers        = D('ZyTeacher', 'classroom')->where($map)->field(['id', 'name'])->select();
                            $var['teachers'] = $teachers;
                        }
                    }
                    $builder_course                    = D('ZyOrderCourse', 'course');
                    $builder_live                      = D('ZyOrderCourse', 'course')->order_live;
                    !$is_agent && $builder_line_course = D('ZyOrderCourse', 'course')->order_line_course;
                    $builder_album                     = D('ZyOrderCourse', 'course')->order_album;
                    // 代理机构暂无班级课
                    !$is_agent && $builder_classes = D('ZyOrderCourse', 'course')->order_classes;
                    if (isset($ext_map['v.teacher_id'])) {
                        $prefix                            = C('DB_PREFIX');
                        $builder_course                    = $builder_course->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.video_id');
                        $builder_live                      = $builder_live->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.live_id');
                        !$is_agent && $builder_line_course = $builder_line_course->join(' o INNER JOIN ' . $prefix . 'zy_teacher_course as v ON v.course_id=o.video_id');
                        $builder_album                     = $builder_album->join(' o INNER JOIN ' . $prefix . 'album as v ON v.id=o.album_id');
                        !$is_agent && $builder_classes     = $builder_classes->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.classes_id');

                        $ext_map['o.ctime']             = $map['ctime'];
                        $mhm_id && $ext_map['o.mhm_id'] = $mhm_id;
                        $ext_map['o.pay_status']        = 3;
                        $map                            = $ext_map;
                    }
                    $yData['course'][]                  = (float) $builder_course->where($map)->sum('price');
                    $yData['live'][]                    = (float) $builder_live->where($map)->sum('price');
                    !$is_agent && $yData['lineClass'][] = (float) $builder_line_course->where($map)->sum('price');
                    $yData['album'][]                   = (float) $builder_album->where($map)->sum('price');
                    // 代理机构暂无班级课
                    !$is_agent && $yData['classes'][] = (float) $builder_classes->where($map)->sum('price');
                    break;
                case 'goodsCount':
                    // 商城订单量
                    $yData['wait'][]    = M('goods_order')->where(['ctime' => ['between', $whereTime], 'pay_status' => 1])->count();
                    $yData['success'][] = M('goods_order')->where(['ctime' => ['between', $whereTime], 'pay_status' => 3])->count();
                    // $yData['cancel'][]  = M('goods_order')->where(['ctime' => ['between', $whereTime], 'pay_status' => 2])->count();
                    break;
                case 'goodsPrice':
                    // 商城销售额
                    $yData[] = (float) M('goods_order')->where(['ctime' => ['between', $whereTime], 'pay_status' => 3])->sum('pay_price') ?: 0;
                    break;
            }

        }

        return $yData;
    }
    /**
     * 获取订单的统计情况
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-06-28
     * @param  [type] $time [description]
     * @param  [type] $pay_status [description]
     * @return [type] [description]
     */
    public static function getOrderyAxis($time, $pay_status)
    {
        $builder = Statis_Order::whereTime('create_time', 'between', $time)->where('pay_status', $pay_status);
        if (!request()->user->isSupperAdmin()) {
            $builder->where('partner_user_id', request()->partner_user_id);
        }
        return $builder->count();
    }

    /**
     * 获取饼状图数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-21
     * @param    [type]                         $type [description]
     * @return   [type]                               [description]
     */
    public static function getPieData($type, $time = null)
    {
        $data      = [];
        $whereTime = self::parseTime($time);
        switch ($type) {
            case 'visitor':
                $data[] = ['name' => '游客访问', 'value' => M('online_logs')->where(['uid' => ['eq', 0], 'create_time' => $whereTime])->count()];
                $data[] = ['name' => '登录用户', 'value' => M('online_logs')->where(['uid' => ['gt', 0], 'create_time' => $whereTime])->count()];
                break;

        }

        return $data;
    }

    /**
     * 解析时间
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-21
     * @param    [type]                         $time [description]
     * @return   [type]                               [description]
     */
    public static function parseTime($time = null)
    {
        $type = $time;
        // 匹配是否为时间区间
        if (preg_match('/\d{4}-\d{2}-\d{2}(.*)? ~ \d{4}-\d{2}-\d{2}(.*)?/', $time)) {
            $type = 'timespan';
        }

        switch ($type) {
            // 当天
            case 'today':
                $whereTime = ['between', [strtotime(date('Y-m-d')), strtotime(date('Y-m-d 23:59:59'))]];
                break;
            // 时间区域
            case 'timespan':
                list($start_time, $end_time) = explode(' ~ ', $time);
                $whereTime                   = ['between', [strtotime($start_time), strtotime($end_time)]];
                break;
            default:
                // 时间区节点
                $end_time  = strtotime(date('Y-m-d', strtotime(str_replace('~', ' ', $time))));
                $whereTime = ['between', [$end_time, strtotime(date('Y-m-d 23:59:59'))]];
                break;

        }
        return $whereTime;
    }

    /**
     * 获取图表数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2018-11-01
     * @param    [type]                         $type [description]
     * @return   [type]                               [description]
     */
    public function getListData($type, $time, $mhm_id, $teacher_id, $limit = 50)
    {
        if (strpos($time, '~') !== false) {
            if (strpos($time, ':') !== false) {
                $time      = explode('~', $time);
                $whereTime = [strtotime($time[0]), strtotime($time[1])];
            } else {
                $stime     = strtotime(str_replace('~', '', $time));
                $stime     = strtotime(date('Y-m-d', $stime)) + 86400; //近*天/月 时，去掉起始天
                $whereTime = [$stime, time()];
            }
        } else {
            $whereTime = [strtotime($time), time()];
        }

        switch ($type) {
            case 'visitor':
                $data = M('online_logs')->distinct(true)->where(['uid' => ['gt', 0], 'create_time' => ['between', $whereTime]])->field('uname,refer,FROM_UNIXTIME(create_time,"%Y-%m-%d %H:%i:%s") time')->findPage($limit);
                // 导出详情时使用的数据
                $visitor_data = M('online_logs')->distinct(true)->where(['uid' => ['gt', 0], 'create_time' => ['between', $whereTime]])->field('uname,refer,FROM_UNIXTIME(create_time,"%Y-%m-%d %H:%i:%s") time')->findAll();
                session('visitor_data', $visitor_data);
                break;
            case 'active':
                if ($mhm_id) {
                    foreach ($mhm_id as $k => $v) {
                        $title        = M('school')->where(['id' => $v])->getField('title');
                        $data[$title] = $this->activeCount($whereTime, $v);
                    }
                } else {
                    $data['平台'] = $this->activeCount($whereTime);
                }
                session('active_data', $data);
                break;
            case 'course':
                $data = $this->courseCount($whereTime, $mhm_id, $teacher_id);
                session('course_data', $data);
                break;
            case 'vipUser':
                $data = $this->vipUserCount($whereTime, $mhm_id, $limit);
                break;
            case 'reg':
                $data = $this->regCount($whereTime, $mhm_id, $limit);
                break;
            case 'profit':
                if ($mhm_id) {
                    $title        = M('school')->where(['id' => $mhm_id])->getField('title');
                    $data[$title] = $this->profitCount($whereTime, $mhm_id, $teacher_id);
                } else {
                    $data['平台'] = $this->profitCount($whereTime, $mhm_id, $teacher_id);
                }
                session('profit_data', $data);
                break;
            case 'order':
                if ($mhm_id) {
                    foreach ($mhm_id as $k => $v) {
                        $title        = M('school')->where(['id' => $v])->getField('title');
                        $data[$title] = $this->orderCount($whereTime, $v);
                    }
                } else {
                    $data['平台'] = $this->orderCount($whereTime);
                }
                session('order_data', $data);
                break;
            case 'goodsCount':
                $data = $this->getGoodsCount($whereTime, $limit);
                session('goods_count_data', $data);
                break;
            case 'goodsPrice':
                $data = $this->goodsPrice($whereTime, $limit);
                session('goods_price_data', $data);
                break;
        }
        return $data;
    }

    // 活跃量查询
    public function activeCount($time, $mhm_id)
    {
        $q_time = $this->getTimeQuantum($time);
        foreach ($q_time as $q) {
            $time_day     = date('Y-m-d', $q[0]);
            $map['ctime'] = [['gt', $q[0]], ['lt', $q[1]], 'and'];

            if ($mhm_id) {
                $mapOrder = $mapGoods = $map;
                if (OPEN_SCHOOL) {
                    $is_agent = D('School', 'school')->isAgent($mhm_id);
                    $default  = D('School', 'school')->getDefaultSchol('id');
                }
                if ($is_agent) {
                    $mapOrder['mhm_id']       = $default;
                    $mapOrder['agent_mhm_id'] = $mhm_id;
                } else {
                    if ($default == $mhm_id) {
                        $mapOrder['agent_mhm_id'] = 0;
                    }
                    $mapOrder['mhm_id'] = $mhm_id;
                }
                $mapGoods['sid'] = $mhm_id;
            } else {
                $mapOrder = $mapGoods = $map;
            }
            $goods = M('goods_order')->where($mapGoods)->count();

            $video   = M('zy_order_course')->where($mapOrder)->count();
            $live    = M('zy_order_live')->where($mapOrder)->count();
            $album   = M('zy_order_album')->where($mapOrder)->count();
            $classes = M('zy_order_classes')->where($mapOrder)->count();

            if ($mhm_id && !$is_agent) {
                // 线下课订单
                $mapT    = "mhm_id=" . $mhm_id . " AND is_del=0 AND verified_status=1";
                $teacher = '(SELECT `id` FROM `' . C('DB_PREFIX') . 'zy_teacher` WHERE ' . $mapT . ') t';
                $joinT   = ' q INNER JOIN ' . $teacher . ' ON (q.ctime BETWEEN ' . $q[0] . ' and ' . $q[1] . ') AND q.tid=t.id';
                $teacher = M('zy_order_teacher')->join($joinT)->count();
                // 获取提问数、评论、问答
                $where = "mhm_id=" . $mhm_id . " AND is_del=0 AND is_audit=1 AND is_active=1";
                $user  = '(SELECT uid FROM `' . C('DB_PREFIX') . 'user` WHERE ' . $where . ') u';
                $join  = ' q INNER JOIN ' . $user . ' ON (q.ctime BETWEEN ' . $q[0] . ' and ' . $q[1] . ') AND q.uid=u.uid';

                $comment = M('zy_question')->join($join)->count();
                $review  = M('zy_review')->join($join)->count();
                $wenda   = M('zy_wenda')->join($join)->count();
            } else {
                $teacher = M('zy_order_teacher')->where($map)->count();
                $comment = M('zy_question')->where($map)->count();
                $review  = M('zy_review')->where($map)->count();
                $wenda   = M('zy_wenda')->where($map)->count();
            }

            if ($goods || $video || $live || $album || $teacher || $comment || $review || $wenda || $classes) {
                $data[$time_day]['goods']   = $goods;
                $data[$time_day]['video']   = $video;
                $data[$time_day]['live']    = $live;
                $data[$time_day]['album']   = $album;
                $data[$time_day]['teacher'] = $teacher;
                $data[$time_day]['comment'] = $comment;
                $data[$time_day]['review']  = $review;
                $data[$time_day]['wenda']   = $wenda;
                $data[$time_day]['classes'] = $classes;
            }
        }
        return $data;
    }

    // 课程销售量查询
    public function courseCount($time, $mhm_id, $teacher_id)
    {
        $time = $this->getTimeQuantum($time);
        if ($mhm_id) {
            $mhm_title = M('school')->where(['id' => $mhm_id])->getField('title');
        } else {
            $mhm_title = '所有机构';
        }
        session('course_school', $mhm_title);
        if ($teacher_id) {
            $tname = M('zy_teacher')->where(['id' => $teacher_id])->getField('name');
        } else {
            $tname = '全部讲师';
        }
        session('course_teacher', $tname);
        foreach ($time as $t) {
            $time_day = date('Y-m-d', $t[0]);
            $ext_map  = [];
            if ($teacher_id) {
                $ext_map['v.teacher_id'] = intval($teacher_id);
            }
            // 课程销量
            $map = ['ctime' => ['between', $t]];
            if ($mhm_id) {
                // 处理平台后台（$mhm_id为数组）和机构后台（$mhm_id为字符串）机构ID数据
                (is_array($mhm_id) && count($mhm_id) == 1) && $mhm_id = current($mhm_id);
                if (OPEN_SCHOOL && !is_array($mhm_id)) {
                    $is_agent = D('School', 'school')->isAgent($mhm_id);
                    $default  = D('School', 'school')->getDefaultSchol('id');
                }
                if ($is_agent) {
                    $map['agent_mhm_id'] = $mhm_id;
                    $map['mhm_id']       = $default;
                } else {
                    if ($default == $mhm_id) {
                        $map['agent_mhm_id'] = 0;
                    }
                    $map['mhm_id'] = $mhm_id;
                }
            }
            $map['pay_status'] = 3;

            $builder_course                    = D('ZyOrderCourse', 'course');
            $builder_live                      = D('ZyOrderCourse', 'course')->order_live;
            !$is_agent && $builder_line_course = D('ZyOrderCourse', 'course')->order_line_course;
            $builder_album                     = D('ZyOrderCourse', 'course')->order_album;
            !$is_agent && $builder_classes     = D('ZyOrderCourse', 'course')->order_classes;
            if ($teacher_id) {
                $prefix                            = C('DB_PREFIX');
                $builder_course                    = $builder_course->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.video_id');
                $builder_live                      = $builder_live->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.live_id');
                !$is_agent && $builder_line_course = $builder_line_course->join(' o INNER JOIN ' . $prefix . 'zy_teacher_course as v ON v.course_id=o.video_id');
                $builder_album                     = $builder_album->join(' o INNER JOIN ' . $prefix . 'album as v ON v.id=o.album_id');
                $builder_classes                   = $builder_classes->join(' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.classes_id');
                $ext_map['o.ctime']                = $map['ctime'];
                $ext_map['o.mhm_id']               = $map['mhm_id'];
                $ext_map['v.teacher_id']           = $teacher_id;
                $ext_map['pay_status']             = 3;
                $map                               = $ext_map;
            }
            $course                  = $builder_course->where($map)->count();
            $live                    = $builder_live->where($map)->count();
            !$is_agent && $lineClass = $builder_line_course->where($map)->count();
            !$is_agent && $classes   = $builder_classes->where($map)->count();
            unset($map['v.teacher_id']);
            $album = $builder_album->where($map)->count();
            if ($course || $live || $lineClass || $album || $classes) {
                $yData[$time_day]['course']                  = $course;
                $yData[$time_day]['live']                    = $live;
                !$is_agent && $yData[$time_day]['lineClass'] = $lineClass;
                !$is_agent && $yData[$time_day]['classes']   = $classes;
                unset($map['v.teacher_id']);
                $yData[$time_day]['album'] = $album;
            }

        }

        return $yData;
    }

    // 会员开通量查询
    public function vipUserCount($time, $mhm_id, $limit)
    {
        $prefix                   = C("DB_PREFIX");
        $map                      = ['r.ctime' => ['between', $time]];
        $map['vip_type']          = ['neq', 0];
        $mhm_id && $map['mhm_id'] = $mhm_id;
        $data                     = D('ZyLearnc', 'classroom')
            ->join(' r INNER JOIN ' . $prefix . 'user as u ON u.uid = r.uid INNER JOIN ' . $prefix . 'user_vip as v ON v.id = r.vip_type INNER JOIN ' . $prefix . 'school as s ON s.id = u.mhm_id')
            ->where($map)
            ->order('r.ctime')
            ->field('s.title as stitle,u.uname,v.title,u.phone,u.email,FROM_UNIXTIME(r.ctime,"%Y年%m月%d %H:%i:%s") ctime')
            ->findPage($limit);
        $allData = D('ZyLearnc', 'classroom')
            ->join(' r INNER JOIN ' . $prefix . 'user as u ON u.uid = r.uid INNER JOIN ' . $prefix . 'user_vip as v ON v.id = r.vip_type INNER JOIN ' . $prefix . 'school as s ON s.id = u.mhm_id')
            ->where($map)
            ->order('r.ctime')
            ->field('s.title as stitle,u.uname,v.title,u.phone,u.email,FROM_UNIXTIME(r.ctime,"%Y年%m月%d %H:%i:%s") ctime')
            ->findAll();
        session('vipUser_data', $allData);
        return $data;
    }

    // 注册量查询
    public function regCount($time, $mhm_id, $limit)
    {
        $map                        = ['u.ctime' => ['between', $time]];
        $mhm_id && $map['u.mhm_id'] = ['IN', implode(',', $mhm_id)];
        $field                      = "u.uname,
                    (CASE WHEN u.sex        =1  THEN '男' ELSE '女' END) sex,
                    (CASE WHEN u.phone      ='' THEN null ELSE u.phone END) phone,
                    (CASE WHEN u.email      ='' THEN null ELSE u.email END) email,
                    (CASE WHEN u.location   ='' THEN null ELSE u.location END) location,
                    s.title as mhm_id,
                    b.uname as binding_uid,
                    FROM_UNIXTIME(u.ctime,'%Y年%m月%d %H:%i:%s') ctime";
        // $field  = 'uname,sex,phone,email,location,mhm_id,binding_uid,ctime';
        $join    = ' u LEFT JOIN ' . C('DB_PREFIX') . 'school as s ON s.id = u.mhm_id LEFT JOIN ' . C('DB_PREFIX') . 'user as b ON b.uid = u.binding_uid';
        $data    = model('User')->where($map)->field($field)->join($join)->findPage($limit);
        $allData = model('User')->where($map)->field($field)->join($join)->findAll();
        session('reg_data', $allData);
        return $data;
    }

    // 收益统计
    public function profitCount($time, $mhm_id, $teacher_id)
    {
        $times = $this->getTimeQuantum($time);
        foreach ($times as $time) {
            $time_day          = date('Y-m-d', $time[0]);
            $map['ctime']      = ['between', $time];
            $map['pay_status'] = 3;

            if ($mhm_id) {
                (is_array($mhm_id) && count($mhm_id) == 1) && $mhm_id = current($mhm_id);
                if (OPEN_SCHOOL && !is_array($mhm_id)) {
                    $is_agent = D('School', 'school')->isAgent($mhm_id);
                    $default  = D('School', 'school')->getDefaultSchol('id');
                }
                if ($is_agent) {
                    $map['agent_mhm_id'] = $mhm_id;
                    $map['mhm_id']       = $default;
                } else {
                    if ($default == $mhm_id) {
                        $map['agent_mhm_id'] = 0;
                    }
                    $map['mhm_id'] = $mhm_id;
                }
            }

            $builder_course                    = D('ZyOrderCourse', 'course');
            $builder_live                      = D('ZyOrderCourse', 'course')->order_live;
            !$is_agent && $builder_line_course = D('ZyOrderCourse', 'course')->order_line_course;
            $builder_album                     = D('ZyOrderCourse', 'course')->order_album;
            !$is_agent && $builder_classes     = D('ZyOrderCourse', 'course')->order_classes;
            if ($teacher_id) {
                $prefix   = C('DB_PREFIX');
                $preaJoin = ' o INNER JOIN ' . $prefix . 'zy_video as v ON v.id=o.';

                $builder_course                    = $builder_course->join($preaJoin . 'video_id');
                $builder_live                      = $builder_live->join($preaJoin . 'live_id');
                !$is_agent && $builder_line_course = $builder_line_course->join(' o INNER JOIN ' . $prefix . 'zy_teacher_course as v ON v.course_id=o.video_id');
                $builder_album                     = $builder_album->join($preaJoin . 'album_id');
                !$is_agent && $builder_classes     = $builder_classes->join($preaJoin . 'classes_id');

                $ext_map['o.ctime']      = $map['ctime'];
                $ext_map['o.mhm_id']     = $map['mhm_id'];
                $ext_map['o.pay_status'] = 3;
                $ext_map['v.teacher_id'] = $teacher_id;
                $map                     = $ext_map;
            }

            $course                  = (float) $builder_course->where($map)->sum('price');
            $live                    = (float) $builder_live->where($map)->sum('price');
            !$is_agent && $lineClass = (float) $builder_line_course->where($map)->sum('price');
            $album                   = (float) $builder_album->where($map)->sum('price');
            !$is_agent && $classes   = $builder_classes->where($map)->sum('price');
            if ($course || $live || $lineClass || $album || $classes) {
                $yData[$time_day]['course']                  = $course;
                $yData[$time_day]['live']                    = $live;
                !$is_agent && $yData[$time_day]['lineClass'] = $lineClass;
                $yData[$time_day]['album']                   = $album;
                !$is_agent && $yData[$time_day]['classes']   = $classes;
            }
        }
        if ($mhm_id) {
            $mhm_title = M('school')->where(['id' => $mhm_id])->getField('title');
        } else {
            $mhm_title = '所有机构';
        }
        session('profit_school', $mhm_title);
        if ($teacher_id) {
            $tname = M('zy_teacher')->where(['id' => $teacher_id])->getField('name');
        } else {
            $tname = '全部讲师';
        }
        session('profit_teacher', $tname);
        return $yData;
    }

    // 销量变化
    public function orderCount($time, $mhm_id)
    {
        $times = $this->getTimeQuantum($time);
        foreach ($times as $time) {
            $time_day                 = date('Y-m-d', $time[0]);
            $map['ctime']             = ['between', $time];
            $mhm_id && $map['mhm_id'] = $mhm_id;

            $course    = D('ZyOrderCourse', 'course')->where($map)->count();
            $live      = D('ZyOrderCourse', 'course')->order_live->where($map)->count();
            $lineClass = D('ZyOrderCourse', 'course')->order_line_course->where($map)->count();
            $album     = D('ZyOrderCourse', 'course')->order_album->where($map)->count();
            $classes   = D('ZyOrderCourse', 'course')->order_classes->where($map)->count();

            if ($course || $live || $lineClass || $album || $classes) {
                $yData[$time_day]['course']    = $course;
                $yData[$time_day]['live']      = $live;
                $yData[$time_day]['lineClass'] = $lineClass;
                $yData[$time_day]['album']     = $album;
                $yData[$time_day]['classes']   = $classes;
            }
        }
        return $yData;
    }

    // 时间段处理
    public function getTimeQuantum($time)
    {
        // 中国时区PRC -- 57600
        if ($time[0] % 86400 != 57600) {
            $q_time[0][0] = $time[0];
            $time[0]      = strtotime(date('Y-m-d', $time[0])) + 86400;
            $q_time[0][1] = $time[0];
        }
        for ($i = $time[0]; $i <= $time[1]; $i += 86400) {
            $q_time[$i][0] = $i;
            $q_time[$i][1] = $i + 86400;
        }

        rsort($q_time);
        return $q_time;
    }

    /**
     * 获取商城订单列表数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-07-02
     * @param    [type]                         $time  [description]
     * @param    integer                        $limit [description]
     */
    public function getGoodsCount($time, $limit = 50)
    {
        $times = $this->getTimeQuantum($time);
        $yData = [];
        $mod   = M('goods_order');
        foreach ($times as $time) {
            $time_day = date('Y-m-d', $time[0]);
            $wait     = $mod->where(['ctime' => ['between', $time], 'pay_status' => 1])->count();
            $success  = $mod->where(['ctime' => ['between', $time], 'pay_status' => 3])->count();
            $cancel   = $mod->where(['ctime' => ['between', $time], 'pay_status' => 2])->count();
            if ($wait || $success || $cancel) {
                $yData[$time_day]['wait']    = $wait;
                $yData[$time_day]['success'] = $success;
                $yData[$time_day]['cancel']  = $cancel;
            }
        }

        // dump($yData);exit;

        return $yData;
    }

    /**
     * 获取上传销售额列表数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-07-02
     * @param    [type]                         $time  [description]
     * @param    integer                        $limit [description]
     */
    public function goodsPrice($time, $limit = 50)
    {
        $times = $this->getTimeQuantum($time);
        $yData = [];
        $mod   = M('goods_order');
        foreach ($times as $time) {
            $time_day         = date('Y-m-d', $time[0]);
            $yData[$time_day] = (float) M('goods_order')->where(['ctime' => ['between', $time], 'pay_status' => 3])->sum('pay_price') ?: 0;
        }

        return $yData;
    }

}
