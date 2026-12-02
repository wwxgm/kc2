<?php
namespace App\exams\Lib\Action;

use Eduline\Action;
/**
 * 考试系统
 * 首页
 * @author MartinSun<syh@sunyonghong.com>
 * @version V2.0
 */
class IndexAction extends Action
{

    /**
     * 考试系统首页
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return [type] [description]
     */
    public function index()
    {
        //加载首页头部轮播广告位
        if ($this->is_pc) {
        }else{
            $ad_map = array('is_active' => 1, 'display_type' => 3, 'place' => 27);
        }
        $ad_list = M('ad')->where($ad_map)->order('display_order DESC')->find();
        $ad_list = unserialize($ad_list['content']);

        if (isset($_GET['squery'])) {
            $this->paper();
            exit;
        }
        $map = [];
        if(OPEN_SCHOOL){
            if($_GET['id']){
                $map['mhm_id']  = $_GET['id'];
            }else{
                $map['mhm_id']  = 0;
            }
        }
        $module = M('exams_module')->where($map)->order("sort DESC")->select();

        $this->assign('ad_list', $ad_list);
        $this->assign('module', $module);
        $this->display();
    }
    /**
     * 试卷列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-18
     * @return [type] [description]
     */
    public function paper()
    {
        // 试题版块;
        $module_id = $_GET['module_id'];
        // 排序方式
        $order = in_array($_GET['order'], ['default', 'new', 'hot']) ? $_GET['order'] : 'default';
        // 分析参数,取得专业ID,以及分类显示
        if ($_GET['c']) {
            $cateId = intval($_GET['c']);
        } else {
            $map    = parse_params_map();
            $cateId = intval($map['c']);
        }
        //机构前台试卷显示配置
        $exams_config = model('Xdata')->get('exams_AdminPaper:config')['push_school'];
        if($exams_config == 1 && $this->mhm_id){
            $this->mhm_id  = 0;
        }

        if ($this->is_pc) {
            $selCate = model('CategoryTree')->setTable('exams_subject')->getSelectData($cateId, $this->mhm_id);

            $config = [
                'type'   => 'exams',
                'params' => ['c'],
            ];
            $selCate = showCatetreeForHtml($selCate, $config, 'id', $cateId);
            $this->assign('selcate', $selCate);
        } else {
            $cateData = model('CategoryTree')->setTable('exams_subject')->getNetworkList(0,0,1,$this->mhm_id);
            $this->assign('cateData', $cateData);
        }
        // 试题难度
        $level = $_GET['level'] ? ['in', $_GET['level']] : '';
        // 设置按钮显示文字
        $exams_module = M('exams_module')->where('exams_module_id=' . $module_id)->find();
        $this->assign('exams_module', $exams_module);
        // 获取数据
        $where                                  = ['mhm_id'=>$this->mhm_id];
        $module_id && $where['exams_module_id'] = $module_id;
        if ($cateId) {
            $ids = model('CategoryTree')->setTable('exams_subject')->getSubCateIdByPid($cateId, 'sort desc', false, $this->mhm_id);
            array_unshift($ids, $cateId);
        }
        $ids && $where['exams_subject_id'] = ['in', $ids];
        $level && $where['level']          = $level;
        $where['_string']                  = '(`start_time` <= ' . time() . ' OR `start_time` = 0) AND (`end_time` >= ' . time() . ' OR `end_time` = 0)';
        $search = t($_GET['search']);
        if($search){
            $where['exams_paper_title'] = array('like' , '%'.$search.'%');
            $this->assign('search', $search);
        }
        $list = D('ExamsPaper', 'exams')->getPaperPageList($where, 16, $order, true);
        foreach ($list['data'] as &$v) {
            $v['paper_options'] = D('ExamsPaperOptions', 'exams')->where(['exams_paper_id'=>$v['exams_paper_id']])->field('questions_count,score')->find();//getPaperOptionsById($v['exams_paper_id']);
            //判断是否需要购买 （管理员）
            $is_buy = M('exams_paper_order')->where(['uid'=>$this->mid,'paper_id'=>$v['exams_paper_id']])->getField('pay_status');
            if (is_admin($this->mid) || $is_buy == 3 || $is_buy == 4 || $is_buy == 6) {
                $v['is_buy'] = 1;
            }
        }
        unset($v);
        //获取试题难度
        $exams_difficult = M('exams_difficult')->where(['mhm_id'=>$this->mhm_id])->findAll();

        $this->assign('list', $list);
        $this->assign('exams_difficult', $exams_difficult);
        // 因页面上此参数使用位置较多,直接传递变量
        $this->assign('level', $_GET['level']);
        $this->assign('order', $order);
        $this->assign('module_id', $module_id);
        $this->assign('exams_subject_id', $cateId);
        if (isAjax()) {
            $html = $this->fetch('paper_list_ajax');
            echo json_encode(['status' => 1, 'data' => ['html' => $html]]);exit;
        }
        $this->display('paper_list');
    }

    /**
     * @name 获取考试支付链接
     * 2018-07-05
     */
    public function getPayUrl()
    {
        $paper_id   = intval($_POST['paper_id']);

        if(!$paper_id){
            exit(json_encode(array('status' => '0', 'message' => '参数错误，请重试！')));
        }
        $data = jiami("{$paper_id},exams");
        $pay_url = U('exams/Index/pay',['vst'=>$data]);

        exit(json_encode(array('status' => '1', 'data' => $pay_url)));
    }

    /**
     *@name 考试订单支付
     * 2018-07-04
     */
    public function pay()
    {
        $pay_config = model('Xdata')->get("admin_Config:payConfig");

        //支付方式处理
        $payopt       = ['支付宝支付' => 'alipay', '微信支付' => 'wxpay', '余额支付' => 'lcnpay'];
        $payConfigKey = [];
        foreach ($pay_config['pay'] as $k => $v) {
            array_search($v, $payopt) && $payConfigKey[array_search($v, $payopt)] = $v;
        }

        if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') && in_array('wxpay',$pay_config['pay'])) {
            model('WxPay')->getWxUserInfo($_GET['code'], SITE_URL . '/pay/exams_' . $_GET['vst'] . '.html');
        }

        $vst = jiemi($_GET['vst']);
        $vst = explode(',',$vst);
        $uid      = intval($this->mid);
        $paper_id = $vst[0];
        //获取考试详情
        $data = D('ExamsPaper', 'exams')->getPaperById($paper_id);

        if (!$data['exams_paper_id']) {
            $this->assign('jumpUrl', U('exams/Index/index'));
            $this->error('该试卷不存在!');
        }
        
        if ($this->is_wap && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
            $this->assign('is_wx', true);
        }

        //用户余额
        $account_balance = M('zy_learncoin')->where('uid = ' . $this->mid)->getField('balance');
        $account_balance = $account_balance ? floatval($account_balance) : 0.00;

        $this->assign('account_balance', $account_balance);
        $this->assign('payConfig',$pay_config['pay']);
        $this->assign('payWay', $payConfigKey);
        $this->assign($data);
        $this->display();
    }

    /**
     * 参与考试
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-18
     * @return [type] [description]
     */
    public function examsroom()
    {
        //是否修改地址栏id
        if (!$_SERVER['HTTP_REFERER']) {
            $this->display(THEME_PATH . '/page404.html');exit;
        }
        // 获取试卷ID
        $paper_id = intval($_GET['paper_id']);

        $sid = intval($_GET['s_id']);
        $course_hour_info = D('VideoSection','course')->findVideoSectionInfo($sid,'vid,cid,zy_video_section_id,title,qid,course_hour_price,pid,is_free,course_hour_price,popup_problem_time');

        if (!$sid && $paper_id) {
            $bound = M('zy_video_section')->where(array('eid' => $paper_id))->field('zy_video_section_id')->select();
            $hasLocked = false;
            $hasOpen = false;
            foreach ((array) $bound as $row) {
                if (D('VideoSection', 'course')->setTable('zy_video_section')->isOrderUnlocked($this->mid, $row['zy_video_section_id'])) {
                    $hasOpen = true;
                } else {
                    $hasLocked = true;
                }
            }
            if ($hasLocked && !$hasOpen) {
                $this->error('请先按顺序学完上一课');
            }
        } elseif ($sid && !D('VideoSection', 'course')->setTable('zy_video_section')->isOrderUnlocked($this->mid, $sid)) {
            $this->error('请先按顺序学完上一课');
        }

        if( $course_hour_info && $course_hour_info['is_free'] != 1 ){   //课时存在且不免费
            if( $course_hour_info['course_hour_price'] == 0 ){          // 需要购买课程
                $is_buy = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $course_hour_info['vid']);
                if (!$is_buy) {
                    $this->error('请先购买课程');
                }
            }else{
                if ($course_hour_info['pid'] >= 1) {
                    $is_buy_hour    = D('ZyOrderCourse', 'course')->isBuyVideoHour($this->mid, $course_hour_info['vid'], intval($_GET['s_id']));
                    $is_buy         = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $course_hour_info['vid']);
                    if (!$is_buy && !$is_buy_hour) {
                        $this->error('请先购买课程或课时');
                    }
                }
            }
        }

        // 获取试卷信息
        $paper = D("ExamsPaper", 'exams')->getPaperById($paper_id);

        //设置seo详情
        $this->seo = model('Seo')->installSeo(['_title' => $paper['exams_paper_title'], '_keywords' => $paper['exam_describe']], $this->seo);

        if (!$paper) {
            $this->error('试卷不存在或被删除,请重新选择');
        }

        // 检测该用试卷是否有考试次数限制
        if ($_GET['joinType'] == 2 && $paper['exams_limit'] > 0) {
            // 查询用户考试次数
            if (D("ExamsUser", 'exams')->isLimit($paper_id, $paper['exams_limit'])) {
                $this->error('你已超过该考试允许参考的最大次数');
            }
        }

        // 如果是PC
        if ($this->is_pc && ($this->face_status === 1) && $_GET['joinType'] == 2) {
            // 检测是否开启了人脸功能
            $facescene = model('Xdata')->get('admin_Config:facescene');
            if ($facescene && isset($facescene['scene']) && in_array('exams', $facescene['scene']) && !session('face_exams_verify')) {
                $redirect_params = $_GET;
                unset($redirect_params['app'], $redirect_params['mod'], $redirect_params['act']);
                redirect(U('basic/Passport/faceVerify', ['verified_module' => 'exams', 'redirect_url' => urlencode(U('exams/Index/examsroom', $redirect_params))]));
            }
            // 清理本次人脸验证数据
            session('face_exams_verify', null);
        }

        $temp_id  = intval($_GET['temp']);
        // 获取试卷试题等信息 -- 判断自动组卷(1)和手动组卷        
        if($paper['assembly_type'] == 1){
            // 是否继续作答
            if(!$temp_id){
                $paper_options = D("ExamsPaper", 'exams')->doAssembly($paper);
            }else{
                $paper_options = D('ExamsPaperOptions', 'exams')->where(['exams_users_id'=>$temp_id])->find(); 
            }
            $paper_options = D('ExamsPaperOptions', 'exams')->getPaperOptionsData($paper_options);
        }else{
            $paper_options = D('ExamsPaperOptions', 'exams')->getPaperOptionsById($paper_id);
        }

        // 是否继续作答
        $tempData = [];
        //$temp_id  = intval($_GET['temp']);
        if ($temp_id) {
            // 查询记录
            $map['exams_users_id'] = $temp_id;
            $map['uid']            = $this->mid;
            //$map['exams_mode'] = ($_GET['joinType'] == 1) ? 1 : 2;
            $tempData = D('ExamsUser', 'exams')->getExamsInfoByMap($map);
            // 父级错题--当本次的答题试题
            if ($tempData['pid'] > 0) {

                // 获取错误的答题记录
                $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $tempData['pid']);
                $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
                $new_options             = [];
                foreach ($paper_options['options_questions_data'] as $type_id => $list) {
                    foreach ($list as $question) {
                        in_array($question['exams_question_id'], $wrongList) && $new_options[$type_id][] = $question;
                    }
                }
                $paper_options['questions_count']        = count($wrongList);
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
        }

        $this->assign('paper', $paper);
        // 是否练习模式
        $this->assign('isPractice', ($_GET['joinType'] == 1) ? 1 : 2);
        $this->assign('paper_options', $paper_options);
        $this->assign('tempData', $tempData);
        $this->display();
    }

    /**
     * 处理提交的试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-18
     * @return [type] [description]
     */
    public function doHaddleExams()
    {
        if(!$_POST['paper_id']) $this->error('未获取到试卷信息');
        //限制重复提交数据
        $exams_limit = D("ExamsPaper", 'exams')->where(['exams_paper_id'=>$_POST['paper_id']])->getField('exams_limit');
        if ($_POST['exams_mode'] == 2 && $exams_limit > 0) {
            // 查询用户考试次数
            if (D("ExamsUser", 'exams')->isLimit($_POST['paper_id'], $exams_limit)) {
                $this->error('你已超过该考试允许参考的最大次数');
            }
        }
        
        $temp_id = D("ExamsUser", 'exams')->doExamsPaper($_POST);
        if ($temp_id) {
            $url = U('exams/Index/examsresult', ['joinType' => $_POST['exams_mode'],'paper_id' => $_POST['paper_id'],'temp' => $temp_id]);
            if($_POST['view_url']){
                $jumpUrl = $_SERVER['HTTP_REFERER'] . '&examsresult=' . urlencode(jiami(urlencode($url)));
            }else{
                $jumpUrl = $url;
            }
            if (isAjax()) {
                echo json_encode(['status' => 1, 'data' => ['info' => '提交成功,请等待结果', 'jumpurl' => $jumpUrl]]);exit;
            }else{
                $this->jumpUrl = $jumpUrl;
                $this->success('提交成功,请等待结果');
            }
        } else {
            if (isAjax()) {
                echo json_encode(['status' => 0, 'message' => '提交处理失败,请重新尝试']);exit;
            }else{
                $this->error('提交处理失败,请重新尝试');
            }
        }
    }

    /**
     * 处理下次再做的试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-18
     * @return [type] [description]
     */
    public function doProgressExams()
    {
        if(!$_POST['paper_id']) $this->error('未获取到试卷信息');
        if (D("ExamsUser", 'exams')->addProgressExams($_POST)) {
            echo json_encode(['status' => 1, 'data' => ['info' => '保存成功,下次可继续做题', 'jumpurl' => U("home/Home/exams", ['tab' => $_POST['exams_mode']])]]);
        } else {
            echo json_encode(['status' => 0, 'message' => '保存失败,请重新尝试']);
        }
    }

    /**
     * 考试结果
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-20
     * @return [type] [description]
     */
    public function examsresult()
    {
        // 获取试卷ID
        $paper_id = intval($_GET['paper_id']);
        // 获取试卷信息
        $paper = D("ExamsPaper", 'exams')->getPaperById($paper_id);
        if (!$paper) {
            $this->error('未找到试卷信息');
        }
        // 获取试卷试题等信息
        // 判断自动组卷(1)和手动组卷
        $mod                 = D('ExamsPaperOptions', 'exams');
        $temp_id             = intval($_GET['temp']);
        if($paper['assembly_type'] == 1){
            $mod->exams_users_id = $temp_id;
        }

        
        //如果是高频练习单独获取试题
        $exams_mode = D('ExamsUser', 'exams')->where(['exams_users_id'=>$temp_id])->getField('exams_mode');
        if($_GET['joinType'] == 4 && $exams_mode == 4){
            //获取高频练习的试题
            $hw_options = D('ExamsUser', 'exams')->where(['exams_users_id'=>$temp_id])->getField('paper_options');
            if($hw_options){
                $ques_ids = unserialize($hw_options);
                $is_highwrong = 1;
            }
        }
        //获取试题
        $paper_options       = $mod->getPaperOptionsById($paper_id,true,0,$is_highwrong,$ques_ids);
        $this->assign('paper_options', $paper_options);
        // 查询记录
        $map['exams_users_id'] = $temp_id;
        $map['uid']            = intval($_GET['uid']) ? intval($_GET['uid']) : intval($this->mid);
        //$map['exams_mode'] = $_GET['joinType'] ?: 2;
        $answerData = D('ExamsUser', 'exams')->getExamsInfoByMap($map);
        if (!$answerData) {
            $this->error('你未参加该考试');
        }
        // 检测是否已经审阅过
        //if($answerData['status'] != 1){
        //$this->error('请耐心等待试卷审阅结果');
        //}
        $this->assign('answerData', $answerData);
        // 获取错误的答题记录
        $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $temp_id);
        $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
        $this->assign('wrongCount', count($wrongList));
        $this->assign('wrongList', $wrongList);
        // 父级错题
        if (!$is_highwrong && $answerData['pid'] > 0) {

            $inQuestions                 = D("ExamsLogs", 'exams')->getWrongList($paper_id, $answerData['pid']);
            $inQuestions && $inQuestions = getSubByKey($inQuestions, 'exams_question_id');
            $this->assign('inQuestions', $inQuestions);
        }
        // 计算排名
        $rank = D('ExamsUser', 'exams')->getRankList($temp_id);
        $this->assign('rank', $rank);
        // 平均分信息
        $this->assign('avg', D('ExamsUser', 'exams')->getAvgInfo($temp_id));
        $this->assign('paper', $paper);
        $this->display();

    }

    /**
     * 查看错题
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-20
     * @param  string $value [description]
     * @return [type] [description]
     */
    public function showWrongPaper()
    {
        // 获取试卷ID
        $paper_id = intval($_GET['paper_id']);
        // 获取试卷信息
        $paper = D("ExamsPaper", 'exams')->getPaperById($paper_id);
        if (!$paper) {
            $this->error('未找到试卷信息');
        }
        // 获取试卷试题等信息
        // 判断自动组卷(1)和手动组卷
        $mod                 = D('ExamsPaperOptions', 'exams');
        $temp_id             = intval($_GET['temp']);
        if($paper['assembly_type'] == 1){
            $mod->exams_users_id = $temp_id;
        }
        $paper_options       = $mod->getPaperOptionsById($paper_id);
        $this->assign('paper_options', $paper_options);
        // 查询记录
        $map['exams_users_id'] = $temp_id;
        $map['uid']            = intval($_GET['uid']) ? intval($_GET['uid']) : intval($this->mid);
        $map['exams_mode']     = $_GET['joinType'];
        $answerData            = D('ExamsUser', 'exams')->getExamsInfoByMap($map);
        $this->assign('tempData', $answerData);
        // 获取错误的答题记录
        $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $temp_id, $map['uid']);
        $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
        $this->assign('wrongCount', count($wrongList));
        $this->assign('wrongList', $wrongList);
        $this->assign('paper', $paper);
        $this->display('wrong_paper');
    }

    /**
     * 错题再练
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-20
     * @return [type] [description]
     */
    public function wrongExamsroom()
    {
        // 获取试卷ID
        $paper_id = intval($_GET['paper_id']);
        $temp_id  = intval($_GET['temp']);
        //是否为错题随机
        $is_rand  = intval($_GET['is_rand']);
        // 获取试卷信息
        $paper = D("ExamsPaper", 'exams')->getPaperById($paper_id);
        if ($paper) {
            // 获取试卷试题等信息
            // 判断自动组卷(1)和手动组卷
            $mod                 = D('ExamsPaperOptions', 'exams');
            if($paper['assembly_type'] == 1){
                $mod->exams_users_id = $temp_id;
            }
            $paper_options       = $mod->getPaperOptionsById($paper_id,true,$is_rand);
            $this->assign('paper_options', $paper_options);
        }

        // 判断是否为高频练习
        $is_highwrong  = intval($_GET['is_highwrong']);
        if($is_highwrong){
            //查询是否存在练习记录
            $temp_paper_data = D("ExamsUser", 'exams')->where(['exams_users_id'=>$temp_id])->getField('paper_options');
            if($temp_paper_data){
                $ques_ids = unserialize($temp_paper_data);
            }else{
                $logmap['uid']            = $this->mid;
                $logmap['is_del']         = 0;
                $logmap['exams_paper_id'] = $paper_id;
                $paper_list    = D("ExamsUser", 'exams')->getExamsHighLogs($logmap);
                if(!$paper_list){
                    $this->error('试卷没有错题可以练习');
                }
                if(count($paper_list) == 1){
                    $ques_ids = $paper_list[0]['ques_ids'];
                }
            }
        }

        $this->assign('paper', $paper);
        // 是否练习模式
        $this->assign('isPractice', ($_GET['joinType'] == 1) ? 1 : 2);

        if ($temp_id) {
            // 获取错误的答题记录
            $wrongList               = D("ExamsLogs", 'exams')->getWrongList($paper_id, $temp_id);
            $wrongList && $wrongList = getSubByKey($wrongList, 'exams_question_id');
            $this->assign('wrongCount', count($wrongList));
            $this->assign('wrongList', $wrongList);
            $this->assign('exams_users_id', $temp_id);
        }

        //如果是高频练习单独获取试题
        if($ques_ids){
            //获取组卷的试题ID
            $newQues_ids = [];
            foreach ($paper_options['options_questions'] as $key => $val) {
                foreach ($val as $k => $v) {
                    $newQues_ids[] = $v;
                }
            }
            //获取组卷的试题和错误试题的交集
            $newQues_ids = array_intersect($newQues_ids,$ques_ids);

            //获取此次练习的试题数据
            $hw_options = jiami(json_encode(array_values($newQues_ids)));

            $this->assign('wrongCount', count($newQues_ids));
            $this->assign('wrongList', $newQues_ids);
            $this->assign('is_highwrong', $is_highwrong);
            $this->assign('is_highwrong', $is_highwrong);
            $this->assign('hw_options', $hw_options);
        }
        // dump($ques_ids);exit;

        $this->display('wrong_exams');
    }

    /**
     * 删除考试记录
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-20
     * @return [type] [description]
     */
    public function deleteExeams()
    {
        if ($_POST) {
            $temp_id = intval($_POST['temp_id']);
            if ($temp_id) {
                if (D('ExamsUser', 'exams')->where(['uid' => $this->mid, 'exams_users_id' => $temp_id])->save(['is_del' => 1])) {
                    echo json_encode(['status' => 1, 'data' => ['info' => '删除成功']]);exit;
                }
            }
            echo json_encode(['status' => 0, 'message' => '删除失败,请重新尝试']);exit;
        }
    }
    /**
     * 收藏/取消收藏
     * @return [type] [description]
     */
    public function collect()
    {
        if ($_POST) {
            $action                    = ($_POST['action'] == '1') ? 1 : 0;
            $data['uid']               = intval($this->mid);
            $data['source_id']         = intval($_POST['source_id']);
            $data['source_table_name'] = 'exams_question';
            // 收藏
            $mod = D('ZyCollection', 'classroom');
            if ($action === 1) {
                $data['ctime'] = time();
                if ($mod->addcollection($data)) {
                    echo json_encode(['status' => 1, 'data' => ['info' => '收藏成功']]);exit;
                }
            } else {
                if ($mod->delcollection($data['source_id'], $data['source_table_name'], $data['uid'])) {
                    echo json_encode(['status' => 1, 'data' => ['info' => '取消收藏成功']]);exit;
                }
            }
            echo json_encode(['status' => 0, 'message' => $mod->getError()]);exit;
        }

    }

    /**
     * 查看试题详情
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-11-06
     * @return [type] [description]
     */
    public function showQuestioninfo()
    {
        $question_id = intval($_GET['question_id']);
        $info        = D("ExamsQuestion", 'exams')->getQuestionById($question_id);
        $this->assign('question', $info);
        $this->display('question_info');
    }

}
