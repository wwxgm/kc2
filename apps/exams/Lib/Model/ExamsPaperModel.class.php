<?php
namespace App\exams\Lib\Model;

use Eduline\Model;

/**
 * 考试管理--试卷模型
 * @author MartinSun<syh@sunyonghong.com>
 * @version V2.0
 */
class ExamsPaperModel extends Model
{

    protected $tableName   = 'exams_paper';
    protected $order_field = [
        'default' => 'sort DESC,create_time DESC,exams_count DESC',
        'new'     => 'create_time desc',
        'hot'     => 'exams_count desc',
    ];
    /**
     * 获取试卷分页列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @param  array $map [description]
     * @param  integer $limit [description]
     * @return array [description]
     */
    public function getPaperPageList($map = [], $limit = 20, $order = 'default', $from_front = false)
    {
        $map['is_del'] = 0;
        if(!is_admin($this->mid) && $from_front){
            $group_ids      = M('user_group_link')->where(['uid'=>$this->mid])->getField('id,user_group_id');
            $str            = " AND ( show_user_group = '0' OR ";
            foreach ($group_ids as $id) {
                $str       .= "show_user_group LIKE '%," . $id . ",%' OR ";
            }
            $str = rtrim($str, 'OR ');
            $map['_string'] .= $str.')';
        }
        $order         = isset($this->order_field[$order]) ? $this->order_field[$order] : $order;
        $list          = $this->where($map)->order($order)->findPage($limit);
        if ($list['data']) {
            $list['data']   = $this->haddleData($list['data']);
        }
        return $list;
    }

    /**
     * 数据处理
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     * @param  array $data [description]
     * @return [type] [description]
     */
    protected function haddleData($data = array(),$is_need = 0)
    {
        if ($data) {
            $subjectModel = D('ExamsSubject', 'exams');
            foreach ($data as $key => $v) {
                $data[$key]['paper_subject']          = $subjectModel->getSubjectNetWorkName($v['exams_subject_id']);
                $data[$key]['paper_subject_fullpath'] = $subjectModel->getFullPathById($v['exams_subject_id']);
                $data[$key]['exams_module_title']     = $this->getModuleTitleAttr($v['exams_module_id']);
                $data[$key]['level_title']            = $this->getLevelTitle($v['level']);
                // 判断自动组卷(1)和手动组卷
                if ($v['assembly_type'] == 1) {
                    $paper_options = unserialize($v['paper_options']);
                    $count         = 0;
                    $score         = 0;
                    // 获取当前试卷已经选择的类型
                    foreach ($paper_options as $k => $val) {
                        $count += $val['count'];
                        $score += $val['score'] * $val['count'];
                    }
                    $data[$key]['questions_count'] = $count ?: 0;
                    $data[$key]['score']           = number_format($score, 1, '.', '');
                } else {
                    $paper_options                 = D("ExamsPaperOptions", 'exams')->getPaperOptionsById($v['exams_paper_id'], false);
                    $data[$key]['questions_count'] = $paper_options['questions_count'] ?: 0;
                    $data[$key]['score']           = $paper_options['score'] ?: 0;
                }

                $data[$key]['exams_paper_id']   = intval($v['exams_paper_id']);
                $data[$key]['exams_subject_id'] = intval($v['exams_subject_id']);
                $data[$key]['exams_module_id']  = intval($v['exams_module_id']);
                $data[$key]['exams_limit']      = intval($v['exams_limit']);
                $data[$key]['exams_count']      = intval($v['exams_count']);
                $data[$key]['reply_time']       = intval($v['reply_time']);
                $data[$key]['exams_limit']      = intval($v['exams_limit']);
                if(IS_API && $is_need == 0){
                    unset($data[$key]['paper_options']);
                }
            }
        }
        return $data;
    }
    /**
     * 获取试卷的所属模块名称
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @param  [type] $module_id [description]
     * @return [type] [description]
     */
    protected function getModuleTitleAttr($module_id)
    {
        if ($module_id == -1) {
            return '课时考试';
        } else if ($module_id == 0) {
            return '视频弹题';
        }

        return M('exams_module')->where('exams_module_id=' . $module_id)->getField('title');
    }

    /**
     * 获取试卷难度名称
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-12
     * @param  [type] $level [description]
     * @return [type] [description]
     */
    public function getLevelTitle($level)
    {
        // $title = [1 => '简单', 2 => '普通', 3 => '困难'];
        $title = M('exams_difficult')->getField('id,title');
        return $title[$level];
    }

    /**
     * 获取单个试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-13
     * @param  integer $paper_id [description]
     * @return [type] [description]
     */
    public function getPaperById($paper_id = 0,$is_need = 0) //,$challenge_again = 0

    {
        $map['exams_paper_id'] = $paper_id;
        // $challenge_again && $map['is_del'] = 0;
        $paper = $this->where($map)->find(); //'exams_paper_id=' . $paper_id
        if ($paper) {
            $paper = $this->haddleData([$paper],$is_need)[0];
        }
        return $paper;
    }

    /**
     * 是否随机出卷
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-25
     * @return   boolean                        [description]
     */
    public function isRand($paper_id = 0)
    {
        if ($paper_id) {
            // 检验是不是后台访问或者查看试题结果页面或者查看错题试题结果页面
            if (stripos(MODULE_NAME, 'admin') !== false || ACTION_NAME == 'examsresult' || ACTION_NAME == 'showWrongList' || ACTION_NAME == 'showWrongPaper' || ACTION_NAME == 'getExamsResult') {
                return false;
            }
            return ($this->where('exams_paper_id=' . $paper_id)->getField('is_rand') == '1') ? true : false;
        }
        return false;
    }


    /**
     * 处理随机组卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2018-5-21
     * @return [type] [description]
     */
    public function doAssembly($paper)
    {
        $paper_options = unserialize($paper['paper_options']);
        // 获取试卷已有试题个数
        $map['exams_subject_id'] = $paper['exams_subject_id'];
        $map['exams_module_id']  = $paper['exams_module_id'];
        $map['is_del'] = 0;
        $paper_question = [];
        foreach ($paper_options as $k => $v) {
            $map['exams_question_type_id']       = $v['question_type'];
            $ids                                 = D('ExamsQuestion', 'exams')->where($map)->field("exams_question_id")->order("RAND()")->limit($v['count'])->select();
            $paper_question[$v['question_type']] = getSubByKey($ids, 'exams_question_id');
        }
        // 自动组题
        $data['exams_paper_id']    = $paper['exams_paper_id'];
        $data['options_type']      = $paper['paper_options'];
        $data['options_questions'] = serialize($paper_question);
        $data['questions_count']   = $paper['questions_count'];
        $data['score']             = $paper['score'];

        //试题存入临时表
        $data['exams_users_id']     = $this->mid;
        //判断是否有记录
        $where = [
            'exams_paper_id' => $data['exams_paper_id'],
            'exams_users_id' => $this->mid,
        ];
        $exams_paper_options_id = M("exams_paper_options_temporary")->where($where)->getField('exams_paper_options_id');
        if($exams_paper_options_id){
            $data['is_save'] = 0;
            $data['count'] = 0;
            $id = M("exams_paper_options_temporary")->where(['exams_paper_options_id'=>$exams_paper_options_id])->save($data);
            $data['exams_paper_options_id']   = $exams_paper_options_id;
        }else{
            $id = M("exams_paper_options_temporary")->add($data);
            $data['exams_paper_options_id']   = $id;
        }
        
        return $data;
    }
}
