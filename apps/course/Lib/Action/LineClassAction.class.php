<?php
namespace App\course\Lib\Action;

use App\course\Lib\Action\CommonAction;
use EasyWeChat\Foundation\Application;

/**
 * 云课堂课程(视频)控制器
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class LineClassAction extends CommonAction
{
    protected $video           = null; // 课程模型对象
    protected $category        = null; // 分类数据模型
    protected $cc_video_config = array(); //定义cc配置

    /**
     * 初始化
     */
    public function _initialize()
    {
        $this->video           = M('zy_teacher_course');
        $this->category        = model('VideoCategory');
        $this->cc_video_config = model('Xdata')->get('classroom_AdminConfig:ccyun');
    }

    
    /**
     * 课程(视频)首页页面
     *
     * @return void
     */
    public function index()
    {
        $cate_id = t($_GET['cateId']);
        if ($cate_id) {
            $cateId = array_values(array_filter(explode(",", $cate_id)));
            $title = M("zy_currency_category")->where('zy_currency_category_id=' . end($cateId))->getField("title");
            $this->assign('title', $title);
        }
        // 获取分类筛选面板
        $subject_category = $this->category->getNaviCateList($cateId);
        $this->assign('selCate', $subject_category);
        $this->assign('selectedCates', $cateId);
        $default_params = $_GET;
        unset($default_params['app'],$default_params['mod'],$default_params['act']);
        $this->assign('default_params',$default_params);

        $orders = array(
            'default'      => 'view_nums DESC,course_id DESC',
            'new'          => 'ctime DESC',
            't_price'      => 'course_price ASC',
            't_price_down' => 'course_price DESC',
            'hot'          => 'course_order_count DESC,view_nums DESC',
        );
        if (isset($orders[$_GET['orderBy']])) {
            $order = $orders[$_GET['orderBy']];
        } else {
            $order = $orders['default'];
        }

        $time  = time();
        $where = "is_del=0 AND is_activity=1";
        OPEN_SCHOOL && $where .= ' AND show_place != 2';
        if (isset($_GET['time'])) {
            list($listingtime, $uctime) = explode(',', $_GET['time']);
            if ($listingtime && $uctime) {
                $where .= " AND ((( $listingtime<listingtime and listingtime<$uctime) or ( $listingtime<uctime and uctime<$uctime))
                or ($listingtime<listingtime and uctime<$uctime ) or (listingtime<$listingtime and $uctime<uctime ))";
            }
        } else {
            $where .= " AND uctime>$time ";
            $listingtime = strtotime(date('Y-m-d', time()));
            $uctime      = $listingtime + 86400;
        }
        if (isset($_GET['tid'])) {
            $tid = $_GET['tid'];
            $where .= " AND teacher_id = $tid";
        }

        if ($cateId > 0) {
            $video_category = implode(',', $cateId);
            $where .= " AND fullcategorypath like '%,$video_category,%'";
        }
        if ($_GET['search']) {
            $search = t($_GET['search']);
            $where .= " AND (course_name like '%$search%' or course_binfo like '%$search%')";
        }
        if ($_GET['mhm_id'] > 0) {
            $mhm_id = intval($_GET['mhm_id']);
            $where .= " AND mhm_id = $mhm_id ";
        }
        if ($this->open_school) {
            //机构名称
            $mhm_title = D('School', 'school')->where('id=' . $mhm_id)->getField('title');
        }

        $data = $this->video->where($where)->order($order)->findPage(8);

        if ($data['data']) {
            $buyVideos = D('zyOrder')->where("`uid`=" . $this->mid . " AND `is_del`=0")->field('video_id')->select();
            foreach ($buyVideos as $key => &$val) {
                $val = $val['video_id'];
            }
            unset($val);
            // 计算价格
            foreach ($data['data'] as $key => &$value) {
                //线下课价格
                $value['t_price']     = $value['course_price'];
                $value['price']       = getPrice($value, $this->mid, true , false ,4);
                $value['teacher_uid'] = D('ZyTeacher', 'classroom')->where('id=' . $value['teacher_id'])->getField('uid');
                $value['pay_url']     = jiami("{$value['course_id']},zy_line_course");

                // 是否已购买
                $is_buy = M('zy_order_teacher')->where(array('uid' => $this->mid, 'video_id' => $value['course_id']))->getField('pay_status') ?: 0;
                if (in_array($is_buy, ['3', '4', '6'])) {
                    $value['is_buy'] = 1;
                }
                //教师用户uid
                $teacher_uid          = M('zy_teacher')->where(array('id' => $value['teacher_id']))->getField('uid');
                $value['teacher_uid'] = M('user')->where(array('uid' => $teacher_uid))->getField('uid');
                //判断是否下架
                if ($value['uctime'] < time()) {
                    $this->video->where('course_id=' . $value['course_id'])->save(array('is_del' => 1));
                }

                //计算营销数据
                $value['course_order_count_mark'] = $value['course_order_count_mark']+$value['course_order_count'];
            }
            unset($value);
        }

        if ($this->open_school) {
            //获取机构列表
            $schoolMap = array(
                'status' => 1,
                'is_del' => 0,
            );
            $field = 'id,title';
            $school = D('School', 'school')->getAllSchol($schoolMap, $field);
        }
        $this->assign('listingtime', date('Y-m-d',$listingtime));
        $this->assign('uctime', date('Y-m-d',$uctime));
        $this->assign('orderBy', $_GET['orderBy']); // 定义排序
        $this->assign('lower', $_GET['lower']); // 定义收费类型
        $this->assign('search', $_GET['search']); // 搜索
        $this->assign('mhm_id', $mhm_id); //机构ID
        $this->assign('mhm_title', $mhm_title); //机构ID
        $this->assign('data', $data);
        $this->assign('school', $school);

        if($this->isAjax() && $this->is_wap){
            $html         = $this->fetch('index_w3g_ajax');
            $data['data'] = $html;
            echo json_encode($data);
            exit();
        }

        $this->display();
    }

    /**
     * 取得课程分类
     */
    public function getCategroy()
    {
        $id = intval($_GET['id']);
        if ($id > 0) {
            $data = $this->category->getChildCategory($id);
        }
        if (empty($data)) {
            $data = null;
        } else {
            if ($_GET['lv'] == 0) {
                foreach ($data as $k => $v) {
                    $data[$k]['selName'] = 'country';
                    $data[$k]['lv']      = intval($_GET['lv']) + 1;
                }
            } elseif ($_GET['lv'] == 1) {
                foreach ($data as $k => $v) {
                    $data[$k]['selName'] = 'pre';
                    $data[$k]['lv']      = intval($_GET['lv']) + 1;
                }
            } elseif ($_GET['lv'] == 2) {
                foreach ($data as $k => $v) {
                    $data[$k]['selName'] = 'citys';
                    $data[$k]['lv']      = intval($_GET['lv']) + 1;
                }
            }
        }

        echo json_encode($data);
        exit;
    }

    /**
     * 课程详情页面
     *
     * @return void
     */
    public function view()
    {
        $id   = intval($_GET['id']);

        $data = D('ZyLineClass','course')->getLineclassById($id,t($_GET['is_look']) ? 2 : 1);
        if (!$data) {
            $this->assign('isAdmin', 1);
            $this->error('课程不存在。。');
        }
        $map['course_id'] = $id;
        //设置seo详情
        $path_uri = APP_NAME . '/' . MODULE_NAME . '/index' ;
        $seo     = M('seo')->where(['uri' => $path_uri])->field('id,title,keywords,description')->find();
        $this->seo = model('Seo')->installSeo(['_title' => $data['course_name'] .($seo?( " - " .$seo['title']):''). " - " . $this->site['site_name'], '_keywords' => $data['video_binfo']], $this->seo);
        //$this->seo = model('Seo')->installSeo(['_title' => $data['course_name'], '_keywords' => $data['course_binfo']], $this->seo);
        $this->seo['_keywords']=$data['keyws'];
        $this->seo['_description']=$data['description'];

        $share_url = D('ZyService', 'classroom')->addCourseOfShare($id, 3, $this->mid);

        $code = t($_GET['code']);

        if ($code) {
            $share_url = D('ZyService', 'classroom')->addCourseOfUserShare($code, $this->mid);

            $video_share = M('zy_video_share')->where(array('tmp_id' => $code))->field('uid,video_id,type,share_url')->find();
            if ($this->open_school) {
                $mhm_id      = M('user')->where('uid = ' . $video_share['uid'])->getField('mhm_id');
                $this_mhm_id = D('School', 'school')->where(array('id' => $mhm_id, 'status' => 1, 'is_del' => 0))->getField('id') ?: 1;
                $this->assign('this_mhm_id', $this_mhm_id);
            }
        }

        //添加围观人数
        $this->video->where($map)->setInc('view_nums');
        // 是否已购买
        $data['is_buy'] = D('ZyOrderCourse','course')->isBuyLineCourse($this->mid,$id) ? 1 : 0;

        if ($this->open_school) {
            //机构信息
            $schoolMap['id'] = $data['mhm_id'];
            $mhmData         = D('School', 'school')->getSchoolFindStrByMap($schoolMap);
            //机构域名
            $mhmData['domain'] = getDomain($mhmData['doadmin'], $mhmData['school_id']);
        }
        //讲师信息
        $teacher = M("zy_teacher")->where("id=" . $data["teacher_id"])->field('id,name,head_id,info')->find();
        if ($teacher) {
            $data['user'] = $teacher;
            //讲师等级
            $teacher_title = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $data['user']['title_category'])->find();
            $data['user']['teacher_title'] = $teacher_title['title'];
        }
        //讲师联系方式
        $contactWay = model('User')->where('uid=' . $data['user']['uid'])->field('phone,email')->find();

        if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger')) {
            //微信分享配置
            $weixin_options      = model('Xdata')->get('admin_Config:weixin');

            try{
                $app = new Application($weixin_options);
                $jsconfig = $app->js->config(['onMenuShareTimeline','onMenuShareAppMessage','onMenuShareQQ','onMenuShareWeibo','onMenuShareQZone'],false);
                $this->assign('jsconfig', $jsconfig);
            }catch (\Exception $e){
                $this->assign('jsconfig', json_encode([]));
            }
            $this->assign('is_wx', true);
        }

        //计算营销数据
        $data['course_order_count_mark'] = $data['course_order_count_mark']+$data['course_order_count'];

        $url = U('course/LineClass/view', array('id' => $id));

        $this->assign('switch', model('Xdata')->get('admin_Config:commentSwitch')['course_line_switch']);
        $this->assign('url', $url);
        $this->assign('uid', $this->mid);
        $this->assign('mybuy', $mybuy);
        $this->assign('share', 1);
        $this->assign('share_url', $share_url);
        $this->assign('pay_url', jiami("{$id},zy_line_course"));
        $this->assign('vid', $id);
        $this->assign('mhmData', $mhmData);
        $this->assign('data', $data);
        $this->assign('contactWay', $contactWay);

        $this->display();
    }

}
