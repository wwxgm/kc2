<?php
namespace App\exams\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
/**
 * 考试系统后台控制器
 * 试卷管理
 * @author MartinSun<syh@sunyonghong.com>
 * @version V2.0
 */
class AdminPaperAction extends AdministratorAction
{
    protected $mod;
    protected $optionsMod;
    protected $mhmId;
    protected $defaultMhmId;
    protected $exams_config;
    protected $isPush;
    /**
     * 初始化
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-30
     * @return [type] [description]
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->_listpk                = 'exams_paper_id';
        $this->mod                    = D('ExamsPaper', 'exams');
        $this->optionsMod             = D("ExamsPaperOptions", 'exams');
        $this->pageTitle['index']     = '列表';
        $this->pageTitle['add']       = '添加';
        $this->pageTitle['edit']      = '编辑';
        $this->pageTitle['assembly']  = '试题组卷';
        $this->pageTitle['examslogs'] = '考试记录';
        $this->mhmId                  = is_school($this->mid)?:0;
        // 默认机构
        OPEN_SCHOOL && $this->defaultMhmId = D('School','school')->getDefaultSchol('id');
        //机构后台试卷显示配置--isPush为1不显示
        $this->exams_config = model('Xdata')->get('exams_AdminPaper:config')['push_school'];
        if($this->exams_config == 1 && OPEN_SCHOOL && $this->school_id){
            $this->isPush = 1;
            $this->mhmId  = 0;
        }
    }

    /**
     * 首页
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     * @return [type] [description]
     */
    public function index()
    {
        $this->pageTab[] = array('title'=>'列表', 'tabHash'=>'index', 'url'=>U('exams/AdminPaper/index'));
        if($this->isPush != 1){
            $this->pageTab[] = array('title'=>'添加', 'tabHash'=>'add', 'url'=>U('exams/AdminPaper/add'));
            if( (OPEN_SCHOOL && is_admin($this->mid)) || !OPEN_SCHOOL ){
               $this->pageTab[] = array('title'=>'考试配置','tabHash'=>'config','url'=>U('exams/AdminPaper/config')); 
            }
            
        }
        // 列表批量操作按钮
        $this->pageButton[] = array('title'=>'搜索', 'onclick'=>"admin.fold('search_form')");
        // 列表批量操作按钮
        if($this->isPush != 1){
            $this->pageButton[] = array('title'=>'删除', 'onclick'=>"exams.batchDelete('deletePaper')");
        }
        // 搜索选项的key值
        $this->searchKey    = array('exams_paper_id', 'exams_paper_title', 'exams_module_id');
        $map                = ['mhm_id'=>$this->mhmId];
        $_POST['exams_paper_title']  && $map['exams_paper_title'] = ['like', '%' . t($_POST['exams_paper_title']) . '%'];
        $_POST['exams_paper_id']     && $map['exams_paper_id']    = intval($_POST['exams_paper_id']);
        if($_POST['exams_module_id'] && $_POST['exams_module_id'] != -2){
            // $ids = D('ExamsModule')->getModuleIds();
            // array_unshift($ids,'-1');
            // $map['exams_module_id'] = ['in', implode(',',$ids)];
        // } else {
            $_POST['exams_module_id'] && $map['exams_module_id'] = intval($_POST['exams_module_id']);
        }
        if(t($_POST['exams_subject_id'])){
            // 解析分类
            $subjectArr = explode(',', $_POST['exams_subject_id']);
            // 过滤为0的无效分类
            if (end($subjectArr) == 0) {
                array_pop($subjectArr);
            }
            $map['exams_subject_id']   = end($subjectArr);
        }

        $limit = $this->isAjax() && $_SERVER['REQUEST_METHOD'] == 'POST' ? 10 : 20;

        $list  = $this->mod->getPaperPageList($map, $limit);

        if($this->isAjax() && $_SERVER['REQUEST_METHOD'] == 'POST'){
            exit(json_encode($list));
        }

        $this->pageKeyList                                       = ['exams_paper_id', 'exams_paper_title', 'paper_subject', 'exams_module_title', 'level_title', 'questions_count', 'score', 'exams_count', 'start_time', 'end_time', 'update_time', 'DOACTION'];

        if ($list['data']) {
            foreach ($list['data'] as &$v) {
                $v['update_time'] = date("Y-m-d H:i", $v['update_time']);
                $v['start_time']  = date("Y-m-d H:i", $v['start_time']);
                $v['end_time']    = date("Y-m-d H:i", $v['end_time']);
                $v['DOACTION']    = '<a href="' . U('exams/AdminPaper/examslogs', ['tabHash' => 'examslogs', 'paper_id' => $v['exams_paper_id']]) . '">考试记录</a>';
                if($this->isPush != 1){
                    $v['DOACTION'] .= ' - <a href="' . U('exams/AdminPaper/edit', ['tabHash' => 'edit', 'paper_id' => $v['exams_paper_id']]) . '">编辑</a>';
                    $v['DOACTION'] .= ' - <a href="' . U('exams/AdminPaper/assembly', ['tabHash' => 'assembly', 'paper_id' => $v['exams_paper_id']]) . '">组卷</a>';
                    $v['DOACTION'] .= ' - <a href="javascript:exams.deletePaper(' . $v['exams_paper_id'] . ')">删除</a>';
                }
            }
            unset($v);
        }

        // $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
        $map = [];
        if(OPEN_SCHOOL){
            // $defualtS = D('School', 'school')->getDefaultSchol();
            if($this->school_id){
            //     if($defualtS == $this->school_id){
            //         $map['_string'] = "mhm_id IN (0,{$defualtS})";
            //     }else{
                $map['mhm_id']  = $this->school_id;
                // }
            }else{
                $map['mhm_id']  = 0;
            }
        }
        $exams_module = M('exams_module')->where($map)->order("sort DESC")->findAll();
        $exams_module = array_column($exams_module, 'title', 'exams_module_id');
        $exams_module = $exams_module ? $exams_module + [-2=>'不限',-1=>'课时考试'] : [-2=>'不限',-1=>'课时考试'];
        ksort($exams_module);
        $this->opt['exams_module_id']     = $exams_module;

        $this->displayList($list);
    }

    public function config()
    {
        $this->pageTab[] = array('title'=>'列表', 'tabHash'=>'index', 'url'=>U('exams/AdminPaper/index'));
        $this->pageTab[] = array('title'=>'考试配置','tabHash'=>'config','url'=>U('exams/AdminPaper/config'));
        $this->pageKeyList = !OPEN_SCHOOL ? array('error_count') : array('push_school','error_count');
        $this->opt['push_school']  = [0 => '否', 1 => '是'];
        $this->displayConfig();
    }

    /**
     * 添加试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     */
    public function add()
    {
        
        $this->pageTab[] = array('title'=>'列表', 'tabHash'=>'index', 'url'=>U('exams/AdminPaper/index'));
        $this->pageTab[] = array('title'=>'添加', 'tabHash'=>'add', 'url'=>U('exams/AdminPaper/add'));
        if ($_POST) {
            // 解析分类
            $subjectArr = explode(',', $_POST['exams_subject_idhidden']);
            // 过滤为0的无效分类
            if (end($subjectArr) == 0) {
                array_pop($subjectArr);
            }
            $data['exams_subject_id']  = end($subjectArr);
            $data['description']       = t($_POST['description']);
            // 释放注释后需修改数据库表level字段类型
            // if(is_array($_POST['level'])){
            //     $data['level']         = implode(',', $_POST['level']);
            // }else{
                $data['level']         = intval($_POST['level']);
            // }
            $data['reply_time']        = intval($_POST['reply_time']);
            $data['exams_module_id']   = intval($_POST['exams_module_id']);
            $data['exams_paper_title'] = t($_POST['exams_paper_title']);
            $data['start_time']        = $_POST['start_time'] ? strtotime($_POST['start_time']) : 0;
            $data['end_time']          = $_POST['end_time'] ? strtotime($_POST['end_time']) : 0;
            $data['sort']              = intval($_POST['sort']);
            $data['is_screen']         = intval($_POST['is_screen']);
            $data['exams_limit']       = intval($_POST['exams_limit']);
            $data['is_rand']           = isset($_POST['is_rand']) ? intval($_POST['is_rand']) : 0;
            $data['assembly_type']     = isset($_POST['assembly_type']) ? intval($_POST['assembly_type']) : 0;
            $data['show_user_group']   = isset($_POST['show_user_group']) ? ',' . implode(',', $_POST['show_user_group']) . ',' :'0';
            $data['price']             = t($_POST['price']);
            $data['mhm_id']            = $this->mhmId;
            $this->checkPaper($data, 'add');
            $data['create_time'] = $data['update_time'] = time();
            if ($this->mod->add($data)) {
                $this->jumpUrl = U('exams/AdminPaper/index');
                $this->success('添加成功');
            } else {
                $this->error('添加失败,请重新尝试');
            }
            exit;
        }
        $this->pageKeyList = ['exams_subject_id', 'exams_module_id', 'level', 'exams_paper_title', 'reply_time', 'exams_limit', 'is_rand', 'start_time', 'end_time', 'assembly_type', 'is_screen','price', 'show_user_group', 'sort', 'description'];
        $this->notEmpty    = ['exams_paper_id', 'exams_subject_id', 'exams_module_id', 'level', 'exams_paper_title', 'reply_time'];
        ob_start();
        echo W('CategoryLevel', array('table' => 'exams_subject', 'id' => 'exams_subject_id'));
        $subject = ob_get_contents();
        ob_end_clean();
        $this->onload[] = 'admin.addPaper()';
        $this->savePostUrl = U('exams/AdminPaper/add');
        // 获取版块
        $map                          = [];
        OPEN_SCHOOL && $map['mhm_id'] = $this->school_id ? : 0;
        $exams_module                 = M('exams_module')->where($map)->order("sort DESC")->findAll();
        // $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
        $course_hour = [['exams_module_id'=>-1,'title'=>'课时考试','pid'=>0]];//,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
        $exams_module = array_merge($course_hour,$exams_module?:[]);
        $default      = [
            'exams_subject_id' => $subject,
        ];
        //获取试题难度
        $exams_difficult = M('exams_difficult')->where(['mhm_id'=>$this->mhmId])->findAll();
        $this->opt['exams_module_id'] = array_column($exams_module, 'title', 'exams_module_id');
        $this->opt['level']           = array_column($exams_difficult ,'title','id');
        $this->opt['is_rand']         = [0 => '否', 1 => '是'];
        $this->opt['assembly_type']   = [0 => '否', 1 => '是'];
        $this->opt['is_screen']       = [0 => '否', 1 => '是'];
        if(OPEN_SCHOOL){
            $ug_map = 'user_group_id != 1 AND mhm_id=' . $this->school_id;
        }else{
            $ug_map = 'user_group_id != 1';
        }
        $this->opt['show_user_group'] = model('UserGroup')->where($ug_map)->getField('user_group_id,user_group_name');
        $this->displayConfig($default);
    }

    /**
     * 试卷数据检验
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-19
     * @param  [type] $data [description]
     * @param  string $action [description]
     * @return [type] [description]
     */
    protected function checkPaper($data, $action = 'add')
    {
        if ($action != 'add' && !$data['exams_paper_id']) {
            $this->error('编辑试卷出错,请刷新页面重试');
        }

        // 检测数据
        if (!$data['exams_subject_id']) {
            $this->error('请选择分类');
        } elseif (!$data['exams_module_id']) {
            $this->error('请选择版块');
        } elseif (!$data['level']) {
            $this->error('请选择试卷难度');
        } elseif (!$data['exams_paper_title']) {
            $this->error('请填写试卷标题');
        } elseif (!is_numeric($data['reply_time'])) {
            $this->error('请填写有效的考试时长');
        } elseif (!$data['description']) {
            $this->error('请填写试卷简述');
        } elseif (!$data['start_time']) {
            $this->error('请填写考试开始时间');
        } elseif (!$data['end_time']) {
            $this->error('请填写考试开始时间');
        } elseif ($data['end_time'] <= $data['start_time']) {
            $this->error('考试结束时间不能小于开始时间');
        }
    }

    /**
     * 编辑试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     * @return [type] [description]
     */
    public function edit()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('exams/AdminPaper/index'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'add', 'url' => U('exams/AdminPaper/add'));
        if ($_POST) {
            $paper_id = intval($_POST['exams_paper_id']);
            if (!$paper_id) {
                $this->jumpUrl = U('exams/AdminPaper/index');
                $this->error("未找到编辑的试卷");
            }
            // 解析分类
            $subjectArr = explode(',', $_POST['exams_subject_idhidden']);
            // 过滤为0的无效分类
            if (end($subjectArr) == 0) {
                array_pop($subjectArr);
            }
            $data['exams_subject_id']  = end($subjectArr);
            $data['description']       = t($_POST['description']);
            $data['level']             = intval($_POST['level']);
            $data['reply_time']        = intval($_POST['reply_time']);
            $data['exams_module_id']   = intval($_POST['exams_module_id']);
            $data['exams_paper_title'] = t($_POST['exams_paper_title']);
            $data['start_time']        = $_POST['start_time'] ? strtotime($_POST['start_time']) : 0;
            $data['end_time']          = $_POST['end_time'] ? strtotime($_POST['end_time']) : 0;
            $data['exams_paper_id']    = $paper_id;
            $data['sort']              = intval($_POST['sort']);
            $data['is_screen']         = intval($_POST['is_screen']);
            $data['exams_limit']       = intval($_POST['exams_limit']);
            $data['show_user_group']   = isset($_POST['show_user_group']) ? ',' . implode(',', $_POST['show_user_group']) . ',':0;
            $this->checkPaper($data, 'edit');
            $data['update_time']       = time();
            $data['is_rand']           = isset($_POST['is_rand']) ? intval($_POST['is_rand']) : 0;
            $data['assembly_type']     = isset($_POST['assembly_type']) ? intval($_POST['assembly_type']) : 0;
            $data['price']             = t($_POST['price']);

            if ($this->mod->save($data)) {
                $this->success('编辑成功');
            } else {
                $this->error('编辑失败,请重新尝试');
            }
            exit;
        }
        $paper_id = intval($_GET['paper_id']);
        $paper    = $this->mod->getPaperById($paper_id);
        if (!$paper) {
            $this->jumpUrl = U('exams/AdminPaper/index');
            $this->error("未找到编辑的试卷");
        }
        $this->pageTab[]   = array('title' => '编辑', 'tabHash' => 'edit', 'url' => U('exams/AdminPaper/edit', ['paper_id' => $paper_id]));
        $this->pageKeyList = ['exams_paper_id', 'exams_subject_id', 'exams_module_id', 'level', 'exams_paper_title', 'reply_time', 'exams_limit', 'is_rand', 'start_time', 'end_time', 'assembly_type', 'is_screen','price', 'show_user_group', 'sort', 'description'];
        $this->notEmpty    = ['exams_paper_id', 'exams_subject_id', 'exams_module_id', 'level', 'exams_paper_title', 'reply_time'];
        ob_start();
        echo W('CategoryLevel', array('table' => 'exams_subject', 'id' => 'exams_subject_id', 'default' => $paper['paper_subject_fullpath']));
        $subject = ob_get_contents();
        ob_end_clean();
        $this->onload[] = 'admin.addPaper()';
        $this->savePostUrl = U('exams/AdminPaper/edit');
        // 获取版块
        $map                          = [];
        OPEN_SCHOOL && $map['mhm_id'] = $this->school_id ? : 0;
        $exams_module                 = M('exams_module')->where($map)->order("sort DESC")->findAll();
        // $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
        $course_hour = [['exams_module_id'=>-1,'title'=>'课时考试','pid'=>0]];//,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
        $exams_module = array_merge($course_hour,$exams_module?:[]);
        //获取试题难度
        $exams_difficult = M('exams_difficult')->where(['mhm_id'=>$this->mhmId])->findAll();
        $paper['exams_subject_id']    = $subject;
        $this->opt['exams_module_id'] = array_column($exams_module, 'title', 'exams_module_id');
        $this->opt['level']           = array_column($exams_difficult ,'title','id');
        $this->opt['is_rand']         = [0 => '否', 1 => '是'];
        $this->opt['assembly_type']   = [0 => '否', 1 => '是'];
        $this->opt['is_screen']       = [0 => '否', 1 => '是'];
        if(OPEN_SCHOOL){
            $ug_map = 'user_group_id != 1 AND mhm_id=' . $this->school_id;
        }else{
            $ug_map = 'user_group_id != 1';
        }
        
        $this->opt['show_user_group'] = model('UserGroup')->where($ug_map)->getField('user_group_id,user_group_name');
        $paper['start_time']          = date('Y-m-d H:i', $paper['start_time']);
        $paper['end_time']            = date('Y-m-d H:i', $paper['end_time']);
        $this->displayConfig($paper);
    }

    /**
     * 组卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     * @return [type] [description]
     */
    public function assembly()
    {
        $this->pageTab[] = array('title' => '试卷列表', 'tabHash' => 'index', 'url' => U('exams/AdminPaper/index'));
        $this->pageTab[] = array('title' => '添加试卷', 'tabHash' => 'add', 'url' => U('exams/AdminPaper/add'));
        $paper_id        = intval($_GET['paper_id']);
        $paper           = $this->mod->getPaperById($paper_id);
        if (!$paper) {
            $this->jumpUrl = U('exams/AdminPaper/index');
            $this->error("未找到试卷");
        }
        $this->pageTab[] = array('title' => '试题组卷', 'tabHash' => 'assembly', 'url' => U('exams/AdminPaper/assembly', ['paper_id' => $paper_id]));
        // 检测试卷数据 -- 判断自动组卷(1)和手动组卷
        if($paper['assembly_type'] == 1){
            $paper_options = unserialize($paper['paper_options']);
        }else{
            $paper_options = $this->optionsMod->getPaperOptionsById($paper_id);
        }

        // 获取当前试卷已经选择的类型 -- 判断自动组卷(1)和手动组卷
        if($paper['assembly_type'] == 1){
            foreach($paper_options as $k=>$v){
                $selected[$k] = $v['question_type'];
                $paper_options[$k]['question_type_title'] = D('ExamsQuestion')->getQuestionTypeTitle($v['question_type']);
            }
        }else{
            $selected = getSubByKey($paper_options['options_type'], 'question_type');
        }
        if ($selected) {
            // 获取试题类型
            $question_type = M('exams_question_type')->where(['exams_question_type_id' => ['not in', $selected], 'mhm_id'=>$this->mhmId])->select();
        } else {
            $question_type = M('exams_question_type')->where(['mhm_id'=>$this->mhmId])->select();
        }
        //获取考点
        $point = M('exams_point')->where('exams_subject_id='.$paper['exams_subject_id'])->findAll();
        $this->assign('point',$point);

        // 统计试题数量--自动组卷
        if($paper['assembly_type'] == 1){
            $map['is_del']                 = 0;
            $map['exams_subject_id']       = $paper['exams_subject_id'];
            $map['exams_module_id']        = $paper['exams_module_id'];
            $map['level']                  = array('in',$paper['level']);
            $map['mhm_id']                 = $this->mhmId;
            foreach($question_type as $k=>$v){
                $map['exams_question_type_id']      = $v['exams_question_type_id'];
                $count[$k]['count']                 = D('ExamsQuestion', 'exams')->where($map)->count();
                $count[$k]['question_type_title']   = $v['question_type_title'];
            }
            $this->assign("count", $count);
        }
        
        $list         = M('exams_module')->findAll();
        $module=$list;
        $this->assign("module", $module);
        $this->assign('question_type', $question_type);
        $this->assign("paper", $paper);
        $this->assign("paper_options", $paper_options);
        $this->display();
    }

    /**
     * 添加试题类型
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     * @return [type] [description]
     */
    public function doAddPaperOptionType()
    {
        if ($_POST) {
            // 获取试题类型
            $question_type = intval($_POST['question_type']);
            $score         = floatval($_POST['score']);
            $count         = intval($_POST['count']);
            $paper_id      = intval($_POST['paper_id']);
            //判断组卷类型
            $assembly_type = $this->mod->where("exams_paper_id=" . $paper_id)->getField('assembly_type');

            if ($score <= 0) {
                exit(json_encode(['status' => 0, 'message' => "请填写每题正确的分数值"]));
            }
            //判断自动组卷条件
            if ($assembly_type == 1 && $count <= 0) {
                exit(json_encode(['status' => 0, 'message' => "试题个数必须大于0"]));
            }
            // 统计试题数量
            if($assembly_type == 1){
                /*$paper = $this->mod->where("exams_paper_id=" . $paper_id)->find();
                $map['is_del']                 = 0;
                $map['exams_subject_id']       = $paper['exams_subject_id'];
                $map['exams_module_id']        = $paper['exams_module_id'];
                $map['exams_question_type_id'] = $question_type;
                $map['level']                  = array('in',$paper['level']);
                $question_count = D('ExamsQuestion', 'exams')->where($map)->count();
                if($count > $question_count){
                    exit(json_encode(['status' => 0, 'message' => "试题个数不能大于当前符合条件数目"]));
                }*/
            }

            $data = [
                'question_type'     => $question_type,
                'score'             => $score,
                'question_type_key' => t($_POST['question_type_key']),
                'desc'              => t($_POST['desc']),
                'count'             => $count,
            ];
            
            
            //判断组卷类型--自动组卷(1)，手动组卷
            if($assembly_type == 1){
                $list = [];
                // 检测当前试卷是否有记录
                $hasOne = $this->mod->where("exams_paper_id=" . $paper_id)->getField('paper_options');
                if ($paper_id && $hasOne) {
                    $list = unserialize($hasOne);
                    array_push($list, $data);
                }else{
                    $list[0] = $data;
                }
                $optdata['update_time'] = time();
                $optdata['paper_options'] = serialize($list);
                $res = $this->mod->where(['exams_paper_id'=>$paper_id])->save($optdata);
                if ($res) {
                    exit(json_encode(['status' => 1, 'data' => ['info' => '添加成功']]));
                } else {
                    exit(json_encode(['status' => 0, 'message' => '添加失败,请重新尝试']));
                }
            }else{
                if ($this->optionsMod->addOptionsType($data, intval($_POST['paper_id']))) {
                    exit(json_encode(['status' => 1, 'data' => ['info' => '添加成功']]));
                } else {
                    exit(json_encode(['status' => 0, 'message' => '添加失败,请重新尝试']));
                }
            }
        }
    }
    /**
     * 删除试题类型
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     * @return [type] [description]
     */
    public function doDelPaperOptionType()
    {
        if ($_POST) {
            // 获取试题类型
            $type_id = intval($_POST['type_id']) - 1;
            $paper_id = intval($_POST['paper_id']);

            if ($type_id < 0) {
                exit(json_encode(['status' => 0, 'message' => '删除失败,请重新尝试']));
            }
            // 判断自动组卷(1)和手动组卷
            $assembly_type = D('ExamsPaper', 'exams')->where(['exams_paper_id'=>$paper_id])->getField('assembly_type');
            if($assembly_type == 1){
                if ($paper_id < 0) {
                    exit(json_encode(['status' => 0, 'message' => '删除失败,请重新尝试']));
                }else{
                    // 检测当前试卷是否有记录
                    $hasOne = $this->mod->where("exams_paper_id=" . $paper_id)->field('paper_options')->find();
                    if ($hasOne['paper_options']) {
                        $options_type = unserialize($hasOne['paper_options']);
                        foreach($options_type as $k=>$v){
                            if($type_id+1 == $v['question_type']){
                                unset($options_type[$k]);
                            }
                        }
                        $options_type = array_values($options_type);
                    }else{
                        exit(json_encode(['status' => 0, 'message' => '删除失败,请重新尝试']));
                    }
                }

                $data['update_time'] = time();
                $data['paper_options'] = serialize($options_type);
                $res = $this->mod->where(['exams_paper_id'=>$paper_id])->save($data);
            }else{
                $res = $this->optionsMod->delOptionsType($type_id, intval($_POST['paper_id']));
            }
            
            if ($res) {
                exit(json_encode(['status' => 1, 'data' => ['info' => '删除成功']]));
            } else {
                exit(json_encode(['status' => 0, 'message' => '删除失败,请重新尝试']));
            }
        }
    }
    /**
     * 自动组卷模板
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-16
     * @return [type] [description]
     */
    public function autoCreateQuestion()
    {
        // 获取当前的试卷
        $paper_id = intval($_GET['paper_id']);
        $paper    = $this->mod->getPaperById($paper_id);
        // 统计试题数量
        $map['is_del']                 = 0;
        $map['exams_question_type_id'] = t($_GET['question_type']);
        $map['exams_subject_id']       = $paper['exams_subject_id'];
        $map['exams_module_id']        = $paper['exams_module_id'];
        //$map['level']                  = $paper['level'];
        $ids                              = $this->optionsMod->getQuestionIdByType($paper_id, $map['exams_question_type_id']);
        $ids && $map['exams_question_id'] = ['not in', $ids];
        $count                            = D("ExamsQuestion", 'exams')->where($map)->count();
        $this->assign('count', $count);
        $this->display();
    }

    /**
     * 获取试题的列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-16
     * @return [type] [description]
     */
    public function getQuestionLists()
    {
        $map   = [];
        $limit = intval($_POST['limit']) ?: 15;
        !empty($_POST['question_type']) && $map['exams_question_type_id'] = intval($_POST['question_type']);
        // 获取当前的试卷
        $paper_id                = intval($_POST['paper_id']);
        $paper                   = $this->mod->getPaperById($paper_id);
        if($_POST['point_title'] != 0){
            $map['exams_point_id']   = ['like', '%' . t($_POST['point_title']) . '%'];
        }
        $map['content']          = ['like', '%' . t($_POST['search_title']) . '%'];
        $map['exams_subject_id'] = $paper['exams_subject_id'];
        if(isset($_POST['module'])&&$_POST['module'] !== '-'){
        	$map['exams_module_id']   = $_POST['module'];
        }
        //$map['level']                  = $paper['level'];
        $ids                              = $this->optionsMod->getQuestionIdByType($paper_id, $map['exams_question_type_id']);
        $ids && $map['exams_question_id'] = ['not in', $ids];
        $list                             = D('ExamsQuestion', 'exams')->getQuestionPageList($map, $limit);
        $list['limit']                    = $limit;
        echo json_encode(['status' => 1, 'data' => $list]);exit;
    }

    /**
     * 获取所有试题id
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-16
     * @return [type] [description]
     */
    public function getQuestionIds()
    {
        $map['is_del'] = 0;
        $map['exams_question_type_id'] = intval($_POST['question_type']);
        // 获取当前的试卷
        $paper_id                   = intval($_POST['paper_id']);
        $paper                      = $this->mod->getPaperById($paper_id);
        if($_POST['point_title']   != 0){
            $map['exams_point_id']  = ['like', '%' . t($_POST['point_title']) . '%'];
        }
        $map['content']             = ['like', '%' . t($_POST['search_title']) . '%'];
        $map['exams_subject_id']    = $paper['exams_subject_id'];
        $map['exams_module_id']  = $paper['exams_module_id'];
        if(isset($_POST['module'])&&$_POST['module'] !== '-'){
        	$map['exams_module_id']   = $_POST['module'];
        }

        $ids                              = $this->optionsMod->getQuestionIdByType($paper_id, $map['exams_question_type_id']);
        $ids && $map['exams_question_id'] = ['not in', $ids];
        $list                             = D('ExamsQuestion', 'exams')->where($map)->field('exams_question_id')->findAll();
        foreach ($list as $v) {
            $question .= ",".$v['exams_question_id']; 
        }
        echo json_encode($question);exit;
    }
    /**
     * 处理提交组卷信息
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     * @return [type] [description]
     */
    public function doAssembly()
    {
        $type          = intval($_POST['type']);
        $paper_id      = intval($_POST['paper_id']);
        $question_type = intval($_POST['question_type']);
        switch ($type) {
            case 1:
                // 手动
                $paper_question = explode(',', $_POST['paper_question']);
                break;

            case 2:
                // 自动组题
                // 获取试卷已有试题个数
                $paper                         = $this->mod->getPaperById($paper_id);
                $map['exams_question_type_id'] = $question_type;
                $map['exams_subject_id']       = $paper['exams_subject_id'];
                $map['exams_module_id']        = $paper['exams_module_id'];
                //$map['level']                  = $paper['level'];
                $ids                              = $this->optionsMod->getQuestionIdByType($paper_id, $map['exams_question_type_id']);
                $ids && $map['exams_question_id'] = ['not in', $ids];
                $ids                              = D('ExamsQuestion', 'exams')->where($map)->field("exams_question_id")->order("RAND()")->limit(intval($_POST['questions_count']))->select();
                $paper_question                   = getSubByKey($ids, 'exams_question_id');
                break;
        }

        if ($this->optionsMod->addQuestions($paper_id, $question_type, $paper_question)) {
            echo json_encode(['status' => 1, 'data' => ['info' => '添加成功']]);exit;
        } else {
            echo json_encode(['status' => 0, 'message' => '添加失败,请重新尝试']);exit;
        }
    }

    /**
     * 删除试题
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-16
     * @return [type] [description]
     */
    public function delQuestion()
    {
        if ($_POST) {
            $paper_id      = intval($_POST['paper_id']);
            $question_id   = intval($_POST['question_id']);
            $question_type = intval($_POST['question_type']);
            if ($this->optionsMod->delQuestion($paper_id, $question_type, $question_id)) {
                echo json_encode(['status' => 1, 'data' => ['info' => '删除试题成功']]);exit;
            } else {
                echo json_encode(['status' => 0, 'message' => '删除试题失败,请重新尝试']);exit;
            }
        }
    }

    /**
     * 更新试题类型的分数
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-16
     * @return [type] [description]
     */
    public function updateQuestionTypeScore()
    {
        if ($_POST) {
            $paper_id      = intval($_POST['paper_id']);
            $score         = (float) ($_POST['score']);
            $question_type = intval($_POST['question_type']);
            if ($this->optionsMod->updateQuestionTypeScore($paper_id, $question_type, $score)) {
                echo json_encode(['status' => 1, 'data' => ['info' => '更新成功']]);exit;
            } else {
                echo json_encode(['status' => 0, 'message' => '更新失败']);exit;
            }
        }
    }

    /**
     * 删除试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return [type] [description]
     */
    public function deletePaper()
    {
        $paper_id = is_array($_POST['paper_id']) ? $_POST['paper_id'] : intval($_POST['paper_id']);
        if (M('exams_paper')->where(['exams_paper_id' => ['in', $paper_id]])->setField('is_del', 1)) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '试卷';
            $ids  = is_array($paper_id) ? implode(',',$paper_id) : $paper_id;
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            // 删除
            $res = ['status' => 1, 'data' => ['info' => '删除成功']];
        } else {
            $res = ['status' => 0, 'message' => '删除失败,请稍后重试'];
        }
        echo json_encode($res);exit;
    }

    /**
     * 考试记录
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return [type] [description]
     */
    public function examslogs()
    {
        $paper_id        = intval($_GET['paper_id']);
        $this->pageTab[] = array('title' => '考试记录', 'tabHash' => 'examslogs', 'url' => U('exams/AdminPaper/examslogs', ['paper_id' => $paper_id]));
        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        // 搜索选项的key值
        $this->searchKey = array('uid');

        $map                         = [];
        $map['exams_paper_id']       = $paper_id;
        $_POST['uid'] && $map['uid'] = intval($_POST['uid']);
        $list                        = D("ExamsUser", 'exams')->getExamsUserPageList($map);
        $this->pageKeyList           = ['exams_users_id', 'exams_paper_title', 'uname', 'score', 'right_count', 'wrong_count', 'create_time', 'anser_time', 'update_time', 'DOACTION'];
        if ($list['data']) {
            foreach ($list['data'] as &$v) {
                $v['uname']             = getUsername($v['uid']);
                $v['create_time']       = date("Y-m-d H:i", $v['create_time']);
                $v['update_time']       = date("Y-m-d H:i", $v['update_time']);
                $v['status']            = $v['status'] == 1 ? '已审阅' : "未审阅";
                $v['anser_time']        = floor($v['anser_time'] / 60) . ' 分钟' . ($v['anser_time'] % 60) . '秒';
                $v['DOACTION']          = '<a href="' . U('exams/AdminExamsUser/haddleExamsInfo', ['back_url' => urlencode(U('exams/AdminPaper/examslogs', ['paper_id' => $paper_id])), 'tabHash' => 'haddleExamsInfo', 'paper_id' => $v['exams_paper_id'], 'exams_users_id' => $v['exams_users_id']]) . '">详情</a>';
                $v['exams_paper_title'] = $v['paper_info']['exams_paper_title'];
                //$v['DOACTION']    = '<a href="' . U('exams/AdminPaper/edit', ['tabHash' => 'edit', 'paper_id' => $v['exams_paper_id']]) . '">编辑</a>';
                //$v['DOACTION'] .= ' - <a href="' . U('exams/AdminPaper/assembly', ['tabHash' => 'assembly', 'paper_id' => $v['exams_paper_id']]) . '">组卷</a>';
                //$v['DOACTION'] .= ' - <a href="javascript:exams.deletePaper(' . $v['exams_paper_id'] . ')">删除</a>';
            }
            unset($v);
        }
        $this->searchPostUrl = U("exams/AdminPaper/examslogs", ['paper_id' => $paper_id]);
        $this->displayList($list);
    }
}
