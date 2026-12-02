<?php
namespace App\course\Lib\Action;

use App\course\Lib\Action\CommonAction;

/**
 * 云课堂点播(套餐)控制器
 * @version CY1.0
 */
class AlbumAction extends CommonAction
{
    protected $album     = null; //课程模型对象
    protected $category  = null; //分类数据模型
    protected $albumdata = null;
    /**
     * 初始化
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->album    = D('Album', 'course');
        $this->category = model('VideoCategory');
    }

    /**
     * 课程套餐班课
     */
    public function index()
    {
        $cateId = intval($_GET['cid']);
        $cate_id = t($_GET['cid']);
        if ($cate_id) {
            $cateId = array_values(array_filter(explode(",", $cate_id)));
        }
        $cid  = intval(end($cateId));
        // $tid  = intval(t($_GET['tid']));
        $mid  = intval(t($_GET['mhm_id']));
        $vid  = intval(t($_GET['vid']));
        $time = intval(t($_GET['ctime']));

        $map = ' `status`=1 AND `is_del`=0';
        OPEN_SCHOOL && $map .= ' AND `show_place` != 2';
        $cid && $map .= ' AND album_category LIKE "%,'.$cid.',%"';
        if (!empty($time)) {
            $ctime = strtotime($time . '-1-1 0:0:0');
            $map .= ' AND `ctime` < "' . strtotime('+1 year', $ctime) . '" AND `ctime` >= "' . strtotime('-1 year', $ctime) . '"';
        }

        if (!empty($vid)) {
            $map .= ' AND `vip_level` = "' . $vid . '"';
        }

        if (!empty($mid)) {
            $map .= ' AND `mhm_id` = "' . $mid . '"';
        }

        /*TODO:讲师，会员类型、班型。先读取满足条件的课程，再读取套餐*/
        /*if (!empty($tid)) {
            $vMap['is_del']     = 0;
            $vMap['teacher_id'] = $tid;
            $video_teacher_list = M('zy_video')->where($vMap)->field('id')->limit(100)->select();

            $video_ids = array_unique(getSubByKey($video_teacher_list, 'id'));
            if ($video_ids) {
                $linkMap['video_id'] = array('in', $video_ids);
                $albums              = M('album_video_link')->where($linkMap)->field('album_id')->limit(100)->select();
                $album_ids           = array_unique(getSubByKey($albums, 'album_id'));
                $str                 = '';
                if (!empty($album_ids)) {
                    foreach ($album_ids as $key => $val) {
                        $str .= $val . ',';
                    }
                    $str = rtrim($str, ',');
                    $map .= ' AND `id` in (' . $str . ')';
                } else {
                    $map = '1=0';
                }
            } else {
                $map = '1=0';
            }
        }*/

        // 排序
        $order               = '';
        $sort                = t($_GET['sort']);
        $orderBy             = t($_GET['order']);
        list($lower, $toper) = explode(',', t($_GET['lower']));

        if ($orderBy && $sort) {
            switch ($sort) {
                case 'price_up':
                    $order .= '`price` ASC';
                    break;
                case 'price_down':
                    $order .= '`price` DESC';
                    break;
            }
            $order .= ',`ctime` DESC';
        } elseif ($orderBy == 'new') {
            $order .= ' `ctime` DESC';
        } elseif ($sort) {
            switch ($sort) {
                case 'price_up':
                    $order .= '`price` ASC';
                    break;
                case 'price_down':
                    $order .= '`price` DESC';
                    break;
            }
        }else{
            $order = 'view_nums DESC,collect_count DESC,order_count DESC';
        }

        if ($toper && $lower >= 1) {
            $map .= " AND `price` >= " . $lower;
        }elseif ($lower >= 1){
            $map .= " AND `price` > " . $lower;
        }
        if ($toper) {
            $map .= " AND `price` <= " . $toper;
        }

        $limit = $this->is_pc ? 6 : 8;

        $album_list = D('Album', 'course')->getList($map, $order, $limit);

        foreach ($album_list['data'] as &$val) {
            $all_price       = getAlbumPrice($val['id'], $this->mid);
            $val['price']    = $all_price['price'];
            $val['oPrice']   = $all_price['oriPrice'];
            $val['disPrice'] = $all_price['disPrice'];
            $val['isBuy']    = D('ZyOrderCourse', 'course')->isBuyAlbum($this->mid, $val['id']);
            $val['pay_url']  = jiami("{$val['id']},zy_album");
            // 列表页简介去掉图片
            $img_preg = '/<\s*img\s+[^>]*?src\s*=\s*(\'|\")(.*?)\\1[^>]*?\/?\s*>/i';
            $val['album_intro']  = preg_replace($img_preg, '', $val['album_intro']);
            // 查询活动
            $event = D('ZyCourseEvents','classroom')->getEventInfo(['course_type'=>3,'course_id'=>$val['id']]);
            if($event){
                $val['has_event'] = 1;
                $val['event_type_info'] = $event['event_type_info'];
            }
            //计算营销数据 前端有判断开关
            $val['order_count_mark'] = $val['order_count_mark']+$val['order_count'];
            $val['view_nums_mark']   = $val['view_nums_mark']+$val['view_nums'];
        }
        unset($val);
        $this->assign('lower', t($_GET['lower']));
        $this->assign('album_list', $album_list);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html         = $this->fetch('index_w3g_ajax');
            $album_list['data'] = $html;
            echo json_encode($album_list);
            exit();
        }

        // 获取分类筛选面板
        $subject_category = model("CategoryTree")->setTable('zy_currency_category')->getNaviCateList($cateId);
        $this->assign('selCate', $subject_category);
        $this->assign('selectedCates', $cateId);
        $default_params = $_GET;
        unset($default_params['app'],$default_params['mod'],$default_params['act']);
        $this->assign('default_params',$default_params);
        /*讲师列表*/
        // $teachers = $this->teachers();
        /*机构列表*/
        $school = M('school')->where(['is_del'=>0,'status'=>1])->field('id,title')->select();
        /*会员等级*/
        $uMap['is_del'] = 0;
        $userLeve       = M('user_vip')->where($uMap)->order("sort DESC")->limit(100)->select();

        /*按年份*/
        $years = $list['time'];
        // $like  = $this->getLike();
        /*接收到的参数*/
        $this->assign('cid', $cateId);
        $this->assign('tid', $tid);
        $this->assign('vid', $vid);
        $this->assign('time', $time);
        $this->assign('school', $school);
        $this->assign('user_vip', $userLeve);
        // $this->assign('teachers', $teachers);
        $this->assign('years', $years);
        // $this->assign('like', $like);
        $this->assign('list', $list);
        $this->display();
    }

    /**
     * 取得课程分类
     */
    public function getCategroy()
    {
        $id = intval($_GET['id']);
        if ($id > 0) {
            $data = $this->category->getChildCategory($id, 2);
        }
        if (empty($data)) {
            $data = null;
        }

        $this->ajaxReturn($data);
    }

    /**
     * 获取教师列表
     * @return number
     */
    public function teachers()
    {
        $map['is_del'] = 0;
        $order         = ' `views` DESC';
        $data          = M('zy_teacher')->where($map)->order($order)->limit(100)->select();
        return $data;
    }

    /**
     * 套餐详情页
     */
    public function view()
    {
        $id = intval($_GET['id']);

        $map['id']  = array('eq', $id);

        $album_data = D('Album', 'course')->where($map)->find();

        //添加围观人数
        D('Album','course')->where($map)->setInc('view_nums');

        //设置seo详情
        $this->seo = model('Seo')->installSeo(['_title' => $album_data['album_title'], '_keywords' => $album_data['album_intro']], $this->seo);
        // 分销的机构
        $mount_mhm_id = isset($_GET['mount_mhm_id']) ? jiemi($_GET['mount_mhm_id']) : 0;
        // 代理机构
        $agent_mhm_id = isset($_GET['agent_mhm_id']) ? jiemi($_GET['agent_mhm_id']) : 0;
        // 暂停使用
        /*$share_url = D('ZyService', 'classroom')->addCourseOfShare($id, 1, $this->mid);

        $code = t($_GET['code']);
        if ($code) {
            $share_url = D('ZyService', 'classroom')->addCourseOfUserShare($code, $this->mid);

            $video_share = M('zy_video_share')->where(array('tmp_id' => $code))->field('uid,video_id,type,share_url')->find();
            if ($this->open_school) {
                $mhm_id      = M('user')->where('uid = ' . $video_share['uid'])->getField('mhm_id');
                $this_mhm_id = D('School', 'school')->where('id = ' . $mhm_id)->getField('id');
                $this->assign('this_mhm_id', $this_mhm_id);
            }
            unset($data);
            unset($map);
        }*/
        
        $data = $album_data;
        //计算价格
        $all_price        = getAlbumPrice($data['id'], $this->mid);
        $data['price']    = $all_price['price'];
        $data['oPrice']   = $all_price['oriPrice'];
        $data['disPrice'] = $all_price['disPrice'];

        if (!$data) {
            $this->assign('isAdmin', 1);
            $this->error('套餐课程不存在!');
        }
        if ($data['status'] == 0) {
            $this->error('该套餐课程待审核!');
        }

        //获取评论数
        $data['reviewCount'] = D('ZyReview', 'classroom')->getReviewCount(2, intval($data['id']));

        $data['album_title'] = mStr($data['album_title'], 24);
        //套餐分类
        //$data['album_category_name'] = getCategoryName($data['album_category'], true);

        //是否收藏
        $data['iscollect'] = D('ZyCollection', 'classroom')->isCollect($data['id'], 'album', intval($this->mid));

        //检查一个用户的余额/冻结的数量是否够支配
        $data['isSufficient'] = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $data['price']);

        //查询资源是否存在
        $data['isGetResource'] = isGetResource(2, $data['id'], array('video', 'upload', 'note', 'question'));

        $album_video = D('Album', 'course')->getVideoId($id);

        //获取所有视频信息
        $videoData = array();
        if ($album_video) {
            $tMap['id']     = array('IN', trim($album_video, ','));
            $tMap['is_del'] = array('eq', 0);
            // $tMap['teacher_id'] = array('NEQ',0);
            $videoData = D('ZyVideo', 'course')->where($tMap)->field('id,teacher_id,t_price,video_title,cover,video_intro,type,live_type')->select();
        }

        $tch_ids = array();
        //原价
        foreach ($videoData as $key => $val) {
            $tch_ids[$key] = $val['teacher_id'];
            $oPrice += $val['t_price'];
            //总课时
            if ($val['type'] == 1) {
                $videoData[$key]['sectionNum'] = 0;
                $secmap                        = array();
                $secmap['vid']                 = $val['id'];
                $secmap['pid']                 = array('neq', 0);
                $secmap['is_activity']         = 1;
                $count                         = M('zy_video_section')->where($secmap)->count();
                $videoData[$key]['sectionNum'] = $count;
            }

            if ($val['type'] == 2) {
                $videoData[$key]['sectionNum'] = 0;

                $videoData[$key]['sectionNum'] = D('Live', 'live')->liveRoom->where(array('live_id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->count();
                if (!$videoData[$key]['sectionNum']) {
                    $videoData[$key]['sectionNum'] = 0;
                }
                $live_id[$key] = D('Live', 'live')->where(array('id' => $val['id'], 'is_del' => 0, 'is_active' => 1))->getField('teacher_id');
            }
        }
        if ($live_id) {
            $tch_ids = array_merge($tch_ids, $live_id);
        }

        $data['video_count'] = count($videoData);

        $tids = array_unique(array_filter($tch_ids)); //去掉重复讲师id
        $tidr = implode(",", $tids);
        /*讲师信息*/
        $tdata    = D('ZyTeacher', 'classroom')->where(array('id' => array('IN', trim($tidr, ","))))->select();
        $teachers = '';

        foreach ($tdata as $key => $val) {
            $teachers .= $val['name'] . '　';
            if ($key == 0) {
                $tdata[$key]['fans_count'] = model('Follow')->where(array('tid' => $val['id']))->count();
                $fans_state                = M('UserFollow')->where(array('uid' => $this->mid, 'tid' => $val['id']))->find();
                $tdata[$key]['fans_state'] = $fans_state ? 1 : 0;

                $teacher_vip = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $val['title_category'])->find();
                if ($teacher_vip['cover'] > 0) {
                    $tdata[$key]['teacher_vip_cover'] = getCover($teacher_vip['cover'], 19, 19);
                }
            }
        }

        //获取当前用户可支配的余额
        $data['balance'] = D('zyLearnc', 'classroom')->getUser($this->mid);
        // 是否已购买
        $data['is_buy'] = D('ZyOrderCourse', 'course')->isBuyAlbum($this->mid, $id) ? 1 : 0;
        //资源收藏人
        $source = D('ZyCollection', 'classroom')->field('uid')->where(array('source_id' => $id, 'source_table_name' => 'album'))->order('ctime desc')->limit(8)->select();
        if ($source) {
            foreach ($source as $item => $value) {
                $userInfo                            = model('User')->getUserInfo($value['uid']);
                $source[$item]['user']['uname']      = $userInfo['uname'];
                $source[$item]['user']['avatar_big'] = $userInfo['avatar_big'];
                unset($userInfo);
            }
        }
        if ($_GET['code']) {
            $uid    = M('zy_video_share')->where(array('tmp_id' => $_GET['code']))->getField('uid');
            $mhm_id = model('User')->where('uid=' . $uid)->getField('mhm_id');
        }

        //计算营销数据 前端有判断开关
        $data['order_count_mark'] = $data['order_count_mark']+$data['order_count'];
        
        // $like = $this->getLike();
        // $this->assign('like', $like);
        $this->assign('trlist', $tdata);
        $this->assign('data', $data);
        $this->assign('aid', $id);
        $this->assign('this_mhm_id', $mhm_id);

        $this->assign('videos', $videoData);
        $this->assign('switch', model('Xdata')->get('admin_Config:commentSwitch')['album_switch']);
        $this->assign('uid', $this->mid);
        $this->assign('teachers', $teachers);
        $this->assign('source', $source);
        $this->assign('pay_url', jiami("{$id},zy_album,0,0,".$mount_mhm_id.','.$agent_mhm_id));
        // $this->assign('share_url', $share_url);
        // 查询活动
        $event = D('ZyCourseEvents','classroom')->getEventInfo(['course_type'=>3,'course_id'=>$id]);
        $this->assign('course_event',$event);

        $this->display();
    }

    /**
     * 取得套餐目录----课程标题
     * @param int $return
     * @return void|array
     */
    public function getcatalog()
    {
        $limit = intval($_POST['limit']);
        $id    = intval($_POST['id']);

        $sVideos = D('Album', 'course')->getVideoId($id);
        $sVideos = getCsvInt($sVideos);
        $sql     = 'SELECT `id`,`video_title` FROM ' . C("DB_PREFIX") . 'zy_video WHERE `id` IN (' . (string) $sVideos . ') and is_del=0 ORDER BY find_in_set(id,"' . (string) $sVideos . '")';
        $data    = M('')->query($sql);
        $this->assign('data', $data);
        $result = $this->fetch('_MuLu');
        exit(json_encode($result));
    }

    /**
     * 加载课程/套餐笔记
     */
    public function getnotelist()
    {
        $type = intval($_REQUEST['type']); //获取笔记类型 【1:课程;2:套餐;】
        $oid  = intval($_REQUEST['oid']); //获取对应的栏目id
        $map  = array(
            'type'      => $type,
            'oid'       => $oid,
            'parent_id' => 0,
            'uid'       => $this->mid,
        );
        $data = D('ZyNote')->where($map)->order("ctime DESC")->findPage(6);
        //格式化昵称
        foreach ($data['data'] as &$val) {
            $val['uname'] = getUserName($val['uid']);
        }
        unset($val);
        $this->assign("data", $data['data']);
        $this->assign('oid', $oid);
        $data['data'] = $this->fetch("note");
        echo json_encode($data);exit;
    }
    /**
     * 加载课程/套餐提问
     */
    public function getquestionlist()
    {
        $type = intval($_REQUEST['type']); //获取笔记类型 【1:课程;2:套餐;】
        $oid  = intval($_REQUEST['oid']); //获取对应的栏目id
        $map  = array(
            'type'      => $type,
            'oid'       => $oid,
            'parent_id' => 0,
            'uid'       => $this->mid,
        );
        $data = D('ZyQuestion', 'course')->where($map)->order("ctime DESC")->findPage(6);
        //echo M()->getlastsql();
        $this->assign("data", $data['data']);
        $this->assign('oid', $oid);
        $data['data'] = $this->fetch("question");
        echo json_encode($data);exit;
    }

    /**
     * 套餐观看页面
     */
    public function watch()
    {
        $aid  = intval($_GET['aid']);
        $type = intval($_GET['type']); //数据分类 1:课程;2:套餐;
        if ($type == 1) {
            //课程
            $data                  = M("ZyVideo")->where(array('id' => array('eq', $aid)))->select();
            $data[0]['mz_price']    = getPrice($data[0], $this->mid, true, true);
            $data[0]['isBuyVideo'] = isBuyVideo($this->mid, $data[0]['id']) ? 1 : 0;
            //会员等级是否比当前课程所需会员等级高
            $data[0]['user_vip_level'] = D('ZyRecharge', 'classroom')->getUserVipLevel($this->mid, intval($data["vip_level"]));
            $is_colle                  = D('ZyCollection', 'classroom')->where(array('uid' => $this->mid, 'source_id' => $data[0]['id'], 'source_table_name' => 'zy_video'))->find();
            if ($is_colle) {
                $data[0]['is_colle'] = 1;
            } else {
                $data[0]['is_colle'] = 0;
            }
            if (!isset($data[0]) && !$data[0]) {
                $this->assign('isAdmin', 1);
                $this->error('课程不存在!');
            }

        } else {
            $data = $this->albumdata;
            if (!isset($data[0]) && !$data[0]) {
                $this->assign('isAdmin', 1);
                $this->error('没有要播放的视频!');
            }
        }
        //判断是否是限时免费
        $is_free = 0;
        if ($data[0]['is_tlimit'] == 1 && $data[0]['starttime'] < time() && $data[0]['endtime'] > time() && $data[0]['limit_discount'] == 0.00) {
            $is_free = 1;
        }
        if (floatval($data[0]['mz_price']['price']) <= 0 || (intval($data['vip_level']) && $data['user_vip_level'] > intval($data['vip_level']))) {
            $is_free = 1;
        }
        $is_buy = D('ZyOrderCourse', 'course')->isBuyAlbum($this->mid, $aid);
        //查询登录
        $isadmin = D('UserGroupLink')->where(array('user_group_id' => 1, 'uid' => $this->mid))->find();
        //限时免费/已购买/上传者是自己/管理员  不用购买课程
        if ($data[0]['isBuyVideo'] == 1 || model('UserGroup')->isAdmin($uid) || $isadmin) {
            $is_free = 1;
        }

        $test_time = getAppConfig("video_free_time");
        //播放器
        $player_type = getAppConfig("player_type");

        $balance = D('zyLearnc', 'classroom')->getUser($this->mid);

        $this->assign("video_address", $jmstr);
        $this->assign("test_time", $test_time);
        $this->assign("player_type", $player_type);
        $this->assign('balance', $balance);
        $this->assign('is_free', $is_free);
        $this->assign('vid', $data[0]['id']);
        $this->assign('video_id', $data[0]['video_id']);
        $this->assign('video_title', $data[0]['video_title']);
        $this->assign('video_order_count', $data[0]['video_order_count']);
        $this->assign('price', $data[0]['mz_price']['price']);
        $this->assign('is_colle', $data[0]['is_colle']);
        $this->assign('isBuyVideo', $data[0]['isBuyVideo']);
        $this->assign('utime', $data[0]['utime']);
        $this->assign('listingtime', $data[0]['listingtime']);
        $this->assign('cover', $data[0]['cover']);
        $this->assign("score", $data[0]['video_score'] / 20);
        $this->assign('data', $data);
        $this->assign('is_buy', $is_buy);
        $this->assign('aid', $aid);
        $this->assign('type', $type);
        $this->assign('isphone', isMobile() ? 1 : 0);
        $this->assign('mzbugvideoid', session('mzbugvideoid'));
        $this->assign('mid', $this->mid);
        $this->display();
    }

    //获取视频地址
    public function sourse()
    {
        $id = intval(t($_GET['id']));
        echo M('zy_video')->where('id=' . $id . ' and is_del=0')->getField('video_address');
    }
    /**
     * 同步播放视频
     */
    public function synvideo()
    {
        $vid                = intval($_GET['vid']);
        $aid                = intval($_GET['aid']);
        $type               = intval($_GET['type']);
        $data               = M("ZyVideo")->where(array('id' => array('eq', $vid)))->select();
        $data[0]['mz_price'] = getPrice($data[0], $this->mid, true, true);
        $is_colle           = D('ZyCollection', 'classroom')->where(array('uid' => $this->mid, 'source_id' => $data[0]['id'], 'source_table_name' => 'zy_video'))->find();
        if ($is_colle) {
            $data[0]['is_colle'] = 1;
        } else {
            $data[0]['is_colle'] = 0;
        }
        if (!isset($data[0]) && !$data[0]) {
            $this->assign('isAdmin', 1);
            $this->error('课程不存在!');
        }
        //判断是否是限时免费
        $is_free = 0;
        if ($data[0]['is_tlimit'] == 1 && $data[0]['starttime'] < $nowtime && $data[0]['endtime'] > $nowtime && $data[0]['limit_discount'] == 0.00) {
            $is_free = 1;
        }

        $data[0]['isBuyVideo'] = isBuyVideo($this->mid, $data[0]['id']) ? 1 : 0;
        //限时免费/已购买/上传者是自己/管理员  不用购买课程
        if ($data[0]['isBuyVideo'] == 1 || is_admin($this->mid) || intval($data[0]['mz_price']['price']) == 0) {
            $is_free = 1;
        }

        $test_time = getAppConfig("video_free_time");
        //播放器
        $player_type = getAppConfig("player_type");

        $this->assign("video_address", $jmstr);
        $this->assign("is_free", $is_free);
        $this->assign("test_time", $test_time);
        $this->assign("player_type", $player_type);
        $this->assign('vid', $data[0]['id']);
        $this->assign('video_id', $data[0]['video_id']);
        $this->assign('video_title', $data[0]['video_title']);
        $this->assign('video_order_count', $data[0]['video_order_count']);
        $this->assign('price', $data[0]['mz_price']['oriPrice']);
        $this->assign('is_colle', $data[0]['is_colle']);
        $this->assign('isBuyVideo', $data[0]['isBuyVideo']);
        $this->assign('utime', $data[0]['utime']);
        $this->assign('listingtime', $data[0]['listingtime']);
        $this->assign('cover', $data[0]['cover']);
        $this->assign("score", $data[0]['video_score'] / 20);
        $this->assign('data', $this->albumdata);
        $this->assign("aid", $aid);
        $this->assign('aid', $aid);
        $this->assign('type', $type);
        $this->assign('album_address', $data[0]['video_address']);
        $this->display("watch");
    }

    /**
     * 获取解密后的url
     */
    public function getvideo()
    {
        $info = t($_REQUEST['video']); //获取加密的视频
        if (empty($info)) {
            echo "非法请求1！";
            exit;
        }
        $keyinfo = explode("|", jiemi($info)); //解密分割数组
        $nowtime = time();
        if ($keyinfo[0] < $nowtime) {
            echo "非法请求！";
            exit;
        }
        $address = M('ZyVideo')->where(array('id' => $keyinfo[1]))->getField("video_address");
        if ($address) {
            echo $address;
            exit;
        } else {
            echo "非法请求！";
            exit;
        }

    }

    /**
     * 获取随堂课题
     *
     */
    public function lesson()
    {
        //用户权限控制
        $vid       = intval($_POST['vid']);
        $questions = M('zyQuestions')->where(array('video_id' => $vid))->field('qid,q_title,q_options')->order('qid asc')->limit(5)->select();
        $show_time = M('zyVideo')->where(array('id' => $vid))->getField('show_time');
        foreach ($questions as $key => $val) {
            //反序列化选项
            $options                      = unserialize($val['q_options']);
            $questions[$key]['q_options'] = $options;
        }
        $json['questions'] = $questions;
        $json['showtime']  = $show_time;
        echo json_encode($json);
    }

    /**
     * 处理随堂课题
     *
     */
    public function exercises()
    {
        //转换成A B C D数组
        $arr       = array('A', 'B', 'C', 'D');
        $selectIds = $_POST['ids'];
        $vid       = $_POST['vid'];
        if (empty($selectIds)) {
            $this->assign('isAdmin', 1);
            $this->error('异常操作');
        };
        $times = 0;
        $uid   = $this->uid;

        /**
         * 根据题  拼接选项答案和数据库的作判断
         */
        foreach ($selectIds as $key => $val) {
            $tarr        = explode('_', $val);
            $where[$key] = $qid = $tarr['0'];
            $answer      = $arr[$tarr['1']];
            //把多选的  拼接查询条件
            if (in_array($qid, $where)) {
                $seek[$qid] .= $answer . ',';
            } else {
                $seek[$qid] = $answer;
            }
        }
        //去除数组重复的题id
        $where = array_flip(array_flip($where));
        //根据题的id逐个去验证答题是否正确
        foreach ($where as $k => $v) {
            $seek[$v] = substr($seek[$v], 0, -1);
            $values .= "($uid,$v,$vid,'$seek[$v]'),";
            $rtn = M('zyQuestions')->where(array('qid' => $v, 'q_answer' => $seek[$v]))->find();
            //如果选择正确
            if (!is_null($rtn)) {
                $times += 1;
                $ex = explode(',', $seek[$v]);
                if (is_array($ex)) {
                    foreach ($ex as $keys => $vals) {
                        $key    = array_search($vals, $arr);
                        $data[] = $v . '_' . $key;
                    }
                } else {
                    $key    = array_search($seek[$v], $arr);
                    $data[] = $v . '_' . $key;
                }
            }
        }
        $values        = substr($values, 0, -1);
        $sql           = "insert into `" . C('DB_PREFIX') . "zy_answers` (`uid`,`qid`,`video_id`,`a_answer`) values $values";
        $result        = M('zyAnswers')->query($sql);
        $json['data']  = $data;
        $json['times'] = $times;
        echo json_encode($json);
    }

    /**
     *   观看记录保存到session中
     */
    public function save_session()
    {
        $vid = intval($_POST['vid']); //获取观看视频id
        $uid = $this->mid; //用户id
        if (!empty($uid)) {
            $watch_history = array();
            $watch_history = session('watch_history');
            if (count($watch_history) <= 0) {
                $session_data[] = $vid;
                $watch_history  = $session_data;
            } elseif (!in_array($vid, $watch_history)) {
                array_unshift($watch_history, $vid);
            }
            if (count($watch_history) > 3) {
                array_splice($watch_history, 3);
            }
            session('watch_history', $watch_history);
        }

    }

    public function addLearnRecord()
    {
        $vid  = $_GET['vid'];
        $uid  = $this->mid;
        $time = getStatus('time');
        $data = M('learn_record')->$where(array('vid' => $vid, 'uid' => $uid))->getField('id');
        $map  = array(
            'uid'   => intval($uid),
            'vid'   => intval($vid),
            'sid'   => t(intval($_POST['sid'])),
            'type'  => t(intval($_POST['type'])),
            'time'  => t($time),
            'ctime' => time(),
        );
        if (!$id) {
            $i = M('learn_record')->where($map)->add($data);
        } else {
            $i = M('learn_record')->where($map)->save($data);
        }
        if ($i === false) {
            $this->mzError('保存失败');
        } else {
            $this->mzSuccess('保存成功');
        }
    }

    /**
     * 删除操作
     * 1:购买的;2:收藏的;3：上传的---审核中;4:上传的---已发布
     * @param int $return
     * @return void|array
     */
    public function delAlbum()
    {
        $id    = intval($_POST['id']);
        $type  = intval($_POST['type']);
        $rtype = intval($_POST['rtype']);

        if ($rtype == 1) {
            $this->delbuyalandvi($id, $type);
        } else if ($rtype == 2) {
            $this->delcollectalandvi($id, $type);
        } else if ($rtype == 3) {
            $this->delalbumorvideo($id, $type);
        } else if ($rtype == 4) {
            $this->delalbumorvideo($id, $type);
        } else if ($rtype == 5) {
            $this->delalbumorlive($id, $type);
        }
    }

    /**
     * 删除购买的套餐和课程 <!--type   1:课程;2:套餐;3;直播-->
     * @param int $return
     * @return void|array
     */
    private function delbuyalandvi($id, $type)
    {
        $map['id']      = array('eq', $id);
        $data['is_del'] = 1;
        if ($type == 1) {
            $i = M('zy_order_course')->where($map)->save($data);
        } else if ($type == 2) {
            $i = M('zy_order_album')->where($map)->save($data);
        } elseif($type == 6){
            $i = M('zy_order_classes')->where($map)->save($data);
        }else {
            $i = M('zy_order_live')->where($map)->save($data);
        }
        if ($i === false) {
            $this->mzError('删除失败');
        } else {
            $this->mzSuccess('删除成功');
        }
    }

    /**
     * 删除购买的直播 <!--type   1:课程;2:套餐;-->
     * @param int $return
     * @return void|array
     */
    private function delalbumorlive($id, $type)
    {
        $map['id']      = array('eq', $id);
        $data['is_del'] = 1;
        $i              = M('zy_order_live')->where($map)->save($data);

        if ($i === false) {
            $this->mzError('删除失败');
        } else {
            $this->mzSuccess('删除成功');
        }
    }

    /**
     * 删除收藏的套餐和课程 <!--type   1:课程;2:套餐;-->
     * @param int $return
     * @return void|array
     */
    private function delcollectalandvi($id, $type)
    {
        $map['collection_id'] = array('eq', $id);
        if ($type == 1 || $type == 6) {
            $vid        = M('ZyCollection')->where($map)->getField('source_id');
            $video_type = M('zy_video')->where('id=' . $vid)->getField('type');
            if ($video_type == 1 || $video_type==6) {
                $credit = M('credit_setting')->where(array('id' => 49, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $ctype = 7;
                    $note  = '取消收藏课程扣除的积分';
                }
            } else {
                $credit = M('credit_setting')->where(array('id' => 50, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $ctype = 7;
                    $note  = '取消收藏直播扣除的积分';
                }
            }
        } else {
            $credit = M('credit_setting')->where(array('id' => 48, 'is_open' => 1))->field('id,name,score,count')->find();
            if ($credit['score'] < 0) {
                $ctype = 7;
                $note  = '取消收藏套餐扣除的积分';
            }
        }
        model('Credit')->addUserCreditRule($this->mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

        $i = M('ZyCollection')->where($map)->delete();
        if ($i === false) {
            $this->mzError('删除失败');
        } else {
            $this->mzSuccess('删除成功');
        }
    }

    /**
     * 删除上传的套餐和课程 <!--type   1:课程;2:套餐;-->
     * @param int $return
     * @return void|array
     */
    private function delalbumorvideo($id, $type)
    {
        $data['is_del'] = 1;
        $map['id']      = array('eq', $id);

        if ($type == 1) {
            $i = M('ZyVideo')->where($map)->save($data);
        } else {
            $i = M('Album')->where($map)->save($data);
        }

        if ($i === false) {
            $this->mzError('删除失败');
        } else {
            $this->mzSuccess('删除成功');
        }
    }

    /**
     * 把套餐分享到点播去
     * @param int $return
     * @return void|array
     */
    public function sharetodianbo()
    {
        $id = intval($_POST['id']);

        $data['is_share'] = 1;
        $map['id']        = array('eq', $id);

        $i = M('Album')->where($map)->save($data);
        if ($i === false) {
            $this->mzError('分享失败');
        } else {
            $this->mzSuccess('分享成功');
        }
    }

    /**
     * 前台创建套餐
     */
    public function creat_album()
    {
        $post                 = $_POST;
        $data['album_title']  = $post['album_title'];
        $data['album_intro']  = $post['album_intro'];
        $data['uid']          = $this->mid;
        $data['ctime']        = time();
        $data['album_videos'] = $post['album_videos'];
        $data['is_offical']   = '0';
        $data['is_share']     = '0';
        $total_price_post     = floatval($post['total_price']);
        if (empty($post['album_videos'])) {
            exit(json_encode(array('status' => '999', 'info' => '说好的课程呢？')));
        }

        $avideos['data'] = explode(',', $post['album_videos']);
        $total_price     = 0;
        foreach ($avideos['data'] as $key => $value) {
            $avideos['data'][$value]['video_info'] = D('ZyVideo', 'course')->getVideoById($value);
            $avideos['data'][$value]['is_buy']     = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $avideos['data'][$value]['video_info']['id']);
            $avideos['data'][$value]['price']      = getPrice($avideos['data'][$value]['video_info'], $this->mid, true, true);

            //当购买过之后，或者课程的创建者是当前购买者的话，价格为0
            $total_price += ($avideos['data'][$value]['is_buy'] || $value['uid'] == $this->mid) ? 0 : round($avideos['data'][$value]['price']['price'], 2);
            $avideos['data'][$value]['legal'] = $avideos['data'][$value]['video_info']['uctime'] > time() ? 1 : 0;
            if ($avideos['data'][$value]['video_info']['is_offical']) {
                $avideos['data'][$value]['percent'] = 0;
            } else {
                $avideos['data'][$value]['percent'] = getUserIncomePercent($avideos['data'][$value]['video_info']['uid']);
            }
            $avideos['data'][$value]['user_num']   = $avideos['data'][$value]['percent'] * $avideos['data'][$value]['video_info']['v_price'];
            $avideos['data'][$value]['master_num'] = $avideos['data'][$value]['price']['price'] - $avideos['data'][$value]['user_num'];
            unset($avideos['data'][$key]);
        }
        //前台post的价格和后台计算的价格不相等，防止篡改价格
        if (bccomp($total_price, $total_price_post) != 0) {
            exit(json_encode(array('status' => '999', 'info' => '亲，可不要随便改价格哦，我们会发现的!')));
        }
        //创建套餐
        $create_result = M("Album")->data($data)->add();
        $total_price   = floatval($total_price);

        //创建套餐失败
        if (!$create_result) {
            exit(json_encode(array('status' => '0', 'info' => '创建套餐失败，请稍后再试')));
        }

        //创建套餐之后付款，并且添加套餐购买记录 不成功则向前台发送对应的错误信息
        $pay_result = D('ZyService', 'classroom')->buyAlbum($this->mid, $create_result, $total_price);
        if ($pay_result['status'] != '1') {
            M("album")->where(' id = ' . $create_result)->delete();
            exit(json_encode(array('status' => $pay_result['status'], 'info' => $pay_result['info'])));
        }
        //添加消费记录
        M('ZyLearnc')->addFlow($this->mid, 0, $total_price, $note = '购买套餐<' . $data['album_title'] . '>', $pay_result['rid'], 'zy_order_album');

        //添加套餐中的课程购买记录
        $insert_value = "";
        foreach ($avideos['data'] as $key => $video) {
            if (!$video['is_buy']) {
                if ($video['video_info']['uid'] != $this->mid) {
                    //卖家分成
                    D('ZyLearnc', 'classroom')->income($video['video_info']['uid'], $video['user_num']);
                    $insert_value .= "('" . $this->mid . "','" . $video['video_info']['uid'] . "','" . $video['video_info']['id'] . "','" . $video['video_info']['v_price'] . "','" . ($video['video_info']['price']['discount'] / 10) . "','" . $video['video_info']['price']['dis_type'] . "','" . $video['video_info']['price']['price'] . "','" . $create_result . "','" . $video['percent'] . "','" . $video['user_num'] . "','" . $video['master_num'] . "','0'," . time() . ",0),";
                }
            }
        }
        if (!empty($insert_value)) {
            $query = "INSERT INTO " . C("DB_PREFIX") . "zy_order (`uid`,`muid`,`video_id`,`old_price`,`discount`,`discount_type`,`price`,`order_album_id`,`percent`,`user_num`,`master_num`,`learn_status`,`ctime`,`is_del`) VALUE " . trim($insert_value, ',');
            $table = new Model();
            if ($table->query($query) !== false || $total_price == 0) {
                echo (json_encode(array('status' => '1', 'info' => '创建套餐成功', 'album_id' => $create_result)));
                foreach ($avideos['data'] as $key => $video) {
                    if (!$video['is_buy'] && ($this->mid != $video['video_info']['uid'])) {
                        $rvid = M("zy_order")->where('video_id=' . $video['video_info']['id'])->field("id")->find();
                        //添加消费记录
                        D('ZyLearnc', 'classroom')->addFlow($video['video_info']['uid'], 5, $video['user_num'], $note = '卖出课程<' . $video['video_info']['video_title'] . '>', $rvid['id'], 'zy_order_album');
                    }
                }
            }
        } else {
            echo (json_encode(array('status' => '1', 'info' => '创建套餐成功', 'album_id' => $create_result)));
        }

    }

    /**
     * 评论操作
     */
    public function addComment()
    {

        $data['uid']           = $this->mid;
        $data['fid']           = intval(t($_POST['to_uid']));
        $data['app_id']        = intval(t($_POST['app_id']));
        $data['app_uid']       = intval(t($_POST['app_uid']));
        $data['app_table']     = t($_POST['app_table']);
        $data['to_comment_id'] = intval(t($_POST['to_comment_id']));
        $model                 = M('zy_comment');
        if (!empty($data['to_comment_id'])) {
            $comment = $model->where(array('id' => $data['to_comment_id'], 'is_del' => 0))->find();
            if (empty($comment)) {
                $rtn['status'] = 0;
                $rtn['info']   = '评论内容不存在！';
                exit(json_encode($rtn));
            }
            $data['info'] = $comment['to_comment'];
        }
        $data['to_comment'] = filter_keyword(h($_POST['content']));
        $data['ctime']      = time();
        $rst                = $model->add($data);
        if ($rst) {
            M('Album')->where(array('id' => $data['app_id']))->setInc('comment_count');
            $credit = M('credit_setting')->where(array('id' => 19, 'is_open' => 1))->field('id,name,score,count')->find();
            if ($credit['score'] > 0) {
                $type = 6;
                $note = '套餐点评获得的积分';
            }
            model('Credit')->addUserCreditRule($this->mid, $type, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

            $rtn['status'] = 1;
            $rtn['info']   = '评论成功！';
        } else {
            $rtn['status'] = 0;
            $rtn['info']   = '评论失败！';
        }
        exit(json_encode($rtn));
    }

    /**
     * 猜你喜欢
     */
    public function getLike()
    {
        $map                = array();
        $map['is_del']      = 0;
        $map['is_activity'] = 1;
        $map['uctime']      = array('GT', time());
        $datas              = D('ZyGuessYouLike', 'classroom')->getGYLData(0, $this->mid, 10);
        foreach ($datas as $key => $val) {
            $section = M('zy_video_section')->where(['pid' => ['neq', 0], 'vid' => $val['id']])->field('is_free,vid')->findAll();
            foreach ($section as $k => $v) {
                if ($v['is_free'] == 1) {
                    $datas[$key]['free_status'] = '可试听';
                }
            }
            if (OPEN_SCHOOL) {
                $datas[$key]['mhmName'] = M('school')->where(['id'=>$val['mhm_id']])->getField('title');
            }
            //教师头像和简介
            $teacher                               = M('zy_teacher')->where(array('id' => $val['teacher_id']))->find();
            $datas[$key]['teacherInfo']['name']    = $teacher['name'];
            $datas[$key]['teacherInfo']['info']    = $teacher['info'];
            $datas[$key]['teacherInfo']['head_id'] = $teacher['head_id'];
            //直播课时
            if ($val['type'] == 2) {
                $live_data                    = $this->live_data($val['live_type'], $val['id']);
                $datas[$key]['live']['count'] = $live_data['count'];
                $datas[$key]['live']['now']   = $live_data['now'];
            }
        }
        return $datas;
    }

    //直播数据处理
    protected function live_data($live_type, $id)
    {
        $count = 0;
        //第三方直播类型
        if ($live_type == 1) {
            $live_data = M('zy_live_zshd')->where(array('live_id' => $id, 'is_del' => 0))->order('invalidDate asc')->select();
            if ($live_data) {
                foreach ($live_data as $item => $value) {
                    if ($value['invalidDate'] < time()) {
                        $count = $count + 1;
                    }
                }
            } else {
                $live_data = array(1);
                $count     = 1;
            }
        } elseif ($live_type == 3) {
            $live_data = M('zy_live_gh')->where(array('live_id' => $id, 'is_del' => 0))->order('endTime asc')->select();
            if ($live_data) {
                foreach ($live_data as $item => $value) {
                    if ($value['endTime'] < time()) {
                        $count = $count + 1;
                    }
                }
            } else {
                $live_data = array(1);
                $count     = 1;
            }
        }
        $live_data['count'] = count($live_data);
        $live_data['now']   = $count;

        return $live_data;
    }

    /**
     * 异步加载套餐列表
     */
    public function ajaxList()
    {
        $cid  = intval(t($_GET['cid']));
        $tid  = intval(t($_GET['tid']));
        $vid  = intval(t($_GET['vid']));
        $time = intval(t($_GET['ctime']));

        $map = ' `status`=1 ';
        $cid && $map .= ' AND FIND_IN_SET(' . $cid . ', album_category) ';
        if (!empty($time)) {
            $ctime = strtotime($time . '-1-1 0:0:0');
            $map .= ' AND `ctime` < "' . strtotime('+1 year', $ctime) . '" AND `ctime` >= "' . strtotime('-1 year', $ctime) . '"';
        }

        if (!empty($vid)) {
            $map .= ' AND `vip_level` = "' . $vid . '"';
        }

        /*TODO:讲师，会员类型、班型。先读取满足条件的课程，再读取套餐*/
        if (!empty($tid)) {
            $vMap['is_del']     = 0;
            $vMap['teacher_id'] = $tid;
            $video_teacher_list = M('zy_video')->where($vMap)->field('id')->limit(100)->select();

            $video_ids = array_unique(getSubByKey($video_teacher_list, 'id'));
            if ($video_ids) {
                $linkMap['video_id'] = array('in', $video_ids);
                $albums              = M('album_video_link')->where($linkMap)->field('album_id')->limit(100)->select();
                $album_ids           = array_unique(getSubByKey($albums, 'album_id'));
                $str                 = '';
                if (!empty($album_ids)) {
                    foreach ($album_ids as $key => $val) {
                        $str .= $val . ',';
                    }
                    $str = rtrim($str, ',');
                    $map .= ' AND `id` in (' . $str . ')';
                } else {
                    $map = '1=0';
                }
            } else {
                $map = '1=0';
            }
        }

        // 排序
        $order = '';
        $sort  = t($_GET['sort']);
        $lower = intval(t($_GET['lower']));
        $toper = intval(t($_GET['toper']));

        switch ($sort) {
            case 'new':
                $order = ' `ctime` DESC';
                break;
            case 'price':
                if (!empty($lower) && !empty($toper)) {
                    $map .= ' AND `price` >= "' . $lower . '" AND `price` <= "' . $toper . '"';
                    $order = ' `price` ASC';
                }
                break;
            case 'price_up':
                $order = ' `price` ASC';
                break;
            case 'price_down':
                $order = ' `price` DESC';
                break;
        }

        $limit = 6;
        $list  = D('Album', 'course')->getList($map, $order, $limit);
        if ($list['data']) {
            $this->assign('list', $list);
            $html = $this->fetch('ajaxList');
        } else {
            $html = '暂无此类套餐';
        }

        $list['data'] = $html;
        exit(json_encode($list));

    }
}
