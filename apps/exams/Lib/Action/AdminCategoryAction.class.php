<?php
namespace App\exams\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
/**
 * 考试系统后台控制器
 * 分类管理
 * @author MartinSun<syh@sunyonghong.com>
 * @version V2.0
 */
class AdminCategoryAction extends AdministratorAction
{
    /**
     * 初始化
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-30
     * @return [type] [description]
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->allSelected                   = false;
        $this->pageTitle['subject']          = '分类管理';
        $this->pageTitle['module']           = '版块列表';
        $this->pageTitle['question']         = '试题类型管理';
        $this->pageTitle['addQuestionType']  = '添加';
        $this->pageTitle['editQuestionType'] = '编辑';
        $this->pageTitle['addModule']        = '添加';
        $this->pageTitle['editModule']       = '编辑';
    }

    /**
     * 初始化papeTab
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-30
     * @return [type] [description]
     */
    public function _initPagetab()
    {
        $this->pageTab[] = array('title' => '试题列表', 'tabHash' => 'index', 'url' => U('exams/AdminQuestion/index'));
        $this->pageTab[] = array('title' => '试题类型列表', 'tabHash' => 'question', 'url' => U('exams/AdminCategory/question'));
        $this->pageTab[] = array('title' => '试题难度列表', 'tabHash' => 'difficult', 'url' => U('exams/AdminCategory/difficult'));
    }

    /**
     * 分类
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-30
     * @return [type] [description]
     */
    public function subject()
    {
        $this->pageTab[]   = array('title' => '分类', 'tabHash' => 'subject', 'url' => U('exams/AdminCategory/subject'));
        $this->pageTab[]   = array('title' => '版块', 'tabHash' => 'module', 'url' => U('exams/AdminCategory/module'));//is_admin($this->mid) && 
        $treeData = model('CategoryTree')->setTable('exams_subject')->getNetworkList(0, 0, 1);
        $this->displayTree($treeData, 'exams_subject', 3);
    }

    /**
     * 板块分类
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-09-30
     * @return [type] [description]
     */
    public function module()
    {
        $this->pageTab[]   = array('title' => '分类', 'tabHash' => 'subject', 'url' => U('exams/AdminCategory/subject'));
        $this->pageTab[]   = array('title' => '版块', 'tabHash' => 'module', 'url' => U('exams/AdminCategory/module'));

         // 列表批量操作按钮
        $this->pageButton[] = array('title' => '添加', 'onclick' => "javascript:window.location.href='".U('exams/AdminCategory/addModule', array('tabHash' => 'addModule'))."'");
        //$this->pageTab[]   = array('title' => '列表', 'tabHash' => 'module', 'url' => U('exams/AdminCategory/module', array('tabHash' => 'module')));
        //$this->pageTab[]   = array('title' => '添加', 'tabHash' => 'addModule', 'url' => U('exams/AdminCategory/addModule', array('tabHash' => 'addModule')));
        $this->pageKeyList = ['exams_module_id', 'title', 'icon', 'description', 'btn_text', 'DOACTION'];
        // 获取版块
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
        $list         = M('exams_module')->where($map)->order("sort DESC")->findPage();
        $course_hour  = [-1=>['exams_module_id'=>-1,'title'=>'课时考试'],0=>['exams_module_id'=>0,'title'=>'视频弹题']];
        $list['data'] = array_merge($course_hour,$list['data']?:[]);

        if ($list['data']) {
            foreach ($list['data'] as &$value) {
                if($value['exams_module_id'] > 0){
                    $value['icon']        = '<img width="60" height="60" src="' . getAttachUrlByAttachId($value['icon']) . '" />';
                    $value['description'] = mStr($value['description'], 50);
                    $value['DOACTION']    = '<a href="' . U('exams/AdminCategory/editModule', ['tabHash' => 'editModule', 'module_id' => $value['exams_module_id']]) . '">编辑</a>';
                    $value['DOACTION'] .= ' - <a href="javascript:exams.deleteMoudle(' . $value['exams_module_id'] . ')">删除</a>';
                }
            }
            unset($value);
        }
        $this->displayList($list);
    }
    /**
     * 添加版块
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     */
    public function addModule()
    {
        if ($_POST) {
            $data = [
                'title'       => t($_POST['title']),
                'icon'        => intval($_POST['icon']),
                'description' => t($_POST['description']),
                'btn_text'    => t($_POST['btn_text']),
                'sort'        => intval($_POST['sort']),
                'is_practice' => (intval($_POST['is_practice']) == 1) ? 1 : 0,
            ];
            OPEN_SCHOOL && $data['mhm_id'] = $this->school_id?:0;
            if (M("exams_module")->add($data)) {
                $this->jumpUrl = U('exams/AdminCategory/module');
                $this->success("添加成功");
            } else {
                $this->error("添加失败,请重试");
            }
            exit;
        }
        $this->pageTab[]   = array('title' => '分类', 'tabHash' => 'subject', 'url' => U('exams/AdminCategory/subject',array('tabHash' => 'subject')));
        $this->pageTab[]   = array('title' => '版块', 'tabHash' => 'module', 'url' => U('exams/AdminCategory/module'),array('tabHash' => 'module'));
        $this->pageTab[]          = array('title' => '添加版块', 'tabHash' => 'addModule', 'url' => U('exams/AdminCategory/addModule', array('tabHash' => 'addModule')));
        $this->pageKeyList        = ['title', 'icon', 'description', 'btn_text', 'is_practice', 'sort'];
        $this->savePostUrl        = U('exams/AdminCategory/addModule');
        $this->opt['is_practice'] = [1 => '允许'];
        $this->displayConfig();
    }

    /**
     * 编辑版块
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return [type] [description]
     */
    public function editModule()
    {
        if ($_POST) {
            $data = [
                'title'           => t($_POST['title']),
                'icon'            => intval($_POST['icon']),
                'description'     => t($_POST['description']),
                'btn_text'        => t($_POST['btn_text']),
                'sort'            => intval($_POST['sort']),
                'exams_module_id' => intval($_POST['exams_module_id']),
                'is_practice'     => (intval($_POST['is_practice']) == 1) ? 1 : 0,
            ];

            if (M("exams_module")->save($data)) {
                $this->success("编辑成功");
            } else {
                $this->error("编辑失败,请重试");
            }
            exit;
        }
        $module_id = intval($_GET['module_id']);
        $module    = M("exams_module")->getByExamsModuleId($module_id);
        if (!$module) {
            $this->jumpUrl = U('exams/AdminCategory/module');
            $this->error('编辑的版块不存在');
        }
       $this->pageTab[]   = array('title' => '分类', 'tabHash' => 'subject', 'url' => U('exams/AdminCategory/subject'));
        $this->pageTab[]   = array('title' => '版块', 'tabHash' => 'module', 'url' => U('exams/AdminCategory/module'));
        $this->pageTab[]          = array('title' => '编辑', 'tabHash' => 'editModule', 'url' => U('exams/AdminCategory/editModule', array('tabHash' => 'editModule', 'module_id' => $module_id)));
        $this->pageKeyList        = ['exams_module_id', 'title', 'icon', 'description', 'btn_text', 'is_practice', 'sort'];
        $this->savePostUrl        = U('exams/AdminCategory/editModule');
        $this->opt['is_practice'] = [1 => '允许'];
        $this->displayConfig($module);
    }
    /**
     * 删除版块
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return [type] [description]
     */
    public function deleteModule()
    {
        $module_id = intval($_POST['module_id']);
        // 检测是否有绑定
        if (M("exams_paper")->where(['exams_module_id'=> $module_id,'is_del'=>0])->count() > 0 || M("exams_question")->where(['exams_module_id'=> $module_id,'is_del'=>0])->count() > 0) {
            $res = ['status' => 0, 'message' => '该版块已有试题或试卷绑定,不允许删除'];
        } elseif (M('exams_module')->where("exams_module_id=" . $module_id)->delete()) {
            // 删除
            $res = ['status' => 1, 'data' => ['info' => '删除成功']];
        }
        echo json_encode($res);exit;
    }

    /**
     * 试题类型表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @param  string $value [description]
     * @return [type] [description]
     */
    public function question($value = '')
    {
        $this->_initPagetab();
        $this->pageButton[] = array('title' => '添加', 'onclick' => "javascript:window.location.href='".U('exams/AdminCategory/addQuestionType', array('tabHash' => 'addQuestionType'))."'");
        $this->pageKeyList = ['exams_question_type_id', 'question_type_title', 'question_type_key', 'DOACTION'];
        $mhm_id            = is_school($this->mid)?:0;
        $list              = M('exams_question_type')->where(['mhm_id'=>$mhm_id])->findPage();
        if ($list['data']) {
            $keyName = [
                'radio'       => '单选',
                'multiselect' => '多选',
                'judge'       => '判断',
                'completion'  => '填空',
                'essays'      => '论述',
            ];
            foreach ($list['data'] as &$v) {
                $v['question_type_key'] = $keyName[$v['question_type_key']];
                $v['DOACTION']          = '<a href="' . U('exams/AdminCategory/editQuestionType', ['tabHash' => 'editQuestionType', 'question_type_id' => $v['exams_question_type_id']]) . '">编辑</a>';
                $v['DOACTION'] .= ' - <a href="javascript:exams.deleteQuestionType(' . $v['exams_question_type_id'] . ')">删除</a>';
            }
            unset($v);
        }

        $this->displayList($list);
    }

    /**
     * 添加试题类型
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     */
    public function addQuestionType()
    {
        $this->_initPagetab();
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addQuestionType', 'url' => U('exams/AdminCategory/addQuestionType'));
        if ($_POST) {
            $mhm_id = is_school($this->mid)?:0;
            $data   = [
                'question_type_key'   => $_POST['question_type_key'],
                'question_type_title' => t($_POST['question_type_title']),
                'mhm_id'              => $mhm_id,
            ];
            $res = M('exams_question_type')->add($data);
            if ($res) {
                $this->jumpUrl = U('exams/AdminCategory/question',array('tabHash' => 'question'));
                $this->success('添加成功');
            } else {
                $this->error('操作失败,请重试');
            }
            exit;
        }
        $this->pageKeyList              = ['question_type_key' ,'question_type_title'];
        $this->savePostUrl              = U('exams/AdminCategory/addQuestionType');
        $this->opt['question_type_key'] = [
            'radio'       => '单选',
            'multiselect' => '多选',
            'judge'       => '判断',
            'completion'  => '填空',
            'essays'      => '论述',
        ];
        $this->displayConfig();
    }

    /**
     * 编辑试题类型
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @return [type] [description]
     */
    public function editQuestionType()
    {
        $this->_initPagetab();
        $this->pageTab[] = array('title' => '编辑', 'tabHash' => 'editQuestionType', 'url' => U('exams/AdminCategory/editQuestionType', array('exams_question_type_id' => $_GET['question_type_id'])));
        if ($_POST) {
            $data = [
                'question_type_key'   => $_POST['question_type_key'],
                'question_type_title' => t($_POST['question_type_title']),
            ];
            $res = M('exams_question_type')->where('exams_question_type_id=' . $_POST['exams_question_type_id'])->save($data);
            if ($res !== false) {
                $this->jumpUrl = U('exams/AdminCategory/question',array('tabHash' => 'question'));
                $this->success('编辑成功');
            } else {
                $this->error('操作失败,请重试');
            }
            exit;
        }
        $this->pageKeyList              = ['exams_question_type_id', 'question_type_key', 'question_type_title'];
        $this->savePostUrl              = U('exams/AdminCategory/editQuestionType');
        $this->opt['question_type_key'] = [
            'radio'       => '单选',
            'multiselect' => '多选',
            'judge'       => '判断',
            'completion'  => '填空',
            'essays'      => '论述',
        ];
        $data = M('exams_question_type')->where('exams_question_type_id=' . $_GET['question_type_id'])->find();
        $this->displayConfig($data);

    }

    /**
     * 删除试题类型
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return [type] [description]
     */
    public function deleteQuestionType()
    {
        $question_type_id = intval($_POST['question_type_id']);
        // 检测是否有绑定
        if (M("exams_question")->where("exams_question_type_id=" . $question_type_id)->count() > 0) {
            $res = ['status' => 0, 'message' => '该试题类型已有试题绑定,不允许删除'];
        } elseif (M('exams_question_type')->where("exams_question_type_id=" . $question_type_id)->delete()) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '试题类型';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $question_type_id), true);
            // 删除
            $res = ['status' => 1, 'data' => ['info' => '删除成功']];
        }
        echo json_encode($res);exit;
    }

    /**
     * 试题难度列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @param  string $value [description]
     * @return [type] [description]
     */
    public function difficult($value = '')
    {
        $this->_initPagetab();
        $this->pageButton[] = array('title' => '添加', 'onclick' => "javascript:window.location.href='".U('exams/AdminCategory/addDifficult', array('tabHash' => 'addDifficult'))."'");
        $this->pageKeyList 	= ['id', 'title', 'DOACTION'];
        $mhm_id 			= is_school($this->mid)?:0;
        $list              	= M('exams_difficult')->where(['mhm_id'=>$mhm_id])->findPage();
        if ($list['data']) {
            foreach ($list['data'] as &$v) {
                $v['DOACTION']  = '<a href="' . U('exams/AdminCategory/editDifficult', ['tabHash' => 'editDifficult', 'id' => $v['id']]) . '">编辑</a>';
                 $v['DOACTION'] .= ' - <a href="javascript:exams.deleteDifficult(' . $v['id'] . ')">删除</a>';
            }
            unset($v);
        }
        $this->displayList($list);
    }

    /**
     * 添加试题难度
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     */
    public function addDifficult()
    {
        $this->_initPagetab();
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addDifficult', 'url' => U('exams/AdminCategory/addDifficult'));
        if ($_POST) {
            $mhm_id = is_school($this->mid)?:0;
            $data   = [
                'title'  => t($_POST['title']),
                'mhm_id' => $mhm_id,
            ];
            $res = M('exams_difficult')->add($data);
            if ($res) {
                $this->jumpUrl = U('exams/AdminCategory/difficult',array('tabHash' => 'difficult'));
                $this->success('添加成功');
            } else {
                $this->error('操作失败,请重试');
            }
            exit;
        }
        $this->pageKeyList = ['title'];
        $this->savePostUrl = U('exams/AdminCategory/addDifficult');
        $this->displayConfig();
    }

    /**
     * 编辑试题难度
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @return [type] [description]
     */
    public function editDifficult()
    {
        $this->_initPagetab();
        $this->pageTab[] = array('title' => '编辑', 'tabHash' => 'editDifficult', 'url' => U('exams/AdminCategory/editDifficult', array('id' => $_GET['id'])));
        if ($_POST) {
            $data = [
                'title' => t($_POST['title']),
            ];
            $res = M('exams_difficult')->where('id=' . $_POST['id'])->save($data);
            if ($res !== false) {
                $this->jumpUrl = U('exams/AdminCategory/difficult',array('tabHash' => 'difficult'));
                $this->success('编辑成功');
            } else {
                $this->error('操作失败,请重试');
            }
            exit;
        }
        $this->pageKeyList              = ['id','title'];
        $this->savePostUrl              = U('exams/AdminCategory/editDifficult');
        $data = M('exams_difficult')->where('id=' . $_GET['id'])->find();
        $this->displayConfig($data);

    }

    /**
     * 删除试题难度
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return [type] [description]
     */
    public function deleteDifficult()
    {
        $id = intval($_POST['paper_id']);
        $res = M('exams_difficult')->where(['id'=>$id])->delete();
        if ($res) {
            //记录日志
            $name = getUsername($this->mid);
            $title = '试题难度';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $id), true);
            
            $res = ['status' => 1, 'data' => [],'info' => '删除成功'];
        } else {
            // 删除
            $res = ['status' => 0, 'data' => [],'info' => '删除失败'];
        }
        echo json_encode($res);exit;
    }

}
