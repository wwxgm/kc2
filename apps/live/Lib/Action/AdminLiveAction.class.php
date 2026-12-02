<?php
namespace App\live\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;

/**
 * 后台直播管理
 * @author in_link@yeah.net
 * @version eduline 4.0
 */
class AdminLiveAction extends AdministratorAction
{

    protected $base_config        = array();
    protected $gh_config          = array();
    protected $zshd_config        = array();
    protected $cc_config          = array();
    protected $wh_config          = array();
    protected $eeo_xbkConfig      = array();
    protected $tk_config          = array();
    protected $zshdWebcast_config = [];
    protected $bjy_config         = array();
    protected $default_mhmId      = 0;
    protected $is_agent           = 0;
    /**
     * 初始化，
     */
    public function _initialize()
    {
        $this->base_config        = model('Xdata')->get('live_AdminConfig:baseConfig');
        $this->gh_config          = model('Xdata')->get('live_AdminConfig:ghConfig');
        $this->zshd_config        = model('Xdata')->get('live_AdminConfig:zshdConfig');
        $this->cc_config          = model('Xdata')->get('live_AdminConfig:ccConfig');
        $this->wh_config          = model('Xdata')->get('live_AdminConfig:whConfig');
        $this->eeo_xbkConfig      = model('Xdata')->get('live_AdminConfig:eeo_xbkConfig');
        $this->tk_config          = model('Xdata')->get('live_AdminConfig:tkConfig');
        $this->zshdWebcast_config = model('Xdata')->get('live_AdminConfig:zshdWebcastConfig');        
        if ($this->zshdWebcast_config['api_url'] && substr($this->zshdWebcast_config['api_url'], -1, 1) != '/') {
            $this->zshdWebcast_config['api_url'] = $this->zshdWebcast_config['api_url'] . '/';
        }
        $this->bjy_config         = model('Xdata')->get('live_AdminConfig:bjyConfig');

        parent::_initialize();

        OPEN_SCHOOL && $this->is_agent      = D('School', 'school')->isAgent($this->school_id);
        OPEN_SCHOOL && $this->default_mhmId = D('School', 'school')->getDefaultSchol('id');
        if(!$this->is_agent){
            $this->pageTitle['index']     = '已审';
            $this->pageTitle['activity']  = '待审';
            $this->pageTitle['closeLive'] = '回收站';
            $this->pageTitle['addLive']   = '添加';
            $this->pageTitle['export']    = '导出';

            $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('live/AdminLive/index'));
            $this->pageTab[] = array('title' => '待审', 'tabHash' => 'activity', 'url' => U('live/AdminLive/index', array('activity' => '1')));
            $this->pageTab[] = array('title' => '回收站', 'tabHash' => 'closeLive', 'url' => U('live/AdminLive/closeLive'));
            $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addLive', 'url' => U('live/AdminLive/addLive'));
            $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('live/AdminLive/export'));
        }
    }

    /**
     * 直播课堂列表
     */
    public function index()
    {
        $_REQUEST['tabHash'] = 'index';

        if (OPEN_SCHOOL && !$this->school_id) {
            $this->pageButton[] = array('title' => '允许分销', 'onclick' => "admin.enableMount(0,'Live')");
            $this->pageButton[] = array('title' => '禁止分销', 'onclick' => "admin.disableMount(0,'Live')");
        }
        //搜索字段
        $this->searchKey = array('id', 'uid', 'teacher_id', 'video_title', 'v_price', 't_price', 'video_score', 'is_charge', 'is_best', array('listingtime', 'listingtime2'));

        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");

        if($this->is_agent){
            $this->pageKeyList  = array('id', 'video_title', 'cover', 't_price', 'speaker_name', 'uid', 'video_score', 'video_order_count', 'video_order_count_mark', 'listingtime',
            'uctime', 'is_best', 'is_charge', 'is_activity', 'is_open', 'live_type', 'DOACTION');
            $this->pageButton[] = array('title' => '取消代理', 'onclick' => "admin.cancelAgent('', {$this->is_agent}, 2)");
            $this->searchKey    = delValInArray($this->searchKey, ['uid', 'v_price']);
        }else{
            $this->pageKeyList = array('id', 'video_title', 'cover', 'v_price', 't_price', 'speaker_name', 'uid', 'video_score', 'video_order_count', 'video_order_count_mark', 'listingtime',
            'uctime', 'maxmannums', 'is_best', 'is_charge', 'is_activity', 'is_open', 'live_type', 'DOACTION');

            if ($this->open_school) {
                array_splice($this->pageKeyList, 5, 0, ['mhm_title']);
                array_splice($this->searchKey, 5, 0, ['mhm_id']);
            }
            $this->pageButton[] = array('title' => "禁用", 'onclick' => "admin.doaction('','ColseLive',9)");
        }

        $this->opt['video_score'] = array('0' => '不限', '1' => '★ （一星）', '2' => '★★ （二星）', '3' => '★★★ （三星）', '4' => '★★★★ （四星）', '5' => '★★★★★ （五星）');
        $this->opt['is_best']     = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_charge']   = array('0' => '不限', '1' => '否', '2' => '是');

        $this->opt['quanzhong'] = array('best_sort asc' => '精选推荐');

        if ($this->open_school) {
            $school              = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
            $this->opt['mhm_id'] = $school ? $school + [0 => '请选择'] : [0 => '请选择'];
            // $all_speaker         = M('zy_teacher')->where('is_del=0 AND verified_status=1')->getField('id,name');
        } else {
            // $all_speaker         = M('zy_teacher')->where(['is_del' => 0, 'mhm_id' => $this->school_id])->getField('id,name');
        }
        // $this->opt['teacher_id'] = $all_speaker ? array('0' => '请选择') + $all_speaker : array('0' => '请选择');
        // 数据的格式化
        $order    = 'id desc';
        $activity = 0;
        if (t($_GET['activity'] == 1)) {
            $_REQUEST['tabHash']      = 'activity';
            $this->pageTitle['index'] = '待审';
            $activity                 = t($_GET['activity']);
            $this->searchPostUrl      = U('live/AdminLive/index', ['activity' => 1, 'tabHash' => 'activity']);
        }else{
            $url = U('live/AdminLive/index', array('tabHash' => 'index'));
            if(!$this->is_agent){
                $this->pageButton[] = array('title' => '销量排行', 'onclick' => "admin.courseSaleSort(1, '$url')");
                $this->pageButton[] = array('title' => '业绩排行', 'onclick' => "admin.courseSaleSort(2, '$url')");
            }
            $this->searchPostUrl = $url;
        }
            
        $map['is_del'] = 0;

        if(OPEN_SCHOOL && $this->is_agent){
            $list = $this->_getAgentData($this->is_agent);
        }else{
            $list = $this->_getLiveList('index', 20, $order, $map, $activity);
        }
        
        $this->displayList($list);
    }

    /**
     * 直播课堂列表
     */
    public function closeLive()
    {
        $_REQUEST['tabHash'] = 'closeLive';

        $this->pageKeyList = array('id', 'uid', 'video_title', 'speaker_name', 'v_price', 't_price', 'video_score', 'cover', 'listingtime',
            'uctime', 'is_best', 'is_charge', 'is_open', 'live_type', 'DOACTION');

        //搜索字段
        $this->searchKey    = array('id', 'uid', 'teacher_id', 'video_title', 'v_price', 't_price', 'video_score', 'is_charge', 'is_best', array('listingtime', 'listingtime2'));
        $this->pageButton[] = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => "删除", 'onclick' => "admin.doaction('','ColseLive',9,1)");

        $this->opt['video_score'] = array('0' => '不限', '1' => '★ （一星）', '2' => '★★ （二星）', '3' => '★★★ （三星）', '4' => '★★★★ （四星）', '5' => '★★★★★ （五星）');
        $this->opt['is_best']     = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_charge']   = array('0' => '不限', '1' => '否', '2' => '是');

        $this->opt['quanzhong'] = array('best_sort asc' => '精选推荐', 'best_like_sort asc' => '喜欢推荐', 'cete_floor_sort asc' => '分类楼层推荐', 're_free_sort asc' => '天天特价推荐');
        if ($this->open_school) {
            array_splice($this->pageKeyList, 2, 0, ['mhm_title']);
            array_splice($this->searchKey, 2, 0, ['mhm_id']);
            $school              = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['mhm_id'] = $school ? $school + [0 => '请选择'] : [0 => '请选择'];
        }

        $all_speaker             = M('zy_teacher')->where('is_del=0')->getField('id,name');
        $this->opt['teacher_id'] = $all_speaker ? array('0' => '请选择') + $all_speaker : array('0' => '请选择');

        // 数据的格式化
        $order         = 'id desc';
        $map['is_del'] = 1;
        $list          = $this->_getLiveList('closeLive', 20, $order, $map);

        $this->displayList($list);
    }

    /**
     * 创建课堂直播课堂
     */
    public function addLive()
    {
        if (isset($_POST)) {
            if (empty($_POST['video_title'])) {$this->error("名称不能为空");}
            if (empty($_POST['live_levelhidden'])) {$this->error("请选择分类");}
            if ($this->open_school && empty($_POST['mhm_id'])) {$this->error("机构ID不能为空");}
            if (empty($_POST['cover'])) {$this->error("请上传直播课堂封面");}
            if (empty($_POST['video_intro'])) {$this->error("直播课堂简介信息不能为空");}
            if ($_POST['v_price'] == '') {$this->error("市场价格不能为空");}
            if (!is_numeric($_POST['v_price'])) {$this->error('市场价格必须为数字');}
            if ($_POST['t_price'] == '') {$this->error("销售价格不能为空");}
            if (!is_numeric($_POST['t_price'])) {$this->error('销售价格必须为数字');}
            if (empty($_POST['listingtime'])) {$this->error("上架时间不能为空");}
            if (empty($_POST['uctime'])) {$this->error("下架时间不能为空");}
            if (strtotime($_POST['uctime']) < strtotime($_POST['listingtime'])) {$this->error("下架时间不能小于上架时间");}
            if (empty($_POST['maxmannums'])) {$this->error("最大并发量不能为空");}
            if (!is_numeric($_POST['maxmannums']) || preg_match("/^-[0-9]+(\.[0-9]+)?$/", $_POST['maxmannums'])) {$this->error('最大并发量格式错误');}
            if (intval($_POST['video_order_count_mark']) > intval($_POST['view_nums_mark']) && !$this->school_id) {
                $this->error("学习人数不能大于浏览人数");
            }

            $myAdminLevelhidden       = getCsvInt(t($_POST['live_levelhidden']), 0, true, true, ','); //处理分类全路径
            $fullcategorypath         = explode(',', $_POST['live_levelhidden']);
            $category                 = array_pop($fullcategorypath);
            $category                 = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况
            $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
            $data['video_category']   = $category == '0' ? array_pop($fullcategorypath) : $category;
            $time                     = time();
            if ($this->base_config['live_opt'] == 6) {
                //cc小班课
                if ($_POST['maxmannums'] > $this->cc_config['xbk_max_users']) {
                    $this->error("最大并发量不能大于" . $this->cc_config['xbk_max_users']);
                }
            } else if ($this->base_config['live_opt'] == 7) {
                //classin
                $time = time();
                //eeo注册用户
                $user_url = $this->eeo_xbkConfig['api_url'] . "register";

                //讲师信息
                $speaker      = M('zy_teacher')->where("id=" . intval(t($_POST['teacher_id'])))->field('id,uid,name,info')->find();
                $user_info    = M('user')->where(['uid' => $speaker['uid']])->field('phone,password')->find();
                $speaker_info = M('user_verified')->where("uid=" . intval($speaker['uid']))->field('id,uid,phone,realname,idcard')->find();

                if (!$user_info['phone']) {
                    $this->error("该用户未绑定手机号");
                }

                $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
                $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . $time);
                $query_public_data['timeStamp'] = $time;
                $query_user_data['telephone']   = $user_info['phone']; //? : $speaker_info['phone']
                $query_user_data['nickname']    = $speaker['name'];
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

                $url = $this->eeo_xbkConfig['api_url'] . "addCourse";

                $query_live_data['SID']                = $this->eeo_xbkConfig['api_key'];
                $query_live_data['safeKey']            = md5($this->eeo_xbkConfig['api_secret'] . $time);
                $query_live_data['timeStamp']          = $time;
                $query_live_data['courseName']         = t($_POST['video_title']);
                $query_live_data['expiryTime']         = strtotime($_POST['uctime']);
                $query_live_data['mainTeacherAccount'] = $speaker_info['phone'];
                $query_live_data['courseIntroduce']    = t($_POST['video_binfo']);

                $live_res = getDataByPostUrl($url, $query_live_data);

                if ($live_res->error_info->errno != 1) {
                    $this->error($live_res->error_info->error);
                }
            } else if ($this->base_config['live_opt'] == 11) {
                //百家云小班课
                if ($_POST['maxmannums'] > $this->bjy_config['xbk_max_users']) {
                    $this->error("最大并发量不能大于" . $this->bjy_config['xbk_max_users']);
                }
            }
            $data['live_type'] = intval($this->base_config['live_opt']);
            
            $data['uid']            = $this->mid;
            $data['live_course_id'] = $live_res->data;
            $data['ctime']          = $time;
            $data['type']           = 2;
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $data['is_activity'] = 1;
            } else if ($this->school_id) {
                //机构管理员
                //获取审核配置
                $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch')['school_platform_switch'];
                if($verify_config != 1){
                    $data['is_activity'] = 3;
                }else{
                    $data['is_activity'] = 1;
                }
            } else {
                //单机构
                $data['is_activity'] = 1;
            }
            $data['video_title']            = t($_POST['video_title']);
            $data['keyws'] = t($_POST['keyws']);
            $data['description'] = t($_POST['description']);
            $data['cover']                  = intval($_POST['cover']);
            $data['video_binfo']            = $_POST['video_binfo'];
            $data['video_intro']            = $_POST['video_intro'];
            $data['term']                   = $_POST['term'] ?: 0;
            $data['str_tag']                = $_POST['str_tag'];
            $data['mhm_id']                 = intval(t($_POST['mhm_id'])) ?: $this->school_id;
            $data['teacher_id']             = intval(t($_POST['teacher_id']));
            $data['maxmannums']             = intval($_POST['maxmannums']);
            $data['is_charge']              = intval($_POST['is_charge']);
            $data['is_best']                = intval($_POST['is_best']);
            $data['best_sort']              = intval($_POST['best_sort']);
            $data['v_price']                = floatval($_POST['v_price']);
            $data['t_price']                = floatval($_POST['t_price']);
            $data['listingtime']            = strtotime($_POST['listingtime']);
            $data['uctime']                 = strtotime($_POST['uctime']);
            $data['video_score']            = intval($_POST['video_score']) * 20;
            $data['vip_level']              = intval($_POST['vip_level']); //vip等级
            $data['videofile_ids']          = isset($_POST['attach'][0]) ? intval($_POST['attach'][0]) : 0; //课件id
            $data['video_order_count_mark'] = intval($_POST['video_order_count_mark']); //学习人数
            $data['view_nums_mark']         = intval($_POST['view_nums_mark']);
            $data['show_place']             = OPEN_SCHOOL ? intval($_POST['show_place']) : 0; //显示位置
            $data['is_mount']               = OPEN_SCHOOL ? intval($_POST['is_mount']) : 0;
            $res                            = D('Live', 'live')->add($data);

            $this->assign('jumpUrl', U('live/AdminLive/index'));

            if (!$res) {
                $this->error("添加失败");
            }

            $this->success("添加成功");
        } else {
            $_REQUEST['tabHash'] = 'addLive';
            $this->onload[]      = 'admin.addLive()';
            $live_info           = array();

            //$this->onsubmit = 'admin.checkLive(this)';
            $this->opt['video_score']               = array('1' => '★ （一星）', '2' => '★★ （二星）', '3' => '★★★ （三星）', '4' => '★★★★ （四星）', '5' => '★★★★★ （五星）');
            $this->opt['is_best']                   = array('0' => '否', '1' => '是');
            $this->opt['is_charge']                 = array('0' => '否', '1' => '是');

            $this->notEmpty    = array('video_title', 'live_cate', 'teacher_id', 'cover', 'video_binfo', 'video_intro', 'maxmannums', 'v_price', 't_price', 'listingtime', 'uctime');
            $this->pageKeyList = array(
                'video_title','keyws','description', 'live_cate', 'mhm_id', 'teacher_id', 'cover', 'term', 'vip_level', 'videofile_ids',
                'str_tag', 'video_score', 'v_price', 't_price', 'video_order_count_mark',
                'view_nums_mark', 'listingtime', 'uctime', 'maxmannums', 'is_charge',
                'is_best', 'best_sort', 'show_place','video_binfo', 'video_intro'
            );
            if (OPEN_SCHOOL && !$this->school_id) {
                array_splice($this->notEmpty, 2, 0, ['mhm_id']);
                $this->pageKeyList[]   = 'is_mount';
                $this->opt['is_mount'] = [0 => '否', 1 => '是'];
                $this->opt['show_place'] = array('0' => '机构和平台', '1' => '平台', '2' => '机构');
            } else if ($this->school_id) {
                $this->pageKeyList = delValInArray($this->pageKeyList, ['mhm_id', 'video_order_count_mark',
                    'view_nums_mark']);
                $this->opt['show_place'] = array('0' => '机构和平台','2' => '机构');
            } else {
                $this->pageKeyList = delValInArray($this->pageKeyList, ['mhm_id', 'show_place']);
            }

            ob_start();
            echo W('CategoryLevel', array('table' => 'zy_currency_category', 'id' => 'live_level'));
            $output = ob_get_contents();
            ob_end_clean();
            $live_info['live_cate'] = $output;

            ob_start();
            echo W('UploadAttach', array('limit' => 1, 'inputname' => 'attach'));
            $videofile = ob_get_contents();
            ob_end_clean();
            $live_info['videofile_ids'] = $videofile;

            if ($this->open_school) {
                //机构
                $all_school          = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
                $all_school          = $all_school ? array('0' => '请选择') + $all_school : array('0' => '请选择');
                $this->opt['mhm_id'] = $all_school;
            }

            //讲师
            $all_speaker             = M('zy_teacher')->where(['is_del' => 0, 'mhm_id' => $this->school_id])->getField('id,name');
            $this->opt['teacher_id'] = $all_speaker ? array('0' => '请选择') + $all_speaker : array('0' => '请选择');

            //获取会员等级
            $vip_level              = M('user_vip')->where('is_del=0')->order('sort asc')->getField('id,title');
            $this->opt['vip_level'] = $vip_level ? array('0' => '请选择') + $vip_level : array('0' => '请选择');

            $this->savePostUrl = U('live/AdminLive/addLive');
            $open_school       = OPEN_SCHOOL;
            $is_admin          = is_admin($this->mid) ?: 0;
            $cc_max_user_num   = $this->base_config['live_opt'] == 6 ? $this->cc_config['xbk_max_users'] : 0;
            $this->onsubmit    = "admin.SubmitCheck($open_school, $is_admin, $cc_max_user_num)";
            $this->displayConfig($live_info);
        }
    }

    /**
     * 编辑课堂直播课堂
     */
    public function editLive()
    {
        if (isset($_POST)) {
            if (empty($_POST['video_title'])) {$this->error("名称不能为空");}
            if (empty($_POST['live_levelhidden'])) {$this->error("请选择分类");}
            /*if(OPEN_SCHOOL){
            $t_mhm_id = M('zy_teacher')->where(['id' => $_POST['teacher_id']])->getField('mhm_id');
            if ($_POST['mhm_id'] != $t_mhm_id) {
            $this->error("讲师所属机构和课程所属机构需保持一致");
            }
            }*/

            if (empty($_POST['cover'])) {$this->error("请上传直播课堂封面");}
            if (empty($_POST['video_intro'])) {$this->error("直播简介不能为空");}
            if (empty($_POST['maxmannums'])) {$this->error("最大并发量不能为空");}
            if (!is_numeric($_POST['maxmannums']) || preg_match("/^-[0-9]+(\.[0-9]+)?$/", $_POST['maxmannums'])) {$this->error('最大并发量格式错误');}
            if ($_POST['v_price'] == '') {$this->error("市场价格不能为空");}
            if (!is_numeric($_POST['v_price'])) {$this->error('市场价格必须为数字');}
            if ($_POST['t_price'] == '') {$this->error("销售价格不能为空");}
            if (!is_numeric($_POST['t_price'])) {$this->error('销售价格必须为数字');}
            if (empty($_POST['listingtime'])) {$this->error("上架时间不能为空");}
            if (empty($_POST['uctime'])) {$this->error("下架时间不能为空");}
            if (strtotime($_POST['uctime']) < strtotime($_POST['listingtime'])) {$this->error("下架时间不能小于上架时间");}
            if (intval($_POST['video_order_count_mark']) > intval($_POST['view_nums_mark'])) {
                $this->error("学习人数不能大于浏览人数");
            }

            $myAdminLevelhidden       = getCsvInt(t($_POST['live_levelhidden']), 0, true, true, ','); //处理分类全路径
            $fullcategorypath         = explode(',', $_POST['live_levelhidden']);
            $category                 = array_pop($fullcategorypath);
            $category                 = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况
            $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
            $data['video_category']   = $category == '0' ? array_pop($fullcategorypath) : $category;

            $video_info = M('zy_video')->where('id =' . intval($_POST['id']))->field('teacher_id,live_course_id,live_type')->find();

            //classin
            if ($video_info['live_type'] == 7) {
                $time = time();

                //讲师信息
                $speaker      = M('zy_teacher')->where("id=" . intval(t($_POST['teacher_id'])))->field('id,uid,name,info')->find();
                $user_info    = M('user')->where(['uid' => $speaker['uid']])->field('phone,password')->find();
                $speaker_info = M('user_verified')->where("uid=" . intval($speaker['uid']))->field('id,uid,phone,realname,idcard')->find();

                if (!$user_info['phone']) {
                    //&& !$speaker_info['phone']
                    $this->error("该用户未绑定手机号");
                }

                if ($video_info['teacher_id'] != $_POST['teacher_id']) {

                    //eeo注册用户
                    $user_url = $this->eeo_xbkConfig['api_url'] . "register";

                    $query_public_data['SID']       = $this->eeo_xbkConfig['api_key'];
                    $query_public_data['safeKey']   = md5($this->eeo_xbkConfig['api_secret'] . $time);
                    $query_public_data['timeStamp'] = $time;
                    $query_user_data['telephone']   = $user_info['phone']; // ? : $speaker_info['phone']
                    $query_user_data['nickname']    = $speaker['name'];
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

                    $change_teacher_url = $this->eeo_xbkConfig['api_url'] . "modifyCourseTeacher";

                    $querychange__teacher_data['courseId']       = $video_info['live_course_id'];
                    $querychange__teacher_data['teacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];

                    $live_change_teacher_res = getDataByPostUrl($change_teacher_url, array_merge($query_public_data, $querychange__teacher_data));

                    if ($live_change_teacher_res->error_info->errno != 1 && $live_change_teacher_res->error_info->errno != 133) {
                        $this->error("eeo讲师操作失败");
                    }
                }

                $url = $this->eeo_xbkConfig['api_url'] . "editCourse";

                $query_live_data['SID']                = $this->eeo_xbkConfig['api_key'];
                $query_live_data['safeKey']            = md5($this->eeo_xbkConfig['api_secret'] . $time);
                $query_live_data['timeStamp']          = $time;
                $query_live_data['courseId']           = $video_info['live_course_id'];
                $query_live_data['courseName']         = t($_POST['video_title']);
                $query_live_data['expiryTime']         = strtotime($_POST['uctime']);
                $query_live_data['mainTeacherAccount'] = $user_info['phone'] ?: $speaker_info['phone'];
                $query_live_data['courseIntroduce']    = t($_POST['video_binfo']);

                $live_res = getDataByPostUrl($url, $query_live_data);

                if ($live_res->error_info->errno != 1) {
                    $this->error($live_res->error_info->error);
                }
            } else if ($video_info['live_type'] == 6) {
                if ($_POST['maxmannums'] > $this->cc_config['xbk_max_users']) {$this->error("最大并发量不能大于" . $this->cc_config['xbk_max_users']);}
            } else if ($video_info['live_type'] == 11) {
                if ($_POST['maxmannums'] > $this->bjy_config['xbk_max_users']) {$this->error("最大并发量不能大于" . $this->bjy_config['xbk_max_users']);}
            }

            $data['uid']         = $this->mid;
            $data['utime']       = time();
            $data['video_title'] = $video_title = t($_POST['video_title']);
            $data['keyws'] = t($_POST['keyws']);
            $data['description'] = t($_POST['description']);
            $data['cover']       = intval($_POST['cover']);
            $data['video_binfo'] = $_POST['video_binfo'];
            $data['video_intro'] = $_POST['video_intro'];
            $data['term']        = $_POST['term'] ?: 0;
            $data['str_tag']     = $_POST['str_tag'];

            $data['mhm_id'] = OPEN_SCHOOL ? ($this->school_id ? $this->school_id : intval($_POST['mhm_id'])) : 0;

            $data['teacher_id']             = intval($_POST['teacher_id']);
            $data['video_score']            = intval($_POST['video_score']) * 20;
            $data['maxmannums']             = $maxmannums             = intval($_POST['maxmannums']);
            $data['is_charge']              = intval($_POST['is_charge']);
            $data['is_best']                = intval($_POST['is_best']);
            $data['best_sort']              = intval($_POST['best_sort']);
            $data['v_price']                = floatval($_POST['v_price']);
            $data['t_price']                = floatval($_POST['t_price']);
            $data['listingtime']            = $start            = strtotime($_POST['listingtime']);
            $data['uctime']                 = $uctime                 = strtotime($_POST['uctime']);
            $data['vip_level']              = intval($_POST['vip_level']); //vip等级
            $data['videofile_ids']          = isset($_POST['attach'][0]) ? intval($_POST['attach'][0]) : 0; //课件id
            $data['video_order_count_mark'] = intval($_POST['video_order_count_mark']); //学习人数
            $data['view_nums_mark']         = intval($_POST['view_nums_mark']);
            $data['is_mount']               = OPEN_SCHOOL ? intval($_POST['is_mount']) : 0;
            $data['show_place']             = OPEN_SCHOOL ? intval($_POST['show_place']) : 0; //显示位置
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $data['is_activity'] = 1;
            } else if ($this->school_id) {
                //机构管理员
                //获取审核配置
                $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch')['school_platform_switch'];
                if($verify_config != 1){
                    $data['is_activity'] = 3;
                }else{
                    $data['is_activity'] = 1;
                }
            }

            $map['id'] = $course_id = intval($_POST['id']);

            $res = D('Live', 'live')->updateLiveInfo($map, $data);

            if (isset($data['crow_id']) && !empty($data['crow_id']) && $res) {
                $crowData           = array();
                $crowData['vstime'] = $data['listingtime']; //课程开始时间
                $crowData['vetime'] = $data['uctime']; //课程结束时间
                $crowRst            = M('Crowdfunding')->where(array('id' => $data['crow_id']))->save($crowData);
                if ($crowRst === false) {
                    $this->error("添加失败");
                }
            }
            if ($res) {
                $this->assign('jumpUrl', U('live/AdminLive/index'));
                $this->success("编辑成功");
            } else {
                $this->error("编辑失败");
            }
        } else {
            $_REQUEST['tabHash'] = 'editLive';
            $live_id             = intval($_GET['id']);
            $live_info           = D('Live')->where(array('id' => $live_id))->find();
            $tid                 = $live_info['teacher_id'];
            $this->onload[]      = "admin.addLive($tid)";

            $this->notEmpty = array(
                'video_title', 'live_cate', 'cover', 'video_binfo', 'video_intro',
                'maxmannums', 'v_price', 't_price', 'listingtime', 'uctime',
            );
            $list_array = array(
                'id', 'video_title','keyws','description', 'live_cate', 'mhm_id', 'teacher_id', 'cover', 'term', 'vip_level', 'videofile_ids', 'str_tag', 'video_score','maxmannums', 'v_price', 't_price', 'video_order_count_mark', 'view_nums_mark',
                'listingtime', 'uctime', 'is_charge', 'is_best', 'best_sort', 'show_place', 'video_binfo',
                'video_intro'
            );
            if (OPEN_SCHOOL && !$this->school_id) {
                $this->pageKeyList = $list_array;
                array_splice($this->notEmpty, 2, 0, ['mhm_id']);
                $this->pageKeyList[]   = 'is_mount';
                $this->opt['is_mount'] = [0 => '否', 1 => '是'];
                $this->opt['show_place'] = array('0' => '机构和平台', '1' => '平台', '2' => '机构');
            } else if ($this->school_id) {
                $this->pageKeyList = array_values(delValInArray($list_array, ['mhm_id', 'video_order_count_mark',
                    'view_nums_mark']));
                $this->opt['show_place'] = array('0' => '机构和平台', '2' => '机构');
            } else {
                array_splice($list_array, 5, 1);
                $this->pageKeyList = delValInArray($list_array, 'show_place');
            }

            //$this->onsubmit = 'admin.checkLive(this)';
            $this->opt['video_score']               = array('1' => '★ （一星）', '2' => '★★ （二星）', '3' => '★★★ （三星）', '4' => '★★★★ （四星）', '5' => '★★★★★ （五星）');
            $this->opt['is_charge']                 = array('0' => '否', '1' => '是');
            $this->opt['is_best']                   = array('0' => '否', '1' => '是');

            if ($this->open_school) {
                $all_school          = D('School', 'school')->getAllSchol(['is_agent'=>0], 'id,title');
                $all_school          = $all_school ? $all_school : array('0' => '请选择');
                $this->opt['mhm_id'] = $all_school;
                /*admin.addLive()里有获取讲师信息，此处不再获取*/
            } else {
                $all_speaker             = M('zy_teacher')->where(['is_del' => 0, 'mhm_id' => $this->school_id])->getField('id,name');
                $this->opt['teacher_id'] = $all_speaker ? ['0' => '请选择'] + $all_speaker : ['0' => '请选择'];
            }

            //获取会员等级
            $vip_level              = M('user_vip')->where('is_del=0')->order('sort asc')->getField('id,title');
            $this->opt['vip_level'] = $vip_level ? array('0' => '请选择') + $vip_level : array('0' => '请选择');

            if (!empty($live_info['crow_id'])) {
                $this->pageKeyList = array(
                    'id', 'crow_id', 'crow_name', 'video_title', 'live_cate', 'mhm_id',
                    'cover', 'video_binfo', 'video_intro', 'str_tag', 'video_score', 'maxmannums',
                    'v_price', 't_price', 'listingtime', 'uctime', 'is_best', 'is_charge',
                );
                $crow                   = M('crowdfunding')->where(array('id' => $live_info['crow_id']))->find();
                $live_info['crow_name'] = $crow['title'];
            }

            $live_info['listingtime'] = date('Y-m-d H:i:s', $live_info["listingtime"]);
            $live_info['uctime']      = date('Y-m-d H:i:s', $live_info["uctime"]);

            $this->pageTitle['editLive'] = '编辑直播课堂-' . $live_info['video_title'];

            ob_start();
            echo W('CategoryLevel', array('table' => 'zy_currency_category', 'id' => 'live_level', 'default' => trim($live_info['fullcategorypath'], ',')));
            $output = ob_get_contents();
            ob_end_clean();
            $live_info['live_cate'] = $output;

            ob_start();
            echo W('UploadAttach', array('limit' => 1, 'edit' => $live_info['videofile_ids'], 'inputname' => attach));
            $videofile = ob_get_contents();
            ob_end_clean();
            $live_info['videofile_ids'] = $videofile;

            $this->savePostUrl = U('live/AdminLive/editLive');
            $open_school       = OPEN_SCHOOL;
            $is_admin          = is_admin($this->mid) ?: 0;
            $cc_max_user_num   = $live_info['live_type'] == 6 ? $this->cc_config['xbk_max_users'] : null;

            $this->onsubmit = "admin.SubmitCheck($open_school, $is_admin, $cc_max_user_num)";
            $this->displayConfig($live_info);
        }
    }

    /* ——————————第三方直播间-展视互动 training——————————*/

    //直播间
    public function zshdLiveRoom()
    {
        return A('AdminZshdLive', 'live')->zshdLiveRoom();
    }

    //新建直播间
    public function addZshdLiveRoom()
    {
        return A('AdminZshdLive', 'live')->addZshdLiveRoom();
    }

    //编辑直播课时
    public function editZshdLiveRoom()
    {
        return A('AdminZshdLive', 'live')->editZshdLiveRoom();
    }

    /* ——————————第三方直播间-展视互动 Webcast——————————*/

    //直播间
    public function zshdWebcastLiveRoom()
    {
        return A('AdminZshdWebcastLive', 'live')->liveRoom();
    }

    //新建直播间
    public function addZshdWebcastLiveRoom()
    {
        return A('AdminZshdWebcastLive', 'live')->addLiveRoom();
    }

    //编辑直播课时
    public function editZshdWebcastLiveRoom()
    {
        return A('AdminZshdWebcastLive', 'live')->editLiveRoom();
    }

    /* ——————————第三方直播间-CC——————————*/

    //直播间
    public function ccLiveRoom()
    {
        return A('AdminCcLive', 'live')->ccLiveRoom();
    }

    //新建直播间
    public function addCcLiveRoom()
    {
        return A('AdminCcLive', 'live')->addCcLiveRoom();
    }

    //编辑直播间
    public function editCcLiveRoom()
    {
        return A('AdminCcLive', 'live')->editCcLiveRoom();
    }

    /* ——————————第三方直播间-微吼——————————*/

    //直播间
    public function whLiveRoom()
    {
        return A('AdminWhLive', 'live')->whLiveRoom();
    }

    //新建直播间
    public function addWhLiveRoom()
    {
        return A('AdminWhLive', 'live')->addWhLiveRoom();
    }

    //编辑直播间
    public function editWhLiveRoom()
    {
        return A('AdminWhLive', 'live')->editWhLiveRoom();
    }

    /**
     * 微吼直播加密key验证
     * @return bool
     */
    public function whKey()
    {
        $roomid = t($_GET['roomid']);
        //处理加密url
        $wh_auth_value                             = jiami($this->mid . "," . $roomid . "," . time());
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

        $user_info  = M('user')->where("uid={$this->mid}")->field('uname')->find();
        $user_email = $user_info['email'] ?: $user_info['email'] = "eduline@eduline.com";

        if ($auth_res->code == 200) {
            $live_url = "{$this->wh_config['api_url']}/webinar/inituser/{$roomid}?email={$user_email}&name={$user_info['uname']}&k={$wh_auth_value}";
            header('Location:' . $live_url);
        } else {
            return false;
        }
    }

    /* ——————————第三方直播间-CC小班课——————————*/

    //直播间
    public function ccXbkLiveRoom()
    {
        return A('AdminCcXbkLive', 'live')->ccXbkLiveRoom();
    }
    //新建直播间
    public function addCcXbkLiveRoom()
    {
        return A('AdminCcXbkLive', 'live')->addCcXbkLiveRoom();
    }

    //编辑直播间
    public function editCcXbkLiveRoom()
    {
        return A('AdminCcXbkLive', 'live')->editCcXbkLiveRoom();
    }

    /* ——————————第三方直播间-eeo(classin)——————————*/

    //直播间
    public function eeoXbkLiveRoom()
    {
        return A('AdminEeoXbkLive', 'live')->eeoXbkLiveRoom();
    }

    //新建直播间
    public function addEeoXbkLiveRoom()
    {
        return A('AdminEeoXbkLive', 'live')->addEeoXbkLiveRoom();
    }

    //编辑直播间
    public function editEeoXbkLiveRoom()
    {
        return A('AdminEeoXbkLive', 'live')->editEeoXbkLiveRoom();
    }

    /* ——————————第三方直播间-拓课云——————————*/

    //直播间
    public function tkLiveRoom()
    {
        return A('AdminTkLive', 'live')->tkLiveRoom();
    }

    //新建直播间
    public function addTkLiveRoom()
    {
        return A('AdminTkLive', 'live')->addTkLiveRoom();
    }

    //编辑直播间
    public function editTkLiveRoom()
    {
        return A('AdminTkLive', 'live')->editTkLiveRoom();
    }

    /* ——————————第三方直播间-百家云（大班课）——————————*/

    //直播间
    public function bjyLiveRoom()
    {
        return A('AdminBjyLive', 'live')->bjyLiveRoom();
    }

    //新建直播间
    public function addBjyLiveRoom()
    {
        return A('AdminBjyLive', 'live')->addBjyLiveRoom();
    }

    //编辑直播间
    public function editBjyLiveRoom()
    {
        return A('AdminBjyLive', 'live')->editBjyLiveRoom();
    }

    /* ——————————第三方直播间-百家云（小班课）——————————*/

    //直播间
    public function bjyXbkLiveRoom()
    {
        return A('AdminBjyXbkLive', 'live')->bjyXbkLiveRoom();
    }

    //新建直播间
    public function addBjyXbkLiveRoom()
    {
        return A('AdminBjyXbkLive', 'live')->addBjyXbkLiveRoom();
    }

    //编辑直播间
    public function editBjyXbkLiveRoom()
    {
        return A('AdminBjyXbkLive', 'live')->editBjyXbkLiveRoom();
    }

    /* ——————————第三方直播间-END——————————*/

    /**
     * 解析直播课堂列表数据
     * @param integer $limit 结果集数目，默认为20
     * @param $order 排序
     * @return array 解析后的直播列表数据
     */
    private function _getLiveList($type, $limit, $order, $map, $activity)
    {
        $sale_sort = false;
        if (isset($_POST)) {
            $_POST['id']        && $map['id']     = intval($_POST['id']);
            $_POST['uid']       && $map['uid']    = array('in', (string) $_POST['uid']);
            $_POST['mhm_id']    && $map['mhm_id'] = intval($_POST['mhm_id']);

            // 后台搜索将主讲人设置成下拉框时使用
            // $_POST['teacher_id'] && $map['teacher_id']   = intval($_POST['teacher_id']);
            // 后台搜索将主讲人设置成用户选择时使用
            // $_POST['teacher_id'] && $map['teacher_id']   = M('zy_teacher')->where(['uid'=>intval($_POST['teacher_id']))->getField('id'); // 讲师的用户名，非讲师名
            // 后台搜索将主讲人设置成文本框时使用
            if ($_POST['teacher_id']) {
                $ids               = M('zy_teacher')->where(['name' => ['like', '%' . $_POST['teacher_id'] . '%']])->getField('id,id');
                $map['teacher_id'] = ['in', implode(',', $ids)];
            }

            $_POST['video_title']       && $map['video_title'] = array('like', '%' . t($_POST['video_title']) . '%');
            $_POST['v_price']           && $map['v_price']     = floatval($_POST['v_price']);
            $_POST['t_price']           && $map['t_price']     = floatval($_POST['t_price']);

            $arr                                               = [1 => 0, 2 => 1];
            $_POST['is_best']           && $map['is_best']     = $arr[$_POST['is_best']];
            $_POST['is_charge']         && $map['is_charge']   = $arr[$_POST['is_charge']];

            if ($_POST['video_score'] != 0) {
                $_POST['video_score']   && $map['video_score'] = intval($_POST['video_score']);
            }

            if (!empty($_POST['listingtime'][0])) {
                $map['listingtime'] = array('egt', strtotime($_POST['listingtime'][0]));
            }
            if (!empty(strtotime($_POST['listingtime'][1]))) {
                $map['uctime'] = array('elt', strtotime($_POST['listingtime'][1]));
            }

            if ($sort = $_POST['sale_sort']) {
                if($sort == 1){
                    $order = 'video_order_count DESC';
                }elseif($sort == 2){
                    $sale_sort = true;
                }
            }
        }
        $map['type']          = 2;
        $map['school_switch'] = 0;

        if ($activity == 1) {
        //待审
            //$is_action = OPEN_SCHOOL && $this->school_id ? ['in', '2,3'] : ['in', '3'];
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $map['is_activity'] = ['in', '3'];
            } else if ($this->school_id) {
                //机构管理员
                $map['_string'] = $sale_sort ? " v.is_activity IN (2,3) OR (v.uid=$this->mid and v.is_activity=0) " : " is_activity IN (2,3) OR (uid=$this->mid and is_activity=0) ";
            } else {
                //单机构
                $map['is_activity'] = 2;
            }
        } else {
            $map['is_activity'] = 1;
        }
        $this->school_id && $map['mhm_id'] = $this->school_id;

        if($sale_sort){
            $join       = 'v LEFT JOIN '. C('DB_PREFIX'). 'zy_order_live o ON o.live_id=v.id';
            $map        = addMapPrefix($map,'v');
            $liveInfo   = D('ZyVideo', 'course')->join($join)->field('v.*,sum(o.price) as sum')->where($map)->group('v.id')->order('sum DESC')->findPage($limit);
        }else{
            $liveInfo   = D('Live')->getAllLiveInfo($limit, $order, $map);
        }
        
        foreach ($liveInfo['data'] as $key => &$val) {
            $val['video_title'] = mStr($val['video_title'], 20);
            $url                = U('live/Index/view', array('id' => $val['id'],'is_look'=> 1));
            $val['video_title'] = getQuickLink($url, $val['video_title'], "未知直播");
            if ($this->open_school) {
                $s_map['id']      = $val['mhm_id'];
                $school_info      = D('School', 'school')->where($s_map)->field('title,doadmin')->find();
                $val['mhm_title'] = getQuickLink(getDomain($school_info['doadmin']), $school_info['title'], '未知机构');
            }
            $teacher_info        = M('zy_teacher')->where('id =' . $val['teacher_id'])->field('id,name')->find();
            $val['speaker_name'] = getQuickLink(U('classroom/Teacher/view', ['id' => $teacher_info['id']]), $teacher_info['name'], '未知讲师');
            $val['uid']          = getUserSpace($val['uid'], null, '_blank');
            $val['listingtime']  = date('Y-m-d H:i:s', $val["listingtime"]);
            $val['uctime']       = date('Y-m-d H:i:s', $val["uctime"]);
            $val['cover']        = "<img src=" . getCover($val['cover'], 80, 40) . " width='80' height='40'>";
            $val['video_score']  = round($val['video_score'] / 20); // 四舍五入

            // if ($val['video_score'] == 0) {
            //     $val['video_score'] = '';
            // } else if ($val['video_score'] == 20) {
            //     $val['video_score'] = 1;
            // } else if ($val['video_score'] == 40) {
            //     $val['video_score'] = 2;
            // } else if ($val['video_score'] == 60) {
            //     $val['video_score'] = 3;
            // } else if ($val['video_score'] == 80) {
            //     $val['video_score'] = 4;
            // } else if ($val['video_score'] == 100) {
            //     $val['video_score'] = 5;
            // }

            $html_arr           = ["<p style='color: red;'>否</p>","<p style='color: green;'>是</p>"];
            $val['is_best']     = $html_arr[$val['is_best']];
            $val['is_charge']   = $html_arr[$val['is_charge']];

            // if ($val['is_del'] == 0) {
            //     $val['is_open'] = "<p style='color: green;'>否</p>";
            // } else if ($val['is_del'] == 1) {
            //     $val['is_open'] = "<p style='color: red;'>是</p>";
            // }
            $is_activity = $val['is_activity'];
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                if ($is_activity == 3) {
                    $val['is_activity'] = $html_arr[0];
                } else if ($is_activity == 1) {
                    $val['is_activity'] = $html_arr[1];
                }
            } else if ($this->school_id) {
                //机构管理员
                if ($is_activity == 2) {
                    $val['is_activity'] = $html_arr[0];
                } else if ($is_activity == 1) {
                    $val['is_activity'] = $html_arr[1];
                } else if ($is_activity == 3) {
                    $val['is_activity'] = "<p style='color: green;'>提交平台审核</p>";
                } else if ($is_activity == 0) {
                    $val['is_activity'] = "<p style='color: green;'>未通过审核</p>";
                }
            } else {
                //单机构
                if ($is_activity == 2) {
                    $val['is_activity'] = '<span style="color: red;" onclick="admin.doaction(' . $val['id'] . ',\'OpenActivity\'' . ',9)" >否</span>';
                } else if ($is_activity == 1) {
                    $val['is_activity'] = $html_arr[1];
                }
            }

            if ($val['clientJoin'] == 0) {$val['clientJoin'] = '<span style="color: red;">关闭</span>';} else { $val['clientJoin'] = '开启';}

            $live_data_en_arr = [1 => 'zshd', 4 => 'cc', 5 => 'wh', 6 => 'ccXbk', 7 => 'eeoXbk', 8 => 'tk', 9 => 'zshdWebcast', 10 => 'bjy', 11 => 'bjyXbk'];
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                // 启动关闭分销
                if ($val['is_mount']) {
                    $val['DOACTION'] .= '<a href="javascript:admin.disableMount(' . $val['id'] . ',\'Live\')">禁止分销</a> | ';
                } else {
                    $val['DOACTION'] .= '<a href="javascript:admin.enableMount(' . $val['id'] . ',\'Live\')">允许分销</a> | ';
                }
                if ($is_activity == 3) {
                    $videotitle = t($val['video_title']);
                    $tuid       = M('zy_teacher')->where(array('id' => $val['teacher_id']))->getField('uid');
                    $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideo(' . $val['id'] . ',true,' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ')">通过审核</a> | ';
                    $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideo(' . $val['id'] . ',false,' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ')">驳回</a>';

                } else {
                    if ($val['is_del'] == 0) {
                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/add' . ucfirst($live_data_en_arr[$val['live_type']]) . 'LiveRoom', array('id' => $val['id'])) . '">新建直播课时</a> | ';
                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/' . $live_data_en_arr[$val['live_type']] . 'LiveRoom', array('id' => $val['id'])) . '" title="查看此直播课堂下直播课时">直播课时</a> | ';

                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/reviewLive', array('tabHash' => 'reviewLive', 'id' => $val['id'])) . '">评价</a> | ';
                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/editLive', array('id' => $val['id'])) . '">编辑</a> | ';

                        if (!$this->school_id && ($type == 'index' && $_GET['activity'] != 1)) {
                            $val['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/liveUser', array('id' => $val['id'], 'tabHash' => 'liveUser')) . '">学员</a> | ';
                            // $val['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/addCourseOrder', array('id' => $val['id'], 'tabHash' => 'editVideo')) . '">添加</a> | ';
                        }
                    }
                    if ($val['is_del'] == 0) {
                        $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLive\'' . ',9)">禁用</a>';
                    } else {
                        $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLive\'' . ',9)">启用</a>';
                    }
                }

            } else if ($this->school_id) {
                //机构管理员
                if ($is_activity == 2) {
                    //获取审核配置
                    $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
                    if($verify_config['teacher_school_switch'] != 1 && $verify_config['teacher_platform_switch'] == 1){
                        $verify_config_note = '通过';
                    }else{
                        $verify_config_note = '提交平台审核';
                    }
                    $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.activeVideo(' . $val['id'] . ',\'AdminVideo\',true,0)">'.$verify_config_note.'</a> | ';
                    $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.activeVideo(' . $val['id'] . ',\'AdminVideo\',false,0)">驳回</a>';
                } else if ($is_activity == 3) {
                    $val['DOACTION'] .= '<span style="color:grey">等待平台审核</span>';
                } else if ($is_activity == 0) {
                    $val['DOACTION'] .= '<a href="' . U('live/AdminLive/editLive', array('id' => $val['id'])) . '">编辑</a>';
                } else {
                    if ($val['is_del'] == 0) {
                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/add' . ucfirst($live_data_en_arr[$val['live_type']]) . 'LiveRoom', array('id' => $val['id'])) . '">新建直播课时</a> | ';
                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/' . $live_data_en_arr[$val['live_type']] . 'LiveRoom', array('id' => $val['id'])) . '" title="查看此直播课堂下直播课时">直播课时</a> | ';

                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/editLive', array('id' => $val['id'])) . '">编辑</a> | ';

                        if ($type == 'index' && $_GET['activity'] != 1) {
                            $val['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/liveUser', array('id' => $val['id'], 'tabHash' => 'liveUser')) . '">学员</a> | ';
                            // $val['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/addCourseOrder', array('id' => $val['id'], 'tabHash' => 'editVideo')) . '">添加</a> | ';
                        }
                    }
                    if ($val['is_del'] == 0) {
                        $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLive\'' . ',9)">禁用</a>';
                    } else {
                        $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLive\'' . ',9)">启用</a>';
                    }
                }
            } else {
                //单机构
                if ($is_activity == 2) {
                    $videotitle = t($val['video_title']);
                    $tuid       = M('zy_teacher')->where(array('id' => $val['teacher_id']))->getField('uid');
                    $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideo(' . $val['id'] . ',true,' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ')">通过审核</a> | ';
                    $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideo(' . $val['id'] . ',false,' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ')">驳回</a>';
                } else {
                    if ($val['is_del'] == 0) {
                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/add' . ucfirst($live_data_en_arr[$val['live_type']]) . 'LiveRoom', array('id' => $val['id'])) . '">新建直播课时</a> | ';
                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/' . $live_data_en_arr[$val['live_type']] . 'LiveRoom', array('id' => $val['id'])) . '" title="查看此直播课堂下直播课时">直播课时</a> | ';
                        $val['DOACTION'] .= '<a href="' . U('live/AdminLive/editLive', array('id' => $val['id'])) . '">编辑</a> | ';
                    }
                    if ($type == 'index' && $_GET['activity'] != 1) {
                        $val['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/liveUser', array('id' => $val['id'], 'tabHash' => 'liveUser')) . '">学员</a> | ';
                        // $val['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/addCourseOrder', array('id' => $val['id'], 'tabHash' => 'editVideo')) . '">添加</a> | ';
                    }

                    if ($val['is_del'] == 0) {
                        $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'ColseLive\'' . ',9)">禁用</a>';
                    } else {
                        $val['DOACTION'] .= '<a href="javascript:void(0)" onclick="admin.doaction(' . $val['id'] . ',\'OpenLive\'' . ',9)">启用</a>';
                    }
                }
            }
            
            $live_data_zn_arr = [1 => '展视互动(training)', 4 => 'Edline大班课', 5 => '微吼', 6 => 'Eduline小班课', 7 => 'eeo小班课', 8 => '拓课云', 9 => '展示互动(webcast)', 10 => '百家云大班课' , 11 => '百家云小班课'];

            $val['live_type'] = $live_data_zn_arr[$val['live_type']];
        }
        unset($val);
        return $liveInfo;
    }

    /**
     * 获取代理机构直播数据
     */
    private function _getAgentData($sid, $limit=20)
    {
        $order = 'id desc';

        $map['id']            = ["IN", "SELECT vid FROM " . C('DB_PREFIX') . "zy_video_mount WHERE mhm_id={$sid} AND is_del=0"];
        $map['type']          = 2;
        $map['school_switch'] = 0;
        $map['is_del']        = 0;
        $map['mhm_id']        = ['IN', '0,' . intval($this->default_mhmId)];
        $map['is_activity']   = 1;
        $map['listingtime']   = ['LT', time()];
        $map['uctime']        = ['GT', time()];

        if (isset($_POST)) {
            $arr = [1=>0,2=>1];
            $_POST['is_best']       && $map['is_best']      = $arr[$_POST['is_best']];
            $_POST['is_charge']     && $map['is_charge']    = $arr[$_POST['is_charge']];
            $_POST['video_score']   && $map['video_score']  = intval($_POST['video_score']);
            $_POST['id']            && $map['id']           = intval($_POST['id']);
            $_POST['uid']           && $map['uid']          = array('in', (string) $_POST['uid']);
            $_POST['mhm_id']        && $map['mhm_id']       = intval($_POST['mhm_id']);
            $_POST['video_title']   && $map['video_title']  = array('like', '%' . t($_POST['video_title']) . '%');
            $_POST['t_price']       && $map['t_price']      = floatval($_POST['t_price']);
            $_POST['teacher_id']    && $map['teacher_id']   = ['IN', "SELECT id FROM " . C('DB_PREFIX') . "zy_teacher WHERE `name` LIKE '%" . $_POST['teacher_id'] . "%' "];
            
            if (!empty($_POST['listingtime'][0])) {
                $map['listingtime'] = array('egt', strtotime($_POST['listingtime'][0]));
            }
            if (!empty(strtotime($_POST['listingtime'][1]))) {
                $map['uctime']      = array('elt', strtotime($_POST['listingtime'][1]));
            }
        }

        $liveInfo = D('Live')->getAllLiveInfo($limit, $order, $map);

        foreach ($liveInfo['data'] as &$val) {
            $url                 = U('live/Index/view', array('id' => $val['id'], 'is_look'=> 1));
            $val['video_title']  = getQuickLink($url, mStr($val['video_title'], 20), "未知直播");
            $teacher_name        = M('zy_teacher')->where('id =' . $val['teacher_id'])->getField('name');
            $val['speaker_name'] = getQuickLink(U('classroom/Teacher/view', ['id' => $val['teacher_id']]), $teacher_name, '未知讲师');
            $val['uid']          = getUserSpace($val['uid'], null, '_blank');
            $val['listingtime']  = date('Y-m-d H:i:s', $val["listingtime"]);
            $val['uctime']       = date('Y-m-d H:i:s', $val["uctime"]);
            $val['cover']        = "<img src=" . getCover($val['cover'], 80, 40) . " width='80' height='40'>";
            $val['video_score']  = round($val['video_score'] / 20); // 四舍五入
            $val['is_best']      = ($val['is_best'] == 1) ? "<p style='color: green;'>是</p>" : "<p style='color: red;'>否</p>";
            $val['is_charge']    = ($val['is_charge'] == 1) ? "<p style='color: green;'>是</p>":"<p style='color: red;'>否</p>";
            
            $live_data_zn_arr    = [
                1 => '展视互动(training)',
                4 => 'Edline大班课',
                5 => '微吼',
                6 => 'Eduline小班课',
                7 => 'eeo小班课',
                8 => '拓课云',
                9 => '展示互动(webcast)',
                10 => '百家云大班课',
                11 => '百家云小班课'
            ];
            $val['live_type']    = $live_data_zn_arr[$val['live_type']];
            $val['DOACTION']     = '<a href="' . U('course/AdminCourseOrder/liveUser', array('id' => $val['id'], 'tabHash' => 'liveUser')) . '">学员 | </a> ';
            $val['DOACTION']    .= '<a href="javascript:;" onclick="admin.cancelAgent(' . $val['id'] . ', ' . $sid . ', 2)" >取消代理</a>';
        }
        unset($val);
        return $liveInfo;
    }

    /**
     * 禁用直播课堂
     */
    public function doactionColseLive()
    {
        $id   = $_POST['id'];
        $type = intval($_POST['type']);
        if (!$id || !$type) {
            $this->ajaxReturn(null, '参数错误', 0);
        }
        $map['id']   = ['in', $id];
        $map['type'] = 2;
        if (intval($_POST['status']) == 1) {
            $data['is_del'] = 2;
        } else {
            $data['is_del'] = 1;
        }
        $result = D('Live')->where($map)->save($data);

        if (!$result) {
            $this->ajaxReturn(null, '操作失败', 0);
            return;
        }
        //记录日志
        if ($data['is_del'] == 2) {
            $name  = getUsername($this->mid);
            $title = '直播课';
            $ids   = implode(',', $id);
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
        }
        $this->ajaxReturn(null, '操作成功', 1);
    }

    /**
     * 启用直播课堂
     */
    public function doactionOpenLive()
    {
        $id   = intval($_POST['id']);
        $type = intval($_POST['type']);
        if (!$id || !$type) {
            $this->ajaxReturn(null, '参数错误', 0);
        }
        $map['id']   = $id;
        $map['type'] = 2;

        $res = D('Live')->where($map)->save(['is_del' => 0]);

        if (!$res) {
            $this->ajaxReturn(null, '启用失败', 0);
            return;
        }

        $this->ajaxReturn(null, '启用成功', 1);
    }

    /**
     * 启用直播间
     */
    public function doactionOpenLiveRoom()
    {

        $id   = intval($_POST['id']);
        $type = intval($_POST['type']);
        if (!$id || !$type) {
            $this->ajaxReturn(null, '参数错误', 0);
        }
        $map         = array('id' => $id);
        $map['type'] = $type;

        $res = D('Live')->liveRoom->where($map)->save(['is_del' => 0]);
        if (!$res) {
            $this->ajaxReturn(null, '启用失败', 0);
        }

        $this->ajaxReturn(null, '启用成功', 1);
    }

    /**
     * 禁用直播间
     */
    public function doactionColseLiveRoom()
    {
        $id   = intval($_POST['id']);
        $type = intval($_POST['type']);
        if (!$id || !$type) {
            $this->ajaxReturn(null, '参数错误', 0);
        }
        $map         = array('id' => $id);
        $map['type'] = $type;

        $res = D('Live')->liveRoom->where($map)->save(['is_del' => 1]);
        if (!$res) {
            $this->ajaxReturn(null, '禁用失败', 0);
        }

        $this->ajaxReturn(null, '禁用成功', 1);
        exit;
    }

    /**
     * 激活直播间
     */
    public function doactionActiveLiveRoom()
    {
        $id   = intval($_POST['id']);
        $type = intval($_POST['type']);
        if (!$id || !$type) {
            $this->ajaxReturn(null, '参数错误', 0);
        }
        $map = array('id' => $id);

        $res = D('Live')->liveRoom->where($map)->save(['is_active' => 1]);
        if (!$res) {
            $this->ajaxReturn(null, '审核失败', 0);
        }

        $this->ajaxReturn(null, '审核成功', 1);
    }

    /**
     * 彻底删除直播间
     */
    public function doactionDelLiveRoom()
    {
        $id   = intval($_POST['id']);
        $type = intval($_POST['type']);
        if (!$id || !$type) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['type'] = $type;

        $table = D('Live')->liveRoom;
        $map   = array('id' => $id);

        if ($type == 1) {
            $url    = $this->zshd_config['api_url'] . '/room/deleted?';
            $roomid = $table->where($map)->getField('roomid');
            $param  = 'roomId=' . $roomid;

            $hash        = $param . '&loginName=' . $this->zshd_config['api_key'] . '&password=' . md5($this->zshd_config['api_pwd']) . '&sec=true';
            $url         = $url . $hash;
            $delzshdLive = getDataByUrl($url);

            if ($delzshdLive['code'] == 0) {
                $result = $table->where($map)->delete();
                if ($result) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭失败', 0);
            }
        } else if ($type == 3) {
            $data['id'] = intval($_POST['id']);
            $data       = array_merge($data, _ghdata());
            $url        = $this->gh_config['api_url'] . '/openApi/deleteLiveRoom';
            $res        = json_decode(request_post($url, $data), true);
            if ($res['code'] == 0) {
                $result = $table->where($map)->delete();
                if ($result) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭成功', 1);
            }
        } else if ($type == 4) {
            $roomid = $table->where($map)->getField('roomid');

            $delete_live_url = $this->cc_config['api_url'] . '/room/close?';

            $info_map['userid'] = urlencode($this->cc_config['user_id']);
            $info_map['roomid'] = $roomid;

            $time = time();

            //查询服务器
            $live_hash_str        = createLiveHashedQueryString($info_map, $time);
            $delete_live_info_url = $delete_live_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $res = getDataByUrl($delete_live_info_url);

            if ($res['result'] == 'OK') {
                $result = $table->where($map)->delete();
                if ($result) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭失败', 0);
            }
        } else if ($type == 5) {
            $roomid = $table->where($map)->getField('roomid');

            $delete_live_url = $this->wh_config['api_url'] . '/api/vhallapi/v2/webinar/delete';

            $info_map['webinar_id'] = $roomid;
            $info_map['auth_type']  = 2;
            $info_map['app_key']    = t($this->wh_config['api_key']);
            $info_map['signed_at']  = time();
            $info_map['sign']       = createSignQueryString($info_map);

            $res = getDataByPostUrl($delete_live_url, $info_map);

            if ($res->code == 200) {
                $result = $table->where($map)->delete();
                if ($result) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭失败', 0);
            }
        } else if ($type == 6) {
            $roomid = $table->where($map)->getField('roomid');

            $delete_live_url = $this->cc_config['xbk_api_url'] . '/room/close?';

            $info_map['userid'] = urlencode($this->cc_config['user_id']);
            $info_map['roomid'] = $roomid;

            $time = time();

            //查询服务器
            $live_hash_str        = createLiveHashedQueryString($info_map, $time);
            $delete_live_info_url = $delete_live_url . $live_hash_str['str'] . '&time=' . $time . '&hash=' . $live_hash_str['hash'];

            $res = getDataByUrl($delete_live_info_url);

            if ($res['result'] == 'OK') {
                $result = $table->where($map)->delete();
                if ($result) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭失败', 0);
            }
        } else if ($type == 7) {
            $live_course_info = $table->where($map)->field('roomid,live_id')->find();
            $live_course_id   = D('Live')->where(['id' => $live_course_info['live_id']])->getField('live_course_id');

            //eeo注册用户
            $delete_live_url = $this->eeo_xbkConfig['api_url'] . "delCourseClass";

            $query_public_data['SID']           = $this->eeo_xbkConfig['api_key'];
            $query_public_data['safeKey']       = md5($this->eeo_xbkConfig['api_secret'] . time());
            $query_public_data['timeStamp']     = time();
            $query_live_course_data['courseId'] = $live_course_id;
            $query_live_course_data['classId']  = $live_course_info['roomid'];

            $live_course_res = getDataByPostUrl($delete_live_url, array_merge($query_public_data, $query_live_course_data));

            if ($live_course_res->error_info->errno == 1) {
                $result = $table->where($map)->delete();
                if ($result) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭失败', 0);
            }
        } else if ($type == 8) {
            $live_course_info = $table->where($map)->field('roomid,live_id')->find();

            $delete_live_url = "/WebAPI/roomdelete";

            $client = new Client(['base_uri' => $this->tk_config['api_url']]);

            $query_map['key']    = $this->tk_config['api_key'];
            $query_map['serial'] = $live_course_info['roomid'];

            $live_course_res = json_decode($client->get($delete_live_url, ['query' => $query_map])->getBody()->getContents());

            if ($live_course_res->result == 0) {
                $result = $table->where($map)->delete();
                if ($result) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭失败', 0);
            }
        } else if ($type == 9) {
            // 展示互动-Webcast
            $client = new Client(['base_uri' => $this->zshdWebcast_config['api_url']]);
            $roomid = $table->where($map)->getField('roomid');
            // 获取直播列表
            $result = $client->post('deleted', ['form_params' => [
                'webcastId' => $roomid,
                'sec'       => 'true',
                'loginName' => $this->zshdWebcast_config['api_key'],
                'password'  => md5($this->zshdWebcast_config['api_pwd']),
            ]]);
            $result = $result->getBody()->getContents();
            $res    = @json_decode($result, true);
            if ($res['code'] == 0) {
                if ($table->where($map)->delete()) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭失败', 0);
            }
        } else if ($type == 10 || $type == 11) {
            $roomid = $table->where($map)->getField('roomid');

            $delete_live_url = $this->bjy_config['api_url'] . '/openapi/room/delete?';

            $time = time();
            $info_map['partner_id'] = $this->bjy_config['partner_id'];
            $info_map['room_id']    = $roomid;
            $info_map['timestamp']  = $time;

            //sign签名处理
            $live_hash_str = createBjyLiveHashedQueryString($info_map);
            $url           = $delete_live_url . $live_hash_str['str'] .'&sign=' . $live_hash_str['hash'];

            $res = getDataByUrl($url);
            if ($res['code'] == 0 || $res['code'] == 3001 || $res['code'] == 3002) {
                $result = $table->where($map)->delete();
                if ($result) {
                    $this->ajaxReturn(null, '彻底关闭成功', 1);
                } else {
                    $this->ajaxReturn(null, '彻底关闭失败', 0);
                }
            } else {
                $this->ajaxReturn(null, '彻底关闭失败', 0);
            }
        }
    }

    /**
     * 发布回放
     */
    public function doactionPlayback()
    {
        $live_room_id = t($_POST['id']);
        $type         = t($_POST['type']);

        if ($type == 'close') {
            $info = "关闭";
        } else {
            $info = "发布";
        }
        if (!$live_room_id) {
            $this->mzError("请选择要{$info}回放的课时");
        }

        $mod = D('live');

        if ($type == 'close') {
            $playback_res = D('live')->liveRoom->where('id=' . $live_room_id)->save(['is_playback' => 0,'cid'=>0]);
        } else {
            $playback_res = $mod->getLivePlayback($live_room_id);
        }

        if (!$playback_res) {
            $this->mzError($mod->getError());
        } else {
            $this->mzSuccess("{$info}成功");
        }
    }

    /**
     * 导出
     */
    public function export()
    {
        $this->pageKeyList = ['type', 'id_section'];
        if ($this->open_school) {
            array_splice($this->pageKeyList, 0, 0, ['mhm_id']);
            $school    = D('School', 'school')->getAllSchol('', 'id,title');
            $school[0] = '全部';
            ksort($school);
            $this->opt['mhm_id'] = $school;
        }
        $this->opt['type'] = [1 => '已审', 2 => '待审', 3 => '回收站'];
        $this->savePostUrl = U('live/AdminLive/doExport');
        $this->submitAlias = '导出';
        $this->displayConfig(['type' => 1]);
        // dump($this->school_id);
    }

    /**
     * 处理导出
     */
    public function doExport()
    {

        if (!$_POST) {
            header('HTTP/1.1 401 Unauthorized');
            header('status: 401 Unauthorized');
        }
        $_POST['mhm_id'] && $map['mhm_id'] = $_POST['mhm_id'];
        //id区间
        (isset($_POST['id_section']) && $_POST['id_section'] != 0) && $id = t($_POST['id_section']);
        $ids                                                              = explode(',', $id);
        if (count($ids) == 2 && $ids[1] - $ids[0] <= 5000) {
            $map['id'] = ['between', [$ids[0], $ids[1]]];
        } else if (count($ids) == 1 || $ids[1] - $ids[0] > 5000) {
            $map['id'] = ['between', [$ids[0], $ids[0] + 5000]];
        }
        //导出类型
        $type    = intval($_POST['type']);
        $xlsCell = [
            ['id', '编号'],
            ['video_title', '课程名称'],
            ['v_price', '市场价格'],
            ['t_price', '销售价格'],
            ['mhm_id', '机构名称'],
            ['teacher_id', '主讲人'],
            ['uid', '创建者'],
            ['video_score', '评分'],
            ['ocount', '学习人数'],
            ['mcount', '学习人数(营销)'],
            ['listingtime', '创建时间'],
            ['uctime', '下架时间'],
            ['maxmannums', '最大并发量'],
            ['is_charge', '是否免费'],
            ['is_best', '是否精选'],
            ['live_type', '直播类型'],
        ];
        switch ($type) {
            case 1:
                $eTitle  = '直播课(已审)';
                $xlsData = $this->_getExportData($map, 1);
                break;
            case 2:
                $eTitle  = '直播课(待审)';
                $xlsData = $this->_getExportData($map, 0);
                break;
            case 3:
                $xlsCell = [
                    ['id', '编号'],
                    ['uid', '创建人'],
                    ['mhm_id', '机构名称'],
                    ['video_title', '直播课堂标题'],
                    ['teacher_id', '主讲人'],
                    ['v_price', '市场价'],
                    ['t_price', '销售价'],
                    ['video_score', '评分'],
                    ['listingtime', '创建时间'],
                    ['uctime', '下架时间'],
                    ['is_charge', '是否免费'],
                    ['is_best', '是否精选'],
                    ['live_type', '直播类型'],
                ];
                $eTitle  = '直播课(回收站)';
                $xlsData = $this->_getExportData($map, 2);
                break;
        }
        if (!$xlsData) {
            $this->error('暂无数据可导出');exit;
        }
        model('Excel')->export($eTitle, $xlsCell, $xlsData);
    }

    private function _getExportData($map, $activity)
    {
        $map['is_del']                     = 0;
        $map['type']                       = 2;
        $this->school_id && $map['mhm_id'] = $this->school_id;
        if ($activity == 1) {
            $map['is_activity'] = 1;
        } else if ($activity == 2) {
            $map['is_del']      = 1;
            $map['is_activity'] = 1;
        } else {
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $map['is_activity'] = ['in', '3'];
            } else if ($this->school_id) {
                //机构管理员
                $map['_string'] = " is_activity IN (2,3) OR (uid=$this->mid and is_activity=0) ";
            } else {
                //单机构
                $map['is_activity'] = 2;
            }
        }
        $order    = 'id desc';
        $field    = 'id,video_title,mhm_id,teacher_id,uid,listingtime,uctime,video_score,is_best,is_charge,live_type,v_price,t_price,video_order_count_mark,video_order_count,maxmannums';
        $liveInfo = M('Live')->where($map)->order($order)->field($field)->findAll();
        foreach ($liveInfo as &$v) {
            $v['video_title'] = mStr($v['video_title'], 20);
            if ($this->open_school) {
                $v['mhm_id'] = M('school')->where(['id' => $v['mhm_id']])->getField('title');
            }
            $v['teacher_id']  = M('zy_teacher')->where('id =' . $v['teacher_id'])->getField('name');
            $v['uid']         = getUserName($v['uid']);
            $v['listingtime'] = date('Y-m-d H:i:s', $v["listingtime"]);
            $v['uctime']      = date('Y-m-d H:i:s', $v["uctime"]);
            $v['ocount']      = $v['video_order_count'];
            $v['mcount']      = $v['video_order_count_mark'];
            unset($v['video_order_count'], $v['video_order_count_mark']);
            $v['video_score'] = $v['video_score'] / 20 == 0 ? '' : floor($v['video_score'] / 20);
            $v['is_best']     = $v['is_best'] == 0 ? "否" : "是";
            $v['is_charge']   = $v['is_charge'] == 0 ? "否" : "是";

            if ($activity != 1) {
                if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
                    if ($v['is_activity'] == 3) {
                        $v['is_activity'] = '否';
                    }
                } else if ($this->school_id) {
            //机构管理员
                    if ($v['is_activity'] == 2) {
                        $v['is_activity'] = '否';
                    } else if ($v['is_activity'] == 3) {
                        $v['is_activity'] = "提交平台审核";
                    } else if ($v['is_activity'] == 0) {
                        $v['is_activity'] = "未通过审核";
                    }
                } else {
            //单机构
                    if ($v['is_activity'] == 2) {
                        $v['is_activity'] = '否';
                    }
                }
            }
            $live_data_zn_arr = [1 => '展视互动(training)', 4 => 'Eduline大班课', 5 => '微吼', 6 => 'Eduline小班课', 7 => 'eeo小班课', 8 => '拓课云', 9 => '展示互动(webcast)', 10 => '百家云大班课' , 11 => '百家云小班课'];

            $v['live_type'] = $live_data_zn_arr[$v['live_type']];
        }
        unset($v);
        return $liveInfo;
    }

    /*******************************************评论开始******************/
    /**
     * 直播对应的评价
     */
    public function reviewLive()
    {
        $_REQUEST['tabHash']           = 'reviewLive';
        $this->pageTab[]               = array('title' => '直播评价列表', 'tabHash' => 'reviewLive', 'url' => U('live/AdminLive/reviewLive', array('id' => $_GET['id'])));
        $this->pageTitle['reviewLive'] = '直播评价列表';
        if (!$_GET['id']) {
            $this->error('请选择要查看的评价');
        }

        $field             = 'id,uid,oid,review_description,star,review_comment_count';
        $this->pageKeyList = array('id', 'review_description', 'uid', 'oid', 'star', 'review_comment_count', 'DOACTION');
        $map['oid']        = intval($_GET['id']);
        $map['parent_id']  = 0; //父类id为0
        $map['type']       = 1;
        $data              = D('ZyReview', 'classroom')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $video_title                    = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $url                            = U('live/Index/view', array('id' => $vo['oid']));
            $data['data'][$key]['oid']      = getQuickLink($url, $video_title, "未知课程");
            $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $data['data'][$key]['DOACTION'] = '<a href="' . U('live/AdminLive/reviewCommentVideo', array('oid' => $vo['oid'], 'id' => $vo['id'], 'tabHash' => 'reviewCommentVideo')) . '">查看评论</a> | <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ')">删除(连带删除回复)</a>';
            $data['data'][$key]['star']     = $vo['star'] / 20;
        }
        $this->displayList($data);
    }

    /**
     * 评价对应的回复
     */
    public function reviewCommentVideo()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的评论');
        }

        $this->pageTab[]                       = array('title' => '评论列表', 'tabHash' => 'reviewCommentVideo', 'url' => U('live/AdminLive/reviewCommentVideo', array('oid' => $_GET['oid'], 'id' => $_GET['id'])));
        $this->pageButton[]                    = array('title' => '删除', 'onclick' => "admin.delReviewAll('delReview')");
        $this->pageTitle['reviewCommentVideo'] = '评论列表';
        $field                                 = 'id,uid,oid,review_description';
        $this->pageKeyList                     = array('id', 'uid', 'review_description', 'oid', 'DOACTION');
        $map['parent_id']                      = intval($_GET['id']); //父类id为问题id
        $map['oid']                            = intval($_GET['oid']);
        $map['type']                           = 1;
        $data                                  = D('ZyReview', 'classroom')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $video_title                    = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $url                            = U('live/Index/view', array('id' => $vo['oid']));
            $data['data'][$key]['oid']      = getQuickLink($url, $video_title, "未知课程");
            $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $data['data'][$key]['DOACTION'] = "<a href=javascript:admin.reviewhuifu(" . $vo['id'] . ",'delreviewhuifu');>删除回复</a>";
        }
        $this->displayList($data);
    }

    /**
     * 删除提问、回答、评论
     *
     */
    public function delProperty()
    {
        if (!$_POST['id']) {
            exit(json_encode(array('status' => 0, 'info' => '错误的参数')));
        }

        $result = D('ZyReview', 'classroom')->doDeleteReview(intval($_POST['id']));
        if ($result['status'] == 1) {
            exit(json_encode(array('status' => 1, 'info' => '删除成功')));
        } else {
            exit(json_encode(array('status' => 0, 'info' => '删除失败，请稍后再试')));
        }
    }

    /**
     * 删除问答回复
     *
     */
    public function delreviewhuifu()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $ids),
        );
        $res = D('ZyReview', 'classroom')->where($where)->delete();
        if ($res !== false) {
            $msg['data']   = "刪除成功！";
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data'] = "删除失败!";
            echo json_encode($msg);
        }
    }
    //****************************评论结束***********************//
    

    /**
     * 添加章节页面
     * @return void
     */
    public function addLesson()
    {
        $id     = intval($_GET['id']);

        // 获取该课时信息
        $cid  = M('zy_live_thirdparty')->where(['id' => $id])->getField('cid');

        $this->assign('id', $id);
        $this->assign('cid', $cid);
        $this->display();
    }

    /**
     * 添加章节操作
     * @return json 返回相关的JSON信息
     */
    public function doAddLesson()
    {
        $id                  = intval($_POST['id']);
        $cid                 = intval($_POST['cid']);

        $data = ['cid'=>$cid,'is_playback' => 1];
        $result  = D('live')->liveRoom->where(['id' => $id])->save($data);

        if ($result !== false) {
            $res['status'] = 1;
            $res['data'] = '发布回放成功';
        }else{
            $res['status'] = 0;
            $res['data'] = '发布回放失败';
        }
        exit(json_encode($res));
    }
}
