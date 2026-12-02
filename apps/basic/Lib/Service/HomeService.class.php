<?php
namespace App\basic\Lib\Service;

use Eduline\Service;

/**
 * api接口-首页/全站通用接口
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class HomeService extends Service
{
    protected $search_order_list = [
        1 => [
            'default'      => 'id DESC', //默认
            'saledesc'     => 'video_order_count DESC', //订单量递减
            'saleasc'      => 'video_order_count ASC', //订单量递增
            'scoredesc'    => 'video_score DESC', //评分递减
            'scoreasc'     => 'video_score ASC', //评分递增
            't_price'      => 't_price ASC', //价格递增
            't_price_down' => 't_price DESC', //价格递减
            'new'          => 'ctime desc', //最新
            'best'         => 'best_sort DESC', //精选
        ],
        2 => [
            'default'      => 'id DESC',
            'saledesc'     => 'video_order_count DESC', //订单量递减
            'saleasc'      => 'video_order_count ASC', //订单量递增
            'scoredesc'    => 'video_score DESC',
            'scoreasc'     => 'video_score ASC',
            't_price'      => 't_price ASC',
            't_price_down' => 't_price DESC',
            'new'          => 'ctime desc',
            'best'         => 'best_sort DESC',
        ],
        3 => [
            'defult' => 'id DESC',
            'new'    => 'ctime desc',
            'hot'    => 'collect_num desc',
        ],
        4 => [
            'default' => 'id DESC',
            'hot'     => 'reservation_count desc',
            'new'     => 'ctime desc',
        ],
    ];

    //首页接口
    public function index()
    {
        $list = [
            'home_ad'    => [],
            're_cate'    => [],
            'live'       => [],
            'best_video' => [],
            'new_video'  => [],
            'lineclass'  => [],
            'teacher'    => [],
            'school'     => [],
        ];
        //获取首页banner
        // $ad_map = [
        //     'is_active'    => 1,
        //     'display_type' => 3,
        //     'place'        => 20,
        // ];
        // if ( $info = M('ad')->where($ad_map)->find() ) {
        //     $info['content'] = unserialize($info['content']);
        //     foreach ($info['content'] as &$v) {
        //         $v['banner'] = getCover($v['banner'], 1080, 480);
        //     }
        //     unset($v);
        // }
        // $list['home_ad'] = $info['content'] ?: [];
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $list['home_ad'] = $this->schoolAdvert(true);
        }else{
            $list['home_ad'] = $this->advert('app_home');
        }
        //获取推荐分类
        $cate_list = M('zy_currency_category')->where('is_h5_and_app=1')->order('re_sort desc')->limit(12)->findAll();
        foreach ($cate_list as &$val) {
            $val['middle_ids'] = getAttachUrlByAttachId($val['middle_ids']);
        }
        unset($val);
        $list['re_cate'] = $cate_list ?: [];

        // 直播课程
        $list['live'] = $this->live(true);

        // 精选课程
        $list['best_video'] = $this->hotVideo(true);

        // 最新课程
        $list['new_video'] = $this->newVideo(true);

        //获取面授课程
        $line_map['is_del']      = 0;
        $line_map['is_activity'] = 1;
        $line_map['uctime']      = array('GT', time());
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $line_map['mhm_id'] = $this->mhm_id;
        }
        $lineclass_list          = M('zy_teacher_course')->where($line_map)->order('ctime desc')->limit(4)->findAll();
        if ($lineclass_list) {
            foreach ($lineclass_list as &$val) {
                $val['t_price'] = $val['course_price'];
                $val['price']   = getPrice($val, $this->mid, true, false, 4); // 计算价格
                $val['cover']   = getImageUrlByAttachId($val['cover']);
            }
            unset($val);
        }
        $list['lineclass'] = $lineclass_list ?: [];

        //获取讲师
        $list['teacher'] = $this->teacher(true);

        //获取机构
        $list['school'] = $this->school(true);

        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 获取广告图
     */
    public function advert($_place = null)
    {
        $place_list = [19 => 'app_goods_banner', 20 => 'app_home', 22 => 'app_ad', 51 => 'xcx_home'];
        $place      = is_null($_place) ? $this->place : $_place;
        $place      = array_search($place, $place_list);
        if (!$place) {
            return $_place ? [] : $this->parseToData(['error_code' => 400], 0, '请指定有效的广告配置', 200);
        }
        $map = [
            'is_active'    => 1,
            'display_type' => 3,
            'place'        => $place,
        ];
        if ($info = M('ad')->where($map)->find()) {
            $info['content'] = unserialize($info['content']);
            foreach ($info['content'] as &$v) {
                $v['banner'] = getAttachUrlByAttachId($v['banner']);
            }
            unset($v);
            return $_place ? $info['content'] : $this->parseToData($info['content'], 1, '获取成功', 200);
        }
        return $_place ? [] : $this->parseToData(['error_code' => 409], 0, '该位置暂时没有广告', 200);
    }

    /**
     * @name 获取机构广告图
     */
    public function schoolAdvert($return = false)
    {
        $banner = D('School', 'school')->where(['id'=>$this->mhm_id])->getField('banner');
        $banner = unserialize($banner);
        foreach ($banner as &$v) {
            $v['banner'] = getAttachUrlByAttachId($v['banner']);
        }
        unset($v);
        $banner = $banner ?: [];

        return $return ? $banner : $this->parseToData($banner, 1, '获取成功', 200);
    }

    /**
     * @name 获取通用的分类
     */
    public function getCateList()
    {
        $pid       = (int) $this->id ?: 0;
        $cate_list = model('CategoryTree')->setTable('zy_currency_category')->getNetworkList($pid,1);
        $list      = $this->parseCateList($cate_list, 0);

        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 获取首页精选课程
     */
    public function hotVideo($return = false)
    {
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $map['_string']= '(id IN (select vid from ' . C('DB_PREFIX') . 'zy_video_mount where vid > 0 and mhm_id = ' . $this->mhm_id . ') OR mhm_id = ' . $this->mhm_id . ')';
        }
        $this->type && $map['type'] = $this->type ?: 1;
        $map['is_best']             = 1;
        $map['is_del']              = 0;
        $map['uctime']              = array('GT', time());
        $map['listingtime']         = array('LT', time());
        $map['is_activity']         = 1;
        // $map['type']                = ['in','1,2'];
        $field     = 'id,video_title,cover,v_price,t_price,video_order_count,video_order_count_mark,type';
        $bestVideo = D('ZyVideo', 'course')->where($map)->field($field)->order('best_sort DESC')->limit(8)->findAll();
        foreach ($bestVideo as &$val) {
            //获取课程的最新价格
            $val['mz_price'] = getPrice($val, $this->mid, true, true);
            $val['price']    = $val['mz_price']['price'];
            $val['cover']    = getImageUrlByAttachId($val['cover']);
        }
        $bestVideo = $bestVideo ?: [];

        return $return ? $bestVideo : $this->parseToData($bestVideo, 1, '获取成功', 200);
    }

    /**
     * @name 获取首页最新课程
     */
    public function newVideo($return = false)
    {
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $map['_string']= '(id IN (select vid from ' . C('DB_PREFIX') . 'zy_video_mount where vid > 0 and mhm_id = ' . $this->mhm_id . ') OR mhm_id = ' . $this->mhm_id . ')';
        }
        $this->type && $map['type'] = $this->type ?: 1;
        $map['is_del']              = 0;
        $map['is_activity']         = 1;
        $map['uctime']              = array('GT', time());
        $map['listingtime']         = array('LT', time());
        // $map['type']                = ['in','1,2'];
        $video = D('ZyVideo', 'course')->where($map)->order('ctime desc')->limit(8)->findAll();
        foreach ($video as &$val) {
            //获取课程的最新价格
            $val['mz_price'] = getPrice($val, $this->mid, true, true);
            $val['price']    = $val['mz_price']['price'];
            $val['cover']    = getImageUrlByAttachId($val['cover']);
        }

        $video = $video ?: [];

        return $return ? $video : $this->parseToData($video, 1, '获取成功', 200);
    }

    /**
     * @name 获取首页直播大厅
     */
    public function live($return = false)
    {
        //获取直播预告
        $live_map = [
            'is_del'      => 0,
            'is_activity' => 1,
            'uctime'      => array('GT', time()),
            'listingtime' => array('LT', time()),
            'type'        => 2,
        ];
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $live_map['_string']= '(id IN (select vid from ' . C('DB_PREFIX') . 'zy_video_mount where vid > 0 and mhm_id = ' . $this->mhm_id . ') OR mhm_id = ' . $this->mhm_id . ')';
        }
        $live = D('Live', 'live')->getLiveListByTime(time(), $live_map);
        if ($live) {
            $live_ctime = [];
            $live_list  = [];
            foreach ($live as $key => $value) {
                foreach ($value as $k => $val) {
                    $live_map['id'] = $k;
                    $live_data      = M('zy_video')->where($live_map)->field('id,uid,video_title,cover,t_price,video_order_count,video_order_count_mark,is_charge,live_type')->find();

                    //购买直播实际价格
                    $live_data['mz_price'] = getPrice($live_data, $this->mid, true, true);
                    $live_data['price']    = $live_data['mz_price']['price'];
                    $live_data['imageurl'] = getAttachUrlByAttachId($live_data['cover']);
                    $live_list[$key]       = $live_data;
                    //直播时间
                    $live_ctime[$key] = $val;
                    break;
                }
            }
        } else {
            $live_list = [];
        }
        $_list = ['live_list' => $live_list, 'live_ctime' => $live_ctime];
        return $return ? $_list : $this->parseToData($_list, 1, '获取成功', 200);
    }

    /**
     * @name 获取首页推荐讲师
     */
    public function teacher($return = false)
    {
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $map['mhm_id'] = $this->mhm_id;
        }
        $teacher_list = D('ZyTeacher', 'classroom')->getBestTeacherInfo('id,name,head_id,title_category', 'best_sort desc', 3 , $map);
        if ($teacher_list) {
            foreach ($teacher_list as &$val) {
                $val['headimg'] = getImageUrlByAttachId($val['head_id']);
            }
            unset($val);
        }
        $list = $teacher_list ?: [];

        return $return ? $list : $this->parseToData($list, 1, '获取成功', 200);
    }

    /**
     * @name 获取首页推荐机构
     */
    public function school($return = false)
    {
        $school_list = [];
        if (OPEN_SCHOOL) {
            $school_list = D('School', 'school')->getBestSchoolInfo('id,title,cover,info', 'best_sort desc', 4);
            if ($school_list) {
                foreach ($school_list as &$val) {
                    $val['cover'] = getImageUrlByAttachId($val['cover']);
                }
                unset($val);
            }

        }
        $school_list = $school_list ?: [];

        return $return ? $school_list : $this->parseToData($school_list, 1, '获取成功', 200);
    }

    /**
     * @name 意见反馈
     */
    public function feedback()
    {
        $data = [
            'uid'         => (int) $this->mid,
            'content'     => filter_keyword(h($this->content)),
            'ctime'       => time(),
            'contact_way' => $this->way,
            'type'        => 0,
        ];
        if (!$data['content']) {
            return $this->parseToData(['error_code' => 400], 0, '反馈意见内容不能为空', 200);
        }
        if (M('suggest')->add($data)) {
            return $this->parseToData([], 1, '已收到意见反馈', 200);
        }
        return $this->parseToData(['error_code' => 400], 0, '意见反馈失败', 200);
    }

    /**
     * 会员中心问题--异步处理.
     */
    public function getwentilist()
    {
        $type            = t($this->data['type']);
        $zyQuestionMod   = D('ZyQuestion', 'classroom');
        $zyCollectionMod = D('ZyCollection', 'classroom');

        if ($type == 'me') {
            $map['uid']       = intval($this->mid);
            $map['parent_id'] = 0;
            $order            = 'ctime DESC';

            $data = $zyQuestionMod->where($map)->order($order)->limit($this->_limit())->select();
            foreach ($data as &$value) {
                $value['qst_title']       = mStr($value['qst_title'], 15);
                $value['qst_description'] = mStr($value['qst_description'], 153);
                $value['strtime']         = friendlyDate($value['ctime']);
                $value['qcount']          = $zyQuestionMod->where(['parent_id' => ['eq', $value['id']]])->count();
            }
            unset($value);
        } elseif ($type == 'question') {
            $thistable = C('DB_PREFIX') . 'zy_question';
            $uid       = $this->mid;
            //找到所有的答案
            $sql     = "SELECT `id`,`parent_id` FROM {$thistable} WHERE `uid` = {$uid} and `parent_id` in(SELECT `id` FROM {$thistable} WHERE parent_id =0)";
            $data    = M()->query($sql);
            $_myIds  = [];
            $_myPIds = [];
            foreach ($data as $key => $value) {
                $_myIds[]  = $value['id'];
                $_myPIds[] = $value['parent_id'];
            }

            $_myIds = array_unique($_myIds);
            $_myIds = $_myIds ? implode(',', $_myIds) : 0;

            $_myPIds = array_unique($_myPIds);
            $_myPIds = $_myPIds ? implode(',', $_myPIds) : 0;

            //找到所有的答案
            $data = M('ZyQuestion')->where(array('id' => array('in', (string) $_myIds)))->order('ctime desc')->limit($this->_limit())->select();
            //把答案的问题
            $_data = M('ZyQuestion')->where(array('id' => array('in', (string) $_myPIds)))->select();

            foreach ($data as &$value) {
                $_value = [];
                foreach ($_data as $k => $v) {
                    if ($value['parent_id'] == $v['id']) {
                        $_value = $v;
                        break;
                    }
                }
                $value['wenti'] = $_value;
            }
            unset($value);
            foreach ($data as &$value) {
                $value['wenti']['qst_title']       = mStr($value['wenti']['qst_title'], 15);
                $value['wenti']['qst_description'] = mStr($value['wenti']['qst_description'], 149);
                $value['wenti']['strtime']         = friendlyDate($value['wenti']['ctime']);
                $value['wenti']['qcount']          = M('ZyQuestion')->where(array('parent_id' => array('eq', $value['wenti']['id'])))->count();
                $value['qst_title']                = mStr($value['qst_title'], 15);
                $value['qst_description']          = mStr($value['qst_description'], 31);
                $value['qcount']                   = M('ZyQuestion')->where(array('parent_id' => array('eq', $value['id'])))->count();
            }
            unset($value);
        }

        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /**
     * 会员中心点评--异步处理.
     */
    public function getReviewList()
    {
        $type        = 'me';
        $zyReviewMod = D('ZyReview');
        if ($type == 'me') {
            $map['uid']       = intval($this->mid);
            $map['parent_id'] = 0;
            $order            = 'ctime DESC';

            $data = $zyReviewMod->where($map)->order($order)->limit($this->_limit())->select();
            foreach ($data as &$value) {
                $value['star']               = $value['star'] / 20;
                $value['review_description'] = mStr($value['review_description'], 150);
                $value['strtime']            = friendlyDate($value['ctime']);
                $value['qcount']             = $zyReviewMod->where(array('parent_id' => array('eq', $value['id'])))->count();
                $_map['id']                  = array('eq', $value['oid']);
                //找到评论的内容
                if ($value['type'] == 1) {
                    $value['title'] = M('ZyVideo')->where($_map)->getField('`video_title` as `title`');
                } else {
                    $value['title'] = M('Album')->where($_map)->getField('`album_title` as `title`');
                }
                $value['title'] = mStr($value['title'], 18);
            }
            unset($value);
        }
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    //获取账户余额接口
    public function learnc()
    {
        $money          = D('ZyLearnc', 'classroom')->getUser($this->mid);
        $credit         = model('Credit')->getUserCredit($this->mid);
        $money['score'] = (int) $credit['credit']['score']['value'];
        return $this->parseToData($money ?: [], 1, '获取成功', 200);
    }

    //支付记录
    public function account_pay()
    {
        $map['uid'] = $this->mid;
        $st         = t($this->data['st']);
        $et         = t($this->data['et']);
        if (!$st) {
            $st = '';
        }
        if (!$et) {
            $st = '';
        }

        if ($st) {
            $map['ctime'] = array('gt', $st);
        }
        if ($et) {
            $map['ctime'] = array('lt', $et);
        }
        $data = D('ZyOrderCourse', 'course')->where($map)->order('ctime DESC')->limit($this->_limit())->select();
        foreach ($data as &$val) {
            $val['title'] = D('ZyVideo', 'course')->getVideoTitleById($val['video_id']);
        }
        unset($val);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }

    /** 分类数据解析 **/
    public function parseCateList($list, $pid = false, $getIcon = false)
    {
        $data = [];
        if ($list) {
            foreach ($list as $v) {
                $item          = [];
                $item['id']    = $v['id'];
                $item['title'] = $v['title'];
                $childs        = $this->parseCateList($v['child'], ($pid === false) ? false : $v['id'], $getIcon);
                if ($childs) {
                    $item['child'] = $childs;
                }
                ($getIcon === true) && $item['icon'] = getCover($v['middle_ids']);
                $data[]                              = $item;
            }
            $pid !== false && array_unshift($data, ['id' => $pid, 'title' => '全部', 'icon' => '']);
        }

        return (array) $data ?: [];
    }

    /**
     * @name 全站搜索
     */
    public function search()
    {
        //联查所有资源
        $table_list = [
            1 => [
                'keyword'      => 'video_title',
                'mod'          => array('ZyVideo', 'course'),
                'cate_id'      => 'fullcategorypath',
                'extend_field' => [
                    // 此处填写除以上别名字段的其他条件字段,格式 ['字段'=>['paramName'=>'参数名称','value'=>'参数值处理方法']]
                    // ps. 当参数名称和字段一样时,可以直接写处理方法
                    'type'      => 'intval({__value__})',
                    'vip_level' => ['paramName' => 'vip_id', 'value' => 'intval({__value__})'],
                ], // 扩展条件
                '_string'       => '_string',
            ],
            2 => [
                'keyword'      => 'video_title',
                'mod'          => array('Live', 'live'),
                'cate_id'      => 'fullcategorypath',
                'extend_field' => [
                    'type'      => 'intval({__value__})',
                    'vip_level' => ['paramName' => 'vip_id', 'value' => 'intval({__value__})'],
                ],
                '_string'       => '_string',
            ],
            3 => [
                'keyword' => 'title',
                'mod'     => array('School', 'school'),
                'cate_id' => 'school_category',
            ],
            4 => [
                'keyword' => 'name',
                'mod'     => array('ZyTeacher', 'classroom'),
                'cate_id' => 'teacher_category',
            ],
            // 班级课
            5 => [
                'keyword'      => 'video_title',
                'mod'          => array('ZyVideo', 'course'),
                'cate_id'      => 'fullcategorypath',
                'extend_field' => [
                    // 此处填写除以上别名字段的其他条件字段,格式 ['字段'=>['paramName'=>'参数名称','value'=>'参数值处理方法']]
                    // ps. 当参数名称和字段一样时,可以直接写处理方法
                    'type'      => 6,
                    'vip_level' => ['paramName' => 'vip_id', 'value' => 'intval({__value__})'],
                ], // 扩展条件
                '_string'       => '_string',
            ],
        ];
        // 存放列表数据
        $list = [];
        // 默认情况下,搜索所以资源
        if (!array_key_exists($this->type, $table_list)) {
            foreach ($table_list as $k => $table) {
                $data = $this->getSearchData($table);
                if ($data['data'] && $data['gtLastPage'] === false) {
                    $list[] = [
                        'type' => intval($k),
                        'list' => $data['data'],
                    ];
                } else {
                    $list[] = ['type' => intval($k), 'list' => []];
                }
            }
        } else {
            // 如果指定了资源类型,查询指定的资源
            $table = $table_list[$this->type];
            $data  = $this->getSearchData($table);
            if ($data['data'] && $data['gtLastPage'] === false) {
                $list[] = [
                    'type'       => (int) $this->type,
                    'list'       => $data['data'],
                    'totalPages' => $data['totalPages'],
                    'totalRows'  => $data['totalRows'],
                    'nowPage'    => $data['nowPage'],
                ];
            } else {
                $list[] = ['type' => (int) $this->type, 'list' => []];
            }
        }
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }
    /**
     * @name 查询并获取搜索的数据
     */
    private function getSearchData($tableInfo)
    {
        // 实例化数据模型,使用model或者D方法实例化
        $mod = (is_string($tableInfo['mod'])) ? model($tableInfo['mod']) : D($tableInfo['mod'][0], $tableInfo['mod'][1]);
        // 检测是否已经定义搜索列表方法
        if (method_exists($mod, 'getListBySearch')) {
            $mod->mid = $this->mid;
            $_map     = $map     = [];
            // 公共字段
            $this->keyword && $_map['keyword'] = array('like', '%' . h($this->keyword) . '%');
            $this->cate_id && $_map['cate_id'] = array('like', '%,' . intval($this->cate_id) . ',%');
            //如果是机构--只查询机构内容
            if($this->mhm_id){
                $_map['_string']= '(id IN (select vid from ' . C('DB_PREFIX') . 'zy_video_mount where vid > 0 and mhm_id = ' . $this->mhm_id . ') OR mhm_id = ' . $this->mhm_id . ')';
            }

            // 公共字段别名检测,替换对应的条件
            $in_map = array_intersect_key($_map, $tableInfo);
            if (!empty($in_map)) {
                foreach ($in_map as $k => $v) {
                    // 重置查询条件
                    $map[$tableInfo[$k]] = $v;
                }
            }
            // 扩展条件字段
            if (isset($tableInfo['extend_field']) && !empty($tableInfo['extend_field'])) {
                foreach ($tableInfo['extend_field'] as $param => $val) {
                    // 解析
                    $field = $param;
                    if (is_array($val)) {
                        $param = $val['paramName'];
                        $val   = $val['value'];
                    }
                    // 是否设置了值
                    if (!isset($this->data[$param])) {
                        continue;
                    }

                    if (stripos($val, '{__value__}') !== false) {
                        // 替换参数值,并加入筛选条件
                        $string_method = str_replace("{__value__}", $this->$param, $val);
                        $map[$field]   = eval('return ' . $string_method . ';');
                    } else {
                        $map[$field] = $val;
                    }
                }
            }
            // 获取排序方式
            $order = $this->search_order_list[$this->type][$this->order] ?: '';
            //精选条件
            $this->order == "best" && $map['is_best'] = 1 && $order = 'best_sort DESC';
            // 课程字段
            $this->free && $map['_string'] = "`is_charge`=" . $this->free . " OR `t_price` <= 0";
            if ($this->charge == 1) {
                $section   = M('zy_video_section')->where('is_free=1')->getField('vid,vid');
                $id        = trim(implode(',', $section));
                $map['id'] = ['in', $id];
            }
            $this->vip_level && $map['vip_level'] = ['neq', 0]; // 前期只区分是否是会员课程
            // 调用数据模型下的搜索数据列表方法
            return $mod->getListBySearch($map, $this->count, $order);
        }

        return [];
    }

    /**
     * 获取热门搜索关键字.
     *
     * @author martinsun <syh@sunyonghong.com>
     * @datetime 2017-02-16T10:07:23+080
     *
     * @version  1.0
     *
     * @return json
     */
    public function getHotKeyword()
    {
        $limit           = intval($this->count) ?: 10;
        $search_keywords = M('search_keywords')->where('is_del = 0')->order('sort asc')->field('id,sk_name,sk_url,sk_text,is_color')->limit($limit)->select();
        return $this->parseToData($search_keywords, 1, '获取成功', 200);
    }

    /**
     * 获取第三方客服配置
     *
     * @author 亓官雨树 <lucky.max@foxmail.com>
     * @datetime 2018-12-10
     * @
     * @return
     */
    public function getThirdServiceUrl()
    {
        //第三方客服
        $thirdService = model('Xdata')->get('admin_Config:thirdService');
        if($thirdService['is_open'] == 1){
            if($thirdService['type'] == 1){
                $thirdService['url'] = $thirdService['url_jspx'];
            }else{
                $thirdService['url'] = $thirdService['url_qm'];
            }
            return $this->parseToData($thirdService, 1, '获取成功', 200);
        }
        return $this->parseToData(['msg' => 'NO URL'], 1, '获取成功', 200);
    }

    /**
     * 机构搜索数据
     *
     * @author martinsun <syh@sunyonghong.com>
     * @datetime 2019-09-25
     * @
     * @return
     */
    public function getSearchSchool()
    {
        $mod = D('School', 'school');
        $map['status']  = 1;
        $map['is_best'] = 1;
        $this->keyword && $map['title'] = array('like', '%' . h($this->keyword) . '%');
        if($map['title']){
            unset($map['is_best']);
        }

        $list = $mod->getListBySearch($map, $this->count, 'best_sort desc');
        return $this->parseToData($list['data'] ?: [], 1, '获取成功', 200);
    }

}
