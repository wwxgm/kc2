<?php
namespace Widget\StatisWidget;

use Eduline\Widget;
use Model\StatisModel;

/**
 * 渲染统计图表 Widget
 * @author Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class StatisWidget extends Widget
{
    protected $show_excel = 0;
    protected $default    = 0;
    protected $is_agent   = 0;
    protected $mhm_id     = 0;

    protected function _initialize()
    {
        $show_excel       = model('Xdata')->get('admin_Config:statis');
        $this->show_excel = $show_excel['show_excel'] ? 1 : 0;
        $this->mhm_id     = is_school($this->mid);
        if (OPEN_SCHOOL) {
            $this->is_agent = D('School', 'school')->isAgent($this->mhm_id);
            $this->default  = D('School', 'school')->getDefaultSchol('id');
        }
    }
    /**
     * 配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-15
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    public function render($data)
    {
        $var = [
            'name'   => $data['name'],
            'width'  => $data['width'] ?: '100%',
            'height' => $data['height'] ?: '300',
            'time'   => $data['time'],
            'button' => $data['button'],
        ]; // 输出数据;
        // 大小格式处理
        $var['width']  = is_numeric($var['width']) ? $var['width'] . 'px' : $var['width'];
        $var['height'] = is_numeric($var['height']) ? $var['height'] . 'px' : $var['height'];
        $name          = $var['name'];
        $var           = array_merge($data, $var);
        $var['mid']    = $this->mid;
        if (!is_array($var['config'])) {
            $var['config'] = [];
        }

        $var['config']['show'] = $this->show_excel;
        $var['is_agent']       = $this->is_agent;

        if ($name && is_callable([$this, $name])) {
            return $this->$name($var);
        }
        return '';
    }

    /**
     * 访问量统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-23
     * @param    [type]                         $var [description]
     * @return   [type]                              [description]
     */
    public function visitorCount($var)
    {
        $xAxis          = StatisModel::getxAxis($var['time']);
        $var['xAxis']   = $xAxis['data'];
        $var['yAxis']   = StatisModel::getyAxis($xAxis, 'visitor');
        $var['pieData'] = StatisModel::getPieData('visitor', $var['time']);
        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('visitor', $var['time']);
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'visitor_count.html', $var);
        unset($var);
        //输出数据
        return $content;
    }

    /**
     * 活跃度统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-23
     * @param    [type]                         $var [description]
     * @return   [type]                              [description]
     */
    public function activeCount($var)
    {

        $xAxis        = StatisModel::getxAxis($var['time']);
        $var['xAxis'] = $xAxis['data'];
        $mhm_ids      = [];
        $school_id    = $this->mhm_id;
        // 是否开启了机构
        if ($this->open_school && !$school_id) {
            $school        = D('School', 'school')->getAllSchol('', 'id,title');
            $var['school'] = $school;
            if ($var['config']['mhm_id']) {
                $mhm_ids = $var['config']['mhm_id'];
                $var['total'] = [];
                foreach ($mhm_ids as $mhm_id) {
                    $item = [
                        'count' => StatisModel::getyAxis($xAxis, 'active', $mhm_id),
                        'name'  => $school[$mhm_id],
                    ];
                     array_push($var['total'], ['title' => $item['name'], 'count' => array_sum($item['count'])]);
                    $var['yAxis'][] = $item;
                }
            } else {
                $var['yAxis'][] = [
                    'count' => StatisModel::getyAxis($xAxis, 'active'),
                    'name'  => '用户活跃度',
                ];
                $var['total'] = [
                    ['title' => '', 'count' => array_sum($var['yAxis'][0]['count'])],
                ];
            }

        } else {
            $var['yAxis'][] = [
                'count' => StatisModel::getyAxis($xAxis, 'active'),
                'name'  => '用户活跃度',
            ];
            $var['total'] = [
                    ['title' => '', 'count' => array_sum($var['yAxis'][0]['count'])],
                ];
        }

        if (!$mhm_ids) {
            $mhm_ids = !$school_id ? [] : [$school_id];
        }

        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('active', $var['time'], $mhm_ids);
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'active_count.html', $var);
        unset($var);
        //输出数据
        return $content;
    }

    /**
     * 课程销量统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-27
     */
    public function courseSales($var)
    {
        $xAxis        = StatisModel::getxAxis($var['time']);
        $var['xAxis'] = $xAxis['data'];
        $ext_map      = [];
        $teacher_id   = intval($var['config']['teacher_id']);
        if ($teacher_id > 0) {
            $ext_map['v.teacher_id'] = $teacher_id;
        }

        // 是否开启了机构
        if ($this->open_school && !is_school($this->mid)) {
            $school        = D('School', 'school')->getAllSchol('', 'id,title');
            $var['school'] = $school;
            $title         = $school[$var['config']['mhm_id']] ?: '平台';
            $var['yAxis']  = StatisModel::getyAxis($xAxis, 'courseSales', $var['config']['mhm_id'], $ext_map);
            $mhm_id        = $var['config']['mhm_id'] ? [$var['config']['mhm_id']] : [];

        } else {
            $var['yAxis'] = StatisModel::getyAxis($xAxis, 'courseSales', 0, $ext_map);
            $title        = $this->open_school ? D('School', 'school')->getSchooldTitleByUid($this->mid) : '平台';
            $map          = ['is_del' => 0, 'verified_status' => 1];
            if ($this->mhm_id) {
                $map['mhm_id'] = $this->mhm_id;
            }
            // 非代理机构
            if (!$this->is_agent) {
                $teachers        = D('ZyTeacher', 'classroom')->where($map)->field(['id', 'name'])->select();
                $var['teachers'] = $teachers;

            }
        }

        $totalTitles = [
            'course'    => '点播课程',
            'live'      => '直播课程',
            'album'     => '套餐课程',
            'classes'   => '班级课程',
            'lineClass' => '线下课程',
        ];
        $var['total'] = [];
        foreach ($var['yAxis'] as $key => $value) {
            array_push($var['total'], ['title' => $totalTitles[$key], 'count' => array_sum($value)]);
        }

        $var['title'] = $title;
        // 机构后台使用$this->mhm_id
        $mhm_id = $this->mhm_id ?: $mhm_id;
        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('course', $var['time'], $mhm_id, $teacher_id);
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'course_sales.html', $var);
        unset($var);
        //输出数据
        return $content;
    }

    /**
     * 会员开通情况
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-29
     * @return   [type]                         [description]
     */
    public function vipUserCount($var)
    {
        $xAxis        = StatisModel::getxAxis($var['time']);
        $var['xAxis'] = $xAxis['data'];
        $mhm_id       = 0;
        $school_id    = is_school($this->mid);
        // 是否开启了机构
        if ($this->open_school && !$school_id) {
            $school        = D('School', 'school')->getAllSchol('', 'id,title');
            $var['school'] = $school;
            $mhm_id        = $var['config']['mhm_id'];
            $var['yAxis']  = StatisModel::getyAxis($xAxis, 'vipUserCount', $mhm_id);
        } else {
            $var['yAxis'] = StatisModel::getyAxis($xAxis, 'vipUserCount');
        }
        if (!$mhm_id) {
            $mhm_id = !$school_id ? 0 : $school_id;
        }
        $var['total'][] = ['title'=>'','count'=>array_sum($var['yAxis'])];
        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('vipUser', $var['time'], $mhm_id);
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'vip_usercount.html', $var);
        unset($var);
        //输出数据
        return $content;
    }

    /**
     * 注册统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-29
     * @return   [type]                         [description]
     */
    public function regCount($var)
    {
        $xAxis        = StatisModel::getxAxis($var['time']);
        $var['xAxis'] = $xAxis['data'];
        $mhm_ids      = [];
        $school_id    = is_school($this->mid);
        // 是否开启了机构
        if ($this->open_school && !$school_id) {
            $school        = D('School', 'school')->getAllSchol('', 'id,title');
            $var['school'] = $school;
            if ($var['config']['mhm_id']) {
                $mhm_ids = $var['config']['mhm_id'];
                $var['total'] = [];
                foreach ($mhm_ids as $mhm_id) {
                    $item = [
                        'count' => StatisModel::getyAxis($xAxis, 'regCount', $mhm_id),
                        'name'  => $school[$mhm_id],
                    ];
                    array_push($var['total'], ['title' => $item['name'], 'count' => array_sum($item['count'])]);
                    $var['yAxis'][] = $item;
                }
            } else {
                $var['yAxis'][] = [
                    'count' => StatisModel::getyAxis($xAxis, 'regCount'),
                    'name'  => '用户注册量变化趋势',
                ];
                $var['total'] = [
                    ['title' => '', 'count' => array_sum($var['yAxis'][0]['count'])],
                ];
            }

        } else {
            $var['yAxis'][] = [
                'count' => StatisModel::getyAxis($xAxis, 'regCount'),
                'name'  => '用户注册量变化趋势',
            ];
            $var['total'] = [
                ['title' => '', 'count' => array_sum($var['yAxis'][0]['count'])],
            ];
        }

        if (!$mhm_ids) {
            $mhm_ids = !$school_id ? [] : [$school_id];
        }
        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('reg', $var['time'], $mhm_ids);
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'reg_count.html', $var);
        unset($var);
        //输出数据
        return $content;
    }

    /**
     * 订单统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-29
     * @return   [type]                         [description]
     */
    public function orderCount($var)
    {
        $xAxis        = StatisModel::getxAxis($var['time']);
        $var['xAxis'] = $xAxis['data'];
        $mhm_ids      = [];
        $school_id    = is_school($this->mid);
        // 是否开启了机构
        if ($this->open_school && !$school_id) {
            $school        = D('School', 'school')->getAllSchol(['is_agent' => 0], 'id,title');
            $var['school'] = $school;
            if ($var['config']['mhm_id']) {
                $mhm_ids      = $var['config']['mhm_id'];
                $var['total'] = [];
                foreach ($mhm_ids as $mhm_id) {
                    $item = [
                        'count' => StatisModel::getyAxis($xAxis, 'orderCount', $mhm_id),
                        'name'  => $school[$mhm_id],
                    ];
                    array_push($var['total'], ['title' => $item['name'], 'count' => array_sum($item['count'])]);
                    $var['yAxis'][] = $item;
                }
            } else {
                $var['yAxis'][] = [
                    'count' => StatisModel::getyAxis($xAxis, 'orderCount'),
                    'name'  => '销量变化趋势',
                ];
                $var['total'] = [
                    ['title' => '', 'count' => array_sum($var['yAxis'][0]['count'])],
                ];
            }

        } else {
            $var['yAxis'][] = [
                'count' => StatisModel::getyAxis($xAxis, 'orderCount'),
                'name'  => '销量变化趋势',
            ];
            $var['total'] = [
                ['title' => '', 'count' => array_sum($var['yAxis'][0]['count'])],
            ];
        }

        if (!$mhm_ids) {
            $mhm_ids = !$school_id ? [] : [$school_id];
        }
        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('order', $var['time'], $mhm_ids);
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'order_count.html', $var);
        unset($var);
        //输出数据
        return $content;
    }

    /**
     * 收益统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-02
     * @param    [type]                         $var [description]
     * @return   [type]                              [description]
     */
    public function profit($var)
    {
        $xAxis        = StatisModel::getxAxis($var['time']);
        $var['xAxis'] = $xAxis['data'];
        $ext_map      = [];
        $teacher_id   = intval($var['config']['teacher_id']);
        if ($teacher_id > 0) {
            $ext_map['v.teacher_id'] = $teacher_id;
        }
        // 是否开启了机构
        if ($this->open_school && !is_school($this->mid)) {
            $school        = D('School', 'school')->getAllSchol('', 'id,title');
            $var['school'] = $school;
            $var['yAxis']  = StatisModel::getyAxis($xAxis, 'profit', $var['config']['mhm_id'], $ext_map);
            $title         = $school[$var['config']['mhm_id']] ?: '平台';
            $mhm_id        = $var['config']['mhm_id'] ? [$var['config']['mhm_id']] : [];
        } else {
            $var['yAxis'] = StatisModel::getyAxis($xAxis, 'profit', 0, $ext_map);
            $title        = $this->open_school ? D('School', 'school')->getSchooldTitleByUid($this->mid) : '平台';
            $map          = ['is_del' => 0, 'verified_status' => 1];
            if ($this->mhm_id) {
                $map['mhm_id'] = $this->mhm_id;
            }
            if (!$this->is_agent) {
                $teachers        = D('ZyTeacher', 'classroom')->where($map)->field(['id', 'name'])->select();
                $var['teachers'] = $teachers;
            }
        }

        $totalTitles = [
            'course'    => '点播课程',
            'live'      => '直播课程',
            'album'     => '套餐课程',
            'classes'   => '班级课程',
            'lineClass' => '线下课程',
        ];
        $var['total'] = [];
        foreach ($var['yAxis'] as $key => $value) {
            array_push($var['total'], ['title' => $totalTitles[$key], 'count' => array_sum($value)]);
        }
        $var['title'] = $title;
        // 机构后台使用$this->mhm_id
        $mhm_id = $this->mhm_id ?: $mhm_id;
        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('profit', $var['time'], $mhm_id, $teacher_id);
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'profit.html', $var);
        unset($var);
        //输出数据
        return $content;
    }

    /**
     * 商城订单
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-07-02
     * @return   [type]                         [description]
     */
    public function goodsCount($var)
    {
        $xAxis        = StatisModel::getxAxis($var['time']);
        $var['xAxis'] = $xAxis['data'];
        $ext_map      = [];
        $var['yAxis'] = StatisModel::getyAxis($xAxis, 'goodsCount', 0);
        // print_r($var['yAxis']);exit;
        $var['title'] = '商城订单量';

        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('goodsCount', $var['time']);
        }

        $totalTitles = [
            'wait'    => '未支付',
            'success'      => '已支付',
            // 'cancel'     => '取消',
        ];
        $var['total'] = [];
        foreach ($var['yAxis'] as $key => $value) {
            array_push($var['total'], ['title' => $totalTitles[$key], 'count' => array_sum($value)]);
        }


        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'goods_count.html', $var);
        unset($var);
        //输出数据
        return $content;
    }

    /**
     * 商城销售额
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-07-02
     * @return   [type]                         [description]
     */
    public function goodsPrice($var)
    {
        $xAxis        = StatisModel::getxAxis($var['time']);
        $var['xAxis'] = $xAxis['data'];
        $ext_map      = [];
        $var['yAxis'] = StatisModel::getyAxis($xAxis, 'goodsPrice', 0);
        // print_r($var['yAxis']);exit;
        $var['title'] = '商城销售额(非积分兑换)';

        if ($this->show_excel) {
            $var['data'] = model('statis')->getListData('goodsPrice', $var['time']);
        }
        $var['total'][] = ['title'=>'','count'=>array_sum($var['yAxis'])];
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . 'goods_price.html', $var);
        unset($var);
        //输出数据
        return $content;
    }
}
