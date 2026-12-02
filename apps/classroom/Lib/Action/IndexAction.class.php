<?php
namespace App\classroom\Lib\Action;

use App\classroom\Lib\Action\CommonAction;
use Library\Mcrypt\McryptECB;

/**
 * 前台首页控制器
 * @author   Martinsun<syh@sunyonghong.com>
 * @version Eduline4.0
 */
class IndexAction extends CommonAction
{
    protected $school_domain_title  = [];   // 机构信息
    protected $order_switch         = 0;    // 订单营销数据开关
    protected $user_count_mark      = 0;    // 用户营销数量
    protected $view_switch          = 0;    // 浏览人数营销数据开关
    protected $default_sid          = 1;    // 默认机构ID

    /**
     * 初始化
     */
    public function _initialize()
    {
        $marketConfig           = model("Xdata")->get("admin_Config:marketConfig");
        $this->order_switch     = $marketConfig['order_switch'];
        $this->user_count_mark  = $marketConfig['user_count_mark'];
        $this->view_switch      = $marketConfig['view_switch'];
        $this->default_sid      = $this->open_school ? D('School', 'school')->getDefaultSchol('id') : 0;
    }

    /**
     * Eduline课堂首页方法
     * @return void
     */
    public function index()
    {
        
        // 取得首页配置
        $config  = model('Xdata')->get('admin_Config:index_item');
        //加载首页头部轮播广告位
        $ad_map  = $this->is_pc ? ['is_active' => 1, 'display_type' => 3, 'place' => 1] : ['is_active' => 1, 'display_type' => 3, 'place' => 25];
        $ad_list = M('ad')->where($ad_map)->order('display_order DESC')->find();
        //序列化广告内容
        $ad_list = unserialize($ad_list['content']);
        //通用课程基础赛选条件
        $map['is_del']                    = 0;
        $map['is_activity']               = 1;
        $map['uctime']                    = ['GT', time()];
        $map['listingtime']               = ['LT', time()];
        OPEN_SCHOOL && $map['show_place'] = ['neq', 2];

        if ($config['tpl'] == 'theme_x4') {
            $info_data = $this->get_index_one_data($config['item']);
            $this->assign('info_data', $info_data);
        } elseif ($config['tpl'] == 'theme_x5') {
            //获取数据
            $info_data = $this->get_index_two_data($config['item']);
            $this->assign('info_data', $info_data);
        } elseif ($config['tpl'] == 'theme_x6') {
            //获取数据
            $info_data = $this->get_index_three_data($config['item']);
            $this->assign('info_data', $info_data);
        } else {
            // 解析模板对应的方法
            $fun = 'assign' . parse_name('_' . $config['tpl'], true);
            if (method_exists($this, $fun)) {
                $this->$fun($map, $config);
            }
        }

        $this->assign("config_index", $config);
        $this->assign("ad_list", $ad_list);
        $this->assign('mid', $this->mid);
        $this->assign('is_school', is_school($this->mid) ? is_school($this->mid) : 0);

        $tpl = $config['tpl'] ?: 'theme_x1';

        $this->display($tpl);
    }

    /**
     * 添加笔记、提问的评论
     * type 1:提问,2:点评,3:笔记
     * @return void
     */
    public function dowrite()
    {
        $types = array(
            1 => 'ZyQuestion',
            2 => 'ZyReview',
            3 => 'ZyNote',
        );
        if (!$this->mid) {
            //请不要重复刷新
            $this->mzError('请登录!');
        }
        $rid      = intval($_POST['rid']);
        $reply_id = intval($_POST['rep_uid']);
        $type     = intval($_POST['type']);
        $content  = h($_POST['content']);
        $stable   = $types[$type];
        //先找到之前的数据(评论的问题、点评、笔记的)
        $data = M($stable)->where(array(
            'id' => array(
                'eq',
                $rid,
            ),
        ))->find();
        if ($type == 1) {
            $data['parent_id']         = $rid;
            $data['uid']               = $this->mid;
            $data['qst_description']   = filter_keyword($content);
            $data['qst_help_count']    = 0;
            $data['qst_comment_count'] = 0;
            $data['qst_collect_count'] = 0;
            $data['qst_vote_count']    = 0;
            $data['qst_source']        = 'web网页';
            $data['ctime']             = time();
            unset($data['id'], $data['qst_title']);
        } else if ($type == 2) {
            $data['parent_id']            = $rid;
            $data['uid']                  = $this->mid;
            $data['review_description']   = filter_keyword($content);
            $data['review_help_count']    = 0;
            $data['review_comment_count'] = 0;
            $data['review_collect_count'] = 0;
            $data['review_vote_count']    = 0;
            $data['review_source']        = 'web网页';
            $data['ctime']                = time();
            unset($data['id'], $data['review_title']);
        } else if ($type == 3) {
            $data['parent_id']          = $rid;
            $data['uid']                = $this->mid;
            $data['note_description']   = filter_keyword($content);
            $data['note_help_count']    = 0;
            $data['note_comment_count'] = 0;
            $data['note_collect_count'] = 0;
            $data['note_vote_count']    = 0;
            $data['note_source']        = 'web网页';
            $data['ctime']              = time();
            unset($data['id'], $data['note_title']);
        }
        if (session('mzaddQuestionandnote11' . $rid . $type) >= time()) {
            //请不要重复刷新
            $this->mzError('请不要重复添加,3分钟之后再试!');
        }

        $data['reply_uid'] = $reply_id;
        $i                 = M($stable)->add($data);
        if ($i) {
            $deinfo = "";
            if ($type == 1) {
                $_data['qst_comment_count'] = array(
                    'exp',
                    'qst_comment_count+1',
                );
            } else if ($type == 2) {
                $_data['review_comment_count'] = array(
                    'exp',
                    'review_comment_count+1',
                );
            } else if ($type == 3) {
                $_data['note_comment_count'] = array(
                    'exp',
                    'note_comment_count+1',
                );
            }
            M($stable)->where(array(
                'id' => array(
                    'eq',
                    $rid,
                ),
            ))->save($_data);
            session('mzaddQuestionandnote' . $rid . $type, time() + 180);
            $data['userface']    = getUserFace($this->mid, 's');
            $data['user_src']    = U('home/UserShow/index', 'uid=' . $this->mid);
            $data['username']    = getUserName($this->mid);
            $data['strtime']     = friendlyDate($data['ctime']);
            $data['description'] = $reply_id ? '回复<span class="user-reply">@' . getUserName($reply_id) . '</span>:' . filter_keyword($content) : filter_keyword($content);
            $data['uid']         = $this->mid;
            //查出被评论人的uid和内容
            $finfo = M($stable)->where(array(
                'id' => array(
                    'eq',
                    $rid,
                ),
            ))->find();
            if (empty($reply_id)) {
                $fid = $finfo['uid'];
            } else {
                $fid = $reply_id;
            }
            if ($type == 1) {
                $deinfo = $finfo['qst_description'];
            } else if ($type == 3) {
                $deinfo = $finfo['note_description'];
            }
            model('Message')->doCommentmsg($this->mid, $fid, $finfo['oid'], $finfo['type'], 'zy_question', 0, mStr($deinfo, 30), $content);
            $this->mzSuccess('添加成功', '', $data);
        } else {
            $this->mzError('添加失败');
        }
    }

    /**
     * 添加笔记、提问的评论
     * type 1:提问,2:点评,3:笔记
     * @return void
     */
    public function tongwen()
    {
        $types = array(
            1 => 'ZyQuestion',
            2 => 'zy_review',
            3 => 'ZyNote',
        );
        $rid  = intval($_POST['rid']);
        $type = intval($_POST['type']);
        if (session('mzaddQuestionandnotetonwen' . $rid . $type) >= time()) {
            //请不要重复刷新
            $this->mzError('请不要重复点击哦');
        }
        $stable = $types[$type];
        if ($type == 1) {
            $data['qst_help_count'] = array(
                'exp',
                'qst_help_count+1',
            );
        } else if ($type == 3) {
            $data['note_help_count'] = array(
                'exp',
                'note_help_count+1',
            );
        }
        $i = M($stable)->where(array(
            'id' => array(
                'eq',
                $rid,
            )))->save($data);

        if ($type == 2) {
            $data['yong'] = array('exp', 'yong+1');
            $i            = M($stable)->where('id =' . $rid)->save($data);
        }
        if ($i) {
            session('mzaddQuestionandnotetonwen' . $rid . $type, time() + 180);
            //查出被评论人的uid和内容
            $finfo = M($stable)->where(array(
                'id' => array(
                    'eq',
                    $rid,
                ),
            ))->find();
            if (empty($reply_id)) {
                $fid = $finfo['uid'];
            } else {
                $fid = $reply_id;
            }
            model('Message')->doCommentmsg($this->mid, $fid, $finfo['id'], 0, 'zy_question', 0, mStr($finfo['qst_description'], 30), $content);
            if ($type == 2) {
                //添加积分操作--判断点播，直播
                $void = M($stable)->where('id =' . $rid)->getField('oid');
                $vtype = D('ZyVideo','course')->where('id =' . $void)->getField('type');
                if($vtype == 1){
                    $vcredit_id = 8;
                    $note    = '课程';
                }else{
                    $vcredit_id = 14;
                    $note    = '直播';
                }
                $credit = M('credit_setting')->where(array('id' => $vcredit_id, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] > 0) {
                    $wt_type = 1;
                    $note    = $note.'点评点赞获得的积分';
                }                
                model('Credit')->addUserCreditRule($fid, $wt_type, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            }
            $this->mzSuccess('添加成功');
        } else {
            $this->mzError('添加失败');
        }
    }


    /**
     * 获取 主题 【经典主题】显示数据
     * @param $items 首页显示的模块数组
     * @return array
     */
    private function get_index_one_data($items)
    {
        if (!$items) {
            return [];
        }

        $data = array(
            'today_live_one' => '',
            'fineCourse_one' => '',
            'banner_one'     => '',
            'teacher_one'    => '',
            'group_one'      => '',
            'school_one'     => '',
            'topic_one'      => '',
        );

        //今日直播
        if (in_array('today_live_one', $items)) {
            $field          = 'id,video_title,live_type,cover,t_price,v_price,uid,teacher_id,is_charge,mhm_id,video_order_count,video_order_count_mark';
            $today_live_one = D('Live', 'live')->getNowLive(false, '', $field, 5, true);
            $today_live_one = $today_live_one['data'];
            $map            = array(
                'is_del'    => 0,
                'is_active' => 1,
            );
            if ($today_live_one) {
                foreach ($today_live_one as &$value) {
                    $map['live_id'] = $value['id'];
                    $map['type']    = $value['live_type'];
                    $class_hour     = M('zy_live_thirdparty')->where($map)->field('startDate,invalidDate')->select();
                    $beginTime      = '';
                    $endTime        = '';
                    foreach ($class_hour as $val) {
                        $beginTime[] = $val['startDate'];
                        $endTime[]   = $val['invalidDate'];
                    }
                    $beginTime          = $beginTime[array_search(min($beginTime), $beginTime)];
                    $endTime            = $endTime[array_search(max($endTime), $endTime)];
                    $value['beginTime'] = $beginTime;
                    $value['endTime']   = $endTime;
                    if ($beginTime > time()) {
                        $value['is_live'] = 1;
                    } elseif ($endTime > time() && $beginTime < time()) {
                        $value['is_live'] = 2;
                    } elseif ($endTime < time()) {
                        $value['is_live'] = 3;
                    }
                    $value['t_price'] = getPrice($value, $this->mid);
                }
                unset($value);
                $data['today_live_one'] = $today_live_one;
            }
            //var_dump($today_live_one);
        }

        //精品课程
        if (in_array('fineCourse_one', $items)) {
            $videoMap = array(
                'is_del'      => 0,
                'is_activity' => 1,
                'is_best'     => 1,
                'uctime'      => array('GT', time()),
                'listingtime' => array('LT', time()),
            );
            OPEN_SCHOOL && $videoMap['show_place'] = ['neq', 2];
            $fineCourse                            = $this->get_course($videoMap);
            if ($fineCourse) {
                $data['fineCourse_one'] = $fineCourse;
            }
        }

        //广告轮播
        if (in_array('banner_one', $items)) {
            $banner_map = array('is_active' => 1, 'display_type' => 3, 'place' => 1);
            $banner_one = M('ad')->where($banner_map)->order('display_order DESC')->find();
            //序列化广告内容
            $banner_one = unserialize($banner_one['content']);
            if ($banner_one) {
                $data['banner_one'] = $banner_one;
            }
        }

        //推荐名师
        if (in_array('teacher_one', $items)) {
            $teacher_one = D('ZyTeacher', 'classroom')->getBestTeacherInfo('id,name,info,head_id,title_category', 'best_sort desc', 4, ['mhm_id'=>$this->default_sid]);
            if ($teacher_one) {
                $data['teacher_one'] = $teacher_one;
            }
        }

        //入驻机构
        if ($this->open_school && in_array('school_one', $items)) {
            $school_one = D('School', 'school')->getBestSchoolInfo('id,title,cover,doadmin');
            if ($school_one) {
                foreach ($school_one as $key => $val) {
                    $school_one[$key]['domain'] = getDomain($val['doadmin'], $val['id']);
                }
                $data['school_one'] = $school_one;
            }
        }

        //热门小组
        if (in_array('group_one', $items)) {
            $group_one = $this->get_group(8);
            if ($group_one) {
                $data['group_one'] = $group_one;
            }
        }

        //热门资讯
        if (in_array('topic_one', $items)) {
            $data['topic_one'] = D('Topics', 'news')->getReTopic();
        }

        return $data;
    }

    /**
     * 获取 主题 【轻主题】显示数据
     * @param $items 首页显示的模块数组
     * @return array
     */
    private function get_index_two_data($items)
    {
        if (!$items) {
            return [];
        }

        $map = array(
            'is_del'      => 0,
            'is_activity' => 1,
            'uctime'      => ['GT', time()],
            'listingtime' => ['LT', time()],
        );
        OPEN_SCHOOL && $map['show_place'] = ['neq', 2];
        $data                             = array(
            'hotCourse_two'  => '',
            'fineCourse_two' => '',
            'counts_two'     => '',
            'live_two'       => '',
            'teacher_two'    => '',
            'group_two'      => '',
            'topic_two'      => '',
        );

        //热门课程
        if (in_array('hotCourse_two', $items)) {
            $hotCourse_two = D('ZyVideo', 'course')->getSellWell(4, 0, true);
            if ($hotCourse_two) {
                $data['hotCourse_two'] = $hotCourse_two;
            }
        }

        //精选推荐
        if (in_array('fineCourse_two', $items)) {
            $category_info = model('CategoryTree')->setTable('zy_currency_category')->getCategoryList(0);
            if ($category_info) {
                $category_info = array_slice($category_info, 0, 4); // 与前端对应 theme_x5.html <!--精选推荐  -->
                $videoMap      = array(
                    'is_del'      => 0,
                    'is_activity' => 1,
                    'is_best'     => 1,
                    'uctime'      => array('GT', time()),
                    'listingtime' => array('LT', time()),
                );
                OPEN_SCHOOL && $videoMap['show_place'] = ['neq', 2];
                foreach ($category_info as &$value) {
                    $videoMap['fullcategorypath'] = array('like', ",{$value['zy_currency_category_id']},%");
                    // $value['fineCourse_one']      = $this->get_course($videoMap, $this->is_pc ? 6 : 4);
                    $limit = $this->is_pc ? 6 : 4;
                    $v_data  = D('ZyVideo', 'course')->where($videoMap)->order('best_sort desc')->limit($limit)->select();
                    foreach ($v_data as &$v) {
                        $v['comment_num'] = M('zy_review')->where(array('oid' => $v['id'], 'parent_id' => 0, 'type' => 1, 'is_del' => 0))->count();
                    }
                    unset($v);
                    $value['fineCourse_one'] = $v_data;
                }
                unset($value);
                $data['fineCourse_two'] = $category_info;
            }
        }

        //数据统计展示
        if (in_array('counts_two', $items)) {
            $data['counts_two'] = $this->indexCount($map);
        }

        //最近直播
        if (in_array('live_two', $items)) {
            $time        = time();
            $map['type'] = 2;
            $live_list   = $this->live_preview($time, $map);
            if ($live_list) {
                $lists = array();
                foreach ($live_list['live_list'] as $key => $val) {
                    foreach ($val as $v) {
                        $has = false;
                        foreach ($lists as $vs) {
                            if ($vs['id'] == $v['id']) {
                                $has = true;
                                break;
                            }
                        }

                        $v['ctime']        = $live_list['live_ctime'][$key];
                        $v['teacher_name'] = M('zy_teacher')->where('id =' . $v['teacher_id'])->getField('name');
                        $map               = array(
                            'is_del'    => 0,
                            'is_active' => 1,
                            'live_id'   => $v['id'],
                            'type'      => $v['live_type'],
                        );
                        $class_hour = M('zy_live_thirdparty')->where($map)->field('startDate,invalidDate')->select();
                        $beginTime  = '';
                        $endTime    = '';
                        foreach ($class_hour as $value) {
                            $beginTime[] = $value['startDate'];
                            $endTime[]   = $value['invalidDate'];
                        }
                        $beginTime      = $beginTime[array_search(min($beginTime), $beginTime)];
                        $endTime        = $endTime[array_search(max($endTime), $endTime)];
                        $v['beginTime'] = $beginTime;
                        $v['endTime']   = $endTime;
                        if (!$has) {
                            $lists[] = $v;
                        }

                    }
                }
                $data['live_two'] = $lists;
            }
        }

        //推荐名师
        if (in_array('teacher_two', $items)) {
            $teacher_two = D('ZyTeacher', 'classroom')->getBestTeacherInfo('id,name,info,head_id,title_category', 'best_sort desc', $limit = 6, ['mhm_id'=>$this->default_sid]);
            if ($teacher_two) {
                $data['teacher_two'] = $teacher_two;
            }
        }

        //热门小组
        if (in_array('group_two', $items)) {
            $group_two = $this->get_group(6);
            if ($group_two) {
                $data['group_two'] = $group_two;
            }
        }

        //热门资讯
        if (in_array('topic_two', $items)) {
            $data['topic_two'] = D('Topics', 'news')->getReTopic();
        }

        return $data;
    }

    /**
     * 获取 主题 【企培主题】显示数据
     * @param $items 首页显示的模块数组
     * @return array
     */
    private function get_index_three_data($items)
    {
        if (!$items) {
            return [];
        }

        $map = array(
            'is_del'      => 0,
            'is_activity' => 1,
            'uctime'      => ['GT', time()],
            'listingtime' => ['LT', time()],
        );
        OPEN_SCHOOL && $map['show_place'] = ['neq', 2];
        $data                             = array(
            'bestCourse_three' => '',
            'teacher_three'    => '',
            'group_three'      => '',
            'topic_three'      => '',
        );

        //精品课程 [包含畅销好课，热门直播，精品推荐]
        if (in_array('bestCourse_three', $items)) {
            $bestCourse_three = D('ZyVideo', 'course')->getSellWell(8, 0, true); #畅销课
            if ($bestCourse_three) {
                foreach ($bestCourse_three as &$val) {
                    if ($this->open_school) {
                        $val['school'] = $this->schoolDomainTitle($val['mhm_id']);
                    }
                    //购买课程实际价格
                    $val['t_price'] = $val['money_data']['price'];
                    //获取课程评论数
                    $val['comment_num'] = M('zy_review')->where(array('oid' => $val['id'], 'parent_id' => 0, 'type' => 1, 'is_del' => 0))->count();
                }
                unset($val);
                $data['bestCourse_three'][0] = $bestCourse_three;
            }
            $hotCourse_three = D('ZyVideo', 'course')->getSellWell(8, 2, true); #热门直播
            if ($hotCourse_three) {
                foreach ($hotCourse_three as &$val) {
                    if ($this->open_school) {
                        $val['school'] = $this->schoolDomainTitle($val['mhm_id']);
                    }
                    //购买课程实际价格
                    $val['t_price'] = $val['money_data']['price'];
                    //获取课程评论数
                    $val['comment_num'] = M('zy_review')->where(array('oid' => $val['id'], 'parent_id' => 0, 'type' => 1, 'is_del' => 0))->count();
                }
                unset($val);
                $data['bestCourse_three'][1] = $hotCourse_three;
            }

            $videoMap = array(
                'is_del'      => 0,
                'is_activity' => 1,
                'is_best'     => 1,
                'uctime'      => ['GT', time()],
                'listingtime' => ['LT', time()],
            );
            OPEN_SCHOOL && $videoMap['show_place'] = ['neq', 2];
            $fineCourse                            = $this->get_course($videoMap); #精选推荐
            if ($fineCourse) {
                $data['bestCourse_three'][2] = $fineCourse;
            }
            //var_dump($data['bestCourse_three'][2]);
        }
        //推荐名师
        if (in_array('teacher_three', $items)) {
            $teacher_three = D('ZyTeacher', 'classroom')->getBestTeacherInfo('id,name,info,head_id,title_category', 'best_sort desc', $limit = 6, ['mhm_id'=>$this->default_sid]);
            if ($teacher_three) {
                $data['teacher_three'] = $teacher_three;
            }
        }
        //热门小组
        if (in_array('group_three', $items)) {
            $group_three = $this->get_group(5);
            if ($group_three) {
                foreach ($group_three as &$value) {
                    $value['is_join'] = M('group_member')->where(array('gid' => $value['id'], 'uid' => $this->mid))->getField('level');
                }
                unset($value);
                $data['group_three'] = $group_three;
            }
        }
        //最新资讯
        if (in_array('topic_three', $items)) {
            $data['topic_three'] = D('Topics', 'news')->getNewTopic(4);
        }
        return $data;
    }

    //底部导航--发现
    public function find()
    {
        $ad_map  = array('is_active' => 1, 'display_type' => 3, 'place' => 28);
        $ad_list = M('ad')->where($ad_map)->order('display_order DESC')->find();
        $ad_list = unserialize($ad_list['content']);
        $this->assign('ad_list', $ad_list);
        $this->display();
    }

    /**
     * 传递主题模板1 的数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-11-14
     * @param    [type]                         $map    [description]
     * @param    [type]                         $config [description]
     * @return   [type]                                 [description]
     */
    protected function assignThemeX1($map, $config)
    {
        //直播预告
        if (in_array('live', $config['item'])) {
            $map['type'] = 2;
            $time        = time();

            unset($map['is_best']);
            $live = D('Live', 'live')->getLiveListByTime($time, $map);
            if ($live) {
                $live_ctime      = [];
                $live_list       = [];
                $dereplication   = []; // 存储查询的直播id，避免重复查询，以优化加载时间
                $exist_live_list = [];
                foreach ($live as $key => $value) {
                    foreach ($value as $k => $val) {
                        if (in_array($k, $dereplication)) {
                            $live_list[$key] = $exist_live_list[$k];
                        } else {
                            $nmap['id'] = $k;
                            $live_data  = D('ZyVideo', 'course')->where($nmap)->field('id,uid,video_title,cover,teacher_id,t_price,video_order_count,video_order_count_mark,mhm_id,is_charge,live_type')->find();
                            if ($this->open_school) {
                                $live_data['school'] = $this->schoolDomainTitle($live_data['mhm_id']);
                            }
                            //购买直播实际价格
                            $live_data['t_price'] = getPrice($live_data, $this->mid);
                            //计算营销数据
                            $live_data['video_order_count_mark'] = $live_data['video_order_count_mark']+$live_data['video_order_count'];
                            $live_list[$key][]    = $live_data;
                            // 将直播id和直播信息存入数组
                            $dereplication[]     = $k;
                            $exist_live_list[$k] = $live_list[$key];
                        }
                        //直播时间
                        $live_ctime[$key] = $val;
                    }
                }
            } else {
                $live_list = [];
            }
            $this->assign("live_ctime", $live_ctime);
            $this->assign("live_list", $live_list);
        }

        //查询课程条件重置
        unset($map['id']);unset($map['type']);unset($map['is_best']);
        //最新课程
        if (in_array('newCourse', $config['item'])) {
            $video = D('ZyVideo', 'course')->where($map)->order('id desc')->limit(8)->select();
            foreach ($video as $key => $val) {
                // 首页暂不展示机构信息
                if ($this->open_school) {
                    $video[$key]['school'] = $this->schoolDomainTitle($val['mhm_id']);
                }
                //购买课程实际价格
                $video[$key]['t_price'] = getPrice($video[$key], $this->mid);
                //计算营销数据
                $video[$key]['video_order_count_mark'] = $val['video_order_count_mark']+$val['video_order_count'];
            }
            $this->assign("video", $video);
        }

        //精选课程
        if (in_array('bestCourse', $config['item'])) {
            $map['is_best'] = 1;
            $bestVideo      = D('ZyVideo', 'course')->where($map)->order('best_sort desc')->limit(8)->findALL();
            foreach ($bestVideo as $key => $val) {
                if ($this->open_school) {
                    $bestVideo[$key]['school'] = $this->schoolDomainTitle($val['mhm_id']);
                }
                //购买课程实际价格
                $bestVideo[$key]['t_price'] = getPrice($bestVideo[$key], $this->mid);
                //计算营销数据
                $bestVideo[$key]['video_order_count_mark'] = $val['video_order_count_mark']+$val['video_order_count'];
            }

            $this->assign("bestVideo", $bestVideo);
        }

        //数据统计展示
        if (in_array('counts', $config['item'])) {
            unset($map['is_best']);
            $count = $this->indexCount($map);
            $this->assign("count", $count);
        }
        //讲师团队
        if (in_array('teacher', $config['item'])) {
            $teacher_info = D('ZyTeacher', 'classroom')->getBestTeacherInfo('id,name,info,head_id,title_category', 'best_sort desc', 4, ['mhm_id'=>$this->default_sid]);
            $this->assign("teacher", $teacher_info);
        }
        //入驻机构
        if ($this->open_school && in_array('school', $config['item'])) {
            $school_info = D('School', 'school')->getBestSchoolInfo('id,title,cover,doadmin');
            foreach ($school_info as $key => $val) {
                $school_info[$key]['domain'] = getDomain($val['doadmin'], $val['id']);
            }

            $this->assign("school", $school_info);
        }

        //推荐小组
        if (in_array('group', $config['item'])) {
            $group_list = M('group')->where(array('status' => 1, 'is_del' => 0))->order('membercount desc,threadcount desc')->limit(6)->select();
            foreach ($group_list as $key => $val) {
                $member = M('group_member')->where(['gid' => $val['id'], 'uid' => $this->mid])->field('id,level')->find();
                if ($member['id']) {
                    $group_list[$key]['groupstatus'] = $member['level'] + 1;
                }
                $group_list[$key]['logo']        = SITE_URL . '/data/upload/' . $val['logo'];
                $group_list[$key]['threadcount'] = M('group_topic')->where('gid=' . $val['id'] . ' and is_del=0')->count();
                $group_list[$key]['membercount'] = M('group_member')->where('gid=' . $val['id'] . ' and level != 0')->count();
            }

            $this->assign("group", $group_list);
        }

        //热门资讯
        if (in_array('hotTopic', $config['item'])) {
            $hot_topic = D('Topics', 'news')->getReTopic(7);
            $this->assign("topic", $hot_topic);
        }
    }

    /**
     * 传递主题模板2的数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-11-14
     * @param    [type]                         $map    [description]
     * @param    [type]                         $config [description]
     * @return   [type]                                 [description]
     */
    protected function assignThemeX3($map, $config)
    {
        //课程分类菜单
        if (in_array('columnTree', $config['item'])) {
            $category_info = model('CategoryTree')->setTable('zy_currency_category')->getNetworkList(0, 0);
            $this->assign('category_info', $category_info);
        }

        //直播预告
        if (in_array('live_sim', $config['item'])) {
            $map['type'] = 2;
            $time        = time();

            unset($map['is_best']);
            $live_list = $this->live_preview($time, $map);
            if ($live_list) {
                $lists = array();
                foreach ($live_list['live_list'] as $key => $val) {
                    foreach ($val as $v) {
                        $v['ctime']        = $live_list['live_ctime'][$key];
                        $v['teacher_name'] = M('zy_teacher')->where('id =' . $v['teacher_id'])->getField('name');
                        $lists[]           = $v;
                    }
                }
            }
            $this->assign("live_list", $lists);
        }
        //学院动态
        if (in_array('dynamic', $config['item'])) {
            //推荐小组
            $group_list = $this->get_group();
            //热门资讯
            $hot_topic = M('zy_topic')->where(array('is_del' => 0))->order('readcount desc,dateline desc')->limit(7)->select();
            $this->assign("group", $group_list);
            $this->assign("topic", $hot_topic);
        }
        //讲师团队
        if (in_array('teacher_sim', $config['item'])) {
            $teacher_info = D('ZyTeacher', 'classroom')->getBestTeacherInfo('id,name,info,head_id,title_category', 'best_sort desc', 4, ['mhm_id'=>$this->default_sid]);
            $this->assign("teacher", $teacher_info);
        }
        //精品课程
        if (in_array('fineCourse', $config['item'])) {
            unset($map['type']);
            unset($map['id']);
            $videoMap            = $map;
            $videoMap['is_best'] = 1;
            $fineCourse          = $this->get_course($videoMap);
            $this->assign('fineCourse', $fineCourse);
        }
    }

    /**
     * 传递主题模板7的数据【亮丽主题】
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-11-14
     * @param    [type]                         $map    [description]
     * @param    [type]                         $config [description]
     * @return   [type]                                 [description]
     */
    protected function assignThemeX7($map, $config)
    {
        //直播预告
        if (in_array('live_new', $config['item'])) {
            $map['type'] = 2;
            $time        = time();

            unset($map['is_best']);
            $live = D('Live', 'live')->getLiveListByTime($time, $map, 1);
            if ($live) {
                $live_ctime = [];
                $live_list  = [];
                $live_room  = D('Live', 'live')->liveRoom;
                $teacher    = D('ZyTeacher', 'classroom');
                $order      = D('Live', 'live');

                $dereplication   = []; // 存储查询的直播id，避免重复查询，以优化加载时间
                $exist_live_list = [];

                foreach ($live as $key => $value) {
                    foreach ($value as $k => $val) {
                        if (in_array($k, $dereplication)) {
                            $live_list[$key] = $exist_live_list[$k];
                        } else {
                            $map['id'] = $k;
                            $live_data = D('ZyVideo', 'course')->where($map)->field('id,uid,video_title,cover,teacher_id,t_price,video_order_count,video_order_count_mark,mhm_id,is_charge,live_type')->find();
                            if ($this->open_school) {
                                $live_data['school'] = $this->schoolDomainTitle($live_data['mhm_id']);
                            }

                            //购买直播实际价格
                            $live_data['t_price'] = getPrice($live_data, $this->mid);
                            // 包含了 : 正在直播,未开播
                            $live_data['startDate'] = $live_room->where(['live_id' => $k, 'invalidDate' => ['egt', $val]])->order('startDate ASC')->limit(1)->getField('startDate');
                            $live_data['startTime'] = $live_data['startDate'] > time() ? $live_data['startDate'] - time() : 0;
                            // 讲师名
                            $live_data['teacher_name'] = $teacher->where(['id' => $live_data['teacher_id']])->getField('name');
                            // 查询订单
                            $live_data['order_count'] = M('zy_order_live')->where(['live_id' => $k, 'pay_status' => 3])->field("id")->count() ?: 0;
                            //计算营销数据
                            $live_data['video_order_count_mark'] = $live_data['video_order_count_mark']+$live_data['video_order_count'];
                            $live_list[$key][]        = $live_data;
                            // 将直播id和直播信息存入数组
                            $dereplication[]     = $k;
                            $exist_live_list[$k] = $live_list[$key];
                        }
                        //直播时间
                        $live_ctime[$key] = $val;
                    }
                }
            } else {
                $live_list = [];
            }
            $this->assign("live_ctime", $live_ctime);
            $this->assign("live_list", $live_list);
        }

        //查询课程条件重置
        unset($map['id']);unset($map['type']);unset($map['is_best']);
        //最新课程
        if (in_array('newCourse_new', $config['item'])) {
            $video = D('ZyVideo', 'course')->where($map)->order('id desc')->limit(6)->select();
            foreach ($video as $key => $val) {
                if ($this->open_school) {
                    $video[$key]['school'] = $this->schoolDomainTitle($val['mhm_id']);
                }
                //购买课程实际价格
                $video[$key]['t_price'] = getPrice($video[$key], $this->mid);
                //计算营销数据
                $video[$key]['video_order_count_mark'] = $val['video_order_count_mark']+$val['video_order_count'];
            }
            $this->assign("video", $video);
        }

        //精选课程
        if (in_array('bestCourse_new', $config['item'])) {
            $map['is_best'] = 1;
            $bestVideo      = D('ZyVideo', 'course')->where($map)->order('best_sort desc')->limit(8)->select();
            foreach ($bestVideo as $key => $val) {
                if ($this->open_school) {
                    $bestVideo[$key]['school'] = $this->schoolDomainTitle($val['mhm_id']);
                }
                //购买课程实际价格
                $bestVideo[$key]['t_price'] = getPrice($bestVideo[$key], $this->mid);//计算营销数据
                $bestVideo[$key]['video_order_count_mark'] = $val['video_order_count_mark']+$val['video_order_count'];
            }

            $this->assign("bestVideo", $bestVideo);
        }
        // 课程榜单

        $map['is_best'] = ['in', '0,1'];
        $rankVideo      = D('ZyVideo', 'course')->where($map)->order('video_score DESC')->limit(8)->select();
        foreach ($rankVideo as $key => $val) {
            if ($this->open_school) {
                $bestVideo[$key]['school'] = $this->schoolDomainTitle($val['mhm_id']);
            }
            //购买课程实际价格
            // $bestVideo[$key]['t_price'] = getPrice($bestVideo[$key], $this->mid);
        }

        $this->assign("rankVideo", $rankVideo);
        //数据统计展示
        if (in_array('counts_new', $config['item'])) {
            unset($map['is_best']);
            $count = $this->indexCount($map);
            $this->assign("count", $count);
        }
        //讲师团队
        if (in_array('teacher_new', $config['item'])) {
            $teacher_info = D('ZyTeacher', 'classroom')->getBestTeacherInfo('id,name,info,head_id,title_category', 'best_sort desc', 8, ['mhm_id'=>$this->default_sid]);
            $this->assign("teacher", $teacher_info);
        }
        //入驻机构
        if ($this->open_school && in_array('school_new', $config['item'])) {
            $school_info = D('School', 'school')->getBestSchoolInfo('id,title,cover,doadmin');
            foreach ($school_info as $key => $val) {
                $school_info[$key]['domain'] = getDomain($val['doadmin'], $val['id']);
            }

            $this->assign("school", $school_info);
        }

        //推荐小组
        if (in_array('group_new', $config['item'])) {
            $group_list = M('group')->where(array('status' => 1, 'is_del' => 0))->order('membercount desc,threadcount desc')->limit(6)->select();
            foreach ($group_list as $key => $val) {
                $member = M('group_member')->where(['gid' => $val['id'], 'uid' => $this->mid])->field('id,level')->find();
                if ($member['id']) {
                    $group_list[$key]['groupstatus'] = $member['level'] + 1;
                }
                $group_list[$key]['logo']        = SITE_URL . '/data/upload/' . $val['logo'];
                $group_list[$key]['threadcount'] = M('group_topic')->where('gid=' . $val['id'] . ' and is_del=0')->count();
                $group_list[$key]['membercount'] = M('group_member')->where('gid=' . $val['id'] . ' and level != 0')->count();
            }

            $this->assign("group", $group_list);
        }

        //热门资讯
        if (in_array('hotTopic_new', $config['item'])) {
            $hot_topic = D('Topics', 'news')->getReTopic(7);
            $this->assign("topic", $hot_topic);
        }

        //推荐分类
        if (in_array('category', $config['item'])) {
            $re_cate = M('zy_currency_category')->where('is_h5_and_app=1')->order('re_sort desc')->limit(12)->findAll();
            foreach ($re_cate as &$val) {
                $val['full_cate'] = model('CategoryTree')->setTable('zy_currency_category')->getFullCateGoryPath($val['zy_currency_category_id']);
                $val['full_cate'] = trim($val['full_cate'], ',');
                $val['full_cate'] = explode(',' ,$val['full_cate']);
                $val['full_cate'] = array_reverse($val['full_cate']);
                $val['full_cate'] = implode($val['full_cate'], ',');
            }
            unset($val);
            $this->assign("re_cate", $re_cate);
        }
        //广告位
        if (in_array('ad_banner', $config['item'])) {
            //加载首页头部轮播广告位
            $ad_map      = $this->is_pc ? ['is_active' => 1, 'display_type' => 3, 'place' => 29] : ['is_active' => 1, 'display_type' => 3, 'place' => 30];
            $ad_mid_list = M('ad')->where($ad_map)->order('display_order DESC')->find();
            //序列化广告内容
            $ad_mid_list = unserialize($ad_mid_list['content']);
            $this->assign("ad_mid_list", $ad_mid_list);
        }
    }

    /**
     * 传递主题模板8的数据【主题】
     * @param    [type]                         $map    [description]
     * @param    [type]                         $config [description]
     */
    protected function assignThemeX8($map, $config)
    {
        //首页轮播下的广告位
        $banner_sub = $this->adList(53);
        // foreach ($banner_sub as $k => &$adlt) {
        //     $adlt['onclick'] = $adlt['bannerurl'] == '_blank'? "window.open('".$adlt['bannerurl']."');":'';
        // }
        // dump($banner_sub);exit;
        // unset($adlt);
        $this->assign('banner_sub', $banner_sub);
        //首页名校幻灯片
        $school_group_imgs=$this->adList(52);
        $this->assign('school_group_imgs', $school_group_imgs);
        //首页名师幻灯片
        $teacher_banners = $this->adList(56);
        $this->assign('teacher_banners', $teacher_banners);
        //手机端首页轮播下的广告
        $ad_img = $this->adList(57);
        $this->assign('ad_img', $ad_img);
        //获取机构下的分类
        $cat = M("school_category")->field('school_category_id,title')->where(array("pid"=>0))->order("sort asc")->select();
        //$this->assign('school_cat', $cat);
        //入驻机构(品牌学校)
        if ($this->open_school && in_array('brand_school', $config['item'])) {
            $school_info = D('School', 'school')->getBestSchoolInfo('id,title,info,cover,doadmin,school_category,fullcategorypath', 'best_sort desc', '');
            foreach($cat as $k=>$vue){
                foreach ($school_info as $key => &$vals) {
                    //机构对应的大分类id
                    $sch = array_filter(explode(',',$vals['fullcategorypath']))[1];
                    $vals['domain'] = getDomain($vals['doadmin'], $vals['id']);
                    if($vue['school_category_id'] == $sch){
                        $cat[$k]['school_info'][] = $vals;
                    }
                }
            }
            $this->assign("school", $cat);
            $this->assign("school_w3g", $school_info);
        }
        $category_info = [];
        //线上线下课程分类课程分类菜单
        if (in_array('columnTree', $config['item'])) {
            $category_info   = S("all_course_cate");
            if(!$category_info){
                $category_info = model('CategoryTree')->setTable('zy_currency_category')->getNetworkList(0, 0);
                S("all_course_cate", $category_info);
            }
            $this->assign('category_info', $category_info);
            //机构分类菜单
            $school_category_info   = S("all_school_cate");
            if(!$category_info){
                $school_category_info = model('CategoryTree')->setTable('school_category')->getNetworkList(0, 0);
                S("all_school_cate", $school_category_info);
            }
            $this->assign('school_category_info', $school_category_info);

            $default_params = $_GET;
            unset($default_params['app'], $default_params['mod'], $default_params['act']);
            $this->assign('default_params', $default_params);
        }

        //查询课程条件重置
        unset($map['mhm_id']);unset($map['type']);unset($map['is_best']);
        //精选课程/(课程推荐)
        $field = 'id,uid,video_title,mhm_id,fullcategorypath,video_binfo,video_intro,cover,v_price,t_price,vip_level,is_best,endtime,starttime,limit_discount,uid,teacher_id,type,video_order_count,video_order_count_mark';
        $limit = 64;
        $page = 1;
        if(in_array('course_recommend',$config['item'])){
            $condi = ['is_best'=>1, 'is_del'=>0, 'type'=>1,'uctime'=>array('GT',time()),'listingtime'=>array('LT',time()),'show_place'=>array('neq',2)];
            $bestVideo=M('zy_video')->field($field)->where($condi)->page($page.',8')->order('best_sort desc,id desc')->limit($limit)->select();
            $coursePage=M('zy_video')->field($field)->where($condi)->page($page.',8')->order('best_sort desc')->limit(8)->select();
            $b_count   = M('zy_video')->where($condi)->count();
            $this->assign('course_page', $b_count/8);
            $list = [];
            //对数据缓存
            $video_price = "video_price_";
            foreach($category_info as $ke=>$vl){
                foreach($coursePage as &$vo) {
                    //购买课程实际价格
                    $vo['raw_t_price']  =$vo['t_price'];
                    $vo['dis_price']    = S($video_price.$vo['id']);
                    if(!$vo['dis_price']){
                        $vo['dis_price'] = getPrice($vo, $this->mid, true, true, $vo['type']);
                        S($video_price.$vo['id'], $vo['dis_price']);
                    }
                    $vo['keshi']=M('Zy_video_section')->where("vid='".$vo['id']."' and pid!=0 and is_activity=1")->count();
                    
                    $view_url_arr = [
                        1 => U('course/Video/view',array('id'=>$vo['id'])),
                        2 => U('live/Index/view',array('id'=>$vo['id'])),
                        6 => U('course/Classes/view',array('id'=>$vo['id'])),
                    ];
                    $vo['view_url'] = $view_url_arr[$vo['type']];
                    
                    //机构对应的大分类id
                    $sch1 = array_filter(explode(',', $vo['fullcategorypath']))[1];
                    if($vl['id'] == $sch1){
                        $vl['course_id'] = $vo['id'];
                        $vo['video_order_count_mark'] = $vo['video_order_count_mark'] + $vo['video_order_count'];
                        $vl['course_list'][] = $vo;
                    }
                }
                
                foreach ($vl['course_list'] as &$vlvo){
	                $vlvo['raw_t_price']  =$vlvo['t_price'];
	                $vlvo['dis_price']    = false;//S($video_price.$vlvo['id']);
	                if(!$vlvo['dis_price']){
	                    $vlvo['dis_price'] = getPrice($vlvo, $this->mid, true, true, $vlvo['type']);
	                    S($video_price.$vlvo['id'], $vlvo['dis_price']);
	                }//var_dump($vlvo['dis_price']);exit;
                }
                
                $list[] = $vl;
            }
            //手机端课程推荐
            foreach($coursePage as &$pv){
                $pv['raw_t_price']=$pv['t_price'];
                $pv['keshi']=M('Zy_video_section')->where("vid='".$pv['id']."' and pid!=0 and is_activity=1")->count();
                $pv['video_order_count_mark'] = $pv['video_order_count_mark'] + $pv['video_order_count'];
                $pv['dis_price'] = getPrice($pv, $this->mid, true, true, $pv['type']);
            }

            $this->assign("bestVideo",$list);
            $this->assign("course_w3g",$coursePage);
        }
        //直播课程
        $living_list = [];
        if (in_array('living_course', $config['item'])) {
            $map['type'] = 2;
            unset($map['is_best']);
            $bestLive=M('zy_video')->field($field)->where($map)->page($page.',8')->order('best_sort desc')->limit($limit)->select();
            $count   = M('zy_video')->where($map)->count();
            $this->assign('live_page', $count/8);
            foreach($category_info as $ke=>$vol) {
                foreach ($bestLive as &$va) {
                    //直播所属课程分类
                    $live_cate = M('zy_currency_category')->where('zy_currency_category_id =' . $va['video_category'])->field("title")->find();
                    $va['live_cate_title'] = $live_cate['title'];
                    //购买课程实际价格
                    $va['isfree'] = $va['t_price'] <= 0 || $va['is_charge'] == 1;
                    $va['raw_t_price'] = $va['t_price'];
                    //$va['t_price'] = getPrice($va, $this->mid);
                    $liveData    = D('Live','live')->liveSpeed($va['live_type'], $va['id']);
                    $va['keshi'] = $liveData['count'];
                    // $va['dis_price']   = S("live_price_".$va['id']);
                    // if(!$va['dis_price']){
                        $va['dis_price'] = getPrice($va, $this->mid, true, true, $va['type']);
                        // S("live_price_".$va['id'], $va['dis_price']);
                    // }
                    //机构对应的大分类id
                    $sch1 = array_filter(explode(',', $va['fullcategorypath']))[1];
                    if($vol['id'] == $sch1){
                        $vol['course_id'] = $va['id'];
                        $va['video_order_count_mark'] = $va['video_order_count_mark'] + $va['video_order_count'];
                        $vol['live_list'][] = $va;
                    }
                }
                unset($va);
                $living_list[] = $vol;
            }
            $this->assign("bestLive",$living_list);
            $this->assign("bestLive_w3g",$bestLive);
        }
        //线下课程
        if (in_array('underLine_course', $config['item'])) {
            $mtmap['is_del']=0;
            $mtmap['is_activity']=1;
            $mtmap['uctime']= ['egt',time()];
            $t_field = 'course_id,course_name,fullcategorypath,teacher_id,cover,course_price,is_charge,course_intro,course_order_count,course_order_count_mark,listingtime,uctime,address';
            $meetcourse=M("zy_teacher_course")->field($t_field)->where($mtmap)->order('ctime desc')->limit(80)->select();
            $under_list = [];
            foreach($category_info as $voo=>$items){
                foreach($meetcourse as $ko=>$it){
                    //机构对应的大分类id
                    $organ = array_filter(explode(',', $it['fullcategorypath']))[1];
                    $it['course_category'] = M("zy_currency_category")->field('title')->where('zy_currency_category_id=' . $it['course_category'])->find();
                    $it['price'] = $it['course_price'];
                    $it['raw_t_price'] = $it['t_price'] = $it['course_price'];
                    //$it['price'] = getPrice($it, $this->mid);
                    $it['type'] = 1;
                    if ($it['listingtime'] > time()) {
                        $it['type'] = 0;
                        $meetcourse[$ko]['type'] = 0;
                    } elseif ($it['uctime'] < time()) {
                        $it['type'] = 2;
                        $meetcourse[$ko]['type'] = 2;
                    }
                    if ($items['id'] == $organ) {
                        $items['course_id'] = $it['course_id'];
                        $it['course_order_count_mark'] = $it['course_order_count_mark']+$it['course_order_count'];
                        $items['underline_list'][] = $it;
                    }
                }
                $under_list[] = $items;
            }
            foreach ($meetcourse as &$tem) {
                $teacher = M('zy_teacher')->field('head_id')->where("id =" . $tem['teacher_id'])->find();
                $tem['head_id'] = $teacher['head_id'];
                if ($tem['listingtime'] > time()) {
                    $tem['type'] = 0;
                } elseif ($tem['uctime'] >= time() && $tem['listingtime'] <= time()) {
                    $tem['type'] = 1;
                }
                $tem['course_order_count_mark'] = $tem['course_order_count_mark']+$tem['course_order_count'];
                $underLine[] = $tem;
            }
            $this->assign("meetcourse",$under_list);
            $this->assign("underList",$meetcourse);//手机端线下课程
        }

        //讲师团队(名师课堂)
        if (in_array('famous_course', $config['item'])) {
            //讲师分类
            $teacher_map = ["pid"=>0];
            //$teachers = M('zy_teacher_category')->field('zy_teacher_category_id,title')->order('sort desc')->where($teacher_map)->select();
            $teachers = model('CategoryTree')->setTable('zy_teacher_category')->getNetworkList(0,0,1);
            $limit = 50;
            $teacher_info = D('ZyTeacher', 'classroom')->getBestTeacherInfo('id,name,info,head_id,title_category,fullcategorypath', 'best_sort desc', $limit, ['mhm_id'=>$this->default_sid]);
            $new_arr = [];//分类下的讲师
            foreach($teachers as $kd=>$dd){
                $dd['zy_teacher_category_id'] = $dd['id'];
                foreach($teacher_info as $kt=>$tt){
                    $sch_id = array_filter(explode(',', $tt['fullcategorypath']))[1];
                    if($dd['zy_teacher_category_id'] == $sch_id){
                        $dd['teac_list'][] = $tt;
                    }
                }
                $new_arr[] = $dd;
            }
            $this->assign("lecturers", $new_arr);
            $this->assign("teacher", $teacher_info);//手机端
        }
        //热门资讯
        if (in_array('news_trend', $config['item'])) {
            $where = ["mhm_id"=>0,"re"=>1];
            //获取分类下的资讯
            $condition = ["pid"=>0,"is_del"=>0,"mhm_id"=>0];
            $newscat = M('zy_topic_category')->field('zy_topic_category_id,title')->where($condition)->order("sort asc")->select();
            foreach($newscat as $vak=>$pro){
                $news = D('Topics', 'news')->getTopic(4,$pro['zy_topic_category_id'],$where);
                $newscat[$vak]['list'] = $news['data'];
            }
            //获取最新的资讯分类(今日头条)
            $con = ["mhm_id"=>0,"re"=>1];
            $headlines = D('Topics', 'news')->getTopic(1,'',$con);
            $this->assign("headlines", $headlines['data']);

            $this->assign("topic", $newscat);
            $this->assign("topic_w3g", $newscat);//手机端线下课程
        }
    }

    /*模板8-课程推荐和直播推荐换一批
    * param type 1课程 2直播
    */
    public function courseChange(){
        $page = intval($_POST['page']);//页码
        $type = intval($_POST['type']);//1点播  2直播
        if($type ==1 ){
            $map = ['is_best'=>1,'is_del'=>0, 'type'=>$type,'uctime'=>array('GT',time()),'listingtime'=>array('LT',time()),'show_place'=>array('neq',2)];
        }else{
            $map = ['is_activity'=>1, 'is_del'=>0, 'type'=>$type,'uctime'=>array('GT',time()),'listingtime'=>array('LT',time()),'show_place'=>array('neq',2)];
        }
        //$map = ['is_best'=>1, 'is_del'=>0, 'type'=>$type];
        $bestVideo=M('zy_video')->where($map)->page($page.',8')->order('best_sort desc')->select();

        $list = [];
        if($bestVideo){
            if($type == 1) {
                foreach ($bestVideo as $key => $item) {
                    if ($item['type'] == 1) {
                        $item['url'] = $_SERVER['HTTP_ORIGIN'] . "/course/" . $item['id'] . ".html";
                    } else {
                        $item['url'] = $_SERVER['HTTP_ORIGIN'] . "/live/" . $item['id'] . ".html";
                    }
                    $item['video_title'] = msubstr($item['video_title'], $start = 0, 12, "utf-8", true);
                    $item['attach_cover'] = getAttachUrlByAttachId($item['cover']);

                    if ($this->order_switch == 1) {
                        $item['video_order_study'] = $item['video_order_count_mark'];
                    } else {
                        $item['video_order_study'] = $item['video_order_count'];
                    }
                    $item['isfree']=$item['t_price']<=0 || $item['is_charge']==1;
                    $item['raw_t_price'] = $item['t_price'];
                    //$item['t_price'] = getPrice($item, $this->mid);//计算营销数据
                    $item['dis_price'] = getPrice($item, $this->mid, true, true, $item['type']);
                    $item['dis_price']['sell_price'] = $item['dis_price']['eoPrice'] ? $item['dis_price']['eoPrice']:$item['dis_price']['price'];
                    $list[] = $item;
                }
            }else{
                foreach($bestVideo as $va){
                    if($this->open_school){
                        $va['school']=D('School','school')->where('id='.$va['mhm_id'])->field('title,doadmin')->find();
                        //企业域名
                        if($va['school']['doadmin']){
                            $va['school']['domain']=getDomain($va['school']['doadmin']);
                        } else {
                            $va['school']['domain']=U('school/School/index',array('id'=>$va['mhm_id']));
                        }
                    }
                    $va['url'] = $_SERVER['HTTP_ORIGIN'] . "/live/" . $va['id'] . ".html";
                    $va['user']=M('User')->where('uid='.$va['uid'])->find();
                    //直播所属课程分类
                    $live_cate = M('zy_currency_category')->where('zy_currency_category_id ='.$va['video_category'])->field("title")->find();
                    $va['live_cate_title'] = $live_cate['title'];
                    $va['video_title'] = msubstr($va['video_title'], $start = 0, 12, "utf-8", true);
                    $va['attach_cover'] = getAttachUrlByAttachId($va['cover']);
                    if ($this->order_switch == 1) {
                        $va['video_order_study'] = $va['video_order_count_mark'];
                    } else {
                        $va['video_order_study'] = $va['video_order_count'];
                    }
                    //购买课程实际价格
                    $va['isfree']=$va['t_price']<=0 || $va['is_charge']==1;
                    $va['raw_t_price']=$va['t_price'];
                    //$va['t_price']=getPrice($va,$this->mid);
                    $va['dis_price'] = getPrice($va, $this->mid, true, true, $va['type']);
                    $va['dis_price']['sell_price'] = $va['dis_price']['eoPrice'] ? $va['dis_price']['eoPrice']:$va['dis_price']['price'];
                    $list[] = $va;
                }
            }
            echo json_encode(array('code' => 0, 'data' => $list), true);
            exit;
        }
        echo json_encode(array('code'=>1, 'data'=>""));exit;
    }

    //加载轮播广告
    public function adList($place=23)
    {
        //加载首页头部轮播广告位
        $ad_map  = array('is_active' => 1, 'display_type' => 3, 'place' => $place);
        $ad_list = M('ad')->field('ad_id,content')->where($ad_map)->order('display_order DESC')->find();
        //序列化广告内容
        $ad_list = unserialize($ad_list['content']);
        return $ad_list;
    }

    /**
     * 传递主题模板9的数据【**主题】
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-17
     * @param    [type]    $map    [description]
     * @param    [type]    $config [description]
     * @return   [type]            [description]
     */
    protected function assignThemeX9($map, $config)
    {
        // 首页轮播下的广告位
        $banner_sub         = $this->adList(53);
        $this->assign('banner_sub', $banner_sub);
        // 首页名校幻灯片
        $school_group_imgs  = $this->adList(52);
        $this->assign('school_group_imgs', $school_group_imgs);
        // 首页名师幻灯片
        $teacher_banners    = $this->adList(56);
        $this->assign('teacher_banners', $teacher_banners);
        //线上线下课程分类课程分类菜单
        $category_info = [];
        if (in_array('columnTree', $config['item'])) {
            $category_info   = S("all_course_cate");
            if(!$category_info){
                $category_info = model('CategoryTree')->setTable('zy_currency_category')->getNetworkList(0, 0, 0, 0, ['is_h5_and_app'=>1]);
                S("all_course_cate", $category_info);
            }
            $this->assign('category_info', $category_info);

            $default_params = $_GET;
            unset($default_params['app'], $default_params['mod'], $default_params['act']);
            $this->assign('default_params', $default_params);
        }
        // 查询条件
        $time  = time();
        $where = [
            'is_del'            => 0,
            'is_activity'       => ['IN', '1,5,6,7'],
            'uctime'            => ['GT', $time],
            'listingtime'       => ['LT', $time],
        ];
        OPEN_SCHOOL && $where['show_place']  = ['NEQ', 2];

        // 意向课程
        if($favorite = $_COOKIE['favorite']){
            $this->assign('cookie_favorite', $favorite);
            $this->getFavoriteData($favorite, $where);
        }else{
            $this->assign('cookie_favorite', 0);
        }
        // H5精选课程
        if($this->is_wap){
            $bestcourse = $this->_getBestCourse($where);
            $this->assign('bestcourse', $bestcourse);
        }
        // 分类课程数据
        $unique_cate = $this->_uniqueCategory($category_info);
        foreach ($unique_cate as $key => $val) {
            if($this->is_pc){
                $cate_ids                           = rtrim($val['ids'], ',');
                // $where['video_category']            = ['IN', $cate_ids];
                $cate_id                            = $val['third_cate'][0]['id'];
                $where['fullcategorypath']          = ['LIKE', '%,' . $cate_id . ',%'];
                // 获取当前分类下的讲师数据
                $unique_cate[$key]['teachers']      = $this->_getTeachers($where, $val['id']);
                // 获取当前分类下的线下课数据
                $unique_cate[$key]['courseline']    = $this->_getCourseLine($where, $val['id']);
                // 获取当前分类下的精选课数据
                $unique_cate[$key]['bestcourse']    = $this->_getBestCourse($where);
                // 获取当前分类下的活动课数据
                $unique_cate[$key]['eventcourse']   = $this->_getEventCourse($cate_id);
                // 获取当前分类下的班级课数据
                $unique_cate[$key]['classes']       = $this->_getClasses($where);
                // 获取当前分类下的套餐课数据
                $unique_cate[$key]['album']         = $this->_getAlbum($cate_id);
            }else{
                $where['fullcategorypath']          = ['LIKE', '%,' . $val['id'] . ',%'];
                $unique_cate[$key]['sellwell']      = $this->_getSellWellCourse($where);
            }
        }

        $this->assign('unique_cate', $unique_cate);
    }
    
    /**
     * 主题模板9获取意向数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-17
     */
    public function getFavoriteData($cate = 0, $where)
    {
        if(!$cate){
            $cate = $_POST['id'];
            setcookie('favorite', $cate);
            // 查询条件
            $time  = time();
            $where = [
                'is_del'            => 0,
                'is_activity'       => ['IN', '1,5,6,7'],
                'uctime'            => ['GT', $time],
                'listingtime'       => ['LT', $time],
            ];
            OPEN_SCHOOL && $where['show_place']  = ['NEQ', 2];
        }
        $limit = $this->is_pc ? 6 : 4;
        $where['fullcategorypath'] = ['LIKE', "%,{$cate},%"];
        $data = D('ZyVideo', 'course')->where($where)->order('best_sort DESC')->findPage($limit);

        if($this->order_switch){
            foreach ($data['data'] as &$v) {
                $v['video_title']       = mStr($v['video_title'], 10);
                $v['mz_price']          = getPrice($v, $this->mid, true, true, $v['type']);
                $v['video_order_count'] = $v['video_order_count'] + $v['video_order_count_mark'];
                if($v['type'] == 1){
                    $v['url'] = U('course/Video/view', ['id'=>$v['id']]);
                }elseif($v['type'] == 2){
                    $v['url'] = U('live/Index/view', ['id'=>$v['id']]);
                }elseif($v['type'] == 6){
                    $v['url'] = U('course/Classes/view', ['id'=>$v['id']]);
                }
            }
            unset($v);
        }

        $title = M('zy_currency_category')->where(['zy_currency_category_id'=>$cate])->getField('title');
        $this->assign('title', $title);
        $this->assign('data', $data['data']);

        if($this->isAjax()){
            $html           = $this->is_pc ? $this->fetch('favorite_ajax') : $this->fetch('favorite_w3g_ajax');
            $return['data'] = $html;
            echo json_encode($return);exit;
        }
    }

    /**
     * 去除三级分类无数据的一二级分类  
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-18
     */
    private function _uniqueCategory($category_info)
    {
        // 注释勿删 注释部分为去除无数据方法
        // $list_key   = [];
        foreach ($category_info as $key => &$category) {
            // if(!isset($category['child'])){
            //     unset($category);
            // }else{
                $third_cate = [];
                foreach ($category['child'] as $k => &$cate) {
                    // if(isset($cate['child'])){
                        // $list_key[] = $cate['pid'];
                        $child_cate = array_column($cate['child'], 'id');
                        $category['ids'] .= $cate['pid'] . ',' .$cate['id'] . ($child_cate?',' . implode(',', $child_cate) . ',' : ',');
                        foreach ($cate['child'] as $ca) {
                            $third_cate[] = $ca;
                        }
                        $category['third_cate'] = $third_cate;
                        
                        $thatpid      = $cate['pid'];
                        $thatid       = $cate['id'];
                        $cate['url']  = U('course/Video/index', ['cateId'=>",$thatpid,$thatid"]);
                    // }else{
                    //     unset($cate);
                    // }
                }
                unset($cate);
            // }
        }
        unset($category);
        // $list_key = array_unique($list_key);
        // foreach ($category_info as $k => $v) {
        //     if(in_array($v['id'], $list_key)){
        //         continue;
        //     }else{
        //         unset($category_info[$k]);
        //     }
        // }
        return array_values($category_info);
    }

    /**
     * 获取当前分类下的讲师数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-18
     */
    private function _getTeachers($where, $cid)
    {
        $where['fullcategorypath'] = ['LIKE', '%,'.$cid.',%'];
        $tids       = M('zy_video')->where($where)->getField('id,teacher_id');
        $tids       = array_unique($tids);
        $teachers   = M('zy_teacher')->where(['id'=>['IN', $tids]])->field('id,head_id,name')->limit(5)->select();
        return $teachers;
    }

    /**
     * 获取当前分类下的线下课数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-18
     */
    private function _getCourseLine($where, $id)
    {
        $where['fullcategorypath'] = ['LIKE', '%,'.$id.',%'];
        $data = M('zy_teacher_course')->where($where)->order('course_order_count DESC')->limit(5)->field('course_id,cover')->select();
        return $data;
    }

    /**
     * 获取当前分类下的精选课程数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-18
     */
    private function _getBestCourse($where)
    {
        $where['is_best'] = 1;
        $where['type']    = ['IN', '1,2'];
        $field            = 'id,video_title,cover,v_price,t_price,type,video_order_count,video_order_count_mark';
        $limit            = $this->is_pc ? 6 : 4;
        $data             = M('zy_video')->where($where)->order('best_sort DESC')->field($field)->limit($limit)->select();
        foreach ($data as $key => &$val) {
            if($this->order_switch){
                $val['video_order_count'] = $val['video_order_count'] + $val['video_order_count_mark'];
            }
            $val['mz_price']    = getPrice($val, $this->mid, true, true, $val['type']);
            $val['video_title'] = mStr($val['video_title'], 10);
            if ( $val['type']   == 1 ) {
                $val['url']     = U('course/Video/view', ['id'=>$val['id']]);
            } else {
                $val['url']     = U('live/Index/view', ['id'=>$val['id']]);
            }
        }
        unset($val);
        return $data;
    }

    /**
     * 获取当前分类下的活动课程数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-19
     */
    private function _getEventCourse($cate_id)
    {
        $time = time();
        $where = [
            'v.is_del'            => 0,
            'v.is_activity'       => ['IN', '1,5,6,7'],
            'v.uctime'            => ['GT', $time],
            'v.listingtime'       => ['LT', $time],
            'v.fullcategorypath'  => ['LIKE', '%,' . $cate_id . ',%']
        ];
        OPEN_SCHOOL && $where['v.show_place']  = ['NEQ', 2];

        $data  = M('zy_video')->join("v INNER JOIN " . C("DB_PREFIX") . "zy_course_events e ON v.id=e.course_id AND e.start_time<{$time} AND e.end_time>{$time}")->where($where)->field("v.id,v.cover,v.type")->limit(3)->select();
        
        foreach ($data as $key => &$val) {
            $val['video_title'] = mStr($val['video_title'], 10);
            if($val['type'] == 1){
                $val['url'] = U('course/Video/view', ['id'=>$val['id']]);
            }elseif($val['type'] == 2){
                $val['url'] = U('live/Index/view', ['id'=>$val['id']]);
            }elseif($val['type'] == 6){
                $val['url'] = U('course/Classes/view', ['id'=>$val['id']]);
            }
        }
        unset($val);
        return $data;
    }

    /**
     * 获取当前分类下的班级课程数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-19
     */
    private function _getClasses($where)
    {
        $where['type']      = 6;
        $where['is_best']   = 1;
        $data               = M('zy_video')->where($where)->field("id,video_title")->order('best_sort DESC')->limit(10)->select();
        // echo M()->getLastSql() . '<br/>';
        // dump($data);
        return $data;
    }

    /**
     * 获取当前分类下的套餐课程数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-19
     */
    private function _getAlbum($cate_id)
    {
        $map   = [
            'album_category'    => ['LIKE', '%,' . $cate_id . ',%'],
            'status'            => 1,
            'is_del'            => 0
        ];
        OPEN_SCHOOL && $map['show_place'] = ['NEQ', 2];

        $data  = M('album')->where($map)->field("id,album_title")->limit(3)->select();
        // echo M()->getLastSql();
        return $data;
    }

    /**
     * 获取当前分类下的畅销课程数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-19
     */
    private function _getSellWellCourse($where)
    {
        $field = 'id,video_title,cover,v_price,t_price,type,video_order_count,video_order_count_mark,video_order_count+video_order_count_mark count_mark';
        $order = $this->order_switch ? 'count_mark DESC' : 'video_order_count DESC';
        $data  = M('zy_video')->where($where)->field($field)->order($order)->limit(4)->select();

        foreach ($data as $key => &$val) {
            if($this->order_switch){
                $val['video_order_count'] = $val['video_order_count'] + $val['video_order_count_mark'];
            }
            $val['mz_price']    = getPrice($val, $this->mid, true, true, $val['type']);
            $val['video_title'] = mStr($val['video_title'], 10);
            if($val['type'] == 1){
                $val['url'] = U('course/Video/view', ['id'=>$val['id']]);
            }elseif($val['type'] == 2){
                $val['url'] = U('live/Index/view', ['id'=>$val['id']]);
            }elseif($val['type'] == 6){
                $val['url'] = U('course/Classes/view', ['id'=>$val['id']]);
            }
        }
        unset($val);
        return $data;
    }

    public function getThirdData()
    {
        $cate_id = $_POST['cate_id'];
        $top_id  = $_POST['top_id'];
        $data    = [];
        // 查询条件
        $time    = time();
        $where   = [
            'is_del'            => 0,
            'is_activity'       => ['IN', '1,5,6,7'],
            'uctime'            => ['GT', $time],
            'listingtime'       => ['LT', $time],
            'fullcategorypath'  => ['LIKE', '%,' . $cate_id . ',%']
        ];
        OPEN_SCHOOL && $where['show_place']  = ['NEQ', 2];
        // 获取当前分类下的精选课数据
        $data['bestcourse']    = $this->_getBestCourse($where);
        // 获取当前分类下的活动课数据
        $data['eventcourse']   = $this->_getEventCourse($cate_id);
        // 获取当前分类下的班级课数据
        $data['classes']       = $this->_getClasses($where);
        // 获取当前分类下的套餐课数据
        $data['album']         = $this->_getAlbum($cate_id);

        $this->assign('data', $data);
        $this->assign('top_id', $top_id);

        $html             = $this->fetch('thirdcate_ajax');
        $return['data']   = $html;
        $return['top_id'] = $top_id;
        echo json_encode($return);exit;

    }
    /**
     * 导航搜索
     */
    public function search()
    {
        $time    = time();
        $where   = "is_best=1 and is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time";
        $video   = M('zy_video')->where($where)->order('best_sort desc')->limit(10)->findAll();
        $this->assign('video', $video);
        $this->display();
    }

    /**
     * 获取精选课程
     * @param $map
     * @author wolfHua <197572207.qq.com>
     */
    private function get_course($map, $limit = 8)
    {
        if (!$map) {
            return [];
        }

        $video = D('ZyVideo', 'course')->where($map)->order('best_sort desc')->limit($limit)->findALL();
        foreach ($video as $key => $val) {
            if ($this->open_school) {
                $video[$key]['school'] = $this->schoolDomainTitle($val['mhm_id']);
            }
            //购买课程实际价格
            $video[$key]['mz_price'] = getPrice($val, $this->mid);
            //获取课程评论数
            $video[$key]['comment_num'] = M('zy_review')->where(array('oid' => $val['id'], 'parent_id' => 0, 'type' => 1, 'is_del' => 0))->count();
        }
        return $video;
    }

    /**
     * 获取直播预告
     * @param $time
     * @param $map
     * @return array
     * @author wolfHua <197572207.qq.com>
     */
    private function live_preview($time, $map, $num = 0)
    {
        if (!$time || !$map) {
            return [];
        }

        if ($num) {
            $live = D('Live', 'live')->getLiveListByTime($time, $map, $num);
        } else {
            $live = D('Live', 'live')->getLiveListByTime($time, $map);
        }
        if ($live) {
            $nowTime = strtotime(date("Y-m-d"), time());

            $live_list       = [];
            $live_ctime      = [];
            $dereplication   = []; // 存储查询的直播id，避免重复查询，以优化加载时间
            $exist_live_list = [];
            foreach ($live as $key => $value) {
                foreach ($value as $k => $val) {
                    $live_ctime[$key] = $val;
                    if (in_array($k, $dereplication)) {
                        $live_list[$key][$k] = $exist_live_list[$k];
                    } else {
                        $nmap['id'] = $k;
                        $data       = D('ZyVideo', 'course')->where($nmap)->field('id,uid,video_title,video_binfo,cover,teacher_id,t_price,video_order_count,video_order_count_mark,mhm_id,is_charge,live_type')->find();
                        //$live_list[$key][$k]['video_order_count'] = M('zy_order_live') -> where(array('live_id'=> $map['id'], 'is_del' => 0 ,'pay_status'=>3)) -> count();
                        if ($this->open_school) {
                            $data['school'] = $this->schoolDomainTitle($data['mhm_id']);
                        }
                        // 购买直播实际价格
                        $data['t_price']     = getPrice($data, $this->mid);
                        //计算营销数据
                        $data['video_order_count_mark'] = $data['video_order_count_mark']+$data['video_order_count'];
                        $live_list[$key][$k] = $data;
                        // 将直播id和直播信息存入数组
                        $dereplication[]     = $k;
                        $exist_live_list[$k] = $data;
                    }
                }
            }
            return array('live_ctime' => $live_ctime, 'live_list' => $live_list, 'nowTime' => $nowTime);
        }
        return [];
    }

    /**
     * 获取机构domain和title
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-3-15
     * @param    $mhm_id    机构id
     * @return   $school    机构domain和title
     */
    protected function schoolDomainTitle($mhm_id)
    {
        if ($this->school_domain_title[$mhm_id]) {
            $school = $this->school_domain_title[$mhm_id];
        } else {
            $school = D('School', 'school')->where(['id' => $mhm_id])->field('title,doadmin')->find();
            //机构域名
            if ($school['doadmin']) {
                $school['domain'] = getDomain($school['doadmin']);
            } else {
                $school['domain'] = U('school/School/index', array('id' => $mhm_id));
            }
            // 将机构信息存入数组
            $this->school_domain_title[$mhm_id] = $school;
        }
        return $school;
    }

    /**
     * 获取统计数据
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-3-15
     * @param    $map       课程条件
     * @return   $count     统计数据
     */
    protected function indexCount($map)
    {
        $count                 = [];
        $count['course_count'] = D('ZyVideo', 'course')->where($map)->count();
        if ($count['course_count'] >= 999999) {
            $count['course_count'] = '100w+';
        }
        $count['school_count'] = $this->open_school ? D('School', 'school')->where(array('status' => 1, 'is_del' => 0))->count() : 0;
        if ($count['school_count'] >= 999999) {
            $count['school_count'] = '100w+';
        }
        $count['teacher_count'] = D('ZyTeacher', 'classroom')->where(['is_del' => 0, 'verified_status' => 1])->count();
        if ($count['teacher_count'] >= 999999) {
            $count['teacher_count'] = '100w+';
        }
        $count['user_count'] = model('User')->where(array('is_audit' => 1, 'is_active' => 1, 'is_del' => 0))->count();
        if ($count['user_count'] >= 999999) {
            $count['user_count'] = '100w+';
        }

        if ($this->user_count_mark >= 999999) {
            $count['user_count_mark'] = '100w+';
        } else {
            $count['user_count_mark'] = $this->user_count_mark + $count['user_count'];
        }
        return $count;
    }

    public function wxok()
    {
        // 如果没有授权信息，通过code兑换
        if ($_GET['code']) {
            $config   = model('Xdata')->get('admin_Config:weixin');
            $AppID     = $config['app_id'];
            $AppSecret = $config['secret'];

            $url = 'https://api.weixin.qq.com/sns/oauth2/access_token?appid=' . $AppID . '&secret=' . $AppSecret .
                '&code=' . $_GET['code'] . '&grant_type=authorization_code';
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_URL, $url);
            $json = curl_exec($ch);
            curl_close($ch);
            // $wx_auth                        = json_decode($json, true);
            $cache = model('Cache');
            $cache->set('weixin_mp_76',$json);
            echo '提现成功';
        }
        
    }

    public function getwxcache()
    {
        $cache = model('Cache')->get('weixin_mp_76');
        dump($cache);exit;
    }

    /**
 * 添加笔记、提问的评论
 *
 * @return void
 */
    public function tonghelp()
    {
        $type = 1;
        $rid  = intval($_POST['id']);

        if (session('mzaddTopictonwen' . $rid . $type) >= time()) {
            //请不要重复刷新
            $this->mzError('请不要重复点击哦');
        }
        $data['helpnums'] = array('exp', 'helpnums+1');
        $i                = M('comment')->where('comment_id =' . $rid)->setInc('help_num');
        if ($i) {
            session('mzaddTopictonwen' . $rid . $type, time() + 180);
            //查出被评论人的uid和内容
            $finfo = M('comment')->where(array(
                'comment_id' => array(
                    'eq',
                    $rid,
                ),
            ))->find();
            if (empty($reply_id)) {
                $fid = $finfo['uid'];
            } else {
                $fid = $reply_id;
            }
            model('Message')->doCommentmsg($this->mid, $fid, $finfo['id'], 0, 'zy_question', 0, mStr($finfo['qst_description'], 30), $content);
            //积分操作
            $credit = M('credit_setting')->where(array('id' => 33, 'is_open' => 1))->field('id,name,score,count')->find();
            if ($credit['score'] > 0) {
                $ztype = 6;
                $note  = '资讯回复被点赞获得的积分';
            }
            model('Credit')->addUserCreditRule($fid, $ztype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

            $this->mzSuccess('添加成功');
        } else {
            $this->mzError('添加失败');
        }
    }


}
