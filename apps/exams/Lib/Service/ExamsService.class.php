<?php
namespace App\exams\Lib\Service;

use Eduline\Service;

/**
 * api接口-考试系统Api
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class ExamsService extends Service
{

    /**
     * 获取考试模块列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-01
     * @return [type] [description]
     */
    public function moudles()
    {
        $map = [];
        if(OPEN_SCHOOL){
            //如果是机构--只查询机构内容
            if($this->mhm_id){
                $map['mhm_id']  = $this->mhm_id;;
            }else{
                $map['mhm_id']  = 0;
            }
        }
        $module = M('exams_module')->where($map)->order("sort DESC")->select();
        foreach ($module as $key => $value) {
            $module[$key]['icon']            = $value['icon'] ? getImageUrlByAttachId($value['icon']) : '';
            $module[$key]['exams_module_id'] = intval($value['exams_module_id']);
            $module[$key]['is_practice']     = intval($value['is_practice']);
            $module[$key]['btn_text']        = $value['btn_text'] ?: '开始考试';
            unset($module[$key]['sort'], $module[$key]['pid']);
        }

        return $this->parseToData($module ?: [], 1, '获取成功', 200);
    }

    /**
     * 获取专业分类
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-01
     * @return [type] [description]
     */
    public function getCategory()
    {
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $isMhm  = 1;
            $mhm_id = $this->mhm_id;
        }else{
            $isMhm  = -1;
            $mhm_id = 0;
        }
        $cate = model('CategoryTree')->setTable('exams_subject')->getNetworkList(0,1,$isMhm,$mhm_id);
        $data = $this->parseSubjectCategory($cate);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }
    /**
     * 解析专业分类数据
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-01
     * @param  [type] $data [description]
     * @return [type] [description]
     */
    protected function parseSubjectCategory($data)
    {
        $list = [];
        if (is_array($data) && $data) {

            foreach ($data as $value) {
                $item = [
                    'subject_id' => intval($value['id']),
                    'title'      => $value['title'],
                ];
                if ($value['child']) {
                    $childs                   = $this->parseSubjectCategory($value['child']);
                    $childs && $item['child'] = $childs;
                }
                array_push($list, $item);
            }
        }
        return $list;
    }

    /**
     * 获取试卷列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-01
     * @return [type] [description]
     */
    public function getPaperList()
    {
        //如果是机构--只查询机构内容
        $mhm_id = $this->mhm_id ?: 0;
        $map['_string'] = '(`start_time` <= ' . time() . ' OR `start_time` = 0) AND (`end_time` >= ' . time() . ' OR `end_time` = 0) AND mhm_id='.$mhm_id;
        // 试题模块
        $module_id                            = $this->module_id;
        $module_id && $map['exams_module_id'] = $module_id;
        // 试题专业分类
        $cateId = intval($this->subject_id);
        if ($cateId) {
            $ids = model('CategoryTree')->setTable('exams_subject')->getSubCateIdByPid($cateId);
            array_unshift($ids, $cateId);
        }
        $ids && $map['exams_subject_id'] = ['in', $ids];
        // 试题难度
        $level                  = $this->level ? ['in', $this->level] : '';
        $level && $map['level'] = $level;
        // 排序方式
        $order = in_array($this->order, ['default', 'new', 'hot']) ? $this->order : 'default';
        // 查询数据
        $list = D('ExamsPaper', 'exams')->getPaperPageList($map, $this->count, $order, true);
        foreach ($list['data'] as &$v) {
            //判断是否需要购买 （管理员）
            $is_buy = M('exams_paper_order')->where(['uid'=>$this->mid,'paper_id'=>$v['exams_paper_id']])->getField('pay_status');
            if (is_admin($this->mid) || $is_buy == 3 || $is_buy == 4 || $is_buy == 6) {
                $v['is_buy'] = 1;
            }else{
                $v['is_buy'] = 0;
            }
        }
        unset($v);
        if ($list['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }

        return $this->parseToData($list['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * 获取试卷内容
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-03
     * @return [type] [description]
     */
    public function getPaperInfo()
    {

        // 获取试卷ID
        $paper_id = intval($this->paper_id);
        // 获取试卷信息
        $paper = D("ExamsPaper", 'exams')->getPaperById($paper_id,1);
        if (!$paper) {
            return $this->parseToData(['error_code' => 404], 0, '暂无该试卷信息', 200);
        }
        // 检测该用试卷是否有考试次数限制
        if ($this->exams_type == 2 && $paper['exams_limit'] > 0) {
            // 查询用户考试次数
            if (D("ExamsUser", 'exams')->setLoginMid($this->mid)->isLimit($paper_id, $paper['exams_limit'])) {
                return $this->parseToData(['error_code' => 409], 0, '你已超过该考试允许参考的最大次数', 200);
            }
        }

        $temp_id  = isset($this->data['exams_users_id']) ? intval($this->exams_users_id) : 0;
        // 获取试卷试题等信息
        if($paper['assembly_type'] == 1){
            // 是否继续作答
            if(!$temp_id){
                $paper_options = D("ExamsPaper", 'exams')->doAssembly($paper);
            }else{
                $paper_options = D('ExamsPaperOptions', 'exams')->where(['exams_users_id'=>$temp_id])->find();
            }
            $paper['paper_options'] = D('ExamsPaperOptions', 'exams')->getPaperOptionsData($paper_options) ?: (object) [];
            if(!$paper['paper_options']['options_type']){
                $paper['paper_options']['options_type'] = [];
            }
        }else{
            $paper['paper_options'] = D('ExamsPaperOptions', 'exams')->getPaperOptionsById($paper_id) ?: (object) [];
        }
        // 是否继续作答
        $tempData = [];
        //$temp_id  = isset($this->data['exams_users_id']) ? intval($this->exams_users_id) : 0;
        if ($temp_id) {
            // 查询记录
            $map['exams_users_id'] = $temp_id;
            $map['uid']            = $this->mid;
            //$map['exams_mode']     = ($this->exams_type == 1) ? 1 : 2;
            $tempData = D('ExamsUser', 'exams')->getExamsInfoByMap($map) ?: [];
            if ($tempData) {
                $user_answer_temp = [];
                foreach ($tempData['content'] as $question_id => $answer) {
                    $ans = [];
                    if ($answer) {
                        foreach ($answer as $key => $value) {
                            $ans[] = ['answer_key' => $key, 'answer_value' => $value];
                        }
                    }
                    $item = [
                        'exams_question_id' => $question_id,
                        'user_answer'       => $ans,
                    ];
                    array_push($user_answer_temp, $item);
                    unset($ans, $item);
                }

                $paper['user_answer_temp'] = $user_answer_temp;
                $paper['anser_time']       = intval($tempData['anser_time']);
                $paper['exams_users_id']   = intval($tempData['exams_users_id']);

                // 父级错题--当本次的答题试题
                if ($tempData['pid'] > 0) {

                    // 获取错误的答题记录
                    $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $tempData['pid']);
                    $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
                    $new_options             = [];
                    foreach ($paper['paper_options']['options_questions_data'] as $type_id => $list) {
                        foreach ($list as $question) {
                            in_array($question['exams_question_id'], $wrongList) && $new_options[$type_id][] = $question;
                        }
                    }
                    $paper['paper_options']['questions_count']        = count($wrongList);
                    $paper['paper_options']['options_questions_data'] = $new_options;
                    // 重置options_type值
                    $options_type = [];
                    foreach ($paper['paper_options']['options_type'] as $key => $value) {
                        if (array_key_exists($value['question_type'], $new_options)) {
                            $options_type[] = $value;
                        }
                    }
                    $paper['paper_options']['options_type'] = $options_type;
                }
                unset($tempData);
            }

        }

        $paper['wrong_exams_users_id'] = $temp_id;

        return $this->parseToData($paper, 1, '获取成功', 200);
    }

    /**
     * 收藏与取消收藏试题
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-03
     * @return [type] [description]
     */
    public function collect()
    {
        $action                    = ($this->action == '1') ? 1 : 0;
        $data['uid']               = intval($this->mid);
        $data['source_id']         = intval($this->source_id);
        $data['source_table_name'] = 'exams_question';
        // 收藏
        $mod = D('ZyCollection', 'classroom');
        if ($action === 1) {
            $data['ctime'] = time();
            if ($mod->addcollection($data)) {
                return $this->parseToData(['source_id' => $data['source_id']], 1, '收藏成功', 200);
            }
        } else {
            if ($mod->delcollection($data['source_id'], $data['source_table_name'], $data['uid'])) {
                return $this->parseToData(['source_id' => $data['source_id']], 1, '取消收藏成功', 200);
            }
        }

        return $this->parseToData(['error_code' => 409], 0, $mod->getError(), 200);
    }

    /**
     * 处理提交的试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-03
     * @return [type] [description]
     */
    public function doExams()
    {
        if(!$this->paper_id) return $this->parseToData(['error_code' => 422], 0, '未获取到试卷信息', 200);
        $data = [
            'paper_id'       => intval($this->paper_id),
            'user_answer'    => $this->user_answer,
            'anser_time'     => intval($this->anser_time),
            'exams_mode'     => intval($this->exams_type),
            'exams_users_id' => isset($this->data['exams_users_id']) ? intval($this->exams_users_id) : 0,
            'paper_options_id' => intval($this->paper_options_id),
        ];
        // 检测是否错题再练
        if ($data['exams_users_id'] == 0 && isset($this->data['wrong_exams_users_id'])) {
            $data['is_wrongexams']   = 1;
            $data['wrongexams_temp'] = intval($this->wrong_exams_users_id);
            $data['exams_mode']      = 3; // 强制更改考试类型为 错题再练标识
        }
        if (D("ExamsUser", 'exams')->setLoginMid($this->mid)->doExamsPaper($data)) {
            return $this->parseToData(['paper_id' => $data['paper_id']], 1, '提交成功,请等待结果', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '提交处理失败,请重新尝试', 200);
        }
    }

    /**
     * 处理下次再做的试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-03
     * @return [type] [description]
     */
    public function doProgressExams()
    {
        if(!$this->paper_id) return $this->parseToData(['error_code' => 422], 0, '未获取到试卷信息', 200);
        $data = [
            'paper_id'       => intval($this->paper_id),
            'user_answer'    => $this->user_answer,
            'anser_time'     => intval($this->anser_time),
            'exams_mode'     => intval($this->exams_type),
            'exams_users_id' => isset($this->data['exams_users_id']) ? intval($this->exams_users_id) : 0,
            'paper_options_id' => intval($this->paper_options_id),
        ];
        // 检测是否错题再练
        if ($data['exams_users_id'] == 0 && isset($this->data['wrong_exams_users_id'])) {
            $data['is_wrongexams']   = 1;
            $data['wrongexams_temp'] = intval($this->wrong_exams_users_id);
            $data['exams_mode']      = 3; // 强制更改考试类型为 错题再练标识
        }
        if (D("ExamsUser", 'exams')->setLoginMid($this->mid)->addProgressExams($data)) {
            return $this->parseToData(['paper_id' => $data['paper_id']], 1, '保存成功,下次可继续做题', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '保存失败,请重新尝试', 200);
        }
    }

    /**
     * 考试记录
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-06
     * @return [type] [description]
     */
    public function examsLog()
    {
        // 类型 1:练习记录  2:考试记录  3: 错题记录
        $exams_mode     = intval($this->log_type);
        $map['uid']     = $this->mid;
        //$map['is_del']  = -1;
        switch ($exams_mode) {
            case '2':
                // 考试记录
                $map['progress']   = -1;
                $map['exams_mode'] = 2;
                $list              = D("ExamsUser", 'exams')->getExamsUserPageList($map, $this->count);
                break;
            case '3':
                // 错题记录
                // 进度为100%的试卷
                $map['progress'] = 100;
                // 错题数大于0
                $map['wrong_count'] = ['gt', 0];
                $map['exams_mode']  = ['in', '1,2,3'];
                $list               = D("ExamsUser", 'exams')->getExamsUserPageList($map, $this->count);
                break;
            default:
                // 练习记录
                $map['progress']   = -1;
                $map['exams_mode'] = ['in', '1,3'];
                $list              = D("ExamsUser", 'exams')->getExamsUserPageList($map, $this->count);
                break;
        }
        if ($list['gtLastPage'] === true || !$list['data']) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        foreach ($list['data'] as &$v) {
            $v['exams_users_id'] = intval($v['exams_users_id']);
            $v['exams_paper_id'] = intval($v['exams_paper_id']);
            $v['status']         = intval($v['status']);
        }
        unset($v);
        return $this->parseToData($list['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * 删除考试记录
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-06
     * @return [type] [description]
     */
    public function deleteExamsLog()
    {
        $temp_id = intval($this->exams_users_id);
        if ($temp_id) {
            if (D('ExamsUser', 'exams')->where(['uid' => $this->mid, 'exams_users_id' => $temp_id])->save(['is_del' => 1])) {
                return $this->parseToData(['exams_users_id' => $temp_id], 1, '删除成功', 200);
            }
        }
        return $this->parseToData(['error_code' => 409], 0, '删除失败,请重新尝试', 200);
    }

    /**
     * 收藏列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-06
     * @return [type] [description]
     */
    public function getCollectList()
    {
        // 题目收藏
        $list = D("ZyCollection", 'classroom')->where(['source_table_name' => 'exams_question', 'uid' => $this->mid])->findpage($this->count);
        if ($list['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        if ($list['data']) {
            $mod = D("ExamsQuestion", 'exams');
            foreach ($list['data'] as &$value) {
                $value['question_info'] = $mod->getQuestionById($value['source_id']);
            }
            unset($value);
        }

        return $this->parseToData($list['data'] ?: [], 1, '获取成功', 200);
    }


    /**
     * 查看错题试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-06
     * @param  string $value [description]
     * @return [type] [description]
     */
    public function showWrongList()
    {
        // 获取试卷ID
        $paper_id = intval($this->paper_id);
        // 获取试卷信息
        $paper = D("ExamsPaper", 'exams')->getPaperById($paper_id);
        if ($paper) {
            // 获取试卷试题等信息
            // 判断自动组卷(1)和手动组卷
            $mod                 = D('ExamsPaperOptions', 'exams');
            $temp_id             = intval($this->exams_users_id);
            if($paper['assembly_type'] == 1){
                $mod->exams_users_id = $temp_id;
            }
            $paper_options       = $mod->getPaperOptionsById($paper_id);
            // 查询记录
            //$temp_id               = intval($this->exams_users_id);
            $map['exams_users_id'] = $temp_id;
            $map['uid']            = $this->mid;
            $answerData            = D('ExamsUser', 'exams')->getExamsInfoByMap($map);
            // 获取错误的答题记录
            $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $temp_id);
            $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
            $new_options             = [];
            foreach ($paper_options['options_questions_data'] as $type_id => $list) {
                foreach ($list as $question) {
                    in_array($question['exams_question_id'], $wrongList) && $new_options[$type_id][] = $question;
                }
            }
            // 删除无用的数据
            unset($paper_options['options_questions']);
            $paper_options['options_questions_data'] = $new_options;
            // 重置options_type值
            $options_type = [];
            foreach ($paper_options['options_type'] as $key => $value) {
                if (array_key_exists($value['question_type'], $new_options)) {
                    $options_type[] = $value;
                }
            }
            $paper_options['options_type'] = $options_type;
            $data                          = $paper;
            //$data['paper_info']    = $answerData['paper_info'];
            $data['paper_options'] = $paper_options;
            // 组装用户作答数据
            $user_answer_data = [];
            foreach ($answerData['content'] as $question_id => $answer) {
                $ans = [];
                if ($answer) {
                    foreach ($answer as $key => $value) {
                        $ans[] = ['answer_key' => $key, 'answer_value' => $value];
                    }
                }
                $item = [
                    'exams_question_id' => $question_id,
                    'user_answer'       => $ans ?: [],
                ];
                array_push($user_answer_data, $item);
                unset($ans, $item);
            }
            $answerData['content'] = $user_answer_data;
            unset($answerData['paper_info']);
            $data['exams_user_info'] = $answerData;
            return $this->parseToData($data, 1, '获取成功', 200);
        }
        return $this->parseToData(['error_code' => 404], 0, '未获取到试卷信息', 200);

    }

    /**
     * 错题再练
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-06
     * @return [type] [description]
     */
    public function wrongExams()
    {
        // 获取试卷ID
        $paper_id = intval($this->paper_id);
        // 获取试卷信息
        $paper = D("ExamsPaper", 'exams')->getPaperById($paper_id);
        if (!$paper) {
            return $this->parseToData(['error_code' => 404], 0, '暂无该试卷信息', 200);
        }
        // 获取试卷试题等信息
        // 判断自动组卷(1)和手动组卷
        $mod                     = D('ExamsPaperOptions', 'exams');
        $temp_id                 = intval($this->exams_users_id);
        if($paper['assembly_type'] == 1){
            $mod->exams_users_id = $temp_id;
        }
        $paper_options           = $mod->getPaperOptionsById($paper_id);
        // 获取错误的答题记录
        //$temp_id                 = intval($this->exams_users_id);
        $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $temp_id);
        $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
        $new_options             = [];
        foreach ($paper_options['options_questions_data'] as $type_id => $list) {
            foreach ($list as $question) {
                in_array($question['exams_question_id'], $wrongList) && $new_options[$type_id][] = $question;
            }
        }
        // 删除无用的数据
        unset($paper_options['options_questions']);
        $paper_options['options_questions_data'] = $new_options;
        // 重置options_type值
        $options_type = [];
        foreach ($paper_options['options_type'] as $key => $value) {
            if (array_key_exists($value['question_type'], $new_options)) {
                $options_type[] = $value;
            }
        }
        $paper_options['options_type'] = $options_type;
        $paper['paper_options']        = $paper_options;
        $paper['wrong_exams_users_id'] = $temp_id;
        return $this->parseToData($paper, 1, '获取成功', 200);
    }

    /**
     * 获取考试结果
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-21
     * @return   [type]                         [description]
     */
    public function getExamsResult()
    {
        // 获取试卷ID
        $paper_id = intval($this->paper_id);
        // 获取试卷信息
        $paper = D("ExamsPaper", 'exams')->getPaperById($paper_id);
        if (!$paper) {
            return $this->parseToData(['error_code' => 404], 0, '暂无该试卷信息', 200);
        }

        // 获取试卷试题等信息
        // 判断自动组卷(1)和手动组卷
        $mod                 = D('ExamsPaperOptions', 'exams');
        $temp_id             = intval($this->exams_users_id);
        if($paper['assembly_type'] == 1){
            $mod->exams_users_id = $temp_id;
        }
        $paper_options       = $mod->getPaperOptionsById($paper_id);
        // 查询记录
        //$temp_id               = intval($this->exams_users_id);
        $map['exams_users_id'] = $temp_id;
        $map['uid']            = $this->mid;
        $answerData            = D('ExamsUser', 'exams')->getExamsInfoByMap($map);
        // 父级错题--当本次的答题试题
        if ($answerData['pid'] > 0) {

            // 获取错误的答题记录
            $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $answerData['pid']);
            $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
            $new_options             = [];
            foreach ($paper_options['options_questions_data'] as $type_id => $list) {
                foreach ($list as $question) {
                    in_array($question['exams_question_id'], $wrongList) && $new_options[$type_id][] = $question;
                }
            }

            $paper_options['options_questions_data'] = $new_options;
            // 重置options_type值
            $options_type = [];
            foreach ($paper_options['options_type'] as $key => $value) {
                if (array_key_exists($value['question_type'], $new_options)) {
                    $options_type[] = $value;
                }
            }
            $paper_options['options_type'] = $options_type;
        }
        // 删除无用的数据
        unset($paper_options['options_questions']);
        // 获取当前试卷错误的答题记录
        $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $temp_id);
        $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
        // 返回数据
        $data                  = $paper;
        $data['paper_options'] = $paper_options;
        // 组装用户作答数据
        $user_answer_data = [];
        foreach ($answerData['content'] as $question_id => $answer) {
            $ans = [];
            if ($answer) {
                foreach ($answer as $key => $value) {
                    $ans[] = ['answer_key' => $key, 'answer_value' => $value];
                }
            }
            $item = [
                'exams_question_id' => $question_id,
                'user_answer'       => $ans ?: [],
                'is_right'          => in_array($question_id, $wrongList) ? 0 : 1,
            ];
            array_push($user_answer_data, $item);
            unset($ans, $item);
        }
        $answerData['content'] = $user_answer_data;
        unset($answerData['paper_info']);
        $data['exams_user_info'] = $answerData;
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * 获取考试排名
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-21
     */
    public function getExamsRank()
    {
        $temp_id = intval($this->exams_users_id);
        $count   = isset($this->data['count']) ? intval($this->count) : 10;
        // 计算排名
        $rank     = D('ExamsUser', 'exams')->getRankList($temp_id, $count);
        $rankInfo = [
            'list' => [],
            'now'  => [
                'uid'         => intval($rank['now']['uid']),
                'username'    => getUsername($rank['now']['uid']),
                'userface'    => getUserFace($rank['now']['uid'], 'm'),
                'score'       => $rank['now']['score'],
                'rank_nomber' => intval($rank['now']['rank']),
                'anser_time'  => intval($rank['now']['anser_time']),
            ],
            'avg'  => D('ExamsUser', 'exams')->getAvgInfo($temp_id),
        ];
        foreach ($rank['list'] as $num => $v) {
            $rankInfo['list'][] = [
                'uid'         => intval($v['uid']),
                'username'    => getUsername($v['uid']),
                'userface'    => getUserFace($v['uid'], 'm'),
                'score'       => $v['score'],
                'rank_nomber' => $num + 1,
                'anser_time'  => intval($v['anser_time']),
            ];
        }
        return $this->parseToData($rankInfo, 1, '获取成功', 200);
    }

    /*
     *  考试支付（支付宝、微信、余额）
     */
    public function buyExams()
    {
        $post     = $this->data;
        $paper_id = $post['paper_id']; // 商品id
        $uid      = $this->mid;
        $pay      = $post['pay'];

        if (!$paper_id) {
            return $this->parseToData(['error_code' => 400], 0, '请选择要购买的试卷', 200);
        }

        $pay_status = (int) M('exams_paper_order')->where(array('uid' => intval($this->mid), 'paper_id' => $paper_id))->getField('pay_status');
        if ($pay_status === 3) {
            return $this->parseToData(['error_code' => 409], 0, '该试卷你已经购买,无需重复购买', 200);
        } else if ($pay_status == 4) {
            return $this->parseToData(['error_code' => 409], 0, '该试卷正在申请退款', 200);
        }

        $data = D('ExamsPaper', 'exams')->where(array('exams_paper_id' => $paper_id))->find();
        //需要付费
        if ($data['price'] > 0) {
            $money = $data['price'];
            $order = M('exams_paper_order');
            $re = D('ZyRecharge', 'classroom');
            if ($pay == 'lcnpay') {
                //余额支付前校验余额
                $res = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $money);
                if (!$res) {
                    return $this->parseToData(['error_code' => 409], 0, '你的余额不足，请及时充值', 200);
                }
            }
            
            $pay_pass_num = thirdpartyOrderNum();

            //测试实际记录金额
            $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
            if ($tpay_switch['tpay_switch'] && $pay != 'lcnpay') {
                $money = '0.01';
            }

            //生成状态为未支付的订单数据
            $data_order  = array(
                'uid'          => $this->mid,
                'paper_id'     => $paper_id,
                'ctime'        => time(),
                'is_del'       => 0,
                'pay_status'   => 1,
                'mhm_id'       => $data['mhm_id'] ?: 0, 
                'pay_type'     => $pay,
                'pay_price'    => $money,
            );
            $map = ['uid'=>$this->mid,'paper_id'=>$paper_id];
            $order_id    = $order->where($map)->getField('id');
            if ($order_id) {
                $id = $order->where($map)->save($data_order);
            } else {
                $id = $order->add($data_order);
            }
            if (!$id) {
                return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);                
            }

            //购买订单生成成功
            $title = "考试:" . $data['exams_paper_title'];
            $pay_id = $re->addRechange(array(
                'uid'          => $this->mid,
                'type'         => 1,
                'money'        => $money,
                'note'         => "{$this->site['site_keyword']}在线教育-购买{$title}",
                'pay_type'     => $pay == 'wxpay' ? 'app_wxpay' : $pay,
                'pay_pass_num' => $pay_pass_num,
            ));
            if (!$pay_id) {
                return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);
            }

            $pay_for           = in_array($pay, array('alipay', 'wxpay', 'lcnpay')) ? [$pay] : ['alipay', 'wxpay', 'lcnpay'];
            foreach ($pay_for as $p) {
                switch ($p) {
                    case "alipay":
                        $pay_data['alipay'] = $this->alipay(array(
                            'vid'          => $paper_id,
                            'vtype'        => 'exams',
                            'out_trade_no' => $pay_pass_num,
                            'total_fee'    => $money,
                            'subject'      => "{$this->site['site_keyword']}在线教育-购买{$title}",
                        ), "exams");
                        break;
                    case "wxpay":
                        $pay_data['wxpay'] = $this->wxpay([
                            'subject'      => "{$this->site['site_keyword']}在线教育-购买{$title}",
                            'total_fee'    => $money * 100,
                            'out_trade_no' => $pay_pass_num,
                            'vid'          => $paper_id,
                            'vtype'        => 'exams',
                        ], 'exams');
                        break;
                    case "lcnpay":
                        $res = $this->lcnpay([
                            'vid'          => $paper_id,
                            'total_fee'    => $money,
                            'out_trade_no' => $pay_pass_num,
                            'vtype'        => 'exams',
                            'subject'      => "{$this->site['site_keyword']}在线教育-购买{$title}",
                        ], 'exams');
                        if ($res === true) {
                            return $this->parseToData((object) [], 1, '购买成功', 200);
                        } else {
                            return $this->parseToData(['error_code' => 409], 0, $res, 200);
                        }
                        break;
                }
            }
            return $this->parseToData($pay_data, 1, '请继续支付', 200); 
        }
    }

}
