<?php
namespace App\exams\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
/**
 * 考试系统后台控制器
 * 用户成绩管理
 * @author MartinSun<syh@sunyonghong.com>
 * @version V2.0
 */
class AdminExamsUserAction extends AdministratorAction
{
    protected $mod;
    protected $mhmId;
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
        $this->allSelected                 = false;
        $this->mod                         = D('ExamsUser', 'exams');
        $this->pageTitle['index']          = '列表';
        $this->pageTitle['waitHalleExams'] = '待批阅考试';
        $this->pageTitle['doHaddleExams']  = '阅卷';
		$this->pageTitle['haddleExamsInfo']  = '详情';
        $this->pageTab[]                   = array('title' => '列表', 'tabHash' => 'index', 'url' => U('exams/AdminExamsUser/index'));
        $this->mhmId = is_school($this->mid)?:0;
        //机构后台试卷显示配置--isPush为1不显示
        $this->exams_config = model('Xdata')->get('exams_AdminPaper:config')['push_school'];
        if($this->exams_config == 1 && OPEN_SCHOOL && $this->school_id){
            $this->isPush = 1;
            $this->mhmId  = 0;
        }
        if($this->isPush != 1){
            $this->pageTab[]                   = array('title' => '待批阅试卷', 'tabHash' => 'waitHalleExams', 'url' => U('exams/AdminExamsUser/waitHalleExams'));
        }
    }
    /**
     * 成绩首页
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-22
     * @return [type] [description]
     */
    public function index()
    {
        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        // 搜索选项的key值
        // $this->searchKey = array('exams_paper_id', 'uid');
        $this->searchKey = array('title', 'uid');
        //搜索试卷名称
        // $paper_name = D('ExamsPaper')->field('exams_paper_id,exams_paper_title')->findAll();
        // $paper_name = array_column($paper_name,'exams_paper_title','exams_paper_id');
        // $this->opt['exams_paper_id'] = array_merge([0 => '不限'], $paper_name);
        $map = [];
        // $_POST['exams_paper_id'] && $map['exams_paper_id'] = intval($_POST['exams_paper_id']);
        if($_POST['title']){
            $ids = M('exams_paper')->where(['exams_paper_title'=>['like', '%'.$_POST['title'].'%'], 'mhm_id'=>$this->mhmId])->getField('exams_paper_id,exams_paper_id');
            $map['exams_paper_id'] = ['in', $ids];
        }
        $_POST['uid'] && $map['uid'] = intval($_POST['uid']);
        $map['status']               = 1;
        $map['exams_mode']           = ['in', '1,2,3'];
        if($this->isPush != 1){
            $this->pageButton[]          = array('title'=>'导出', 'onclick'=>"exams.exportExams('" . urlencode(jiami(json_encode($map))) . "')");
        }
        if($this->isPush != 1){
            $list                    = $this->mod->getExamsUserPageList($map, 15, $this->mhmId);
        }else{
            $list                    = $this->mod->getExamsUserPageList($map, 15, is_school($this->mid)?:0, $this->isPush);
        }
        $this->pageKeyList           = ['exams_users_id', 'exams_paper_title', 'uname', 'score', 'right_count', 'wrong_count', 'examiner_uname', 'create_time', 'anser_time', 'update_time','DOACTION'];
        if ($list['data']) {
            foreach ($list['data'] as &$v) {
                $v['uname']             = getUsername($v['uid']);
                $v['create_time']       = date("Y-m-d H:i", $v['create_time']);
                $v['update_time']       = date("Y-m-d H:i", $v['update_time']);
                $v['anser_time']        = floor($v['anser_time'] / 60) . ' 分钟' . ($v['anser_time'] % 60) . '秒';
                $v['exams_paper_title'] = $v['paper_info']['exams_paper_title'];
                $v['examiner_uname']    = $v['examiner_uid'] == 0 ? '系统' : getUsername($v['examiner_uid']);
				$v['DOACTION'] = '<a href="' . U('exams/AdminExamsUser/haddleExamsInfo', ['tabHash' => 'haddleExamsInfo', 'paper_id' => $v['exams_paper_id'], 'exams_users_id' => $v['exams_users_id']]) . '">详情</a>';
                //$v['DOACTION']    = '<a target="_blank" href="' . U('exams/Index/examsresult', ['joinType' => '2', 'paper_id' => $v['exams_paper_id'],'temp'=>$v['exams_users_id']]) . '">查看答题</a>';
                //$v['DOACTION'] .= ' - <a href="' . U('exams/AdminPaper/assembly', ['tabHash' => 'assembly', 'paper_id' => $v['exams_paper_id']]) . '">组卷</a>';
                //$v['DOACTION'] .= ' - <a href="javascript:exams.deletePaper(' . $v['exams_paper_id'] . ')">删除</a>';
            }
            unset($v);
        }
        $this->displayList($list);
    }
	/**
     * 详情
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-22
     * @return [type] [description]
     */
	public function haddleExamsInfo(){
		$this->assign('is_info',1);
		return $this->doHaddleExams();
	}
    /**
     * 待审阅
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-22
     * @return [type] [description]
     */
    public function waitHalleExams()
    {
        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        // 搜索选项的key值
        $this->searchKey                                   = array('exams_paper_id', 'uid');
        $map                                               = [];
        $_POST['exams_paper_id'] && $map['exams_paper_id'] = intval($_POST['exams_paper_id']);
        $_POST['uid'] && $map['uid']                       = intval($_POST['uid']);
        $map['status']                                     = 0;
        $map['exams_mode']                                 = ['in', '1,2,3'];
        $list                                              = $this->mod->getExamsUserPageList($map, 15, $this->mhmId);
        $this->pageKeyList                                 = ['exams_users_id', 'exams_paper_title', 'uname', 'score', 'right_count', 'wrong_count', 'create_time', 'anser_time', 'update_time', 'DOACTION'];
        if ($list['data']) {
            foreach ($list['data'] as &$v) {
                $v['uname']             = getUsername($v['uid']);
                $v['create_time']       = date("Y-m-d H:i", $v['create_time']);
                $v['update_time']       = date("Y-m-d H:i", $v['update_time']);
                $v['anser_time']        = floor($v['anser_time'] / 60) . ' 分钟' . ($v['anser_time'] % 60) . '秒';
                $v['exams_paper_title'] = $v['paper_info']['exams_paper_title'];
                //$v['DOACTION']    = '<a target="_blank" href="' . U('exams/Index/examsresult', ['joinType' => '2', 'paper_id' => $v['exams_paper_id'],'temp'=>$v['exams_users_id']]) . '">查看答题</a>';
                $v['DOACTION'] = '<a href="' . U('exams/AdminExamsUser/doHaddleExams', ['tabHash' => 'doHaddleExams', 'paper_id' => $v['exams_paper_id'], 'exams_users_id' => $v['exams_users_id']]) . '">阅卷</a>';
                //$v['DOACTION'] .= ' - <a href="javascript:exams.deletePaper(' . $v['exams_paper_id'] . ')">删除</a>';
            }
            unset($v);
        }
        $this->displayList($list);
    }

    /**
     * 处理审阅试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-22
     * @return [type] [description]
     */
    public function doHaddleExams()
    {
        if ($_POST) {
            $examiner_data = $_POST['examiner_data']; 
            // 获取试卷信息
            // 判断自动组卷(1)和手动组卷
            $paper_id = intval($_POST['paper_id']);
            $assembly_type = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $paper_id])->getField('assembly_type');
            $mod                 = D('ExamsPaperOptions', 'exams');
            if($assembly_type == 1){
                $mod->exams_users_id = intval($_POST['exams_users_id']);
            }
            $paper_options = $mod->getPaperOptionsById($paper_id);
            $score_options = array_column($paper_options['options_type'], 'score', 'question_type');
            $score         = 0; // 论述题总得分
            $examiner_add  = [];
            // 检测分数是否正确
            foreach ($examiner_data as $option_type => $val) {
                // 取得配置的得分
                $config_score = $score_options[$option_type];
                // 检测得分是否大于配置分数
                foreach ($val as $question_id => $v_score) {
					if($v_score === ''){
						$res = ['status' => 0, 'message' => '请对第' . $_POST['question_num'][$question_id] . '题评分'];
                        echo json_encode($res);exit;
					}
                    if ($v_score > $config_score) {
                        $res = ['status' => 0, 'message' => '第' . $_POST['question_num'][$question_id] . '题所得分数不能大于' . $config_score];
                        echo json_encode($res);exit;
                    }
                    $score += $v_score;
                    $examiner_add[$question_id] = $v_score;
                }
            }
            $save = [
                'examiner_data' => serialize($examiner_add),
                'examiner_uid'  => $this->mid,
                'status'        => 1,
                'score'         => ['exp', 'score+' . $score],
            ];
            $where = [
                'exams_users_id' => intval($_POST['exams_users_id']),
                'status'         => 0,
            ];
            if ($this->mod->where($where)->save($save)) {
                unset($where['status']);
                // 颁发证书
                // 获取考试信息
                $exams          = $this->mod->where($where)->field(['exams_users_id','uid','score','exams_paper_id','course_hour_id'])->find();
                D('ExamsCert','exams')->createUserCert($exams['exams_paper_id'],$exams['uid'],$exams['score'],$exams['exams_users_id']);
                // 处理学时证明
                if ( $exams['course_hour_id'] ) {
                    $sid        = $exams['course_hour_id'];
                    $last_sid   = D('VideoSection', 'course')->setTable('zy_video_section')->getLastSectionId($sid, 0, true);
                    $sect_data  = M('zy_video_section')->where(['zy_video_section_id'=>$sid])->field('vid,pass_line')->find();
                    if ( $last_sid == $sid && $exams['score'] >= $sect_data['pass_line'] ) {
                        A('Video', 'course')->addCourseCert($sect_data['vid'], $exams['uid']);
                    }
                }
                $res = ['status' => 1, 'data' => ['info' => '提交成功']];
            } else {
                $res = ['status' => 0, 'message' => '处理失败,请稍后重试'];
            }
            echo json_encode($res);exit;
        }
        $paper_id        = $_GET['paper_id'];
        $exams_users_id  = $_GET['exams_users_id'];
        if($this->isPush != 1){
            $this->pageTab[] = array('title' => '阅卷', 'tabHash' => 'doHaddleExams', 'url' => U('exams/AdminExamsUser/doHaddleExams', ['paper_id' => $paper_id, 'exams_users_id' => $exams_users_id]));
        }
        $answerData      = $this->mod->getExamsInfoByMap(['exams_paper_id' => $paper_id, 'exams_users_id' => $exams_users_id]);
        // 判断自动组卷(1)和手动组卷
        $mod           = D('ExamsPaperOptions', 'exams');
        $assembly_type = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $paper_id])->getField('assembly_type');
        if($assembly_type == 1){
            $mod->exams_users_id = $exams_users_id;
        }
        $paper_options   = $mod->getPaperOptionsById($paper_id);
        // 获取错误的答题记录
        $inQuestions                 = D("ExamsLogs", 'exams')->getWrongList($paper_id, $answerData['pid'], $answerData['uid']);
        $inQuestions && $inQuestions = getSubByKey($inQuestions, 'exams_question_id');
        $this->assign('inQuestions', $inQuestions);
        $this->assign('paper_options', $paper_options);
        $this->assign('answerData', $answerData);
        $this->display('haddle_exams');
    }
    /**
     * 导出
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-24
     * @return [type] [description]
     */
    public function export()
    {
        $map = json_decode(jiemi(urldecode($_GET['explod'])));
        if ($map) {
            $xlsCell = [
                ['exams_users_id', 'ID'],
                ['exams_paper_title', '试卷名'],
                ['uname', '用户名'],
                ['score', '成绩'],
                ['right_count', '正确数'],
                ['wrong_count', '错误数'],
                ['examiner_uname', '阅卷人'],
                ['create_time', '考试时间'],
                ['anser_time', '考试用时'],
            ];
            // 机构信息
            foreach ($map as $k=>$v) {
                $new_map['u.'.$k] = $v;
            }
            $map  = $new_map;
            $join = $this->mhmId?'p.mhm_id='.$this->mhmId.' AND ':'';
            $list = $this->mod->join('u RIGHT JOIN '.C('DB_PREFIX').'exams_paper p ON '.$join.'p.exams_paper_id=u.exams_paper_id')->where($map)->field('u.*')->select();
            
            if ($list) {
                foreach ($list as &$v) {
                    $v['uname']             = getUsername($v['uid']);
                    $v['create_time']       = date("Y-m-d H:i", $v['create_time']);
                    $v['anser_time']        = floor($v['anser_time'] / 60) . ' 分钟' . ($v['anser_time'] % 60) . '秒';
                    $v['exams_paper_title'] = D('ExamsPaper', 'exams')->where('exams_paper_id=' . $v['exams_paper_id'])->getField('exams_paper_title');
                    $v['examiner_uname']    = $v['examiner_uid'] == 0 ? '系统' : getUsername($v['examiner_uid']);
                }
                unset($v);
            }
            model('Excel')->export('试卷列表', $xlsCell, $list);
        }
        header('HTTP/1.1 401 Unauthorized');
        header('status: 401 Unauthorized');
        exit;
    }
}
