<?php
namespace App\classroom\Lib\Service;

use Eduline\Service;

/**
 * 讲师api
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */

class TeacherService extends Service
{
    private $teacher;

    public function __construct()
    {
        parent::__construct();
        $this->teacher = D('ZyTeacher', 'classroom');

    }

    /**
     * Eduline获取讲师分类接口
     * 参数：
     * return   分类数据或者错误提示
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
        $selCate = model('CategoryTree')->setTable('zy_teacher_category')->getNetworkList(0, 1, $isMhm, $mhm_id);
        return $this->parseToData($selCate ?array_values($selCate): [], 1, '获取成功', 200);
    }
    /**
     * Eduline获取讲师列表接口
     * 参数：
     * page 页数
     * count 每页条数
     * return   用户数据或者登录错误提示
     */
    public function getList()
    {
        //排序规则
        $orders = array(
            'default' => 'id desc',
            'new'     => 'ctime desc',
            'hot'     => 'reservation_count desc',
        );
        $map = array('is_del' => 0,'verified_status'=>1);
        //如果是机构--只查询机构内容
        if($this->mhm_id){
            $map['mhm_id'] = $this->mhm_id;
        }else if(OPEN_SCHOOL){
            // 默认机构
            $default = D('School','school')->getDefaultSchol('id');
            $map['_string']  = " (mhm_id=0 OR mhm_id=" . $default . ') ';
        }

        $cateId = intval($this->data['cateId']);
        if ($cateId > 0) {
            $cateIds                 = model('CategoryTree')->setTable('zy_teacher_category')->getSubCateIdByPid($cateId);
            $idlist                  = implode(',', $cateIds);
            $category                = $cateId . ',' . $idlist;
            $map['teacher_category'] = ['in', trim($category, ',')];
        }
        //排序条件
        $orderBy     = $this->data['orderBy'];
        $order       = $orders[$orderBy] ? $orders[$orderBy] : $orders['default'];

        // $teacherData = $this->teacher->where($map)->order($order)->findPage($this->count);
        $teacherData = $this->teacher->where($map)->field('id,uid,name,mhm_id,info,head_id,course_count')->order($order)->findPage($this->count);
        if (!$teacherData['data'] || $teacherData['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }

        //计算每个教师的课程总数
        foreach ($teacherData['data'] as $key => &$val) {
            if ($this->open_school) {
                $status = D('School', 'school')->getSchooldStrByMap(array('id' => $val['mhm_id']), 'status');
                if ($status == 0) {
                    unset($teacherData[$key]);
                    continue;
                }
            }

            // $time                              = time();
            // $where                             = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time AND teacher_id= " . $val['id'];
            // $val['video_count']  = D('ZyVideo', 'course')->where($where)->count();
            $val['headimg']      = getCover($val['head_id'], 150, 150);
            // $val['follow_state'] = model('Follow')->getFollowState($this->mid, $val['uid']);
            $count_info['video_count']         = $val['course_count']; //(int)D('ZyVideo','course')->where(['teacher_id'=>$val['id']])->count() ?:'0';
            // $val['title']        = M('zy_teacher_title_category')->where(['zy_teacher_title_category_id' => $val['title_category']])->getField('title');
            // $val['ext_info']     = model('User')->formatForApi($count_info, $val['uid'], $this->mid);
            if ($this->open_school) {
                // $val['school_info'] = D('School', 'school')->getSchoolInfoById($val['mhm_id']);
                $val['school_info'] = M('school')->where(['id'=>$val['mhm_id']])->field('id,title')->find();
            }
        }
        unset($val);
        return $this->parseToData($teacherData['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * 搜索教师
     */
    public function searchTeacher()
    {
        $map['name']   = array('like', '%' . t($this->data['name']) . '%');
        $map['is_del'] = 0;
        if (isset($this->data['school_id'])) {
            $map['mhm_id'] = $this->school_id;
        }
        $teacherData = $this->teacher->where($map)->order('ctime DESC')->limit($this->_limit())->select();
        if (!$teacherData) {
            $this->exitJson(array());
        }
        //计算每个教师的课程总数
        foreach ($teacherData as &$val) {
            $time                = time();
            $where               = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time AND teacher_id= " . $val['id'];
            $val['video_count']  = D('ZyVideo', 'course')->where($where)->count() ?: '0';
            $val['headimg']      = getCover($val['head_id'], 150, 150);
            $val['follow_state'] = model('Follow')->getFollowState($this->mid, $val['uid']);
            // $count_info['video_count'] = $val['video_count']; //(int)D('ZyVideo','course')->where(['teacher_id'=>$val['id']])->count() ?:'0';
            $val['title']    = M('zy_teacher_title_category')->where(['zy_teacher_title_category_id' => $val['title_category']])->getField('title');
            $val['ext_info'] = model('User')->formatForApi([], $val['uid'], $this->mid);
            if ($this->open_school) {
                $val['school_info'] = D('School', 'school')->getSchoolInfoById($val['mhm_id']);
            }
        }
        unset($val);
        $this->exitJson($teacherData);
    }

    /**
     * Eduline获取讲师详情
     * teacher_id 讲师id
     * return   讲师的详情
     */
    public function getTeacherInfo()
    {
        $teacherId = intval($this->data['teacher_id']); //获取讲师id
        if (!$teacherId) {
            return $this->parseToData(['error_code' => 400], 0, '没有该讲师信息', 200);
        }
        $teacherInfo = $this->teacher->where(array('id' => $teacherId, 'is_del' => 0))->find();
        if ($teacherInfo) {
            $time                        = time();
            $teacherInfo['headimg']      = getCover($teacherInfo['head_id'], 150, 150);
            $teacherInfo['follow_state'] = model('Follow')->getFollowState($this->mid, $teacherInfo['uid']);
            $follow_count                = model('Follow')->getFollowCount($teacherInfo['uid']);
            foreach ($follow_count as $k => &$v) {
                $teacherInfo['follow_state']['follower'] = intval($v['follower']);
            }
            unset($v);
            $teacherInfo['ext_info']    = model('User')->formatForApi([], $teacherInfo['uid'], $this->mid);
            $where                      = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time AND teacher_id= " . $teacherId;
            $teacherInfo['video_count'] = D('ZyVideo', 'course')->where($where)->count() ?: '0';
            $teacherInfo['title']       = M('zy_teacher_title_category')->where(['zy_teacher_title_category_id' => $teacherInfo['title_category']])->getField('title');
            if ($this->open_school) {
                $teacherInfo['school_info'] = D('School', 'school')->getSchoolInfoById($teacherInfo['mhm_id'])?:(object)[];
            }
            return $this->parseToData($teacherInfo, 1, '获取成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '没有该讲师信息', 200);
    }

    /**
     * 获取讲师相关课程列表
     * 参数：
     * teacher_id 讲师id
     * return   讲师相关课程列表详情
     */
    public function getVideoList()
    {
        $teacher_id = intval($this->data['teacher_id']); //获取讲师id
        if (!$teacher_id) {
            return $this->parseToData(['error_code' => 400], 0, '没有该讲师信息', 200);
        }
        $order = 'id DESC';
        $time  = time();
        $where = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time AND teacher_id= $teacher_id AND type IN (1,2)";
        $data  = D('ZyVideo', 'course')->where($where)->order($order)->limit($this->_limit())->select();
        if (!$data) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        foreach ($data as $key => &$val) {
            $val['teacher_name']        = $this->teacher->where('id=' . $teacher_id)->getField('name');
            $val['video_section_count'] = M('zy_video_section')->where(array('vid' => $val['id'], 'pid' => ['gt', '0']))->count();
            $val['imageurl']            = getCover($val['cover'], 280, 160);
            $val['mz_price']            = getPrice($val, $this->mid, true, true);
            $val['price']               = $val['mz_price']['price'];
        }
        unset($val);
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    //获取套餐讲师列表
    public function groupTeacherList()
    {
        $albumid = intval($this->data['id']); //获取课程/套餐的id
        //查询套餐中的课程
        $videoStr            = trim(D('Album', 'course')->getVideoId($albumid), ',');
        $where['id']         = array('in', $videoStr);
        $where['teacher_id'] = array("gt", 0);
        $videoList           = M('ZyVideo')->where($where)->field("teacher_id")->select();
        foreach ($videoList as $key => $val) {
            $videoList[$key] = $val['teacher_id'];
        }
        $videoList   = array_flip(array_flip($videoList)); //去掉重复讲师id
        $videoList   = implode(',', $videoList);
        $str         = trim($videoList, ',');
        $teacherList = M('ZyTeacher')->where(array("id" => array('in', trim($str, ','))))->select();
        foreach ($teacherList as &$val) {
            $val['headimg']      = getCover($val['head_id'], 150, 150);
            $val['follow_state'] = model('Follow')->getFollowState($this->mid, $val['uid']);
            $val['title']        = M('zy_teacher_title_category')->where(['zy_teacher_title_category_id' => $val['title_category']])->getField('title');
        }
        unset($val);
        $this->exitJson($teacherList, 1);
    }

    /**
     * @name 获取讲师文章列表
     */
    public function getArticleList()
    {
        $map['tid']    = $this->teacher_id;
        $map['is_del'] = 0;
        $article       = M('zy_teacher_article')->where($map)->field(['id', 'cover', 'art_title', 'ctime'])->findPage($this->count);
        if ($article['data'] && $article['gtLastPage'] !== true) {
            foreach ($article['data'] as $k => $v) {
                $article['data'][$k]['id']    = (int) $v['id'];
                $article['data'][$k]['cover'] = (int) $v['cover'];
                $article['data'][$k]['image'] = getCover($v['cover']);
            }
            $this->exitJson($article['data'], 1);
        }
        $this->exitJson([], 0, '该讲师暂时没有文章');
    }
    /**
     * 获取讲师点评列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-23
     * @return   [type]                         [description]
     */
    public function getCommentList()
    {
        $teacherId = intval($this->data['teacher_id']); //获取讲师id
        if (!$teacherId) {
            return $this->parseToData(['error_code' => 400], 0, '没有该讲师信息', 200);
        }
        //获取讲师评价
        $where['tid']  = $teacherId;
        $where['type'] = 4;
        $data          = M("zy_review")->where($where)->order('review_collect_count desc')->findPage($this->data['count']);

        if ($data['data'] && $data['gtLastPage'] !== true) {
            foreach ($data['data'] as $key => $value) {
                $data['data'][$key]['strtime']      = friendlyDate($value['ctime']);
                $data['data'][$key]["course_title"] = M("zy_video")->where("id=" . $value["oid"])->getField('video_title');
                $data['data'][$key]["username"]     = getUsername($value['uid']);
                $data['data'][$key]['userface']     = getUserFace($value['uid'], 'm');
                $data['data'][$key]["skill"]        = (int) $data['data'][$key]["skill"] ?: 1;
                $data['data'][$key]["professional"] = (int) $data['data'][$key]["professional"] ?: 1;
                $data['data'][$key]["attitude"]     = (int) $data['data'][$key]["attitude"] ?: 1;
                $data['data'][$key]["count"]        = (int) M("zy_review")->where(array('parent_id' => $value['id']))->count();
                $data['data'][$key]['star']         = round($value['star'] / 20);
                unset($data['data'][$key]['is_del'], $data['data'][$key]['yong'], $data['data'][$key]['tid']);
            }
            return $this->parseToData($data['data'], 1, '获取成功', 200);
        }
        return $this->parseToData([], 1, '获取成功', 200);
    }

    /**
     * @name 预约试听
     */
    public function bespeak()
    {
        if (!$this->mid) {
            $this->exitJson((object) array(), 0, '请登录后再预约');
        }
        $tid = intval($this->teacher_id);
        if (!$tid) {
            $this->exitJson((object) array(), 0, '请选择你要预约的讲师');
        }
        $type = t($this->type);
        if (!in_array($type, array('online', 'offline'))) {
            $this->exitJson((object) array(), 0, '请选择正确的预约试听方式');
        }

        if ($type == "offline") {
            $type        = 2;
            $teacherInfo = M('zy_teacher')->where('id =' . $tid)->field(array('offline_price', 'name'))->find();
            $money       = $teacherInfo['offline_price'];
            $tname       = $teacherInfo['name'];
            $title       = $tname . "讲师的线下试听";
        } else {
            $type        = 1;
            $teacherInfo = M('zy_teacher')->where('id =' . $tid)->field(array('online_price', 'name'))->find();
            $money       = $teacherInfo['online_price'];
            $tname       = $teacherInfo['name'];
            $title       = $tname . "讲师的在线试听";
        }
        $tdata = array(
            'type'       => $type,
            'price'      => $money,
            'ctime'      => time(),
            'uid'        => $this->mid,
            'pay_status' => 1, //默认未支付
            'tid'        => $tid,
            'words'      => t($this->word),
        );
        if ($money == 0 || $money == '0.00') {
            //免费
            $tdata['pay_status'] = 3;
            $res                 = M('zy_order_teacher')->add($tdata);
            if ($res) {
                $this->exitJson(array('teacher_id' => $tid, 'is_free' => 1), 1, '预约成功');
            } else {
                $this->exitJson((object) array(), 0, '预约失败');
            }
        } else {
            $res = M('zy_order_teacher')->add($tdata);
            //需要收费
            $re     = D('ZyRecharge', 'classroom');
            $pay_id = $re->addRechange(array(
                'uid'      => $this->mid,
                'type'     => 1,
                'money'    => $money,
                'note'     => "预约：{$title}",
                'pay_type' => $this->pay_for,
            ));
            if (in_array($this->pay_for, array('alipay', 'wxpay'))) {
                if ($this->pay_for == 'alipay') {
                    $pay_data['alipay'] = $this->alipay(array(
                        'out_trade_no' => $pay_id,
                        'type'         => $type,
                        'tid'          => $tid,
                        'total_fee'    => $money,
                        'order_id'     => $res,
                        'subject'      => "预约：{$title}",
                    ));
                } elseif ($this->pay_for == 'wxpay') {
                    $pay_data['wxpay'] = $this->wxpay([
                        'out_trade_no' => $pay_id,
                        'type'         => $type,
                        'tid'          => $tid,
                        'total_fee'    => $money,
                        'order_id'     => $res,
                        'subject'      => "预约：{$title}",
                    ]);
                }
            } else {
                $pay_data['alipay'] = $this->alipay(array(
                    'out_trade_no' => $pay_id,
                    'type'         => $type,
                    'tid'          => $tid,
                    'total_fee'    => $money,
                    'order_id'     => $res,
                    'subject'      => "预约：{$title}",
                ));
                $pay_data['wxpay'] = $this->wxpay([
                    'out_trade_no' => $pay_id,
                    'type'         => $type,
                    'tid'          => $tid,
                    'total_fee'    => $money,
                    'order_id'     => $res,
                    'subject'      => "预约：{$title}",
                ]);
            }
            $pay_data['is_free'] = 0;
            $this->exitJson($pay_data, 1);
        }

    }

    /**
     * 讲师点评
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-23
     */
    public function addReview()
    {
        $tid = (int) $this->teacher_id;
        if (!$tid) {
            return $this->parseToData(['error_code' => 400], 0, '请选择要评价的讲师', 200);
        }
        //每个人只能点评一次
        $count = M('ZyReview')->where(
            [
                'oid'       => 0,
                'parent_id' => 0,
                'pid'       => 0,
                'uid'       => $this->mid,
                'type'      => 4,
                'tid'       => $tid,
            ]
        )->count();
        if ($count) {
            return $this->parseToData(['error_code' => 409], 0, '你已经点评了', 200);
        }

        $data['parent_id']          = 0;
        $data['pid']                = 0;
        $data['star']               = intval($this->data['score']) * 20; //分数
        $data['type']               = 4;
        $data['uid']                = intval($this->mid);
        $data['is_secret']          = intval($this->data['is_secret']);
        $data['oid']                = $tid;
        $data['review_source']      = '手机客户端';
        $data['review_description'] = filter_keyword(t($this->data['content']));
        $data['ctime']              = time();
        $data['tid']                = $tid;
        $data['skill']              = in_array((int) $this->data['skill'], [1, 2, 3]) ? (int) $this->data['skill'] : 1;
        $data['professional']       = in_array((int) $this->data['professional'], [1, 2, 3]) ? (int) $this->data['professional'] : 1;
        $data['attitude']           = in_array((int) $this->data['attitude'], [1, 2, 3]) ? (int) $this->data['attitude'] : 1;

        if (!$data['star']) {
            return $this->parseToData(['error_code' => 400], 0, '请给讲师打分', 200);
        }
        if ($data['review_description'] == '') {
            return $this->parseToData(['error_code' => 400], 0, '请输入评价内容', 200);
        }

        $i = M('ZyReview')->add($data);
        if ($i) {
            //点评之后 要计算此套餐的总评分
            $star = M('ZyReview')->where(array('tid' => $tid))->Avg('star');
            $star = round($star / 20);
            //操作积分
            model('Credit')->getCreditInfo($this->mid, 29);
            return $this->parseToData([], 1, '点评成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '点评失败', 200);
        }
    }

    private function _strReplace($str)
    {
        return str_replace('|', ',', substr($str, 1, strlen($str) - 2));
    }

    /**
     * 讲师认证页面数据接口
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-11-12
     */
    public function authInfo()
    {
        $verifyInfo = M('zy_teacher')->where('is_del=0 and uid=' . $this->mid)->find();

        if ($verifyInfo['attach_id']) {
            $a = explode('|', $verifyInfo['attach_id']);
            foreach ($a as $key => $val) {
                if ($val !== "") {
                    $attachInfo = D('attach')->where("attach_id=$a[$key]")->find();
                    $verifyInfo['img_url'][] = getImageUrl($attachInfo['save_path'] . $attachInfo['save_name']);
                }
            }
        }
        switch ($verifyInfo['verified_status']) {
            case '1':
                $status = '已认证';
                break;
            case '0':
                $status = '已提交认证，等待审核';
                break;
            case '2':
                // 安全过滤
                $type = t($this->type);
                if ($type == 'edit') {
                    $verifyInfo['identityIds']    = $this->_strReplace($verifyInfo['identity_id']);
                    $verifyInfo['attachIds']      = $this->_strReplace($verifyInfo['attach_id']);
                    $verifyInfo['other_data_ids'] = $this->_strReplace($verifyInfo['other_data']);
                    $status = '未通过认证，请修改资料后重新提交';
                } else {
                    $status = '未通过认证，原因：' . $verifyInfo['reason'];// . '<a style="color:#65addd" href="' . U('home/User/authTeacher', array('type' => 'edit')) . '">，修改资料重新提交认证</a>';
                }
                break;
            default:
                $status = '未认证';
                break;
        }
        //附件限制
        // $attach   = model('Xdata')->get("admin_Config:attachimage");
        // $imageArr = array('gif', 'jpg', 'jpeg', 'png', 'bmp');
        // foreach ($imageArr as $v) {
        //     if (strstr($attach['attach_allow_extension'], $v)) {
        //         $imageAllow[] = $v;
        //     }
        // }
        // $attachOption['attach_allow_extension'] = implode(', ', $imageAllow);
        // $attachOption['attach_max_size']        = $attach['attach_max_size'];
        // $this->assign('attachOption', $attachOption);

        if ($verifyInfo && OPEN_SCHOOL) {
            $verifyInfo['school'] = D('School', 'school')->getSchooldStrByMap(['id' => $verifyInfo['mhm_id']], 'title');
        }
        //获取认证讲师分类
        $cate = M('zy_teacher_category')->where(['zy_teacher_category_id' => ['in', trim($verifyInfo['fullcategorypath'], ',')]])->field('title')->findAll();
        $cate = getSubByKey($cate, 'title');
        if ($verifyInfo) {
            $verifyInfo['category']         = implode('--', $cate);
            $verifyInfo['cate']             = end($cate);
            $verifyInfo['fullcategorypath'] = trim($verifyInfo['fullcategorypath'], ',');
        }

        if (OPEN_SCHOOL) {
            $school = D('School', "school")->where(['is_del' => 0, 'status' => 1, 'is_agent' => 0])->field("id,title,is_default")->select();
        }
        // $teacher_cate = model('CategoryTree')->setTable('zy_teacher_category')->getNetworkList();
        // $teacher_cate = arrayUnshiftRecursion($teacher_cate);

        $data = ['school'=>$school,'verifyInfo'=>$verifyInfo];  // 'teacher_cate'=>$teacher_cate,
        return $this->parseToData($data, 1, 'success', 200);
    }

    /**
     * 讲师认证获取对应机构的讲师分类接口
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-11-15
     */
    public function getCateBySchool()
    {
        $mhm_id       = $this->data['mhm_id'];
        $teacher_cate = model('CategoryTree')->setTable('zy_teacher_category')->getNetworkList(0,0,1,$mhm_id);
        if ( false !== $teacher_cate ) {
            $teacher_cate = arrayUnshiftRecursion($teacher_cate);
            return $this->parseToData($teacher_cate, 1, '获取成功', 200); 
        }else{
            return $this->parseToData(['error_code' => 409], 0, '获取失败', 200);
        }
    }

    /**
     * 讲师认证认证接口
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-11-12
     */
    public function doAuthTeacher()
    {
        $data['teacher_category'] = end(explode(',', rtrim($this->data['cate'], ',')));
        $data['fullcategorypath'] = ',' . $this->data['cate'];
        $data['name']             = t($this->data['name']);
        $data['reason']           = filter_keyword(t($this->data['reason']));
        $data['attach_id']        = str_replace(',','|',t($this->data['attach_ids']));
        if (strlen($data['name']) == 0) {
            return $this->parseToData(['error_code' => 400], 0, '真实姓名不能为空', 200);
        }

        if (strlen($data['reason']) == 0) {
            return $this->parseToData(['error_code' => 400], 0, '认证理由不能为空', 200);
        }

        if (OPEN_SCHOOL) {
            if (t($this->data['school']) != 0) {
                $data['mhm_id'] = $this->data['school'];
            } else {
                $data['mhm_id'] = D('School', 'school')->getDefaultSchol('id') ? : 0;
            }
        }
        $data['ctime'] = time();
        preg_match_all('/./us', $data['reason'], $matchs); //一个汉字也为一个字符
        if (count($matchs[0]) > 140) {
            return $this->parseToData(['error_code' => 400], 0, '认证理由不能超过140个字符', 200);
        }

        $verifyInfo = M('zy_teacher')->where('uid=' . $this->mid)->find();
        if ($verifyInfo) {
            M('zy_teacher')->where('uid=' . $verifyInfo['uid'])->delete();
        }

        $data['uid'] = $this->mid;
        $res = M('zy_teacher')->add($data);

        if ($res !== false) {
            model('Notify')->sendNotify($this->mid, 'public_account_doAuthenticate');
            // 给机构管理员发通知
            $touid = M('school')->where(['mhm_id'=>$data['mhm_id']])->getField('uid');
            model('Notify')->sendNotify($touid, 'verify_audit');

            return $this->parseToData([], 1, '已提交认证，等待审核', 200); 
        } else {
            return $this->parseToData(['error_code' => 409], 0, '认证失败', 200);
        }

    }

    /**
     * 讲师认证认证接口
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-11-12
     */
    public function cancelAuth()
    {
        $uid = $this->mid;
        M()->startTrans();
        $re1 = M('zy_teacher')->where(['uid'=>$uid])->save(['is_del'=>1]);
        $re2 = M('user_group_link')->where(['uid'=>$uid,'user_group_id'=>3])->delete();
        if (false !== $re1 && false !== $re2) {
            M()->commit();
            return $this->parseToData([], 1, '已取消认证', 200); 
        } else {
            M()->rollback();
            return $this->parseToData(['error_code' => 409], 0, '取消认证失败', 200);
        }

    }
}
