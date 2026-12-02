<?php
namespace App\live\Lib\Action;

use EasyWeChat\Foundation\Application;
use Eduline\Action;
use GuzzleHttp\Client;
use PhpOffice\PhpSpreadsheet\Exception;
use Obs\Common\ObsException;
use Obs\ObsClient;
use OSS\Core\OssException;
use OSS\OssClient;
use Qiniu\Auth as QiniuAuth;

/**
 * Eduline直播首页控制器
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class IndexAction extends Action
{

    protected $video              = null; // 课程模型对象
    protected $category           = null; // 分类数据模型
    protected $base_config        = array(); //直播配置
    protected $zshd_config        = array(); //展视互动
    protected $cc_config          = array(); //CC
    protected $wh_config          = array(); //微吼
    protected $eeo_xbkConfig      = array(); //eeo
    protected $tk_config          = array(); //拓课云
    protected $course_qrcode      = array(); //定义课时二维码配置
    protected $zshdWebcast_config = []; // 展示互动-webcast
    protected $bjy_config         = []; // 百家云

    /**
     * 初始化
     */
    public function _initialize()
    {
        $this->video              = D('ZyVideo', 'course');
        $this->category           = model('VideoCategory');
        $this->base_config        = model('Xdata')->get('live_AdminConfig:baseConfig');
        $this->zshd_config        = model('Xdata')->get('live_AdminConfig:zshdConfig');
        $this->cc_config          = model('Xdata')->get('live_AdminConfig:ccConfig');
        $this->wh_config          = model('Xdata')->get('live_AdminConfig:whConfig');
        $this->eeo_xbkConfig      = model('Xdata')->get('live_AdminConfig:eeo_xbkConfig');
        $this->tk_config          = model('Xdata')->get('live_AdminConfig:tkConfig');
        $this->course_qrcode      = model('Xdata')->get('Admin_Config:courseQRCode');
        $this->zshdWebcast_config = model('Xdata')->get('live_AdminConfig:zshdWebcastConfig');
        if ($this->zshdWebcast_config['api_url'] && substr($this->zshdWebcast_config['api_url'], -1, 1) != '/') {
            $this->zshdWebcast_config['api_url'] = $this->zshdWebcast_config['api_url'] . '/';
        }
        $this->bjy_config         = model('Xdata')->get('live_AdminConfig:bjyConfig');
    }

    /**
     * Eduline直播首页方法
     * @return void
     */
    public function index()
    {
        //加载首页头部轮播广告位
        $ad_map  = array('is_active' => 1, 'display_type' => 3, 'place' => 3);
        $ad_list = M('ad')->where($ad_map)->order('display_order DESC')->find();

        //序列化广告内容
        $ad_list = unserialize($ad_list['content']);

        //今日直播推荐
        $map['type']        = 2;
        $map['is_del']      = 0;
        $map['is_activity'] = 1;
        $map['listingtime'] = array('lt', time());
        $map['uctime']      = array('gt', time());

        //精彩直播
        $this->is_pc ? $perfect_size = 16 : $perfect_size = 4;
        $perfect                     = $this->video->where($map)->order('best_sort desc,ctime desc')->field("id,video_title,mhm_id,cover,v_price,is_charge,
                    t_price,vip_level,is_best,listingtime,limit_discount,uid,type,live_type,str_tag,view_nums,view_nums_mark,teacher_id")->limit($perfect_size)->select();
        foreach ($perfect as $knd => $vnd) {
            //如果为管理员/机构管理员自己机构的课程 则免费
            $perfect[$knd]['mz_price'] = getPrice($vnd, $this->mid, true, true);

            $video_section_status  = '';
            $video_section_end_num = 0;

            $live_info = D('Live')->liveRoom->where(array('live_id' => $vnd['id'], 'is_active' => 1, 'is_del' => 0, 'type' => $vnd['live_type']))->field('id,startDate,invalidDate')->select();

            foreach ($live_info as $live1 => $zshd) {
                if ($zshd['startDate'] < time() && $zshd['invalidDate'] > time()) {
                    $video_section_status = '直播中';
                } elseif ($zshd['invalidDate'] <= time()) {
                    $video_section_status = '已结束';
                } elseif ($zshd['startDate'] >= time()) {
                    $video_section_status = '未开始';
                }

                if ($zshd['invalidDate'] < time()) {
                    $video_section_end_num += 1;
                }
            }

            $perfect[$knd]['video_section_num']                                = count($live_info);
            $perfect[$knd]['video_section_ing']                                = $video_section_status;
            $perfect[$knd]['video_section_end_num']                            = $video_section_end_num;
            $perfect[$knd]['video_str_tag']                                    = reset(array_filter(explode(',', $vnd['str_tag'])));
            $perfect[$knd]['video_str_tag'] ?: $perfect[$knd]['video_str_tag'] = "暂无标签";
        }

        //分类楼层数据
        $this->is_pc ? $live_cate_size = 4 : $live_cate_size = 4;
        $live_cate                     = M('zy_currency_category')->where(array('pid' => 0, 'is_choice_pc' => 1))->order('sort ASC')->limit($live_cate_size)->field('zy_currency_category_id,pid,title')->findAll();
        foreach ($live_cate as $keys => $value) {
            $live_cate_data = M('zy_video')->where(array('type' => 2, 'fullcategorypath' => array('like', "%,{$value['zy_currency_category_id']},%"),
                'is_del'                                            => 0, 'is_activity'      => 1, 'uctime' => array('gt', time()), 'listingtime' => array('lt', time())))->field("id,video_title,mhm_id,cover,v_price,is_charge,
                        video_binfo,video_order_count,t_price,vip_level,is_best,listingtime,limit_discount,uid,teacher_id,type,live_type,str_tag,video_score")->order('listingtime desc,ctime desc')->limit(3)->findAll();
            foreach ($live_cate_data as $knd => $vnd) {
                $live_cate_data[$knd]['video_str_tag'] = implode(array_filter(explode(',', $vnd['str_tag'])), ' ');
                $live_cate_data[$knd]['video_intro']   = mb_substr(t($vnd['video_intro']), 0, 50, 'utf-8');
                $live_cate_data[$knd]['reviewCount']   = D('ZyReview', 'classroom')->getReviewCount(1, intval($vnd['id']));
                if ($this->open_school) {
                    $live_cate_data[$knd]['mhm_name'] = D('School', 'school')->getSchooldStrByMap(array('id' => $vnd['mhm_id']), 'title');
                }
                //$live_cate_data[$knd]['teacher_name'] = M('zy_teacher')->where(array('id' => $vnd['teacher_id']))->getField('name');
                $source = D('ZyCollection')->where(array('source_id' => $vnd['id'], 'source_table_name' => 'zy_video', 'uid' => $this->mid))->find();
                if ($source) {
                    $is_collection = 1;
                } else {
                    $is_collection = 0;
                }
                $live_cate_data[$knd]['is_Collection'] = $is_collection;
            }

            $live_cate[$keys]['live_cate_data'] = $live_cate_data;
        }

        $this->assign('ad_list', $ad_list);
        $this->assign('cateData', $live_cate);
        $this->assign('perfect', $perfect);
        $this->display();
    }

    public function view()
    {
        $id = intval($_GET['id']);

        $liveres = M('zy_video')->where('id =' . $id)->field('uid,teacher_id,video_title,video_binfo,listingtime,uctime,is_activity,is_del')->find();

        //设置seo详情
        $this->seo = model('Seo')->installSeo(['_title' => $liveres['video_title'], '_keywords' => $liveres['video_binfo']], $this->seo);

        // 分销的机构
        $mount_mhm_id = isset($_GET['mount_mhm_id']) ? jiemi($_GET['mount_mhm_id']) : 0;
        // 代理机构
        $agent_mhm_id = isset($_GET['agent_mhm_id']) ? jiemi($_GET['agent_mhm_id']) : 0;
        // 分享链接
        $share_url = D('ZyService', 'classroom')->addCourseOfShare($id, 2, $this->mid, $mount_mhm_id);
        // 砍价信息
        $_GET['bargain'] && session('url_after_reg', U('course/Index/view', ['bargain'=>$_GET['bargain']]));
        // 获取分享信息
        $code = t($_GET['code']);
        if ($code) {
            // 添加用户分享记录
            D('ZyService', 'classroom')->addCourseOfUserShare($code, $this->mid);

            $video_share = M('zy_video_share')->where(array('tmp_id' => $code))->field('uid,video_id,type,share_url')->find();
            if ($this->open_school) {
                $mhm_id      = M('user')->where('uid = ' . $video_share['uid'])->getField('mhm_id');
                $this_mhm_id = D('School', 'school')->where(array('id' => $mhm_id, 'status' => 1, 'is_del' => 0))->getField('id');
                $this->assign('this_mhm_id', $this_mhm_id);
            }
            unset($data);
            unset($map);
        }

        $maps['id']   = $id;
        $maps['type'] = 2;

        $data                                 = D('ZyVideo', 'course')->where($maps)->find();
        !$this->is_pc && $data['video_intro'] = loadingImgOfLazyLoad($data['video_intro']);

        $this->assign('jumpUrl', U('course/Video/index'));

        if (!$data) {
            $this->error('该课程不存在');
        }

        $is_buy = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $id);

        if ($_GET['is_look'] == 1 && (is_admin($this->mid) || is_school($this->mid)) || $is_buy) {
            $this->assign('is_look', $_GET['is_look']);
        } else {
            if ($liveres['uctime'] < time()) {
                $this->error('该直播已下架');
            }
            if ($liveres['listingtime'] > time()) {
                $this->error('该直播未上架');
            }
        }
        if ($liveres['is_activity'] == 0) {
            $this->error('该直播未审核');
        }
        if ($liveres['is_del'] == 1) {
            $this->error('该直播已被删除');
        }

        //如果为管理员/机构管理员自己机构的课程 则免费
        $data['mz_price'] = getPrice($data, $this->mid, true, true);

        //总课时
        $liveData           = D('Live')->liveSpeed($data['live_type'], $data['id']);
        $data['sectionNum'] = $liveData['count'];

        //添加围观人数
        D('ZyVideo')->where($maps)->setInc('view_nums');
        //D('ZyVideo')->where($maps)->setInc('view_nums_mark');

        // 处理数据
        $data['video_score'] = floor($data['video_score'] / 20); // 四舍五入
        $data['reviewCount'] = D('ZyReview', 'classroom')->getReviewCount(1, intval($data['id']));
        $data['reviewRate']  = D('ZyReview', 'classroom')->getCommentRate(1, intval($data['id']));
        $data_cate           = array_filter(explode(',', $data['fullcategorypath']));

        foreach ($data_cate as $cate_k => $cate) {
            $data['video_category_name'][$cate_k]['name'] = getCategoryName($cate);
            $data['video_category_name'][$cate_k]['key']  = $cate;
        }

        $data['iscollect']    = D('ZyCollection', 'classroom')->isCollect($data['id'], 'zy_video', intval($this->mid));
        $data['isSufficient'] = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $data['t_price']);

        $data['isGetResource'] = isGetResource(1, $data['id'], array(
            'video',
            'upload',
            'note',
            'question',
        ));

        //讲师信息
        $data['user'] = M('zy_teacher')->where('id =' . $data['teacher_id'])->find();
        if ($data['user']) {
            //讲师等级
            $teacher_title = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $data['user']['title_category'])->find();
            if ($teacher_title['cover']) {
                $data['user']['teacher_title_cover'] = getAttachUrlByAttachId($teacher_title['cover']);
            }
            //当前讲师关注状态
            $fans_state = M('UserFollow')->where(array('uid' => $this->mid, 'tid' => $data['user']['id']))->find();
            if ($fans_state) {
                $state = 1;
            } else {
                $state = 0;
            }
            $data['user']['fans_state']  = $state;
            $data['user']['video_count'] = M('zy_video')->where('is_del=0 and teacher_id=' . $data['teacher_id'])->count();
        }

        // 课程标签
        $data['video_str_tag'] = array_chunk(explode(',', $data['str_tag']), 3, false);

        //课程菜单
        $live_menu = D('Live')->liveMenu($data['live_type'], $id, $data['mz_price']['price'], [$mount_mhm_id, $agent_mhm_id]);

        if ($live_menu) {
            $live_end['endCount'] = $live_menu['endCount'];
            $live_end['count']    = $live_menu['count'];
            unset($live_menu['end']);
            unset($live_menu['bef']);
            unset($live_menu['endCount']);
            unset($live_menu['count']);
            //判断是否为h5
            if (!$this->is_pc) {
                foreach ($live_menu as &$val) {
                    if (!$is_buy) {
                        if ($val['course_hour_price'] > 0 && $data['mz_price']['price'] > 0) {
                            $is_buy_hour    = D('ZyOrderCourse', 'course')->isBuyLiveHour($this->mid, $id, $val['id']);
                            $val['is_buy_'] = $is_buy_hour ?: false;
                            if (!$is_buy_hour) {
                                $jiami_str = "{$id},zy_live,00,{$val['id']}," . $mount_mhm_id . ',' . $agent_mhm_id;
                                $val['pay_url'] = jiami($jiami_str);
                            }
                        }
                    }
                    if (!$this->mid) {
                        $pay_str = "href='javascript:;' onclick='reg_login()'";
                    } else {
                        $pay_str = "href='" . U('course/PayVideo/index', ['vst' => $val['pay_url']]) . "'";
                    }
                    if ($val['pay_url']) {
                        $free_note = "<a {$pay_str} class='free'><span >¥{$val['course_hour_price']}</span></a>";
                    }
                    if ($val['invalidDate'] > time() && $val['startDate'] < time()) {
                        if ($val['pay_url']) {
                            $val['free_note'] = $free_note;
                            $val['note']      = "<a {$pay_str} class='on'>直播中<img src='__APP__/images/live.gif' alt='live' /></a>";
                        } else {
                            $val['note']   = "<a href='" . U('live/Index/watch', ['id' => $id]) . "' class='on'>直播中<img src='__APP__/images/live.gif' alt='live' /></a>";
                            $val['qrcode'] = "<a href='" . U('live/Index/watch', ['id' => $id]) . "' ></a>";
                        }
                        $val['notestate'] = 1;
                    } elseif ($val['invalidDate'] < time()) {
                        if ($val['is_playback']) {
                            if ($val['pay_url']) {
                                $val['free_note'] = $free_note;
                                $val['note']      = "<a class='on' {$pay_str} title='已生成回放，可直接购买观看回放'>观看回放</a>";
                                $val['qrcode']    = "<a {$pay_str} ></a>";
                            } else {
                                $playback_url  = U('live/Index/getLivePlayback', ['id' => $val['id'], 'type' => 1, 'ac' => 'in']);
                                $val['note']   = "<a class='on' href='" . $playback_url . "' title='已生成回放，可直接观看回放'>观看回放</a>";
                                $val['qrcode'] = "<a href='" . $playback_url . "' ></a>";
                            }
                        } else {
                            $val['note'] = '已结束';
                        }
                        $val['notestate'] = 1;
                    } elseif ($val['startDate'] > time()) {
                        //$note_time                     = $val['startDate'] - time();
                        //$note_time_str                 = secondsToHour($note_time, 1);
                        $val['count_down'] = 1;
                        if ($val['pay_url']) {
                            $val['free_note'] = $free_note;
                            $val['note']      = "<a {$pay_str} class='notstart'>未开始</a>";
                        } else {
                            $val['note'] = "<a class='notstart'>未开始</a>";
                        }
                        $val['notestate'] = 0;
                    }
                }
                unset($val);
            }
        }

        if ($this->open_school && $data['mhm_id']) {
            //机构信息
            $mhmData = D('School', 'school')->getSchoolInfoById($data['mhm_id']);
        }

        //课程所有评论
        $live_review = D('ZyReview', 'classroom')->where(array('oid' => $id, 'type' => 1, 'parent_id' => 0))->select();
        //筛选好评，中评，差评
        $reviews = array();
        $good    = 0;
        $middle  = 0;
        $bad     = 0;
        foreach ($live_review as $ks => $vs) {
            if ($vs['star'] >= 80) {
                $good += 1;
            } elseif ($vs['star'] >= 40 && $vs['star'] <= 60) {
                $middle += 1;
            } else {
                $bad += 1;
            }
        }
        $reviews['reviewCount'] = $live_review ? count($live_review) : 0;
        $reviews['good']        = $good;
        $reviews['middle']      = $middle;
        $reviews['bad']         = $bad;

        //是否购买
        $data['is_buy']      = $is_buy;
        $data['order_count'] = M('zy_order_live')->where('live_id=' . $id)->count();

        if (empty($live_bef['beginTime'])) {
            $live_bef['beginTime'] = $data['listingtime'];
        }
        if (empty($live_end['endTime'])) {
            $live_end['endTime'] = $data['uctime'];
        }

        $enough = 0;
        if ($data['maxmannums'] <= M('zy_order_live')->where(['live_id' => $data['id']])->field('id')->count()) {
            $enough = 1;
        }

        //猜你喜欢
        $guess_you_like = D('ZyGuessYouLike', 'classroom')->getGYLData(0, $this->mid, 4);

        foreach ($guess_you_like as $key => $v) {
            //教师头像和简介
            $teacher                                        = M('zy_teacher')->where(array('id' => $v['teacher_id']))->find();
            $guess_you_like[$key]['teacherInfo']['name']    = $teacher['name'];
            $guess_you_like[$key]['teacherInfo']['info']    = $teacher['info'];
            $guess_you_like[$key]['teacherInfo']['head_id'] = $teacher['head_id'];
            //直播课时
            if ($v['type'] == 2) {
                $live_data                             = D('Live')->liveSpeed($v['live_type'], $v['id']);
                $guess_you_like[$key]['live']['count'] = $live_data['count'];
                $guess_you_like[$key]['live']['now']   = $live_data['now'];
            }
        }

        $follow_count = model('Follow')->getFollowCount($data['user']['uid']);
        foreach ($follow_count as $k => &$v) {
            $follow = $v['follower'];
        }
        unset($v);
        if (!$follow) {
            $follow = '0';
        }
        //$data['tevl'] = round(($live_end['endTime'] - $live_bef['beginTime']) / 86400);

        if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
            //微信分享配置
            $weixin_options = model('Xdata')->get('admin_Config:weixin');

            try {
                $app      = new Application($weixin_options);
                $jsconfig = $app->js->config(['onMenuShareTimeline', 'onMenuShareAppMessage', 'onMenuShareQQ', 'onMenuShareWeibo', 'onMenuShareQZone'], false);
                $this->assign('jsconfig', $jsconfig);
            } catch (\Exception $e) {
                $this->assign('jsconfig', json_encode([]));
            }
            $this->assign('is_wx', true);
        }

        //控制课时二维码
        foreach ($live_menu as &$v) {
            $name = 'null';
            if ($v['qrcode']) {
                $name            = strpos($v['qrcode'], 'watch') ? 'watch' : 'playback';
                $v['qrcode_url'] = qrcode_src_new($v['qrcode'], $name . $id . '_' . $v['id']);
            }
        }
        $free_btn = ($mybuy || $data['is_buy'] || $data['is_charge'] || $data['mz_price']['price'] == 0 );
        //计算营销数据
        $data['video_order_count_mark'] = $data['video_order_count_mark']+$data['video_order_count'];
        $data['view_nums_mark']         = $data['view_nums_mark'] + $data['view_nums'];
        unset($v);
        $this->assign('guess_you_like', $guess_you_like);
        $this->assign('enough', $enough);
        $this->assign('lid', $id);
        $this->assign('free_btn', $free_btn);
        $this->assign('data', $data);
        $this->assign('mhmData', $mhmData);
        $this->assign('live_menu', $live_menu);
        $this->assign('live_end', $live_end);
        $this->assign('live_bef', $live_bef);
        $this->assign('reviews', $reviews);
        $this->assign('follow', $follow);
        $this->assign('switch', model('Xdata')->get('admin_Config:commentSwitch')['live_switch']);
        $this->assign('share', 1);
        $this->assign('share_url', $share_url);

        $jiami_str = "{$id},zy_live,0,0," . $mount_mhm_id . ',' . $agent_mhm_id;
        $this->assign('pay_url', jiami($jiami_str));
        $this->assign("course_qrcode", $this->course_qrcode['is_open']);
        // 查询拼团活动
        $hasEvent = $this->_checkAsbEvent($id, $data, $mybuy);
        // 检查砍价活动
        $this->_checkBgnEvent($id);

        // 没有进行中的活动时,查询符合条件的优惠券
        if (!$hasEvent && !($mybuy || $data['is_buy'] || $data['is_charge'])) {
            $receiveCoupon = D('Coupon', 'classroom')->getReceiveList($id, 2, $this->mid, $data['t_price'],$data['mhm_id']);
            $this->assign('receiveCoupon', $receiveCoupon);
        }
        $this->display();
    }

    /**
     * 获取拼团活动
     */
    private function _checkAsbEvent($id, $data, $mybuy)
    {
        // 分享的拼团
        $share_asb_id = jiemi($_GET['asb'])?:0;
        $event        = D('ZyCourseEvents','classroom')->getEventInfo(['course_type'=>2,'course_id'=>$id], null, true, true, ['asb'=>$share_asb_id]);
        if ($event) {
            $this->assign('course_event', $event);
            $asb = ['one'=>jiami('asb_one'), 'ep'=>jiami('asb_ep')];
            $this->assign('jmasb', $asb);
            $hasEvent = true;
        } else {
            // 拼团活动结束但是未退款
            $asb_map  = array('course_type'=>2, 'course_id'=>$id, 'event_type'=>3, 'end_time'=>['lt',time()]);
            $asb_data = D('ZyCourseEvents', 'classroom')->where($asb_map)->find();
            $user_asb = D('ZyCourseEvents', 'classroom')->getUserAsbData($asb_data);
            $this->assign('user_asb', $user_asb);
            $hasEvent = false;
        }

        $asb_faild  = $event['user_asb']['faild'];
        $complete   = $event['user_asb']['complete'];
        $asb_done   = ((!$complete && !$asb_faild) || $complete);
        $asb_buy    = $event['user_asb']['joc'];
        $asb_refund = $event['user_asb']['is_refund'];
        // $asb_done拼团未失败或者已完成拼团，$buy课程购买，($asb_buy && !$asb_refund)拼团中或者拼团失败并且未退款
        $this->assign('buy_status', ( $asb_done && ($data['is_buy'] || ($asb_buy && !$asb_refund) ) ));

        // 拼团进度条前端样式条件
        if($event['user_asb'] && $event['user_asb']['faild'] == 0 && $event['user_asb']['is_refund'] == 0){
            $style = "width:25%;position:relative;left:160px;";
        }else{
            $style = "padding: 0;";
        }
        $this->assign("asb_style", $style);
        // 优惠价
        $off_price = ($event && $event['is_start'] && !$event['user_asb']['is_refund']);
        $this->assign("off_price", $off_price);

        return $hasEvent;

    }

    /**
     * 获取砍价活动
     */
    private function _checkBgnEvent($id)
    {
        $bgn_uid    = $_GET['bgn'] ? jiemi($_GET['bgn']) : '';
        $ext_data   = [];
        $bgned      = 0;

        if($bgn_uid && $this->mid){
            $ed_map      = ['this_uid'=>$this->mid,'sponsor_uid'=>$bgn_uid,'course_id'=>$id,'course_type'=>2,'status'=>1];
            $bgned       = M('zy_course_bargain')->where($ed_map)->getField('id');
        }
        if($bgned || !$bgn_uid){
            $sponsor_uid = $this->mid;
            $yh          = '你';
            $sponsor     = 0;   // 此参数决定前端是否显示 为好友砍价 
        }else{
            $sponsor_uid = $bgn_uid;
            $yh          = '他';
            $sponsor     = $bgn_uid;   // 此参数决定前端是否显示 为好友砍价 
        }
        // 查询砍价列表
        $map        = ['sponsor_uid'=>$sponsor_uid, 'course_id'=>$id, 'course_type'=>2, 'status'=>1];
        $bgn_list   = M('zy_course_bargain')->where($map)->order('id DESC')->select();

        if($bgn_list && $bgn_list[0]['remain_price'] == 0 && $bgn_list[0]['remain_price'] == 0){
            $money_tip = "已完成砍价，点击下面按钮去购买吧！";
            $finished  = 1;
        }else{
            $finished  = 0;
            if($bgn_list){
                $money_tip = "已有".count($bgn_list)."位好友为".$yh."砍价<span>".$bgn_list[0]['bargained_total_price']."</span>元~还剩<span>".$bgn_list[0]['remain_price']."</span>元";
            }else{
                $money_tip = "暂无好友砍价" . ($bgned?"，快去邀请吧！":"，快去帮他砍价吧！");
            }
        }
        $bgn_list = array_chunk($bgn_list, 10, true);
        // 汇总信息
        $ext_data   = [
            'sponsor'   => $sponsor,
            'finished'  => $finished,
            'spr_uid'   => $map['sponsor_uid'],
            'bgn_list'  => $bgn_list,
            'money_tip' => $money_tip,
        ];
        $this->assign($ext_data);
        $this->assign('bgnurl', U('live/Index/view', ['id'=> $id, 'bgn'=>jiami($this->mid)]) );
    }


    public function reviewNum()
    {
        //课程所有评论
        $live_review = D('ZyReview', 'classroom')->where(array('oid' => t($_POST['review_kzid']), 'type' => 1, 'parent_id' => 0))->select();
        $reviewCount = $live_review ? count($live_review) : 0;

        //筛选好评，中评，差评
        $reviews = array();
        $good    = 0;
        $middle  = 0;
        $bad     = 0;
        foreach ($live_review as $ks => $vs) {
            if ($vs['star'] >= 80) {
                $good += 1;
            } elseif ($vs['star'] >= 40 && $vs['star'] <= 60) {
                $middle += 1;
            } else {
                $bad += 1;
            }
        }
        $reviews['good']   = $good;
        $reviews['middle'] = $middle;
        $reviews['bad']    = $bad;

        $html = "<li class='active'><a href ='javascript:;' class='navClick' type='all'>全部评价（{$reviewCount}）</a></li>
                        <li><a href ='javascript:;' class='navClick' type='good'>好评（{$reviews['good']}）</a></li>
                        <li><a href ='javascript:;' class='navClick' type='middle'>中评（{$reviews['middle']}）</a></li>
                        <li><a href ='javascript:;' class='navClick' type='bad'>差评（{$reviews['bad']}）</a></li>";

        echo json_encode($html);
        exit();
    }

    /**
     * Eduline直播首页方法
     * @return void
     */
    public function watch()
    {
        $id = intval($_GET['id']);

        $this->assign('jumpUrl', U('live/Index/view', ['id' => $id]));

        if (!$this->mid) {
            $this->error('请先登录');
        }

        $info = M('zy_video')->where('type=2 and id=' . $id)->find();
        if (!$info) {
            $this->error('该课程不存在');
        }

        // 是否已购买
        $is_buy = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $id);

        $mz_price = getPrice($info, $this->mid, true, true);

        $map['live_id']     = $id;
        $map['type']        = $info['live_type'];
        $map['startDate']   = array('elt', (time() + 60 * 10)); //观看者可以提前10分钟进入直播间
        $map['invalidDate'] = array('egt', time());

        $res = D('Live')->liveRoom->where($map)->order('startDate ASC')->find();

        $live_hour_info = D('Live', 'live')->findLiveSectionInfo($res['id'], 'id,subject,course_hour_price');

        if ($live_hour_info['course_hour_price'] >= 0) {
            $is_buy_hour = D('ZyOrderCourse', 'course')->isBuyLiveHour($this->mid, $id, $res['id']);

            if ((!$is_buy_hour && !$is_buy) && $mz_price['price'] != 0) {
                $this->error('请先购买直播课时');
            }
        } else {
            if ($mz_price['price'] >= 0 && !$is_buy) {
                $this->error('请先购买直播课程');
            }
        }

        if (!$res) {
            $this->error('直播未开始或已经结束');
        }

        if ($res['startDate'] >= (time() + 60 * 10)) {
            $this->error('还未到直播时间');
        }
        if ($res['invalidDate'] <= time()) {
            $this->error('直播已经结束');
        }

        $time = time();

        if ($info['live_type'] == 1) {
            //展视互动
            $unmae = getUserName($this->mid);

            $url = $res['studentJoinUrl'] . "?nickname=" . $unmae . "&token=" . $res['studentToken'];
            $url = str_replace("http://", "https://", $url);
        } else if ($info['live_type'] == 4) {
            //cc
            $unmae = getUserName($this->mid);

            $url = "{$res['studentJoinUrl']}&autoLogin=true&viewername={$unmae}&viewertoken={$res['studentClientToken']}";
            $url = str_replace("http://", "https://", $url);
            echo "<script src='//view.csslcloud.net/js/_fix_.js?r=" . time() . "'></script>";
        } else if ($info['live_type'] == 5) {
            //微吼
            $user_info = M('user')->where("uid={$this->mid}")->field('uname,email')->find();

            //处理加密url
            $wh_auth_value                             = jiami($this->mid . "," . $res['roomid'] . "," . $time);
            $auth_list                                 = S('wh_auth_key');
            $wh_auth_key_array                         = $auth_list ?: [];
            $wh_auth_key_array['wh_key_' . $this->mid] = $wh_auth_value;
            S('wh_auth_key', $wh_auth_key_array);

            //验证key
            $client = new Client(['base_uri' => 'http://e.vhall.com']);
            $url    = '/api/vhallapi/v2/webinar/whole-auth-url?';

            $query_data['exist_3rd_auth'] = 1;
            $query_data['auth_url']       = SITE_URL . '/auth_whlive.html';
            $query_data['failure_url']    = SITE_URL . "/whlive_fail.html";
            $query_data['auth_type']      = 2;
            $query_data['app_key']        = t($this->wh_config['api_key']);
            $query_data['signed_at']      = time();
            $query_data['sign']           = createSignQueryString($query_data);

            $auth_res = json_decode($client->get($url, ['query' => $query_data])->getBody()->getContents());

            if ($auth_res->code == 200) {
                $user_info['email'] ?: $user_info['email'] = "eduline@eduline.com";
                $url                                       = "{$res['studentJoinUrl']}?email={$user_info['email']}&name={$user_info['uname']}&k={$wh_auth_value}";
                $url                                       = str_replace("http://", "https://", $url);
            } else {
                $this->error('第三方直播验证失败');
            }
        } else if ($info['live_type'] == 6) {
            //cc小班课
            $user_info = M('user')->where("uid={$this->mid}")->field('uname,email')->find();

            $url = "{$res['studentJoinUrl']}&autoLogin=true&username={$user_info['uname']}&password={$res['studentClientToken']}";
        } else if ($info['live_type'] == 8) {
            //拓课云小班课
            $user_info = M('user')->where("uid={$this->mid}")->field('uname,email')->find();

            $url = D('Live')->getTkLiveUri(2, $res['studentClientToken'], $res['roomid'], $user_info['uname'], $res['id']);
        } else if ($info['live_type'] == 7) {
            //eeo小班课

            $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . $time);
            $query_public_data['timeStamp'] = $time;

            $info_map['courseId'] = $info['live_course_id'];
            $info_map['classId']  = $res['roomid'];

            $agreement_str = IS_HTTPS ? "https://" : "http://";

            //eeo注册用户
            $user_url = $this->eeo_xbkConfig['api_url'] . "register";

            //用户信息
            $user_info = M('user')->where(['uid' => $this->mid])->field('phone,uname,password')->find();

            if (!$user_info['phone']) {
                $this->error("您尚未绑定手机号，请先绑定");
            }

            $query_user_data['telephone'] = $user_info['phone'];
            $query_user_data['nickname']  = $user_info['uname'];
            $query_user_data['md5pass']   = $user_info['password'];

            $live_user_res = getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));

            if ($live_user_res->error_info->errno == 1 || $live_user_res->error_info->errno == 135) {
                unset($query_user_data['md5pass']);

                //如果已注册就修改用户信息
                if ($live_user_res->error_info->errno == 135) {
                    $user_url = $this->eeo_xbkConfig['api_url'] . "editUserInfo";

                    getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));
                }

                $student_url = $this->eeo_xbkConfig['api_url'] . "addCourseStudent";

                $query_student_data['courseId']       = $info['live_course_id'];
                $query_student_data['studentAccount'] = $user_info['phone'];
                $query_student_data['studentName']    = $user_info['uname'];
                $query_student_data['identity']       = 1; //$_GET['wtype'] == 1 ? 2 :

                $live_teacher_res = getDataByPostUrl($student_url, array_merge($query_public_data, $query_student_data));

                if ($live_teacher_res->error_info->errno != 1 && $live_teacher_res->error_info->errno != 163) {
                    $this->error($live_teacher_res->error_info->error);
                }

            } else {
                $this->error($live_user_res->error_info->error);
            }

            $info_map['telephone'] = $user_info['phone'];

            //h5调用网页版
            if (($this->is_pc && $_GET['wtype'] == 1) || $this->is_wap) {
                $get_live_info_url = $this->eeo_xbkConfig['api_url'] . "getWebcastUrl";

                //查询服务器
                $live_course_info_res = getDataByPostUrl($get_live_info_url, array_merge($query_public_data, $info_map));

                if ($live_course_info_res->error_info->errno != 1) {$this->error('服务器查询失败');}

                $query      = parse_url($live_course_info_res->data, PHP_URL_QUERY);
                $queryParts = explode('&', $query);
                $params     = array();
                foreach ($queryParts as $param) {
                    $item             = explode('=', $param);
                    $params[$item[0]] = $item[1];
                }

                $url = $agreement_str . "www.eeo.cn/webcast_partner.html?courseKey={$params['courseKey']}&lessonid={$params['lessonid']}&account={$user_info['phone']}&nickname={$user_info['uname']}&checkCode=" . md5($this->eeo_xbkConfig['api_secret'] . $params['courseKey'] . $user_info['phone'] . $user_info['uname']);
                if ($this->is_wap) {
                    header("Location: " . $url);
                }
            } else {

                $get_live_info_url = $this->eeo_xbkConfig['api_url'] . "getLoginLinked";

                //查询服务器
                $live_course_info_res = getDataByPostUrl($get_live_info_url, array_merge($query_public_data, $info_map));

                if ($live_course_info_res->error_info->errno != 1) {$this->error('服务器查询失败');}

                $url = $agreement_str . "www.eeo.cn/partner/invoke/classin.html?" . $live_course_info_res->data;
            }
        } elseif ($info['live_type'] == 9) {
            //展视互动
            $uname = getUserName($this->mid);

            $url = $res['studentJoinUrl'] . "?nickName=" . $uname . "&token=" . $res['studentToken'];
            $url = str_replace("http://", "https://", $url);
        } elseif ($info['live_type'] == 10 || $info['live_type'] == 11) {
            //百家云
            $uname = getUserName($this->mid);
            //进入课堂链接处理
            //数据组装
            $api_url = $this->bjy_config['api_url'] . '/web/room/enter?';
            $query_map['room_id']       = $res['roomid'];
            $query_map['user_number']   = $this->mid;
            $query_map['user_name']     = $uname;
            $query_map['user_avatar']   = getUserFace($this->mid,'m');
            $query_map['user_role']     = 0;//学生
            //进入直播参数处理
            $param = '';
            foreach ($query_map as $key => $value) {
                if($key == 'user_name' || $key == 'user_avatar'){
                    $value = urlencode($value);
                }
                $param .= $key . '=' . $value . '&';
            }
            $param_code = trim($param, '&');
            //sign签名处理
            $live_hash_str = createBjyLiveHashedQueryString($query_map);
            $url           = $api_url . $param_code .'&sign=' . $live_hash_str['hash'];
            $url           = str_replace("http://", "https://", $url);
        }

        $this->assign('url', $url);
        $this->display();
    }

    //微吼加密链接验证失败
    public function authWhLiveFail()
    {
        echo "<div style='background:#f1f1f1;padding:20px;width:800px;font-weight:bold;color: red;text-align:center;margin: 200px auto;'>无法观看直播! </div> <br /><br />";
    }

    //微吼加密链接验证
    public function authWhLiveKey()
    {
        $k          = $_POST['k'];
        $auth_klist = S('wh_auth_key');

        if ($k && in_array($k, $auth_klist)) {
            unset($auth_klist[array_search($k, $auth_klist)]);
            S('wh_auth_key', $auth_klist);
            echo 'pass';
        } else {
            echo 'fail';
        }
        exit;
    }

    /**
     * 教师/助教加入直播课堂-展视互动
     */
    public function doLive_login()
    {
        $this->display();
    }

    /**
     * 教师/助教加入直播课堂-展视互动
     */
    public function live_teacher()
    {
        $id = intval($_GET['id']);

        if (!$this->mid) {
            $this->error('请先登录');
        }
        if (!$id) {
            $this->error('直播课程不存在');
        }

        $info = M('zy_video')->where('id=' . $id)->find();

        // 是否已购买
        $is_buy = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $id);

        $map['live_id']     = $id;
        $map['type']        = $info['live_type'];
        $map['startDate']   = array('elt', (time() + 60 * 20)); //老师可以提前10分钟进入直播课时
        $map['invalidDate'] = array('egt', time());

        $res = D('Live')->liveRoom->where($map)->order('startDate ASC')->find();

        if (!$res) {
            $this->error('直播未开始或已经结束');
        }
        if (($this->mid != $info['teacher_id']) && !is_admin($this->mid)) {
            if ($info['price'] > 0 && $is_buy <= 0) {
                $this->error('请先购买');
            }
            if ($res['startDate'] >= (time() + 60 * 10)) {
                $this->error('还未到直播时间');
            }
            if ($res['invalidDate'] <= time()) {
                $this->error('直播已经结束');
            }
        }

        // 检测是否为https
        $res['teacherJoinUrl'] = IS_HTTPS ? str_replace('http://', 'https://', $res['teacherJoinUrl']) : $res['teacherJoinUrl'];

        $teacher_info = M('zy_teacher')->where('id =' . $info['teacher_id'])->field('id,name')->find();

        if ($info['live_type'] == 1) {
            //展视互动
            $teacherJoinUrl = $res['teacherJoinUrl'] . "?nickname=" . $teacher_info['name'] . "&token=" . $res['teacherToken'];
        } else if ($info['live_type'] == 4) {
            //cc
            $teacherJoinUrl = "{$res['teacherJoinUrl']}&publishname={$teacher_info['name']}&publishpassword={$res['teacherToken']}";
        } else if ($info['live_type'] == 5) {
            //微吼
            //            $teacher_info = M('zy_teacher')->where('id ='.$res['speaker_id'])->field('id,name')->find();
            $teacherJoinUrl = $res['teacherJoinUrl'];
        } else if ($info['live_type'] == 6) {
            //cc小班课
            $teacherJoinUrl = "{$res['teacherJoinUrl']}&autoLogin=true&username={$teacher_info['name']}&password={$res['teacherToken']}";
        } else if ($info['live_type'] == 8) {
            //拓课云
            $teacherJoinUrl = D('Live')->getTkLiveUri(0, $res['teacherToken'], $res['roomid'], $teacher_info['name'], $res['id']);
        } else if ($info['live_type'] == 7) {
            //eeo小班课
            //eeo注册用户
            $user_url = $this->eeo_xbkConfig['api_url'] . "register";

            //讲师信息
            $speaker      = M('zy_teacher')->where("id=" . intval($info['teacher_id']))->field('id,uid,name,info')->find();
            $user_info    = M('user')->where(['uid' => $this->mid])->field('phone,uname,password')->find();
            $speaker_info = M('user_verified')->where("uid=" . intval($speaker['uid']))->field('id,uid,phone,realname,idcard')->find();

            if (!$user_info['phone']) {
                $this->error("您尚未绑定手机号，请先绑定");
            }

            $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . time());
            $query_public_data['timeStamp'] = time();
            $query_user_data['telephone']   = $user_info['phone'];
            $query_user_data['nickname']    = $user_info['uname'];
            $query_user_data['md5pass']     = $user_info['password'];

            $live_user_res = getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));

            if ($live_user_res->error_info->errno == 1 || $live_user_res->error_info->errno == 135) {
                unset($query_user_data['md5pass']);

                //如果已注册就修改用户信息
                if ($live_user_res->error_info->errno == 135) {
                    $user_url = $this->eeo_xbkConfig['api_url'] . "editUserInfo";

                    getDataByPostUrl($user_url, array_merge($query_public_data, $query_user_data));
                }

                $teacher_url = $this->eeo_xbkConfig['api_url'] . "addTeacher";

                $query_teacher_data['teacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];
                $query_teacher_data['teacherName']    = $speaker['name'];

                $live_teacher_res = getDataByPostUrl($teacher_url, array_merge($query_public_data, $query_teacher_data));

                if ($live_teacher_res->error_info->errno != 1 && $live_teacher_res->error_info->errno != 133) {
                    $this->error("eeo讲师添加失败");
                }

            } else {
                $this->error("eeo用户注册失败");
            }

            $get_live_info_url = $this->eeo_xbkConfig['api_url'] . "getLoginLinked";

            $info_map['courseId']  = $info['live_course_id'];
            $info_map['classId']   = $res['roomid'];
            $info_map['telephone'] = $user_info['phone'];

            //查询服务器
            $live_course_info_res = getDataByPostUrl($get_live_info_url, array_merge($query_public_data, $info_map));

            if ($live_course_info_res->error_info->errno != 1) {$this->error('服务器查询失败');}

            $agreement_str  = IS_HTTPS ? "https://" : "http://";
            $teacherJoinUrl = "{$agreement_str}www.eeo.cn/partner/invoke/classin.html?" . $live_course_info_res->data;
        }

        $this->assign('teacherJoinUrl', $teacherJoinUrl);
        $this->display();
    }

    public function getLivePlayback()
    {
        $id = intval($_GET['id']);

        $live_room_info = D('Live')->liveRoom->where('id=' . $id)->field('live_id,roomid,studentClientToken,playback_url,type,is_playback,cid')->find();
        $this->assign('jumpUrl', U('live/Index/view', ['id' => $live_room_info['live_id']]));

        if (!$this->mid) {
            $this->error('请先登录');
        }

        $info = M('zy_video')->where('type=2 and id=' . $live_room_info['live_id'])->find();
        if (!$info) {
            $this->error('该课程不存在');
        }

        // 是否已购买
        $is_buy = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $live_room_info['live_id']);

        $mz_price = getPrice($info, $this->mid, true, true);

        $live_hour_info = D('Live', 'live')->findLiveSectionInfo($id, 'id,subject,course_hour_price');

        if ($live_hour_info['course_hour_price'] >= 0) {
            $is_buy_hour = D('ZyOrderCourse', 'course')->isBuyLiveHour($this->mid, $live_room_info['live_id'], $id);

            if ((!$is_buy_hour && !$is_buy) && $mz_price['price'] != 0) {
                $this->error('请先购买直播课时');
            }
        } else {
            if ($mz_price['price'] >= 0 && !$is_buy) {
                $this->error('请先购买直播课程');
            }
        }
        if ($live_room_info['invalidDate'] >= time()) {
            $this->error('直播暂未结束');
        }

        if (!$live_room_info['is_playback']) {
            $this->error('直播课时暂未生成回放');
        }

        $liveInfo = D('Live')->findLiveAInfo(array('id' => $live_room_info['live_id']), 'id,video_title,live_course_id');

        $this->assign($liveInfo);

        // 获取跑马灯信息
        $marquee = getMarquee();

        $time = time();

        if($live_room_info['cid']){
            $video_data = M('zy_video_data')->where('id=' . $live_room_info['cid'] . ' and status=1 and is_del=0')->field('video_address,videokey,video_type,type,is_transcoding,transcoding_status')->find();
            // 转码状态
            if ($video_data['transcoding_status'] == 2) {
                $this->error("该直播课时还没有回放。。");
            }

            $video_address = $video_data['video_address'];
            if ($video_data['video_type'] == 1) {
                // 兼容旧的上传文件
                $qiniuauth = new QiniuAuth(getAppConfig('qiniu_AccessKey', 'qiniuyun'), getAppConfig('qiniu_SecretKey', 'qiniuyun'));
                // 自动检测是否为HTTPS访问
                $host = IS_HTTPS ? 'https://' : "http://";
                // 获取配置的访问域名
                $domain = getAppConfig('qiniu_Domain', 'qiniuyun');
                if ($video_data['type'] == 1) {
                    if ($video_data['is_transcoding']) {
                        $t   = 86400 * 3;
                        $url = $host . $domain . '/' . $video_data['videokey'] . '?pm3u8/0/expires/' . $t;
                    } else {
                        // 未转码
                        $url = $host . $domain . '/' . $video_data['videokey'];
                    }
                } elseif (in_array($video_data['type'], [2, 4])) {
                    $url = $host . $domain . '/' . $video_data['videokey'];
                }
                $video_address = $qiniuauth->privateDownloadUrl($url, 3600);
            } elseif ($video_data['video_type'] == 2) {
                // 上传至阿里云 OSS
                $aliyunoss = model('Xdata')->get('classroom_AdminConfig:aliyunoss');
                // 授权信息
                $accessKeyId     = $aliyunoss['accessKey_id'];
                $accessKeySecret = $aliyunoss['accessKey_secret'];
                // 访问节点
                $endpoint = $aliyunoss['endpoint'];
                // 存储空间名称
                $bucket = $aliyunoss['bucket'];
                // 文件名称
                $object  = $video_data['videokey'];
                $options = [];
                if ($video_data['type'] == 1 && $video_data['is_transcoding']) {
                    $options = ['x-oss-process' => 'hls/sign'];
                }
                try {
                    $ossClient     = new OssClient($accessKeyId, $accessKeySecret, $endpoint);
                    $video_address = $ossClient->signUrl($bucket, $object, 3600 * 10, 'GET', $options);
                } catch (OssException $e) {
                    $video_address = '';
                }
            } elseif ($video_data['video_type'] == 4) {
                // 如果上传到CC服务器4CC
                $this->assign("ccvideo_config", model('Xdata')->get('classroom_AdminConfig:ccyun'));
                $this->assign('videokey', $video_data['videokey']);
                $this->assign('video_upload_room', $video_data['video_type']);
                $video_address = $video_address ?: $video_data['videokey'];
            } elseif ($video_data['video_type'] == 6) {
                // 华为云储存
                $huaweiobs_config = model('Xdata')->get('classroom_AdminConfig:huaweiobs');
                try {
                    $client = new ObsClient([
                        'key'      => $huaweiobs_config['access_key'],
                        'secret'   => $huaweiobs_config['secret_key'],
                        'endpoint' => $huaweiobs_config['endpoint'],
                    ]);
                    $resp = $client->createSignedUrl([
                        'Method'  => 'GET', // 请求方式
                        'Bucket'  => $huaweiobs_config['bucket'], // 桶名称
                        'Key'     => $video_data['videokey'], // key
                        'Expires' => 3600 * 10,
                    ]);
                    $video_address = $resp['SignedUrl'];
                } catch (ObsException $obsException) {
                    $video_address = '';
                }
            } else {
                // 本地
                if ($video_data['type'] != 5) {
                    //视频链接不处理
                    $secret   = $_SERVER['HTTP_HOST']; // 密钥
                    $url_info = parse_url($video_address);
                    $path     = $url_info['path']; // 下载文件
                    if ($path) {
                        if ($video_data['type'] != 3) {
                            // 下载到期时间,time是当前时间,300表示300秒,也就是说从现在到300秒之内文件不过期
                            $expire = time() + 3600;
                            // 用文件路径、密钥、过期时间生成加密串
                            $md5 = base64_encode(md5($secret . $path . $expire, true));
                            $md5 = strtr($md5, '+/', '-_');
                            $md5 = str_replace('=', '', $md5);

                            $video_address = $video_address . '?m=' . $md5 . '&e=' . $expire;

                            // 替换访问域名
                            $video_address = preg_replace('/\w+:\/\/[^\/:]+(:\d+)?/', SITE_URL, $video_address);
                            if (!\Model\ValidateModel::is('url', $video_address)) {
                                $video_address = SITE_URL . $video_address;
                            }
                        }

                    }
                }
            }
            // 检测是否为https
            $video_address = IS_HTTPS ? str_replace('http://', 'https://', $video_address) : $video_address;
            if (substr(strrchr($video_data['videokey'], '.'), 1) == 'm3u8') {
                $this->assign('is_hls', 1);
            }
            //处理视频链接是切片视频
            if ($video_data['type'] == 5) {
                if (substr(strrchr($video_data['video_address'], '.'), 1) == 'm3u8') {
                    $this->assign('is_hls', 1);
                }
            }

            $this->assign("video_address", $video_address);
            $this->assign("video_data", $video_data);
            $this->assign("video_type", $video_data['type']);
            $this->assign("upload_room", $video_data['video_type']);
        }else{


            if ($live_room_info['type'] == 1) {
                //正则匹配展示互动URL
                $api_url   = $this->zshd_config['api_url'];
                $url_match = "/^(http:\/\/|https:\/\/)?([a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,6}/";
                $match     = preg_match($url_match, $api_url, $matches);
                if ($match == 1) {
                    $zshd_url = $matches[0];
                } else {
                    $this->error("额 服务器查询失败了。。");
                    return false;
                }
                $client = new Client(['base_uri' => $zshd_url]);
                $url    = '/integration/site/training/courseware/list?';

                $query_data['roomId']    = $live_room_info['roomid'];
                $query_data['loginName'] = $this->zshd_config['api_key'];
                $query_data['password']  = md5($this->zshd_config['api_pwd']);
                $query_data['sec']       = 'true';

                $list_live = json_decode($client->get($url, ['query' => $query_data])->getBody()->getContents());

                if ($list_live->code == 0) {
                    if (!$list_live->coursewares[0]->url) {
                        $this->error("该直播课时还没有回放。。");
                        return false;
                    }
                    $playback_url = $list_live->coursewares[0]->url . "?nickname=" . getUsername($this->mid) . "&token={$list_live->coursewares[0]->token}";

                    $playback_url = str_replace("http://", "https://", $playback_url);
                    if (!$live_room_info['playback_url']) {
                        D('Live')->liveRoom->where('id=' . intval($_GET['id']))->save(['playback_url' => $playback_url]);
                    }
                } else {
                    $this->error("额 服务器查询失败了。。");
                }
            } else if ($live_room_info['type'] == 3) {

                $playback_url = $this->gh_config['video_url'] . '/playback/index.html?liveClassroomId=' . $live_room_info['room_id'] . '&customer=' . $this->gh_config['customer'] . '&customerType=taobao&sp=0';
                if (!$live_room_info['playback_url']) {
                    D('Live')->liveRoom->where('id=' . intval($_GET['id']))->save(['playback_url' => $playback_url]);
                }
            } else if ($live_room_info['type'] == 4) {

                $info_url = $this->cc_config['api_url'] . '/live/info?';

                $if_map['roomid'] = urlencode($live_room_info['roomid']);
                $if_map['userid'] = urlencode($this->cc_config['user_id']);

                $time = time();

                $live_hash_str = createLiveHashedQueryString($if_map, $time);
                $info_url      = $info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

                $info_res = getDataByUrl($info_url);

                //处理没有回放的数据
                unset($v);
                foreach($info_res['lives'] as $k=>$v){
                    if($v['recordVideoStatus'] == 0){
                        unset($info_res['lives'][$k]);
                    }
                }
                unset($v);

                if ($info_res['result'] == "OK") {
                    $playback_url = $info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl'] . "&viewername=currency_playback&autoLogin=true&viewertoken={$live_room_info['studentClientToken']}";
                    $playback_url = str_replace("http://", "https://", $playback_url);
                    if (!$info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl']) {
                        $this->error("该直播课时还没有回放。。");
                    }
                    if (!$live_room_info['playback_url']) {
                        D('Live')->liveRoom->where('id=' . intval($_GET['id']))->save(['playback_url' => $playback_url]);
                    }
                } else {
                    $this->error("额 服务器查询失败了。。");
                }
            } else if ($live_room_info['type'] == 5) {
                $user_info = M('user')->where("uid={$this->mid}")->field('uname,email')->find();

                //处理加密url
                $wh_auth_value                             = jiami($this->mid . "," . $live_room_info['roomid'] . "," . $time);
                $auth_list                                 = S('wh_auth_key');
                $wh_auth_key_array                         = $auth_list ?: [];
                $wh_auth_key_array['wh_key_' . $this->mid] = $wh_auth_value;
                S('wh_auth_key', $wh_auth_key_array);

                //验证key
                $client = new Client(['base_uri' => $this->wh_config['api_url']]);
                $url    = '/api/vhallapi/v2/webinar/whole-auth-url?';

                $query_data['exist_3rd_auth'] = 1;
                $query_data['auth_url']       = SITE_URL . '/auth_whlive.html';
                $query_data['failure_url']    = SITE_URL . '/whlive_fail.html';
                $query_data['auth_type']      = 2;
                $query_data['app_key']        = t($this->wh_config['api_key']);
                $query_data['signed_at']      = time();
                $query_data['sign']           = createSignQueryString($query_data);

                $auth_res = json_decode($client->get($url, ['query' => $query_data])->getBody()->getContents());

                if ($auth_res->code == 200) {
                    $user_info['email'] ?: $user_info['email'] = "eduline@eduline.com";

                    //验证key
                    $pack_url = '/api/vhallapi/v2/record/list';

                    $pl_data['webinar_id'] = $live_room_info['roomid'];
                    $pl_data['auth_type']  = $find_data['auth_type']  = 2;
                    $pl_data['app_key']    = $find_data['app_key']    = t($this->wh_config['api_key']);
                    $pl_data['signed_at']  = $find_data['signed_at']  = time();
                    $pl_data['sign']       = createSignQueryString($pl_data);

                    $info_res = json_decode($client->get($pack_url, ['query' => $query_data])->getBody()->getContents());

                    $playback_url = '';
                    if ($info_res->code == 200) {
                        $playback_data = $info_res->data->lists;
                        foreach ($playback_data as $key => $val) {
                            if ($val->is_default == 1) {
                                $playback_url .= $val->url;
                            }
                        }
                        $playback_url = $this->wh_config['api_url'] . "/webinar/inituser/{$live_room_info['roomid']}?k={$wh_auth_value}";

                        $playback_url = str_replace("http://", "https://", $playback_url);
                        if (!$live_room_info['playback_url']) {
                            D('Live', 'live')->liveRoom->where('id=' . intval($_GET['id']))->save(['playback_url' => $playback_url]);
                        }
                    } else if ($info_res->code == 10019) {
                        $this->error("该直播课时还没有回放。。");
                    } else {
                        $this->error("额 服务器查询失败了。。");
                    }
                } else {
                    $this->error('第三方直播验证失败');
                }
            } else if ($live_room_info['type'] == 6) {
                $this->error("暂不支持直播回放");

                $info_url = $this->cc_config['api_url'] . '/live/info?';

                $if_map['roomid'] = urlencode($live_room_info['roomid']);
                $if_map['userid'] = urlencode($this->cc_config['user_id']);

                $time = time();

                $live_hash_str = createLiveHashedQueryString($if_map, $time);
                $info_url      = $info_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

                $info_res = getDataByUrl($info_url);

                if ($info_res['result'] == "OK") {
                    $playback_url = $info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl'] . "&viewername=currency_playback&autoLogin=true&viewertoken={$live_room_info['studentClientToken']}";
                    if (!$info_res['lives'][max(array_keys($info_res['lives']))]['replayUrl']) {
                        $this->error("该直播课时还没有回放。。");
                    }
                    if (!$live_room_info['playback_url']) {
                        D('Live')->liveRoom->where('id=' . intval($_GET['id']))->save(['playback_url' => $playback_url]);
                    }
                } else {
                    $this->error("额 服务器查询失败了。。");
                }
            } else if ($live_room_info['type'] == 7) {
                $user_url = $this->eeo_xbkConfig['api_url'] . "getClassVideo";

                $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
                $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . time());
                $query_public_data['timeStamp'] = time();
                $live_playback_data['courseId'] = $liveInfo['live_course_id'];
                $live_playback_data['classId']  = $live_room_info['roomid'];

                $live_user_res = getDataByPostUrl($user_url, array_merge($query_public_data, $live_playback_data));

                if ($live_user_res->error_info->errno == 1) {
                    $playback_url = $live_user_res->data->VodInfo->FileList[0]->Playset[0]->Url;
                } else {
                    $this->error("暂时没有回放");
                }
                $this->assign('marquee', $marquee);
                $this->assign('live_type', 7);
                $this->assign('playback_url', $playback_url);
                $this->display('playback_watch');
                exit;
            } else if ($live_room_info['type'] == 8) {
                $client = new Client(['base_uri' => $this->tk_config['api_url']]);
                $url    = '/WebAPI/getrecordlist?';

                $playback_map['key']    = $this->tk_config['api_key'];
                $playback_map['serial'] = $live_room_info['roomid'];

                $playback_res = json_decode($client->get($url, ['query' => $playback_map])->getBody()->getContents());
                header("Location: " . $playback_res->recordlist[0]->playpath); //直播方暂不支持https 直接跳转
            } else if ($live_room_info['type'] == 9) {
                // 查找是否已经保存了回放地址
                if ($live_room_info['playback_url']) {
                    $playback_url = $live_room_info['playback_url'];
                } else {
                    // 当没有地址时,获取回放地址,并保存
                    $client      = new Client(['base_uri' => $this->zshdWebcast_config['api_url']]);
                    $post_params = [
                        'webcastId' => $live_room_info['roomid'],
                        'sec'       => 'true',
                        'loginName' => $this->zshdWebcast_config['api_key'],
                        'password'  => md5($this->zshdWebcast_config['api_pwd']),
                    ];
                    $result = $client->post('record/info', ['form_params' => $post_params]);
                    $result = $result->getBody()->getContents();
                    $live   = @json_decode($result, true);
                    if ($live['code'] != 0 || !$live['recordList']) {
                        $playback_url = '';
                    } else {
                        $playback_url = $live['recordList'][0]['url'] . '?nickName=[username]&token=' . $live['recordList'][0]['password'];
                        D('Live')->liveRoom->where('id=' . $id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);
                    }
                }

                if (!$playback_url) {
                    $this->error("该直播课时还没有回放。。");
                }
                $playback_url = str_replace('[username]', getUsername($this->mid), $playback_url);

            } else if ($live_room_info['type'] == 10 || $live_room_info['type'] == 11) {
                // 查找是否已经保存了回放地址
                if ($live_room_info['playback_url']) {
                    $playback_url = $live_room_info['playback_url'];
                } else {
                    // 当没有地址时,获取回放地址,并保存
                    $url = $this->bjy_config['api_url'] . '/openapi/playback/getPlayerToken?';
                    $client      = new Client();
                    $post_params = [
                        'partner_id' => $this->bjy_config['partner_id'],
                        'room_id'    => $live_room_info['roomid'],
                        'expires_in' => 0,
                        'timestamp'  => time(),
                    ];
                    //sign签名处理
                    $live_hash_str = createBjyLiveHashedQueryString($post_params);
                    $post_params['sign'] = $live_hash_str['hash'];

                    $result = $client->post($url, ['form_params' => $post_params]);
                    $result = $result->getBody()->getContents();
                    $live   = @json_decode($result, true);

                    if ($live['code'] != 0) {
                        $playback_url = '';
                    } else {
                        $playback_url = $this->bjy_config['api_url'] . '/web/playback/index?' . 'classid='. $live_room_info['roomid'] .'&token='. $live['data']['token'];
                        $playback_url = str_replace("http://", "https://", $playback_url);
                        D('Live')->liveRoom->where('id=' . $id)->save(['is_playback' => 1, 'playback_url' => $playback_url]);
                    }
                }

                if (!$playback_url) {
                    $this->error("该直播课时还没有回放。。");
                }
            }

        }

        if (!$_GET['ac']) {
            redirect($playback_url);
        } else {
            $this->assign('playback_url', $playback_url);
            $this->assign('marquee', $marquee);
            $this->display('playback_watch');
        }
    }

}
