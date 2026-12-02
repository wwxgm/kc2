<?php
namespace App\exams\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
/**
 * 考试系统后台控制器
 * 试题管理
 * @author MartinSun<syh@sunyonghong.com>
 * @version V2.0
 */
class AdminQuestionAction extends AdministratorAction
{
    protected $mod;
    protected $mhmId;       // 当前机构ID
    protected $qtcs_ids;    // 当前机构试题填空和论述ID
    protected $qta_ids;     // 当前机构试题所有类型ID

    /**
     * 初始化
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-30
     * @return [type] [description]
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->_listpk             = 'exams_question_id';
        $this->mod                 = D('ExamsQuestion', 'exams');
        $this->pageTitle['index']  = '试题列表';
        $this->pageTitle['add']    = '添加';
        $this->pageTitle['edit']   = '编辑';
        $this->pageTitle['import'] = '导入';
        $this->mhmId               = is_school($this->mid)?:0;
        if($_GET['exams_module_type'] == 'courseExamination' || $_GET['exams_module_type'] == 'problemQuestionBank'){
            $this->pageTab[] = array('title' => '视频弹题题库', 'tabHash' => 'problemQuestionBank', 'url' => U('course/AdminVideo/problemQuestionBank'));
        } else {
            $this->pageTab[] = array('title' => '试题列表', 'tabHash' => 'index', 'url' => U('exams/AdminQuestion/index', array('tabHash' => 'index')));
            $this->pageTab[] = array('title' => '试题类型列表', 'tabHash' => 'question', 'url' => U('exams/AdminCategory/question', array('tabHash' => 'question')));
            $this->pageTab[] = array('title' => '试题难度列表', 'tabHash' => 'difficult', 'url' => U('exams/AdminCategory/difficult', array('tabHash' => 'difficult')));
        }

        // 填空题和论述题ID集合 当前机构试题类型
        $qt_mod         = M('exams_question_type');
        $qt_field       = 'exams_question_type_id,exams_question_type_id';
        $qt_map         = ['mhm_id'=>$this->mhmId];
        $this->qta_ids  = $qt_mod->where($qt_map)->getField($qt_field);
        $qt_map         = ['mhm_id'=>$this->mhmId,'_string'=>'question_type_key=completion OR question_type_key=essays'];
        $this->qtms_ids = $qt_mod->where($qt_map)->getField($qt_field);
    }

    /**
     * 试题列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @return [type] [description]
     */
    public function index()
    {
        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '添加', 'onclick' => "javascript:window.location.href='".U('exams/AdminQuestion/add', array('tabHash' => 'add'))."'");
        $this->pageButton[] = array('title' => 'Excel导入', 'onclick' => "javascript:window.location.href='".U('exams/AdminQuestion/import', array('tabHash' => 'import'))."'");
        $this->pageButton[] = array('title' => 'Word导入', 'onclick' => "javascript:window.location.href='".U('exams/AdminQuestion/importWord', array('tabHash' => 'importWord'))."'");
        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '删除', 'onclick' => "exams.batchDelete('deleteQuestion')");
        $this->pageButton[] = array('title' => '全部删除', 'onclick' => "exams.batchDelete('deleteQuestion',1)");
        // 搜索选项的key值
        $this->searchKey    = array('exams_question_id', 'content', 'exams_question_type_id', 'exams_module_title','exams_subject');

        //试题分类筛选
        ob_start();
        echo W('CategoryLevel', array('table' => 'exams_subject', 'id' => 'exams_subject_id','default'=>$_POST['exams_subject_idhidden']));
        $output = ob_get_contents();
        ob_end_clean();
        $_POST['exams_subject'] = $output;

        $_POST['exams_question_id']      && $map['exams_question_id']      = intval($_POST['exams_question_id']);
        $_POST['content']                && $map['content']                = ['like', '%' . t($_POST['content']) . '%'];
        $_POST['exams_question_type_id'] && $map['exams_question_type_id'] = intval($_POST['exams_question_type_id']);
        //试题分类
        $subject = explode(',',t($_POST['exams_subject_idhidden']));
        foreach ($subject as $key => $val) {
            if($val <= 0){
                unset($subject[$key]);
            }
        }
        $exams_subject = end($subject);
        if ($exams_subject) {
            $sub_ids = model('CategoryTree')->setTable('exams_subject')->getSubCateIdByPid($exams_subject, 'sort desc', false, $this->mhmId);
            array_unshift($sub_ids, $exams_subject);
        }
        $sub_ids = implode(',', $sub_ids);
        $_POST['exams_subject_idhidden'] && $map['exams_subject_id'] = ['in', $sub_ids];
        
        if($_POST['exams_module_title'] == -2 || !$_POST['exams_module_title']){
            $ids = D('ExamsModule')->getModuleIds();
            array_unshift($ids,'-1');
            $map['exams_module_id'] = ['in', implode(',',$ids)];
        } else {
            $_POST['exams_module_title'] && $map['exams_module_id'] = intval($_POST['exams_module_title']);
        }
        $map['mhm_id']      = $this->mhmId;
        $list               = $this->mod->getQuestionPageList($map,20,true);
        $this->pageKeyList  = ['exams_question_id', 'content', 'question_subject', 'exams_point_title', 'exams_question_type_title', 'level_title', 'exams_module_title', 'DOACTION'];
        if ($list['data']) {
            foreach ($list['data'] as &$v) {
                $v['DOACTION'] = '<a href="' . U('exams/AdminQuestion/edit', ['tabHash' => 'edit', 'question_id' => $v['exams_question_id']]) . '">编辑</a>';
                $v['DOACTION'] .= ' - <a href="javascript:exams.deleteQuestion(' . $v['exams_question_id'] . ')">删除</a>';
                // 检测是否有图片
                if(preg_match('/<img.*/',$v['content'])){
                    $v['content'] = '试题中包含图片,请点击'.'<a href="' . U('exams/AdminQuestion/edit', ['tabHash' => 'edit', 'question_id' => $v['exams_question_id']]) . '">编辑</a>'.'查看';
                }else{
                    $v['content'] = mStr(t($v['content']), 50);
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
        $exams_module   = M('exams_module')->where($map)->order("sort DESC")->findAll();
        $exams_module = array_column($exams_module, 'title', 'exams_module_id');
        $exams_module = $exams_module ? $exams_module + [-2=>'不限',-1=>'课时考试'] : [-2=>'不限',-1=>'课时考试'];
        ksort($exams_module);
        $this->opt['exams_module_title']     = $exams_module;
        $question_type                       = M('exams_question_type')->where(['mhm_id'=>$this->mhmId])->getField('exams_question_type_id,question_type_title');
        $this->opt['exams_question_type_id'] = $question_type ? [0 => '不限'] + $question_type : [0 => '不限'];
        $this->displayList($list);
    }

    /**
     * 添加试题
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-16
     */
    public function add()
    {
        if ($_POST) {
            //dump($_POST);exit;
            // 解析试题类型ID
            $question_type = explode('|', $_POST['exams_question_type']);
            if (!is_numeric($question_type[1])) {
                $this->error('请选择试题类型');
            }
            $data['exams_question_type_id'] = $question_type[1];
            // 试题内容
            $data['content'] = $_POST['content'];
            if (!$data['content']) {
                $this->error('请输入试题内容');
            }
            // 解析专业分类
            $subjectArr = explode(',', $_POST['exams_subject_idhidden']);
            // 过滤为0的无效分类
            if (end($subjectArr) == 0) {
                array_pop($subjectArr);
            }
            $data['exams_subject_id'] = end($subjectArr);
            // 试题解析
            $data['analyze'] = $_POST['analyze'];
            // 试题模块 -1为课时考试 0为点播课视频弹题
            if($_GET['exams_module_type'] == 'courseExamination'){
                $data['exams_module_id'] = -1;
            } else if($_GET['exams_module_type'] == 'problemQuestionBank'){
                $data['exams_module_id'] = 0;
            } else {
                $data['exams_module_id'] = intval($_POST['exams_module_id']);
            }
            // 试题难度
            $data['level'] = intval($_POST['exams_level']);
            // 试题考点
            $data['exams_point_id'] = intval($_POST['exams_point_id']);
            // 试题选项
            $options = [];
            $is_exist_opt = false;
            array_walk($_POST, function ($v, $k) use (&$options) {
                if (strpos($k, 'answer_options_') !== false) {
                    $is_exist_opt = true;
                    $options[str_replace('answer_options_', '', $k)] = $v;
                }
            });
            ksort($options);
            if ($is_exist_opt && !$options && strstr('1234',$question_type[1]) ) {
                $this->error('请填写选项内容');
            }
            $data['answer_options'] = serialize($options);
            // 试题正确选项
            $data['answer_true_option'] = (is_string($_POST['answer_true_option'])) ? serialize([$_POST['answer_true_option']]) : serialize($_POST['answer_true_option']);
            // 试题所属机构
            $data['mhm_id']  = $this->mhmId;
            if ($_POST['exams_question_id']) {
                $res = $this->mod->editQuestion($data, $_POST['exams_question_id']);
            } else {
                $res = $this->mod->addQuestion($data);
            }

            if ($res) {
                if($_GET['exams_module_type']){
                    $this->jumpUrl = U('course/AdminVideo/problemQuestionBank',['tabHash'=>$_GET['exams_module_type']]);
                } else {
                    $this->jumpUrl = U('exams/AdminQuestion/index');
                }
                $this->success('操作成功');
            } else {
                $this->error('操作失败');
            }
            exit;
        }
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'add', 'url' => U('exams/AdminQuestion/add', array('exams_module_type'=>$_GET['exams_module_type'])));
        if($_GET['exams_module_type'] == 'problemQuestionBank'){//点播课时
            // 获取试题类型 点播课时没有论述题&填空题
            $exams_question_type = M("exams_question_type")->where(['mhm_id'=>$this->mhmId])->select();
            unset($exams_question_type[3]);
            unset($exams_question_type[4]);
        } else {
            // 获取试题类型
            $exams_question_type = M("exams_question_type")->where(['mhm_id'=>$this->mhmId])->select();
            // 获取版块
            $map                          = [];
            OPEN_SCHOOL && $map['mhm_id'] = $this->school_id ? : 0;
            $exams_module                 = M('exams_module')->where($map)->order("sort DESC")->findAll();
            // $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
            $course_hour = [['exams_module_id'=>-1,'title'=>'课时考试','pid'=>0]];//,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
            $exams_module = array_merge($course_hour,$exams_module?:[]);
        }

        //获取试题难度
        $exams_difficult = M('exams_difficult')->where(['mhm_id'=>$this->mhmId])->findAll();

        $this->assign('exams_module', $exams_module);
        $this->assign('exams_difficult', $exams_difficult);
        $this->assign('exams_question_type', $exams_question_type);
        $this->display();
    }

    /**
     * 编辑
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-16
     * @return [type] [description]
     */
    public function edit()
    {
        $this->pageTab[] = array('title' => '编辑', 'tabHash' => 'edit', 'url' => U('exams/AdminQuestion/edit', array('tabHash' => 'edit','exams_module_type'=>$_GET['exams_module_type'],'question_id'=>$_GET['question_id'])));
        // 获取试题
        $data = $this->mod->getQuestionById($_GET['question_id']);

        if($_GET['exams_module_type'] == 'problemQuestionBank'){//点播课时
            // 获取试题类型 点播课时没有论述题&填空题
            $exams_question_type = M("exams_question_type")->where(['mhm_id'=>$this->mhmId])->select();
            unset($exams_question_type[3]);
            unset($exams_question_type[4]);
        } else {
            // 获取试题类型
            $exams_question_type = M("exams_question_type")->where(['mhm_id'=>$this->mhmId])->select();
            // 获取版块
            $map                          = [];
            OPEN_SCHOOL && $map['mhm_id'] = $this->school_id ? : 0;
            $exams_module                 = M('exams_module')->where($map)->order("sort DESC")->findAll();
            // $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
            $course_hour = [['exams_module_id'=>-1,'title'=>'课时考试','pid'=>0]];//,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
            $exams_module = array_merge($course_hour,$exams_module?:[]);
        }

        //获取试题难度
        $exams_difficult = M('exams_difficult')->where(['mhm_id'=>$this->mhmId])->findAll();

        // 查询考点
        $points = D('ExamsPoint', 'exams')->where('exams_subject_id=' . $data['exams_subject_id'])->select();

        $this->assign('type_key',$data['type_info']['question_type_key']);
        $this->assign('exams_difficult', $exams_difficult);
        $this->assign('exams_module', $exams_module);
        $this->assign('exams_question_type', $exams_question_type);
        $this->assign('exams_point', $points);
        $this->assign('question', $data);
        $this->display();
    }

    /**
     * 删除试题
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return [type] [description]
     */
    public function deleteQuestion()
    {
        $map = [];
        if(!$_POST['type']){
            $question_id = is_array($_POST['question_id']) ? $_POST['question_id'] : intval($_POST['question_id']);
            $map = ['exams_question_id' => ['in', $question_id]];
        }
        
        if (M('exams_question')->where($map)->setField('is_del', 1)) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '考试试题';
            $ids  = is_array($question_id) ? implode(',',$question_id) : $question_id;
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            // 删除
            $res = ['status' => 1, 'data' => ['info' => '删除成功']];
        } else {
            $res = ['status' => 0, 'message' => '删除失败,请稍后重试'];
        }
        echo json_encode($res);exit;
    }

    /**
     * 获取选项内容的配置
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-11
     * @return [type] [description]
     */
    public function getAnswerTpl()
    {
        $key = explode('|', $_GET['question_type_key']);
        if (!empty($key) && in_array($key[0], ['radio', 'multiselect', 'judge', 'completion', 'essays'])) {
            $type  = $key[0];
            $count = intval($_GET['totalCount']) ?: 0;
            if ($count >= 8) {
                echo json_encode(['status' => 0, 'message' => '最多只能添加8个选项']);exit;
            }
            $limit = intval($_GET['limit']) ?: 1;
            if (in_array($key[0], ['judge', 'completion'])) {
                $answer_key = ['A'];
            } else {
                $answer_key = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
                $answer_key = array_slice($answer_key, $count, $limit);
            }

            // 渲染模板
            $this->assign('answer_key', $answer_key);
            $this->assign('question_type_key', $type);
            $tpl = $this->fetch('ask_question_tpl');
            echo json_encode(['status' => 1, 'html' => $tpl]);exit;
        }
    }

    /**
     * 试题导入
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-12
     * @return [type] [description]
     */
    public function import()
    {
        $this->pageTab[] = array('title' => '导入试题', 'tabHash' => 'import', 'url' => U('exams/AdminQuestion/import', array('tabHash' => 'import')));
        $this->pageKeyList = array('file');

        // 表单URL设置
        $this->savePostUrl = U('exams/AdminQuestion/doImport',['exams_module_type'=>$_GET['exams_module_type']]);

        $this->displayConfig();
    }

    /**
     * 处理导入
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-12
     * @return [type] [description]
     */
    public function doImport()
    {
        $attach_id = trim($_POST['file_ids'], '|') ?: 0;
        if ($attach_id) {
            $attach = model('Attach')->getAttachById($attach_id);
            if (!in_array($attach['extension'], ['xls', 'xlsx'])) {
                $this->error('请重新上传导入附件');
            } else {
                //检测文件是否存在
                $file_path   = implode(DIRECTORY_SEPARATOR, array(SITE_PATH, 'data', 'upload', $attach['save_path'] . $attach['save_name']));
                $excel        = model('Excel')->import($file_path,false);
                $sheet = $excel->getActiveSheet(0);
                $data = $sheet->toArray();
                $list = [];// 储存成功添加试题的ID
                $add_count   = 0;
                $total_count = 0;
                if (!empty($data)) {
                    foreach ($data as $key => $value) {
                        if ($key > 0 && $value[0]) {
                            // 试题类型
                            if( ( $_GET['exams_module_type'] == 'problemQuestionBank' && in_array($value[0], $this->qtms_ids) ) || !in_array($value[0], $this->qta_ids) ){
                                unset($value);
                                continue;
                            } else {
                                $total_count++;
                            }
                            $question['exams_question_type_id'] = intval($value[0]);
                            // 专业
                            $question['exams_subject_id'] = intval($value[1]);
                            // 考点
                            $question['exams_point_id'] = intval($value[2]);
                            // 版块
                            if($_GET['exams_module_type'] == 'courseExamination'){
                               $data['exams_module_id'] = -1;
                            } else if($_GET['exams_module_type'] == 'problemQuestionBank'){
                               $data['exams_module_id'] = 0;
                            } else {
                               $question['exams_module_id'] = intval($value[3]);
                            }
                            $question['exams_module_id'] = intval($value[3]);
                            // 难度
                            $question['level'] = intval($value[4]);
                            // 内容
                            $question['content'] = $value[5] ?:'';
                            // 选项
                            $options = [
                                'A' => $value[6],
                                'B' => $value[7],
                                'C' => $value[8],
                                'D' => $value[9],
                                'E' => $value[10],
                                'F' => $value[11],
                                'G' => $value[12],
                                'H' => $value[13],
                            ];
                            // 选项过滤
                            foreach ($options as $key => $opt_value) {
                                if($opt_value != '0' && !$opt_value){
                                    unset($options[$key]);
                                }
                            }
                            $question['answer_options'] = serialize($options);
                            // 正确选项或答案
                            $answer                         = explode('|', $value[14]);
                            $question['answer_true_option'] = serialize($answer);
                            // 试题解析
                            $question['analyze'] = $value[15];
                            // 试题机构
                            $question['mhm_id'] = $this->mhmId;
                            if ($result = $this->mod->addQuestion($question)) {
                                $add_count++;
                                $index = $key+1;
                                $list['F'.$index] = $result;
                            }

                        }
                    }
                }
                // 对试题中的图片处理
                if ($list) {
                    $ymd = date('Y').'/'.date('md').'/'.date('H').'/';
                    $imageFilePath = UPLOAD_PATH.'/'.$ymd;
                    // 创建目录
                    if (!file_exists($imageFilePath)) {
                        mkdir($imageFilePath, 0777, true);
                    }
                    foreach ($sheet->getDrawingCollection() as $img) {
                        /*表格解析后图片会以资源形式保存在对象中，可以通过getImageResource函数直接获取图片资源然后写入本地文件中*/
                        // 表格行列
                        $index = $img->getCoordinates();
                        // 取得在list数组中保存的数据id
                        $quesion_id = isset($list[$index]) ? $list[$index] : 0;

                        if(!$quesion_id) continue;
                        $path = $imageFilePath.$img->getIndexedFilename();
                        if ($img instanceof PHPExcel_Worksheet_Drawing) {  
                        
                            $filename = $img->getPath();
                            copy($filename, $path);
                            $type = 'image/*';
                            // for xls  
                        } else if ($img instanceof PHPExcel_Worksheet_MemoryDrawing) {
                            $image = $img->getImageResource();
                            $renderingFunction = $img->getRenderingFunction();
                            switch ($renderingFunction) {
                                case PHPExcel_Worksheet_MemoryDrawing::RENDERING_JPEG:  
                                    imagejpeg($image, $path);
                                    $type = 'image/jpg';
                                    break;
                                case PHPExcel_Worksheet_MemoryDrawing::RENDERING_GIF:
                                    imagegif($image, $path); 
                                    $type = 'image/gif';
                                    break;
                                case PHPExcel_Worksheet_MemoryDrawing::RENDERING_PNG:
                                    imagepng($image, $path);
                                    $type = 'image/png';
                                    break;
                                case PHPExcel_Worksheet_MemoryDrawing::RENDERING_DEFAULT:
                                    imagegif($image, $path);
                                    $type = 'image/gif';
                                    break;  
                            }
                        } 
                        $arr = getimagesize($path);
                        if($arr[0]){
                            $map = array(
                                'attach_type' => 'quesion_content',
                                'uid' => $this->mid,
                                'type' => $type,
                                'name' => $img->getIndexedFilename(),
                                'save_path' => $ymd,
                                'save_name' => $img->getIndexedFilename(),
                                'from' => 0,
                                'width' => $arr[0],
                                'height' => $arr[1],
                            );
                            $map['ctime'] = time();
                            $attach_id = model('Attach')->add($map);
                            $imgurl = getImageUrlByAttachId($attach_id);
                            // 替换域名
                            $content = '<img src="'.str_replace(SITE_URL,'',$imgurl).'" />';
                            $this->mod->where('exams_question_id='.$quesion_id)->save(['content' => $content]);
                        }
                    }
                }
                if ($add_count > 0) {
                    if($_GET['exams_module_type']){
                        $this->jumpUrl = U('course/AdminVideo/'.$_GET['exams_module_type']);
                    } else {
                        $this->jumpUrl = U('exams/AdminQuestion/index');
                    }
                    $this->success('共计' . $total_count . '题,本次成功导入' . $add_count . '题');
                } else {
                    $this->error('导入失败,请检查数据格式是否正确');
                }
            }

        }
        $this->error('请重新上传导入附件');
    }


    /**
     * 试题导入
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-12
     * @return [type] [description]
     */
    public function importWord()
    {
        $this->pageTab[] = array('title' => '导入试题', 'tabHash' => 'importWord', 'url' => U('exams/AdminQuestion/importWord', array('tabHash' => 'importWord')));
        $this->pageKeyList = array('file');

        //获取试题类型
        $exams_question_type = M("exams_question_type")->select();

        // 获取版块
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
        $exams_module   = M('exams_module')->where($map)->order("sort DESC")->findAll();
        $course_hour    = [['exams_module_id'=>-1,'title'=>'课时考试','pid'=>0]];//,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
        $exams_module   = array_merge($course_hour,$exams_module?:[]);

        //获取试题难度
        $exams_difficult = M('exams_difficult')->where(['mhm_id'=>$this->mhmId])->findAll();

        $this->assign('exams_module', $exams_module);
        $this->assign('exams_difficult', $exams_difficult);
        $this->assign('exams_question_type', $exams_question_type);
        $this->display();
    }

    public function doWordImport()
    {
        // 解析专业分类
        $subjectArr = explode(',', $_POST['exams_subject_idhidden']);
        // 过滤为0的无效分类
        if (end($subjectArr) == 0) {
            array_pop($subjectArr);
        }
        $exams_subject = end($subjectArr);
        // 试题模块 -1为课时考试 0为点播课视频弹题
        $exams_modul = intval($_POST['exams_module_id']);
        // 试题难度
        $level = intval($_POST['exams_level']);
        // 试题考点
        $exams_point = intval($_POST['exams_point_id']);

        $attach_id = trim($_POST['attach_ids'], '|') ?: 0;
        if ($attach_id) {
            $attach = model('Attach')->getAttachById($attach_id);
            if (!in_array($attach['extension'], ['docx', 'zip'])) {
                $this->error('请重新上传导入附件');
            } else {
                //检测文件是否存在
                $file_path   = implode(DIRECTORY_SEPARATOR, array(SITE_PATH, 'data', 'upload', $attach['save_path'] . $attach['save_name']));
                if($_GET['exams_module_type'] == 'problemQuestionBank'){
                    $needImg = false;
                }else{
                    $needImg = true;
                }
                $data        = model('Word')->import($file_path,false,$needImg,$this->mhmId);
                $list = [];// 储存成功添加试题的ID
                $add_count   = 0;
                $total_count = 0;
                if (!empty($data)) {
                    $map1 = ['question_type_key'=>['in','"radio","multiselect","judge"'], 'mhm_id'=>$this->mhmId];
                    $question_type = M('exams_question_type')->where($map1)->field('exams_question_type_id')->findAll();
                    $common_condition1 = getSubByKey($question_type,'exams_question_type_id');

                    unset($question_type);
                    $map2 = ['question_type_key'=>['in','"radio","multiselect"'], 'mhm_id'=>$this->mhmId];
                    $question_type = M('exams_question_type')->where($map2)->field('exams_question_type_id')->findAll();
                    $common_condition2 = getSubByKey($question_type,'exams_question_type_id');

                    unset($question_type);
                    $map3 = ['question_type_key'=>['in','"completion"'], 'mhm_id'=>$this->mhmId];
                    $question_type = M('exams_question_type')->where($map3)->field('exams_question_type_id')->findAll();
                    $common_condition3 = getSubByKey($question_type,'exams_question_type_id');

                    unset($question_type);
                    $map4 = ['question_type_key'=>['in','"essays"'], 'mhm_id'=>$this->mhmId];
                    $question_type = M('exams_question_type')->where($map4)->field('exams_question_type_id')->findAll();
                    $common_condition4 = getSubByKey($question_type,'exams_question_type_id');

                    foreach ($data as $key => $value) {
                        if ($key >= 0 ) {
                            // 专业
                            $question['exams_subject_id'] = $exams_subject;
                            // 考点
                            $question['exams_point_id'] = $exams_point;
                            // 版块
                            $question['exams_module_id'] = $exams_modul;
                            // 难度
                            $question['level'] = $level;
                            // 试题类型
                            /*switch ($key) {
                                case '1':
                                    $type = 'multiselect';
                                    break;
                                case '2':
                                    $type = 'judge';
                                    break;
                                case '3':
                                    $type = 'completion';
                                    break;
                                case '4':
                                    $type = 'essays';
                                    break;
                                default:
                                    $type = 'radio';
                                    break;
                            }*/
                            //$question_type_id = M('exams_question_type')->where(['question_type_key'=>$type])->getField('exams_question_type_id');;

                            if(is_array($value)){
                                foreach ($value as $k => $val) {
                                    // if($k == 0){
                                    //     continue;
                                    // }
                                    $total_count++;
                                    
                                    // 试题类型
                                    $question['exams_question_type_id'] = $key;//$question_type_id;
                                    // 内容
                                    $reg_title = '/\#(.*)\#/';
                                    $reg_number = '/^\d+[\.|\．]/';
                                    $reg_img = '/(.*)(?=\[img\])/';

                                    if(in_array($key,$common_condition1)){
                                        $content = substr($val,0,strpos($val,'A.'));

                                        //获取图片地址
                                        $img = array_filter(explode('[img]',$content));
                                        $img = $this->getWordImgUrl($img,$type,1);
                                        //试题内容拼接图片
                                        $content = implode(' ',$img);
                                    }else {

                                        //获取图片地址
                                        $img = array_filter(explode('[img]',$val));
                                        if(in_array($key,$common_condition3)){
                                            $type = 'completion';
                                        }else if(in_array($key,$common_condition4)){
                                            $type = 'essays';
                                        }
                                        $img = $this->getWordImgUrl($img,$type,1);
                                        //试题内容拼接图片
                                        $content = implode(' ',$img);
                                    }
                                    $question['content'] = $content ?:'';

                                    // 选项
                                    if(in_array($key,$common_condition1)){
                                        $A_data = substr($val,strpos($val,'A.')); //正则判断题目选项;
                                        if(strpos($A_data,'[analyze]') != false){
                                            $A_data = substr($A_data,0,strpos($A_data,'[analyze]'));
                                        }
                                        $A_data = str_replace([" ","　","\t","\n","\r"],'|',$A_data);//正则过滤空白
                                        $A_data = explode('|',$A_data);
                                        //数组去空，去重
                                        $A_data = array_values(array_filter($A_data));

                                        foreach ($A_data as $k => &$v) {    //处理题目选项
                                            preg_match('/^[a-zA-Z]\./',$v,$first);
                                            $v = str_replace($first,'',$v);
                                            $second = strstr($v,'[analyze]');
                                            if($second){
                                                $v = str_replace($second,'',$v);
                                            }

                                            //单选题，多选题---处理选项中的图片    
                                            if((in_array($key,$common_condition2)) && stristr($v,'[img2]') !== false){
                                                //获取图片地址
                                                unset($img);
                                                $img2 = array_filter(explode('[img2]',$v));
                                                $img2 = $this->getWordImgUrl($img2,$type,2);
                                                $v = implode('',$img2);
                                            }
                                        }
                                        unset($v);
                                        $options = [
                                            'A' => $A_data[0],
                                            'B' => $A_data[1],
                                            'C' => $A_data[2],
                                            'D' => $A_data[3],
                                            'E' => $A_data[4],
                                            'F' => $A_data[5],
                                            'G' => $A_data[6],
                                            'H' => $A_data[7],
                                        ];
                                    }
                                    // 选项过滤
                                    foreach ($options as $opt_k => $opt_value) {
                                        if($opt_value != '0' && !$opt_value){
                                            unset($options[$opt_k]);
                                        }
                                    }

                                    $question['answer_options'] = serialize($options);
                                    // 正确选项或答案
                                    $answer             = explode('#', $val)[1];
                                    $answer             = explode('|', $answer);
                                    if(!in_array($key,$common_condition4)){
                                        $question['answer_true_option'] = serialize($answer);
                                    }
                                   
                                    // 试题解析
                                    $analyze = explode("[analyze]",$val);
                                    unset($analyze[0]);

                                    //论述题--处理解析中的图片
                                    if(in_array($key,$common_condition4) && stristr($analyze,'[img2]') !== false){
                                        $analyze = implode('',$analyze);
                                        //获取图片地址
                                        unset($img,$img2);
                                        $img2 = array_filter(explode('[img2]',$analyze));
                                        $type = 'essays';
                                        $img2 = $this->getWordImgUrl($img2,$type,2);
                                        //试题内容拼接图片
                                        $analyze = $img2;
                                    }
                                    $question['analyze'] = implode('',$analyze);
                                    // 试题机构
                                    $question['mhm_id'] = $this->mhmId;
                                    // 添加试题
                                    if ($result = $this->mod->addQuestion($question)) {
                                        $add_count++;
                                    }
                                    
                                }
                            }

                        }
                    }
                }
                if ($add_count > 0) {
                    if($_GET['exams_module_type']){
                        $this->jumpUrl = U('course/AdminVideo/'.$_GET['exams_module_type']);
                    } else {
                        $this->jumpUrl = U('exams/AdminQuestion/index');
                    }
                    $this->success('共计' . $total_count . '题,本次成功导入' . $add_count . '题');
                } else {
                    $this->error('导入失败,请检查数据格式是否正确');
                }
            }

        }
        $this->error('请重新上传导入附件');
    }


    //获取WORD 文档中图片地址
    /**
     * 获取WORD 文档中图片地址
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2019-04-04
     * @param  array $data 需要处理的数据 
     * @param  string $type 试题类型
     * @param  string $type 图片数据类型（1试题 2选项）
     * @return [type] [description]
     */
    public function getWordImgUrl($data,$type,$img_type = 1){
        $reg_title  = '/\#(.*)\#/';
        $reg_number = '/^\d+[\.|\．]/';
        $reg_path   = '/(\d{4}\/\d{4}\/\d{2}\/.*)/';
        foreach ($data as $key => $val) {
            if(stristr($val,'docx') !== false){
                //论述题特殊处理
                if($type == 'essays'){
                    if(stristr($val,'[analyze]') !== false){
                        $val = substr($val,0,strrpos($val,"[analyze]"));
                    }
                }

                //处理链接
                preg_match($reg_path,$val,$path);
                $img_url = '/data/upload/'.$path[0];
                
                $img_arr = explode('#',$img_url);
                $img_arr[0] = str_replace('.docx','',$img_arr[0]);//substr($img_arr[0],0,strrpos($img_arr[0],"/"));
                $new_url = implode('/',$img_arr);

                //判断题特殊处理
                if($type == 'completion'){
                    $new_url = substr($new_url,0,strrpos($new_url,"[analyze]"));
                }else if($type == 'essays' && $img_type == 2){
                    //论述题特殊处理
                    preg_match('/(?<=\.jpeg|png|gif|jpg)(.*)/',$new_url,$img_text);
                    $new_url = substr($new_url,0,strrpos($new_url,$img_text[0]));
                }

                //  图片名称
                $img_title = substr($new_url,strrpos($new_url,"/")+1);

                if(!$img_text[0]){
                    $img_text[0] = '';
                }
                $data[$key] = '<img src="'.$new_url.'" title="'.$img_title.'">'.$img_text[0];
            }else if($img_type == 1){
                //处理试题内容 ---- 按照类型处理
                
                if($type == 'completion'){
                    //判断题
                    preg_match($reg_title,$val,$ans_arr);//正则判断答案
                    $val = substr($val,0,strpos($val,$ans_arr[0]));//正则获取题目
                    $val = $val ? $val.']' : ''; // 处理题干
                }else if($type == 'essays' && stristr($val,'[analyze]') !== false ){
                    //判断题论述题
                    $val = explode("[analyze]",$val)[0];//获取试题内容
                }else{
                    //单选，多选，填空
                    preg_match($reg_title,$val,$ans_arr);//正则判断答案
                    $val = str_replace($ans_arr,'',$val);//删除答案
                }
                preg_match($reg_number,$val,$con_arr);//正则判断题目编号
                $data[$key] = str_replace($con_arr,'',$val);//删除题目编号
            }
        }

        return $data;

    }
}
