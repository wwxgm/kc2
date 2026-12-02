<?php
namespace App\classroom\Lib\Action;

use App\classroom\Lib\Action\CommonAction;

//require_once './api/cc/notify.php';

/**
 * Created by Ashang.
 * 云课堂教师控制器
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */

class TeacherAction extends CommonAction
{
    protected $teacher         = null; //讲师模型对象
    protected $passport        = null;
    protected $base_config     = array();
    protected $gh_config       = array();
    protected $zshd_config     = array();
    protected $user            = array();
    protected $cc_video_config = array(); //定义cc配置
    public function _initialize()
    {
        $this->base_config     = model('Xdata')->get('live_AdminConfig:baseConfig');
        $this->gh_config       = model('Xdata')->get('live_AdminConfig:ghConfig');
        $this->zshd_config     = model('Xdata')->get('live_AdminConfig:zshdConfig');
        $this->cc_video_config = model('Xdata')->get('classroom_AdminConfig:ccyun');

        $this->teacher  = D('ZyTeacher', 'classroom');
        $this->passport = model('Passport');
    }
    /**
     * 教师首页显示方法
     */
    public function index()
    {
        $where = "t.is_del=0 AND t.verified_status =1";
        $order = "t.collect_num desc,t.views desc";
        //$subject_category= intval($_GET['subject_category']);

        $sort_type   = intval($_GET['sort_type']);
        $course_type = $_GET['course_type'];
        $area_id     = intval($_GET['area']);

        $cate_id     = t($_GET['cateId']);
        if ($cate_id > 0) {
            $cateId  = explode(",", $cate_id);
        }
        if ($cateId) {
            $title = M("zy_teacher_category")->where('zy_teacher_category_id=' . end($cateId))->getField("title");
            $this->assign('title', $title);
        }
        // 默认机构
        if(OPEN_SCHOOL){
            $default = D('School','school')->getDefaultSchol('id');
            $where  .= " AND (t.mhm_id=0 OR t.mhm_id=" . $default . ') ';
        }
        //判断获取分类来源
        if ($this->is_pc) {
            $c_map = 'pid=0';
            OPEN_SCHOOL && $c_map .= ' AND (mhm_id=0 OR mhm_id='.$default.')';
            $subject_category = M("zy_teacher_category")->where($c_map)->order('sort asc')->field("zy_teacher_category_id,title")->select(); 
            $this->assign('selCate', $subject_category);
        } else {
            $cateData = model('CategoryTree')->setTable('zy_teacher_category')->getNetworkList(0, 0, 1);
            $this->assign('cateData', $cateData);
        }

        if ($cateId) {
            $selCate = M("zy_teacher_category")->where(['pid' => $cateId[0]])->field("zy_teacher_category_id,title")->findALL();
            $this->assign('cate', $selCate);
        }
        if ($cateId[1]) {
            $selChildCate = M("zy_teacher_category")->where(['pid' => $cateId[1]])->field("zy_teacher_category_id,title")->findALL();
            $this->assign('childCate', $selChildCate);
        }
        $this->assign('cateId', $cateId[0]);
        $this->assign('cate_id', $cateId[1]);
        $this->assign('cate_ids', $cateId[2]);
        $search = t($_GET['search']);
        if ($search) {
            $where .= " AND (t.name like '%$search%' or t.info like '%$search%') ";
        }

        if ($sort_type > 0) {
            switch ($sort_type) {
                case 1:
                    $order = "t.review_count desc , t.reservation_count desc , t.views desc";
                    break;
                case 2:
                    $order = "t.ctime desc";
                    break;
                default;
            }
        }
        if ($cateId > 0) {
            $subject_category = implode(',', $cateId);
            $where .= " AND t.fullcategorypath like '%,$subject_category,%'";
        }

        $time = time();

        if ($course_type == '1') {
            // 点播
            $video     = M('zy_video')->where("is_del=0 AND is_activity IN (1,5,6,7) AND uctime>{$time} AND listingtime<{$time} AND type=1")->field("teacher_id")->select();
            $video_ids = trim(implode(',', array_unique(array_filter(getSubByKey($video, 'teacher_id')))), ',');
            $where .= " AND t.id IN ({$video_ids}) ";
        } else if ($course_type == '2') {
            // 直播
            $video     = M('zy_video')->where("is_del=0 AND is_activity IN (1,5,6,7) AND uctime>{$time} AND listingtime<{$time} AND type=2")->field("teacher_id")->select();
            $video_ids = trim(implode(',', array_unique(array_filter(getSubByKey($video, 'teacher_id')))), ',');
            $where .= " AND t.id IN ({$video_ids}) ";
        }

        if ($area_id > 0) {
            $where .= " AND u.area = {$area_id}";
        }
        /*if($cateId){
        $this->assign('showNowArea',model('CategoryTree')->setTable('zy_currency_category')->getCategoryList($cateId));
        }*/
        $size = 12;

        //获取科目列表
        $subject_category = M("zy_teacher_category")->where('pid=0')->findALL();

        //讲师列表
        if ($sort_type > 0) {
            switch ($sort_type) {
                case 1:
                    $order = "review_count desc, reservation_count desc, views desc";
                    break;
                case 2:
                    $order = "ctime desc";
                    break;
                default;
            }
        } else {
            $order = "review_count desc, collect_num desc, course_count desc, views desc";
        }
        $field_teacher = 't.id, t.uid, t.name, teacher_category, fullcategorypath, t.mhm_id, info, head_id, title_category, teacher_schedule, course_count, reservation_count, review_count, views, collect_num, is_best, best_sort, t.background_id, attach_id, reason, reason_no, verified_status, t.ctime, t.is_del';
        $data = M('zy_teacher t')->join('LEFT JOIN ' . C('DB_PREFIX') . 'user as u ON t.uid = u.uid ')->where($where)->field($field_teacher)->order($order)->findPage($size);

        if ($data['data']) {
            foreach ($data['data'] as $key => &$value) {
                $value["info"]       = t($value['info']);

                $user                   = model('User')->getUserInfo($value['uid']);
                $value['Teacher_areas'] = $user['location'];
                //是否已经收藏讲师
                // $isExist = D('ZyCollection', 'classroom')->where(array('source_id' => $value['id'], 'uid' => $this->mid, 'source_table_name' => 'zy_teacher'))->count();
                // $value['collection'] = $isExist?1:0;

                if ($this->open_school) {
                    //机构名称  机构域名
                    $sch_info            = M('school')->where([ 'id' => $value['mhm_id'] ])->field('title,doadmin')->find();
                    $value['school']     = $sch_info['title'] ?: '平台讲师';
                    $value['school_url'] = getDomain($sch_info['doadmin'], $value['mhm_id']);
                }
            }
            unset($value);
        }

        $this->assign('listData', $data['data']);
        $this->assign('data', $data);
        $this->assign('area_id', $area_id);
        $this->assign('subject_category', $subject_category);
        $this->assign('mhm_id', $mhm_id);
        $this->assign('search', $search);
        $this->assign('sort_type', $sort_type);
        $this->assign('course_type', $course_type);
        $this->assign('live_type', $live_type);

        $this->assign("area", $area);
        $this->assign("video", $video);
        $this->assign("bestVideo", $bestVideo);
        $this->display();
    }

    public function getTeacherList()
    {
        $where       = "t.is_del=0  AND t.verified_status =1";
        $order       = "t.collect_num desc,t.views desc";
        $sort_type   = intval($_GET['sort_type']);
        $course_type = $_GET['course_type'];
        $live_type   = $_GET['live_type'];
        $area_id     = intval($_GET['area']);

        $cate_id     = t($_GET['cateId']);
        if ($cate_id > 0) {
            $cateId  = explode(",", $cate_id);
        }
        if ($cateId) {
            $title = M("zy_currency_category")->where('zy_currency_category_id=' . end($cateId))->getField("title");
            $this->assign('title', $title);
        }
        $subject_category = M("zy_currency_category")->where('pid=0')->order('sort asc')->field("zy_currency_category_id,title")->select();
        $this->assign('selCate', $subject_category);
        if ($cateId) {
            $selCate = M("zy_currency_category")->where(array('pid' => $cateId[0]))->field("zy_currency_category_id,title")->findALL();
            $this->assign('cate', $selCate);
        }
        if ($cateId[1]) {
            $selChildCate = M("zy_currency_category")->where(array('pid' => $cateId[1]))->field("zy_currency_category_id,title")->findALL();
            $this->assign('childCate', $selChildCate);
        }
        $this->assign('cateId', $cateId[0]);
        $this->assign('cate_id', $cateId[1]);
        $this->assign('cate_ids', $cateId[2]);

        $search = t($_GET['search']);
        if ($search) {
            $where .= " AND (t.name like '%$search%' or t.info like '%$search%' or t.details like '%$search%')";
        }

        if ($sort_type > 0) {
            switch ($sort_type) {
                case 1:
                    $order = "t.review_count desc , t.reservation_count desc , t.views desc";
                    break;
                case 2:
                    $order = "t.ctime desc";
                    break;
                default;
            }
        }
        if ($cateId > 0) {
            $subject_category = implode(',', $cateId);
            $where .= " AND t.fullcategorypath like '%,$subject_category,%'";
        }
        /*if ($course_type && !$live_type) {
        $where .= " AND v.type = {$course_type}";
        }*/
        //直播，点播筛选
        $time = time();
        if ($course_type && $live_type) {
            $video     = M('zy_video')->where("is_del=0 AND is_activity IN (1,5,6,7) AND uctime>{$time} AND listingtime<{$time}")->field("teacher_id")->select();
            $video_ids = trim(implode(',', array_unique(array_filter(getSubByKey($video, 'teacher_id')))), ',');
            $where .= " AND t.id IN ({$video_ids}) ";
        } else {
            if ($course_type) {
                $video     = M('zy_video')->where("is_del=0 AND is_activity IN (1,5,6,7) AND uctime>{$time} AND listingtime<{$time} AND type=1")->field("teacher_id")->select();
                $video_ids = trim(implode(',', array_unique(array_filter(getSubByKey($video, 'teacher_id')))), ',');
                $where .= " AND t.id IN ({$video_ids}) ";
            }
            if ($live_type) {
                $video     = M('zy_video')->where("is_del=0 AND is_activity IN (1,5,6,7) AND uctime>{$time} AND listingtime<{$time} AND type=2")->field("teacher_id")->select();
                $video_ids = trim(implode(',', array_unique(array_filter(getSubByKey($video, 'teacher_id')))), ',');
                $where .= " AND t.id IN ({$video_ids}) ";
            }
        }
        $mhm_id = intval($_GET['mhm_id']);
        if ($mhm_id > 0) {
            $where .= " AND mhm_id = $mhm_id ";
        }
        if ($area_id > 0) {
            $where .= " AND u.area = {$area_id}";
        }
        $size = 12;
        //讲师列表
        //传入总记录数进行数据分页
        $data = M('zy_teacher t')->join('LEFT JOIN ' . C('DB_PREFIX') . 'user as u ON t.uid = u.uid ')
            ->where($where)->field('t.id')->order($order)->findALL();

        if ($sort_type > 0) {
            switch ($sort_type) {
                case 1:
                    $order = "review_count desc , reservation_count desc , views desc";
                    break;
                case 2:
                    $order = "ctime desc";
                    break;
                default;
            }
        } else {
            $order = "review_count desc,collect_num desc ,course_count desc ,views desc";
        }
        $data = D('ZyTeacher', 'classroom')->where(array('id' => array('in', getSubByKey($data, 'id'))))->order($order)->findPage($size);

        if ($data['data']) {
            foreach ($data['data'] as $key => &$value) {
                $max_price              = M("zy_teacher_course")->where("course_teacher=" . $value["id"])->order("course_price desc")->field("course_price")->find();
                $min_price              = M("zy_teacher_course")->where("course_teacher=" . $value["id"])->order("course_price")->field("course_price")->find();
                $value["max_price"]     = $max_price ? $max_price["course_price"] : 0;
                $value["min_price"]     = $min_price ? $min_price["course_price"] : 0;
                $value["video"]         = M('zy_video')->where('is_del=0 and teacher_id=' . $value['id'])->order('video_order_count desc')->field('id,video_title,t_price,video_order_count')->find();
                $user                   = model('User')->getUserInfo($value['uid']);
                $value['Teacher_areas'] = $user['location'];
                if ($this->open_school) {
                    //机构名称
                    $map             = array('id' => $value['mhm_id']);
                    $value['school'] = D('School', 'school')->getSchooldStrByMap($map, 'title');
                }
                $star                  = M('zy_review')->where('tid=' . $value['id'])->avg('star');
                $value['review_count'] = M('zy_review')->where('tid=' . $value['id'])->count();
                $value['star']         = round($star / 20);
                //关注
                $follow_count = model('Follow')->getFollowCount($value['uid']);
                foreach ($follow_count as $k => &$v) {
                    $value['follow_count'] = $v['follower'];
                }
                unset($v);
                if (!$value['follow_count']) {
                    $value['follow_count'] = '0';
                }
                //讲师课程
                $value['video_count'] = D('ZyVideo', 'course')->where('teacher_id=' . $value['id'])->count();
                //讲师标签
                $value['label'] = array_filter(explode(",", $value['label']));
            }
            unset($value);
        }
        $this->assign('listData', $data['data']);
        $this->assign('data', $data);

        $html         = $this->fetch('ajax_teacher');
        $data['data'] = $html;
        exit(json_encode($data));
    }
    //收藏讲师
    public function collect()
    {
        $zyCollectionMod = D('ZyCollection', 'classroom');
        $type            = intval($_POST['type']); //0:取消收藏;1:收藏;
        $source_id       = intval($_POST['source_id']); //讲师ID

        if ($_POST['uid']) {
            $data['uid'] = intval($_POST['uid']);
        } else {
            $data['uid'] = intval($this->mid);
        }
        $map['id'] = $source_id;
        $uid       = D('ZyTeacher', 'classroom')->getTeacherStrByMap($map, 'uid');
        if ($data['uid'] == $uid) {
            $this->mzError('不能收藏自己!');
        }
        $data['source_id']         = intval($source_id);
        $data['source_table_name'] = 'zy_teacher';
        $data['ctime']             = time();
        if (!$type) {
            $i = $zyCollectionMod->delcollection($data['source_id'], $data['source_table_name'], $data['uid']);
            if ($i === false) {
                $this->mzError($zyCollectionMod->getError());
            } else {
                $credit = M('credit_setting')->where(array('id' => 55, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $ctype = 7;
                    $note  = '取消收藏讲师扣除的积分';
                }
                model('Credit')->addUserCreditRule($this->mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
                $this->mzSuccess('取消收藏成功!');
            }
        } else {
            $i = $zyCollectionMod->addcollection($data);
            if ($i === false) {
                $this->mzError($zyCollectionMod->getError());
            } else {
                $credit = M('credit_setting')->where(array('id' => 56, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] > 0) {
                    $ctype = 6;
                    $note  = '收藏讲师获得的积分';
                }
                model('Credit')->addUserCreditRule($this->mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
                $this->mzSuccess('收藏成功!');
            }
        }
    }

    public function teacher_view()
    {
        $id  = intval($_GET['id']);
        $map = array('tid' => $id, 'is_del' => 0);
        M('zy_teacher')->where('id=' . $id)->setInc('views');
        $teaMap = array('id' => $id, 'is_del' => 0, 'verified_status' => 1);
        $data   = $this->teacher->getTeacherInfoByMap($teaMap);
        //设置seo详情
        $path_uri = APP_NAME . '/' . MODULE_NAME . '/index' ;
        $seo     = M('seo')->where(['uri' => $path_uri])->field('id,title,keywords,description')->find();
        $this->seo = model('Seo')->installSeo([ '_keywords' => $data['info']], $this->seo);
        $this->seo['_keywords']=$data['keyws'];
        $this->seo['_description']=$data['description'];
        $this->seo['_title']=$data['name'] .($seo?( " — " .$seo['title']):''). " — " . $this->site['site_name'];
        //$this->seo = model('Seo')->installSeo(['_title' => $data['name'], '_keywords' => $data['info']], $this->seo);

        if (!$data) {
            $this->assign('isAdmin', 1);
            $this->assign('jumpUrl', U('classroom/Teacher/index'));
            $this->error('没有找到该教师!');
        }
        $data['Teacher_areas'] = model('User')->where(array('uid' => $data['uid']))->getField('location');
        //讲师详情 背景
        $data['background'] = getAttachUrlByAttachId($data['background_id']);
        //猜你喜欢讲师数据
        D('ZyGuessYouLike', 'classroom')->opTypeGYL(3, reset(array_filter(explode(',', $data['teacher_category']))), $this->mid);
        $location    = M('user')->where('uid =' . $data['uid'])->getField('location');
        $user        = model("User")->where("uid=" . $data["uid"])->find();
        $data["sex"] = $user["sex"];
        if ($data["sex"] == 1) {$data["sex"] = "男";} else if ($data["sex"] == 2) {$data["sex"] = "女";}

        //关注
        $follow_count = model('Follow')->getFollowCount($data['uid']);
        foreach ($follow_count as $k => &$v) {
            $follow = $v['follower'];
        }
        unset($v);
        if (!$follow) {
            $follow = '0';
        }

        $data['label'] = explode(",", $data['label']);
        //教师评价
        $star                   = M('zy_review')->where($map)->avg('star');
        $data['star']           = round($star / 20);
        $data['favorable_rate'] = round($star, 2) . '%';

        if ($data['teach_way'] == 0) {
            $data['teach_way'] = '';
        } else if ($data['teach_way'] == 1) {
            $data['teach_way'] = '在线授课';
        } else if ($data['teach_way'] == 2) {
            $data['teach_way'] = '线下授课';
        } else if ($data['teach_way'] == 3) {
            $data['teach_way'] = '在线/线下授课均可';
        }

        //讲师课程
        $time  = time();
        $where = "teacher_id=$id AND is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time";

        if (!($this->is_pc)) {
            $video_list = D('ZyVideo', 'course')->where($where)->findPage(6);
            foreach ($video_list['data'] as &$v) {
                $v['price'] = getPrice($v, $this->mid, true);
            }
            unset($v);
        }

        //获取用户关注状态
        $fstatus = M('UserFollow')->where(array('uid' => $this->mid, 'tid' => $id))->find();
        if ($fstatus) {
            $this->assign("isfollow", true);
        }
        // 星级评分
            $star             = M('zy_review')->where('tid =' . $map['tid'])->Avg('star');
            $star             = round( ($star / 20), 1);
            $staro            = $star;

            $count            = M('zy_review')->where('tid =' . $map['tid'])->count();
            $fivestarcount    = M('zy_review')->where(['tid'=>$id, 'star'=>100])->count();
            $fourstarcount    = M('zy_review')->where(['tid'=>$id, 'star'=>80])->count();
            $threestarcount   = M('zy_review')->where(['tid'=>$id, 'star'=>60])->count();
            $twostarcount     = M('zy_review')->where(['tid'=>$id, 'star'=>40])->count();
            $onestarcount     = M('zy_review')->where(['tid'=>$id, 'star'=>20])->count();

            $fivestar         = round( ($fivestarcount  / $count) * 100, 0 ) . "%";
            $fourstar         = round( ($fourstarcount  / $count) * 100, 0 ) . "%";
            $threestar        = round( ($threestarcount / $count) * 100, 0 ) . "%";
            $twostar          = round( ($twostarcount   / $count) * 100, 0 ) . "%";
            $onestar          = round( ($onestarcount   / $count) * 100, 0 ) . "%";

        $url              = U('classroom/Teacher/view', array('id' => $id));
        
        $this->assign('url', $url);
        $this->assign('location', $location);
        $this->assign("follow", $follow);
        $this->assign("data", $data);
        $this->assign("fstatus", $fstatus);
        $this->assign("star", $star);
        $this->assign("staro", $staro);
        $this->assign("fivestar", $fivestar);
        $this->assign("fourstar", $fourstar);
        $this->assign("threestar", $threestar);
        $this->assign("twostar", $twostar);
        $this->assign("onestar", $onestar);
        $this->assign("count", $count);
        $this->assign("video_list", $video_list);
        $this->assign("teauid", $data['uid']);
    }

    public function view()
    {
        if ($this->is_pc) {
            $this->course();
        } else {
            $this->teacher_view();
            $this->display();
        }
    }

    public function getVideoCourseList()
    {
        $tid    = intval($_GET['tid']);
        $time   = time();
        $uid    = M('zy_teacher')->where('id =' . $tid)->getField('uid');
        $where  = " (uid = {$uid} OR teacher_id=$tid) AND is_del=0 AND type=1 AND is_activity=1 AND uctime>$time AND listingtime<$time";
        $course = M("zy_video")->where($where)->order('rand()')->findPage(2);
        foreach ($course['data'] as $key => $val) {
            $count                               = M('zy_video_section')->where('vid=' . $val['id'])->count();
            $course['data'][$key]['section_num'] = $count;
            $changeprice                         = getPrice($val, $this->mid, true, true);
            $course['data'][$key]['price']       = $changeprice['price'];
        }

        $this->assign("course", $course);
        if ($this->is_pc) {
            $html = $this->fetch('course_list');
        } else {
            $html = $this->fetch('course_w3g_list');
        }

        $course['data'] = $html;
        echo json_encode($course);
        exit;
    }

    public function getmeetCourseList()
    {
        $tid                = intval($_GET['tid']);
        $map['teacher_id']  = $tid;
        $map['is_del']      = 0;
        $map['is_activity'] = 1;
        $course             = M("zy_teacher_course")->where($map)->order('rand()')->findPage(2);
        foreach ($course['data'] as $key => $val) {
            $teacher                       = M("zy_teacher")->where('id=' . $tid)->field('name')->find();
            $course['data'][$key]['price'] = $val['course_price'];
            $val['t_price']                = $val['course_price'];
            $course['data'][$key]['price'] = getPrice($val, $this->mid);
        }
        $this->assign("course", $course);
        if ($this->is_pc) {
            $html = $this->fetch('meetcourse_list');
        } else {
            // $html = $this->fetch('course_w3g_list');
        }
        $course['data'] = $html;
        echo json_encode($course);
        exit;

    }

    public function getmeetoneCourseList()
    {

        $map['tid']        = intval($_GET['tid']);
        $map['is_del']     = 0;
        $map['pay_status'] = 3;
        $course            = M("zy_order_teacher")->where($map)->order('rand()')->findPage(2);
        foreach ($course['data'] as $key => $val) {
            if ($val['type'] == 1) {
                $course['data'][$key]['type'] = "在线试听";
            }
            if ($val['type'] == 2) {
                $course['data'][$key]['type'] = "线下试听";
            }
        }

        $this->assign("course", $course);
        if ($this->is_pc) {
            $html = $this->fetch('meetone_list');
        } else {

        }
        $course['data'] = $html;
        echo json_encode($course);
        exit;
    }

    public function getliveCourseList()
    {

        $limit = 9;
        $tid   = intval($_GET['tid']);

        $vmap['is_del']      = 0;
        $vmap['is_activity'] = 1;
        $vmap['type']        = 2;
        $vmap['listingtime'] = array('lt', time());
        $vmap['uctime']      = array('gt', time());
        $vmap['teacher_id']  = $tid;
        $data                = M('zy_video')->where($vmap)->order('rand()')->findPage(2);

        foreach ($data['data'] as $key => &$val) {
            $count              = M('zy_video_section')->where(array('vid' => $val['id'], 'pid' => ['gt', '0']))->count();
            $val['section_num'] = $count;
            //如果为管理员/机构管理员自己机构的课程 则免费
            if (is_admin($this->mid) || $val['is_charge'] == 1) {
                $val['t_price'] = 0;
            }
            if (is_school($this->mid) == $val['mhm_id'] && $val['mhm_id']) {
                $val['t_price'] = 0;

            }
            //如果是讲师自己的课程 则免费
            $mid     = $this->mid;
            $thistid = M('zy_teacher')->where('uid =' . $mid)->getField('id');
            if ($mid == intval($val['uid']) || $thistid == $val['teacher_id']) {
                $val['t_price'] = 0;
            }

            if ($thistid == $val['teacher_id'] && $val['teacher_id']) {
                $val['t_price'] = 0;
            }

            if ($val['live_type'] == 1) {
                $livetall = M('zy_live_zshd')->where(array('live_id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->field('speaker_id')->select();
            }
            if ($val['live_type'] == 3) {
                $livetall = M('zy_live_gh')->where(array('live_id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->field('speaker_id')->select();
            }
            if ($val['live_type'] == 4) {
                $livetall = M('zy_live_cc')->where(array('live_id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->field('speaker_id')->select();
            }
            if ($thistid) {
                $tids = trim(implode(',', array_unique(getSubByKey($livetall, 'speaker_id'))), ',');
                $tids = "," . $tids . ',';

                $chtid = ',' . $thistid . ',';

                if (strstr($tids, $chtid)) {
                    $val['t_price'] = 0;
                }
            }
        }
        unset($val);
        $this->assign("live", $data);
        if ($this->is_pc) {
            $html = $this->fetch('live_list');
        } else {
           // $html = $this->fetch('course_w3g_list');
        }
        $data['data'] = $html;
        echo json_encode($data);exit;
        exit;
    }

    public function article()
    {
        $this->teacher_view();
        $this->display();
    }
    public function checkDeatil()
    {
        $map             = array("id" => $_GET['aid'], 'is_del' => 0);
        $teacher_article = M("zy_teacher_article")->where($map)->find();
        if (!$teacher_article) {
            $this->error("文章不存在");
        }
        $this->teacher_view();
        $this->assign($teacher_article);
        $this->display();
    }
    /**
     * 讲师的课程
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-02-11
     * @return   [type]                         [description]
     */
    public function course()
    {
        $marketConf = model("Xdata")->get("admin_Config:marketConfig");
        $order_switch = $marketConf['order_switch'];
        $this->teacher_view();
        $tid = intval($_GET['id']);
        if ($this->is_pc) {

            $type = t($_GET['type']);
            if (!$type) {
                $type = 'course';
            }
            $t_arr = ['course' => 1, 'live' => 2, 'classes' => 6];
            // 课程类型 1:点播 2:直播 3:线下课程 6:班级
            switch ($type) {
                case 'under_course':
                    //线下课程
                    $mtmap['teacher_id']  = $tid;
                    $mtmap['is_del']      = 0;
                    $mtmap['is_activity'] = 1;
                    $mtmap['uctime']      = ['gt', time()];
                    $meetcourse           = M("zy_teacher_course")->where($mtmap)->order('ctime desc')->findPage(6);
                    foreach ($meetcourse['data'] as &$val) {
                        $val['price']   = $val['course_price'];
                        $val['t_price'] = $val['course_price'];
                        $val['price']   = getPrice($val, $this->mid);
                    }
                    unset($val);
                    $this->assign("list", $meetcourse);
                    $teacher_uid = M('zy_teacher')->where('id=' . $tid)->getField('uid');
                    $this->assign('teacher_uid', $teacher_uid);
                    $tpl = 'line_video';
                    break;
                case 'course':
                case 'live':
                case 'classes':
                    $tid        = intval($_GET['id']);
                    $time       = time();
                    $uid        = M('zy_teacher')->where('id =' . $tid)->getField('uid');
                    $video_type = $t_arr[$type];
                    $field      = "id,uid,video_title,mhm_id,cover,teacher_id,v_price,t_price,vip_level,is_charge,endtime,starttime,
                               is_tlimit,endtime,starttime,limit_discount,uid,teacher_id,type,video_order_count,video_order_count_mark";
                    $video_livewhere = "type = {$video_type} AND (uid = {$uid} OR teacher_id=$tid) AND is_del=0 AND
                                is_activity=1 AND uctime>$time AND listingtime<$time";

                    $video_live_data = M("zy_video")->where($video_livewhere)->field($field)->order('ctime desc')->findPage(8);

                    foreach ($video_live_data['data'] as $key => &$val) {
                        $order_switch && $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
                        $changeprice  = getPrice($val, $this->mid, true, true);
                        $val['price'] = $changeprice['price'];
                    }
                    unset($val);
                    $this->assign("video_live_data", $video_live_data);
                    $tpl = 'video_live';
                    break;
                default:
                    break;
            }
            $this->assign('mid', $this->mid);
            $this->assign('type', $type);
            $this->assign('action', in_array(ACTION_NAME,['course','view']));
            $this->display($tpl);
        } else {
            $time   = time();
            $uid    = M('zy_teacher')->where('id =' . $tid)->getField('uid');
            $where  = " (uid = {$uid} OR teacher_id=$tid) AND is_del=0 AND type=1 AND is_activity=1 AND uctime>$time AND listingtime<$time";
            $course = M("zy_video")->where($where)->order('ctime desc')->findPage(6);
            foreach ($course['data'] as $key => $val) {
                $count                               = M('zy_video_section')->where(array('vid' => $val['id'], 'pid' => ['gt', '0']))->count();
                $course['data'][$key]['section_num'] = $count;
                $changeprice                         = getPrice($val, $this->mid, true, true);
                $course['data'][$key]['price']       = $changeprice['price'];
            }

            //教师直播课程

            $where = " (uid = {$uid} OR teacher_id=$tid) AND is_del=0 AND type=2 AND is_activity=1 AND uctime>$time AND listingtime<$time";
            $data  = M("zy_video")->where($where)->order('ctime desc')->findPage(6);
            foreach ($data['data'] as $key => $val) {
                $count                             = M('zy_video_section')->where(array('vid' => $val['id'], 'pid' => ['gt', '0']))->count();
                $data['data'][$key]['section_num'] = $count;
                $changeprice                       = getPrice($val, $this->mid, true, true);
                $data['data'][$key]['price']       = $changeprice['price'];
            }

            $meetonemap['tid']        = $tid;
            $meetonemap['is_del']     = 0;
            $meetonemap['pay_status'] = 3;
            $meetone                  = M("zy_order_teacher")->where($meetonemap)->order('ctime desc')->findPage(6);
            foreach ($meetone['data'] as $key => $val) {
                if ($val['type'] == 1) {
                    $meetone['data'][$key]['type'] = "在线试听";
                }
                if ($val['type'] == 2) {
                    $meetone['data'][$key]['type'] = "线下试听";
                }
            }

            //线下课程
            $mtmap['teacher_id']  = $tid;
            $mtmap['is_del']      = 0;
            $mtmap['is_activity'] = 1;
            $meetcourse           = M("zy_teacher_course")->where($mtmap)->order('ctime desc')->findPage(6);
            foreach ($meetcourse['data'] as $key => $val) {
                $meetcourse['data'][$key]['price'] = $val['course_price'];
                $val['t_price']                    = $val['course_price'];
                $meetcourse['data'][$key]['price'] = getPrice($val, $this->mid);
            }

            $this->assign("meetcourse", $meetcourse);
            $this->assign("meetone", $meetone);
            $this->assign('mid', $this->mid);
            $this->assign("live", $data);
            $this->assign("course", $course);
            $this->display();
        }
    }

    public function getCourseList()
    {

        $tid  = intval($_GET['tid']);
        $type = intval(t($_GET['type']));
        $time = time();

        $order = ($_GET['orderby'] == 'hot') ? 'video_order_count desc' : 'ctime desc';
        if ($type == 3) {
            //教师点播课程
            $uid                     = M('zy_teacher')->where('id=' . $_GET['tid'])->getField('uid');
            $teacher_id              = intval($_GET['tid']);
            $videomap['_string']     = " uid = {$uid} OR teacher_id = {$teacher_id}";
            $videomap['is_del']      = 0;
            $videomap['type']        = 1;
            $videomap['is_activity'] = 1;
            $videomap['uctime']      = array('gt', time());
            $videomap['listingtime'] = array('lt', time());

            $course = D('ZyVideo', 'course')->where($videomap)->order($order)->findPage(6);
            foreach ($course['data'] as $key => $val) {
                $section['vid']                      = $val['id'];
                $count                               = M('zy_video_section')->where(array('vid' => $val['id'], 'pid' => ['gt', '0']))->count();
                $course['data'][$key]['section_num'] = $count;
                $changeprice                         = getPrice($val, $this->mid, true, true);
                $course['data'][$key]['price']       = $changeprice['price'];
            }
            $this->assign("course", $course);
            $html           = $this->fetch('course_list');
            $course['data'] = $html;
            echo json_encode($course);
            exit;
        } else if ($type == 1) {
            //教师直播课程

            if ($this->base_config['live_opt'] == 1) {
                $map['speaker_id']   = $tid;
                $map['is_del']       = 0;
                $map['is_active']    = 1;
                $field               = 'id,subject,roomid,startDate,invalidDate,teacherJoinUrl,studentJoinUrl,teacherToken,assistantToken,studentClientToken,live_id';
                $live_data           = M('zy_live_zshd')->where($map)->order('invalidDate asc')->field($field)->select();
                $live_id             = trim(implode(',', array_unique(getSubByKey($live_data, 'live_id'))), ',');
                $vmap['id']          = ['in', $live_id];
                $vmap['is_del']      = 0;
                $vmap['is_activity'] = 1;
                $vmap['type']        = 2;
                $vmap['listingtime'] = array('lt', time());
                $vmap['uctime']      = array('gt', time());
                $live                = M('zy_video')->where($vmap)->order($order)->findPage(6);

            } else if ($this->base_config['live_opt'] == 2) {

            } else if ($this->base_config['live_opt'] == 3) {
                $map['speaker_id'] = $tid;
                $map['is_del']     = 0;
                $map['is_active']  = 1;
                $field             = 'live_id';
                $live_data         = M('zy_live_gh')->where($map)->order('invalidDate asc')->field($field)->select();

                $live_id             = trim(implode(',', array_unique(getSubByKey($live_data, 'live_id'))), ',');
                $vmap['id']          = ['in', $live_id];
                $vmap['is_del']      = 0;
                $vmap['is_activity'] = 1;
                $vmap['type']        = 2;
                $vmap['listingtime'] = array('lt', time());
                $vmap['uctime']      = array('gt', time());
                $live                = M('zy_video')->where($vmap)->order($order)->findPage(6);

               // $val['url'] = $this->gh_config['video_url'].'/teacher/index.html?liveClassroomId='.$val['room_id'].'&customer='.$this->gh_config['customer'].'&customerType=taobao&sp=0';
            } else if ($this->base_config['live_opt'] == 4) {
                $map['speaker_id']   = $tid;
                $map['is_del']       = 0;
                $map['is_active']    = 1;
                $field               = 'id,subject,roomid,startDate,invalidDate,teacherJoinUrl,studentJoinUrl,teacherToken,assistantToken,studentClientToken,studentToken,live_id';
                $live_data           = M('zy_live_cc')->where($map)->order('invalidDate asc')->field($field)->select();
                $live_id             = trim(implode(',', array_unique(getSubByKey($live_data, 'live_id'))), ',');
                $vmap['id']          = ['in', $live_id];
                $vmap['is_del']      = 0;
                $vmap['is_activity'] = 1;
                $vmap['type']        = 2;
                $vmap['listingtime'] = array('lt', time());
                $vmap['uctime']      = array('gt', time());
                $live                = M('zy_video')->where($vmap)->order($order)->findPage(6);

            }

            foreach ($live['data'] as $key => $val) {
                $count                             = M('zy_video_section')->where(array('vid' => $val['id'], 'pid' => ['gt', '0']))->count();
                $live['data'][$key]['section_num'] = $count;
                //如果为管理员/机构管理员自己机构的课程 则免费
                if (is_admin($this->mid) || $val['is_charge'] == 1) {
                    $live['data'][$key]['t_price'] = 0;
                }
                if (is_school($this->mid) == $val['mhm_id'] && $val['mhm_id']) {
                    $live['data'][$key]['t_price'] = 0;

                }
                //如果是讲师自己的课程 则免费

                $mid     = $this->mid;
                $thistid = M('zy_teacher')->where('uid =' . $mid)->getField('id');
                if ($mid == intval($live['data'][$key]['uid']) || $thistid == $live['data'][$key]['teacher_id']) {
                    $live['data'][$key]['t_price'] = 0;
                }

                if ($thistid == $live['data'][$key]['teacher_id'] && $live['data'][$key]['teacher_id']) {
                    $live['data'][$key]['t_price'] = 0;
                }

                if ($val['live_type'] == 1) {
                    $livetall = M('zy_live_zshd')->where(array('live_id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->field('speaker_id')->select();
                }
                if ($val['live_type'] == 3) {
                    $livetall = M('zy_live_gh')->where(array('live_id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->field('speaker_id')->select();
                }
                if ($val['live_type'] == 4) {
                    $livetall = M('zy_live_cc')->where(array('live_id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->field('speaker_id')->select();
                }
                if ($thistid) {
                    $tids = trim(implode(',', array_unique(getSubByKey($livetall, 'speaker_id'))), ',');
                    $tids = "," . $tids . ',';

                    $chtid = ',' . $thistid . ',';

                    if (strstr($tids, $chtid)) {
                        $live['data'][$key]['t_price'] = 0;
                    }
                }
            }

            $this->assign("live", $live);
            $html         = $this->fetch('live_list');
            $live['data'] = $html;
            echo json_encode($live);
            exit;
        } else if ($type == 4) {

            $order             = ($_GET['orderby'] == 'hot') ? 'id desc' : 'ctime desc';
            $map['tid']        = intval($_GET['tid']);
            $map['is_del']     = 0;
            $map['pay_status'] = 3;
            $course            = M("zy_order_teacher")->where($map)->order('rand()')->findPage(6);
            foreach ($course['data'] as $key => $val) {
                if ($val['type'] == 1) {
                    $course['data'][$key]['type'] = "在线试听";
                }
                if ($val['type'] == 2) {
                    $course['data'][$key]['type'] = "线下试听";
                }
            }

            $this->assign("course", $course);

            $html         = $this->fetch('meetone_list');
            $live['data'] = $html;
            echo json_encode($course);
            exit;

        } else if ($type == 2) {
            $order                   = ($_GET['orderby'] == 'hot') ? 'course_order_count desc' : 'ctime desc';
            $coursmap['teacher_id']  = $tid;
            $coursmap['is_del']      = 0;
            $coursmap['is_activity'] = 1;
            $course                  = M("zy_teacher_course")->where($coursmap)->order($order)->findPage(6);
            foreach ($course['data'] as $key => $val) {
                $teacher                       = M("zy_teacher")->where('id=' . $tid)->field('name')->find();
                $course['data'][$key]['price'] = $val['course_price'];
                $val['t_price']                = $val['course_price'];
                $course['data'][$key]['price'] = getPrice($val, $this->mid);
            }

            $this->assign("course", $course);
            $html           = $this->fetch('meetcourse_list');
            $course['data'] = $html;
            echo json_encode($course);
            exit;

        }

    }
    public function style()
    {
        $this->teacher_view();
        $this->display();
    }
    public function details()
    {
        $this->teacher_view();
        $this->display();
    }
    public function review()
    {
        $this->teacher_view();
        $this->display();
    }

    /**
     * 获取讲师课程方法
     */
    public function getVideoList()
    {
        $teacher_id = intval($_GET['tid']);
        $order      = "id DESC";
        $time       = time();
        $where      = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time AND teacher_id= $teacher_id";
        $size       = 12;
        $data       = D('ZyVideo', 'course')->where($where)->order($order)->findPage($size);
        foreach ($data['data'] as &$val) {
            $val['imageurl'] = getAttachUrlByAttachId($val['cover']);

        }
        unset($val);
        if ($data['data']) {
            $this->assign('listData', $data['data']);
            $html = $this->fetch('video_list');
        } else {
            $html = "";
        }
        $data['data'] = $html;
        echo json_encode($data);
        exit;
    }
    //直播数据处理
    protected function live_data($live_type, $id)
    {
        $count = 0;
        //第三方直播类型
        if ($live_type == 3) {
            $live_data = M('zy_live_gh')->where(array('live_id' => $id, 'is_del' => 0))->order('endTime asc')->select();
            if ($live_data) {
                foreach ($live_data as $item => $value) {
                    if ($value['endTime'] < time()) {
                        $count = $count + 1;
                    }
                    $startDate   = $value['beginTime'];
                    $invalidDate = $value['endTime'];
                }
            } else {
                $live_data = array(1);
                $count     = 1;
            }
        } elseif ($live_type == 1) {
            $live_data = M('zy_live_zshd')->where(array('live_id' => $id, 'is_del' => 0))->order('invalidDate asc')->select();
            if ($live_data) {
                foreach ($live_data as $item => $value) {
                    if ($value['invalidDate'] < time()) {
                        $count = $count + 1;
                    }
                    $startDate   = $value['startDate'];
                    $invalidDate = $value['invalidDate'];
                }
            } else {
                $live_data = array(1);
                $count     = 1;
            }
        }
        $live_data['count']       = count($live_data);
        $live_data['now']         = $count;
        $live_data['startDate']   = $startDate;
        $live_data['invalidDate'] = $invalidDate;

        return $live_data;
    }

    public function getTeachNote()
    {
        $where          = "is_del=0";
        $order          = "ctime desc";
        $course_teacher = intval($_GET['id']);
        $teacher_info   = $this->teacher->getTeacherInfo($course_teacher);
        $inSql          = "SELECT course_id FROM " . C('DB_PREFIX') . "zy_teacher_course WHERE course_teacher=" . $teacher_info['uid'];
        $where .= " AND course_id IN($inSql)";
        $data = M("zy_teacher_review")->where($where)->order($order)->findPage(10);
        if ($data['data']) {
            foreach ($data['data'] as $key => $value) {
                $data['data'][$key]["course_info"] = M("zy_teacher_course")->where("course_id=" . $value["course_id"])->find();
                $data['data'][$key]["user_info"]   = M("user")->where('uid=' . $value["uid"])->field('uname')->find();
            }
            $this->assign('listData', $data['data']);
            $this->assign('course_teacher', $course_teacher);
            $this->assign('uid', $this->mid);
            $html = $this->fetch('teacher_note');
        } else {
            $html = "<div style=\"margin-top:20px;\">暂无评论信息T_T</div>";
        }
        $data['data'] = $html;
        echo json_encode($data);
        exit;
    }

    public function addreview()
    {
        //要添加的数据
        $map = array(
            'course_id'    => intval($_POST['id']),
            'description'  => t($_POST['description']),
            'skill'        => t($_POST['skill']),
            'ctime'        => time(),
            'Professional' => t($_POST['Professional']),
            'attitude'     => t($_POST['attitude']),
            'star'         => t($_POST['star']),
            'uid'          => $this->mid,
        );
        $res = M("zy_teacher_review")->data($map)->add();

        if ($res) {
            $_data['review_count'] = array('exp', '`review_count` + 1');
            //套餐
            M('zy_teacher')->where(array('id' => array('eq', intval($_POST["teacher_id"]))))->save($_data);
            exit(json_encode(array('status' => '1', 'info' => '评论成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '评论失败')));
        }
    }
    public function delreview()
    {
        $id  = intval($_GET["id"]);
        $res = M("zy_teacher_review")->where("id=" . $id)->data(array("is_del" => 1))->save();
        if ($res) {
            $_data['review_count'] = array('exp', '`review_count` - 1');
            //套餐
            M('zy_teacher')->where(array('id' => array('eq', intval($_GET["teacher_id"]))))->save($_data);
            exit(json_encode(array('status' => '1', 'info' => '删除成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '删除失败')));
        }
    }
    public function buyCourse()
    {
        $map = array(
            'uid'          => $this->mid,
            'course_id'    => intval($_POST["course_id"]),
            'course_price' => $_POST["course_price"],
            'teacher_id'   => intval($_POST["teacher_id"]),
            'teach_way'    => intval($_POST["teach_way"]),
            'ctime'        => time(),
        );
        $course_name = $_POST["course_name"];
        if (!$this->mid) {
            $this->ajaxReturn('', '请先登录', '1');
        }
        if (!$_POST['course_id']) {
            $this->ajaxReturn('', '没有选择课程', '1');
        }
        if (M("zy_order_course")->where(array("uid" => $this->mid, "course_id" => intval($_POST['course_id'])))->find()) {
            $this->ajaxReturn('', '您已预约此课程', '1');
        }
        if (!D('ZyLearnc', 'classroom')->isSufficient($this->mid, $_POST["course_price"], 'balance')) {
            $this->ajaxReturn('', '可支配的学币不足', '3');
        }
        $res = M("zy_order_course")->add($map);
        if ($res) {
            M()->query("UPDATE `" . C('DB_PREFIX') . "zy_teacher` SET `reservation_count`=`reservation_count`+1 WHERE `id`=" . intval($_POST["teacher_id"]));
            //发送系统消息
            $teacher = M('zy_teacher')->where('id=' . $_POST['teacher_id'] . ' and is_del=0')->field("name,uid")->find();
            //扣除学币
            D("ZyLearnc", "classroom")->consume($this->mid, $_POST["course_price"]);
            //给学生发送信息
            $s['uid']   = $this->mid;
            $s['title'] = "约课成功";
            $s['body']  = "成功预约" . $teacher["name"] . "老师的课" . ',联系方式：' . getUserContact($teacher["uid"]);
            $s['ctime'] = time();
            model('Notify')->sendMessage($s);
            //给老师发送信息
            $t['uid']   = $teacher["uid"];
            $t['title'] = "有学生约您课了！";
            $t['body']  = "您的课程" . $course_name . "被" . getUserName($this->mid) . "预约！联系方式：" . getUserContact($this->mid);
            $t['ctime'] = time();
            model('Notify')->sendMessage($t);
            exit(json_encode(array('status' => '1', 'info' => '约课成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '约课失败')));
        }
    }
    public function doLogin()
    {
        $login    = addslashes($_POST['login_email']);
        $password = trim($_POST['login_password']);
        $remember = intval($_POST['login_remember']);
        $result   = $this->passport->loginLocal($login, $password, $remember);
        if (!$result) {
            $status = 0;
            $info   = $this->passport->getError();
            $data   = 0;
        } else {
            $this->redirect('/');
        }
    }

    /**
     * 取得评论列表
     *
     * @param boolean $return
     *            是否返回数据，如果不是返回，则会直接输出Ajax JSON数据
     * @return void|array
     */
    public function getreList($return = false)
    {
        $map['tid'] = t($_GET['tid']);
        // if (isset($_GET['type'])) {
        //     $map['type'] = t($_GET['type']);
        //     if ($map['type'] == 0) {
        //         unset($map['type']);
        //     }
        // }
        // if (isset($_GET['order'])) {
        //     $order = t($_GET['order']);
        //     if ($order == "default") {
        //         $order = "review_collect_count DESC";
        //     }
        //     if ($order == "rentime") {
        //         $order = "ctime DESC";
        //     }
        // }
        $map['type'] = 4;
        // $size = intval(getAppConfig('video_list_num', 'page', 10));
        $data = M('zy_review')->where($map)->order('ctime DESC')->findPage(15);
        if ($data['data']) {
            foreach ($data['data'] as $k => $v) {
                $v['ctime'] = getDateDiffer($v['ctime']); //格式化时间数据
                if ($v['type'] == 1) {
                    //$data['data'][$k]['oid'] = getVideoNameForID($v['oid']);
                    $data['data'][$k]['type_name'] = '视频课程';
                } else if ($v['type'] == 2) {
                    $data['data'][$k]['type_name'] = '套餐课程';
                } else if ($v['type'] == 3) {
                    //$data['data'][$k]['oid'] = getAlbumNameForID($v['oid']);
                    $data['data'][$k]['type_name'] = '线下课程';
                } else if ($v['type'] == 4) {
                    $data['data'][$k]['type_name'] = '讲师评价';
                }
                $data['data'][$k]['tname'] = M('zy_teacher')->where('id =' . $v['tid'])->getField('name');
                $data['data'][$k]['star']  = $v['star'] / 20;
            }
            if ($data['html'] == null) {
                $data['html'] = '';
            }
            $this->assign('listData', $data['data']);
            $html = $this->fetch('view_list');
        } else {
            $html = '暂无此类评价';
            if ($data['html'] == null) {
                $data['html'] = '';
            }
        }
        $data['data'] = $html;
        if ($return) {
            return $data;
        } else {
            echo json_encode($data);
            exit();
        }

    }
    /**
     * 设置赞+1
     */
    public function addZan()
    {
        $id  = intval($_POST['id']);
        $map = array(
            'uid'        => $this->mid,
            'article_id' => $id,
        );
        $res = M('zy_article_praise')->where($map)->find();
        if ($res) {
            echo "500";
            exit;
        } else {
            M('zy_article_praise')->add($map);
            M('zy_teacher_article')->where('id=' . $id)->setInc('praise');
            echo 200;
            exit;
        }
    }

    /**
     * 设置有用+1
     */
    public function addyong()
    {
        $id  = intval($_POST['id']);
        $map = array(
            'uid'       => $this->mid,
            'review_id' => $id,
        );
        $res = M('zy_review_help')->where($map)->find();
        if ($res) {
            echo "500";
            exit;
        } else {
            M('zy_review_help')->add($map);
            M('zy_review')->where('id=' . $id)->setInc('yong');
            echo 200;
            exit;
        }

    }

    /***
     * 添加评价
     */
    public function add()
    {
        if (isset($_POST)) {
            $data['star']               = t($_POST['score']) * 20;
            $data['review_description'] = filter_keyword(t($_POST['content']));
            $data['Professional']       = t($_POST['Professional']);
            $data['attitude']           = t($_POST['attitude']);
            $data['skill']              = t($_POST['skill']);
            $data['tid']                = t($_POST['tid']);
            $data['ctime']              = time();
            $data['uid']                = t($_POST['review_uid']);
            $data['oid']                = t($_POST['tid']);
            $data['type']               = 4;
            $data['review_source']      = 'web网页';
        }
        $res = M('zy_review')->add($data);
        if ($res) {
            $credit = M('credit_setting')->where(array('id' => 29, 'is_open' => 1))->field('id,name,score,count')->find();
            if ($credit['score'] > 0) {
                $rtype = 6;
                $note  = '评价讲师获得的积分';
            }
            model('Credit')->addUserCreditRule($this->mid, $rtype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

            $this->mzSuccess('评价成功');
        } else {
            $this->mzError('评价失败');
        }
    }

    public function buymeetteacher()
    {

        $map['id']  = t($_GET['tid']);
        $meettype   = $_GET['meetingtype'];
        $words      = $_GET['words'];
        $meetmoney  = $_GET['meetmoney'];
        $map['uid'] = $_GET['teauid'];

        $data = M('zy_teacher')->where($map)->field('id,uid,offline_price,name,online_price')->select();

        if ($meettype == 'online') {
            $money         = $data[0]['online_price'];
            $meettypetitle = '线上课程';
            $tdata['type'] = 1;
        }
        if ($meettype == 'offline') {
            $money         = $data[0]['offline_price'];
            $meettypetitle = '线下课程';
            $tdata['type'] = 2;
        }
        if ($meetmoney != $money) {
            echo "请勿篡改价格";
            exit;
        }

        if ($meetmoney == 0) {

            $tdata['price']      = $money;
            $tdata['ctime']      = time();
            $tdata['uid']        = $this->mid;
            $tdata['pay_status'] = 3;
            $tdata['tid']        = t($_GET['tid']);
            $tdata['words']      = $words;
            if ($money == 0) {
                $tdata['pay_status'] = 3;
                $res                 = M('zy_order_teacher')->add($tdata);
                if ($res) {
                    $credit = M('credit_setting')->where(array('id' => 30, 'is_open' => 1))->field('id,name,score,count')->find();
                    if ($credit['score'] > 0) {
                        $ytype = 6;
                        $note  = '预约讲师获得的积分';
                    }
                    model('Credit')->addUserCreditRule($this->mid, $ytype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

                    $this->success("预约成功");
                } else {
                    $this->success("预约失败");
                }
            }
        }

        $this->assign('money', $money);
        $this->assign('words', $words);
        $this->assign('meettype', $meettype);
        $this->assign('meettypetitle', $meettypetitle);
        $this->assign('tid', $map['id']);
        $this->assign('data', $data[0]);
        $this->assign('tuid', $map['uid']);

        $this->display();
    }

    /**
     * 获取关注、粉丝信息
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2018-02-11
     * @return array
     *
     */
    public function follow()
    {
        $id    = intval($_GET['id']);
        $limit = 12;
        M('zy_teacher')->where('id=' . $id)->setInc('views');
        $teaMap = array('id' => $id, 'is_del' => 0, 'verified_status' => 1);
        $data   = $this->teacher->getTeacherInfoByMap($teaMap);
        //设置seo详情
        $this->seo = model('Seo')->installSeo(['_title' => $data['name'], '_keywords' => $data['info']], $this->seo);
        if (!$data) {
            $this->assign('isAdmin', 1);
            $this->assign('jumpUrl', U('classroom/Teacher/index'));
            $this->error('没有找到该教师!');
        }
        $tuid = D('ZyTeacher', 'classroom')->getTeacherStrByMap(['id' => $id], 'uid');

        //讲师详情 背景
        $data['background'] = getAttachUrlByAttachId($data['background_id']);

        //获取关注信息
        $follow_user         = model('Follow')->getFollowingList($tuid, '', $limit);
        $follow_user['data'] = $this->followData($follow_user['data']);
        //获取粉丝信息
        $follow_fans         = model('Follow')->getFollowerList($tuid, $limit);
        $follow_fans['data'] = $this->followData($follow_fans['data']);

        //获取用户关注状态
        $fstatus = M('UserFollow')->where(array('uid' => $this->mid, 'tid' => $id))->find();
        if ($fstatus) {
            $this->assign("isfollow", true);
        }

        $this->assign('data', $data);
        $this->assign('follow_user', $follow_user);
        $this->assign('follow_fans', $follow_fans);
        $this->display();
    }

    /**
     * 关注/粉丝 数据处理
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2018-02-11
     * @return array
     *
     */
    public function followData($data)
    {
        //获取默认机构
        $default_school = $this->open_school ? D('School', 'school')->getDefaultSchol('id') : $this->school_id;
        foreach ($data as $k => $v) {
            $v['uname'] = getUserName($v['fid']);
            if ($this->open_school) {
                $mhm_id      = model('User')->where(['uid' => $v['fid']])->getField('mhm_id');
                $mhm_id      = D('School', 'school')->where(['id' => $mhm_id])->getField('uid') ? $mhm_id : $default_school;
                $school      = D('School', 'school')->getSchoolFindStrByMap(['id' => $mhm_id], 'title,doadmin');
                $v['school'] = $school['title'];
                $v['domain'] = getDomain($school['doadmin'], $mhm_id);
            }
            $v['intro'] = model('User')->where(['uid' => $v['fid']])->getField('intro') ?: '此人较懒，什么都没有留下!';
            $data[$k]   = $v;
        }
        return $data;
    }

    /**
     * 讲师简介
     * @return array
     *
     */
    public function about()
    {
        $this->teacher_view();
        $this->display();
    }

    /**
     * 获取讲师的下拉选择列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-04
     * @return   [type]                         [description]
     */
    public function getSelectTeacherOptions()
    {
        $mhm_id                   = $_GET['mhm_id'];
        $map                      = ['is_del' => 0, 'verified_status' => 1];
        $mhm_id && $map['mhm_id'] = $mhm_id;
        $teachers                 = D('ZyTeacher', 'classroom')->where($map)->field(['id', 'name'])->select();
        if ($this->isAjax()) {
            $this->ajaxReturn($teachers, '获取成功', 1);
        }
        exit;
    }

    //客服咨询
    public function consultation(){
        $this->display();
    }
}
