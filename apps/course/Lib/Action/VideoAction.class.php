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
 * 云课堂课程(视频)控制器
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class VideoAction extends CommonAction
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

	public function qt(){
    	
    	//题目类型
    	$mhm_id            = is_school($this->mid)?:0;
    	$clist              = M('exams_question_type')->where(['mhm_id'=>$mhm_id])->findAll();
    	
    	//所有搜索选项
    	$default_params = $_GET;
        unset($default_params['app'], $default_params['mod'], $default_params['act']);
        $this->assign('default_params', $default_params);
    	
    	//板块
    	$exams_module   = M('exams_module')->order("sort DESC")->findAll();
        $exams_module = array_column($exams_module, 'title', 'exams_module_id');
        $exams_module = $exams_module ? $exams_module + [-1=>'课时考试'] : [-1=>'课时考试'];
        ksort($exams_module);
        
        //分类
        $exams_subject=M('exams_subject')->findAll();
        
        $map=array();
        $_GET['search'] && $map['content'] = ['like', '%' . t($_GET['search']) . '%'];
        $_GET['cateId'] && $map['exams_question_type_id'] = $_GET['cateId'];
        $_GET['emId'] && $map['exams_module_id'] = $_GET['emId'];
        $_GET['esId'] && $map['exams_subject_id'] = $_GET['esId'];
        
        $qmodel=D('ExamsQuestion', 'exams');
        $list = $qmodel->getQuestionPageList($map,4,true);
        $this->assign('list',$list);
        if ($this->isAjax() && $this->is_wap) {
            $html         = $this->fetch('qt_w3g_ajax');
            $list['data'] = $html;
            echo json_encode($list);
            exit();
        }
        
//        echo '<textarea>';var_dump($list);echo '</textarea>';
        
    	$this->assign('exams_module',$exams_module);
    	
    	$this->assign('exams_subject',$exams_subject);
    	$this->assign('categ',$clist?$clist:array());
    	$this->assign('mid', $this->mid);
    	$this->display();
    }

    /**
     * 课程(视频)首页页面
     * @return void
     */
    public function index()
    {
        $cate_id = t($_GET['cateId']);
        if ($cate_id) {
            $cateId = array_values(array_filter(explode(",", $cate_id)));
            $title  = M("zy_currency_category")->where('zy_currency_category_id=' . end($cateId))->getField("title");
            $this->assign('title', $title);
        }
        // 获取分类筛选面板
        $subject_category = $this->category->getNaviCateList($cateId);
        $this->assign('selCate', $subject_category);
        $this->assign('selectedCates', $cateId);
        $default_params = $_GET;
        unset($default_params['app'], $default_params['mod'], $default_params['act']);
        $this->assign('default_params', $default_params);

        //获取会员等级
        $vip_levels = M('user_vip')->where('is_del=0')->order('sort asc')->getField('id,title');
        $this->assign('vip_levels', $vip_levels);

        $orders = array(
            'default'      => 'id DESC',
            'saledesc'     => 'video_order_count DESC',
            'saleasc'      => 'video_order_count ASC',
            'scoredesc'    => 'video_score DESC',
            'scoreasc'     => 'video_score ASC',
            'new'          => 'ctime desc',
            't_price'      => 't_price ASC',
            't_price_down' => 't_price DESC',
            'best_sort'    => 'best_sort DESC',
        );
        if (isset($orders[$_GET['orderBy']])) {
            $order = $orders[$_GET['orderBy']];
        } else {
            $order = $orders['default'];
        }
        $time  = time();
        $where = "is_del=0 AND is_activity IN (1,5,6,7) AND uctime>$time AND listingtime<$time";
        if (isset($_GET['tid'])) {
            $tid = $_GET['tid'];
            $where .= " AND teacher_id = $tid";
        }
        if (t($_GET['vip_id'])) {
            //获取vip的模式
            $vip_pattern_config = model('Xdata')->get('admin_Config:vipPatternConfig');
            if ($vip_pattern_config['vip_switch'] == 1) {
                //阶梯模式
                $map['is_del'] = 0;
                $map['sort']   = array('elt', M('user_vip')->where('is_del=0 and id=' . $_GET['vip_id'])->getField('sort'));
                $user_vip      = M('user_vip')->where($map)->getField('id,id');
                $user_vip      = implode(',', $user_vip);
                $where .= " AND vip_level in ($user_vip) ";
            } else {
                $where .= " AND vip_level = {$_GET['vip_id']} ";
            }
        }
        if ($_GET['lower']) {
            list($lower, $toper) = explode(',', $_GET['lower']);
            if ($lower == 0 && $toper == 99) {
                if ($toper) {
                    $where .= " AND ((t_price >= $lower AND t_price <= $toper) OR is_charge = 1)";
                } else {
                    $where .= " AND (t_price > $lower)";
                }
            } else if ($lower >= 1) {
                if ($toper) {
                    $where .= " AND (t_price >= $lower AND t_price <= $toper) AND is_charge = 0";
                } else {
                    $where .= " AND (t_price > $lower)";
                }
            }
        }
        if ($_GET['charge'] == 1) {
            $section = M('zy_video_section')->where('is_free=1')->getField('vid,vid');
            $id      = trim(implode(',', $section));
            $where .= " AND ( `id` IN ($id) )";
        }

        if ($_GET['best'] == 1) {
            $where .= " AND is_best=1 ";
            $order = $orders['best_sort'];
        }
        switch ($_GET['vtype']) {
            case '1':
                $where .= " AND type=1 ";
                break;
            case '2':
                $where .= " AND type=2 ";
                break;
            case '6':
                $where .= ' AND type=6 ';
                break;
            default:
                break;
        }

        if ($_GET['live']) {
            if ($_GET['vtype']) {
                $where .= " AND type=2 ";
            }
            $new_live_ids = D('Live', 'live')->getNowLive(true);
            $where .= " AND id IN($new_live_ids)";
            $where = str_replace("is_del=0 AND is_activity IN (1,5,6,7) AND uctime>$time AND listingtime<$time AND ", '', $where);
        }

        if ($_GET['videofile'] == 1) {
            $where .= " AND videofile_ids != 0";
        }
        if ($_GET['eaxm_id'] == 1) {
            $where .= " AND exam_id != 0 AND type = 1 ";
        }
        if ($cateId > 0) {
            $video_category = implode(',', $cateId);
            $where .= " AND fullcategorypath like '%,$video_category,%'";
        }
        if ($_GET['search']) {
            $search = t($_GET['search']);
            $where .= " AND (video_title like '%$search%' or video_binfo like '%$search%')";
        }
        $mhm_id = intval($_GET['mhm_id']);
        if ($mhm_id > 0) {
            $where .= " AND mhm_id = $mhm_id ";
        }

        if ($_GET['pType'] == 3 || $_GET['pType'] == 2) {
            $oc = $_GET['pType'] == 3 ? '>' : '=';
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
                $ptWhere .= " OR ((is_tlimit<>1 OR starttime>{$time} OR endtime<{$time}) AND (is_offical=1 AND v_price*{$mvd}/10{$oc}0) OR (is_offical=0 AND v_price*{$vd}/10{$oc}0))";
            }
            // 查询价格 $oc 于0的数据，当不在限时折扣并且当前用户不是VIP的时候
            $ptWhere .= " OR ((is_tlimit<>1 OR starttime>{$time} OR endtime<{$time}) AND (0={$isVip}) AND v_price{$oc}0)";
            $where .= " AND ({$ptWhere})";
        }

        //免费
        if ($_GET['free']) {
            $where .= " AND (t_price <= 0 OR is_charge = 1)";
        }

        if ($this->is_pc) {
            $size = intval(getAppConfig('video_list_num', 'page', 12));
        } else {
            $size = 12;
        }
        OPEN_SCHOOL && $where .= ' AND (show_place != 2)';
        $data = $this->video->where($where)->order($order)->findPage($size);

        if ($data['data']) {
            //机构名称
            foreach ($data['data'] as $k => $v) {
                if ($this->open_school) {
                    if ($this->school_lInfo[$v['mhm_id']]) {
                        $school = $this->school_lInfo[$v['mhm_id']];
                    } else {
                        $school = D('School', 'school')->where('id = ' . $v['mhm_id'])->field('id,title,doadmin')->find();
                        //机构域名
                        $school['domain'] = getDomain($school['doadmin'], $school['id']);
                        // 将机构信息存入数组
                        $this->school_lInfo[$v['mhm_id']] = $school;
                    }
                    $data['data'][$k]['mhm_info'] = $school;
                }

                //教师头像和简介
                $tid = $v['teacher_id'];
                if ($this->teacher_info[$tid]) {
                    $teacherInfo = $this->teacher_info[$tid];
                } else {
                    $teacher_field             = 'id,name,info,head_id';
                    $teacher                   = M('zy_teacher')->where(['id' => $tid])->field($teacher_field)->find();
                    $teacherInfo['teacher_id'] = $teacher['id'];
                    $teacherInfo['name']       = mStr($teacher['name'], 10);
                    $teacherInfo['info']       = $teacher['info'];
                    $teacherInfo['head_id']    = $teacher['head_id'];
                    // 将讲师信息存入数组
                    $this->teacher_info[$tid] = $teacherInfo;
                }
                $data['data'][$k]['teacherInfo'] = $teacherInfo;

                //直播课时处理
                if ($v['type'] == 2) {
                    $live_data                         = D('Live', 'live')->liveSpeed($v['live_type'], $v['id']);
                    $data['data'][$k]['live']['now']   = $live_data['now'];
                    $data['data'][$k]['live']['count'] = $live_data['count'];
                    $data['data'][$k]['is_buy_live']   = D('ZyOrderCourse', 'course')->isBuyLive($this->mid, $v['id']);
                } else if ($v['type'] == 6) {
                    $data['data'][$k]['is_buy_video'] = D('ZyOrderCourse', 'course')->isBuyClasses($this->mid, $v['id']);
                } else {
                    $data['data'][$k]['is_buy_video'] = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $v['id']);
                }
                $data['data'][$k]['mz_price'] = getPrice($v, $this->mid, true, true, $v['type']);

                // 查询活动
                $event = D('ZyCourseEvents', 'classroom')->getEventInfo(['course_type' => $v['type'], 'course_id' => $v['id']]);
                if ($event) {
                    $data['data'][$k]['has_event']       = 1;
                    $data['data'][$k]['event_type_info'] = $event['event_type_info'];
                    $data['data'][$k]['event_type']      = $event['event_type'];
                }

                //计算营销数据
                $data['data'][$k]['video_order_count_mark'] = $v['video_order_count_mark'] + $v['video_order_count'];
            }
        }

        $this->assign('orderBy', t($_GET['orderBy'])); // 定义排序
        $this->assign('best', t($_GET['best'])); // 定义收费类型
        $this->assign('pType', t($_GET['pType'])); // 定义收费类型
        $this->assign('lower', t($_GET['lower'])); // 定义收费类型
        $this->assign('charge', t($_GET['charge']));
        $this->assign('free', t($_GET['free']));
        $this->assign('live', t($_GET['live']));
        $this->assign('vtype', t($_GET['vtype'])); // 定义（直播，录像）类型
        $this->assign('videofile', t($_GET['videofile'])); // 课程有附件
        $this->assign('eaxm_id', t($_GET['eaxm_id'])); // 课程有附件
        $this->assign('search', t($_GET['search'])); // 搜索
        $this->assign('mhm_id', t($mhm_id)); //机构

        $this->assign('list_data', $data);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html         = $this->fetch('index_w3g_ajax');
            $data['data'] = $html;
            echo json_encode($data);
            exit();
        }

        //猜你喜欢
        $gyl_data = D('ZyGuessYouLike', 'classroom')->getGYLData(0, $this->mid, 4);

        foreach ($gyl_data as $key => $val) {
            $section = M('zy_video_section')->where(['pid' => ['neq', 0], 'vid' => $val['id']])->field('is_free,vid')->findAll();
            foreach ($section as $k => $v) {
                if ($v['is_free'] == 1) {
                    $gyl_data[$key]['free_status'] = '可试听';
                }
            }

            //直播课时
            if ($val['type'] == 2) {
                $live_data                       = D('Live', 'live')->liveSpeed($val['live_type'], $val['id']);
                $gyl_data[$key]['live']['count'] = $live_data['count'];
                $gyl_data[$key]['live']['now']   = $live_data['now'];
            }
            // $gyl_data[$key]['mz_price'] = getPrice($val, $this->mid, true, true);
        }

        $this->assign('gyl_data', $gyl_data);
        $this->assign('mid', $this->mid);
        $this->display();
    }

    /**
     * 课程详情页面
     * @return void
     */
    public function view()
    {
        $id       = intval($_GET['id']);
        $videores = M('zy_video')->where('id =' . $id)->field('video_title,keyws,description,video_binfo,listingtime,uctime,is_activity')->find();

        // 设置seo详情
        $path_uri = APP_NAME . '/' . MODULE_NAME . '/index' ;
        $seo     = M('seo')->where(['uri' => $path_uri])->field('id,title,keywords,description')->find();
        $this->seo = model('Seo')->installSeo(['_title' => $videores['video_title'] .($seo?( " - " .$seo['title']):''). " - " . $this->site['site_name'], '_keywords' => $videores['video_binfo']], $this->seo);
        $this->seo['_keywords']=$videores['keyws'];
        $this->seo['_description']=$videores['description'];
        // 分销的机构
        $mount_mhm_id = isset($_GET['mount_mhm_id']) ? jiemi($_GET['mount_mhm_id']) : 0;
        // 代理机构
        $agent_mhm_id = isset($_GET['agent_mhm_id']) ? jiemi($_GET['agent_mhm_id']) : 0;
        // 分享链接
        $share_url = D('ZyService', 'classroom')->addCourseOfShare($id, 0, $this->mid, $mount_mhm_id);
        // 砍价信息
        $_GET['bgn'] && session('url_after_reg', U('course/Video/view', ['id' => $id, 'bgn' => $_GET['bgn']]));
        // 获取分享信息
        $code = t($_GET['code']);
        if ($code) {
            // 添加用户分享记录
            D('ZyService', 'classroom')->addCourseOfUserShare($code, $this->mid);

            $video_share = M('zy_video_share')->where(array('tmp_id' => $code))->field('uid,video_id,type,share_url')->find();
            if ($this->open_school) {
                // 分享者机构,用于用户注册时加入分享者机构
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
        $map['type']        = 1;
        $map['uctime']      = array('gt', time());
        $map['listingtime'] = array('lt', time());

        $is_buy = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $id);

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
        if ($data['type'] == 1) {
            $smap                = array();
            $smap['vid']         = $data['id'];
            $smap['pid']         = array('neq', 0);
            $smap['is_activity'] = 1;
            $count               = M('zy_video_section')->where($smap)->count();
            $data['sectionNum']  = $count;
        } elseif ($data['type'] == 2) {
            if ($data['live_type'] == 1) {
                $liveData           = D('Live', 'live')->liveSpeed(1, $data['id']);
                $data['sectionNum'] = $liveData['count'];
            } elseif ($data['live_type'] == 3) {
                $liveData           = D('Live', 'live')->liveSpeed(3, $data['id']);
                $data['sectionNum'] = $liveData['count'];
            }
        }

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

        // $vcn = [];
        // foreach ($data_cate as $cate_k => $cate) {
        // $vcn[$cate_k]['name'] = getCategoryName($cate);
        // $pid                  = M('zy_currency_category')->where('zy_currency_category_id = ' . $cate)->getField('pid');
        // $vcn[$cate_k]['key']  = $cate;
        // if ($pid) {
        //     $vcn[$cate_k]['key'] = $pid . ',' . $cate;
        //     $pid2                = M('zy_currency_category')->where('zy_currency_category_id = ' . $pid)->getField('pid');
        //     if ($pid2) {
        //         $vcn[$cate_k]['key'] = $pid2 . ',' . $pid . ',' . $cate;
        //     }
        // }
        // }
        // $data['video_category_name'] = $vcn;

        $data['iscollect'] = D('ZyCollection', 'classroom')->isCollect($data['id'], 'zy_video', intval($this->mid));
        if ($data['type'] == 2) {
            $data['mz_price']['price']    = $data['t_price'];
            $data['mz_price']['oriPrice'] = $data['v_price'];
        } else {
            $data['mz_price'] = getPrice($data, $this->mid, true, true);
        }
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
        $video_section_data = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $id, -1, $data['is_order'], [$mount_mhm_id, $agent_mhm_id]);

        //处理顺序课时播放数据
        if ($data['is_order'] == 1) {
            //判断是否购买
            if ($data['is_buy'] || $data['mz_price']['price'] == 0) {
                //购买后的处理
                $video_section_data = D('VideoSection', 'course')->doSectionFreeLock($video_section_data);
            } else {
                //未购买时的处理
                $video_section_data = D('VideoSection', 'course')->doSectionLock($video_section_data);
            }
        }
        // start 设置第一课时
        $s_id = $this->getSectionId($video_section_data);
        // end 设置第一课时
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
        $free_btn = ($mybuy || $data['is_buy'] || $data['is_charge'] || $data['mz_price']['price'] == 0);
        $url      = U('course/Video/view', array('id' => $id));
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
        foreach ($video_section_data as &$val) {
            foreach ($val['child'] as &$v) {
                if ($data['is_buy'] == false && $data['mz_price']['price'] != 0 && $v['is_buy'] == false) {
                    $v['qrcode_url'] = qrcode_src_new(
                        U('course/Video/view', ['id' => $id]),
                        "view" . $id . '_' . $v['id']
                    );
                } else {
                    if ($v['content_type'] == 1) {
                        if ($_GET['is_look']) {
                            $v['qrcode_url'] = qrcode_src_new(
                                U('course/Video/watch', array('id' => $v['vid'], 's_id' => $v['id'], 'is_look' => 1)),
                                "is_look" . $id . '_' . $v['id']
                            );
                        } else {
                            $v['qrcode_url'] = qrcode_src_new(
                                U('course/Video/watch', array('id' => $v['vid'], 's_id' => $v['id'])),
                                "not_look" . $id . '_' . $v['id']
                            );
                        }
                    } else {
                        $v['qrcode_url'] = qrcode_src_new(
                            U('course/Video/view', ['id' => $id]),
                            "view" . $id . '_' . $v['id']
                        );
                        // if( $v['is_free'] == 1 || $data['is_buy'] || $mybuy == 1 || $data['mz_price']['price'] == 0 ){
                        //     $v['qrcode_url'] = qrcode_src_new(
                        //         U('exams/Index/examsroom',array('paper_id'=>$v['eid'],'joinType'=>2)),
                        //         "is_free" . $id . '_' . $v['id']
                        //     );
                        // }else{
                        //     $v['qrcode_url'] = qrcode_src_new(
                        //         U('exams/Index/examsroom',array('paper_id'=>$v['eid'],'joinType'=>2,'s_id'=>$v['id'])),
                        //         "not_free" . $id . '_' . $v['id']
                        //     );
                        // }
                    }
                }
            }
            unset($v);
        }

        //计算营销数据
        $this->marketConf['order_switch'] && $data['video_order_count'] = $data['video_order_count_mark'] + $data['video_order_count'];
        $this->marketConf['view_switch'] && $data['view_nums']          = $data['view_nums_mark'] + $data['view_nums'];
        unset($val);
        $this->assign('video_section_data', $video_section_data);
        $this->assign('url', $url);
        $this->assign('uid', $this->mid);
        $this->assign('mybuy', $mybuy);
        $this->assign('free_btn', $free_btn);
        $this->assign('vid', $id);
        $this->assign('mhmData', $mhmData);
        $this->assign('data', $data);
        $this->assign('s_id', $s_id);
        $this->assign('source', $source);
        $this->assign('follow', $follow);
        $this->assign('switch', model('Xdata')->get('admin_Config:commentSwitch')['course_switch']);
        $this->assign('share', 1);
        $this->assign('share_url', $share_url);
        // pay_url参数 【课程ID,课程类型,卡券ID,课时ID,挂载机构ID】
        $this->assign('pay_url', jiami("{$id},zy_video,0,0," . $mount_mhm_id . ',' . $agent_mhm_id));
        $this->assign('video_count', $video_count);
        $this->assign("course_qrcode", $this->course_qrcode['is_open']);
        // 查询拼团活动
        $hasEvent = $this->_checkAsbEvent($id, $data, $mybuy);
        // 检查砍价活动
        $this->_checkBgnEvent($id);
        //获取课程资料
        if ($data['videofile_ids']) {
            $videofile_ids = explode(',', $data['videofile_ids']);
            if (!empty($videofile_ids[0])) {
                $fileDate = [];
                foreach ($videofile_ids as $key => $val) {
                    $fileDate[$key]['id']   = $val;
                    $fileDate[$key]['name'] = model('Attach')->getAttachById($val)['name'];
                }
            }
            $this->assign('fileDate', $fileDate);
        }

        // 没有进行中的活动时且课程不免费,查询符合条件的优惠券
        if (!$hasEvent && !($mybuy || $data['is_buy'] || $data['is_charge'])) {
            $receiveCoupon = D('Coupon', 'classroom')->getReceiveList($id, $data['type'], $this->mid, $data['t_price'],$data['mhm_id']);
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
        $share_asb_id = jiemi($_GET['asb']) ?: 0;
        $event        = D('ZyCourseEvents', 'classroom')->getEventInfo(['course_type' => 1, 'course_id' => $id], null, true, true, ['asb' => $share_asb_id]);
        if ($event) {
            $this->assign('course_event', $event);
            $asb = ['one' => jiami('asb_one'), 'ep' => jiami('asb_ep')];
            $this->assign('jmasb', $asb);
            $hasEvent = true;
        } else {
            // 拼团活动结束但是未退款
            $asb_map  = array('course_type' => 1, 'course_id' => $id, 'event_type' => 3, 'end_time' => ['lt', time()]);
            $asb_data = D('ZyCourseEvents', 'classroom')->where($asb_map)->find();
            $user_asb = D('ZyCourseEvents', 'classroom')->getUserAsbData($asb_data);
            $this->assign('user_asb', $user_asb);
            $hasEvent = false;
        }

        $buy        = ($data['is_buy'] || $mybuy == 1);
        $asb_faild  = $event['user_asb']['faild'];
        $complete   = $event['user_asb']['complete'];
        $asb_done   = ((!$complete && !$asb_faild) || $complete);
        $asb_buy    = $event['user_asb']['joc'];
        $asb_refund = $event['user_asb']['is_refund'];
        // $asb_done拼团未失败或者已完成拼团，$buy课程购买，($asb_buy && !$asb_refund)拼团中或者拼团失败并且未退款
        $this->assign('buy_status', ($asb_done && ($buy || ($asb_buy && !$asb_refund))));
        // 拼团进度条前端样式条件
        if ($event['user_asb'] && $event['user_asb']['faild'] == 0 && $event['user_asb']['is_refund'] == 0) {
            $style = "width:25%;position:relative;left:138px;";
        } else {
            $style = "";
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
        $bgn_uid  = $_GET['bgn'] ? jiemi($_GET['bgn']) : '';
        $ext_data = [];
        $bgned    = 0;

        if ($bgn_uid && $this->mid) {
            $ed_map = ['this_uid' => $this->mid, 'sponsor_uid' => $bgn_uid, 'course_id' => $id, 'course_type' => 1, 'status' => 1];
            $bgned  = M('zy_course_bargain')->where($ed_map)->getField('id');
        }
        if ($bgned || !$bgn_uid) {
            $sponsor_uid = $this->mid;
            $yh          = '你';
            $sponsor     = 0; // 此参数决定前端是否显示 为好友砍价
        } else {
            $sponsor_uid = $bgn_uid;
            $yh          = '他';
            $sponsor     = $bgn_uid; // 此参数决定前端是否显示 为好友砍价
        }
        // 查询砍价列表
        $map      = ['sponsor_uid' => $sponsor_uid, 'course_id' => $id, 'course_type' => 1, 'status' => 1];
        $bgn_list = M('zy_course_bargain')->where($map)->order('id DESC')->select();

        if ($bgn_list && $bgn_list[0]['remain_price'] == 0 && $bgn_list[0]['remain_price'] == 0) {
            $money_tip = "已完成砍价，点击下面按钮去购买吧！";
            $finished  = 1;
        } else {
            $finished = 0;
            if ($bgn_list) {
                $money_tip = "已有" . count($bgn_list) . "位好友为" . $yh . "砍价<span>" . $bgn_list[0]['bargained_total_price'] . "</span>元~还剩<span>" . $bgn_list[0]['remain_price'] . "</span>元";
            } else {
                $money_tip = "暂无好友砍价" . ($bgned ? "，快去邀请吧！" : "，快去帮他砍价吧！");
            }
        }
        $bgn_list = array_chunk($bgn_list, 10, true);
        // 汇总信息
        $ext_data = [
            'sponsor'   => $sponsor,
            'finished'  => $finished,
            'spr_uid'   => $map['sponsor_uid'],
            'bgn_list'  => $bgn_list,
            'money_tip' => $money_tip,
        ];
        $this->assign($ext_data);
        $this->assign('bgnurl', U('course/Video/view', ['id' => $id, 'bgn' => jiami($this->mid)]));
    }

    /**
     * 砍价
     */
    public function bargaining()
    {
        $post    = $_POST;
        $vid     = $post['vid'];
        $vtype   = $post['vtype'];
        $sponsor = $post['sponsor'];

        if ($this->mid == $sponsor) {
            $result = ['status' => 0, 'info' => '不能为自己砍价'];
            echo json_encode($result);exit;
        }

        $bgn_map = ['sponsor_uid' => $sponsor, 'course_id' => $vid, 'course_type' => $vtype];
        // 已经为好友砍价
        $map             = $bgn_map;
        $map['this_uid'] = $this->mid;
        $already_bgned   = M('zy_course_bargain')->where($map)->find();
        if ($already_bgned) {
            $result = ['status' => 0, 'info' => '已经帮好友砍价，不能重复砍价'];
            echo json_encode($result);exit;
        }

        $bgn_info = M('zy_course_bargain')->where($bgn_map)->order('id DESC')->find();

        // 避免并发，延迟操作
        if ($bgn_info && $bgn_info['status'] == 0) {
            $result = ['status' => 9];
            echo json_encode($result);exit;
        }
        // 先执行加入数据，避免并发错误
        if ($bgn_info) {
            $data = $bgn_info;
            $data['remain_nums'] -= 1;
            unset($data['id'], $data['remain_price'], $data['bargained_total_price'], $data['bargain_price'], $data['remain_price']);
            $remain_price = $bgn_info['remain_price'];
            $remain_nums  = $bgn_info['remain_nums'];
        } else {
            $event_map = ['course_type' => $vtype, 'course_id' => $vid, 'event_type' => 4];
            $event     = M('zy_course_events')->where($event_map)->find();
            $data      = [
                'course_id'   => $vid,
                'course_type' => $vtype,
                'sponsor_uid' => $sponsor,
                'event_id'    => $event['event_id'],
            ];
            $remain_price = $event['event_price_other'];
            $remain_nums  = json_decode($event['ext_data'], true)['num'];
        }
        $data['this_uid'] = $this->mid;
        $data['ctime']    = time();
        $data['status']   = 0;
        $add_id           = M('zy_course_bargain')->add($data);

        // 进入砍价
        $res     = model('Bargain')->getBargainMoney($remain_nums, $remain_price);
        $re_data = [
            'bargain_price'         => $res[0],
            'remain_price'          => $res[1],
            'remain_nums'           => $remain_nums - 1,
            'bargained_total_price' => $res[0] + $bgn_info['bargained_total_price'],
            'status'                => 1,
        ];
        // 最后一次砍价
        $remain_nums == 1 && $re_data['done'] = 1;
        $re                                   = M('zy_course_bargain')->where(['id' => $add_id])->save($re_data);

        $url_arr = [
            1 => U('course/Video/view', ['id' => $vid]),
            2 => U('live/Index/view', ['id' => $vid]),
            6 => U('course/Classes/view', ['id' => $vid]),
        ];
        if ($re) {
            if ($remain_nums == 1) {
                M('zy_course_bargain')->where($bgn_map)->save(['done' => 1]);
            }
            $result = array('status' => 1, 'info' => $res[0], 'url' => $url_arr[$vtype]);
            echo json_encode($result);exit;
        }
        $result = ['status' => 9];
        echo json_encode($result);exit;
    }

    /**
     * 获取可以播放的第一个课时
     */
    public function getSectionId($data)
    {
        foreach ($data as $val) {
            if ($val['child']) {
                $child = $this->getSectionId($val['child']);
                if ($child != 0) {
                    return $child;
                }
            }
            if ($val['is_activity'] == 1) {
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

        //合作伙伴功能
        $profileConfig = model('Xdata')->get('admin_User:profileConfig');
        if (!M('zy_cert_info')->where('uid=' . $this->mid)->find() && !is_admin($this->mid) && !is_school($this->mid) && $profileConfig['is_open'] == 1) {
            $this->assign('jumpUrl', U('home/User/profileInfo'));
            $this->error('请先完善个人档案');
        }

        intval($_GET['wx']) && $this->mid = intval($_GET['wx']);
        $aid                              = intval($_GET['id']);
        $sid                              = intval($_GET['s_id']);
        $data                             = M("ZyVideo")->where(array('id' => array('eq', $aid)))->find();

        // 定义视频拖动参数
        $this->assign('drag_params', $aid . '_' . $sid . '_' . $this->mid);
        // 活动情况
        $event = D('ZyCourseEvents', 'classroom')->isNowEvent(1, $aid, 'event_type');
        if ($event['event_type'] == 3) {
            $this->assign('event', 1);
            $this->assign('view_url', U('course/Video/view', ['id' => $aid]));
        }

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

        $data['mz_price'] = getPrice($data, $this->mid, true, true);

        $data['isBuyVideo']  = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $data['id']) ? 1 : 0;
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
        $is_buy = D('ZyOrderCourse', 'course')->isBuyVideo($this->mid, $aid);

        $course_hour_info = D('VideoSection', 'course')->findVideoSectionInfo(t($_GET['s_id']), 'cid,zy_video_section_id,title,qid,pid,is_free,course_hour_price,popup_problem_time');

        if ($data['is_order'] == 1 && !D('VideoSection', 'course')->setTable('zy_video_section')->isOrderUnlocked($this->mid, $sid)) {
            $this->error('请先按顺序学完上一课');
        }

        if ($course_hour_info && !is_admin($this->mid)) {
            if ($course_hour_info['pid'] >= 1 && $course_hour_info['course_hour_price'] != 0 && $course_hour_info['is_free'] != 1) {
                $is_buy_hour = D('ZyOrderCourse', 'course')->isBuyVideoHour($this->mid, $aid, t($_GET['s_id']));
            }
        }

        $is_free = 0;
        if (floatval($data['mz_price']['price']) <= 0 || $is_buy || $is_buy_hour || is_admin($this->mid)) {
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

        //目录
        $menu = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $aid, -1, $data['is_order']);

        //处理顺序课时播放数据
        if ($data['is_order'] == 1) {
            //判断是否购买
            if ($is_buy || $data['mz_price']['price'] == 0) {
                //购买后的处理
                $menu = D('VideoSection', 'course')->doSectionFreeLock($menu, $this->mid); // 小程序无$this->mid
            } else {
                //未购买时的处理
                $menu = D('VideoSection', 'course')->doSectionLock($menu, $this->mid);
            }
            // 当前课时锁状态
            $section_lock = false;
            foreach ($menu as $key => $val) {
                foreach ($val['child'] as $k => $v) {
                    if ($k == $sid) {
                        $section_lock = $v['lock'] == 1 ? false : true;
                    }
                }
            }
            if ($section_lock) {
                $this->error('当前课时还未解锁');
            }
        }

        //获取当前播放的课时
        if (!$_GET['is_look']) {
            $sectionMap['is_activity'] = 1;
        }
        if ($_GET['s_id']) {
            $sectionMap['zy_video_section_id'] = $_GET['s_id'];
            $sid                               = M('zy_video_section')->where($sectionMap)->find();
        } else {
            $pid               = M('zy_video_section')->where('vid=' . $aid . ' and pid=0')->order('sort asc')->getField('zy_video_section_id');
            $sectionMap['pid'] = $pid;
            $sid               = M('zy_video_section')->where($sectionMap)->order('sort asc')->find();
        }

        // 学习记录
        $map                  = array('uid' => $this->mid, 'vid' => $data['id'], 'sid' => $_GET['s_id'], 'is_del' => 0);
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
                    redirect(U('basic/Passport/faceVerify', ['verified_module' => 'video', 'redirect_url' => urlencode(U('course/Video/watch', $redirect_params))]));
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
            $video_id        = $_GET['id'];
            $map             = ["status" => 1, "id" => $sid['cid'], "is_del" => 0];
            $video           = M('zy_video_data')->field('videokey,video_address')->where($map)->find();
            //保利威平台视频id
            $vvid = $video['videokey'];
            //视频加密token
            $token = $this->setToken($baoliwei_config['userid'], $baoliwei_config['secretkey'], $vvid);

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
        if ($is_free == 0 && ($video_data['video_type'] == 4 || $test_time == 0 || $video_data['type'] != 1) && $sid['is_free'] == 0) {
            $reurl = $_SERVER['HTTP_REFERER'] ?: U('course/Video/view', array('id' => $aid));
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
                        U('course/Video/view', ['id' => $id]),
                        "view" . $id . '_' . $v['id']
                    );
                } else {
                    if ($v['content_type'] == 1) {
                        if ($_GET['is_look']) {
                            $v['qrcode_url'] = qrcode_src_new(
                                U('course/Video/watch', array('id' => $v['vid'], 's_id' => $v['id'], 'is_look' => 1)),
                                "is_look" . $id . '_' . $v['id']
                            );
                        } else {
                            $v['qrcode_url'] = qrcode_src_new(
                                U('course/Video/watch', array('id' => $v['vid'], 's_id' => $v['id'])),
                                "not_look" . $id . '_' . $v['id']
                            );
                        }
                    } else {
                        $v['qrcode_url'] = qrcode_src_new(
                            U('course/Video/view', ['id' => $id]),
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
        $this->assign('view_url', U('course/Video/view', ['id' => $data['video_id']]));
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
        $this->assign('type', 1);
        $this->assign('isphone', isMobile() ? 1 : 0);
        $this->assign('mzbugvideoid', session('mzbugvideoid'));
        $this->assign('mid', $this->mid);
        $this->assign('learn_record', $learn_record);
        $this->assign('learn_record_time', $learn_record_time);
        $this->assign('follow', $follow);
        $this->assign('video_count', $video_count);
        $this->assign('switch', model('Xdata')->get('admin_Config:commentSwitch')['course_switch']);
        $this->assign("course_qrcode", $this->course_qrcode['is_open']);
        // 分销的机构
        $mount_mhm_id = isset($_GET['mount_mhm_id']) ? jiemi($_GET['mount_mhm_id']) : 0;
        // 代理机构
        $agent_mhm_id = isset($_GET['agent_mhm_id']) ? jiemi($_GET['agent_mhm_id']) : 0;
        $this->assign('pay_url', jiami("{$aid},zy_video,0,0," . $mount_mhm_id . ',' . $agent_mhm_id)); //购买参数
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
    public function setToken($userId, $secretkey, $videoId)
    {
        $ts          = time() * 1000; // 时间戳
        $viewerIp    = get_client_ip(); // 用户 ip
        $viewerId    = 'eduline'; // 自定义用户 id
        $viewerName  = 'eduline'; // 用户昵称, 若值为中文需要urlencode('张三')
        $extraParams = 'eduline'; // 自定义参数
        /* 将参数 $userId、$secretkey、$videoId、$ts、$viewerIp、$viewerIp、$viewerId、$viewerName、$extraParams
        按照ASCKII升序 key + value + key + value ... +value 拼接
         */
        $concated = 'extraParams' . $extraParams . 'ts' . $ts . 'userId' . $userId . 'videoId' . $videoId . 'viewerId' . $viewerId . 'viewerIp' . $viewerIp . 'viewerName' . $viewerName;
        // 再首尾加上 secretkey
        $plain = $secretkey . $concated . $secretkey;
        // 取大写MD5
        $sign = strtoupper(md5($plain));
        // 然后将下列参数用post请求  https://hls.videocc.net/service/v1/token 获取 token
        $url  = 'https://hls.videocc.net/service/v1/token';
        $data = array('userId' => $userId, 'videoId' => $videoId, 'ts' => $ts, 'viewerIp' => $viewerIp, 'viewerName' => $viewerName, 'extraParams' => $extraParams, 'viewerId' => $viewerId, 'sign' => $sign);

        $options = array(
            'http' => array(
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data),
            ),
        );
        $context = stream_context_create($options);
        $result  = file_get_contents($url, false, $context);
        // 获取返回结果的 token, 再传入 playsafe 中播放加密视频
        return $token = json_decode($result)->data->token;
    }

    //获取ip
    public function get_client_ip()
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ipaddress = $_SERVER['REMOTE_ADDR'];
        }
        return $ipaddress;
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
        $map['vid']  = $vid  = intval($_POST['vid']);
        $map['sid']  = $sid  = intval($_POST['sid']);
        $map['type'] = intval($_POST['type']); //课时类型
        // 获取当前课程最后一个课时
        if (session('last_section_time_' . $vid) - time() < 0 || !session('last_section_id_' . $vid)) {
            $last_sid = D('VideoSection', 'course')->setTable('zy_video_section')->getLastSectionId($_POST['vid']);
            session('last_section_id_' . $vid, $last_sid);
            session('last_section_time_' . $vid, time() + 3600);
        } else {
            $last_sid = session('last_section_id_' . $vid);
        }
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
                if ($map['type'] == 1 || $map['type'] == 2 || $map['type'] == 5) {
                    $percentum = M('zy_video_section')->where(['zy_video_section_id' => $map['sid']])->getField('percentum');
                    if ($percentum == 0) {
                        if ($data['totaltime'] > 0 && ($data['time'] >= $data['totaltime'] - 15 || ($data['time'] / $data['totaltime']) >= 0.9)) {
                            $data['finish'] = 1;
                        }
                    } else {
                        if ($data['totaltime'] > 0 && round($data['time'] / $data['totaltime'], 2) >= $percentum / 100) {
                            $data['finish'] = 1;
                        }
                    }
                } else {
                    $data['finish'] = 1;
                }
                // 当前课时为最后一个课时处理
                if ($last_sid == $sid && $data['finish'] == 1) {
                    $this->addCourseCert($vid);
                }
            }
            //判断是否完成
            if ($map['type'] == 3 || $map['type'] == 4 || $data['time'] > $data['totaltime'] - 4) {
                $data['learnfinish'] = 1;
            }
            // 计算累计学习时长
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
    // 添加课程证明
    public function addCourseCert($vid, $uid = 0)
    {
        $uid         = $uid ?: $this->mid;
        $course_cert = M('zy_course_cert')->where(['uid' => $uid, 'course_id' => $vid])->find();
        if (!$course_cert) {
            $data['cert_code'] = date('YmdHi') . mt_rand(1000, 9999);
            $data['uid']       = $uid;
            $data['mhm_id']    = M('user')->where(['uid' => $uid])->getField('mhm_id');
            $data['course_id'] = $vid;
            $data['ctime']     = time();
            M('zy_course_cert')->add($data);
        }
    }
    // 获取下一个解锁课时
    public function getNextSection()
    {
        $vid              = intval($_POST['vid']);
        $sid              = intval($_POST['sid']);
        $mid              = $this->mid;
        $data             = D('ZyVideo', 'course')->where(['id' => $vid])->find();
        $is_buy           = D('ZyOrderCourse', 'course')->isBuyVideo($mid, $vid);
        $data['is_buy']   = $is_buy;
        $data['mz_price'] = getPrice($data, $mid, true, true);
        // 讲师ID
        $t_uid = M("zy_teacher")->where("id=" . $data["teacher_id"])->getField('uid');
        //特殊用户不需要顺序学习限制（管理员，机构管理员，讲师）
        $part = (is_admin($mid) || ($mid == $data['uid']) || ($t_uid == is_teacher($mid)));
        if ($this->open_school) {
            $is_true = $mid && ($part || ($data['mhm_id'] == is_school($mid)));
        } else {
            $is_true = $mid && $part;
        }
        if ($data['is_order'] == 1 && $is_true == true) {
            $data['is_order'] = 0;
        }
        // 分销的机构
        $mount_mhm_id = isset($_GET['mount_mhm_id']) ? jiemi($_GET['mount_mhm_id']) : 0;
        // 代理机构
        $agent_mhm_id = isset($_GET['agent_mhm_id']) ? jiemi($_GET['agent_mhm_id']) : 0;
        //获取章节
        $video_section_data = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $vid, -1, $data['is_order'], [$mount_mhm_id, $agent_mhm_id]);

        //处理顺序课时播放数据
        if ($data['is_order'] == 1) {
            //判断是否购买
            if ($data['is_buy'] || $data['mz_price']['price'] == 0) {
                //购买后的处理
                $video_section_data = D('VideoSection', 'course')->doSectionFreeLock($video_section_data);
            } else {
                //未购买时的处理
                $video_section_data = D('VideoSection', 'course')->doSectionLock($video_section_data);
            }
            $sids = [];
            foreach ($video_section_data as $data) {
                foreach ($data['child'] as $v) {
                    if ($v['lock'] == 1) {
                        $sids[]                      = $v['id'];
                        $v['eid'] && $eids[$v['id']] = $v['eid'];
                    }
                }
            }
        } else {
            $sids = [];
            foreach ($video_section_data as $data) {
                foreach ($data['child'] as $v) {
                    $sids[]                      = $v['id'];
                    $v['eid'] && $eids[$v['id']] = $v['eid'];
                }
            }
        }

        $index = array_search($sid, $sids) + 1;

        // 判断课时是考试
        if ($sids[$index] && $eids[$sids[$index]]) {
            $url = U('exams/Index/examsroom', ['paper_id' => $eids[$sids[$index]], 'joinType' => 2, 's_id' => $sids[$index]]);
            // session('course_exams_' . $this->mid . '_' . )
        } else {
            $url = $sids[$index] ? U('course/Video/watch', ['id' => $vid, 's_id' => $sids[$index]]) : 0;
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
        } elseif ($type && $type == 'coursefile') {
            $attach_id = $id;
        } else {
            $attach_id = M('zy_video')->where('id = ' . $id . ' and is_del=0')->getField('videofile_ids');
        }
        $attachInfo = model('Attach')->getAttachById($attach_id);
        $file_path  = UPLOAD_PATH . '/' . $attachInfo['save_path'] . $attachInfo['save_name'];

        if (file_exists($file_path) && is_file($file_path)) {
            $file = getAttachUrlByAttachId($attach_id);
            //header("location:" . $file);
            downloadFile($file, $file_path, $attachInfo['name']);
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
            } else {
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
            downloadFile($file, $filepath_new, $file_name . '.png');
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
                    $url       = U('course/Video/watch', ['id' => $val['vid'], 's_id' => $val['zy_video_section_id']]);
                    $file_path = qrcode_src($url, ['margin' => 2]);
                }
            } else {
                $file_path = DATA_PATH . "/QRcode/view" . $val['vid'] . '_' . $val['zy_video_section_id'] . '.png';
                if (!file_exists($file_path) || !is_file($file_path)) {
                    $url       = U('course/Video/watch', ['id' => $val['vid'], 's_id' => $val['zy_video_section_id']]);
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
        downloadFile($file, $filepath_new, $zip_name);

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
