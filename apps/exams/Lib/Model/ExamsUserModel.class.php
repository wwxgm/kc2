<?php
namespace App\exams\Lib\Model;

use Eduline\Model;

/**
 * 考试管理--用户考试记录模型
 * @author MartinSun<syh@sunyonghong.com>
 * @version V2.0
 */
class ExamsUserModel extends Model
{

    protected $tableName = 'exams_users';

    /**
     * 获取考试记录分页列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @param  array $map [description]
     * @param  integer $limit [description]
     * @return array [description]
     */
    public function getExamsUserPageList($map = [], $limit = 15, $mhm_id = null , $is_push = 0)
    {
        !isset($map['progress']) && $map['progress']     = 100;
        !isset($map['exams_mode']) && $map['exams_mode'] = 2;
        !isset($map['is_del']) && $map['is_del']         = 0;
        if ($map['is_del'] == -1) {
            unset($map['is_del']);
        }
        // 如果设置了不限制进度
        if ($map['progress'] == -1) {
            unset($map['progress']);
        }
        foreach ($map as $k=>$v) {
            $new_map['u.'.$k] = $v;
        }
        $map  = $new_map;
        if($is_push == 1){
            $join = (null !== $mhm_id)?'us.mhm_id='.$mhm_id.' AND ':'';
            $list = $this->join('u RIGHT JOIN '.C('DB_PREFIX').'user us ON '.$join.'us.uid=u.uid')->where($map)->field('u.*')->order('u.update_time desc')->findPage($limit);
        }else{
            $join = (null !== $mhm_id)?'p.mhm_id='.$mhm_id.' AND ':'';
            $list = $this->join('u RIGHT JOIN '.C('DB_PREFIX').'exams_paper p ON '.$join.'p.exams_paper_id=u.exams_paper_id')->where($map)->field('u.*')->order('u.update_time desc')->findPage($limit);
        }
        if ($list['data']) {
            $list['data'] = $this->haddleData($list['data']);
        }
        return $list;
    }
    /**
     * 处理数据
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-19
     * @param  [type] $data [description]
     * @return [type] [description]
     */
    protected function haddleData($data)
    {
        if (is_array($data)) {
            foreach ($data as $key => $e) {
                $data[$key]['paper_info'] = D('ExamsPaper', 'exams')->getPaperById($e['exams_paper_id']);
                // 分析答题内容
                $data[$key]['content'] = unserialize($e['content']) ?: [];
                // 计算正确率
                $data[$key]['right_rate']    = (round($e['right_count'] / ($e['right_count'] + $e['wrong_count']), 2) * 100) . '%';
                $data[$key]['examiner_data'] = unserialize($e['examiner_data']) ?: [];
                $data[$key]['right_count']   = intval($e['right_count']);
                $data[$key]['wrong_count']   = intval($e['wrong_count']);
                $data[$key]['progress']      = intval($e['progress']);
                $data[$key]['anser_time']    = intval($e['anser_time']);
                $data[$key]['score']         = intval($e['score']);
                $course_hour_info            = D('VideoSection', 'course')->findVideoSectionInfo($e['course_hour_id'], 'vid,title');
                if ($course_hour_info) {
                    $course_title               = M('zy_video')->where(['id' => $course_hour_info['vid']])->getField('video_title');
                    $course_hour_info['title']  = $course_hour_info['title'] ? ">>" . $course_hour_info['title'] : "";
                    $data[$key]['vid']          = $course_hour_info['vid'];
                    $data[$key]['course_title'] = mStr($course_title, 5) . mStr($course_hour_info['title'], 10);
                }
            }
        }
        return $data;
    }

    /**
     * 处理提交的试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-18
     * @return [type] [description]
     */
    public function doExamsPaper($data)
    {
        // 获取试卷ID
        $paper_id = intval($data['paper_id']);
        // 分析试题
        $questions      = $this->filter_array($data['user_answer']);
        $exams_users_id = isset($data['exams_users_id']) ? $data['exams_users_id'] : 0;
        $right_count    = 0;
        $wrong_count    = 0;
        $score          = 0;
        // 是否错题练习
        $wrong_paper_id = 0;
        if ($exams_users_id) {
            $wrong_paper_id = (int) $this->where(['exams_users_id' => $exams_users_id])->getField('pid') ?: 0;
        } elseif ($data['is_wrongexams'] && $data['wrongexams_temp']) {
            $wrong_paper_id = (int) $data['wrongexams_temp'];
        }
        // 获取试卷配置
        // 判断自动组卷(1)和手动组卷
        $assembly_type = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $paper_id])->getField('assembly_type');
        if ($assembly_type == 1) {
            if ($data['is_highwrong'] || $wrong_paper_id || $exams_users_id) {
                $options_test = D('ExamsPaperOptions', 'exams')->where(['exams_paper_options_id' => $data['paper_options_id']])->find();
            } else {
                $options_test = M("exams_paper_options_temporary")->where(['exams_paper_options_id' => $data['paper_options_id']])->find();
            }
            unset($options_test['exams_paper_options_id']);
            $options_type = $options_test['options_type'];
        } else {
            $options_type = D('ExamsPaperOptions', 'exams')->where('exams_paper_id=' . $paper_id)->getField('options_type');
        }

        $options_type    = unserialize($options_type);
        $scoreConfig     = array_column($options_type, 'score', 'question_type');
        $question_answer = [];
        $logs            = []; // 保存记录信息
        $status          = 1;

        foreach ($questions as $question_id => &$answer) {
            //处理含有undefined的数据
            if(is_string($answer)){
                $answer = str_replace('undefined','',$answer);
                $answer = trim($answer,',');
            }
            if(!$answer){
                unset($questions[$question_id]);
            }
            // 统一转换为数组处理
            if (is_string($answer) && stripos($answer, ',') !== false) {
                $answer = explode(',', $answer);
            } elseif (is_string($answer)) {
                $answer = [$answer];
            }
            array_push($question_answer, $question_id);
            // 获取试题信息
            $question_info = D("ExamsQuestion", 'exams')->getQuestionById($question_id);
            $is_right      = 0;
            switch ($question_info['type_info']['question_type_key']) {
                case 'radio':
                case 'judge':
                case 'multiselect':
                case 'completion':
                    // 检测正误
                    $answer_true_option = $question_info['answer_true_option'];
                    if ($answer && count($answer_true_option) == count($answer) && count(array_diff($answer_true_option, $answer)) === 0) {
                        $right_count += 1;
                        // 累计分数
                        $score += $scoreConfig[$question_info['exams_question_type_id']];
                        $is_right = 1;
                    } else {
                        $wrong_count += 1;
                    }
                    break;
                case 'essays':
                    // 存在论述题,需要审阅
                    $status = 0;
                    $wrong_count += 1;
                    break;
            }

            array_push($logs, ['exams_paper_id' => $paper_id, 'exams_question_id' => $question_id, 'is_right' => $is_right]);

        }
        unset($answer);
        // 记录所有题的ID数据
        $all_question_ids = [];
        // 已经作答的试题ID数据
        $end_questions = array_keys($questions);
        /** 检测未填题 */
        if ($data['is_highwrong'] || $wrong_paper_id == 0) {
            // 非错题练习,获取试卷所有试题进行比对
            // 判断自动组卷(1)和手动组卷
            if ($assembly_type == 1) {
                $options_questions = $options_test['options_questions'];
            } else {
                $options_questions = D('ExamsPaperOptions', 'exams')->where('exams_paper_id=' . $paper_id)->getField('options_questions');
            }
            $options_questions = unserialize($options_questions);

            //如果是高频练习单独获取试题
            if($data['is_highwrong']){
                $hw_options = json_decode(jiemi($data['hw_options']));
                //判断是否记录试题ID
                if($hw_options){
                    $ques_ids = $hw_options;
                }else{
                    $logmap['uid']            = $this->mid;
                    $logmap['is_del']         = 0;
                    $logmap['exams_paper_id'] = $paper_id;
                    $paper_list    = D("ExamsUser", 'exams')->getExamsHighLogs($logmap);
                    if(count($paper_list) == 1){
                        $ques_ids = $paper_list[0]['ques_ids'];
                    }
                }
                if($ques_ids){
                    //获取组卷的试题和高频练习试题的交集
                    foreach ($options_questions as $key => $val) {
                        $newQues_id = array_intersect($val,$ques_ids);
                        if(!$newQues_id){
                            unset($options_questions[$key]);
                        }else{
                            $options_questions[$key] = $newQues_id;
                        }
                    }
                }
            }
            foreach ($options_questions as $value) {
                $all_question_ids = array_merge($all_question_ids, $value);
                foreach ($value as $q_id) {
                    // 记录试题
                    !in_array($q_id, $end_questions) && array_push($logs, ['exams_paper_id' => $paper_id, 'exams_question_id' => $q_id, 'is_right' => 0]);
                }
            }
        } else {
            // 错题练习,获取某试卷的错题试题
            $wrongList = D("ExamsLogs", 'exams')->getWrongList($paper_id, $wrong_paper_id);
            foreach ($wrongList as $wrong) {
                $all_question_ids[] = $wrong['exams_question_id'];
                !in_array($wrong['exams_question_id'], $end_questions) && array_push($logs, ['exams_paper_id' => $paper_id, 'exams_question_id' => $wrong['exams_question_id'], 'is_right' => 0]);
            }
        }
        // 统计错题数量,错题数 = 未答题+错误试题
        $wrong_count += count(array_diff($all_question_ids, $question_answer));
        // 计算完成率
        // 答题数 / 试题总数 * 100%
        //$questions_count = count($all_question_ids); //(int) D('ExamsPaperOptions', 'exams')->where('exams_paper_id=' . $paper_id)->getField('questions_count');
        // 判断自动组卷(1)和手动组卷
        if ($assembly_type == 1) {
            $questions_count = (int) $options_test['questions_count'];
        } else {
            $questions_count = D('ExamsPaperOptions', 'exams')->where('exams_paper_id=' . $paper_id)->getField('questions_count');
        }
        $completion_rate = round(count($questions) / $questions_count, 2) * 100;
        $addData         = [
            'right_count'     => $right_count,
            'wrong_count'     => $wrong_count,
            'score'           => $score,
            'exams_paper_id'  => $paper_id,
            'content'         => serialize($questions),
            'status'          => $status,
            'uid'             => $this->mid,
            'examiner_uid'    => 0,
            'anser_time'      => intval($data['anser_time']),
            'create_time'     => time(),
            'update_time'     => time(),
            'progress'        => 100,
            'course_hour_id'  => $data['ch_id'] ?: 0,
            'exams_mode'      => intval($data['exams_mode']) ?: 2,
            'completion_rate' => $completion_rate . '%',
        ];
        //如果是高频练习需记录练习试题
        if($data['is_highwrong'] && $hw_options){
            $addData['paper_options'] = serialize($hw_options);
        }
        // 如果是继续答题,执行修改
        if (!$exams_users_id) {
            $addData['pid'] = isset($data['wrongexams_temp']) ? intval($data['wrongexams_temp']) : 0;
            $res            = $this->add($addData);
            //判断自动组卷(1)
            if ($res && $assembly_type == 1) {
                $options_data                   = $options_test;
                $options_data['exams_users_id'] = $res;
                D('ExamsPaperOptions', 'exams')->add($options_data);
            }
            // 如果添加成功、本次为考试类型且不需要人工审核，直接颁发证书
            if ($res && $status == 1 && $addData['exams_mode'] == 2) {
                // 颁发证书
                D('ExamsCert', 'exams')->createUserCert($paper_id, $this->mid, $score, $res);
            }
            // 记录试题
            D('ExamsLogs', 'exams')->addLog(['data' => $logs, 'exams_users_id' => $res]);
            if ($res && $addData['exams_mode'] == 2) {
                D("ExamsPaper", 'exams')->where('exams_paper_id=' . $paper_id)->setInc('exams_count');
            }
        } else {
            // 记录试题
            D('ExamsLogs', 'exams')->addLog(['data' => $logs, 'exams_users_id' => $exams_users_id]);
            $addData['exams_users_id'] = $exams_users_id;
            $res                       = $this->save($addData) ? $exams_users_id : 0;
        }
        // 处理学时证明
        if ( $data['ch_id'] ) {
            $sid        = $data['ch_id'];
            $last_sid   = D('VideoSection', 'course')->setTable('zy_video_section')->getLastSectionId($sid, 0, true);
            $sect_data  = M('zy_video_section')->where(['zy_video_section_id'=>$sid])->field('vid,pass_line')->find();
            if ( $last_sid == $sid && (intval($score) >= intval($sect_data['pass_line'])) ) {
                A('Video', 'course')->addCourseCert($sect_data['vid']);
            }
        }
        //添加积分操作
        $credit = M('credit_setting')->where(array('id' => 21, 'is_open' => 1))->field('id,name,score,count')->find();
        if ($credit['score'] > 0) {
            $ctype = 6;
            $note  = '参加考试获得的积分';
        }
        model('Credit')->addUserCreditRule($this->mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
        return $res;
    }

    /**
     * 处理下次在做的试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-19
     * @param  [type] $data [description]
     */
    public function addProgressExams($data)
    {
        // 获取试卷ID
        $paper_id = intval($data['paper_id']);
        //自动组卷试卷ID
        $paper_options_id = intval($data['paper_options_id']);
        // 分析试题
        $questions      = $this->filter_array($data['user_answer']);
        $exams_users_id = isset($data['exams_users_id']) ? $data['exams_users_id'] : 0;
        foreach ($questions as $question_id => &$answer) {
            // 统一转换为数组处理
            if (is_string($answer) && stripos($answer, ',') !== false) {
                $answer = explode(',', $answer);
            } elseif (is_string($answer)) {
                $answer = [$answer];
            }
        }
        unset($answer);
        // 判断是否超时
        if (!isset($data['is_timeout'])) {
            $reply_time = (int) D('ExamsPaper', 'exams')->where('exams_paper_id=' . $paper_id)->getField('reply_time') * 60;
            if ($reply_time == 0) {
                $data['is_timeout'] = 0;
            } else {
                $data['is_timeout'] = ($reply_time > intval($data['anser_time'])) ? 0 : 1;
            }
        }
        // 获取总题数
        if ($data['wrongexams_temp'] > 0) {
            // 错题总数
            $questions_count = D("ExamsLogs", 'exams')->where(['uid' => $this->mid, 'is_right' => 0, 'exams_paper_id' => $paper_id, 'exams_users_id' => $data['wrongexams_temp']])->count();
        } else {
            // 总试题数
            $questions_count = (int) D('ExamsPaperOptions', 'exams')->where('exams_paper_id=' . $paper_id)->getField('questions_count');
        }
        if ($data['is_timeout'] == 0) {
            $progress = $completion_rate = (round(count($questions) / $questions_count, 2)) * 100;
        } else {
            $progress = 100;

            $completion_rate = (round(count($questions) / $questions_count, 2)) * 100;
        }
        if (!$exams_users_id) {
            $data = [
                'right_count'     => 0,
                'wrong_count'     => 0,
                'score'           => 0,
                'exams_paper_id'  => $paper_id,
                'content'         => serialize($questions),
                'status'          => 0,
                'uid'             => $this->mid,
                'examiner_uid'    => 0,
                'anser_time'      => intval($data['anser_time']),
                'create_time'     => time(),
                'update_time'     => time(),
                'progress'        => ($progress == 100) ? 99 : $progress,
                'exams_mode'      => intval($data['exams_mode']) ?: 2,
                'completion_rate' => $completion_rate . '%',
                'pid'             => isset($data['wrongexams_temp']) ? intval($data['wrongexams_temp']) : 0,
            ];
            $res = $this->add($data);
            //判断自动组卷(1)
            $assembly_type = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $paper_id])->getField('assembly_type');
            if ($assembly_type == 1) {
                $options_data = D('ExamsPaperOptions', 'exams')->where(['exams_paper_options_id' => $paper_options_id])->find();
                unset($options_data['exams_paper_options_id']);
                if ($res) {
                    $options_data['exams_users_id'] = $res;
                    D('ExamsPaperOptions', 'exams')->add($options_data);
                }
            }
            // 记录试题
            D('ExamsLogs', 'exams')->addLog(['data' => $logs, 'exams_users_id' => $res]);
            if ($res && $data['exams_mode'] == 2) {
                D("ExamsPaper", 'exams')->where('exams_paper_id=' . $paper_id)->setInc('exams_count');
            }
            return $res;
        } else {
            $data = [
                'exams_users_id'  => $exams_users_id,
                'content'         => serialize($questions),
                'anser_time'      => intval($data['anser_time']),
                'update_time'     => time(),
                'progress'        => ($progress == 100) ? 99 : $progress,
                'completion_rate' => $completion_rate . '%',
            ];
            return $this->save($data);
        }
    }

    /**
     * 去除多维数组中的空值
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-19
     * @return mixed
     * @param $arr 目标数组
     * @param array $values 去除的值  默认 去除  '',null,false,0,'0',[]
     */
    public function filter_array(&$arr, $values = ['', null, []])
    {
        foreach ($arr as $k => $v) {
            if (is_array($v) && count($v) > 0) {
                $arr[$k] = $this->filter_array($v, $values);
            }
            foreach ($values as $value) {
                if ($v === $value) {
                    unset($arr[$k]);
                    break;
                }
            }
        }
        return $arr;
    }

    /**
     * 获取单条考试记录信息
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-19
     * @param  string $value [description]
     * @return [type] [description]
     */
    public function getExamsInfoById($id = 0)
    {
        $info = $this->where('exams_users_id=' . $id)->find();
        if ($info) {
            $info = $this->haddleData([$info])[0];
        }
        return $info;
    }

    /**
     * 根据条件获取单条考试记录
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-19
     * @param  array $map [description]
     * @return [type] [description]
     */
    public function getExamsInfoByMap($map = [])
    {
        $info = $this->where($map)->find();
        if ($info) {
            $info = $this->haddleData([$info])[0];
        }
        return $info;
    }

    /**
     * 获取排名
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-20
     * @return [type] [description]
     */
    public function getRankList($exams_users_id = 0, $count = 10)
    {
        $exams_user_data = $this->where('exams_users_id=' . $exams_users_id)->field("exams_paper_id,exams_mode")->find();
        $exams_paper_id = $exams_user_data['exams_paper_id'];
        $exams_mode     = $exams_user_data['exams_mode'];
        // 获取当前排名前$count的名次
        $prefix = C('DB_PREFIX');
        $sql    = 'SELECT *, CASE WHEN @prevRank = score THEN @curRank WHEN @prevRank := score THEN @curRank := @curRank + 1 END AS rank from ' . $prefix . 'exams_users,(SELECT @curRank := 0,@prevRank := NULL) r where exams_mode = ' . $exams_mode . ' AND exams_paper_id = ' . $exams_paper_id . ' ORDER BY score DESC,anser_time ASC LIMIT 0,' . $count;
        $list   = $this->query($sql);

        // 获取当前排名
        $sql     = 'select *,(select count(1) from ' . $prefix . 'exams_users where score > (select score from ' . $prefix . 'exams_users where exams_users_id = ' . $exams_users_id . ' order by score desc limit 1) AND exams_mode = ' . $exams_mode . ' AND exams_paper_id = ' . $exams_paper_id . ' )+1 as rank from ' . $prefix . 'exams_users where exams_users_id = ' . $exams_users_id . ';';
        $nowRank = $this->query($sql);
        //echo $sql;exit;

        return [
            'list' => $list,
            'now'  => $nowRank ? $nowRank[0] : [],
        ];
    }

    /**
     * 是否超过考试次数限制
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-26
     * @param  integer $paper_id [description]
     * @param  integer $exams_limit [description]
     * @return boolean [description]
     */
    public function isLimit($paper_id = 0, $exams_limit = 0)
    {
        if ($exams_limit == 0) {
            return false;
        }

        return (int) $this->where(['uid' => $this->mid, 'exams_mode' => 2, 'exams_paper_id' => $paper_id, 'pid' => 0])->count() >= $exams_limit ? true : false;
    }

    /**
     * 获取平均分信息
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-21
     * @param    integer                        $paper_id       [description]
     * @param    integer                        $exams_users_id [description]
     * @return   [type]                                         [description]
     */
    public function getAvgInfo($exams_users_id = 0)
    {
        $info = $this->where('exams_users_id=' . $exams_users_id)->field(['exams_paper_id', 'exams_mode', 'score'])->find();
        // 获取平均分
        $map = ['exams_paper_id' => $info['exams_paper_id'], 'exams_mode' => $info['exams_mode']];
        $avg = $this->where($map)->avg("score");
        // 查询总人数
        $total_count = $this->where($map)->count();
        // 获取低于当前得分的有多少人
        $map['score'] = ['lt', $info['score']];
        $count        = $this->where($map)->count();
        return [
            'avg'            => round($avg, 2),
            'transcend_rate' => ((round($count / $total_count, 2)) * 100) . '%',
        ];
    }

    /**
     * 根据考试记录信息获取高频练习试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2019-11-12
     * @param  array $map [description]
     * @return [type] [description]
     */
    public function getExamsHighLogs($map)
    {
        $list      = $this->where($map)->field('distinct exams_paper_id')->order('exams_paper_id DESC')->findAll();
        if(!$list){
            return false;
        }
        //获取错题次数配置
        $err_count = model('Xdata')->get('exams_AdminPaper:config')['error_count'];
        if(!$err_count){
            return false;
        }
        //获取论述题ID
        $ques_type_id = M("exams_question_type")->where("question_type_key='essays'")->field('exams_question_type_id')->findAll();
        $ques_type_id = getSubByKey($ques_type_id,'exams_question_type_id');

        //处理数据
        foreach ($list as $key => $value) {
            //查询错题记录
            $logs_list = D("ExamsLogs", 'exams')->field('count(exams_question_id) as count,exams_question_id')->where(['uid'=>$map['uid'],'is_right'=>0,'exams_paper_id'=>$value['exams_paper_id']])->group('exams_question_id')->order('exams_question_id asc')->findAll();
            if(!$logs_list){
                unset($list[$key]);
                continue;
            }else{
                //获取试题ID
                foreach ($logs_list as $k => $val) {
                    //判断是否满足次数
                    if($val['count'] < $err_count){
                        unset($logs_list[$k]);
                        continue;
                    }
                    //判断是否为连错
                    $logs_ids = D("ExamsLogs", 'exams')->where(['uid'=>$map['uid'],'exams_paper_id'=>$value['exams_paper_id'],'exams_question_id'=>$val['exams_question_id']])->field('exams_logs_id')->order('update_time DESC')->limit($err_count+1)->findAll();
                    $logs_ids = getSubByKey($logs_ids,'exams_logs_id');
                    $exams_is_right = D("ExamsLogs", 'exams')->where(['exams_logs_id'=>['in',$logs_ids],'is_right'=>1])->getField('exams_logs_id');
                    if($exams_is_right){
                        unset($logs_list[$k]);
                        continue;
                    }
                    //判断是否为论述题
                    $type_id = D("ExamsQuestion", 'exams')->where(['exams_question_id'=>$val['exams_question_id']])->getField('exams_question_type_id');
                    if(in_array($type_id,$ques_type_id)){
                        unset($logs_list[$k]);
                        continue;
                    }
                }
                unset($val);
                //获取满足条件的试题
                if(count($logs_list) == 0){
                    unset($list[$key]);
                    continue;
                }else{
                    $list[$key]['ques_ids'] = getSubByKey($logs_list,'exams_question_id');
                }
            }
            
        }
        unset($value);

        return $list;
    }
}
