<?php
namespace App\course\Lib\Action;

use App\course\Lib\Action\CommonAction;
use EasyWeChat\Foundation\Application;
use Library\BaiduDoc\services\DocService;
use nelexa\PhpZip;
use Obs\Common\ObsException;
use Obs\ObsClient;
use OSS\Core\OssException;
use OSS\OssClient;
use Qiniu\Auth as QiniuAuth;

/**
 * 班级课
 */
class ClassesAction extends CommonAction
{
    protected $video           = null; // 课程模型对象
    protected $category        = null; // 分类数据模型
    protected $cc_video_config = array(); //定义cc配置
    protected $course_qrcode   = array(); //定义课时二维码配置
    protected $school_lInfo    = []; //机构简要信息
    protected $teacher_info    = []; //讲师简要信息

    /**
     * 初始化
     */
    public function _initialize()
    {
        $this->video           = D('ZyVideo', 'course');
        $this->category        = model('VideoCategory');
        $this->cc_video_config = model('Xdata')->get('classroom_AdminConfig:ccyun');
        $this->course_qrcode   = model('Xdata')->get('Admin_Config:courseQRCode');
    }

    /**
     * 课程详情页面
     * @return void
     */
    public function view()
    {
        $id       = intval($_GET['id']);
        $videores = M('zy_video')->where('id =' . $id)->field('video_title,video_binfo,listingtime,uctime,is_activity')->find();

        // 设置seo详情
        $this->seo    = model('Seo')->installSeo(['_title' => $videores['video_title'], '_keywords' => $videores['video_binfo']], $this->seo);
        // 分销的机构
        $mount_mhm_id = isset($_GET['mount_mhm_id']) ? jiemi($_GET['mount_mhm_id']) : 0;
        // 分享链接
        $share_url    = D('ZyService', 'classroom')->addCourseOfShare($id, 6, $this->mid, $mount_mhm_id);
        // 砍价信息
        $_GET['bargain'] && session('url_after_reg', U('course/Index/view', ['bargain'=>$_GET['bargain']]));
        // 获取分享信息
        $code         = t($_GET['code']);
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

        $map['id']          = $id;
        $map['is_activity'] = ['in', '1,5,6,7'];
        $map['is_del']      = 0;
        $map['type']        = 6;
        $map['uctime']      = array('gt', time());
        $map['listingtime'] = array('lt', time());

        $is_buy = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $id);

        if ($_GET['is_look'] == 1 && (is_admin($this->mid) || is_school($this->mid)) || $is_buy) {
            unset($map['is_activity'], $map['uctime'], $map['listingtime']);
            $this->assign('is_look', $_GET['is_look']);
        } else {
            if ($videores['uctime'] < time()) {
                $this->error('该课程已下架');
            }
            if ($videores['listingtime'] > time()) {
                $this->error('该课程未上架');
            }
        }

        $data                                 = D('ZyVideo', 'course')->where($map)->find();
        !$this->is_pc && $data['video_intro'] = loadingImgOfLazyLoad($data['video_intro']);

        if (!$data) {
            $this->error('该课程不存在');
        }

        if ($videores['is_activity'] == 0) {
            $this->error('该课程待审核');
        }

        D('ZyGuessYouLike', 'classroom')->opTypeGYL(0, reset(array_filter(explode(',', $data['fullcategorypath']))), $this->mid);

        if ($data['is_tlimit'] == 1 && $data['starttime'] < time() && $data['endtime'] > time()) {
            $data['is_tlimit'] = 1;
        } else {
            $data['is_tlimit'] = 0;
        }
        //总课时
        $smap                = array();
        $smap['vid']         = $data['id'];
        $smap['pid']         = array('neq', 0);
        $smap['is_activity'] = 1;
        $smap['_string'] = 'vid='.$id.' AND pid != 0 AND pid NOT in (select zy_video_section_id from '.C('DB_PREFIX').'zy_video_section where pid=0 and vid='.$id.')';
        $count               = M('zy_video_section')->where($smap)->count();
        $data['sectionNum']  = $count;
        //课程有效期+1
        $data['valid'] = intval(round(($data['uctime'] - $data['ctime']) / 86400));
        //添加围观人数
        D('ZyVideo', 'course')->where($map)->setInc('view_nums');
        //D('ZyVideo', 'course')->where($map)->setInc('view_nums_mark');
        // 处理数据
        $data['video_score'] = floor($data['video_score'] / 20); // 四舍五入
        $data['video_score'] = number_format($data['video_score'], 1); // 保留小数点后一位数字
        $data['reviewCount'] = D('ZyReview', 'classroom')->getReviewCount(1, intval($data['id']));
        $data['reviewRate']  = D('ZyReview', 'classroom')->getCommentRate(1, intval($data['id']));
        $data_cate           = array_filter(explode(',', $data['fullcategorypath']));
        foreach ($data_cate as $cate_k => $cate) {
            $data['video_category_name'][$cate_k]['name'] = getCategoryName($cate);
            $pid                                          = M('zy_currency_category')->where('zy_currency_category_id = ' . $cate)->getField('pid');
            $data['video_category_name'][$cate_k]['key']  = $cate;
            if ($pid) {
                $data['video_category_name'][$cate_k]['key'] = $pid . ',' . $cate;
                $pid2                                        = M('zy_currency_category')->where('zy_currency_category_id = ' . $pid)->getField('pid');
                if ($pid2) {
                    $data['video_category_name'][$cate_k]['key'] = $pid2 . ',' . $pid . ',' . $cate;
                }
            }
        }

        $data['iscollect']     = D('ZyCollection', 'classroom')->isCollect($data['id'], 'zy_video', intval($this->mid));
        $data['mz_price']      = getPrice($data, $this->mid, true, true, 6);
        $data['isSufficient']  = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $data['mz_price']['price']);
        $data['isGetResource'] = isGetResource(1, $data['id'], array(
            'video',
            'upload',
            'note',
            'question',
        ));
        $teacher = M("zy_teacher")->where("id=" . $data["teacher_id"])->find();
        if ($teacher) {
            $data['user'] = $teacher;
        }
        // 课程标签
        $data['video_str_tag'] = array_chunk(explode(',', $data['str_tag']), 3, false);

        $data['balance'] = D('ZyLearnc', 'classroom')->getUser($this->mid);
        // 是否已购买
        $data['is_buy'] = $is_buy;
        if ($this->open_school && $data['mhm_id']) {
            //机构信息
            $mhmData = D('School', 'school')->getSchoolInfoById($data['mhm_id']);
        }
        //资源收藏人
        $source = D('ZyCollection', 'classroom')->field('uid')->where(array('source_id' => $id, 'source_table_name' => 'zy_video'))->order('ctime desc')->limit(8)->select();
        if ($source) {
            foreach ($source as $item => $value) {
                $userInfo                            = model('User')->getUserInfo($value['uid']);
                $source[$item]['user']['uname']      = $userInfo['uname'];
                $source[$item]['user']['avatar_big'] = $userInfo['avatar_big'];
                unset($userInfo);
            }
        }

        //特殊用户不需要顺序学习限制（管理员，机构管理员，讲师）
        if ($this->open_school) {
            $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $data['uid']) || ($teacher['uid'] == is_teacher($this->mid)) || ($data['mhm_id'] == is_school($this->mid)));
        } else {
            $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $data['uid']) || ($teacher['uid'] == is_teacher($this->mid)));
        }
        if ($data['is_order'] == 1 && $is_true == true) {
            $data['is_order'] = 0;
        }

        //获取章节
        $video_section_data = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $id, -1, $data['is_order'], jiemi($_GET['mount_mhm_id']) ?: 0,'zy_classes');
        // start 设置第一课时
        $s_id = $this->getSectionId($video_section_data);
        $tid = M('zy_teacher')->where('uid =' . $this->mid)->getField('id');

        if ($tid != null && $tid == $data['teacher_id']) {
            $mybuy = 1;
        }

        if (is_school($this->mid) == $data['mhm_id'] && $data['mhm_id']) {
            $mybuy = 1;
        }

        if ($data['mhm_id'] && ($this->mid == $data['mhm_id'])) {
            $mybuy = 1;
        }

        $url = U('course/Classes/view', array('id' => $id));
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
        foreach ($video_section_data as $ka => &$va) {
            // 检测科目是否已经购买
            if ($data['is_buy'] == false && $data['mz_price']['price'] != 0 && $va['is_buy'] == false) {
                $va['is_buy'] = 0;
            }else{
                $va['is_buy'] = 1;
            }
            if ($va['child']) {
                foreach ($va['child'] as $kb => &$vb) {
                    if ($vb['child']) {
                        foreach ($vb['child'] as $kc => &$vc) {
                            if ($data['is_buy'] == false && $data['mz_price']['price'] != 0 && $vc['is_buy'] == false) {
                                $vc['qrcode_url'] = qrcode_src_new(
                                    U('course/Classes/view', ['id' => $id]),
                                    "view" . $id . '_' . $vc['id']
                                );
                            } else {
                                if ($vc['content_type'] == 1) {
                                    if ($_GET['is_look']) {
                                        $vc['qrcode_url'] = qrcode_src_new(
                                            U('course/Classes/watch', array('id' => $vc['vid'], 's_id' => $vc['id'], 'is_look' => 1)),
                                            "is_look" . $id . '_' . $vc['id']
                                        );
                                    } else {
                                        $vc['qrcode_url'] = qrcode_src_new(
                                            U('course/Classes/watch', array('id' => $vc['vid'], 's_id' => $vc['id'])),
                                            "not_look" . $id . '_' . $vc['id']
                                        );
                                    }
                                } else {
                                    $vc['qrcode_url'] = qrcode_src_new(
                                        U('course/Classes/view', ['id' => $id]),
                                        "view" . $id . '_' . $vc['id']
                                    );
                                }
                            }
                        }
                    }
                }
            }
        }

        //计算营销数据
        $this->marketConf['order_switch'] && $data['video_order_count'] = $data['video_order_count_mark'] + $data['video_order_count'];
        $this->marketConf['view_switch'] && $data['view_nums'] = $data['view_nums_mark'] + $data['view_nums'];
        $data['view_nums_mark']         = $data['view_nums_mark'] + $data['view_nums'];
        unset($val);
        $this->assign('video_section_data', $video_section_data);
        $this->assign('url', $url);
        $this->assign('uid', $this->mid);
        $this->assign('mybuy', $mybuy);
        $this->assign('vid', $id);
        $this->assign('mhmData', $mhmData);
        $this->assign('data', $data);
        $this->assign('s_id', $s_id);
        $this->assign('source', $source);
        $this->assign('follow', $follow);
        $this->assign('switch', model('Xdata')->get('admin_Config:commentSwitch')['course_switch']);
        $this->assign('share', 1);
        $this->assign('share_url', $share_url);
        $this->assign('pay_url', jiami("{$id},zy_classes,0,0," . $mount_mhm_id)); // 课程ID,课程类型,卡券ID,课时ID,挂载机构ID
        $this->assign('video_count', $video_count);
        $this->assign("course_qrcode", $this->course_qrcode['is_open']);
        // 查询活动
        // 分享的拼团
        $share_asb_id = jiemi($_GET['asb']) ?: 0;
        $event        = D('ZyCourseEvents', 'classroom')->getEventInfo(['course_type' => 1, 'course_id' => $id], null, true, true, ['asb'=>$share_asb_id]);
        if ($event) {
            $this->assign('course_event', $event);
            $asb = ['one' => jiami('asb_one'), 'ep' => jiami('asb_ep')];
            $this->assign('jmasb', $asb);
        }

        //获取课程资料
        if($data['videofile_ids']){
            $videofile_ids = explode(',',$data['videofile_ids']);
            if(!empty($videofile_ids[0])){
                $fileDate = [];
                foreach ($videofile_ids as $key => $val) {
                    $fileDate[$key]['id'] = $val;
                    $fileDate[$key]['name'] = model('Attach')->getAttachById($val)['name'];
                }
            }
            $this->assign('fileDate', $fileDate);
        }

        $free_btn = ($mybuy || $data['is_buy'] || $data['is_charge']);
        // 没有进行中的活动时,查询符合条件的优惠券
        if (!$event && !$free_btn) {
            $receiveCoupon = D('Coupon', 'classroom')->getReceiveList($id, $data['type'], $this->mid, $data['t_price'],$data['mhm_id']);
            $this->assign('receiveCoupon', $receiveCoupon);
        }
        $this->display();
    }

        /**
     * 获取可以播放的第一个课时
     */
    public function getSectionId($data){
        foreach ($data as $val) {
            if($val['child']){
                $child = $this->getSectionId($val['child']);
                if($child != 0){
                    return $child;
                }
            }
            if($val['is_activity'] == 1){
                return $val['id'];
            }
        }
        return 0;
    }
    /**
     * 课程播放页面
     */
    public function watch()
    {
        if ($this->is_wap && !strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
            if (preg_match('/QQBrowser/i', $_SERVER['HTTP_USER_AGENT']) || preg_match('/UCBrowser/i', $_SERVER['HTTP_USER_AGENT'])) {
                $this->assign('waitSecond', 10);
                $this->error('不支持该浏览器播放，请更换浏览器');
                exit;
            }
        }

        intval($_GET['wx']) && $this->mid = intval($_GET['wx']);
        $aid                              = intval($_GET['id']);
        $sid                              = intval($_GET['s_id']);
        $data                             = M("ZyVideo")->where(array('id' => array('eq', $aid)))->find();

        if (!$data) {
            $this->error('该课程不存在');
        }

        if (!isset($sid) || ($sid == 0)) {
            $this->error('该课程还没有创建课时');
        }
        //判断课程和课时是否对应
        $vid = M('zy_video_section')->where(array('zy_video_section_id' => $sid))->getField('vid');
        if ($vid != $aid) {
            $this->error('课程与课时不对应');
        }

        if ($data['is_order'] == 1 && !D('VideoSection', 'course')->setTable('zy_video_section')->isOrderUnlocked($this->mid, $sid)) {
            $this->error('请先按顺序学完上一课');
        }

        $data['mz_price'] = getClassesPrice($vid, $this->mid);

        $data['isBuyVideo']  = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $data['id']) ? 1 : 0;
        $data['reviewCount'] = D('ZyReview', 'classroom')->getReviewCount(1, intval($data['id']));
        //会员等级是否比当前课程所需会员等级高

        $is_colle = D('ZyCollection', 'classroom')->where(array('uid' => $this->mid, 'source_id' => $data['id'], 'source_table_name' => 'zy_video'))->find();
        if ($is_colle) {
            $data['is_colle'] = 1;
        } else {
            $data['is_colle'] = 0;
        }

        //判断是否是免费
        /*$is_free=0;
        if($data['is_tlimit']==1 && $data['starttime'] < time() && $data['endtime'] > time() && $data['limit_discount'] == 0.00){
        $is_free=1;
        }*/

        // 是否已购买
        $is_buy = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $aid);

        // 查找出对应的课时
        $s_id = D('VideoSection', 'course')->setTable('zy_video_section')->getFirstCanPlaySectionId($aid,t($_GET['s_id']));
        $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($s_id, 'cid,zy_video_section_id,title,qid,pid,is_free,course_hour_price,popup_problem_time');
        if ($course_hour_info && !is_admin($this->mid)) {
            if ($course_hour_info['course_hour_price'] != 0 && $course_hour_info['is_free'] != 1) {
                $is_buy_hour = D('ZyOrderCourse', 'course')->isBuyClassesHour($this->mid, $aid, $s_id);
            }
        }

        $is_free = 0;
        if ($data['is_charge'] || floatval($data['mz_price']['price']) <= 0 || $is_buy || $is_buy_hour || is_admin($this->mid)) {
            $is_free = 1;
        }

        //特殊用户不需要顺序学习限制（管理员，机构管理员，讲师）
        $tuid = M('zy_teacher')->where('id =' . $data['teacher_id'])->getField('uid');
        if ($this->open_school) {
            $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $data['uid']) || ($tuid == is_teacher($this->mid)) || ($data['mhm_id'] == is_school($this->mid)));
        } else {
            $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $data['uid']) || ($tuid == is_teacher($this->mid)));
        }
        if ($data['is_order'] == 1 && $is_true == true) {
            $data['is_order'] = 0;
        }

        // //查询对应的科目
        // if($course_hour_info['pid'] > 0){
        //     $pid_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_info['pid'], 'pid,zy_video_section_id');
        //     if($pid_info['pid'] == 0){
        //         $pid = $course_hour_info['pid'];
        //     }else{
        //         $pid = $pid_info['pid'];
        //     }
        // }
        $penultimateSectionId = D('VideoSection', 'course')->setTable('zy_video_section')->getPenultimateSectionId($aid,$s_id);
        $pid =  D('VideoSection', 'course')->findVideoSectionInfo($penultimateSectionId, 'pid,zy_video_section_id');
        //目录
        $menu = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList($pid['pid'], $aid, -1, $data['is_order'], jiemi($_GET['mount_mhm_id']) ?: 0,'zy_classes');
        $first_section = $this->getSectionId($menu);
        if ($menu[$penultimateSectionId]['is_buy']) {
            $is_free = 1;
        }

        //获取当前播放的课时
        if (!$_GET['is_look']) {
            $sectionMap['is_activity'] = 1;
        }
        if ($s_id) {
            $sectionMap['zy_video_section_id'] = $s_id;
            $sid                               = M('zy_video_section')->where($sectionMap)->find();
        } else {
            $pid               = M('zy_video_section')->where('vid=' . $aid . ' and pid=0')->order('sort asc')->getField('zy_video_section_id');
            $sectionMap['pid'] = $pid;
            $sid               = M('zy_video_section')->where($sectionMap)->order('sort asc')->find();
        }

        // 学习记录
        $map                  = array('uid' => $this->mid, 'vid' => $data['id'], 'sid' => $s_id, 'is_del' => 0);
        $learn_record         = M('learn_record')->where($map)->find();
        $learn_record['time'] = $learn_record['time'] ?: 0;
        $learn_record_time    = $learn_record['time'] == $learn_record['totaltime'] ? 0 : $learn_record['time'];
        // 人脸识别状态
        if ($this->face_status === 1) {
            $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $data['uid']) || ($this->mid == is_teacher($data['teacher_id'])) || ($this->mid == is_school($data['mhm_id'])));
            // 如果是PC
            //if ($this->is_pc && (!$is_true && $is_free == 0 && $sid['is_free'] == 0)) {
            if ($this->is_pc && (!$is_true && $sid['is_free'] == 0)) {
                // 检测是否开启了人脸功能
                $facescene = model('Xdata')->get('admin_Config:facescene');
                if ($facescene && isset($facescene['scene']) && in_array('video', $facescene['scene']) && !session('face_video_verify')) {
                    $redirect_params = $_GET;
                    unset($redirect_params['app'], $redirect_params['mod'], $redirect_params['act']);
                    redirect(U('basic/Passport/faceVerify', ['verified_module' => 'video', 'redirect_url' => urlencode(U('course/Classes/watch', $redirect_params))]));
                }
            }
        }

        $video_data = M('zy_video_data')->where('id=' . $sid['cid'] . ' and status=1 and is_del=0')->field('video_address,videokey,video_type,type,is_transcoding,transcoding_status')->find();
        // 转码状态
        if ($video_data['transcoding_status'] == 2) {
            $msg = $video_data['type'] == 1 ? '课程正在转码/切片中,请稍后...' : '课程正在处理中,请稍后...';
            $this->error($msg);
            exit;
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
            $this->assign("ccvideo_config", $this->cc_video_config);
            $this->assign('videokey', $video_data['videokey']);
            $this->assign('video_upload_room', $video_data['video_type']);
            $video_address = $video_address ?: $video_data['videokey'];
        } elseif ($video_data['video_type'] == 5) {
            // 是否为文档
            if ($video_data['type'] == 4) {
                // 获取阅读口令
                $doc   = new DocService();
                $token = $doc->read($video_data['videokey']);
                $this->assign('doc_token', $token);
                $this->assign('baidudoc', 1);
                $video_address = $video_data['videokey'];
            }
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
        } elseif ($video_data['video_type'] == 7) {
            // 保利威储存
            $baoliwei_config = model('Xdata')->get('classroom_AdminConfig:baoliweivdo');
            // $video_id = $_GET['id'];
            // $map = ["status"=>1, "id"=>$video_id, "is_del"=>0];
            //保利威平台视频id
            $vvid = $video_data['videokey'];
            $video_address = $video_data['videokey'];
            //视频加密token
            $token = $this->setToken($baoliwei_config['userid'],$baoliwei_config['secretkey'],$vvid);

            $this->assign("vvid", $vvid);
            $this->assign("token", $token);
            $this->assign('video_upload_room', $video_data['video_type']);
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

        $test_time = (int) getAppConfig("video_free_time");
        //判断是否免费
        if ($is_free == 0 && ($video_data['video_type'] == 4 || $test_time == 0 || $video_data['type'] != 1) && $sid['is_free'] == 0 && $is_free == 0) {
            $reurl = $_SERVER['HTTP_REFERER'] ?: U('course/Classes/view', array('id' => $aid));
            $this->assign('jumpUrl', $reurl);
            $this->error('请先购买课程');
        }
        // 检测是否为https
        $video_address = IS_HTTPS ? str_replace('http://', 'https://', $video_address) : $video_address;
        if (substr(strrchr($video_data['videokey'], '.'), 1) == 'm3u8') {
            $this->assign('is_hls', 1);
        } elseif (substr(strrchr($video_data['videokey'], '.'), 1) == 'pdf') {
            $video_address = urlencode($video_address);
        }
        //处理视频链接是切片视频
        if ($video_data['type'] == 5) {
            if (substr(strrchr($video_data['video_address'], '.'), 1) == 'm3u8') {
                $this->assign('is_hls', 1);
            }
        }

        //跑马灯著作权、版权信息显示
        $marquee = getMarquee();

        if ($is_free == 1 || $sid['is_free'] == 1) {
            $login_config = model('Xdata')->get('admin_Config:sysConfig')['free_course_opt'];

            if ($login_config && !$this->mid) {
                $this->assign('jumpUrl', U('basic/Passport/login'));
                $this->error("请先登录");
            }
            $this->assign('login_config', $login_config);
        }

        //课时信息&课时弹题信息
        $course_hour_video_info  = M('zy_video_data')->where(['id' => $course_hour_info['cid']])->field('duration')->find();
        $course_hour_info['qid'] = trim($course_hour_info['qid'], ',');

        $qid = array_unique(array_filter(explode(',', $course_hour_info['qid'])));
        foreach ($qid as $qk => $q) {
            $is_exist = M('exams_question')->where(['exams_question_id' => $q, 'is_del' => 0])->find();
            if (!$is_exist) {
                unset($qid[$qk]);
            }
        }

        if (!empty($qid) && $video_data['type'] == 1) {
            $duration           = explode(':', $course_hour_video_info['duration']); //视频时长
            $popup_problem_time = explode(':', $course_hour_info['popup_problem_time']); //后台设置的时长
            $duration           = rand(1, $duration[0] * 3600 + $duration[1] * 60 + $duration[2]); //从视频时间内取个随机数作为弹题时间

            $popup_problem_time = $popup_problem_time[0] * 3600 + $popup_problem_time[1] * 60 + $popup_problem_time[2]; //后台设置的弹题时间

            $popup_problem_time = $popup_problem_time ?: $duration; //视频弹题时间，后台未设置采用随机时间

            $course_hour_info['qid'] = current($qid);
        }

        //控制二维码
        foreach ($menu as &$val) {
            foreach ($val['child'] as &$v) {
                
                if ($data['is_buy'] == false && $data['mz_price']['price'] != 0 && $v['is_buy'] == false) {
                    $v['qrcode_url'] = qrcode_src_new(
                        U('course/Classes/view', ['id' => $id]),
                        "view" . $id . '_' . $v['id']
                    );
                } else {
                    if ($v['content_type'] == 1) {
                        if ($_GET['is_look']) {
                            $v['qrcode_url'] = qrcode_src_new(
                                U('course/Classes/watch', array('id' => $v['vid'], 's_id' => $v['id'], 'is_look' => 1)),
                                "is_look" . $id . '_' . $v['id']
                            );
                        } else {
                            $v['qrcode_url'] = qrcode_src_new(
                                U('course/Classes/watch', array('id' => $v['vid'], 's_id' => $v['id'])),
                                "not_look" . $id . '_' . $v['id']
                            );
                        }
                    } else {
                        $v['qrcode_url'] = qrcode_src_new(
                            U('course/Classes/view', ['id' => $id]),
                            "view" . $id . '_' . $v['id']
                        );
                    }
                }
            }
            unset($v);
        }
        unset($val);

        $this->assign('popup_problem_time', $popup_problem_time ?: 0);
        $this->assign('marquee', $marquee);
        $this->assign('is_drag', model('Xdata')->get('classroom_AdminConfig:basic')['is_drag']);
        $this->assign('mhmData', $mhmData);
        $this->assign('source', $source);
        $this->assign("free", $sid['is_free']);
        $this->assign("video_address", $video_address);
        $this->assign("videoid", $videoid);
        $this->assign("video_type", $video_data['type']);
        $this->assign("upload_room", $video_data['video_type']);
        $this->assign("menu", $menu);
        $this->assign("test_time", $test_time);
        $this->assign('is_free', $is_free);
        $this->assign('vid', $data['id']);
        $this->assign('video_id', $data['video_id']);
        $this->assign('view_url', U('course/Classes/view', ['id'=>$data['video_id']]));
        $this->assign('video_title', $data['video_title']);
        $this->assign('video_order_count', $data['video_order_count']);
        $this->assign('price', $data['mz_price']['price']);
        $this->assign('is_colle', $data['is_colle']);
        $this->assign('isBuyVideo', $is_buy);
        $this->assign('utime', $data['utime']);
        $this->assign('listingtime', $data['listingtime']);
        $this->assign('cover', $data['cover']);
        $this->assign("score", $data['video_score'] / 20);
        $this->assign('data', $data);
        $this->assign('aid', $aid);
        $this->assign('sid', $sid['zy_video_section_id']);
        $this->assign('type', 6);
        $this->assign('isphone', isMobile() ? 1 : 0);
        $this->assign('mzbugvideoid', session('mzbugvideoid'));
        $this->assign('mid', $this->mid);
        $this->assign('learn_record', $learn_record_time);
        $this->assign('follow', $follow);
        $this->assign('video_count', $video_count);
        $this->assign('switch', model('Xdata')->get('admin_Config:commentSwitch')['course_switch']);
        $this->assign("course_qrcode", $this->course_qrcode['is_open']);
        $this->assign('first_section_id',$first_section);

        if (intval($_GET['wx'])) {
            // dump($menu);
            $this->display('watch_wx');
        } else {
            $this->display();
        }
    }

    /*保利威 --生成视频加密token
     * $userId   polyv 提供的服务器间的通讯验证
     * $secretkey  polyv 提供的接口调用签名访问的key
     * $videoId    视频对应vid
     */
    function setToken($userId, $secretkey,$videoId){
        $ts = time() * 1000;      // 时间戳
        $viewerIp = get_client_ip();  // 用户 ip
        $viewerId = 'eduline';      // 自定义用户 id
        $viewerName = 'eduline';  // 用户昵称, 若值为中文需要urlencode('张三')
        $extraParams = 'eduline';  // 自定义参数
        /* 将参数 $userId、$secretkey、$videoId、$ts、$viewerIp、$viewerIp、$viewerId、$viewerName、$extraParams
            按照ASCKII升序 key + value + key + value ... +value 拼接
        */
        $concated =  'extraParams'.$extraParams.'ts'.$ts.'userId'.$userId.'videoId'.$videoId.'viewerId'.$viewerId.'viewerIp'.$viewerIp.'viewerName'.$viewerName;
        // 再首尾加上 secretkey
        $plain = $secretkey.$concated.$secretkey;
        // 取大写MD5
        $sign = strtoupper(md5($plain));
        // 然后将下列参数用post请求  https://hls.videocc.net/service/v1/token 获取 token
        $url = 'https://hls.videocc.net/service/v1/token';
        $data = array('userId' => $userId, 'videoId' => $videoId, 'ts' => $ts, 'viewerIp' => $viewerIp, 'viewerName' => $viewerName, 'extraParams' => $extraParams, 'viewerId' => $viewerId, 'sign' => $sign);

        $options = array(
            'http' => array(
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data)
            )
        );
        $context  = stream_context_create($options);
        $result = file_get_contents($url, false, $context);
        // 获取返回结果的 token, 再传入 playsafe 中播放加密视频
        return $token = json_decode($result)->data->token;
    }

    public function popupProblem()
    {
        $course_hour_id = t($_GET['course_hour_id']);
        $exams_nct      = t($_GET['exams_nct']);

        //课时信息
        $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'cid,zy_video_section_id,title,qid,popup_problem_time,course_hour_price');

        if ($exams_nct == 9) {
            //如果不是第一次就为随机取试题
            $qid = array_unique(array_filter(explode(',', $course_hour_info['qid'])));
            if (count($qid) > 1) {unset($qid[0]);}
            $exam_question_id = D('ExamsQuestion', 'exams')->where(['exams_question_id' => ['in', $qid], 'exams_module_id' => 0, 'is_del' => 0])->order('rand()')->getField('exams_question_id');
            $question         = D('ExamsQuestion', 'exams')->getQuestionById($exam_question_id);
        } else {
            $qid      = array_unique(array_filter(explode(',', $course_hour_info['qid'])));
            $question = D('ExamsQuestion', 'exams')->getQuestionById(current($qid));
        }
        //$list = D('ExamsQuestion','exams')->getQuestionPageList($map,$limie);

        $course_hour_video_info       = M('zy_video_data')->where(['id' => $course_hour_info['cid']])->field('duration')->find();
        $course_hour_info['duration'] = $course_hour_video_info['duration'];

        $is_cc = $_GET['is_cc'];
        $this->assign('is_cc', $is_cc);
        $this->assign('question', $question);
        $this->display();
    }

    public function isQuestion()
    {
        $course_hour_id    = t($_POST['course_hour_id']);
        $exams_question_id = t($_POST['exams_question_id']);
        $user_answer       = $_POST['user_answer'];

        $question = D('ExamsQuestion', 'exams')->getQuestionById($exams_question_id);

        if (!$user_answer[$exams_question_id]) {
            $this->mzError("请提交答案");
        }

        if (!$exams_question_id || !$question) {
            $this->mzError("课题不存在");
        }

        if ($question['type_info']['question_type_key'] == 'radio' || $question['type_info']['question_type_key'] == 'judge') {
            if ($user_answer[$exams_question_id] != $question['answer_true_option'][0]) {
                $this->mzError("答案不正确，请重新作答");
            }
        } else if ($question['type_info']['question_type_key'] == 'multiselect') {
            if (implode($user_answer[$exams_question_id], '') != implode($question['answer_true_option'], '')) {
                $this->mzError("答案不正确，请重新查看解析或作答");
            }
        }

        $this->mzSuccess("回答正确，请继续学习");
    }

    public function updateLearn()
    {
        $mid         = $this->mid ?: $_POST['uid'];
        $map['uid']  = intval($mid);
        $map['vid']  = intval($_POST['vid']);
        $map['sid']  = intval($_POST['sid']);
        $map['type'] = intval($_POST['type']); //课时类型

        if (intval($_POST['time'])) {
            $data['time'] = intval($_POST['time']); //当前进度 播放记录
        }
        if (intval($_POST['totaltime'])) {
            $data['totaltime'] = intval($_POST['totaltime']); //视频时长
        }
        $data['ctime'] = time(); //当前时间

        if ($mid) {
            $is_record = M('learn_record')->where($map)->find();

            $data['learntime'] = intval($_POST['time']);

            //特殊用户不需要顺序学习限制（管理员，机构管理员，讲师）
            $nv = 'updateLearn_video_data_' . $map['vid'];
            $nt = 'updateLearn_tuid' . $video_data['teacher_id'];
            if (session($nv)) {
                $video_data = session($nv);
            } else {
                $video_data = D('ZyVideo')->where('id=' . $map['vid'])->field('teacher_id,mhm_id,is_order')->find();
                session($nv, $video_data);
            }
            if (session($nt)) {
                $tuid = session($nt);
            } else {
                $tuid = M('zy_teacher')->where('id =' . $video_data['teacher_id'])->getField('uid');
                session($nt, $tuid);
            }

            if ($this->open_school) {
                $is_true = $mid && (is_admin($mid) || ($mid == $data['uid']) || ($tuid == is_teacher($mid)) || ($video_data['mhm_id'] == is_school($mid)));
            } else {
                $is_true = $mid && (is_admin($mid) || ($mid == $data['uid']) || ($tuid == is_teacher($mid)));
            }

            //有序播放模式解锁操作
            if ($video_data['is_order'] == 1 && $is_true == false) {
                //判断是否可以解锁下一课时
                if ($map['type'] == 1 || $map['typtotaltimee'] == 2 || $map['type'] == 5) {
                    $percentum = M('zy_video_section')->where(['zy_video_section_id' => $map['sid']])->getField('percentum');
                    if ($percentum == 0) {
                        if ($data['time'] > $data[''] - 4) {
                            $data['finish'] = 1;
                        }
                    } else {
                        if (round($data['time'] / $data['totaltime'], 2) >= $percentum / 100) {
                            $data['finish'] = 1;
                        }
                    }
                } else {
                    $data['finish'] = 1;
                }
            }

            if ($is_record) {
                $data['is_del'] = 0;
                if ($data['time'] >= $is_record['time']) {
                    $add_time = $data['time'] - $is_record['time'];
                } else {
                    if ($data['time'] % 4) {
                        $add_time = $data['time'] % 4;
                    } else {
                        $add_time = 4;
                    }
                }
                $data['learntime'] = array('exp', "learntime+{$add_time}");
                M('learn_record')->where($map)->save($data);
            } else {
                M('learn_record')->add(array_merge($map, $data));
            }
        }
    }

    // 获取下一个解锁课时
    public function getNextSection()
    {
        $vid              = intval($_POST['vid']);
        $sid              = intval($_POST['sid']);
        $mid              = $this->mid;
        // $data             = D('ZyVideo', 'course')->where(['id' => $vid])->find();
        // $is_buy           = D('ZyOrderCourse', 'course')->isBuyVideo($mid, $vid);
        // $data['is_buy']   = $is_buy;
        // $data['mz_price'] = getPrice($data, $mid, true, true);
        // // 讲师ID
        // $t_uid = M("zy_teacher")->where("id=" . $data["teacher_id"])->getField('uid');
        // //特殊用户不需要顺序学习限制（管理员，机构管理员，讲师）
        // $part = (is_admin($mid) || ($mid == $data['uid']) || ($t_uid == is_teacher($mid)));
        // if ($this->open_school) {
        //     $is_true = $mid && ($part || ($data['mhm_id'] == is_school($mid)));
        // } else {
        //     $is_true = $mid && $part;
        // }
        // if ($data['is_order'] == 1 && $is_true == true) {
        //     $data['is_order'] = 0;
        // }

        // //获取章节
        // $video_section_data = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $vid, -1, $data['is_order'], jiemi($_GET['mount_mhm_id']) ?: 0,'zy_classes');

        // //处理顺序课时播放数据
        // if ($data['is_order'] == 1) {
        //     $sids = [];
        //     foreach ($video_section_data as $data) {
        //         foreach ($data['child'] as $v) {
        //             if ($v['lock'] == 1) {
        //                 $sids[]                      = $v['id'];
        //                 $v['eid'] && $eids[$v['id']] = $v['eid'];
        //             }
        //         }
        //     }
        // } else {
        //     $sids = [];
        //     foreach ($video_section_data as $data) {
        //         foreach ($data['child'] as $v) {
        //             $sids[]                      = $v['id'];
        //             $v['eid'] && $eids[$v['id']] = $v['eid'];
        //         }
        //     }
        // }
        // $index = array_search($sid, $sids) + 1;
        // 判断课时是考试
        // if ($sids[$index] && $eids[$sids[$index]]) {
        //     $url = U('exams/Index/examsroom', ['paper_id' => $eids[$sids[$index]], 'joinType' => 2]);
        // } else {
        //     $url = $sids[$index] ? U('course/Classes/watch', ['id' => $vid, 's_id' => $sids[$index]]) : 0;
        // }

        $curr_section = M('zy_video_section')->where(['zy_video_section_id'=>$sid])->find();
        $next_section = M('zy_video_section')->where(['pid'=>$curr_section['pid'], 'sort'=>['gt', $curr_section['sort']]])->order('sort ASC')->find();

        
        if($next_section){
            if ($next_section['eid']) {
                $url = U('exams/Index/examsroom', ['paper_id' => $next_section['eid'], 'joinType' => 2, 's_id' => $next_section['zy_video_section_id']]);
            } else {
                $url = U('course/Classes/watch', ['id' => $vid, 's_id' => $next_section['zy_video_section_id']]);
            }
        }else{
            $url = null;
        }
        
        echo json_encode($url);exit;
    }

    //下载附件的方法
    public function down()
    {
        //判断课件是否存在
        $id   = intval($_GET['id']);
        $type = t($_GET['type']);
        if ($type && $type == 'section') {
            $attach_id = M('zy_video_section')->where('zy_video_section_id = ' . $id . ' ')->getField('file_ids'); //and is_activity=1
        } else {
            $attach_id = M('zy_video')->where('id = ' . $id . ' and is_del=0')->getField('videofile_ids');
        }
        $attachInfo = model('Attach')->getAttachById($attach_id);
        $file_path  = UPLOAD_PATH . '/' . $attachInfo['save_path'] . $attachInfo['save_name'];

        if (file_exists($file_path) && is_file($file_path)) {
            $file = getAttachUrlByAttachId($attach_id);
            //header("location:" . $file);
            downloadFile($file, $file_path);
        } else {
            $this->error('该课程暂无课件下载');
        }
    }

    /**
     * 设置图片dpi
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-02
     * @param    string $filepath 图片路径
     * @param    float $dpi     dpi值
     */
    public function setDPI($filepath, $dpi)
    {
        $file = file_get_contents($filepath);

        //数据块长度为9
        $len = pack("N", 9);
        //数据块类型标志为pHYs
        $sign = pack("A*", "pHYs");
        //X方向和Y方向的分辨率均为300DPI（1像素/英寸=39.37像素/米），单位为米（0为未知，1为米）
        $data = pack("NNC", $dpi * 39.37, $dpi * 39.37, 0x01);
        //CRC检验码由数据块符号和数据域计算得到
        $checksum = pack("N", crc32($sign . $data));
        $phys     = $len . $sign . $data . $checksum;

        $pos = strpos($file, "pHYs");
        if ($pos > 0) {
            //修改pHYs数据块
            $file = substr_replace($file, $phys, $pos - 4, 21);
        } else {
            //IHDR结束位置（PNG头固定长度为8，IHDR固定长度为25）
            $pos = 33;
            //将pHYs数据块插入到IHDR之后
            $file = substr_replace($file, $phys, $pos, 0);
        }

        file_put_contents($filepath, $file);
    }

    public function resize($src, $width, $height, $file_name)
    {
        $path = DATA_PATH . "/QRcode/new/";
        $dir  = iconv("UTF-8", "GBK", $path);
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }

        //$width和$height是指定的分辨率
        //如果想按指定比例放缩，可以将$width和$height改为$src的指定比例

        //图片保存路径
        $image = $path . $file_name . '.png';
        if (file_exists($image) && is_file($image)) {
            $info = getimagesize($image); //获取图片的真实宽、高、类型
        } else {
            $info = getimagesize($src); //获取图片的真实宽、高、类型
        }
        if ($info[0] == $width && $info[1] == $height) {
            //如果分辨率一样，直接返回原图
            return $src;
        }
        switch ($info['mime']) {
            case 'image/jpeg':
                header('Content-Type:image/jpeg');
                $image_wp  = imagecreatetruecolor($width, $height);
                $image_src = imagecreatefromjpeg($src);
                imagecopyresampled($image_wp, $image_src, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
                imagejpeg($image_wp, $src);
                imagedestroy($image_src);
                break;
            case 'image/png':
                header('Content-Type:image/png');
                $image_src = imagecreatefrompng($src);
                $image_wp  = imagecreatetruecolor($width, $height);
                imagesavealpha($image_src, true); //这里很重要 意思是不要丢了$sourePic图像的透明色;
                imagealphablending($image_wp, false); //这里很重要,意思是不合并颜色,直接用$img图像颜色替换,包括透明色;
                imagesavealpha($image_wp, true); //这里很重要,意思是不要丢了$thumb图像的透明色;
                imagecopyresampled($image_wp, $image_src, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
                imagepng($image_wp, $image);
                imagedestroy($image_src);
                break;
        }

        return $src;

    }

    //下载二维码
    public function downQrcode()
    {
        //判断课课程是否存在
        $id    = intval($_GET['id']);
        $type  = intval($_GET['type']);
        $title = M('zy_video')->where(['id' => $id])->getField('video_title');
        if ($title) {
            if ($type == 2) {
                $url = U('live/Index/view', ['id' => $id]);
            } else if($type == 6){
                $url = U('course/Classes/view', ['id' => $id]);
            }else{
                $url = U('course/Video/view', ['id' => $id]);
            }
            $file_path = qrcode_src($url, ['margin' => 2]);

            $file_name = $title; //.'_'.$id;

            //创建图片并将图片改为标准尺寸
            $width  = 472;
            $height = 472;
            $this->resize($file_path, $width, $height, $file_name);
            //修改图片分辨率
            $filepath_new = DATA_PATH . "/QRcode/new/" . $file_name . '.png';
            $this->setDPI($filepath_new, 300);

            $file = SITE_URL . "/data/QRcode/new/" . $file_name . '.png';

            // 存储中文名称图片处理
            // $files = file_get_contents($filepath_new);
            // $filepath_new2 = iconv("UTF-8", "GBK", $filepath_new);
            // file_put_contents($filepath_new2, $files);
            // unlink($filepath_new);
            downloadFile($file, $filepath_new);
        } else {
            $this->error('二维码下载失败');
        }
    }

    //批量下载二维码
    public function downQrcodeSections()
    {
        $id   = intval($_GET['id']);
        $vids = M('zy_video_section')->where(['pid' => $id])->field('zy_video_section_id,title,vid,content_type')->findAll();

        $files = [];
        //控制课时二维码
        foreach ($vids as $key => $val) {
            if ($val['content_type'] == 1) {
                $file_path = DATA_PATH . "/QRcode/not_look" . $val['vid'] . '_' . $val['zy_video_section_id'] . '.png';
                if (!file_exists($file_path) || !is_file($file_path)) {
                    $url       = U('course/Classes/watch', ['id' => $val['vid'], 's_id' => $val['zy_video_section_id']]);
                    $file_path = qrcode_src($url, ['margin' => 2]);
                }
            } else {
                $file_path = DATA_PATH . "/QRcode/view" . $val['vid'] . '_' . $val['zy_video_section_id'] . '.png';
                if (!file_exists($file_path) || !is_file($file_path)) {
                    $url       = U('course/Classes/watch', ['id' => $val['vid'], 's_id' => $val['zy_video_section_id']]);
                    $file_path = qrcode_src($url, ['margin' => 2]);
                }
            }

            $file_name = 'watch__' . $val['zy_video_section_id'];

            //创建图片并将图片改为标准尺寸
            $width  = 472;
            $height = 472;
            $this->resize($file_path, $width, $height, $file_name);
            //修改图片分辨率
            $filepath_new = DATA_PATH . "/QRcode/new/" . $file_name . '.png';
            $this->setDPI($filepath_new, 300);

            $vids[$key]['path']   = $filepath_new;
            $files[$key]['img']   = $file_name . '.png';
            $files[$key]['title'] = $val['title'] . '.png';

        }

        //获取zip包信息
        $section_title = M('zy_video_section')->where(['zy_video_section_id' => $id])->getField('title');
        $zip_name      = $section_title . '.zip';
        $this->execute($files, $path, $zip_name);

        $file         = SITE_URL . "/data/QRcode/new/" . $zip_name;
        $filepath_new = DATA_PATH . "/QRcode/new/" . $zip_name;
        //$filepath_new = iconv("UTF-8", "GBK", $filepath_new);
        downloadFile($file, $filepath_new);

    }

    protected function execute($file_data, $path, $zip_name)
    {
        // 初始化一个zip包
        $zip = new \PhpZip\ZipFile();

        $inputpath = DATA_PATH . "/QRcode/new/";

        // 递归加入打包目录
        //$zip->addDirRecursive($inputpath, '/');
        // 添加内容
        if (is_array($file_data)) {
            foreach ($file_data as $v) {
                $zip->addFile($inputpath . $v['img'], $v['title']);
            }
        }
        // 获取输出路径
        $filename = $inputpath . $zip_name;
        //$filename = iconv("UTF-8", "GBK", $filename);
        // 输出包并关闭句柄
        $zip->saveAsFile($filename)->close();
    }

}
