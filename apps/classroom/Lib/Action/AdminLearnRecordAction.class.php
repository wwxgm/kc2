<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 学币列表信息管理控制器
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminLearnRecordAction extends AdministratorAction
{
    /**
     * 初始化，访问控制及配置
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->pageTab[] = array('title' => '课程学习记录', 'tabHash' => 'index', 'url' => U('classroom/AdminLearnRecord/index'));
        $this->pageTab[] = array('title' => '用户学习记录', 'tabHash' => 'user', 'url' => U('classroom/AdminLearnRecord/user'));
        $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('classroom/AdminLearnRecord/export'));
    }

    /**
     * 课程学习记录管理
     * @return void
     */
    public function index()
    {
        // 页面具有的字段，可以移动到配置文件中！
        $this->pageKeyList        = array('order', 'id', 'video_title', 'video_order', 'learn_nums', 'video_section', 'learn_time', 'video_question', 'DOACTION');
        $this->pageTitle['index'] = '课程学习记录';
        //按钮
        //        $this->pageButton[] = array('title'=>'删除记录','onclick'=>"admin.delLearns()");
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        //搜索项

        $this->searchPostUrl = U('classroom/AdminLearnRecord/index', array('tabHash' => 'index'));
        $this->allSelected   = false;
        //排序
        $this->pageButton[] = array('title' => '销量排行', 'onclick' => "admin.orderSort()");

        if (!empty($_POST['mhm_id'])) {
            $map['mhm_id'] = intval($_POST['mhm_id']);
        }
        if (!empty($_POST['video_title'])) {
            $map['video_title'] = ['like', '%' . t($_POST['video_title']) . '%'];
        }
        $map['is_del']   = 0;
        $map['type']     = 1;
        $map['is_activity'] = 1;
        $this->searchKey = array('video_title');
        // 如果是机构,则加入条件
        if (OPEN_SCHOOL && is_school($this->mid)) {
            $map['mhm_id'] = $this->school_id;
        } elseif ($this->open_school) {
            $this->searchKey     = array('mhm_id', 'video_title');
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $school[0]           = '全部';
            ksort($school);
            $this->opt['mhm_id'] = $school;
        }
        $list = D('LearnRecord')->getList($map, 1, $limit=20, '', $_GET['sort']);
        $this->displayList($list);
    }

    //学习记录
    public function user()
    {
        $_REQUEST['tabHash'] = 'user';
        // $this->pageButton[] = array('title'=>'删除记录','onclick'=>"admin.delLearns()");
        $this->pageButton[]      = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageTitle['user'] = '用户学习记录';
        $this->pageKeyList       = array('order', 'uid', 'uname', 'course_order', 'learn_time', 'question', 'answers', 'topics', 'exams', 'DOACTION');

        $this->searchKey     = array('uid', 'uname');
        $this->searchPostUrl = U('classroom/AdminLearnRecord/user', array('tabHash' => 'user'));
        $this->allSelected   = false;

        if (!empty($_POST['uid'])) {
            $map['uid'] = intval($_POST['uid']);
        }
        if (!empty($_POST['uname'])) {
            //$map['uname'] = ['like', '%' . t($_POST['uname']) . '%'];
            $map['uid'] = intval($_POST['uname']);;
        }
        $map['is_del'] = 0;
        if (OPEN_SCHOOL && is_school($this->mid)) {
            $map['mhm_id'] = $this->school_id;
        }
        $list = D('LearnRecord','classroom')->getList($map, 2, $limit=20);
        foreach ($list['data'] as $key => &$val) {
            $val['order']       = ($list['nowPage']-1)*$limit+$key+1;
            $val['uname']       = getUserSpace($val['uid'], null, '_blank');
            $val['learn_time']  = secondsToHour ( $val['learn_time'] ,1);
            $val['DOACTION'] .= '<a href=" ' . U('classroom/AdminLearnRecord/learn', array('uid' => $val['uid'])) . ' ">学习详情</a> | ';
            $val['DOACTION'] .= '<a href=" ' . U('classroom/AdminLearnRecord/question', array('uid' => $val['uid'])) . ' ">提问详情</a> | ';
            $val['DOACTION'] .= '<a href=" ' . U('classroom/AdminLearnRecord/answer', array('uid' => $val['uid'])) . ' ">回答详情</a> | ';
            // $val['DOACTION'] .= '<a href=" ' . U('classroom/AdminLearnRecord/topic', array('uid' => $val['uid'])) . ' ">发帖详情</a> | ';
            $val['DOACTION'] .= '<a href=" ' . U('classroom/AdminLearnRecord/userExam', array('uid' => $val['uid'])) . ' ">考试详情</a>';
        }
        unset($val);
        $this->displayList($list);
    }

    //删除 学习记录
    public function delLearn()
    {
        $id = implode(",", $_POST['id']);
        $id = trim(t($id), ",");
        if ($id == "") {
            $id = intval($_POST['id']);
        }
        $where = array(
            'id' => array('in', $id),
        );

        $type = t($_POST['type']);
        if ($type == 'learn') {
            $data['is_del'] = 2;
            $res            = M('learn_record')->where($where)->save($data);
        } else if ($type == 'question') {
            $res = D('ZyQuestion', 'course')->doDeleteQuestion($id);
        } else if ($type == 'answer') {
            $res = M('zy_wenda_comment')->where($where)->delete();
        } else if ($type == 'topic') {
            $data['is_del'] = 1;
            $res            = D('Topic', 'group')->where($where)->save($data);
        } else if ($type == 'userExam') {
            $data['user_exam_is_del'] = 1;
            unset($where);
            $where = array(
                'user_exam_id' => array('in', $id),
            );
            $res = D('ex_user_exam')->where($where)->save($data);
        }

        if ($res !== false) {
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    //学习记录详情
    public function learn($limit = 20)
    {
        $_REQUEST['tabHash'] = 'learn';
        $id                  = intval($_GET['vid']);
        $video_title         = M('zy_video')->where('id=' . $id)->getField('video_title');
        $uid                 = intval($_GET['uid']);
        $this->pageButton[]  = array('title' => '删除', 'onclick' => "admin.delLearns('learn')");
        $this->pageKeyList   = array('id', 'uname', 'video_title', 'section_title', 'learntime', 'ctime');
        $map['is_del']       = ['neq', 2];

        if ($id) {
            $map['vid'] = $id;
        } else {
            $map['uid'] = $uid;
        }
        $learn = M('learn_record')->where($map)->order("ctime DESC")->findPage($limit);
        foreach ($learn['data'] as &$val) {
            if ($val['time'] == 0) {
                $val['time'] = '<span style="color:green;">已完成</span>';
            }
            $val['ctime']         = date('Y-m-d H:i:s', $val['ctime']);
            $val['learntime']     = secondsToHour ( $val['learntime'] ,1);
            $val['uname']         = getUserSpace($val['uid'], null, '_blank');
            $url                  = U('course/Video/view', array('id' => $val['vid']));
            $video_title          = M('zy_video')->where('id=' . $val['vid'])->getField("video_title") ?: "<sapn style='color:red;'>课程数据有误</span>";
            $val['video_title']   = getQuickLink($url, $video_title, "未知课程");
            $val['section_title'] = M('zy_video_section')->where(array('zy_video_section_id' => $val['sid']))->getField('title');
        }
        unset($val);
        $this->_listpk = 'id';
        if ($id) {
            $this->assign('pageTitle', '学习记录--' . $video_title);
        } else {
            $this->assign('pageTitle', '学习记录--' . getUserName($uid));
        }
        $this->displayList($learn);
    }

    //提问详情
    public function question($limit = 20)
    {
        $_REQUEST['tabHash'] = 'question';
        $uid                 = intval($_GET['uid']);
        $oid                 = intval($_GET['oid']);
        $this->pageButton[]  = array('title' => '删除', 'onclick' => "admin.delLearns('question')");
        $this->pageKeyList   = array('id', 'uid', 'qst_title', 'qst_description', 'type', 'oid', 'qst_help_count', 'qst_comment_count', 'qst_source', 'ctime');

        if($uid){
            $map = array('uid' => $uid, 'parent_id' => ['eq', 0]);
        }elseif($oid){
            $map = array('oid' => $oid, 'parent_id' => ['eq', 0]);
        }
        $list = D('ZyQuestion', 'course')->getQuestionList($limit, $map);
        foreach ($list['data'] as $key => $value) {
            $list['data'][$key]['uid'] = getUserSpace($value['uid'], null, '_blank');
            if ($value['type'] == 1) {
                $url = U('course/Video/view', array('id' => $value['oid']));
            } else {
                $url = U('course/Album/view', array('id' => $value['oid']));
            }
            $list['data'][$key]['qst_title']       = '<a href="' . $url . '" target="_bank">' . $value['qst_title'] . '</a>';
            $list['data'][$key]['qst_description'] = $value['qst_description'];

            if ($value['type'] == 1) {
                $list['data'][$key]['oid'] = getVideoNameForID($value['oid']);
            } else if ($value['type'] == 2) {
                $list['data'][$key]['oid'] = getAlbumNameForID($value['oid']);
            } else {
                $list['data'][$key]['oid'] = '不存在';
            }
            // $list['data'][$key]['oid'] = '<div style="width:160px;height:30px;overflow:hidden;">'.$list['data'][$key]['oid'].'</div>';
            $url                       = U('course/Video/view', array('id' => $value['oid']));
            $type                      = "未知课程";
            $list['data'][$key]['oid'] = getQuickLink($url, $list['data'][$key]['oid'], $type);

            $list['data'][$key]['type']  = ($value['type'] == 1) ? '课程' : '套餐';
            $list['data'][$key]['ctime'] = date('Y-m-d', $value['ctime']);
        }
        unset($val);
        $this->_listpk = 'id';
        $this->assign('pageTitle', '提问详情-' . getUserName($uid));
        $this->displayList($list);
    }

    //回答详情
    public function answer($limit = 20)
    {
        $_REQUEST['tabHash'] = 'answer';
        $uid                 = intval($_GET['uid']);
        $this->pageButton[]  = array('title' => '删除', 'onclick' => "admin.delLearns('answer')");
        $this->pageKeyList   = array('id', 'uid', 'wid', 'reply_description', 'type', 'is_Adoption');

        $list = M('zy_wenda_comment')->where(array('uid' => $uid))->findPage($limit);
        foreach ($list['data'] as $key => $vo) {
            $list['data'][$key]['id']                = $vo['id'];
            $list['data'][$key]['wid']               = $vo['wid'];
            $list['data'][$key]['reply_description'] = $vo['description'];
            $type                                    = M('zy_wenda')->where(array('id' => $vo['wid']))->getField('type');
            $list['data'][$key]['type']              = M('zy_wenda_category')->where(array('zy_wenda_category_id' => $type))->getField('title');
            $list['data'][$key]['uid']               = getUserSpace($vo['uid'], null, '_blank');
            if ($vo['is_Adoption'] == 0) {
                $list['data'][$key]['is_Adoption'] = "未采纳";
            } else {
                $list['data'][$key]['is_Adoption'] = "采纳";
            }
        }
        unset($val);
        $this->_listpk = 'id';
        $this->assign('pageTitle', '学习记录--' . getUserName($uid));
        $this->displayList($list);
    }

    //发帖详情
    public function topic($limit = 20)
    {
        $_REQUEST['tabHash'] = 'topic';
        $uid                 = intval($_GET['uid']);
        $this->pageButton[]  = array('title' => '删除', 'onclick' => "admin.delLearns('topic')");
        $this->pageKeyList   = array('id', 'title', 'gid', 'uname', 'viewcount', 'replycount', 'addtime');
        $map['is_del']       = ['neq', 2];

        $condition[] = 'uid=' . $uid;
        $order       = 'addtime DESC';
        $list        = D('Topic', 'group')->getTopicList(1, $condition, null, $order, $limit, 0);
        foreach ($list['data'] as &$val) {
            $val['addtime'] = date('Y-m-d H:i:s', $val['addtime']);
            $val['uname']   = getUserSpace($val['uid'], null, '_blank');
        }
        unset($val);
        $this->_listpk = 'id';
        $this->assign('pageTitle', '发帖详情--' . getUserName($uid));
        $this->displayList($list);
    }

    //考试详情
    public function userExam($limit = 20)
    {
        $_REQUEST['tabHash'] = 'learn';
        //$id  = intval( $_GET['vid'] );
        $uid                = intval($_GET['uid']);
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delLearns('userExam')");
        $this->pageKeyList  = array('exams_users_id', 'paper_name', 'score', 'anser_time', 'right_count', 'wrong_count', 'progress', 'exams_mode', 'update_time');

        $map['is_del'] = ['neq', 2];

        //$model=M();
        //$list = $model->table(C('DB_PREFIX').'ex_paper p,'.C('DB_PREFIX').'ex_exam e,'.C('DB_PREFIX').'ex_user_exam ue' )->where('p.paper_id = ue.user_paper and e.exam_id=ue.user_exam and user_exam_is_del=0 and user_id='.$uid)->field('paper_name,paper_point,exam_name,exam_passing_grade,user_exam_id,user_id,user_exam,user_paper,user_exam_number,user_exam_time,user_exam_score,user_total_date,user_right_count,user_error_count,user_exam_is_del')->order('ue.user_exam_id')->findPage($limit);
        $map['uid'] = $uid;
        $list       = D('ExamsUser', 'exams')->getExamsUserPageList($map, $limit);
        foreach ($list['data'] as $key => $value) {
            //$list['data'][$key]['exam_name'] = mStr($value['exam_name'], 30);
            //$url = U('exams/Index/index');
            //$list['data'][$key]['exam_name'] = getQuickLink($url,$list['data'][$key]['exam_name'],"未知考试");
            $list['data'][$key]['paper_name']  = D('ExamsPaper', 'exams')->where(['exams_paper_id' => $value['exams_paper_id']])->getField('exams_paper_title');
            $list['data'][$key]['update_time'] = date("Y-m-d H:i:s", $value['update_time']);
            //$list['data'][$key]['user_exam_number'] = "第<font style='color:#34876f;'>".$value['user_exam_number']."</font>次";
            if ($value['exams_mode'] == 1) {
                $list['data'][$key]['exams_mode'] = '练习模式';
            } else {
                $list['data'][$key]['exams_mode'] = '考试模式';
            }
        }
        unset($val);
        $this->_listpk = 'exams_users_id';
        $this->assign('pageTitle', '考试详情--' . getUserName($uid));
        $this->displayList($list);
    }


    /**
     * 导出
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function export()
    {
        $this->pageKeyList = ['type', 'id_section'];
        $this->opt['type']       = ['course' => '课程学习记录', 'user' => '用户学习记录'];
        $this->savePostUrl       = U('classroom/AdminLearnRecord/doExport');
        $this->submitAlias = '导出';
        $this->displayConfig(['status' => -1]);
    }

    /**
     * 处理导出
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function doExport()
    {   
        if (!$_POST) {
            header('HTTP/1.1 401 Unauthorized');
            header('status: 401 Unauthorized');
        }

        $map['is_del'] = 0;
        //id区间
        (isset($_POST['id_section']) && $_POST['id_section'] != 0) && $id  = t($_POST['id_section']);
        $ids = explode(',',$id);
        if(count($ids) == 2 && $ids[1] - $ids[0] <= 5000){
            $limit = ($ids[0]-1) . "," . $ids[1];
        }else if(count($ids) == 1){
            $this->error("格式错误");
        }else{
            $this->error("超出限制");
        }
        $map['is_del'] = 0;
        $type     = $_POST['type'];
        switch ($type) {
            case 'course':
                $xlsCell = [
                    ['id',                  'ID'],
                    ['video_title',         '课程名'],
                    ['video_question_count','问答数'],
                    ['video_order_count',   '订单总数'],
                    ['video_section',       '课时数'],
                    ['learn_nums',          '学习总人数'],
                    ['learn_time',          '学习总时长'],
                ];
                
                $map['type']    = 1;
                $map['is_activity']    = ['in','1,5,6,7'];
                $listData       = D('LearnRecord')->getAllByMap($map, 1, $limit);
                break;
            case 'user':
                $xlsCell = [
                    ['uname',           '用户'],
                    ['course_order',    '订单数'],
                    ['learn_time',      '学习时长'],
                    ['question',        '提问数'],
                    ['answers',         '回答数'],
                    ['topics',          '发帖数'],
                    ['exams',           '考试数'],
                ];
                $listData = D('LearnRecord')->getAllByMap($map, 2, $limit);
                break;
        }

        if (!$listData) {
            $this->error("暂无学习记录可导出");
        }
        $type_arr = ['course' => '课程', 'user' => '用户'];

        model('Excel')->export("{$type_arr[$type]}学习记录导出", $xlsCell, $listData);

    }

}
