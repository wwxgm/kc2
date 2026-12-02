<?php
namespace App\course\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use Eduline\Response;

/**
 * Eduline 班级课后台管理
 */
class AdminClassesAction extends AdministratorAction
{
    protected $videoSection;
    protected $default_mhmId   = 0;
    protected $is_agent        = 0;

    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        $this->videoSection = M('zy_video_section');
        parent::_initialize();

        if (OPEN_SCHOOL) {
            $this->default_mhmId = D('School', 'school')->getDefaultSchol('id');
            $this->is_agent      = D('School', 'school')->isAgent($this->school_id);
        }
    }
    /**
     * 课程后台管理菜单
     * @return void
     */
    private function _initClassesListAdminMenu()
    {
        $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminClasses/index'));
        $this->pageTab[] = array('title' => '待审', 'tabHash' => 'unauditList', 'url' => U('course/AdminClasses/unauditList'));
        $this->pageTab[] = array('title' => '回收站', 'tabHash' => 'recycle', 'url' => U('course/AdminClasses/recycle'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addVideo', 'url' => U('course/AdminClasses/addVideo'));
        // $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('course/AdminClasses/export'));
    }

    /**
     * 课程后台的标题
     */
    private function _initClassesListAdminTitle()
    {
        $this->pageTitle['index'] = '已审';
        // $this->pageTitle['forwordUnauditList'] = '前台投稿待审课程列表';
        // $this->pageTitle['mount'] = '机构挂载课程';
        $this->pageTitle['unauditList'] = '待审';
        $this->pageTitle['recycle']     = '回收站';
        $this->pageTitle['addVideo']    = '添加';
        $this->pageTitle['export']      = '导出';
    }

    /**
     * 列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-14
     * @return   [type]                         [description]
     */
    public function index()
    {
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        if (OPEN_SCHOOL && !$this->school_id) {
            $this->pageButton[] = array('title' => '允许分销', 'onclick' => "admin.enableMount(0,'Classes')");
            $this->pageButton[] = array('title' => '禁止分销', 'onclick' => "admin.disableMount(0,'Classes')");
        }

        $this->searchKey     = array('id', 'video_title', 'uid', 'teacher_id', 'is_charge', 'is_best', 'is_best_like', array('listingtime', 'listingtime2'), array('uctime', 'uctime2'), 'quanzhong');

        if (OPEN_SCHOOL && $this->is_agent) {
            $this->pageKeyList = array('id', 'video_title', 'cover', 't_price', 'teacher_name', 'video_score',
                'video_order_count', 'video_order_count_mark', 'is_charge', 'activity', 'best', 'ctime', 'listingtime', 'uctime', 'DOACTION');
            $this->pageButton[] = array('title' => '取消代理', 'onclick' => "admin.cancelAgent('', {$this->is_agent}, 1)");
            $this->searchKey    = delValInArray($this->searchKey, 'uid');
        } else {
            $this->_initClassesListAdminMenu();
            $this->_initClassesListAdminTitle();

            $this->pageKeyList = array('id', 'video_title', 'cover', 'v_price', 't_price', 'user_title', 'teacher_name', 'video_collect_count', 'video_comment_count', 'video_question_count', 'video_note_count', 'video_score', 'video_order_count', 'video_order_count_mark', 'is_charge', 'activity', 'best', 'ctime', 'listingtime', 'uctime', 'DOACTION');
            if ($this->open_school && !$this->school_id) {
                array_splice($this->pageKeyList, 5, 0, ['mhm_title']);
                array_splice($this->searchKey, 5, 0, ['mhm_id']);
                $school              = D('School', 'school')->getAllSchol(['is_agent' => 0], 'id,title');
                $this->opt['mhm_id'] = $school ? [0 => '请选择'] + $school : [0 => '请选择'];
            }
            $this->pageButton[] = array('title' => '禁用', 'onclick' => "admin.delVideoAll('delVideoAll')");
        }
        $url = U('course/AdminClasses/index', array('tabHash' => 'index'));
        if(!$this->is_agent){
            $this->pageButton[] = array('title' => '销量排行', 'onclick' => "admin.courseSaleSort(1, '$url')");
            $this->pageButton[] = array('title' => '业绩排行', 'onclick' => "admin.courseSaleSort(2, '$url')");
        }
        $this->searchPostUrl = $url;

        $this->opt['is_best']      = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_charge']    = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_best_like'] = array('0' => '不限', '1' => '否', '2' => '是');

        $this->opt['quanzhong'] = array('best_sort asc' => '精选推荐', 'best_like_sort asc' => '喜欢推荐', 'cete_floor_sort asc' => '分类楼层推荐', 're_free_sort asc' => '天天特价推荐');

        if (OPEN_SCHOOL && $this->is_agent) {
            $listData = $this->_getAgentData($this->is_agent);
        } else {
            $listData = $this->_getData(20, 0, 1, 1);
        }
        $this->displayList($listData);
    }

    //未通过审核课程列表
    public function unauditList()
    {
        $this->_initClassesListAdminMenu();
        $this->_initClassesListAdminTitle();

        $this->pageKeyList = array('id', 'video_title', 'cover', 'v_price', 't_price', 'user_title', 'teacher_name',
            'video_collect_count', 'video_comment_count', 'video_question_count', 'video_note_count', 'video_score',
            'video_order_count', 'video_order_count_mark', 'is_charge', 'activity', 'best', 'ctime', 'listingtime', 'uctime', 'DOACTION');

        $is_action = OPEN_SCHOOL && !$this->school_id ? ['in', '3,6'] : ($this->school_id ? ['in', '2,3,5,6'] : ['in', '2,5']);
        $listData = $this->_getData(20, 0, $is_action);
        $this->displayList($listData);
    }

    //课程回收站(被隐藏的课程)
    public function recycle()
    {
        $this->_initClassesListAdminMenu();
        $this->_initClassesListAdminTitle();


        $this->pageButton[] = array("title" => "彻底删除", "onclick" => "admin.crossVideos('delVideos')");
        $this->pageKeyList  = array('id', 'video_title', 'user_title', 'activity', 'ctime', 'DOACTION');

        $listData = $this->_getData(20, 1, 1, 2);

        $this->displayList($listData);
    }

    //获取课程数据
    private function _getData($limit = 20, $is_del = 0, $is_activity = 1, $page = 1, $map)
    {
        $order     = 'id desc';
        $sale_sort = false;
        if (isset($_POST)) {
            $_POST['id']            && $map['id']          = intval($_POST['id']);
            $_POST['teacher_id']    && $map['teacher_id']  = intval($_POST['teacher_id']);
            $_POST['video_title']   && $map['video_title'] = array('like', '%' . t($_POST['video_title']) . '%');
            $_POST['uid']           && $map['uid']         = intval($_POST['uid']);

            $map_arr                                        = [1=>0, 2=>1];
            $_POST['is_best']       && $map['is_best']      = $map_arr[$_POST['is_best']];
            $_POST['is_charge']     && $map['is_charge']    = $map_arr[$_POST['is_charge']];
            $_POST['is_best_like']  && $map['is_best_like'] = $map_arr[$_POST['is_best_like']];

            if ($sort = $_POST['sale_sort']) {
                if($sort == 1){
                    $order = 'video_order_count DESC';
                }elseif($sort == 2){
                    $sale_sort = true;
                }
            }
            // if ($_POST['quanzhong']) {
            //     $order = '';
            //     foreach ($_POST['quanzhong'] as $val) {
            //         $order .= $val . ",";
            //     }
            //     $order = substr($order, 0, strlen($order) - 1);
            // }
            if (!empty($_POST['endTime'][0]) && !empty($_POST['endTime'][1])) {
                // 时间区间条件
                $map['endTime'] = array('BETWEEN', array(strtotime($_POST['endTime'][0]),
                    strtotime($_POST['endTime'][1])));
            } else if (!empty($_POST['uctime'][0])) {
                // 时间大于条件
                $map['uctime'] = array('GT', strtotime($_POST['uctime'][0]));
            } elseif (!empty($_POST['uctime'][1])) {
                // 时间小于条件
                $map['uctime'] = array('LT', strtotime($_POST['uctime'][1]));
            }

        }
        if ($is_del == 1) {
            $map['is_del'] = $is_del; //搜索非隐藏内容
        } else {
            $map['is_del'] = 0;
        }
        $map['type']                       = 6;
        $this->school_id && $map['mhm_id'] = $this->school_id;

        if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
            if (isset($is_activity)) {
                $map['is_activity'] = $is_activity;
            }
        } else if ($this->school_id) {
            //机构管理员
            if (isset($is_activity) && $is_activity != 3) {
                if (is_array($is_activity)) {
                    $is_activity    = implode(',', explode(',', $is_activity[1]));
                    $map['_string'] = $sale_sort ? " v.is_activity IN ($is_activity) OR (v.uid=$this->mid and v.is_activity=0) " : " is_activity IN ($is_activity) OR (uid=$this->mid and is_activity=0) ";
                } else {
                    $map['is_activity'] = $is_activity;
                }
            }
            if (!$map['_string'] && $map['is_del'] == 0) {
                unset($map['mhm_id']);
                $map['_string'] = $sale_sort ? " v.mhm_id = $this->school_id OR (v.give_mhm_ids like '%,$this->school_id,%')" : " mhm_id = $this->school_id OR (give_mhm_ids like '%,$this->school_id,%')";
            }
        } else {
            //单机构
            if (isset($is_activity)) {
                $map['is_activity'] = $is_activity;
            }
        }

        if ($page != 0) {
            $list = $this->_getDataPage($map, $order, $limit, $sale_sort);
        } else {
            $list = $this->_getDataExport($map, $order);
        }

        return $list;
    }

    // 获取代理机构课程数据
    private function _getAgentData($sid, $limit = 20)
    {
        $order = 'id desc';

        $map['id']          = ["IN", "SELECT vid FROM " . C('DB_PREFIX') . "zy_video_mount WHERE mhm_id={$sid} AND is_del=0"];
        $map['is_del']      = 0;
        $map['type']        = 6;
        $map['mhm_id']      = ['IN', '0,' . intval($this->default_mhmId)];
        $map['is_activity'] = 1;
        $map['listingtime'] = ['LT', time()];
        $map['uctime']      = ['GT', time()];

        if (isset($_POST)) {
            $_POST['id'] && $map['id']                   = intval($_POST['id']);
            $_POST['teacher_id'] && $map['teacher_id']   = intval($_POST['teacher_id']);
            $_POST['video_title'] && $map['video_title'] = array('like', '%' . t($_POST['video_title']) . '%');
            $_POST['uid'] && $map['uid']                 = intval($_POST['uid']);

            $arr                                     = [1 => 0, 2 => 1];
            $_POST['is_best'] && $map['is_best']     = $arr[$_POST['is_best']];
            $_POST['is_charge'] && $map['is_charge'] = $arr[$_POST['is_charge']];

            if (!empty($_POST['uctime'][0]) && !empty($_POST['uctime'][1])) {
                $map['uctime'] = array('BETWEEN', [strtotime($_POST['uctime'][0]), strtotime($_POST['uctime'][1])]);
            } elseif (!empty($_POST['uctime'][0])) {
                // 时间大于条件
                $map['uctime'] = array('GT', strtotime($_POST['uctime'][0]));
            } elseif (!empty($_POST['uctime'][1])) {
                // 时间小于条件
                $map['uctime'] = array('LT', strtotime($_POST['uctime'][1]));
            }

            if (!empty($_POST['listingtime'][0]) && !empty($_POST['listingtime'][1])) {
                $map['listingtime'] = array('BETWEEN', [strtotime($_POST['listingtime'][0]), strtotime($_POST['listingtime'][1])]);
            } elseif (!empty($_POST['listingtime'][0])) {
                // 时间大于条件
                $map['listingtime'] = array('GT', strtotime($_POST['listingtime'][0]));
            } elseif (!empty($_POST['listingtime'][1])) {
                // 时间小于条件
                $map['listingtime'] = array('LT', strtotime($_POST['listingtime'][1]));
            }
        }

        $list = D('ZyVideo', 'course')->where($map)->order($order)->findPage($limit);

        foreach ($list['data'] as &$v) {
            $v['video_title'] = getQuickLink(U('course/Classes/view', ['id' => $v['id'], 'is_look' => 1]), mStr($v['video_title'], 20), '未知课程');
            $v['user_title']  = getUserSpace($v['uid'], null, '_blank');
            $v['best']        = $v['is_best'] == '1' ? '<span style="color:green">是</span>' : '<span style="color:red">否</span>';
            //处理讲师信息
            $teacher_name      = M('zy_teacher')->where(array('id' => $v['teacher_id']))->getField('name');
            $v['teacher_name'] = getQuickLink(U('classroom/Teacher/view', ['id' => $v['teacher_id']]), $teacher_name, '未知讲师');

            $v['ctime']       = date("Y-m-d H:i:s", $v['ctime']);
            $v['cover']       = "<img src=" . getCover($v['cover']) . " width='60px' height='60px'>";
            $v['is_charge']   = ($v['is_charge'] == 1) ? "<p style='color: green;'>是</p>" : "<p style='color: red;'>否</p>";
            $v['DOACTION']    = '<a href="' . U('course/AdminCourseOrder/classesUser', array('id' => $v['id'], 'tabHash' => 'classesUser')) . '">学员 | </a> ';
            $v['DOACTION']   .= '<a href="javascript:;" onclick="admin.cancelAgent(' . $v['id'] . ', ' . $sid . ', 1)" >取消代理</a>';
            $v['listingtime'] = date("Y-m-d H:i:s", $v['listingtime']);
            $v['uctime']      = date("Y-m-d H:i:s", $v['uctime']);
        }
        unset($v);
        return $list;
    }

    private function _getDataPage($map, $order, $limit, $sale_sort = false)
    {
        if($sale_sort){
            $join = 'v LEFT JOIN '. C('DB_PREFIX'). 'zy_order_classes o ON o.classes_id=v.id';
            $map  = addMapPrefix($map,'v');
            $list = D('ZyVideo', 'course')->join($join)->field('v.*,sum(o.price) as sum')->where($map)->group('v.id')->order('sum DESC')->findPage($limit);
        }else{
            $list = D('ZyVideo', 'course')->where($map)->order($order)->findPage($limit);
        }
        foreach ($list['data'] as &$value) {
            $value['video_title'] = mStr($value['video_title'], 20);
            $value['video_title'] = getQuickLink(U('course/Classes/view', ['id' => $value['id'], 'is_look' => 1]), $value['video_title'], '未知课程');
            $value['user_title']  = getUserSpace($value['uid'], null, '_blank');
            $value['activity']    = $value['is_activity'] == '1' ? '<span style="color:green">已审核</span>' : '<span style="color:red">未审核</span>';
            $value['best']        = $value['is_best'] == '1' ? '<span style="color:green">是</span>' : '<span style="color:red">否</span>';
            //处理讲师信息
            $teacher_name          = M('zy_teacher')->where(array('id' => $value['teacher_id']))->getField('name');
            $tuid                  = M('zy_teacher')->where(array('id' => $value['teacher_id']))->getField('uid');
            $value['teacher_name'] = getQuickLink(U('classroom/Teacher/view', ['id' => $value['teacher_id']]), $teacher_name, '未知讲师');

            
            $value['cover'] = "<img src=" . getCover($value['cover']) . " width='60px' height='60px'>";
            if ($value['is_charge'] == 0) {
                $value['is_charge'] = "<p style='color: red;'>否</p>";
            } else if ($value['is_charge'] == 1) {
                $value['is_charge'] = "<p style='color: green;'>是</p>";
            }

            // if ($value['is_activity'] == 1 && $this->school_id && $this->school_id != $value['mhm_id'] && in_array($this->school_id, explode(',', trim($value['give_mhm_ids'], ',')))) {
            //     $value['uctime'] = date("Y-m-d H:i:s", $value['uctime']);
            //     $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/addCourseOrder', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">添加</a>';
            // } else
            if ($value['is_activity'] == 1) {
                $value['DOACTION'] = '<a href=" ' . U('course/AdminClasses/subject', array('tabHash' => 'subject', 'vid' => $value['id'])) . ' ">科目管理</a> | ';
                $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/classesUser', array('id' => $value['id'], 'tabHash' => 'classesUser')) . '">学员 | </a> ';
                // $value['DOACTION'] .= '<a href=" ' . U('course/AdminClasses/learn', array('uid' => $value['uid'], 'id' => $value['id'])) . ' ">学习记录</a> | ';
                //获取章节
                //$video_section_data = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $value['id']);
                //$s_id               = reset(reset($video_section_data)['child'])['id'] ?: 0;
                // $s_id = D('zy_video_section')->where(['vid' => $value['id'], 'pid' => ['gt', 0]])->order('sort asc')->getField('zy_video_section_id');
                // $value['DOACTION'] .= '<a target="_blank" href=" ' . U('course/Video/watch', array('id' => $value['id'], 's_id' => $s_id)) . ' ">查看</a> | ';
                // $value['DOACTION'] .= '<a href="' . U('course/AdminClasses/askVideo', array('tabHash' => 'askVideo', 'id' => $value['id'])) . '">提问</a> | ';
                // $value['DOACTION'] .= '<a href="' . U('course/AdminClasses/noteVideo', array('tabHash' => 'noteVideo', 'id' => $value['id'])) . '">笔记</a> | ';
                // $value['DOACTION'] .= '<a href="' . U('course/AdminClasses/reviewVideo', array('tabHash' => 'reviewVideo', 'id' => $value['id'])) . '">评价</a> | ';
                $value['DOACTION'] .= '<a href="' . U('course/AdminClasses/addVideo', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">编辑</a> | ';
                // if (!$this->school_id) {
                // $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/addCourseOrder', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">添加</a> | ';
                // }

                if (OPEN_SCHOOL && !$this->school_id) {
                    // 启动关闭分销
                    if ($value['is_mount']) {
                        $value['DOACTION'] .= '<a href="javascript:admin.disableMount(' . $value['id'] . ',\'Classes\')">禁止分销</a> | ';
                    } else {
                        $value['DOACTION'] .= '<a href="javascript:admin.enableMount(' . $value['id'] . ',\'Classes\')">允许分销</a> | ';
                    }
                }

                $videotitle = t($value['video_title']);
                if ($value['is_del'] == 1) {
                    $value['DOACTION'] .= '<a onclick="admin.openObject(' . $value['id'] . ',\'Classes\',' . $value['is_del'] . ',' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ');" href="javascript:void(0)">启用</a> | ';
                } else if ($value['is_del'] == 0) {
                    $value['DOACTION'] .= '<a onclick="admin.closeObject(' . $value['id'] . ',\'Classes\',' . $value['is_del'] . ',' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ');" href="javascript:void(0)">禁用</a> |';
                }

                if ($value['listingtime'] > time() || $value['uctime'] < time()) {
                    $value['DOACTION'] .= '<a onclick="admin.putawayObject(' . $value['id'] . ',\'up\',' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ',1);" href="javascript:void(0)">立即上架</a>';
                } else {
                    $value['DOACTION'] .= '<a onclick="admin.putawayObject(' . $value['id'] . ',\'down\',' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ',2);" href="javascript:void(0)">立即下架</a>';
                }

                
            } else {
                if (OPEN_SCHOOL && !$this->school_id) {
                    //管理员&运营人员
                    $videotitle        = t($value['video_title']);
                    $value['DOACTION'] = '<a href=" ' . U('course/AdminClasses/unauditLesson', array('vid' => $value['id'], 'tabHash' => 'unauditLesson')) . ' ">课时审核</a> ';
                } else if ($this->school_id) {
                    //机构管理员
                    if ($value['is_activity'] == 2 || $value['is_activity'] == 5) {
                        //获取章节
                        $secmap['vid']         = $value['id'];
                        $secmap['pid']         = array('neq', 0);
                        $secmap['is_activity'] = array('neq', 0);
                        $video_section         = $this->videoSection->where($secmap)->count();
                        if ($value['is_school'] == 0) {
                            $value['activity'] = '<span style="color:blue">机构审核中</span>';
                        }
                        if ($video_section > 0 && $value['uid'] != $this->mid) {
                            $value['DOACTION'] = '<a href=" ' . U('course/AdminClasses/unauditLesson', array('vid' => $value['id'], 'tabHash' => 'unauditLesson')) . ' ">课时审核</a> ';
                        } else {
                            $value['DOACTION'] = '<a href=" ' . U('course/AdminClasses/subject', array('tabHash' => 'subject','vid' => $value['id'])) . ' ">科目管理</a> ';
                            if ($video_section > 0 && $value['uid'] == $this->mid) {
                                $active_activity = $value['is_activity'] == 5 ? 1 : 0;
                                $value['DOACTION'] .= ' | <a href="javascript:void();" onclick="admin.activeVideo(' . $value['id'] . ',\'AdminClasses\',true,' . $active_activity . ')">提交平台审核</a> ';
                            }
                        }
                    } else if ($value['is_activity'] == 3 || $value['is_activity'] == 6) {
                        $value['activity'] = '<span style="color:green">平台审核中</span>';
                        $value['DOACTION'] .= '<span style="color:grey">等待平台审核</span>';
                    } else if ($value['is_activity'] == 0) {
                        $value['activity'] = '<span style="color:red">未通过审核</span>';
                        $value['DOACTION'] .= '<a href="' . U('course/AdminClasses/addVideo', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">编辑</a> |';
                        $value['DOACTION'] .= '<a href=" ' . U('course/AdminClasses/subject', array('tabHash' => 'subject','vid' => $value['id'])) . ' ">科目管理</a>';
                        //判断是否有课时待审核
                        $secmap['vid']         = $value['id'];
                        $secmap['pid']         = array('neq', 0);
                        $secmap['is_activity'] = array('gt', 1);
                        $video_section         = $this->videoSection->where($secmap)->count();
                        if ($video_section > 0) {
                            $value['DOACTION'] .= ' | <a href="javascript:void();" onclick="admin.activeVideo(' . $value['id'] . ',\'AdminClasses\',true,0)">提交平台审核</a>';
                        }
                    }
                } else {
                    //单机构
                    $value['DOACTION'] = '<a href=" ' . U('course/AdminClasses/unauditLesson', array('vid' => $value['id'], 'tabHash' => 'unauditLesson')) . ' ">课时审核</a> ';
                }

            }

            $value['ctime'] = date("Y-m-d H:i:s", $value['ctime']);
            $value['listingtime'] = date("Y-m-d H:i:s", $value['listingtime']);
            $value['uctime']      = date("Y-m-d H:i:s", $value['uctime']);

            // $value['DOACTION'] .=    '<a onclick="admin.closeObject('.$value['id'].',\'Video\','.$value['is_del'].');" href="javascript:void(0)"> 删除</a> ';
            //$value['DOACTION'] .=  ' | <a href="'.U('course/Video/view',array('id'=>$value['id'],'is_look'=>1)).'" target="_blank">查看课程</a> ';

        }
        unset($value);
        return $list;
    }

    //编辑、添加课程
    public function addVideo()
    {
        $this->_initClassesListAdminMenu();
        $this->_initClassesListAdminTitle();
        $mhm_id = $this->school_id ?: (int) D('School', 'school')->where(array('status' => 1, 'is_del' => 0))->getField('id');
        if (t($_GET['id'])) {
            $data                 = D('ZyVideo', 'course')->getVideoById(intval($_GET['id']));
            $data['give_mhm_ids'] = explode(',', trim($data['give_mhm_ids'], ',')); //添加机构数据处理
            $this->assign($data);
            $this->assign('data', $data);
            //查询讲师列表
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $mhm_id = $data['mhm_id'];
            }
        } else {
            $this->assign("listingtime", time());
            $this->assign("uctime", time() + 604800);
            $this->assign("video_intro", "");
            $this->assign("is_mount", 1);
        }

        //获取会员等级
        $vip_levels = M('user_vip')->where('is_del=0')->order('sort desc')->getField('id,title');
        $this->assign('vip_levels', $vip_levels);

        if ($this->open_school) {
            $school = D('School', 'school')->where(array('status' => 1, 'is_del' => 0, 'is_agent' => 0))->field('id,title')->findALL();
            $this->assign('school', $school);
        }
        !OPEN_SCHOOL && $mhm_id = null;
        //查询讲师列表
        $trlist = $this->teacherList($mhm_id);
        $this->assign('trlist', $trlist);
        $this->assign('mhm_id', $mhm_id);
        $this->display();
    }

    //添加课程操作
    public function doAddVideo()
    {
        $post = $_POST;
        if (empty($post['video_title'])) {
            $this->response(['status' => '0', 'info' => "请输入课程标题"]);
        }

        if (empty($post['video_levelhidden'])) {
            $this->response(['status' => '0', 'info' => "请选择课程分类"]);
        }

        if (empty($post['cover_ids'])) {
            $this->response(['status' => '0', 'info' => "请上传课程封面"]);
        }

        if (empty($post['video_intro'])) {
            $this->response(['status' => '0', 'info' => "请输入课程简介"]);
        }

        if (empty($post['teacher_id'])) {
            $this->response(['status' => '0', 'info' => "请选择讲师"]);
        }

        if (empty($post['listingtime'])) {
            $this->response(['status' => '0', 'info' => "请选择上架时间"]);
        }

        if (empty($post['uctime'])) {
            $this->response(['status' => '0', 'info' => "请选择下架时间"]);
        }

        $data['listingtime'] = $post['listingtime'] ? strtotime($post['listingtime']) : 0; //上架时间
        $data['uctime']      = $post['uctime'] ? strtotime($post['uctime']) : 0; //下架时间
        if ($data['uctime'] < $data['listingtime']) {
            $this->response(['status' => '0', 'info' => '下架时间不能小于上架时间']);
        }

        if (intval($post['video_order_count_mark']) > intval($post['view_nums_mark']) && !$this->school_id) {
            $this->response(['status' => '0', 'info' => '学习人数不能大于浏览人数']);
        }

        if (isset($post['is_tlimit'])) {
            if ($post['limit_discount'] > 1 || $post['limit_discount'] < 0) {
                $this->response(['status' => '0', 'info' => '请输入0-1的数字']);
            }
            if (empty($post['starttime'])) {
                $this->response(['status' => '0', 'info' => "请选择打折开始时间"]);
            }

            if (empty($post['endtime'])) {
                $this->response(['status' => '0', 'info' => "请选择打折结束时间"]);
            }

            $data['starttime'] = $post['starttime'] ? strtotime($post['starttime']) : 0; //上架时间
            $data['endtime']   = $post['endtime'] ? strtotime($post['endtime']) : 0; //下架时间
            if ($data['endtime'] < $data['starttime']) {
                $this->response(['status' => '0', 'info' => '打折结束时间不能小于打折开始时间']);
            }
        }
        $myAdminLevelhidden       = getCsvInt(t($post['video_levelhidden']), 0, true, true, ','); //处理分类全路径
        $fullcategorypath         = explode(',', $post['video_levelhidden']);
        $category                 = array_pop($fullcategorypath);
        $category                 = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况
        $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
        $data['video_category']   = $category == '0' ? array_pop($fullcategorypath) : $category;
        if (OPEN_SCHOOL && !$this->school_id) {
//管理员&运营人员
            $data['is_activity'] = 1;
        } else if ($this->school_id) {
//机构管理员
            if ($post['id']) {
                $data['is_activity'] = 1;
            } else {
                $data['is_activity'] = 2;
            }
        } else {
//单机构
            $data['is_activity'] = 1;
        }
        $data['video_title']    = h($post['video_title']); //课程名称
        $data['video_binfo']    = t($post['video_binfo']); //课程介绍
        $data['video_intro']    = $post['video_intro']; //课程介绍
        $data['exam_id']        = h($post['exam_id']); //相关考试id
        $data['v_price']        = $post['v_price']; //市场价格
        $data['t_price']        = $post['t_price']; //销售价格
        $data['vip_level']      = $post['vip_levels']; //vip等级
        $data['is_tlimit']      = isset($post['is_tlimit']) ? intval($post['is_tlimit']) : 0; //限时打折
        $data['starttime']      = $post['starttime'] ? strtotime($post['starttime']) : 0; //限时开始时间
        $data['endtime']        = $post['endtime'] ? strtotime($post['endtime']) : 0; //限时结束时间
        $data['limit_discount'] = isset($post['is_tlimit']) && ($post['limit_discount'] <= 1 && $post['limit_discount'] >= 0) ? $post['limit_discount'] : 1; //限时折扣

        $data['mhm_id'] = OPEN_SCHOOL ? ($this->school_id ? $this->school_id : intval($_POST['mhm_id'])) : 0;

        $data['teacher_id'] = intval($_POST['teacher_id']); //获取讲师
        $data['cover']      = intval($post['cover_ids']); //封面
        $data['term']       = intval($post['term']); //有效期
        // $data['videofile_ids'] = trim($post['attach_ids'], '|'); //课件id
        $data['videofile_ids']          = isset($post['attach']) ? implode(',',$post['attach']) : 0; //课件id
        $data['is_best']                = isset($post['is_best']) ? intval($post['best_recommend']) : 0; //编辑精选
        $data['best_sort']              = intval($post['best_sort']);
        $data['is_best_like']           = intval($post['is_best_like']);
        $data['best_like_sort']         = intval($post['best_like_sort']);
        $data['video_order_count_mark'] = intval($post['video_order_count_mark']);
        $data['view_nums_mark']         = intval($post['view_nums_mark']);
        $data['is_mount']               = intval($post['is_mount']);
        // $data['t_price']                = $data['v_price'] * $data['limit_discount'];
        $data['type'] = 6; //类型为班级课
        $video_tag    = t($post['video_tag']); //课程标签
        if ($data['vip_level']) {
            $data['vip_pattern'] = $post['vip_pattern']; //vip使用模式
        }
        $data['is_best']      = intval($post['is_best']); //精选
        $data['is_charge']    = intval($post['is_charge']); //免费
        $data['is_order']     = intval($post['is_order']); //顺序学习
        $data['show_place']   = OPEN_SCHOOL ? intval($_POST['show_place']) : 0; //显示位置
        $give_mhm_ids         = OPEN_SCHOOL ? $post['give_mhm_ids'] : 0; //添加机构
        $data['give_mhm_ids'] = $give_mhm_ids != 0 ? ',' . implode(',', $give_mhm_ids) . ',' : 0;
        
        $data['keyws']=t($_POST['keys']);
        $data['description']=t($_POST['description']);
        
        if ($post['id']) {
            $data['utime'] = time();
            $result        = M('zy_video')->where('id = ' . $post['id'])->data($data)->save();
        } else {
            $data['ctime'] = time();
            $data['utime'] = time();
            $data['uid']   = $this->mid;
            $result        = M('zy_video')->data($data)->add();
        }

        if ($result) {
            unset($data);
            if ($post['id']) {
                $this->response(['status' => '1', 'info' => '编辑成功']);
            } else {
                $this->response(['status' => '1', 'info' => '添加成功']);
            }
        } else {
            $this->response(['status' => '0', 'info' => '操作失败，请检查数据是否完整']);
        }
    }

    /**
     * 启用课程
     */
    public function openClasses()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['id']      = $id;
        $data['is_del'] = 0;
        $video          = M('zy_video');
        $result         = $video->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, '启用失败', 0);
            return;
        }

        $this->ajaxReturn(null, '启用成功', 1);
    }

    /**
     * 禁用课程
     */
    public function closeClasses()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['id']      = $id;
        $data['is_del'] = 1;
        $video          = M('zy_video');
        $result         = $video->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, '禁用失败', 0);
            return;
        }

        $this->ajaxReturn(null, '禁用成功', 1);
    }

    /**
     * 讲师列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-14
     * @param    int                         $mhm_id 机构ID
     * @return   array
     */
    private function teacherList($mhm_id)
    {
        $map = array(
            'is_del'          => 0,
            'verified_status' => 1,
        );
        if ($mhm_id) {
            $map['mhm_id'] = $mhm_id;
        }

        return D('ZyTeacher', 'classroom')->where($map)->order('name')->select();
    }

    public function findSchoolTeacher()
    {
        $mhm_id = OPEN_SCHOOL ? ($this->school_id ? $this->school_id : intval($_POST['mhm_id'])) : 0;

        $map = array(
            'is_del'          => 0,
            'mhm_id'          => $mhm_id,
            'verified_status' => 1,
        );
        $teacherlist = D('ZyTeacher', 'classroom')->where($map)->select();

        $this->assign('trlist', $teacherlist);
        $this->assign('teacher_id', $_POST['teacher_id']);
        $this->assign('mhm_id', $mhm_id);
        $trlist_data = $this->fetch('school_teacher');
        $this->mzSuccess($trlist_data);
    }

    /**
     * 班级课-科目管理
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-14
     */
    public function subject()
    {
        $vid                = intval($_GET['vid']);
        $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminClasses/index'));
        $this->pageTab[] = array('title' => '待审', 'tabHash' => 'unauditList', 'url' => U('course/AdminClasses/unauditList'));
        $this->pageTab[]    = ['title' => '科目管理', 'tabHash' => 'subject', 'url' => U('course/AdminClasses/subject', array('vid' => $vid))];
        $this->pageTab[]    = ['title' => '添加科目', 'tabHash' => 'addSubject', 'url' => U('course/AdminClasses/addSubject', array('vid' => $vid))];
        $this->pageButton[] = array('title' => '添加科目', 'onclick' => "javascript:window.location.href='" . U('course/AdminClasses/addSubject', array('tabHash' => 'addSubject', 'vid' => $vid)) . "'");

        $list              = $this->videoSection->where(['pid' => 0, 'cid' => 0, 'vid' => $vid])->order('sort ASC')->findPage();
        $this->pageKeyList = ['zy_video_section_id', 'title', 'course_hour_price', 'sort', 'DOACTION'];
        if ($list['data']) {
            foreach ($list['data'] as &$val) {
                $val['DOACTION'] = ' <a href="' . U('course/AdminClasses/lesson', array('vid' => $vid, 'section_id' => $val['zy_video_section_id'], 'tabHash' => 'lesson')) . '">课时管理</a> |';
                $val['DOACTION'] .= ' |<a href="' . U('course/AdminClasses/editSubject', array('vid' => $vid, 'section_id' => $val['zy_video_section_id'], 'tabHash' => 'editSubject')) . '">编辑</a> |';
                $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.deleteSubject(' . $val['vid'] . ',' . $val['zy_video_section_id'] . ')">删除</a>';
            }

            unset($val);
        }
        $this->displayList($list);
    }

    /**
     * 添加科目
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-14
     */
    public function addSubject()
    {
        $vid                    = intval($_GET['vid']);
        $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminClasses/index'));
        $this->pageTab[] = array('title' => '待审', 'tabHash' => 'unauditList', 'url' => U('course/AdminClasses/unauditList'));
        $this->pageTab[]        = ['title' => '科目管理', 'tabHash' => 'subject', 'url' => U('course/AdminClasses/subject', array('vid' => $vid))];
        $this->pageTab[]        = ['title' => '添加科目', 'tabHash' => 'addSubject', 'url' => U('course/AdminClasses/addSubject', array('vid' => $vid))];
        $this->pageKeyList      = ['title', 'course_hour_price', 'allow_buy', 'sort'];
        $this->opt['allow_buy'] = [0 => '否', 1 => '是'];
        $this->savePostUrl      = U('course/AdminClasses/saveSubject', ['vid' => $vid]);
        $this->displayConfig(['allow_buy' => 1]);
    }

    /**
     * 编辑科目
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-14
     */
    public function editSubject()
    {
        $vid                    = intval($_GET['vid']);
        $section_id             = intval($_GET['section_id']);
        $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminClasses/index'));
        $this->pageTab[] = array('title' => '待审', 'tabHash' => 'unauditList', 'url' => U('course/AdminClasses/unauditList'));
        $this->pageTab[]        = ['title' => '科目管理', 'tabHash' => 'subject', 'url' => U('course/AdminClasses/subject', array('vid' => $vid))];
        $this->pageTab[]        = ['title' => '添加科目', 'tabHash' => 'addSubject', 'url' => U('course/AdminClasses/addSubject', array('vid' => $vid))];
        $this->pageTab[]        = ['title' => '编辑科目', 'tabHash' => 'editSubject', 'url' => U('course/AdminClasses/editSubject', array('vid' => $vid, 'section_id' => $section_id))];
        $this->pageKeyList      = ['zy_video_section_id', 'title', 'course_hour_price', 'allow_buy', 'sort'];
        $this->opt['allow_buy'] = [0 => '否', 1 => '是'];
        $data                   = $this->videoSection->where(['zy_video_section_id' => $section_id, 'vid' => $vid])->find();
        $this->savePostUrl      = U('course/AdminClasses/saveSubject', ['vid' => $vid]);
        $this->displayConfig($data);
    }

    /**
     * 保存科目
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-14
     * @return   [type]                         [description]
     */
    public function saveSubject()
    {
        $vid  = intval($_GET['vid']);
        $data = $_POST;
        $save = [
            'title'             => t($data['title']),
            'pid'               => 0,
            'vid'               => $vid,
            'cid'               => 0,
            'eid'               => 0,
            'qid'               => 0,
            'sort'              => intval($data['sort']),
            'course_hour_price' => t($data['course_hour_price']),
            'is_activity'       => 1,
            'allow_buy'         => intval($data['allow_buy']),
        ];

        if (isset($data['zy_video_section_id'])) {
            // 编辑科目
            $res = $this->videoSection->where(['zy_video_section_id' => $data['zy_video_section_id']])->save($save);
        } else {
            // 添加科目
            $res = $this->videoSection->add($save);
        }

        if ($res) {
            $this->success('保存成功');
        } else {
            $this->error('保存失败,请重试');
        }
    }

    /**
     * 删除科目
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-14
     * @return   [type]                         [description]
     */
    public function deleteSubject()
    {
        $zy_video_section_id = intval($_POST['zy_video_section_id']);
        $vid                 = intval($_POST['vid']);

        $res = $this->videoSection->where(['vid' => $vid, 'zy_video_section_id' => $zy_video_section_id])->delete();
        if ($res) {
            // 查找所有章节
            $ids = $this->videoSection->where(['vid' => $vid, 'pid' => $zy_video_section_id])->field('zy_video_section_id')->select();
            if ($ids) {
                $ids = getSubByKey($ids, 'zy_video_section_id');
                // 同时删除章节和课时
                $ret = $this->videoSection->where(['pid' => ['in', $ids], '_logic' => 'or', 'zy_video_section_id' => ['in', $ids]])->delete();
            }

            $this->response(['status' => 1, 'data' => '删除成功']);
        }

        $this->response(['status' => 0, 'data' => '删除失败，请稍后再试']);
    }

    /**
     * 课时管理
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-15
     */
    public function lesson()
    {
        $_REQUEST['tabHash']       = 'lesson';
        $vid                       = intval($_GET['vid']);
        $section_id                = intval($_GET['section_id']);
        $v_title                   = M('zy_video')->where('id=' . $vid)->getField('video_title');
        $this->pageTitle['lesson'] = $v_title . '-课时管理';
        $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminClasses/index'));
        $this->pageTab[] = array('title' => '待审', 'tabHash' => 'unauditList', 'url' => U('course/AdminClasses/unauditList'));
        $this->pageTab[]           = ['title' => '科目管理', 'tabHash' => 'subject', 'url' => U('course/AdminClasses/subject', array('vid' => $vid))];
        $this->pageTab[]           = ['title' => '课时管理', 'tabHash' => 'lesson', 'url' => U('course/AdminClasses/lesson', array('vid' => $vid, 'section_id' => $section_id))];
        $treeData                  = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList($section_id, $vid);

        $this->assign('tree', $treeData);
        $this->assign('stable', 'zy_video_section');
        $this->assign('level', 2);
        $this->assign('vid', $vid);
        $this->display();
    }

    /**
     * 添加章节页面
     * @return void
     */
    public function addLesson()
    {
        $id     = intval($_GET['id']);
        $stable = t($_GET['stable']);
        $vid    = intval($_GET['vid']);

        //考试搜索条件-板块
        $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
        $course_hour  = [['exams_module_id' => -1, 'title' => '课时考试', 'pid' => 0]]; //,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
        $exams_module = array_merge($course_hour, $exams_module);

        //判断课程播放类型
        $is_order = D('ZyVideo')->where('id=' . $vid)->getField('is_order');
        $this->assign('is_order', $is_order);

        $this->assign('stable', $stable);
        $this->assign('id', $id);
        $this->assign('vid', $vid);

        $this->assign('oper', 'add');
        $this->assign('isTop',$_GET['isTop']);
        $this->assign('lev', intval($_GET['lev']));
        //$this->assign('list' , $this->getVideoList());
        $this->assign('exams_module', $exams_module);

        $this->display();
    }

    /**
     * 添加章节操作
     * @return json 返回相关的JSON信息
     */
    public function doAddLesson()
    {
        $pid                 = intval($_POST['pid']);
        $title               = t($_POST['title']);
        $stable              = t($_POST['stable']);
        $free                = t($_POST['free']);
        $course_hour_price   = t($_POST['course_hour_price']);
        $course_content_type = intval($_POST['course_content_type']);
        $percentum           = intval($_POST['percentum']);
        $pass_line           = intval($_POST['pass_line']);
        //附件
        $file_ids = intval($_POST['attach']) ?: 0;

        if (intval($_POST['vid'])) {
            $data['vid'] = $_POST['vid'];
        }

        if ($course_content_type == 1) {
            $data['cid'] = $_POST['cid'];
            $data['eid'] = 0;
        } else {
            $data['eid'] = $_POST['eid'];
            $data['cid'] = 0;
        }

        $data['is_free']           = $free;
        $data['content_type']      = $course_content_type;
        $data['course_hour_price'] = $course_hour_price;
        $data['percentum']         = $percentum;
        $data['pass_line']         = $pass_line;
        $data['file_ids']          = $file_ids;
        if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
            $data['is_activity'] = 1;
        } else if ($this->school_id) {
            //机构管理员
            if ($course_content_type == 1) {
                $data['is_activity'] = 3;
            }
        } else {
            //单机构
            $data['is_activity'] = 1;
        }

        if (t($_POST['oper']) == 'add') {
            $result = D('VideoSection', 'course')->setTable($stable)->addTreeCategory($pid, $title, $data);
        } else {
            $result = D('VideoSection', 'course')->setTable($stable)->upTreeCategory($pid, $title, $data);
        }
        $res = array();

        if ($result !== false) {
            $res['status'] = 1;
            if ($this->school_id && $course_content_type == 1) {
                if ($pid > 0) {
                    $activity = D('ZyVideo')->where('id=' . $_POST['vid'])->getField('is_activity');
                    if ($activity == 1) {
                        $video_data['is_activity'] = 5;
                    } else {
                        $video_data['is_activity'] = 2;
                    }
                    $video_data['uid'] = $this->mid;
                    D('ZyVideo')->where('id=' . $_POST['vid'])->data($video_data)->save();
                }
            }
            if (t($_POST['oper']) == 'add') {
                $res['data'] = '添加章节成功';
            } else {
                $res['data'] = '修改章节成功';
            }
        } else {
            $res['status'] = 0;
            if (t($_POST['oper']) == 'add') {
                $res['data'] = '添加章节失败';
            } else {
                $res['data'] = '修改章节失败';
            }
        }
        $this->response($res);
    }

    /**
     * 编辑章节页面
     * @return void
     */
    public function upLesson()
    {
        $id     = intval($_GET['id']);
        $stable = t($_GET['stable']);

        // 获取该课时信息
        $video_section_info  = M('zy_video_section')->where(['zy_video_section_id' => $id])->find();

        //考试搜索条件-板块
        $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
        $course_hour  = [['exams_module_id' => -1, 'title' => '课时考试', 'pid' => 0]]; //,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
        $exams_module = array_merge($course_hour, $exams_module);

        //判断课程播放类型
        $is_order = D('ZyVideo')->where('id=' . $video_section_info['vid'])->getField('is_order');
        $this->assign('is_order', $is_order);

        $this->assign('id', $id);
        $this->assign('stable', $stable);
        $this->assign('oper', 'up');
        $this->assign('exams_module', $exams_module);
        $this->assign($video_section_info);
        //$this->assign('list' , $this->getVideoList());
        if($video_section_info['pid'] &&  M('zy_video_section')->where(['zy_video_section_id' => $video_section_info['pid']])->getField('pid') == 0){
            $this->assign('isTop',1);
        }

        $this->display('addLesson');
    }

    /**
     * 审核课程
     */
    public function crossVideo()
    {

        if (!$_POST['id']) {
            $this->response(['status' => 0, 'info' => '错误的参数']);
        }

        $map['id'] = intval($_POST['id']);

        if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
            $data['is_activity'] = $_POST['cross'] == 'true' ? 1 : 0; //0为未通过状态
            $video               = M('zy_video')->where($map)->getField('is_school');
            if ($data['is_activity'] == 0 && $video == 1) {
                $data['is_activity'] = 4;
            }
            $video = M('zy_video')->where($map)->getField('is_activity');
            if ($video == 7) {
                $data['is_activity'] = 1;
            }
        } else if ($this->school_id) {
            //机构管理员
            if ($_POST['activity'] == 0) {
                $data['is_activity'] = $_POST['cross'] == 'true' ? 3 : 0; //0为未通过状态
            } else {
                $data['is_activity'] = $_POST['cross'] == 'true' ? 6 : 1; //6为平台审核状态
            }
        } else {
            //单机构
            $data['is_activity'] = $_POST['cross'] == 'true' ? 1 : 0; //0为未通过状态
        }

        $data['utime'] = time();
        $res           = M('zy_video')->where($map)->data($data)->save();

        if ($res) {
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                if ($data['is_activity'] == 0) {
                    $message['title'] = "课程审核被驳回";
                    $message['body']  = "您好，您上传的课程 {$video_info['video_title']} 已被平台驳回，请修改信息后重新提交审核。";
                } else if ($data['is_activity'] == 1) {
                    $message['title'] = "课程审核通过";
                    $message['body']  = "您好，您上传的课程 {$video_info['video_title']} 已审核通过。";
                }
                if ($_POST['cross'] == 'true') {
                    $sec_data['is_activity'] = 1;
                } else {
                    $sec_data['is_activity'] = 2;
                }
                M('zy_video_section')->where(array('vid' => $map['id'], 'is_activity' => 0))->data($sec_data)->save();
                $message['uid']   = $video_info['uid'];
                $message['ctime'] = time();
                model('Notify')->sendMessage($message);

                $credit = M('credit_setting')->where(array('id' => 38, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] > 0) {
                    $ctype = 6;
                    $note  = '上传课程获得的积分';
                }
                model('Credit')->addUserCreditRule($video_info['uid'], $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            } else if ($this->school_id) {
                //机构管理员
                if ($data['is_activity'] == 0) {
                    $uid                = M('zy_video')->where($map)->getField('uid');
                    $message['title']   = "课程审核被驳回";
                    $message['content'] = "你好，你上传的课程已被机构驳回，请修改信息后重新提交审核。";
                    $message['to']      = $uid;
                    model('Message')->postMessage($message, $this->mid);
                }
                if ($data['is_activity'] == 1) {
                    M('zy_video_section')->where(array('vid' => $map['id'], 'pid' => ['neq', 0], 'is_activity' => 0))->data(array('is_activity' => 2))->save();
                } elseif ($data['is_activity'] == 3 || $data['is_activity'] == 6) {
                    M('zy_video_section')->where(array('vid' => $map['id'], 'pid' => ['neq', 0], 'is_activity' => 2))->data(array('is_activity' => 3))->save();
                }
            } else {
                //单机构
            }
            $this->response(['status' => 1, 'info' => '操作成功']);
        } else {
            $this->response(['status' => 0, 'info' => '操作失败']);
        }

    }

    //待审核课时列表
    public function unauditLesson()
    {
        $vid = intval($_GET['vid']);
        $this->_initClassesListAdminMenu();
        $this->_initClassesListAdminTitle();
        $_REQUEST['tabHash']              = 'unauditLesson';
        $v_title                          = D('ZyVideo', 'course')->getVideoTitleById($vid);
        $this->pageTitle['unauditLesson'] = $v_title . '-课时审核';

        $id                  = intval($_POST['zy_video_section_id']);
        $title               = t($_POST['title']);
        // $pid                 = intval($_POST['pid']);
        $this->pageKeyList   = array('id', 'title', 'ptitle', 'video_title', 'DOACTION');
        $this->pageButton[]  = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->searchKey     = array('zy_video_section_id', 'title');
        $this->pageButton[]  = array("title" => "通过", "onclick" => "admin.crossVideoSection('','$vid',1)");
        $this->pageButton[]  = array("title" => "驳回", "onclick" => "admin.crossVideoSection('','$vid',1,1)");
        $this->searchPostUrl = U('course/AdminVideo/unauditLesson', array('vid' => $vid, 'tabHash' => 'unauditLesson'));
        //$this->pageButton[]  = array('title' => '查看课程', 'onclick' => "window.open('" . U('course/Video/view', array('id' => $vid, 'is_look' => 1)) . "')");

        $map['vid'] = $vid;
        // $map['pid'] = ['gt', 0];

        $map['is_activity'] = OPEN_SCHOOL ? ($this->school_id ? ['in', '2,5'] : 3) : 2;

        if (!empty($id)) {
            $map['zy_video_section_id'] = $id;
        }

        if (!empty($title)) {
            $map['title'] = array("like", "%$title%");
        }

        // if (!empty($pid)) {
        //     $map['pid'] = $pid;
        // }
        $map['_string'] = 'vid='.$vid.' AND pid != 0 AND pid NOT in (select zy_video_section_id from '.C('DB_PREFIX').'zy_video_section where pid=0 and vid='.$vid.')';
        // dump($map);exit;

        $listData = M('zy_video_section')->where($map)->order('sort asc,zy_video_section_id desc')->findPage(20);
        foreach ($listData['data'] as $key => $val) {
            $val['id']          = $val['zy_video_section_id'];
            $val['ptitle']      = M('zy_video_section')->where(array('zy_video_section_id' => $val['pid']))->getField('title');
            $val['video_title'] = $v_title;
            //$val['DOACTION']    = '<a href="' . U('course/Video/view', array('id' => $vid, 'is_look' => 1)) . '" target="_blank">预览</a>  | ';
            $val['DOACTION'] = '<a href="javascript:void(0);" onclick="admin.resourcesPreview(' . $val['cid'] . ');">预览</a> | ';
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideoSection(' . $val['id'] . ',' . $val['vid'] . ',2)">通过</a> | ';
            } else if ($this->school_id) {
                //机构管理员
                $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideoSection(' . $val['id'] . ',' . $val['vid'] . ',2)">提交平台审核</a> | ';
            } else {
                //单机构
                $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideoSection(' . $val['id'] . ',' . $val['vid'] . ',2)">通过</a> | ';
            }
            $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideoSection(' . $val['id'] . ',' . $val['vid'] . ',2,1)">驳回</a>';
            $listData['data'][$key] = $val;
        }
        $this->_listpk = 'id';
        $this->displayList($listData);
    }
}
