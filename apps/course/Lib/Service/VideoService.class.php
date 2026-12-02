<?php
namespace App\course\Lib\Service;

use Eduline\Service;
use GuzzleHttp\Client;
use Library\BaiduDoc\services\DocService;
use Library\Vdo\Service as BaoliweishiVdo;
use Obs\Common\ObsException;
use Obs\ObsClient;
use OSS\Core\OssException;
use OSS\OssClient;
use Qiniu\Auth as QiniuAuth;

/**
 * 课程接口
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */
class VideoService extends Service
{
    private $video; // 课程模型对象
    private $category; // 分类数据模型
    private $tableList = array(
        1 => 'zy_question',
        2 => 'zy_review',
        3 => 'zy_note',
    );
    public function __construct()
    {
        parent::__construct();
        $this->video    = M('ZyVideo');
        $this->category = model('VideoCategory');
    }
    protected $error  = ''; //错误信息
    protected $coupon = []; //当前优惠券信息
    /**
     * Eduline获取课程列表接口
     * 参数：
     * page 页数
     * count 每页条数
     * return   课程详情列表
     */
    public function videoList()
    {
        // 销量和评论排序
        $orders = array(
            'default'  => 'id DESC',
            'saledesc' => 'video_order_count DESC',
            'saleasc'  => 'video_order_count ASC',
            'comtdesc' => 'video_comment_count DESC',
            'comtasc'  => 'video_comment_count Asc',
            'bestdesc' => 'best_sort DESC',
            'newdesc'  => 'ctime DESC',
        );
        if (isset($orders[$this->data['orderBy']])) {
            $order = $orders[$this->data['orderBy']];
        } else {
            $order = $orders['default'];
        }

        $time  = time();
        $where = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time";
        if ($this->data['vip_id']) {
            $where .= " AND vip_level = " . $this->data['vip_id'];
        }
        if (isset($orders[$this->data['orderBy']]) && $this->data['orderBy'] == "bestdesc") {
            $where .= " AND is_best = 1 ";
        }
        $this->data['cateId'] = intval($this->data['cateId']);
        if ($this->data['cateId'] > 0) {
            $idlist = implode(',', $this->category->getVideoChildCategory(intval($this->data['cateId']), 1));
            if ($idlist) {
                $where .= " AND video_category IN($idlist)";
            }
        }

        if ($this->data['pType'] == 2 || $this->data['pType'] == 1) {
            $oc = $this->data['pType'] == 2 ? '>' : '=';
            if (vipUserType($this->mid) > 0) {
                $vd    = floatval(getAppConfig('vip_discount', 'basic', 10));
                $mvd   = floatval(getAppConfig('master_vip_discount', 'basic', 10));
                $isVip = 1;
            } else {
                $isVip = 0;
            }
            // 查询价格 $oc 于0的数据，当在限时折扣的时候
            $ptWhere = "(is_tlimit=1 AND starttime<{$time} AND endtime>{$time} AND t_price{$oc}0)";
            // 如果是VIP，那么则查询价格 $oc 于0的数据，当不在限时折扣的时候
            if ($isVip) {
                $ptWhere .= " OR ((is_tlimit<>1 OR starttime>{$time} OR endtime<{$time}) AND (v_price*{$mvd}/10{$oc}0) OR (v_price*{$vd}/10{$oc}0))";
            }
            // 查询价格 $oc 于0的数据，当不在限时折扣并且当前用户不是VIP的时候
            $ptWhere .= " OR ((is_tlimit<>1 OR starttime>{$time} OR endtime<{$time}) AND (0={$isVip}) AND v_price{$oc}0)";
            $where .= " AND ({$ptWhere})";
        }
        //机构的课程
        if (isset($this->data['school_id'])) {
            $where .= " AND mhm_id={$this->school_id}";
        }
        $data = $this->video->where($where)->order($order)->limit($this->_limit())->select();
        if (!$data) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        foreach ($data as &$value) {
            $value['mz_price']      = getPrice($value, $this->mid, true, true); // 计算价格
            $value['price']         = $value['mz_price']['price'];
            $value['imageurl']      = getCover($value['cover'], 280, 160);
            $value['video_score']   = round($value['video_score'] / 20); // 四舍五入
            $value['teacher_name']  = D('ZyTeacher', 'classroom')->where(['id' => $value['teacher_id']])->getField('name') ?: '';
            $value['buy_count']     = (int) D('ZyOrderCourse', 'course')->where(array('video_id' => $value['id']))->count();
            $value['section_count'] = (int) M('zy_video_section')->where(['vid' => $value['id'], 'pid' => ['neq', 0]])->count();
            $value['is_buy']        = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $value['id']) ? 1 : 0;
        }
        unset($value);
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * Eduline获取课程详情接口
     * 参数：
     * id  课程id
     */
    public function videoInfo()
    {
        $id  = intval($this->data['id']);
        $uid = $this->uid ?: $this->mid;

        $map['id'] = array('eq', $id);
        $data      = D('ZyVideo', 'course')->where($map)->find();
        if (!$data) {
            return $this->parseToData(['error_code' => 404], 0, '未查询到该课程信息', 404);
        }
        // 处理数据
        $data['video_score_rate'] = D('ZyReview', 'classroom')->getCommentRate(1, $id);
        $data['video_score']      = round($data['video_score'] / 20) ?: 5; // 四舍五入
        $data['vip_level']        = intval($data['vip_level']);
        $data['reviewCount']      = D('ZyReview', 'classroom')->getReviewCount(1, $id);

        $data['video_category_name'] = model('VideoCategory')->getCategoryName($data['video_category'], true);
        $data['cover']               = getCover($data['cover'], 580, 320);
        $data['iscollect']           = D('ZyCollection', 'classroom')->isCollect($id, 'zy_video', intval($uid));
        $data['follower_count']      = (int) D('ZyCollection', 'classroom')->where(['source_table_name' => 'zy_video', 'source_id' => $id])->count() ?: 0;
        $data['section_count']       = D('ZyVideo', 'course')->getVideoSectionCount($id);
        $data['mz_price']            = getPrice($data, $uid, true, true, $data['type']);
        $data['price']               = $data['mz_price']['price'];
        $data['isSufficient']        = D('ZyLearnc', 'classroom')->isSufficient($uid, $data['mz_price']['price']);
        if ($data['type'] == 6) {
            $data['isBuy'] = D('ZyOrderCourse', 'course')->isBuyClasses($uid, $id) ? 1 : 0;
        } else {
            $data['isBuy'] = D('ZyOrderCourse', 'course')->isBuyVideo($uid, $id) ? 1 : 0;
        }

        $data['is_buy']      = $data['isBuy'];
        $data['is_play_all'] = ($data['isBuy'] || floatval($data['mz_price']['price']) <= 0) ? 1 : 0;
        //$data ['user'] = M ( 'User' )->getUserInfo ( $data ['uid'] );
        // $data['recommend_list'] = $this->recommend(array('type' => 1));
        if ($this->open_school) {
            // $data['school_info'] = D('School', 'school')->getSchoolInfoById($data['mhm_id']);exit;
            $school          = M('school')->where(array('id' => $data['mhm_id'], 'status' => 1, 'is_del' => 0))->field('id as school_id,title,cover')->find();
            $school['cover'] = getImageUrlByAttachId($school['cover']) ?: '';
            //计算评分: 机构下所有讲师所有课程的综合评分、评价率
            // $school['count']                = D('School', 'school')->_countComment([],$data['mhm_id']);
            // $school['count']['video_count'] = (int) M('zy_video')->where(['mhm_id' => $data['mhm_id'], 'is_del' => 0, 'is_activity' => 1])->count() ?: 0;
            // $school['count']['follower_count'] = (int) D('ZyCollection', 'classroom')->where(['source_id' => $school['id'], 'source_table_name' => 'school'])->count() ?: 0;
            $data['school_info'] = $school;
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

        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * Eduline获取课程活动详情接口
     * 参数：
     * course_id     课程id
     * course_type   课程类型
     */
    public function getEventInfo()
    {
        $vid        = $this->course_id;
        $type       = $this->course_type;
        $ext['asb'] = $this->share_asb_id ?: 0;
        $ext['bgn'] = $this->share_bgn_id ? intval(jiemi($this->share_bgn_idss)) : 0;
        $map        = ['course_type' => $type, 'course_id' => $vid];
        $data       = D('ZyCourseEvents', 'classroom')->getEventInfo($map, null, true, true, $ext);
        if (isset($data['user_asb']) && !$data['user_asb']) {
            $data['user_asb'] = (object) [];
        }
        return $this->parseToData($data ?: (object) [], 1, '获取成功', 200);
    }

    /**
     * @name 推荐课程
     */
    public function recommend($map = array())
    {
        $map['is_del']      = 0;
        $map['is_activity'] = 1;
        $map['is_best']     = 1;
        $map['uctime']      = array('GT', time());
        $map['listingtime'] = array('LT', time());
        $data               = D('ZyVideo', 'course')->where($map)->order('endtime,starttime,limit_discount')->limit(3)->select();
        foreach ($data as $key => $val) {
            $data[$key]['price']       = getPrice($val, $this->mid); // 计算价格
            $data[$key]['imageurl']    = getCover($val['cover'], 580, 320);
            $data[$key]['video_score'] = round($val['video_score'] / 20); // 四舍五入
            $data[$key]['type']        = $val['type'];
        }
        return $data ?: [];
    }
    //获取课程目录
    public function getCatalog()
    {

        $id        = intval($this->data['id']);
        $this->mid = $this->mid ?: intval($this->data['uid']);
        //判断课时学习类型
        if ($this->mid > 0) {
            $field = 'id,teacher_id,mhm_id,is_order,v_price,t_price,is_tlimit,endtime,starttime,limit_discount,is_charge,uid,type';
        } else {
            $field = 'id,teacher_id,mhm_id,is_order,type';
        }
        $video = D('ZyVideo')->where('id=' . $id)->field($field)->find();
        if ($this->mid > 0) {
            //特殊用户不需要顺序学习限制（管理员，机构管理员，讲师）
            $tuid = M('zy_teacher')->where('id =' . $video['teacher_id'])->getField('uid');
            if ($this->open_school) {
                $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $video['uid']) || ($tuid == is_teacher($this->mid)) || ($video['mhm_id'] == is_school($this->mid)));
            } else {
                $is_true = $this->mid && (is_admin($this->mid) || ($this->mid == $video['uid']) || ($tuid == is_teacher($this->mid)));
            }
            if ($video['is_order'] == 1 && $is_true == true) {
                $video['is_order'] = 0;
            }

            if ($video['type'] == 6) {
                $is_buy = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $id);
            } else {
                $is_buy = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $id);
            }
            $mz_price = getPrice($video, $this->mid, true, true, $video['type']);
        }
        $res = [];
        if ($video['type'] == 6) {
            //查询课时数据
            $data = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $id, -1, $video['is_order'], [0, 0], 'zy_classes');
        } else {
            //查询课时数据
            $data = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $id, -1, $video['is_order'], [0, 0]);

            //处理顺序课时播放数据
            if ($video['is_order'] == 1) {
                //判断是否购买
                if ($is_buy || $mz_price['price'] == 0) {
                    //购买后的处理
                    $data = D('VideoSection', 'course')->doSectionFreeLock($data, $this->mid);
                } else {
                    //未购买时的处理
                    $data = D('VideoSection', 'course')->doSectionLock($data, $this->mid);
                }
            }
        }

        foreach ($data as &$val) {
            $val['zy_video_section_id'] = $val['id'];
            $val['is_buy']              = $val['is_buy'] == false ? 0 : 1;
            if ($val['child']) {
                $val['child'] = array_values(($val['child']));
                foreach ($val['child'] as &$v) {
                    unset($v['is_buy'], $v['popup_time']);
                    $v['is_order'] = (int) $video['is_order'];
                    // 学习记录
                    $map               = array('uid' => $this->mid, 'vid' => $id, 'sid' => $v['id'], 'is_del' => 0);
                    $v['learn_record'] = M('learn_record')->where($map)->getField('time') ?: 0;
                    if ($v['child']) {
                        $v['child'] = array_values($v['child']);
                        foreach ($v['child'] as &$c) {
                            $c                 = $this->completeData($c);
                            $map['sid']        = $c['id'];
                            $c['learn_record'] = M('learn_record')->where($map)->getField('time') ?: 0;
                        }
                        unset($c);
                    } else {
                        $v = $this->completeData($v);
                    }
                }
                unset($v);
            }
            $res[] = $val;
        }
        return $this->parseToData($res, 1, '获取成功', 200);
    }

    /**
     * 获取课时信息
     */
    public function getSectionHour()
    {
        $id   = $this->id;
        $data = M('zy_video_section')->where(['zy_video_section_id' => $id])->find();
        $data = $this->completeData($data, $id, 1);
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * 完善课时信息
     */
    public function completeData($data, $id, $show_address = 0)
    {
        $video_data = M('zy_video_data')->where('status =1 and is_del=0 and id=' . $data['cid'])->find();
        //判断是否需要显示课时播放链接
        if ($show_address == 1) {
            // 转码状态,转码完成
            if ($video_data['transcoding_status'] == 1) {
                switch ($video_data['video_type']) {
                    case '1':
                        // 七牛
                        $qiniuauth = new QiniuAuth(getAppConfig('qiniu_AccessKey', 'qiniuyun'), getAppConfig('qiniu_SecretKey', 'qiniuyun'));
                        // 自动检测是否为HTTPS访问
                        $host = IS_HTTPS ? 'https://' : "http://";
                        // 获取配置的访问域名
                        $domain = getAppConfig('qiniu_Domain', 'qiniuyun');
                        if ($video_data['type'] == 1) {
                            // 视频
                            if ($video_data['is_transcoding']) {
                                $t   = 86400 * 3;
                                $url = $host . $domain . '/' . $video_data['videokey'] . '?pm3u8/0/expires/' . $t;
                            } else {
                                // 未转码
                                $url = $host . $domain . '/' . $video_data['videokey'];
                            }
                        } elseif (in_array($video_data['type'], [2, 4])) {
                            // 音频 文档
                            $url = $host . $domain . '/' . $video_data['videokey'];
                        }
                        $video_address = $qiniuauth->privateDownloadUrl($url, 3600);
                        break;
                    case '2':
                        // 阿里云oss
                        $aliyunoss       = model('Xdata')->get('classroom_AdminConfig:aliyunoss');
                        $accessKeyId     = $aliyunoss['accessKey_id'];
                        $accessKeySecret = $aliyunoss['accessKey_secret'];
                        $endpoint        = $aliyunoss['endpoint'];
                        $bucket          = $aliyunoss['bucket'];
                        $object          = $video_data['videokey'];
                        $options         = [];
                        if ($video_data['type'] == 1 && $video_data['is_transcoding']) {
                            // 视频
                            $options = ['x-oss-process' => 'hls/sign'];
                        }
                        try {
                            $ossClient     = new OssClient($accessKeyId, $accessKeySecret, $endpoint);
                            $video_address = $ossClient->signUrl($bucket, $object, 3600 * 10, 'GET', $options);
                        } catch (OssException $e) {
                            $video_address = '';
                        }
                        break;
                    case '4':
                        // cc
                        $cc_video_config     = model('Xdata')->get('classroom_AdminConfig:ccyun');
                        $client              = new Client(['base_uri' => "http://union.bokecc.com/"]);
                        $info_map['videoid'] = urlencode(t($video_data['videokey']));
                        $info_map['userid']  = urlencode($cc_video_config['cc_userid']);
                        $info_map['format']  = urlencode('json');

                        $time = time();

                        $video_hash_str = createVideoHashedQueryString($info_map, $time);
                        if ($video_data['type'] == 2) {
                            $cc_url = 'api/audio?';
                        } else {
                            $cc_url = 'api/mobile?';
                        }
                        $info_url     = $cc_url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];
                        $playback_res = json_decode($client->get($info_url, [])->getBody()->getContents());
                        if ($video_data['type'] == 2) {
                            $video_address = $playback_res->audio->copy[0]->url;
                        } else {
                            $video_address = $playback_res->video->copy[0]->playurl;
                        }
                        $userid  = $info_map['userid'];
                        $videoid = $info_map['videoid'];
                        break;
                    case '5':
                        // 百度DOC
                        $video_address = '';
                        break;
                    case "6":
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
                        break;
                    case "7":
                        $video_address   = "";
                        $baoliwei_config = model('Xdata')->get('classroom_AdminConfig:baoliweivdo');
                        if ($baoliwei_config) {
                            // 授权信息
                            $_userid     = $baoliwei_config['userid'];
                            $_readtoken  = $baoliwei_config['readtoken'];
                            $_writetoken = $baoliwei_config['writetoken'];
                            $_privatekey = $baoliwei_config['secretkey'];
                            $_sign       = true;
                            // 存储空间名称
                            $baoliweishi = new BaoliweishiVdo($_userid, $_readtoken, $_writetoken, $_privatekey);
                            $baoliweishi->setSign($_sign);
                            $res = $baoliweishi->getById($video_data['videokey']);
                            if (is_array($res)) {
                                $video_address = $res['hls_1'] ?: $res['mp4_1'];
                            }
                        }

                        break;
                    default:
                        if ($video_data['type'] == 5) {
                            //视频链接
                            $video_address = $video_data['video_address'];
                        } else {
                            $video_address = $video_data['video_address'];
                            $secret        = $_SERVER['HTTP_HOST']; // 密钥
                            $url_info      = parse_url($video_address);
                            $path          = $url_info['path']; // 下载文件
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
                        break;
                }
            } else {
                $video_address = '';
            }
            // 检测是否为https
            $video_address         = IS_HTTPS ? str_replace('http://', 'https://', $video_address) : $video_address;
            $data['video_address'] = $video_address;
        }
        //获取cc原视频地址
        if ($video_data['video_type'] == 4) {
            $url              = $cc_video_config['cc_apiurl'] . 'video/original?';
            $query['userid']  = $userid;
            $query['videoid'] = $videoid;
            $query['format']  = urlencode('json');

            $time           = time();
            $video_hash_str = createVideoHashedQueryString($query, $time);
            $url            = $url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];

            $ccUrl_res = getDataByUrl($url);
            $downCcUrl = $ccUrl_res['video']['url'];
        }
        $data['downCcUrl'] = $downCcUrl ?: '';
        // 课程类型
        $type  = M('zy_video')->where(['id' => $data['vid']])->getField('type');
        $c_mod = D('ZyOrderCourse', 'course');
        //$is_buy                            = $type == 1 ? $c_mod->isBuyVideoHour($this->mid, $data['vid'], $id) : $c_mod->isBuyLiveHour($this->mid, $data['vid'], $id);
        $data['is_buy']                    = $data['is_buy'] == false ? 0 : 1;
        $data['type']                      = $video_data['type']; //1视频，2音频，3文本，4文档
        $data['eid'] != 0 && $data['type'] = 6; //考试
        $data['duration']                  = $video_data['duration'];
        $data['is_shiting']                = ($data['is_free'] == '1') ? 1 : 0;
        // 是否为百度文档,类型为文档,且储存在百度.
        $data['is_baidudoc'] = ($video_data['type'] == 4 && $video_data['video_type'] == 5) ? 1 : 0;
        $data['upload_room'] = intval($video_data['video_type']);
        /*视频弹题 start*/
        $qid = array_unique(array_filter(explode(',', $data['qid'])));
        // 删除不存在的试题id
        foreach ($qid as $qk => $q) {
            $is_exist = M('exams_question')->where(['exams_question_id' => $q, 'is_del' => 0])->find();
            if (!$is_exist) {
                unset($qid[$qk]);
            }
        }
        $data['qid'] = $qid ? implode(',', $qid) : "";
        // 设置弹题时间及问题id
        if (!empty($qid) && $video_data['type'] == 1) {
            $duration           = explode(':', $data['duration']); //视频时长
            $popup_time         = explode(':', $data['popup_time']); //后台设置的时长
            $duration           = rand(1, $duration[0] * 3600 + $duration[1] * 60 + $duration[2]); //从视频时间内取个随机数作为弹题时间
            $popup_time         = $popup_time[0] * 3600 + $popup_time[1] * 60 + $popup_time[2]; //后台设置的弹题时间
            $data['popup_time'] = $popup_time ?: $duration; //视频弹题时间，后台未设置采用随机时间
        } else {
            $data['popup_time'] = 0;
        }
        /*视频弹题 end*/
        return $data;
    }

    /**
     * 获取课时弹题信息
     */
    public function getPopup()
    {
        // $id  = $this->id;
        $qid = $this->qid;
        //课时信息
        // $field = 'cid,zy_video_section_id,title,qid,popup_problem_time,course_hour_price';
        // $data  = D('VideoSection', 'course')->findVideoSectionInfo($id, $field);
        $qid = array_unique(array_filter(explode(',', $qid)));
        //如果不是第一次就为随机取试题
        // if($this->is_first){
        // unset($qid[0]);
        $rand_id = array_rand($qid, 1);
        $qid     = $qid[$rand_id];
        // } else {
        //     $qid = $data['qid'];
        // }
        $question = D('ExamsQuestion', 'exams')->getQuestionById($qid);
        return $this->parseToData($question ?: [], 1, '获取成功', 200);
    }

    /**
     * 将UNICODE编码后的内容进行解码，编码后的内容格式：\u56fe\u7247
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-26
     * @param    [type]                         $name [description]
     * @return   [type]                               [description]
     */
    public function unicode_decode($name)
    {
        // 转换编码，将Unicode编码转换成可以浏览的utf-8编码
        $pattern = '/([\w]+)|(\\\u([\w]{4}))/i';
        preg_match_all($pattern, $name, $matches);
        if (!empty($matches)) {
            $name = '';
            for ($j = 0; $j < count($matches[0]); $j++) {
                $str = $matches[0][$j];
                if (stripos($str, '\\u') === 0) {
                    $code  = base_convert(substr($str, 2, 2), 16, 10);
                    $code2 = base_convert(substr($str, 4), 16, 10);
                    $c     = chr($code) . chr($code2);
                    $c     = iconv('UCS-2', 'UTF-8', $c);
                    $name .= $c;
                } else {
                    $name .= $str;
                }
            }
        }
        return $name;
    }

    /**
     * 获取图片资源接口
     */
    // public function getAttrImage()
    // {
    //     $attid          = intval($this->data['aid']);
    //     $data['imgurl'] = getAttachUrlByAttachId($attid);
    //     return $this->parseToData($data, 1, '获取成功', 200);
    // }

    /**
     * 获取提问/笔记/点评
     * @param integer kztype    //数据分类 1:课程;2:套餐;3:线下课;4:讲师
     * @param integer kzid      //课程或者套餐ID
     * @param integer type      //分类类型 1:提问,2:点评,3:笔记
     */
    public function render()
    {
        $kztype = intval($this->data['kztype']); //数据分类 1:课程;2:套餐;3:线下课;4:讲师
        $kzid   = intval($this->data['kzid']); //课程或者套餐ID
        $type   = intval($this->data['type']); //分类类型 1:提问,2:点评,3:笔记

        $stable = parse_name($this->tableList[$type], 1);
        //如果是课程的话就是=，套餐就是in
        $map['oid']       = $kzid;
        $map['parent_id'] = 0;
        $map['type']      = $kztype;
        if ($type == 3) {
            //复合查询--如果是他本人就连带私密的也查出来
            if ($this->mid) {
                $where['uid']     = array('eq', $this->mid);
                $where['is_open'] = array('eq', 1);
                $where['_logic']  = 'or';
                $map['_complex']  = $where;
            } else {
                $map['is_open'] = array('eq', 1);
            }
        }
        $data = M($stable)->where($map)->order('`ctime` DESC')->findPage($this->data['count']);

        foreach ($data['data'] as &$value) {
            $value['strtime']  = friendlyDate($value['ctime']);
            $value['username'] = getUserName($value['uid']);
            $value['userface'] = getUserFace($value['uid'], 's');
            $value['count']    = $this->getListCount($type, $value['id']);
            if ($type == 2) {
                $value['star'] = $value['star'] / 20;
                //判断时候已经投票了
                $value['username'] = intval($value['is_secret']) ? '*****' : $value['username'];
            } else if ($type == 3) {
                $value['note_description'] = mStr($value['note_description'], 44);
                if ($value['type'] == 1 || $value['type'] == 6) {
                    // 是课程
                    $video_title = M('zy_video')->where('id=' . $value['oid'] . ' and is_del=0')->getField('video_title');
                } else {
                    $video_title = M('album')->where('id=' . $value['oid'] . ' and is_del=0')->getField('album_title');
                }
                if (!$video_title) {
                    return $this->parseToData(['error_code' => 404], 0, '套餐找不到了', 200);
                }
                $value['video_title'] = $video_title;
            }
            $value['username'] = mStr($value['username'], 8);
        }
        unset($value);
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }

    private function getListCount($type, $id)
    {
        $stable           = parse_name($this->tableList[$type], 1);
        $map['parent_id'] = array('eq', $id);
        $count            = M($stable)->where($map)->order('`ctime` DESC')->count();
        return $count;
    }

    //取课程/套餐分类
    public function getVideoGroup()
    {
        $cateId = intval($this->data['cateId']);
        $selCat = $this->category->getTreeById(0, $cateId);
        // 循环取出所有下级分类
        $datalist = [];
        foreach ($selCat['list'] as &$val) {
            $val['childlist'] = $this->category->getChildCategory($val['zy_video_category_id'], 1);
            array_push($datalist, $val);
        }
        unset($val);
        return $this->parseToData($datalist, 1, '获取成功', 200);

    }
    //获取提问评论列表
    public function questionDetail()
    {
        $pid   = intval($this->data['pid']); //获取笔记ID
        $qtype = intval($this->data['qtype']); //获取笔记类型
        $where = array(
            'parent_id' => $pid,
            'type'      => $qtype,
        );
        $data = M("zy_question")->where($where)->select();
        foreach ($data as &$val) {
            $val['userinfo'] = model('User')->getUserInfo($val['uid']);
            $val['userface'] = getUserFace($val['uid'], 'm');
        }
        unset($val);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }
    //添加课程/套餐提问
    public function addQuestion()
    {
        $data['parent_id'] = intval($this->data['pid']);
        // $data['qst_title']       = t($this->data['title']);
        $data['qst_description'] = t($this->data['content']);
        $data['type']            = intval($this->data['kztype']); //提问类型【1:课程;2:套餐;】
        $data['uid']             = intval($this->mid);
        $data['oid']             = intval($this->data['kzid']); //对应的ID【套餐ID/课程ID】
        $data['qst_source']      = '手机客户端';
        $data['ctime']           = time();

        // if (!trim($data['qst_title'])) {
        //     $data['qst_title'] = mStr($data['qst_description'], 14);
        // }
        if (!$data['uid']) {
            return $this->parseToData(['error_code' => 401], 0, '添加问题需要先登录', 200);
        }
        if ($data['qst_description'] == '') {
            return $this->parseToData(['error_code' => 400], 0, '请输入问题内容', 200);
        }
        $i = M('ZyQuestion')->add($data);
        if ($i) {
            //更改套餐或课程的总提问数
            if (intval($this->data['kztype']) == 1 || intval($this->data['kztype']) == 6) {
                $_data['video_question_count'] = array('exp', '`video_question_count` + 1');
                //课程
                M('ZyVideo')->where(array('id' => array('eq', $data['oid'])))->save($_data);
            } else {
                $_data['album_question_count'] = array('exp', '`album_question_count` + 1');
                //套餐
                M('Album')->where(array('id' => array('eq', $data['oid'])))->save($_data);
            }
            if ($data['parent_id']) {
                $pdata['qst_comment_count'] = array('exp', '`qst_comment_count` + 1');
                M('zy_question')->where(['id' => $data['parent_id']])->save($pdata);
            }
            // 处理积分
            $credit = M('credit_setting')->where(array('id' => 5, 'is_open' => 1))->field('id,name,score,count')->find();
            if ($credit['score'] > 0) {
                $type = 6;
                $note = '课程提问获得的积分';
            }
            model('Credit')->addUserCreditRule($this->mid, $type, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            return $this->parseToData([], 1, '提问成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '添加提问失败,请重试', 200);
        }
    }

    /**
     * 编辑提问
     * @return void
     */
    public function editQuestion()
    {
        $data['id']              = intval($this->data['id']);
        $data['qst_title']       = t($this->data['title']);
        $data['qst_description'] = t($this->data['content']);

        if (!$this->mid) {
            return $this->parseToData(['error_code' => 401], 0, '编辑问题需要先登录', 200);
        }
        if (!trim($data['id'])) {
            return $this->parseToData(['error_code' => 404], 0, '问题不存在', 200);
        }
        if (!trim($data['qst_description'])) {
            return $this->parseToData(['error_code' => 400], 0, '问题内容不能为空', 200);
        }

        $i = M('ZyQuestion')->save($data);
        if ($i === false) {
            return $this->parseToData(['error_code' => 409], 0, '修改失败', 200);
        }
        return $this->parseToData(['status' => 1], 1, '编辑成功', 200);
    }

    //添加点评api
    public function addReview()
    {
        //查看此人是否已经购买此课程//套餐
        if (intval($this->data['kztype']) == 1 || intval($this->data['kztype']) == 6) {
            //课程
            //判断是否是自己添加的课程
            if (M('zy_video')->where(['uid' => $this->mid, 'id' => $this->kzid])->count('id') > 0) {
                return $this->parseToData(['error_code' => 409], 0, '不能评价自己创建的课程', 200);
            }
            // 检测是否直播还是点播
            $type = M('zy_video')->where(['id' => $this->kzid])->getField('type');
            switch ($type) {
                case '1':
                    $type = 'isBuyVideo';
                    break;
                case '2':
                    $type = 'isBuyLive';
                    break;
                case '6':
                    $type = 'isBuyClasses';
                    break;
                default:
                    # code...
                    break;
            }
            $isbuy = D('ZyOrderCourse', 'course')->$type($this->mid, $this->data['kzid']);
            if (!$isbuy) {
                return $this->parseToData(['error_code' => 409], 0, '需要购买之后才能点评', 200);
            }
        } else if (intval($this->data['kztype']) == 2) {
            //套餐
            $isbuy = D('ZyOrderCourse', 'course')->isBuyAlbum($this->mid, intval($this->data['kzid']));
            if (!$isbuy) {
                return $this->parseToData(['error_code' => 409], 0, '需要购买之后才能点评', 200);
            }
        } else if (intval($this->data['kztype']) == 3) {
            //线下课
            $isbuy = M('zy_order_teacher')->where(array('uid' => $this->mid, 'video_id' => intval($this->data['kzid'])))->getField('pay_status');
            if ($isbuy != 3) {
                return $this->parseToData(['error_code' => 409], 0, '需要购买之后才能点评', 200);
            }
        }

        //每个人只能点评一次
        $count = M('ZyReview')->where(array('oid' => intval($this->data['kzid']), 'parent_id' => 0, 'uid' => $this->mid, 'type' => array('eq', intval($this->data['kztype']))))->count();
        if ($count) {
            return $this->parseToData(['error_code' => 409], 0, '已经点评了', 200);
        }

        $data['parent_id']          = 0;
        $data['star']               = intval($this->data['score']) * 20; //分数
        $data['type']               = intval($this->data['kztype']); //
        $data['uid']                = intval($this->mid);
        $data['is_secret']          = intval($this->data['is_secret']);
        $data['oid']                = intval($this->data['kzid']); //对应的ID【套餐ID/课程ID】
        $data['review_source']      = '手机客户端';
        $data['review_description'] = filter_keyword(t($this->data['content']));
        $data['ctime']              = time();
        $data['tid']                = M('zy_video')->where(['id' => $this->data['kzid']])->getField('teacher_id') ?: 0;
        $data['skill']              = in_array((int) $this->data['skill'], [1, 2, 3]) ? (int) $this->data['skill'] : 1;
        $data['professional']       = in_array((int) $this->data['professional'], [1, 2, 3]) ? (int) $this->data['professional'] : 1;
        $data['attitude']           = in_array((int) $this->data['attitude'], [1, 2, 3]) ? (int) $this->data['attitude'] : 1;
        if (!$data['uid']) {
            return $this->parseToData(['error_code' => 401], 0, '评价需要先登录', 200);
        }
        if (!$data['star']) {
            return $this->parseToData(['error_code' => 400], 0, '请给课程打分', 200);
        }
        if ($data['review_description'] == '') {
            return $this->parseToData(['error_code' => 400], 0, '请输入评价内容', 200);
        }
        $i = M('ZyReview')->add($data);
        if ($i) {
            //点评之后 要计算此套餐的总评分
            $star = M('ZyReview')->where(array('oid' => intval($this->data['kzid']), 'parent_id' => 0, 'type' => array('eq', intval($this->data['kztype']))))->Avg('star');
            if (intval($this->data['kztype']) == 1 || intval($this->data['kztype']) == 6) {
                $_data['video_score']         = intval($star);
                $_data['video_comment_count'] = array('exp', '`video_comment_count` + 1');
                //课程
                M('ZyVideo')->where(array('id' => array('eq', $data['oid'])))->save($_data);
                //操作积分
                $video_type = M('ZyVideo')->where(array('id' => array('eq', $data['oid'])))->getField('type');
                if ($video_type == 1) {
                    model('Credit')->getCreditInfo($this->mid, 7);
                } else {
                    model('Credit')->getCreditInfo($this->mid, 13);
                }
            } else if (intval($this->data['kztype']) == 2) {
                $_data['album_score']         = intval($star);
                $_data['album_comment_count'] = array('exp', '`album_comment_count` + 1');
                //套餐
                M('Album')->where(array('id' => array('eq', $data['oid'])))->save($_data);
            }
            //session('mzaddreview',time()+180);
            return $this->parseToData([], 1, '评价成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '评价失败', 200);
        }
    }

    // 添加笔记
    public function addNote()
    {
        $data['parent_id']   = intval($this->data['pid']);
        $data['type']        = intval($this->data['kztype']); //提问类型【1:课程;2:套餐;】
        $data['uid']         = intval($this->mid);
        $data['oid']         = intval($this->data['kzid']); //对应的ID【套餐ID/课程ID】
        $data['is_open']     = intval($this->data['is_open']);
        $data['note_source'] = '手机客户端';
        // $data['note_title']       = filter_keyword(h($this->data['title']));
        $data['note_description'] = filter_keyword(h($this->data['content']));
        $data['ctime']            = time();

        if (!$data['uid']) {
            return $this->parseToData(['error_code' => 401], 0, '添加笔记需要先登录', 200);
        }
        if (!$data['oid']) {
            return $this->parseToData(['error_code' => 402], 0, '请选择课程或套餐', 200);
        }
        if ($data['note_description'] == '') {
            return $this->parseToData(['error_code' => 400], 0, '请输入笔记内容', 200);
        }
        if (mb_strlen($data['note_description']) > 100) {
            return $this->parseToData(['error_code' => 403], 0, '内容最多100个字符', 200);
        }
        $i = M('ZyNote')->add($data);
        if ($i) {
            //更改套餐或课程的总提问数
            if (intval($this->data['kztype']) == 1 || intval($this->data['kztype']) == 6) {
                $_data['video_note_count'] = array('exp', '`video_note_count` + 1');
                //课程
                M('ZyVideo')->where(array('id' => array('eq', $data['oid'])))->save($_data);
            } else {
                $_data['album_note_count'] = array('exp', '`album_note_count` + 1');
                //套餐
                M('Album')->where(array('id' => array('eq', $data['oid'])))->save($_data);
            }
            //session('mzaddnote'.$data['oid'].$data['type'],time()+180);
            $credit = M('credit_setting')->where(array('id' => 6, 'is_open' => 1))->field('id,name,score,count')->find();
            if ($credit['score'] > 0) {
                $type = 6;
                $note = '课程笔记获得的积分';
            }
            model('Credit')->addUserCreditRule($this->mid, $type, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            return $this->parseToData([], 1, '添加笔记成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '添加笔记失败,请重试', 200);
        }
    }

    //加载我购买点的课程
    public function getMyVideoList()
    {
        $uid = intval($this->data['uid']) ? intval($this->data['uid']) : $this->mid;
        // 拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';
        $otablename = C('DB_PREFIX') . 'zy_order_course';
        // 拼接字段
        $fields = '';
        $fields .= "{$otablename}.`learn_status`,{$otablename}.`uid`,{$otablename}.`id` as `oid`,{$otablename}.`time_limit`,{$otablename}.`course_hour_id`,";
        $fields .= "{$vtablename}.`video_title`,{$vtablename}.`video_category`,{$vtablename}.`id`,{$vtablename}.`video_intro`,{$vtablename}.video_score,";
        $fields .= "{$vtablename}.`cover`,{$vtablename}.`teacher_id`,{$vtablename}.video_order_count,{$vtablename}.t_price,";
        $fields .= "{$vtablename}.`video_order_count_mark`"; // ,{$vtablename}.`video_address`
        // 不是通过套餐购买的
        $where = "{$otablename}.`is_del`=0 and {$otablename}.`uid`={$uid} AND {$otablename}.pay_status = 3 AND $vtablename.type= 1";

        $data = M('zy_order_course')->join("{$vtablename} on {$otablename}.`video_id`={$vtablename}.`id`")->where($where)->field($fields)->findPage($this->count);
        foreach ($data['data'] as &$val) {
            $val['price']         = $val['t_price']; //getPrice ( $val, $this->mid ); // 计算价格
            $val['cover']         = $val['imageurl']         = getCover($val['cover'], 280, 160);
            $val['type']          = 1;
            $val['video_score']   = round($val['video_score'] / 20); // 四舍五入
            $val['teacher_name']  = D('ZyTeacher', 'classroom')->where(['id' => $val['teacher_id']])->getField('name') ?: '';
            $val['buy_count']     = (int) D('ZyOrderCourse', 'course')->where(array('video_id' => $val['id']))->count();
            $val['section_count'] = (int) M('zy_video_section')->where(['vid' => $val['id'], 'pid' => ['neq', 0]])->count();
            $val['time_limit']    = ($val['term'] == 0) ? "永久有效" : "有效期至：" . date('Y年m月d日', $val['time_limit']);
            $hid                  = intval($val['course_hour_id']);
            if ($hid) {
                $re                       = M('zy_video_section')->where(['zy_video_section_id' => $hid])->field('title,course_hour_price')->find();
                $val['course_hour_name']  = $re['title'];
                $val['course_hour_price'] = $re['course_hour_price'];
            }
        }
        unset($val);
        $data = $data['data'] ? $data['data'] : [];
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    //获取我的授课（讲师）
    public function getTeacherVideoList()
    {
        $uid = intval($this->data['uid']) ? intval($this->data['uid']) : $this->mid;
        if (!is_teacher($uid)) {
            return $this->parseToData(['error_code' => 409], 0, '请先成为讲师', 200);
        }
        $teacher_id     = M('zy_teacher')->where('uid = ' . $uid)->getField('id');
        $map['_string'] = " uid = {$uid} OR teacher_id = $teacher_id";
        $map['is_del']  = 0;
        $map['type']    = 1;
        $fields         = 'id,video_title,t_price,cover,video_order_count,video_order_count_mark,video_collect_count';
        $data           = M('zy_video')->where($map)->field($fields)->order('utime desc')->findPage($this->count);
        foreach ($data['data'] as &$val) {
            $val['price']         = $val['t_price'];
            $val['imageurl']      = getAttachUrlByAttachId($val['cover']);
            $val['type']          = 1;
            $val['buy_count']     = (int) D('ZyOrderCourse', 'course')->where(array('video_id' => $val['id']))->count();
            $val['section_count'] = (int) M('zy_video_section')->where(['vid' => $val['id'], 'pid' => ['neq', 0]])->count();
        }
        unset($val);
        $data = $data['data'] ? $data['data'] : [];
        return $this->parseToData($data, 1, '获取成功', 200);
    }

    // 我收藏的课程
    public function getCollectVideoList()
    {
        //获取购物车参数
        //$vms = D('ZyVideoMerge', 'classroom')->getList($this->mid, session_id());
        //获取已购买课程id
        // $buyVideos = D('zyOrder', 'classroom')->where("`uid`=" . $this->mid . " AND `is_del`=0")->field('video_id')->select();
        // foreach ($buyVideos as $key => $val) {
        //     $buyVideos[$key] = $val['video_id'];
        // }
        $limit = 9;

        $uid = intval($this->mid);
        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';
        $ctablename = C('DB_PREFIX') . 'zy_collection';

        $fields = '';
        $fields .= "{$ctablename}.`uid`,{$ctablename}.`collection_id` as `cid`,";

        $fields .= "{$vtablename}.*";
        //拼接条件
        $where = "{$ctablename}.`source_table_name`='zy_video' and {$ctablename}.`uid`={$uid}";
        if (isset($this->data['type']) && in_array($this->type, [1, 2])) {
            $where .= " AND {$vtablename}.type = {$this->type}";
        }
        $where .= " AND {$vtablename}.is_del = 0";
        //取数据
        $data = M('ZyCollection')->join("{$vtablename} on {$ctablename}.`source_id`={$vtablename}.`id`")->where($where)->field($fields)->limit($this->_limit())->select();
        //循环计算课程价格
        foreach ($data as &$val) {
            $val['price']       = getPrice($val, $this->mid);
            $val['imageurl']    = getCover($val['cover'], 280, 160);
            $val['video_score'] = round($val['video_score'] / 20); // 四舍五入
            $val['iscollect']   = 1;
            if ($this->open_school) {
                $val['school_info'] = D('School', 'school')->getSchoolInfoById($val['mhm_id']);
            }
            $val['live_id']       = $val['id'];
            $val['teacher_name']  = D('ZyTeacher', 'classroom')->where(['id' => $val['teacher_id']])->getField('name') ?: '';
            $val['buy_count']     = (int) D('ZyOrderCourse', 'course')->where(array('video_id' => $val['id']))->count();
            $val['section_count'] = (int) M('zy_video_section')->where(['vid' => $val['id'], 'pid' => ['neq', 0]])->count();
        }
        unset($val);
        $data = $data ?: [];

        return $this->parseToData($data, 1, '获取成功', 200);
    }

    /**
     * 删除操作
     * 1:购买的;2:收藏的;3：上传的---审核中;4:上传的---已发布
     * @param int $return
     * @return void|array
     */
    public function delalbum()
    {
        $id    = intval($this->data['id']);
        $type  = intval($this->data['type']);
        $rtype = intval($this->data['rtype']);

        if ($rtype == 1) {
            return $this->delbuyalandvi($id, $type);
        } else if ($rtype == 2) {
            return $this->delcollectalandvi($id, $type);
        } else if ($rtype == 3) {
            return $this->delalbumorvideo($id, $type);
        } else if ($rtype == 4) {
            return $this->delalbumorvideo($id, $type);
        }
    }

    /**
     * 删除购买的套餐和课程 <--type   1:课程;2:套餐;-->
     * @param int $return
     * @return void|array
     */
    private function delbuyalandvi($id, $type)
    {
        $map['id']      = array('eq', $id);
        $data['is_del'] = 1;
        if ($type == 1) {
            $i = M('ZyOrder')->where($map)->save($data);
        } else {
            $i = M('ZyOrderAlbum')->where($map)->save($data);
        }
        if ($i === false) {
            return $this->parseToData(['error_code' => 409], 0, '删除失败', 200);
        } else {
            return $this->parseToData(['id' => $id], 1, '删除成功', 200);
        }
    }

    /**
     * 添加笔记、提问的评论
     * type 1:提问,2:点评,3:笔记
     * @return void
     */
    public function tongwen()
    {
        $types = array(
            1 => 'ZyQuestion',
            2 => 'ZyReview',
            3 => 'ZyNote',
        );
        if (!$this->mid) {
            return $this->parseToData(['error_code' => 401], 0, '请登录后操作', 200);
        }
        $rid    = intval($this->data['rid']);
        $type   = intval($this->data['type']);
        $stable = $types[$type];
        // 是否已经点击过
        $log = array('uid' => $this->mid, 'source_id' => $rid, 'source_table_name' => $stable);
        if (M('zan_logs')->where($log)->count() > 0) {
            $num = '-1';
            M('zan_logs')->where($log)->delete();
        } else {
            $num          = '+1';
            $log['ctime'] = time();
            M('zan_logs')->add($log);
        }
        if ($type == 1) {
            $data['qst_help_count'] = array('exp', 'qst_help_count' . $num);
        } else {
            $data['note_help_count'] = array('exp', 'note_help_count' . $num);
        }
        $i = M($stable)->where(array('id' => array('eq', $rid)))->save($data);
        if ($i) {
            //查出被评论人的uid和内容
            $finfo = M($stable)->where(array('id' => array('eq', $rid)))->find();
            if (empty($reply_id)) {
                $fid = $finfo['uid'];
            } else {
                $fid = $reply_id;
            }
            model('Message')->doCommentmsg($this->mid, $fid, $finfo['id'], 0, 'zy_question', 0, mStr($finfo['qst_description'], 30), $content);
            return $this->parseToData(['rid' => $rid], 1, '操作成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '操作失败', 200);
        }
    }

    /**
     * classroom/Public/collect
     * 收藏功能
     * 套餐收藏/课程收藏/提问收藏/笔记收藏/点评收藏
     *  1=>'album',//套餐收藏
     *    2=>'zy_video',//课程收藏
     * @param int $type 0:取消收藏;1:收藏;
     * @return bool
     */
    public function collect()
    {
        $zyCollectionMod = D('ZyCollection', 'classroom');
        $type            = intval($this->data['type']); //0:取消收藏;1:收藏;
        $sctype          = intval($this->data['sctype']); //套餐收藏/课程收藏/提问收藏/笔记收藏/点评收藏/线下课收藏
        $source_id       = intval($this->data['source_id']); //资源ID
        if ($sctype <= 0) {
            return $this->parseToData(['error_code' => 404], 0, '收藏资源错误', 200);
        }
        $uid                       = $this->data['uid'] ?: $this->mid;
        $data['uid']               = intval($uid);
        $data['source_id']         = intval($source_id);
        $data['source_table_name'] = $zyCollectionMod->_collType[$sctype];
        $data['ctime']             = time();
        if ($type) {
            $i = $zyCollectionMod->addcollection($data);
            if ($i === false) {
                return $this->parseToData(['error_code' => 409], 0, $zyCollectionMod->getError(), 200);
            } else {
                //操作积分
                $video_type = M('ZyVideo')->where(array('id' => $source_id))->getField('type');
                if ($video_type == 1) {
                    model('Credit')->getCreditInfo($uid, 3);
                } else {
                    model('Credit')->getCreditInfo($uid, 11);
                }
                return $this->parseToData(['source_id' => $source_id], 1, '收藏成功', 200);
            }
        } else {
            $i = $zyCollectionMod->delcollection($data['source_id'], $data['source_table_name'], $data['uid']);
            if ($i === false) {
                return $this->parseToData(['error_code' => 409], 0, $zyCollectionMod->getError(), 200);
            } else {
                //操作积分
                $video_type = M('ZyVideo')->where(array('id' => $source_id))->getField('type');
                if ($video_type == 1) {
                    model('Credit')->getCreditInfo($uid, 49);
                } else {
                    model('Credit')->getCreditInfo($uid, 50);
                }
                return $this->parseToData(['error_code' => 409], 1, '取消收藏成功', 200);
            }
        }
    }

    /**
     * 购物车批量付款
     * course.buyVideo
     */
    public function buyVideos()
    {
        $post = $this->data;
        $vid  = $post['vids']; // 课程id
        $uid  = $this->mid;
        $cid  = (int) $this->coupon_id ?: 0;
        if (empty($vid)) {
            return $this->parseToData(['error_code' => 400], 0, '请选择要购买的点播课程', 200);
        }
        // 课程不存在处理
        $video = D('ZyVideo', 'course')->getVideoById($vid);
        if (!$video) {
            return $this->parseToData(['error_code' => 404], 0, '购买的点播课程不存在', 200);
        } else {
            $mz_price    = getPrice($video, $uid, true, true);
            $video_title = $video['video_title'];
        }
        // 已购买处理
        $is_buy = D('ZyOrderCourse', 'course')->isBuyVideo($uid, $vid);
        if ($is_buy) {
            return $this->parseToData(['error_code' => 409], 0, '该课程你已经购买,无需重复购买', 200);
        }
        // 课程价格<=0（若拼团价为0，此时不能为单独购买），免费，课程为用户本身创建（机构管理员、讲师、管理员）时直接加入订单
        if (($mz_price['price'] <= 0 && $post['asb'] != 'asb_one') || $video['is_charge'] == 1 || $video['uid'] == $uid) {
            $order_id = $this->addOrder($video, $mz_price, [], 'video');
            if ($order_id) {
                $this->_sendMsgAndAddCredit($uid, $video_title, 2);
                return $this->parseToData((object) [], 1, '购买成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
            }
        } else {
            $total_price = 0;
            // 购买参数
            if ($post['asb'] && $post['asb'] != 'asb_one') {
                $ext_asb     = $this->dealWithAssembleOrder($post['asb'], $vid);
                $ext_data    = [];
                $_price      = $post['asb'] == 'asb_ep' ? $mz_price['eprice'] : $mz_price['eoPrice'];
                $total_price = round($_price, 2);
            } else {
                $ext_asb  = [];
                $ext_data = [];
                // 砍价成功使用$mz_price['price']，否则使用$mz_price['selPrice']
                $bgn         = M('zy_course_bargain')->join('b INNER JOIN ' . C('DB_PREFIX') . "zy_course_events e ON e.event_id=b.event_id AND e.course_id={$vid} AND e.course_type=1")->where(['b.sponsor_uid' => $uid, 'b.remain_nums' => 0, 'b.remain_price' => 0])->find();
                $bgn_price   = $bgn ? $mz_price['price'] : $mz_price['selPrice'];
                $_price      = $post['asb'] == 'asb_one' ? $mz_price['selPrice'] : $bgn_price;
                $total_price = round($_price, 2);
                //同步更新过期的支付订单
                // D('Coupon', 'classroom')->checkOverdueOrder($uid);
                //使用优惠券
                if ($cid) {
                    $total_price = $this->useCoupon($cid, $total_price);
                    if ($total_price === 0) {
                        $coupon_id = M('coupon_user')->where(['id' => $cid])->getField('cid');
                        $res       = D('ZyVideo', 'course')->addOrder($vid, 'zy_live', $coupon_id);
                        if ($res) {
                            $this->_sendMsgAndAddCredit($uid, $video_title, 2);
                            return $this->parseToData((object) [], 1, '购买成功', 200);
                        } else {
                            return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
                        }
                    }
                    $ext_data = [
                        'coupon_id' => $cid,
                        'dis_type'  => $this->coupon['type'],
                        'price'     => $total_price,
                    ];
                }
            }
            $order = D('ZyService', 'classroom')->buyOnlineVideo($uid, $vid, $ext_data, [], $ext_asb);
            if ($order === true) {
                $pay_pass_num = thirdpartyOrderNum();
                //测试实际记录金额
                $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
                if ($tpay_switch['tpay_switch'] && $this->pay_for != 'lcnpay') {
                    $total_price = '0.01';
                }
                //购买订单生成成功
                $pay_id = D('ZyRecharge', 'classroom')->addRechange(array(
                    'uid'          => $uid,
                    'type'         => 1,
                    'money'        => $total_price,
                    'note'         => "{$this->site['site_keyword']}在线教育-购买课程：{$video_title}",
                    'pay_type'     => $this->pay_for == 'wxpay' ? 'app_wxpay' : $this->pay_for,
                    'pay_pass_num' => $pay_pass_num,
                ));
                if (!$pay_id) {
                    return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);
                }
                if (!in_array($this->pay_for, ['alipay', 'wxpay', 'lcnpay'])) {
                    return $this->parseToData(['error_code' => 409], 0, '支付方式错误', 200);
                }
                $payda = [
                    'vid'          => $vid,
                    'total_fee'    => $total_price,
                    'out_trade_no' => $pay_pass_num,
                    'vtype'        => 'zy_video',
                    'subject'      => "{$this->site['site_keyword']}在线教育-购买点播课程：{$video_title}",
                    'coupon_id'    => $cid,
                ];
                switch ($this->pay_for) {
                    case "alipay":
                        $pay_data['alipay'] = $this->alipay($payda, 'video');
                        break;
                    case "wxpay":
                        $payda['total_fee'] = $total_price * 100;
                        $pay_data['wxpay']  = $this->wxpay($payda, 'video');
                        break;
                    case "lcnpay":
                        $payda['subject'] = "购买点播课程：{$video_title}";
                        $res              = $this->lcnpay($payda, 'video');
                        if ($res === true) {
                            $this->_sendMsgAndAddCredit($uid, $video_title, 2);
                            return $this->parseToData((object) [], 1, '购买成功', 200);
                        } else {
                            return $this->parseToData(['error_code' => 409], 0, $res, 200);
                        }
                        break;
                }
                $pay_data['is_free'] = 0;
                return $this->parseToData($pay_data, 1, '请继续支付', 200);
            } else {
                $msg = [
                    1 => "该课程你不需要购买",
                    2 => "找不到课程",
                    4 => "创建订单失败",
                    5 => "平台分成比例不存在",
                    6 => "课程不属于机构",
                    7 => "该课程机构不存在",
                    8 => "该课程讲师不存在",
                    9 => "添加分成明细失败",
                ];
                return $this->parseToData(['error_code' => 409], 0, $msg[$order], 200);
            }
            return $this->parseToData(['error_code' => 409], 0, '订单生成失败，请重新尝试', 200);
        }
    }
    /**
     * 购买单独课时
     */
    public function buyCourseHourById()
    {
        $post  = $this->data;
        $vid   = $post['vid']; // 课程id
        $sid   = $post['sid']; // 课时id
        $vtype = $post['vtype']; // 1为点播、2为直播
        $uid   = $this->mid;

        $video_title = mStr(M('zy_video')->where(['id' => $vid])->getField('video_title'), 25);
        if ($vtype == 1) {
            $vtype         = 'zy_video';
            $section_title = mStr(M('zy_video_section')->where(['zy_video_section_id' => $sid])->getField('title'), 25);
            $order         = D('ZyService', 'classroom')->buyOnlineVideoHour(intval($this->mid), $vid, $sid);
            $price         = M('zy_video_section')->where(['zy_video_section_id' => $sid])->getField('course_hour_price');
        } else {
            $vtype         = 'zy_live';
            $section_title = mStr(M('zy_live_thirdparty')->where(['id' => $sid])->getField('subject'), 25);
            $order         = D('ZyService', 'classroom')->buyOnlineLiveHour(intval($this->mid), $vid, $sid);
            $price         = M('zy_live_thirdparty')->where(['id' => $sid])->getField('course_hour_price');
        }

        //需要付费
        if ($order === 2) {
            return $this->parseToData(['error_code' => 409], 0, '课程已经下架', 200);
        }
        if ($order === true) {
            $pay_pass_num = thirdpartyOrderNum();
            //测试实际记录金额
            $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
            if ($tpay_switch['tpay_switch'] && $this->pay_for != 'lcnpay') {
                $price = '0.01';
            }
            //购买订单生成成功
            $note   = "{$this->site['site_keyword']}在线教育-购买课时：{$video_title}——{$section_title}";
            $pay_id = D('ZyRecharge', 'classroom')->addRechange(array(
                'uid'          => $this->mid,
                'type'         => 1,
                'money'        => $price,
                'note'         => $note,
                'pay_type'     => $this->pay_for == 'wxpay' ? 'app_wxpay' : $this->pay_for,
                'pay_pass_num' => $pay_pass_num,
            ));
            if (!$pay_id) {
                return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);
            }
            if (!in_array($this->pay_for, ['alipay', 'wxpay', 'lcnpay'])) {
                return $this->parseToData(['error_code' => 409], 0, '支付方式错误', 200);
            }
            $payda = [
                'vid'          => $vid,
                'sid'          => $sid,
                'total_fee'    => $price,
                'out_trade_no' => $pay_pass_num,
                'vtype'        => $vtype,
                'subject'      => $note,
            ];
            $vt    = [1 => 'video', 2 => 'live'][$vtype];
            $cs_id = [1 => 2, 2 => 10][$vtype];
            switch ($this->pay_for) {
                case "alipay":
                    $pay_data['alipay'] = $this->alipay($payda, $vt);
                    break;
                case "wxpay":
                    $payda['total_fee'] = $price * 100;
                    $pay_data['wxpay']  = $this->wxpay($payda, $vt);
                    break;
                case "lcnpay":
                    $payda['subject'] = "购买课时：{$video_title}——{$section_title}";
                    $res              = $this->lcnpay($payda, $vt);
                    if ($res === true) {
                        $this->_sendMsgAndAddCredit($uid, $video_title, $cs_id, $vtype, $section_title);
                        return $this->parseToData((object) [], 1, '购买成功', 200);
                    } else {
                        return $this->parseToData(['error_code' => 409], 0, $res, 200);
                    }
                    break;
            }
            $pay_data['is_free'] = 0;
            return $this->parseToData($pay_data, 1, '请继续支付', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '订单生成失败', 200);

    }

    /**
     * 处理拼团（订单生成）
     */
    protected function dealWithAssembleOrder($asb, $vid)
    {
        $ext_asb = [];
        if ($asb) {
            if ($asb == 'asb_ep') {
                // 开团
                $event    = D('ZyCourseEvents', 'classroom')->isNowEvent(1, $vid, '*');
                $ext_data = json_decode($event['ext_data'], true);
                if ($event) {
                    $data = [
                        'uid'         => $this->mid,
                        'event_id'    => $event['event_id'],
                        'eprice'      => $event['event_price'],
                        'oprice'      => $event['event_price_other'],
                        'total_count' => $ext_data['num'],
                        'join_count'  => 1,
                        'ctime'       => time(),
                        'ltime'       => $ext_data['ltime'] * 3600 + time(),
                        'status'      => 0,
                    ];
                    $asb_id  = M('zy_assemble')->add($data);
                    $ext_asb = ['type' => 'asb_ep', 'id' => $asb_id];
                } else {
                    return $this->parseToData(['error_code' => 404], 0, '活动信息错误', 200);
                }
            } elseif ($asb != 'asb_one') {
                // 加团
                $asb_data = M('zy_assemble')->where(['id' => $asb, 'status' => 1])->find();
                if ($asb_data) {
                    $map = [
                        'uid'      => $this->mid,
                        'asb_id'   => $asb_data['id'],
                        'event_id' => $asb_data['event_id'],
                    ];
                    $re = M('zy_assemble_data')->where($map)->getField('id');
                    if ($re) {
                        $data = [
                            'ctime'  => time(),
                            'status' => 0,
                        ];
                        M('zy_assemble_data')->where(['id' => $re])->save($data);
                    } else {
                        $data          = $map;
                        $data['ctime'] = time();
                        M('zy_assemble_data')->add($data);
                    }
                    $ext_asb = ['type' => 'asb_epo', 'id' => $asb];
                } else {
                    return $this->parseToData(['error_code' => 404], 0, '活动信息错误', 200);
                }
            } else {
                $ext_asb = ['type' => 'asb_one', 'id' => 0];
            }
        }

        return $ext_asb;
    }

    /**
     * 发送站内信及增加积分
     */
    private function _sendMsgAndAddCredit($uid, $video_title, $cs_id, $vtype, $section_title = '')
    {
        $vt_title     = [1 => '点播', 2 => '直播', 3 => '线下课'][$vtype];
        $name         = $section_title ? '课时' : '课程';
        $s['uid']     = $uid;
        $s['is_read'] = 0;
        $s['title']   = "成功购买{$vt_title}{$name}";
        $s['body']    = "成功购买{$vt_title}{$name}：" . trim($video_title, ",");
        $section && $s['body'] .= "——{$section_title}";
        $s['ctime'] = time();
        model('Notify')->sendMessage($s);
        if (!$section_title) {
            //操作积分
            model('Credit')->getCreditInfo($uid, $cs_id);
        }
    }

    private function addOrder($video, $prices, $ext_data, $type)
    {
        //查询教师用户uid
        $teacher_uid = M('zy_teacher')->where(array('id' => $video['teacher_id']))->getField('uid');
        $teacher_uid = M('user')->where(array('uid' => $teacher_uid))->getField('uid');
        $data        = array(
            'uid'          => $this->mid,
            'video_id'     => $video['course_id'],
            'price'        => $prices['price'],
            'learn_status' => 0,
            'ctime'        => time(),
            'is_del'       => 0,
            'pay_status'   => 3,
            'mhm_id'       => $video['mhm_id'],
        );
        if ($type == "video") {
            $data['muid']           = $teacher_uid;
            $data['old_price']      = $prices['oriPrice'];
            $data['discount']       = round($prices['oriPrice'] - $prices['price'], 2);
            $data['discount_type']  = 3;
            $data['order_album_id'] = 0;
            $data['order_type']     = 0;
            $data['term']           = $video['term'];
            $data['time_limit']     = $video['term'] ? time() + (86400 * floatval($video['term'])) : 0;

            $data['coupon_id'] = isset($ext_data['coupon_id']) ? intval($ext_data['coupon_id']) : 0;
            return M('zy_order_course')->add($data);
        } else {
            $data['tid'] = $video['teacher_id'];
            return M('zy_order_teacher')->add($data);
        }
    }

    /**
     * @name 获取资源信息
     */
    protected function getSourceInfo($source_id = 0)
    {
        $info = [];
        //课程订单
        $info = D('ZyVideo', 'course')->where(['id' => $source_id])->find();
        if ($info) {
            // 处理数据
            $info['video_score']         = round($info['video_score'] / 20); // 四舍五入
            $info['vip_level']           = intval($info['vip_level']);
            $info['reviewCount']         = D('ZyReview', 'classroom')->getReviewCount(1, intval($info['id']));
            $info['video_title']         = $info['video_title'];
            $info['video_intro']         = $info['video_intro'];
            $info['video_category_name'] = getCategoryName($info['video_category'], true);
            $info['cover']               = getCover($info['cover'], 280, 160);
            $info['iscollect']           = D('ZyCollection', 'classroom')->isCollect($info['id'], 'zy_video', intval($this->mid));
            $info['follower_count']      = (int) D('ZyCollection', 'classroom')->where(['source_table_name' => 'zy_video', 'source_id' => $source_id])->count() ?: 0;
            $info['mz_price']            = getPrice($info, $this->mid, true, true);
            $info['isSufficient']        = D('ZyLearnc', 'classroom')->isSufficient($this->mid, $info['mz_price']['price']);
            $info['isGetResource']       = isGetResource(1, $info['id'], array(
                'video',
                'upload',
                'note',
                'question',
            ));
            $info['isBuy']       = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $source_id);
            $info['is_play_all'] = ($info['isBuy'] || floatval($info['mz_price']['price']) <= 0) ? 1 : 0;
            if ($this->open_school) {
                $info['school_info'] = D('School', 'school')->getSchoolInfoById($info['mhm_id']);
            }
        }
        return $info;
    }
    /**
     * @name 使用优惠券
     */
    private function useCoupon($coupon_id, $price)
    {
        if ($coupon_id && $price) {
            //检测优惠券是否可以使用
            $coupon = D('Coupon', 'classroom')->canUse($coupon_id, $this->mid);
            if (!$coupon) {
                $this->error = '该优惠券已经无法使用';
                return false;
            }
            $this->coupon = $coupon;
            //优惠券类型是否符合
            if (!in_array($coupon['type'], [1, 2, 5])) {
                $this->error = '该优惠券不能用于购买课程';
                return false;
            }
            switch ($coupon['type']) {
                case "1":
                    //价格低于门槛价 || 至少支付0.01
                    if ($coupon['maxprice'] != '0.00' && $price < $coupon['maxprice']) {
                        $this->error = '该优惠券需要满' . $coupon['maxprice'] . '元才能使用';
                        return false;
                    }
                    if ($price <= $coupon['price']) {
                        $this->error = '所支付的金额不满足使用优惠券条件';
                        return false;
                    }
                    $price = round($price - $coupon['price'], 2);
                    break;
                case "2":
                    $price = $price * $coupon['discount'] / 10;
                    break;
                case "5":
                    $price = 0;
                    break;
                default:
                    break;
            }
            //使用优惠券
            //if(M('coupon_user')->where(['id'=>$coupon_id])->setField('status',1)){
            return $price;
            //}
        }
        $this->error = '使用优惠券失败,请重新尝试';
        return false;
    }
    //根据内容搜索课程
    public function strSearch()
    {
        $str       = t($this->data['str']); //获取要搜索的内容
        $videolist = $this->video->where("( ( `video_title` LIKE '%{$str}%' ) OR  ( `video_intro` LIKE '%$str%' ) ) and `is_del` =0 and `is_activity`=1")->order('ctime DESC')->limit($this->_limit())->select();
        // 计算价格
        foreach ($videolist as &$value) {
            $value['price']    = getPrice($value, $this->mid, true, false);
            $value['imageurl'] = getCover($value['cover'], 280, 160);
        }
        unset($value);
        return $this->parseToData($videolist ?: [], 1, '获取成功', 200);
    }
    //根据标签搜索课程
    public function tagSearch()
    {
        $tagid                 = intval($this->data['tagid']); //获取标签id
        $where['video_tag_id'] = array('like', '%' . $tagid . '%');
        $where['is_del']       = 0;
        $videolist             = $this->video->where($where)->order('ctime DESC')->limit($this->_limit())->select();
        foreach ($videolist as &$value) {
            $value['price']    = getPrice($value, $this->mid, true, false);
            $value['imageurl'] = getCover($value['cover'], 280, 160);
        }
        unset($value);
        return $this->parseToData($videolist ?: [], 1, '获取成功', 200);
    }

    //获取免费试看时间
    public function getFreeTime()
    {
        return $this->parseToData(['video_free_time' => intval(getAppConfig("video_free_time"))], 1, '获取成功', 200);
    }
    /**
     * @name 获取指定课程某用户可用的优惠券
     */
    public function getCanUseCouponList()
    {
        $id             = intval($this->data['id']);
        $video_mod      = D('ZyVideo', 'course');
        $video_mod->mid = $this->mid;
        $list           = $video_mod->getCanuseCouponList($id, $this->canot);
        return $this->parseToData($list ?: [], 1, '获取成功', 200);
    }

    /**
     *购买线下课
     */
    public function buyLineClass()
    {
        $post = $this->data;
        $vid  = $post['vids']; // 课程id
        $uid  = $this->mid;
        if (empty($vid)) {
            return $this->parseToData(['error_code' => 400], 0, '请选择要购买的线下课程', 200);
        }
        // 课程不存在处理
        $avideos = D('ZyLineClass', 'course')->getLineclassById($vid);
        if (!$avideos) {
            return $this->parseToData(['error_code' => 404], 0, '购买的线下课程不存在', 200);
        } else {
            $mz_price    = $avideos['price']    = getPrice($avideos, $uid, true, true, 4);
            $video_title = $avideos['course_name'];
        }
        // 已购买处理
        $pay_status = (int) M('zy_order_teacher')->where(array('uid' => intval($uid), 'video_id' => $val))->getField('pay_status');
        if ($pay_status === 3) {
            return $this->parseToData(['error_code' => 409], 0, '该线下课程你已经购买,无需重复购买', 200);
        }
        //判断是否为该用户的线下课程
        $teacher_id  = M('zy_teacher_course')->where('course_id=' . $vid)->getField('teacher_id');
        $teacher_uid = M('zy_teacher')->where('id=' . $teacher_id)->getField('uid');
        if ($uid == $teacher_uid) {
            return $this->parseToData(['error_code' => 409], 0, '该课程不需要您购买', 200);
        }

        if ($mz_price['price'] <= 0 || $avideos['is_charge'] == 1 || $avideos['uid'] == $uid) {
            $order_id = $this->addOrder($avideos, $mz_price, [], 'teacher');
            if ($order_id) {
                $this->_sendMsgAndAddCredit($uid, $video_title, 30, 3);
                return $this->parseToData((object) [], 1, '购买成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '购买失败', 200);
            }
        } else {
            $total_price = round($mz_price['price'], 2);
            $order       = D('ZyService', 'classroom')->buyOnlineTeacher(intval($uid), $vid);
            if ($order === true) {
                $pay_pass_num = thirdpartyOrderNum();
                //测试实际记录金额
                $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
                if ($tpay_switch['tpay_switch'] && $this->pay_for != 'lcnpay') {
                    $total_price = '0.01';
                }
                //购买订单生成成功
                $pay_id = D('ZyRecharge', 'classroom')->addRechange(array(
                    'uid'          => $uid,
                    'type'         => 1,
                    'money'        => $total_price,
                    'note'         => "购买课程:{$video_title}",
                    'pay_type'     => $this->pay_for == 'wxpay' ? 'app_wxpay' : $this->pay_for,
                    'pay_pass_num' => $pay_pass_num,
                ));
                if (!$pay_id) {
                    return $this->parseToData(['error_code' => 403], 0, '操作异常', 403);
                }
                if (!in_array($this->pay_for, ['alipay', 'wxpay', 'lcnpay'])) {
                    return $this->parseToData(['error_code' => 409], 0, '支付方式错误', 200);
                }
                $payda = [
                    'vid'          => $vid,
                    'total_fee'    => $total_price,
                    'out_trade_no' => $pay_pass_num,
                    'vtype'        => 'zy_line_course',
                    'subject'      => "购买课程:{$video_title}",
                    'coupon_id'    => $cid,
                ];
                switch ($this->pay_for) {
                    case "alipay":
                        $pay_data['alipay'] = $this->alipay($payda, "video");
                        break;
                    case "wxpay":
                        $payda['total_fee'] = $total_price * 100;
                        $pay_data['wxpay']  = $this->wxpay($payda, 'video');
                        break;
                    case "lcnpay":
                        $res = $this->lcnpay($payda, 'video');
                        if ($res === true) {
                            $this->_sendMsgAndAddCredit($uid, $video_title);
                            return $this->parseToData((object) [], 1, '购买成功', 200);
                        } else {
                            return $this->parseToData(['error_code' => 409], 0, $res, 200);
                        }
                        break;
                }
                $pay_data['is_free'] = 0;
                return $this->parseToData($pay_data, 1, '请继续支付', 200);
            }
            return $this->parseToData(['error_code' => 409], 0, '订单生成失败,请重新尝试', 200);
        }
    }

    /**
     * 获取优惠券信息
     */
    public function getExchangeCard()
    {
        $code               = t($this->coupon_code);
        $sid                = intval($this->mhm_id);
        $map['code']        = $code;
        $map['sid']         = $sid;
        $map['coupon_type'] = 1;
        //$map['video_id'] = intval($this->data['vid']);
        $coupon = D('Coupon', 'classroom')->where($map)->find();
        $event  = $this->event;
        if ($coupon) {
            // 如果是活动，但不是课程卡
            if ($event && $coupon['type'] != 5) {
                return $this->parseToData(['error_code' => 409], 0, '该实体卡不满足使用条件，请更换', 200);
            }
            if ($coupon['type'] == 1 && $coupon['maxprice'] > t($this->price)) {
                return $this->parseToData(['error_code' => 409], 0, '该实体卡不满足使用条件，请更换', 200);
            }
            if ($coupon['type'] == 5 && $coupon['video_id'] != intval($this->vid)) {
                return $this->parseToData(['error_code' => 409], 0, '该实体卡不满足使用条件，请更换', 200);
            }
            $couponUserId = M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $coupon['id'], 'status' => 0, 'is_del' => 0, 'etime' => ['gt', time()]))->getField('id');
            if (!$couponUserId) {
                $res = D('Coupon', 'classroom')->grantCouponByCode($code);
            } else {
                $res = 'true';
            }
            if ($res == 'true') {
                $coupon['coupon_id'] = M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $coupon['id']))->getField('id');
                return $this->parseToData($coupon, 1, '获取成功', 200);
            } else {
                return $this->parseToData(['error_code' => 409], 0, '此卡不能用于该课程', 200);
            }
        } else {
            return $this->parseToData(['error_code' => 409], 0, '此卡不能用于该课程', 200);
        }
    }

    /*
     * 取消使用优惠券
     */
    public function cancelExchangeCard()
    {
        $map['code']    = t($this->coupon_code);
        $map['sid']     = intval($this->mhm_id);
        $data['status'] = 1;
        $result         = D('Coupon', 'classroom')->where($map)->save($data);
        if ($result) {
            $coupon_id = D('Coupon', 'classroom')->where($map)->getField('id');
            $res       = M('coupon_user')->where(array('uid' => $this->mid, 'cid' => $coupon_id))->delete();
        }
        if ($res) {
            return $this->parseToData([], 1, '取消成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '取消失败,请重新尝试', 200);
        }
    }

    /**
     * 获取分享链接
     * @return array
     */
    public function getShareUrl()
    {
        $share_data['type'] = $this->type;
        $share_data['vid']  = $this->vid;
        $share_data['uid']  = $this->mid;

        if ($share_data['uid']) {
            $share_str = urlencode(jiami(json_encode($share_data)));
            if ($share_data['type'] == 0) {
                $share_url = U('course/Video/view', array('id' => $share_data['vid'], 'code' => $share_str));
            } else if ($share_data['type'] == 1) {
                $share_url = U('course/Album/view', array('id' => $share_data['vid'], 'code' => $share_str));
            } else if ($share_data['type'] == 2) {
                $share_url = U('live/Index/view', array('id' => $share_data['vid'], 'code' => $share_str));
            } else if ($share_data['type'] == 3) {
                $share_url = U('course/LineClass/view', array('id' => $share_data['vid'], 'code' => $share_str));
            }
        } else {
            if ($share_data['type'] == 0) {
                $share_url = U('course/Video/view', array('id' => $share_data['vid']));
            } else if ($share_data['type'] == 1) {
                $share_url = U('course/Album/view', array('id' => $share_data['vid']));
            } else if ($share_data['type'] == 2) {
                $share_url = U('live/Index/view', array('id' => $share_data['vid']));
            } else if ($share_data['type'] == 3) {
                $share_url = U('course/LineClass/view', array('id' => $share_data['vid']));
            }
        }

        return $this->parseToData(['share_url' => $share_url], 1, '获取成功', 200);
    }

    /*
     *  获取评论开关配置
     * @return status 1=开启 0=关闭
     */
    public function reviewConf()
    {
        $reviewConf = model('Xdata')->get('admin_Config:commentSwitch');
        return $this->parseToData($reviewConf, 1, '评论开关配置获取成功', 200);
    }

    /*
     *  获取小程序支付参数
     */
    public function getWxOrder()
    {
        $uid = intval($this->mid);
        $vid = intval($this->vid);
        $sid = intval($this->sid) ?: 0;

        $total_fee = $this->total_fee;
        $openid    = jiemi($this->open_id);

        // 创建订单 order_course
        if ($sid) {
            $order = D('ZyService', 'classroom')->buyOnlineVideoHour($uid, $vid, $sid);
        } else {
            $order = D('ZyService', 'classroom')->buyOnlineVideo($uid, $vid);
        }

        // 测试实际记录金额
        $tpay_switch = model('Xdata')->get("admin_Config:payConfig");
        if ($tpay_switch['tpay_switch']) {
            $total_fee = '0.01';
        }

        // 创建recharge
        $videoTitle   = D('ZyVideo', 'course')->getVideoTitleById($vid);
        $out_trade_no = thirdpartyOrderNum();
        $rechange     = [
            'uid'          => $this->mid,
            'type'         => 1,
            'money'        => $total_fee,
            'note'         => "{$this->site['site_keyword']}在线教育-购买课程：{$videoTitle}",
            'pay_type'     => 'xcx_wxpay',
            'pay_pass_num' => $out_trade_no,
        ];
        $createOrder = D('ZyRecharge', 'classroom')->addRechange($rechange);

        if ($createOrder && true === $order) {
            $attach = jiami(json_encode(['vid' => $this->vid, 'sid' => $this->sid, 'uid' => $this->mid]));
            // 统一下单
            $unifiedorder = model('WxMiniProgram')->unifiedOrder($openid, $out_trade_no, $total_fee, $videoTitle, $attach);
            // appid和mch_id不匹配
            if ($unifiedorder['return_code'] == 'FAIL') {
                return $this->parseToData([], 0, $unifiedorder['return_msg'], 200);
            }
            // 统一下单失败
            if (!$unifiedorder['nonce_str'] || !$unifiedorder['prepay_id']) {
                return $this->parseToData([], 0, '统一下单失败', 200);
            }

            $mini_program = model('Xdata')->get('admin_Config:miniProgram');
            $appid        = $mini_program['app_id'];
            $parameters   = [
                'appId'     => $appid, //小程序ID
                'timeStamp' => '' . time() . '', //时间戳
                // 'nonceStr'  => $nonceStr,                    //随机串
                'nonceStr'  => $unifiedorder['nonce_str'], //随机串
                'package'   => 'prepay_id=' . $unifiedorder['prepay_id'], //数据包
                'signType'  => 'MD5', //签名方式
            ];
            //签名
            $parameters['paySign'] = model('WxMiniProgram')->getSign($parameters);
            return $this->parseToData($parameters, 1, '获取成功', 200);
        } else {
            return $this->parseToData([], 0, '订单创建失败', 200);
        }
    }

    /*
     *  获取跑马灯信息
     * @return
     */
    public function getMarquee()
    {
        $marquee                         = model('Xdata')->get('admin_Config:marquee');
        $uname                           = '';
        $domain                          = '';
        $marquee['is_uname'] && $uname   = getUserName($this->mid);
        $marquee['is_domain'] && $domain = SITE_DOMAIN;
        $marquee['content']              = $marquee['content'] . " " . $uname . " " . $domain;
        $marquee['times']                = intval($marquee['times']);
        $marquee['show']                 = intval($marquee['show']);
        return $this->parseToData($marquee, 1, '获取成功', 200);
    }

    /**
     * 获取百度DOC阅读token
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-25
     * @return   [type]                         [description]
     */
    public function getBaiduDocReadToken()
    {
        // 获取数据库中的信息
        $video_data = M('zy_video_data')->where(['id' => $this->cid, 'status' => 1, 'is_del' => 0])->field(['videokey', 'video_address'])->find();
        if (!$video_data) {
            return $this->parseToData(['error_code' => 404], 0, '文档不存在', 200);
        }
        $doc = new DocService();

        $token = $doc->read($video_data['videokey']);
        if ($token && isset($token['documentId'])) {
            $extension       = substr(strrchr($video_data['video_address'], '.'), 1);
            $token['format'] = $extension ?: '';

            return $this->parseToData($token, 1, '获取成功', 200);
        }

        return $this->parseToData(['error_code' => 404], 0, '文档不存在', 200);
    }
}
