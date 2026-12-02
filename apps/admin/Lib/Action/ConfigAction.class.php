<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use EasyWeChat\Foundation\Application;

/**
 * 后台，系统配置控制器
 * @author jason <yangjs17@yeah.net>
 * @version TS3.0
 */
class ConfigAction extends AdministratorAction
{

    protected $regex = '/^[0-9\:]+$/';
    /**
     * 初始化，页面标题，用于双语
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->pageTitle['site']     = '站点配置';
        $this->pageTitle['register'] = '注册配置';
        // $this->pageTitle['invite']   = '邀请配置';
        $this->pageTitle['email'] = '邮件配置';
        $this->pageTitle['audit'] = '过滤配置';
        $this->pageTitle['nav']   = '导航配置';
        //$this->pageTitle ['footNav']    = '导航配置';
        //$this->pageTitle ['guestNav']   = '游客导航';
        $this->pageTitle['navAdd']  = ($_GET['id'] && !$_GET['type']) ? '编辑导航' : '增加导航';
        $this->pageTitle['diylist'] = '自定义组件列表';
        //$this->pageTitle ['notify']     = '消息配置';
        $this->pageTitle['invite']      = '邀请配置';
        $this->pageTitle['inviteEmail'] = '邮件邀请';
        $this->pageTitle['inviteLink']  = '链接邀请';
        //$this->pageTitle['unionpay']    = '银联配置';
        $this->pageTitle['alipay']             = '支付宝支付配置';
        $this->pageTitle['wxpay']              = '微信支付配置';
        $this->pageTitle['payConfig']          = '通用支付配置';
        $this->pageTitle['sms']                = '短信配置';
        $this->pageTitle['weixin']             = '微信公众号配置';
        $this->pageTitle['setUcenter']         = 'Ucenter配置';
        $this->pageTitle['appConfig']          = 'APP配置';
        $this->pageTitle['divideIntoConfig']   = '平台分成比例配置';
        $this->pageTitle['rechargeIntoConfig'] = '余额&积分配置';
        $this->pageTitle['vipPatternConfig']   = '会员模式管理';
        $this->pageTitle['commentSwitch']      = '评论开关配置';
        $this->pageTitle['videoVerifySwitch']  = '课程审核开关配置';
        $this->pageTitle['appIndexConfig']     = '机构独立app开关';
        $this->pageTitle['refundConfig']       = '申请退款配置';
        $this->pageTitle['marketConfig']       = '营销数据开关';
        $this->pageTitle['sysConfig']          = '通用配置';
        parent::_initialize();
    }

    /**
     * 初始化微信配置tab
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-26
     * @return   [type]                         [description]
     */
    protected function _initWxConfigTabs()
    {
        $this->pageTab[] = array(
            'title'   => "公众号配置",
            'tabHash' => 'weixin',
            'url'     => U('admin/Config/weixin'),
        );
        $this->pageTab[] = array(
            'title'   => "公众号菜单管理",
            'tabHash' => 'wxmenu',
            'url'     => U('admin/Config/wxmenu'),
        );
        $this->pageTab[] = [
            'title'   => "公众号消息配置",
            'tabHash' => 'wxNotes',
            'url'     => U('admin/Config/wxNotes'),
        ];
        $this->pageTab[] = [
            'title'   => "微信自动登录",
            'tabHash' => 'wxLogin',
            'url'     => U('admin/Config/wxLogin'),
        ];
    }

    /**
     * 初始化站点基础配置tab
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-26
     * @return   [type]                         [description]
     */
    protected function _initSiteConfigTabs()
    {
        $this->pageTab[] = array(
            'title'   => "站点配置",
            'tabHash' => 'site',
            'url'     => U('admin/Config/site'),
        );
        $this->pageTab[] = array(
            'title'   => "首页配置",
            'tabHash' => 'setIndex',
            'url'     => U('admin/Config/setIndex'),
        );
        $this->pageTab[] = [
            'title'   => "头部导航",
            'tabHash' => 'nav',
            'url'     => U('admin/Config/nav'),
        ];
        $this->pageTab[] = [
            'title'   => "底部导航",
            'tabHash' => 'footNav',
            'url'     => U('admin/Config/footNav'),
        ];
        $this->pageTab[] = [
            'title'   => "APP关于我们",
            'tabHash' => 'about',
            'url'     => U('admin/Config/about'),
        ];
    }

    /**
     * 系统配置 - 站点配置
     */
    public function site()
    {
        $this->_initSiteConfigTabs();
        $this->pageKeyList = array(
            'site_closed',
            'site_name',
            'site_keyword',
            'site_slogan',
            'site_header_keywords',
            'site_header_description',
            'site_company',
            'site_footer',
            'site_logo_head',
            'site_logo_head_w3g',
            'site_ico',
            'site_qq',
            'site_phone',
            'site_phone_two',
            'site_qrcode',
            'app_qrcode',
            'wb_qrcode',
            'wx_qrcode',
            'site_closed_reason',
            'sys_domain',
            'sys_nickname',
            'sys_tel',
            'sys_email',
            'home_page',
            'site_theme_name',
            'sys_version',
            'site_online_count',
            // 'site_rewrite_on',
            'site_analytics_code',
        );
        // 其他额外需要的数据,如checkbox 数组,select选项组的key->value赋值
        //  $this->opt['site_rewrite_on']
        $this->opt['site_closed'] = $this->opt['site_online_count'] = array(
            '1' => "开启",
            '0' => "关闭",
        );
        $apps                      = model('App')->where('status=1')->findAll();
        $this->opt['home_page'][0] = "我的首页";
        foreach ($apps as $k => $v) {
            $this->opt['home_page'][$v['app_id']] = $v['app_alias'];
        }

        // require_once ADDON_PATH . '/library/io/Dir.class.php';
        //        $dirs = new Dir(ADDON_PATH . '/theme');
        //        $dirs = $dirs->toArray();
        //        foreach ($dirs as $v) {
        //            $this->opt['site_theme_name'][$v['filename']] = $v['filename'];
        //        }

        $detailData = model('Xdata')->get($this->systemdata_list . ":" . $this->systemdata_key);

        if (isset($detailData['site_analytics_code']) && !empty($detailData['site_analytics_code'])) {
            $detailData['site_analytics_code'] = base64_decode($detailData['site_analytics_code']);
        }

        $theme_name = C('THEME_NAME');
        if (isset($detailData['site_theme_name']) && !empty($theme_name)) {
            $detailData['site_theme_name'] = $theme_name;
        }

        $logo                   = $GLOBALS['ts']['site']['logo'];
        $filesShow['site_logo'] = '<img src="' . $logo . '">';

        $this->assign('filesShow', $filesShow);
        $foote          = M('system_data')->where("list='admin_config' AND `key`='site'")->find();
        $foote['value'] = unserialize($foote['value']);
        $this->onload[] = 'admin.siteConfigDefault(' . $detailData['site_closed'] . ')';

        $this->displayConfig($detailData);
    }

    /**
     * 首页设置
     */
    public function setIndex()
    {
        $this->_initSiteConfigTabs();
        // 配置主题
        $themes = [
            'theme_x1' => [
                'items'    => [
                    'billboard'  => '快捷图标',
                    'live'       => '直播预告',
                    'bestCourse' => '精选课程',
                    'newCourse'  => '最新课程',
                    'counts'     => '数据统计',
                    'teacher'    => '讲师团队',
                    'school'     => '入驻机构',
                    // 'group'      => '推荐小组',
                    'hotTopic'   => '热门资讯',
                ],
                'title'    => '简雅主题',
                'old_name' => 'index_new',
            ],
            // 'theme_x2' => [
            //            ],
            'theme_x3' => [
                'items'    => [
                    'columnTree'  => '课程分类（请将此排在第一位）',
                    'live_sim'    => '最近直播',
                    'fineCourse'  => '精品课程',
                    // 'dynamic'     => '学院动态',
                    'teacher_sim' => '推荐讲师',
                ],
                'title'    => '清爽主题',
                'old_name' => 'index_simple',
            ],
            'theme_x4' => [
                'items'    => [
                    'today_live_one' => '今日直播',
                    'fineCourse_one' => '精品课程',
                    'banner_one'     => '广告轮播',
                    'teacher_one'    => '推荐名师',
                    'school_one'     => '入驻机构',
                    // 'group_one'      => '热门小组',
                    'topic_one'      => '热门资讯',
                ],
                'title'    => '经典主题',
                'old_name' => 'index_one',
            ],
            'theme_x5' => [
                'items'    => [
                    'hotCourse_two'  => '热门课程',
                    'fineCourse_two' => '精选推荐',
                    'counts_two'     => '数据统计',
                    'live_two'       => '最近直播',
                    'teacher_two'    => '讲师推荐',
                    // 'group_two'      => '推荐小组',
                    'topic_two'      => '热门资讯',
                ],
                'title'    => '轻主题',
                'old_name' => 'index_two',
            ],
            'theme_x6' => [
                'items'    => [
                    'bestCourse_three' => '精品课程',
                    'teacher_three'    => '推荐名师',
                    // 'group_three'      => '热门小组',
                    'topic_three'      => '最新资讯',
                ],
                'title'    => '企培主题',
                'old_name' => 'index_three',
            ],
            'theme_x7' => [
                'items'    => [
                    'billboard_new'  => '快捷图标',
                    'live_new'       => '直播预告',
                    'category'       => '推荐分类',
                    'bestCourse_new' => '精选课程',
                    'newCourse_new'  => '最新课程',
                    'counts_new'     => '数据统计',
                    'teacher_new'    => '讲师团队',
                    'ad_banner'      => '广告位',
                    'school_new'     => '入驻机构',
                    // 'group'      => '推荐小组',
                    'hotTopic_new'   => '热门资讯',
                ],
                'title'    => '亮丽主题',
                'old_name' => 'theme_x7',
            ],
            'theme_x8' => [
                'items'    => [
                    'ad_palce'         => '广告位',
                    'brand_school'     => '品牌学校',
                    'famous_course'    => '名师课堂',
                    'course_recommend' => '课程推荐',
                    'living_course'    => '直播课程',
                    'underLine_course' => '线下课程',
                    'news_trend'       => '资讯动态',
                ],
                'title'    => '职培主题1',
                'old_name' => 'theme_x8',
            ],
            'theme_x9' => [
                'items'    => [
                    'all' => '主题模板'
                ],
                'title'    => '职培主题2'
            ],
        ];
        if (!OPEN_SCHOOL) {
            unset($themes['theme_x1']['items']['school']);
            unset($themes['theme_x4']['items']['school_one']);
            unset($themes['theme_x8']['items']['brand_school']);
        }

        $this->assign('themes', $themes);
        $config = model('Xdata')->get('admin_Config:index_item') ?: [];
        // 获取配置的主题名称
        $tpl = $config ? $config['tpl'] : 'index_new';
        // 检验是否为旧主题名称
        foreach ($themes as $t => $v) {
            if (isset($v['old_name']) && $v['old_name'] == $tpl) {
                $tpl = $t;
                break;
            }
        }
        // 默认排序
        $defaultSort = [];
        $items       = array_column($themes, 'items');
        foreach ($items as $val) {
            $defaultSort = array_merge($defaultSort, $val);
        }
        $sort = $config ? $config['sort'] : [];
        $sort = array_merge(array_flip($sort), $defaultSort);

        $config['tpl']  = $tpl;
        $config['sort'] = array_keys($sort);
        $this->assign('config', $config);
        $this->display();
    }

    /**
     * 系统配置 - 顶部导航配置 - 导航列表
     */
    public function nav()
    {
        $this->_initSiteConfigTabs();
        $this->pageKeyList = array(
            'navi_id',
            'navi_name',
            'app_name',
            'url',
            'target',
            'status',
            'position',
            'guest',
            'is_app_navi',
            'parent_id',
            'order_sort',
            'DOACTION',
        );
        $this->pageButton[] = array(
            'title'   => "添加",
            'onclick' => "javascript:location.href='" . U('admin/Config/navAdd', 'addtype=1') . "'",
        );
        // 列表分页栏按钮
        $this->opt['target'] = array(
            '_blank'  => "新窗口",
            '_self'   => "当前窗口",
            '_parent' => "父窗口",
        );
        $this->opt['position'] = array(
            '0' => "头部导航",
            '1' => "底部导航",
            '2' => '游客导航',
        );
        $this->opt['status'] = array(
            '1' => "开启",
            '0' => "关闭",
        );
        $this->opt['is_app_navi'] = array(
            '0' => "否",
            '1' => "是",
        );
        // 数据的格式化与listKey保持一致
        $listData = model('Navi')->where('position=0')->order("order_sort desc")->findAll();

        $firstdata  = array();
        $seconddata = array();
        foreach ($listData as $lv) {
            if ($lv['parent_id'] == '0') {
                $firstdata[] = $lv;
            } else {
                $seconddata[$lv['parent_id']][] = $lv;
            }
        }
        $finaldata = array();
        foreach ($firstdata as $fv) {
            $finaldata[] = $fv;
            if ($seconddata[intval($fv['navi_id'])]) {
                foreach ($seconddata[$fv['navi_id']] as $sv) {
                    $finaldata[] = $sv;
                }
            }
        }

        foreach ($finaldata as &$v) {
            $v['target']                       = $this->opt['target'][$v['target']];
            $v['status']                       = $this->opt['status'][$v['status']];
            $v['position']                     = $this->opt['position'][$v['position']];
            $v['is_app_navi']                  = $this->opt['is_app_navi'][$v['is_app_navi']];
            $v['guest']                        = $v['guest']                        = '0' ? '否' : '是';
            $v['url']                          = str_replace('{website}', SITE_URL, $v['url']);
            $v['parent_id'] && $v['navi_name'] = '┗ ' . $v['navi_name'];
            // $v['parent_id'] = $v['parent_id'] = '' ? $v['parent_id'] = '无' : $v['guest'] = '有';
            if ($v['parent_id'] <= 0) {
                $v['DOACTION'] = '<a href="' . U('admin/Config/navAdd', array(
                    'id'      => $v['navi_id'],
                    'type'    => 'son',
                    'tabHash' => 'type',
                )) . '" >添加子导航</a>&nbsp;-&nbsp;<a href="' . U('admin/Config/navAdd', array(
                    'id' => $v['navi_id'],
                    // )) . '">编辑</a>&nbsp;-&nbsp;<a href="javascript:admin.delnav(\'' . $v['navi_id'] . '\')">删除</a>';
                )) . '">编辑</a>';
            } else {
                $v['DOACTION'] = '<a href="' . U('admin/Config/navAdd', array(
                    'id'      => $v['navi_id'],
                    'tabHash' => 'type',
                )) . '">编辑</a>';
            }
        }
        unset($v);
        $listData['data']  = $finaldata;
        $listData['count'] = count($finaldata);
        $this->allSelected = false;
        $this->displayList($listData);
    }

    /**
     * 系统配置 - 底部导航配置 - 导航列表
     */
    public function footNav()
    {
        $this->_initSiteConfigTabs();
        $this->pageKeyList = array(
            'navi_id',
            'navi_name',
            'url',
            'target',
            'status',
            'position',
            'order_sort',
            'DOACTION',
        );
        $this->pageButton[] = array(
            'title'   => '添加',
            'onclick' => "javascript:location.href='" . U('admin/Config/footAdd', 'addtype=2') . "'",
        );

        // 列表分页栏按钮
        $this->opt['target'] = array(
            '_blank'  => "新窗口",
            '_self'   => "当前窗口",
            '_parent' => "父窗口",
        );
        $this->opt['position'] = array(
            '0' => "头部导航",
            '1' => "底部导航",
            '2' => '游客导航',
        );
        $this->opt['status'] = array(
            '1' => "开启",
            '0' => "关闭",
        );
        $this->opt['is_app_navi'] = array(
            '0' => "否",
            '1' => "是",
        );

        // 数据的格式化与listKey保持一致
        $listData   = model('Navi')->where('position=1')->order("order_sort desc")->findPage(50);
        $firstdata  = array();
        $seconddata = array();
        foreach ($listData['data'] as $lv) {
            if ($lv['parent_id'] == '0') {
                $firstdata[] = $lv;
            } else {
                $seconddata[$lv['parent_id']][] = $lv;
            }
        }
        $finaldata = array();
        foreach ($firstdata as $fv) {
            $finaldata[] = $fv;
            if ($seconddata[intval($fv['navi_id'])]) {
                foreach ($seconddata[$fv['navi_id']] as $sv) {
                    $finaldata[] = $sv;
                }
            }
        }
        foreach ($finaldata as &$v) {
            $v['target']                       = $this->opt['target'][$v['target']];
            $v['status']                       = $this->opt['status'][$v['status']];
            $v['position']                     = $this->opt['position'][$v['position']];
            $v['is_app_navi']                  = $this->opt['is_app_navi'][$v['is_app_navi']];
            $v['guest']                        = $v['guest']                        = '0' ? "否" : "是";
            $v['parent_id'] && $v['navi_name'] = '┗ ' . $v['navi_name'];
            if (is_numeric($v['url'])) {
                $v['url'] = "{website}/single/" . intval($v['url']) . '.html';
                $v['url'] = str_replace('{website}', SITE_URL, $v['url']);
            } else {
                $v['url'] = str_replace('{website}', SITE_URL, $v['url']);
            }
            // $v['parent_id'] = $v['parent_id'] = '' ? $v['parent_id'] = '无' : $v['guest'] = '有';
            if ($v['parent_id'] <= 0) {
                $v['DOACTION'] = '<a href="' . U('admin/Config/footAdd', array(
                    'id'      => $v['navi_id'],
                    'type'    => 'son',
                    'addtype' => 2,
                )) . '" >添加子导航</a>&nbsp;-&nbsp;<a href="' . U('admin/Config/footAdd', array(
                    'id'      => $v['navi_id'],
                    'addtype' => 2,
                )) . '">编辑</a>';
            } else {
                $v['DOACTION'] = '<a href="' . U('admin/Config/footAdd', array(
                    'id'      => $v['navi_id'],
                    'addtype' => 2,
                )) . '">编辑</a>';
            }
        }
        unset($v);
        $listData['data']  = $finaldata;
        $this->allSelected = false;

        $this->pageTitle['footNav'] = '底部导航';
        //dump($listData ['data']);
        $this->displayList($listData);
    }

    /**
     * 导航配置的添加和修改
     */
    public function doNav()
    {
        $map['navi_name']   = t($_POST['navi_name']);
        $map['app_name']    = t($_POST['app_name']);
        $map['url']         = t($_POST['url']);
        $map['target']      = t($_POST['target']);
        $map['status']      = intval($_POST['status']);
        $map['position']    = t($_POST['position']);
        $map['guest']       = intval($_POST['guest']);
        $map['is_app_navi'] = intval($_POST['is_app_navi']);
        $map['order_sort']  = intval($_POST['order_sort']);
        $map['navi_name']   = t($_POST['navi_name']);
        $map['app_name']    = t($_POST['app_name']);
        $map['url']         = t($_POST['url']);

        if ($map['navi_name'] == '') {
            $this->error('导航名称不能为空');
        }
        if ($map['app_name'] == '') {
            $this->error('英文名称不能为空');
        }
        if ($map['url'] == '') {
            $this->error('链接地址不能为空');
        }
        if ($map['position'] == '') {
            $this->error('导航位置不能为空');
        }
        if ($map['order_sort'] == '') {
            $this->error('应用排序不能为空');
        }

        if ($_GET['type']) {
            $map['parent_id'] = intval($_GET['id']);
            $rel              = model('Navi')->add($map);
        } else {
            if (!$_GET['id']) {
                $map['parent_id'] = 0;
                $rel              = model('Navi')->add($map);
            } else {
                $status = model('Navi')->where('navi_id=' . intval($_GET['id']))->getField('status');
                $rel    = model('Navi')->where('navi_id=' . intval($_GET['id']))->save($map);
                if ($status != $map['status']) {
                    model('Navi')->where('parent_id=' . intval($_GET['id']))->save(['status' => $map['status']]);
                }
            }
            $rel = true;
        }
        if ($rel) {
            // 清除导航缓存
            model('Navi')->cleanCache();

            $jumpstr = 'nav';
            if ($map['position'] == 1) {
                $jumpstr = "footNav&tabHash=foot";
            } else if ($map['position'] == 2) {
                $jumpstr = 'guestNav&tabHash=guest';
            }
            $this->assign('jumpUrl', U('admin/Config/' . $jumpstr));
            $this->success('操作成功');
        } else {
            $this->error(model()->getError());
        }
    }

    /**
     * 增加头部导航
     */
    public function navAdd()
    {
        $this->_initSiteConfigTabs();
        $_REQUEST['tabHash'] = 'nav';
        $addtype             = $_GET['addtype'] ? intval($_GET['addtype']) : 1;
        // 顶部导航
        if ($addtype == 1) {
            $defaultdata['position'] = 0;
        } else if ($addtype == 2) {
            $defaultdata['position'] = 1;
        } else {
            $defaultdata['position'] = 2;
        }
        $this->pageKeyList = array(
            'navi_name',
            'app_name',
            'url',
            'target',
            'status',
            'position',
            'guest',
            'is_app_navi',
            'order_sort',
        );

        $this->opt['target'] = array(
            '_blank'  => "新窗口",
            '_self'   => "当前窗口",
            '_parent' => "父窗口",
        );
        $this->opt['position'] = array(
            '0' => "头部导航",
            '1' => "底部导航",
            '2' => '游客导航',
        );
        $this->opt['status'] = array(
            '1' => "开启",
            '0' => "关闭",
        );
        $this->opt['is_app_navi'] = array(
            '0' => "否",
            '1' => "是",
        );
        $this->opt['guest'] = array(
            '0' => '是',
            '1' => '否',
        );
        $opt                   = array(1 => '头部导航', 2 => '底部导航', 3 => '游客导航');
        $addtitle              = $opt[$addtype];
        $this->opt['position'] = isset($_GET['id']) ? array(
            $defaultdata['position'] => $addtitle,
        ) : array(
            '0' => '头部导航',
            '1' => '底部导航',
            '2' => '游客导航',
        );
        $this->notEmpty = array(
            'navi_name',
            'app_name',
            'url',
            'position',
            'order_sort',
        );
        $this->onsubmit = 'admin.checkNavInfo(this)';

        if (!$_GET['type']) {
            if (!empty($_GET['id'])) {
                $editnav           = model('Navi')->where('navi_id=' . intval($_GET['id']))->find();
                $this->savePostUrl = U('admin/Config/doNav&id=' . intval($_GET['id']));
                $this->displayConfig($editnav);
            } else {
                $this->savePostUrl = U('admin/Config/doNav');
                $this->displayConfig($defaultdata);
            }
        } else {
            $this->savePostUrl = U('admin/Config/doNav&id=' . intval($_GET['id']) . '&type=son');
            $this->displayConfig($defaultdata);
        }
    }

    /**
     * 增加底部导航
     */
    public function footAdd()
    {
        $this->_initSiteConfigTabs();
        $_REQUEST['tabHash'] = 'footNav';
        $addtype             = $_GET['addtype'] ? intval($_GET['addtype']) : 1;
        // 顶部导航
        if ($addtype == 1) {
            $defaultdata['position'] = 0;
        } else if ($addtype == 2) {
            $defaultdata['position'] = 1;
        } else {
            $defaultdata['position'] = 2;
        }
        $this->pageKeyList = array(
            'navi_name',
            'app_name',
            'url',
            'target',
            'status',
            'position',
            //'guest',
            //'is_app_navi',
            'order_sort',
        );

        if (M('single')->where(['is_del' => 0])->getField('id,title')) {
            $this->opt['url'] = array('javascript:;' => '无') + M('single')->where(['is_del' => 0])->getField('id,title');
        } else {
            $this->opt['url'] = array('javascript:;' => '无');
        }

        $this->opt['target'] = array(
            '_blank'  => '新窗口',
            '_self'   => '当前窗口',
            '_parent' => '父窗口',
        );
        $this->opt['position'] = array(
            '0' => '头部导航',
            '1' => '底部导航',
        );
        $this->opt['status'] = array(
            '0' => '关闭',
            '1' => '开启',
        );
        $this->opt['is_app_navi'] = array(
            '0' => "否",
            '1' => "是",
        );
        $this->opt['status'] = array(
            '0' => '关闭',
            '1' => '开启',
        );
        $this->opt['guest'] = array(
            '0' => "否",
            '1' => "是",
        );
        $this->opt['is_app_navi'] = array(
            '0' => "否",
            '1' => "是",
        );
        $this->opt['target'] = array(
            '_blank'  => '新窗口',
            '_self'   => '当前窗口',
            '_parent' => '父窗口',
        );
        $opt                   = array(1 => '头部导航', 2 => '底部导航');
        $addtitle              = $opt[$addtype];
        $this->opt['position'] = isset($_GET['id']) ? array(
            $defaultdata['position'] => $addtitle,
        ) : array(
            '0' => '头部导航',
            '1' => '底部导航',
        );
        $this->notEmpty = array(
            'navi_name',
            'app_name',
            'url',
            'position',
            'order_sort',
        );
        $this->onsubmit = 'admin.checkNavInfo(this)';

        if (!$_GET['type']) {
            if (!empty($_GET['id'])) {
                $editnav           = model('Navi')->where('navi_id=' . intval($_GET['id']))->find();
                $this->savePostUrl = U('admin/Config/doNav&id=' . intval($_GET['id']));
                $this->displayConfig($editnav);
            } else {
                $this->savePostUrl = U('admin/Config/doNav');
                $this->displayConfig($defaultdata);
            }
        } else {
            $this->savePostUrl = U('admin/Config/doNav&id=' . intval($_GET['id']) . '&type=son');
            $this->displayConfig($defaultdata);
        }
    }

    /**
     * 删除导航操作
     */
    public function delNav()
    {
        $rel = model('Navi')->where('navi_id=' . intval($_POST['id']) . ' OR parent_id=' . intval($_POST['id']))->delete();
        if ($rel) {
            //记录日志
            $name  = getUsername($this->mid);
            $title = '导航';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => intval($_POST['id'])), true);
            // 清除导航缓存
            model('Navi')->cleanCache();
            $return = array(
                'status' => 1,
                'data'   => '删除成功',
            );
        } else {
            $error  = model('Navi')->getError();
            $return = array(
                'status' => 0,
                'data'   => $error,
            );
        }
        exit(json_encode($return));
    }

    /**
     * app关于我们页面设置
     *
     * @author Medz Seven <lovevipdsw@vip.qq.com>
     **/
    public function about()
    {
        $this->_initSiteConfigTabs();
        $this->pageKeyList        = array('about');
        $this->pageTitle['about'] = 'app关于我们';
        $this->displayConfig();
    }

    /**
     * 系统配置 - 注册配置
     */
    public function register()
    {
        $this->pageKeyList = array(
            'account_type',
            'default_user_group',
            'default_user_score',
            //'welcome_email'
        );
        // 注册方式
        $this->opt['account_type'] = array(
            'phone' => '仅手机注册',
            'email' => '仅邮箱注册',
            'all'   => '手机和邮箱注册',
        );

        // 用户组信息
        $user_group = model('UserGroup')->getHashUsergroup();
        unset($user_group[3]);
        unset($user_group[4]);
        $this->opt['default_user_group'] = $user_group;

        $detailData     = model('Xdata')->get($this->systemdata_list . ":" . $this->systemdata_key);
        $this->onsubmit = 'admin.checkRegisterConfig(this)';
        $this->displayConfig();
    }

    /**
     * 系统配置 - 卖家支付宝配置
     */
    public function alipay()
    {
        $this->pageKeyList = array(
            // 'alipay_partner',       //合作身份者id，以2088开头的16位纯数字
            //            'seller_email',         //卖家支付宝帐号
            'app_id', //支付宝应用app_id
            //            'alipay_key',           //安全检验码，以数字和字母组成的32位字符
            'private_key', //私钥
            'public_key', //公钥
        );
        $this->notEmpty = ['app_id', 'private_key', 'public_key'];
        $this->displayConfig();
    }

    /**
     * 系统配置 - 微信支付宝配置
     */
    public function wxpay()
    {
        /*公众平台用于网页支付，开放平台用于app支付*/
        $this->pageKeyList = array(
            'mp_appid', //公众平台 绑定支付的APPID（必须配置，开户邮件中可查看）
            'mp_api_secret', //公众平台 微信公众号secret
            'mp_mchid', //公众平台 商户号
            'mp_api_key', //公众平台 微信商户API秘钥
            'mp_apiclient_cert', //开放平台 私钥
            'mp_apiclient_key', //开放平台 公钥
            'mp_api_resource', //公众平台 支付授权目录

            'APPID', //开放平台 绑定支付的APPID（必须配置，开户邮件中可查看）
            'MCHID', //开放平台 商户号（必须配置，开户邮件中可查看）
            'KEY', //开放平台 商户支付密钥，参考开户邮件设置（必须配置，登录商户平台自行设置）
            'apiclient_cert', //开放平台 私钥
            'apiclient_key', //开放平台 公钥
        );
        $this->notEmpty = ['mp_appid', 'mp_mchid', 'mp_api_key', 'mp_api_secret', 'mp_apiclient_cert', 'mp_apiclient_key',
            'mp_api_resource'];

        $pageKeyData                      = model('Xdata')->get('admin_Config:wxpay');
        $pageKeyData['apiclient_cert']    = array_filter(explode('|', $pageKeyData['apiclient_cert_ids']))[1];
        $pageKeyData['apiclient_key']     = array_filter(explode('|', $pageKeyData['apiclient_key_ids']))[1];
        $pageKeyData['mp_apiclient_cert'] = array_filter(explode('|', $pageKeyData['mp_apiclient_cert_ids']))[1];
        $pageKeyData['mp_apiclient_key']  = array_filter(explode('|', $pageKeyData['mp_apiclient_key_ids']))[1];

        $pageKeyData['mp_api_resource'] = "http://{$_SERVER['HTTP_HOST']}/my/ <br/>http://{$_SERVER['HTTP_HOST']}/pay/";

        $this->displayConfig($pageKeyData);
    }

    /**
     *通用支付配置
     */
    public function payConfig()
    {
        $this->pageKeyList = array(
            'tpay_switch',
            'swn_switch',
            'pay',
        );
        $this->opt['tpay_switch'] = ['0' => '关闭', '1' => '开启'];
        $this->opt['swn_switch']  = ['0' => '关闭', '1' => '开启'];
        $this->opt['pay']         = [
            'alipay'   => '支付宝支付',
            'wxpay'    => '微信支付',
            'lcnpay'   => '余额支付',
            'cardpay'  => '充值卡支付',
            'credpay'  => '积分支付',
            'applepay' => '苹果支付',
        ]; //,'unionpay'=>'银联支付'
        $this->notEmpty = ['pay'];

        $this->displayConfig();
    }

    /**
     *通用系统配置
     */
    public function sysConfig()
    {
        if ($_POST) {
            $attach_id        = $_POST['default_header'];
            $empty_url        = THEME_PATH . '/_static/images/noavatar/';
            $return['big']    = rename(UPLOAD_PATH . '/' . cut_auto($attach_id, 200, 200), $empty_url . "big.jpg");
            $return['middle'] = rename(UPLOAD_PATH . '/' . cut_auto($attach_id, 100, 100), $empty_url . "middle.jpg");
            $return['small']  = rename(UPLOAD_PATH . '/' . cut_auto($attach_id, 50, 50), $empty_url . "small.jpg");
            $return['tiny']   = rename(UPLOAD_PATH . '/' . cut_auto($attach_id, 30, 30), $empty_url . "tiny.jpg");
            $this->saveConfigData();
        } else {
            $this->savePostUrl = U('admin/Config/sysConfig');
            $this->pageKeyList = array(
                'theme_color',
                'only_login_switch',
                'only_login_wa_switch',
                'only_login_timeout',
                'free_course_opt',
                'phone',
                //'email',
                //'uname',
                'search',
                'default_header',
                'default_video_cover',
                'binding_phone',
            );
            $this->opt['only_login_switch']    = ['1' => '开', '0' => '关'];
            $this->opt['only_login_wa_switch'] = ['1' => '允许', '0' => '不允许'];
            $this->opt['free_course_opt']      = ['1' => '是', '0' => '否'];
            $this->opt['theme_color']          = ['black' => '亮丽', 'blue' => '天蓝'];
            $this->opt['binding_phone']        = ['1' => '是', '0' => '否'];
            if (OPEN_SCHOOL) {
                $this->opt['search'] = ['course' => '课程','question' => '试题', 'school' => '机构', 'teacher' => '讲师', 'exams' => '考试', 'goods' => '商品', 'wenda' => '问答', 'news' => '资讯'];
            } else {
                $this->opt['search'] = ['course' => '课程','question' => '试题', 'teacher' => '讲师', 'exams' => '考试', 'goods' => '商品', 'wenda' => '问答', 'news' => '资讯'];
            }

        }
        $this->savePostUrl = U('admin/Config/sysConfig');
        $this->displayConfig();
    }

    /**
     * 游客配置
     */
    public function guest()
    {
        if ($_POST) {
            unset($_POST['systemdata_list']);
            unset($_POST['systemdata_key']);
            unset($_POST['pageTitle']);
            $data = array();
            foreach ($_POST as $k => $v) {
                $data[$k] = (bool) $v;
            }
            model('Xdata')->put('guestConfig', $data);
            $this->success('保存成功');
        } else {
            $access = array_keys(model('App')->getAccess());
            foreach ($access as &$v) {
                $value         = $v;
                $this->opt[$v] = array('1' => '是', '0' => '否');
            }
            unset($v);
            $this->pageKeyList = $access;
        }
        $this->savePostUrl = U('admin/Config/guest');
        $data              = model('Xdata')->get('guestConfig');
        if (!$data) {
            foreach ($access as $c) {
                $data[$c] = '1';
            }
        } else {
            foreach ($data as $k => &$v) {
                $k        = str_replace('/', '_', $k);
                $k        = str_replace('*', '', $k);
                $data[$k] = $v;
            }
            unset($v);
        }
        $this->displayConfig($data);
    }

    /**
     * 公告配置
     */
    public function announcement($type = 1)
    {

        // 列表key值 DOACTION表示操作
        // $this->pageKeyList = array('id','title','uid','sort','DOACTION');
        $this->pageKeyList = array(
            'id',
            'title',
            'uid',
            'DOACTION',
        );
        $title = $type == 1 ? "公告" : "页脚文章";
        // 列表分页栏 按钮
        $this->pageButton[] = array(
            'title'   => "添加" . $title,
            'onclick' => "location.href = '" . U('admin/Config/addArticle', array(
                'type' => $type,
            )) . "'",
        );
        $this->pageButton[] = array(
            'title'   => "删除" . $title,
            'onclick' => "admin.delArticle('',{$type})",
        );

        /* 数据的格式化 与listKey保持一致 */
        $map['type'] = $type;
        $listData    = model('Xarticle')->where($map)->order('sort asc')->findPage(20);

        foreach ($listData['data'] as &$v) {
            $uinfo    = model('User')->getUserInfo($v['uid']);
            $v['uid'] = $uinfo['space_link'];
            // TODO 附件处理
            $v['DOACTION'] = '<a href="' . U('admin/Config/addArticle', array(
                'id'   => $v['id'],
                'type' => $type,
            )) . '">编辑</a>
             <a href="javascript:admin.delArticle(' . $v['id'] . ',' . $type . ')" >删除</a>';
        }
        unset($v);
        $this->displayList($listData);
    }

    // 添加公告
    public function addArticle()
    {
        $type  = (empty($_GET['type']) || $_GET['type'] == 1) ? 1 : 2;
        $title = $type == 1 ? "公告" : "页脚文章";

        if (!empty($_GET['id'])) {
            $this->assign('pageTitle', "编辑" . $title);
            $detail           = model('Xarticle')->where('id=' . intval($_GET['id']))->find();
            $detail['attach'] = str_replace('|', ',', $detail['attach']);
        } else {
            $this->assign('pageTitle', "添加" . $title);
            $detail = array();
        }
        $detail['type']    = $type;
        $this->pageKeyList = array(
            'id',
            'title',
            'content',
            'attach',
            'type',
        );
        $this->savePostUrl = U('admin/Config/doaddArticle');
        $this->notEmpty    = array(
            'title',
            'content',
        );
        $this->onsubmit = 'admin.checkAddArticle(this)';
        $this->displayConfig($detail);
    }

    // 处理公告
    public function doaddArticle()
    {
        $_POST['type'] = 1;

        if (model('Xarticle')->saveArticle($_POST)) {
            $data['title'] = t($_POST['title']);
            $data['k']     = $_POST['type'] == 1 ? '保存修改编辑公告' : '保存修改编辑文章';
            LogRecord('admin_content', 'addArticle', $data, true);
            $jumpUrl = $_POST['type'] == 1 ? U('admin/Config/announcement') : U('admin/Config/footer');
            $this->assign('jumpUrl', $jumpUrl);
            $this->success('操作成功');
        } else {
            $this->error(model('Xarticle')->getError());
        }
    }

    // 删除公告
    public function delArticle()
    {
        $title  = $_POST['type'] == 1 ? "公告" : "页脚文章";
        $return = array(
            'status' => 1,
            'data'   => $title . "删除成功",
        );
        $id = $_POST['id'];
        if ($res = model('Xarticle')->delArticle($id)) {
            if ($_POST['type'] == 1) {
                LogRecord('admin_content', 'delArticle', array(
                    'ids' => $id,
                    'k'   => "删除" . $title,
                ), true);
            } else {
                LogRecord('admin_config', 'delFooter', array(
                    'ids' => $id,
                    'k'   => "删除" . $title,
                ), true);
            }
        } else {
            $error                  = model('Xarticle')->getError();
            empty($error) && $error = $title . "删除失败";
            $return                 = array(
                'status' => 0,
                'data'   => $error,
            );
        }
        echo json_encode($return);
        exit();
    }

    //smstab配置
    protected function _initSmsTab()
    {
        // Tab选项
        $this->pageTab[] = array(
            'title'   => "基本配置",
            'tabHash' => 'sms',
            'url'     => U('admin/Config/sms'),
        );
        $this->pageTab[] = array(
            'title'   => '云信',
            'tabHash' => 'yxsms',
            'url'     => U('admin/Config/yxsms'),
        );

        $this->pageTab[] = array(
            'title'   => '阿里云短信',
            'tabHash' => 'alisms',
            'url'     => U('admin/Config/alisms'),
        );
        $this->pageTab[] = array(
            'title'   => '华为云短信',
            'tabHash' => 'huaweisms',
            'url'     => U('admin/Config/huaweisms'),
        );
        $this->pageTab[] = array(
            'title'   => '至臻短信',
            'tabHash' => 'zzhlsms',
            'url'     => U('admin/Config/zzhlsms'),
        );
    }

    /**
     * 系统配置 - 短信接口配置
     */
    public function sms()
    {
        $this->_initSmsTab();
        $this->pageKeyList = array(
            'sms_option',
            'live_notice',
        );
        $this->opt['sms_option'] = array(
            '0' => "云信",
            '1' => "阿里",
            '2' => '华为云短信',
            '3' => '至臻',
        );
        $this->opt['live_notice'] = array(
            '0' => "关闭",
            '1' => "开启",
        );
        $this->displayConfig();
    }

    /**
     * 系统配置 - 云信短信接口配置
     */
    public function yxsms()
    {
        $this->_initSmsTab();
        $this->pageKeyList = array(
            'sms_uid', //账号
            'sms_pwd', //密码
            'sms_tpl', //短信验证码模板
            'sms_live_notify_tpl', //直播通知模板
            'sms_goods_notify_tpl', //商品发货通知
            // 短信模板命令规则: sms_节点_tpl 如节点goods_notify,则对应的模板配置项为sms_goods_notify_tpl
        );
        $this->pageTitle['yxsms'] = '云信短信';
        $this->displayConfig();
    }

    /**
     * 系统配置 - 阿里短信接口配置
     */
    public function alisms()
    {
        $this->_initSmsTab();
        $this->pageKeyList = array(
            'accessKeyId',
            'accessKeySecret',
            'SignName', //签名
            'TemplateCode', //模板id
            'NotifyTemplateCode', //直播提醒模板id
            'GoodsNotifyTemplateCode', // 商品发货通知
            // 短信模板命令规则: 节点TemplateCode 如节点goods_notify,则对应的模板配置项为GoodsNotifyTemplateCode
        );
        $this->pageTitle['alisms'] = '阿里短信';
        $this->displayConfig();
    }

    /**
     * 华为云短信
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-02
     */
    public function huaweisms()
    {
        $this->_initSmsTab();
        $this->pageKeyList = array(
            'APP_Key',
            'APP_Secret',
            'Api_Url', // 接口地址
            'Sender', // 国内短信验证码通道号
            'Sender_Notify', // 国内短信通知类通道号
            'SignName', //签名名称
            'Template', //模板id
            'Notify_Template', //直播提醒模板id
            'GoodsNotify_Template', // 商品发货通知
            // 短信模板命令规则: 节点Template 如节点goods_notify,则对应的模板配置项为GoodsNotifyTemplateCode
        );
        $this->pageTitle['huaweisms'] = '华为云短信';
        $this->displayConfig();
    }

    /**
     * 系统配置 - 至臻互联短信接口配置
     */
    public function zzhlsms()
    {
        $this->_initSmsTab();
        $this->pageKeyList = array(
            'zzhl_uid', //账号
            'zzhl_pwd', //密码
            'zzhl_url', // 接口地址
            'Template', //模板
            'Notify_Template', //直播提醒模板
            'GoodsNotify_Template', // 商品发货通知
        );
        $this->displayConfig();
    }

    /**
     * 系统配置 - APP配置
     *
     * @return void
     */
    public function appConfig()
    {
        $this->pageKeyList = array(
            'download_url',
            'download_url_ios',
        );
        $this->displayConfig();
    }

    /**
     * 系统配置 - 邮件配置
     */
    public function email()
    {
        $this->pageKeyList = array(
            'email_sendtype',
            'email_host',
            'email_ssl',
            'email_port',
            'email_account',
            'email_password',
            'email_sender_name',
            'email_sender_email',
            'email_test',
        );

        $this->opt['email_sendtype'] = array(
            'smtp' => '远程smtp',
            'mail' => '本地mail',
            // 'sendmail' => 'sendmail',
        );
        $this->opt['email_ssl'] = array(
            '0' => "否",
            '1' => "是",
        );

        $this->displayConfig();
    }

    /**
     * 系统配置 - 微信配置（用于分享）
     */
    public function weixin()
    {
        $this->pageKeyList = array(
            'app_id', //微信id
            'secret', //微信密钥
            'token', //口令
            'aes_key', //aes_key
        );

        $this->_initWxConfigTabs();

        $this->displayConfig();
    }

    /**
     * 系统配置 - 附件配置
     */
    public function attach()
    {
        // Tab选项
        $this->pageTab[] = array(
            'title'   => "附件配置",
            'tabHash' => 'attach',
            'url'     => U('admin/Config/attach'),
        );
        $this->pageTab[] = array(
            'title'   => '图片配置',
            'tabHash' => 'attachimage',
            'url'     => U('admin/Config/attachimage'),
        );
        $this->pageKeyList = array(
            'attach_path_rule',
            'attach_max_size',
            'attach_allow_extension',
            'real_delete',
        );
        $this->opt['real_delete']  = [0 => '否', 1 => '是'];
        $this->pageTitle['attach'] = '附件配置';
        $this->displayConfig();
    }

    public function attachimage()
    {
        $this->pageTitle['attachimage'] = '图片配置';
        // Tab选项
        $this->pageTab[] = array(
            'title'   => "附件配置",
            'tabHash' => 'attach',
            'url'     => U('admin/Config/attach'),
        );
        $this->pageTab[] = array(
            'title'   => '图片配置',
            'tabHash' => 'attachimage',
            'url'     => U('admin/Config/attachimage'),
        );

        $this->opt['auto_thumb'] = array('0' => '使用原图', '1' => '自动缩图');

        $this->pageKeyList              = array('attach_max_size', 'attach_allow_extension', 'auto_thumb');
        $this->pageTitle['attachimage'] = '图片配置';

        $this->displayConfig();
    }

    /**
     * 系统配置 - 附件配置 - 又拍云图片
     */
    public function cloudimage()
    {
        $this->pageTitle['cloudimage'] = '附件配置';
        // Tab选项
        $this->pageTab[] = array(
            'title'   => '附件配置',
            'tabHash' => 'attach',
            'url'     => U('admin/Config/attach'),
        );
        $this->pageTab[] = array(
            'title'   => '图片配置',
            'tabHash' => 'attachimage',
            'url'     => U('admin/Config/attachimage'),
        );
        $this->pageTab[] = array(
            'title'   => '图片云配置',
            'tabHash' => 'cloudimage',
            'url'     => U('admin/Config/cloudimage'),
        );
        $this->pageTab[] = array(
            'title'   => '附件云配置',
            'tabHash' => 'cloudattach',
            'url'     => U('admin/Config/cloudattach'),
        );

        $this->opt['cloud_image_open'] = array(
            '1' => "开启",
            '0' => "关闭",
        );

        $this->pageKeyList = array(
            'cloud_image_open',
            'cloud_image_api_url',
            'cloud_image_bucket',
            'cloud_image_form_api_key',
            'cloud_image_prefix_urls',
            'cloud_image_admin',
            'cloud_image_password',
        );

        $this->displayConfig();
    }

    /**
     * 系统配置 - 附件配置 - 又拍云附件
     */
    public function cloudattach()
    {
        $this->pageTitle['cloudattach'] = '附件配置';
        // Tab选项
        $this->pageTab[] = array(
            'title'   => '附件配置',
            'tabHash' => 'attach',
            'url'     => U('admin/Config/attach'),
        );
        $this->pageTab[] = array(
            'title'   => '图片配置',
            'tabHash' => 'attachimage',
            'url'     => U('admin/Config/attachimage'),
        );
        $this->pageTab[] = array(
            'title'   => '图片云配置',
            'tabHash' => 'cloudimage',
            'url'     => U('admin/Config/cloudimage'),
        );
        $this->pageTab[] = array(
            'title'   => '附件云配置',
            'tabHash' => 'cloudattach',
            'url'     => U('admin/Config/cloudattach'),
        );

        $this->opt['cloud_attach_open'] = array(
            '1' => "开启",
            '0' => "关闭",
        );

        $this->pageKeyList = array(
            'cloud_attach_open',
            'cloud_attach_api_url',
            'cloud_attach_bucket',
            'cloud_attach_form_api_key',
            'cloud_attach_prefix_urls',
            'cloud_attach_admin',
            'cloud_attach_password',
        );
        $this->displayConfig();
    }

    /**
     * 系统配置 - 过滤配置
     */
    public function audit()
    {
        $this->pageKeyList = array(
            'open',
            'keywords',
            'replace',
        );
        $this->opt['open'] = array(
            '0' => "否",
            '1' => "是",
        );
        $this->savePostUrl  = U('admin/Config/doaudit');
        $detail             = model('Xdata')->get($this->systemdata_list . ":" . $this->systemdata_key);
        $detail['keywords'] = model('Xdata')->get('keywordConfig'); // 敏感词的Key
        $detail['replace']  = model('Xdata')->get('keyword_replaceConfig'); // 敏感词替换为
        $this->displayConfig($detail);
    }

    /**
     * 保存敏感词设置，敏感词单独存放
     *
     * @return [type] [description]
     */
    public function doaudit()
    {
        // 存储敏感词
        $data    = $_POST['keywords'];
        $replace = $_POST['replace'];
        if (model('Xdata')->put('keywordConfig', $data) && model('Xdata')->put('keyword_replaceConfig', $replace)) {
            unset($_POST['keywords']);
            unset($_POST['replace']);
            $this->saveConfigData();
        } else {
            $this->error('敏感词保存失败');
        }
    }

    /**
     * 系统配置 - 地区配置
     */
    public function area()
    {
        $this->pageTitle['area'] = '地区配置';
        $_GET['pid']             = intval($_GET['pid']);
        $treeData                = model('CategoryTree')->setTable('area')->getNetworkList();

        $this->displayTree($treeData, 'area', 3);
    }

    /**
     * 添加地区页面
     */
    public function addArea()
    {
        $this->assign('pid', intval($_GET['pid']));
        $this->display('editArea');
    }

    /**
     * 编辑地区页面
     */
    public function editArea()
    {
        $_GET['area_id'] = intval($_GET['area_id']);
        $area            = model('Area')->where('area_id=' . $_GET['area_id'])->find();
        $area['area_id'] = $_GET['area_id'];
        $this->assign('area', $area);
        $this->display();
    }

    /**
     * 添加地区操作
     */
    public function doAddArea()
    {
        $_POST['title'] = t($_POST['title']);
        $_POST['pid']   = intval($_POST['pid']);
        if (empty($_POST['title'])) {
            echo 0;

            return;
        }
        echo ($res = model('Area')->add($_POST)) ? $res : '0';
        model('Area')->remakeCityCache();
    }

    /**
     * 编辑地区操作
     */
    public function doEditArea()
    {
        $_POST['title']   = t($_POST['title']);
        $_POST['area_id'] = intval($_POST['area_id']);
        if (empty($_POST['title'])) {
            echo 0;

            return;
        }
        echo model('Area')->where('`area_id`=' . $_POST['area_id'])->setField('title', $_POST['title']) ? '1' : '0';
        model('Area')->remakeCityCache();
    }

    /**
     * 删除地区操作
     */
    public function doDeleteArea()
    {
        $_POST['ids'] = explode(',', t($_POST['ids']));
        if (empty($_POST['ids'])) {
            echo 0;

            return;
        }
        $map['area_id'] = array(
            'IN',
            $_POST['ids'],
        );
        echo model('Area')->where($map)->delete() ? '1' : '0';
        model('Area')->remakeCityCache();
    }

    public function diylist()
    {
        $this->pageKeyList = array(
            'id',
            'desc',
            'widget_list',
            'DOACTION',
        );

        // 添加语言配置内容按钮
        $this->pageButton[] = array(
            'title'   => '更新Widget',
            'onclick' => "admin.updateWidget()",
        );

        $this->allSelected = false;
        $data              = model('Widget')->getDiyList();

        foreach ($data as &$v) {
            $widget_list      = unserialize($v['widget_list']);
            $v['widget_list'] = '';
            foreach ($widget_list as $vv) {
                $v['widget_list'] .= $vv['appname'] . ':' . $vv['name'] . 'Widget<br/>';
            }
            $v['DOACTION'] = '<a href="javascript:admin.configWidget(' . $v['id'] . ')">设置</a>';
        }
        unset($v);
        $listData['data'] = $data;

        $this->displayList($listData);
    }

    /**
     * 系统配置 - 消息配置
     */
    public function notify()
    {
        $type = isset($_GET['type']) ? intval($_GET['type']) : 2;
        // echo $type;exit;
        //$this->pageTab [] = array (
        //    'title' => '用户消息配置',
        //    'tabHash' => 'notify_user',
        //    'url' => U ( 'admin/Config/notify', array (
        //        'type' => 1
        //    ) )
        //);
        $this->pageTab[] = array(
            'title'   => '列表',
            'tabHash' => 'notify_admin',
            'url'     => U('admin/Config/notify', array(
                'type' => 2,
            )),
        );
        $this->pageTab[] = array(
            'title'   => '添加',
            'tabHash' => 'addNotifytpl',
            'url'     => U('admin/Config/addNotifytpl'),
        );
        $d['nodeList'] = model('Notify')->getNodeList($type); //通过缓存读取列表，务必保留，以后会用到
        // $d['nodeList'] = D('notify_node')->where('type=' . $type)->findAll();
        $this->assign('type', $type);
        $this->assign($d);
        $this->display();
    }

    /**
     * 保存消息配置节点
     */
    public function saveNotifyNode()
    {
        model('Notify')->saveNodeList($_POST['sendType']);
        $this->assign('jumpUrl', U('admin/Config/notify', 'type=' . $_POST['type'] . '&tabHash=' . $_POST['tabhash']));
        $this->success();
    }

    /**
     * 消息模板页面
     */
    public function notifytpl()
    {
        $type = isset($_GET['type']) ? intval($_GET['type']) : 2;
        //$this->pageTab [] = array (
        //    'title' => '用户消息配置',
        //    'tabHash' => 'notify_user',
        //    'url' => U ( 'admin/Config/notify', array (
        //        'type' => 1
        //    ) )
        //);
        $this->pageTab[] = array(
            'title'   => '消息配置', //管理员
            'tabHash' => 'notify_admin',
            'url'     => U('admin/Config/notify', array(
                'type' => 2,
            )),
        );
        $this->pageTab[] = array(
            'title'   => '增加消息节点',
            'tabHash' => 'addNotifytpl',
            'url'     => U('admin/Config/addNotifytpl'),
        );
        $this->pageTab[] = array(
            'title'   => '消息模板配置',
            'tabHash' => 'notifytpl',
            'url'     => '#',
        );

        $nodeInfo = model('Notify')->getNode(t($_REQUEST['node']));
        if (!$nodeInfo) {
            $this->error('参数出错');
        }

        $this->assign('type', $type);
        $this->assign('nodeInfo', $nodeInfo);
        $this->display();
    }

    /**
     * 增加节点页面
     */
    public function addNotifytpl()
    {
        $this->pageTitle['addNotifytpl'] = '添加';
        $this->assign('pageTitle', $this->pageTitle);
        //$this->pageTab [] = array (
        //    'title' => '用户消息配置',
        //    'tabHash' => 'notify_user',
        //    'url' => U ( 'admin/Config/notify', array (
        //        'type' => 1
        //    ) )
        //);
        $this->pageTab[] = array(
            'title'   => '列表',
            'tabHash' => 'notify_admin',
            'url'     => U('admin/Config/notify', array(
                'type' => 2,
            )),
        );
        $this->pageTab[] = array(
            'title'   => '添加',
            'tabHash' => 'addNotifytpl',
            'url'     => '#',
        );

        $this->display();
    }

    public function doAddNotifyTpl()
    {
        $dao          = model('Notify');
        $data['node'] = t($_POST['node']);
        $isExist      = $dao->where($data)->getField('id');
        if ($isExist) {
            $this->error('节点已经存在！');
        }

        $data['nodeinfo']     = t($_POST['nodeinfo']);
        $data['appname']      = strtolower(t($_POST['appname']));
        $data['content_key']  = t($_POST['content_key']);
        $data['title_key']    = t($_POST['title_key']);
        $data['send_email']   = intval($_POST['send_email']);
        $data['send_message'] = intval($_POST['send_message']);
        $data['type']         = intval($_POST['type']);
        $res                  = $dao->add($data);
        if ($res) {

            //更新缓存
            $dao->cleanCache();

            $tabhash = $data['type'] == 2 ? 'notify_admin' : 'notify_user';
            $this->assign('jumpUrl', U('admin/Config/notify', 'type=' . $_POST['type'] . '&tabHash=' . $tabhash));
            $this->success();
        } else {
            $this->error('节点增加失败！');
        }
    }

    /**
     * 删除节点页面
     */
    public function delNotifyNode()
    {
        $map['node'] = t($_GET['node']);
        $res         = M('notify_node')->where($map)->delete();
        if ($res) {
            // 删除其它相关内容
            M('notify_email')->where($map)->delete();
            M('notify_message')->where($map)->delete();
            model('Notify')->cleanCache();
            $this->success();
        } else {
            $this->error('节点删除失败！');
        }
    }

    /**
     * 保存消息模板操作
     */
    public function saveNotifyTpl()
    {
        model('Notify')->saveTpl($_POST);
        $this->assign('jumpUrl', U('admin/Config/notify', 'type=' . $_POST['type'] . '&tabHash=' . $_POST['tabhash']));
        $this->success();
    }

    private function divideIntoConfigTab()
    {
        $this->pageTab = [
            array('title' => '点播分成比例配置', 'tabHash' => 'course', 'url' => U('admin/Config/divideIntoCourseConfig')),
            array('title' => '直播分成比例配置', 'tabHash' => 'live', 'url' => U('admin/Config/divideIntoLiveConfig')),
            array('title' => '班级分成比例配置', 'tabHash' => 'classes', 'url' => U('admin/Config/divideIntoClassesConfig')),
            array('title' => '套餐分成比例配置', 'tabHash' => 'album', 'url' => U('admin/Config/divideIntoAlbumConfig')),
            array('title' => '线下课分成比例配置', 'tabHash' => 'course_line', 'url' => U('admin/Config/divideIntoCourseLineConfig')),
        ];
    }

    /**
     * 点播分成比例配置
     */
    public function divideIntoCourseConfig()
    {
        $this->divideIntoConfig();
    }
    /**
     * 直播分成比例配置
     */
    public function divideIntoLiveConfig()
    {
        $this->divideIntoConfig();
    }
    /**
     * 班级分成比例配置
     */
    public function divideIntoClassesConfig()
    {
        $this->divideIntoConfig();
    }
    /**
     * 套餐分成比例配置
     */
    public function divideIntoAlbumConfig()
    {
        $this->divideIntoConfig();
    }
    /**
     * 线下课分成比例配置
     */
    public function divideIntoCourseLineConfig()
    {
        $this->divideIntoConfig();
    }

    /**
     * 分成比例配置
     */
    public function divideIntoConfig()
    {
        $this->divideIntoConfigTab();

        $type      = $_GET['tabHash'];
        $title_arr = [
            'course'      => '点播',
            'live'        => '直播',
            'classes'     => '班级',
            'album'       => '套餐',
            'course_line' => '线下课',
        ];

        $save_url                = 'admin/Config/saveDivideIntoConfig';
        $uc_type                 = $type == 'course_line' ? 'CourseLine' : ucfirst($type);
        $title                   = 'divideInto' . $uc_type . 'Config';
        $this->pageKeyList       = [$type];
        $this->notEmpty          = [$type];
        $this->savePostUrl       = U($save_url, ['type' => $type]);
        $this->pageTitle[$title] = $title_arr[$type] . '分成比列配置';
        $this->displayConfig();
    }

    /**
     * 处理分成比例配置
     */
    public function saveDivideIntoConfig()
    {
        $type     = $_GET['type'];
        $type_arr = [
            'course'      => 7,
            'live'        => 7,
            'classes'     => 7,
            'album'       => 5,
            'course_line' => 6,
        ];

        if ($post = $_POST[$type]) {
            $single = $type == 'album' ? 3 : 5;
            $num    = OPEN_SCHOOL ? $type_arr[$type] : $single;
            $this->commonDivisConf($post, $num);
        } else {
            $this->error("分成比例不能为空");
        }
        $this->saveConfigData();
    }

    /**
     * 检测比例配置
     *
     */
    public function commonDivisConf($divis, $num = 7)
    {
        if (!preg_match($this->regex, $divis)) {
            $this->error("分成比例格式错误");
        }

        $arr = explode(':', $divis);
        if (count($arr) != $num || array_sum($arr) != 100) {
            $this->error("分成比例不符合规范");
        }
    }

    /**
     * 余额&积分配置
     *
     */
    public function rechargeIntoConfig()
    {
        $this->pageKeyList = array(
            'sple_score',
            'withdraw_basenum', // 提现的倍数，实际提现为该数的一倍及以上才会通过
            'rechange_basenum', // 充值的倍数，实际充值为该数的一倍及以上才会通过，取值>=0.01
            'rechange_default', // 充值默认金额
            'rechange_iphone', // 苹果内购配置,商品id=>金额
        );
        $this->notEmpty = array('sple_score', 'withdraw_basenum', 'rechange_basenum', 'rechange_default');
        $this->displayConfig();
    }

    /**
     * 会员模式配置
     *
     */
    public function vipPatternConfig()
    {
        $this->pageKeyList = array(
            'vip_switch',
        );

        $this->opt['vip_switch'] = array('0' => '独立模式', '1' => '阶梯模式');

        $this->notEmpty = array('vip_switch');

        $this->displayConfig();
    }

    /**
     * 营销数据配置
     *
     */
    public function marketConfig()
    {
        $this->pageKeyList = array(
            'order_switch',
            'view_switch',
            'user_count_mark',
        );

        $this->opt['order_switch'] = array('0' => '关闭', '1' => '开启');
        $this->opt['view_switch']  = array('0' => '关闭', '1' => '开启');

        $this->displayConfig();
    }

    /**
     * 评论点评开关设置
     */
    public function commentSwitch()
    {
        $this->pageKeyList = array(
            'course_switch',
            'live_switch',
            'album_switch',
            'course_line_switch',
            //'group_topic_switch',
            'news_switch',
            'wenda_switch',
            'classes_switch',
        );

        $this->opt['course_switch']      = array('1' => '关闭评论', '0' => '开启评论');
        $this->opt['live_switch']        = array('1' => '关闭评论', '0' => '开启评论');
        $this->opt['album_switch']       = array('1' => '关闭评论', '0' => '开启评论');
        $this->opt['course_line_switch'] = array('1' => '关闭评论', '0' => '开启评论');
        $this->opt['group_topic_switch'] = array('1' => '关闭评论', '0' => '开启评论');
        $this->opt['news_switch']        = array('1' => '关闭评论', '0' => '开启评论');
        $this->opt['wenda_switch']       = array('1' => '关闭评论', '0' => '开启评论');
        $this->opt['classes_switch']     = array('1' => '关闭评论', '0' => '开启评论');

        $this->displayConfig();
    }

    /**
     * 课程审核开关配置
     */
    public function videoVerifySwitch()
    {
        if (OPEN_SCHOOL) {
            $this->pageKeyList = array(
                'teacher_school_switch',
                'teacher_platform_switch',
                'school_platform_switch',
            );
        }else{
            $this->pageKeyList = array(
                'teacher_platform_switch',
            );
        }

        $this->opt['teacher_school_switch']   = array('0' => '需要', '1' => '不需要');
        $this->opt['teacher_platform_switch'] = array('0' => '需要', '1' => '不需要');
        $this->opt['school_platform_switch']  = array('0' => '需要', '1' => '不需要');

        $this->displayConfig();
    }

    /**
     * 系统配置 - APP加载首页配置
     *
     * @return void
     */
    public function appIndexConfig()
    {
        $this->pageKeyList = array(
            'show_type',
        );
        $this->opt['show_type'] = array('0' => '关闭', '1' => '开启');
        $this->displayConfig();
    }

    /**
     * 申请退款配置
     */
    public function refundConfig()
    {
        if ($_POST) {
            if (t($_POST['refund_switch']) && $_POST['refund_numday'] == 0) {
                $this->error("开启退款时，退款有效期需为正整数");
            }
            $_POST['refund_numday'] = intval($_POST['refund_numday']);
            $this->saveConfigData();
        } else {
            $this->pageKeyList = array(
                'refund_switch',
                'refund_numday',
                //'refund_numsty',
            );
            $this->opt['refund_switch'] = [0 => '关闭', 1 => '开启'];

            $this->savePostUrl = U('admin/Config/refundConfig');

            $this->displayConfig();
        }
    }

    /**
     * 人脸识别--基础账号配置
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-25
     * @return   [type]                         [description]
     */
    public function baiduaiface()
    {
        $this->pageTab[]          = array('title' => '基础配置', 'tabHash' => 'baiduaiface', 'url' => U('admin/Config/baiduaiface'));
        $this->pageTab[]          = array('title' => '应用场景', 'tabHash' => 'facescene', 'url' => U('admin/Config/facescene'));
        $this->pageTitle['baiduaiface'] = '基础配置';
        $this->pageKeyList        = array(
            'is_open',
            'APPID',
            'API_KEY',
            'SECRET_KEY'
        );
        $this->opt['is_open'] = [0 => '关闭', 1 => '开启'];
        $this->displayConfig();
    }

    /**
     * 人脸识别--使用场景配置
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-25
     * @return   [type]                         [description]
     */
    public function facescene()
    {
        $this->pageTab[]               = array('title' => '基础配置', 'tabHash' => 'baiduaiface', 'url' => U('admin/Config/baiduaiface'));
        $this->pageTab[]               = array('title' => '应用场景', 'tabHash' => 'facescene', 'url' => U('admin/Config/facescene'));
        $this->pageTitle['facescene'] = '应用场景配置';
        $this->pageKeyList             = array(
            'scene', // 应用场景
            'login_force_verify', //登录时强制启用人脸验证
        );

        $this->opt['scene'] = [
            'exams' => '考试',
            'video' => '学习课程',
            'login' => '人脸登录',
        ];

        $this->opt['login_force_verify'] = [0 => '不启用', 1 => '启用'];

        $this->displayConfig();
    }

    /**
     * 跑马灯配置
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-25
     * @return   [type]                         [description]
     */
    public function marquee()
    {
        $this->pageTitle['marquee'] = '跑马灯配置';
        $this->pageKeyList          = array(
            'is_open',
            'times',
            'show',
            'content',
            'is_domain',
            'is_uname',
        );
        $this->opt['is_open']   = ['0' => '关闭', '1' => '开启'];
        $this->opt['is_domain'] = ['0' => '关闭', '1' => '开启'];
        $this->opt['is_uname']  = ['0' => '关闭', '1' => '开启'];
        $this->onload[]         = 'admin.marqueeContent()';
        $this->displayConfig();
    }

    /**
     * 物流信息配置
     * 2018-07-05
     *
     */
    public function kuaidiConfig()
    {
        $this->pageTitle['kuaidiConfig'] = '物流信息配置';
        $this->pageKeyList               = array(
            'customer',
            'key',
        );

        $this->displayConfig();
    }

    /**
     * 微信菜单管理
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-11
     * @return   [type]                         [description]
     */
    public function wxmenu()
    {
        // 查询公众号菜单
        $config  = model('Xdata')->get('admin_Config:weixin');
        $options = [
            'debug'  => false,
            'app_id' => $config['app_id'],
            'secret' => $config['secret'],
            'token'  => $config['token'],
        ];
        // 安全模式
        if ($config['aes_key']) {
            $options['aes_key'] = $config['aes_key'];
        }

        $app  = new Application($options);
        $menu = $app->menu;
        if ($_POST && $_POST['buttons']) {
            $buttons = [];
            foreach ($_POST['buttons'] as $top) {
                $item         = [];
                $item['name'] = $top['name'];
                // 有子菜单
                if ($top['sub_button']) {
                    $sub_items = [];
                    foreach ($top['sub_button'] as $sub) {
                        $sub_item = [];
                        if (!$sub['value']) {
                            continue;
                        }
                        $sub_item['name']         = $sub['name'];
                        $sub_item['type']         = $sub['type'];
                        $sub_item[$sub['action']] = $sub['value'];
                        array_push($sub_items, $sub_item);
                    }
                    $item['sub_button'] = $sub_items;
                } else {
                    if (!$top['value']) {
                        continue;
                    }
                    $item['type']         = $top['type'];
                    $item[$top['action']] = $top['value'];
                }
                array_push($buttons, $item);
            }
            try {
                $menu->add($buttons);
                parent::exitJson([], 1, '操作成功');
            } catch (\Exception $e) {
                parent::exitJson([], 0, '操作失败,请检查内容是否填写完整');
            }
            exit;
        }
        $this->_initWxConfigTabs();

        // // 查询所有菜单
        try {
            $data = $menu->all()->menu;
        } catch (\Exception $e) {
            $data = [];
            // $this->jumpUrl = U('admin/Config/weixin');
            // $this->error('请检查微信配置是否正确');exit;
        }
        $this->assign('list', $data);
        $this->display('wxmenu_list');
    }
    /**
     * 微信模板配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-26
     * @return   [type]                         [description]
     */
    public function wxNotes()
    {
        $this->_initWxConfigTabs();
        $this->pageKeyList = [
            'message_push', // 是否开启消息推送
            'bindaccount_template_id', // 账号绑定模板ID
        ];

        $this->opt['message_push']  = [0 => "关闭", 1 => '开启'];
        $this->pageTitle['wxNotes'] = '微信公众号消息配置';
        $this->displayConfig();
    }
    /**
     * 微信小程序配置
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-01-07
     * @return   [type]                         [description]
     */
    public function miniProgram()
    {
        $this->pageTitle['miniProgram'] = '小程序配置';
        $this->pageKeyList              = array(
            'app_id', //  小程序id
            'secret', //  小程序密钥
            'token', //  口令
            'aes_key', //  aes_key
            'mch_id', //  商户号
            'key', //  商户平台设置的密钥key
        );

        $this->displayConfig();
    }
    /**
     * 微信自动登录配置
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-06-17
     * @return   [type]                         [description]
     */
    public function wxLogin()
    {
        $this->pageKeyList = array(
            'is_open', //  开关
        );

        $this->opt['is_open'] = [0 => "关闭", 1 => '开启'];
        $this->_initWxConfigTabs();
        $this->pageTitle['wxLogin'] = '微信自动登录配置';

        $this->displayConfig();
    }
    /**
     * 系统配置 - 第三方客服配置
     */
    public function thirdService()
    {
        $this->pageTitle['thirdService'] = '客服咨询';
        $this->pageKeyList               = array(
            'is_open',
            'type',
            'url_qm',
            'url_jspx',
            'icon_img',
            'js_code',
        );
        $this->opt['is_open'] = ['0' => '关闭', '1' => '开启'];
        $this->opt['type']    = ['0' => '七陌客服', '1' => 'TQ客服'];
        $this->onload[]       = 'admin.showThirdService()';
        $this->displayConfig();
    }
    /**
     * 系统配置 - 第三方存储 直播开关
     */
    public function thirdOpen()
    {
        $this->pageTitle['thirdOpen'] = '第三方服务开关';
        $this->pageKeyList               = array(
            'is_open',
        );
        $this->opt['is_open'] = ['0' => '关闭', '1' => '开启'];
        $this->displayConfig();
    }
    /**
     * 系统配置 - 个人中心菜单配置
     */
    public function userCenterNav()
    {
        $this->pageTitle['userCenterNav'] = '个人中心菜单配置';
        $this->pageKeyList                = array(
            'PC',
            'H5',
        );
        $this->opt['PC'] = [
            'index'          => '首页',
            'course'         => '点播',
            'live'           => '直播',
            'courseLine'     => '线下课',
            'classes'        => '班级',
            'album'          => '套餐',
            'share'          => '分享',
            'exams'          => '考试',
            'wenda'          => '问答',
            'wenti'          => '提问',
            'review'         => '点评',
            'note'           => '笔记',
            'follow'         => '关注',
            'collect'        => '收藏',
            'learn'          => '学习记录',
            'goods'          => '兑换记录',
            'teacher_course' => '线下课管理',
            'teacherVideo'   => '我的授课',
        ];
        $this->opt['H5'] = [
            'index'        => '个人主页',
            'course'       => '我的点播',
            'live'         => '我的直播',
            'classes'      => '我的班级',
            'order'        => '我的订单',
            'wenda'        => '我的问答',
            'review'       => '我的点评',
            'exams'        => '我的考试',
            'note'         => '我的笔记',
            'share'        => '我的分享',
            'account'      => '我的余额',
            'spilt'        => '我的收入',
            'credit'       => '我的积分',
            'member'       => '我的推荐',
            'recharge'     => '会员充值',
            'teacherVideo' => '我的授课',
            'videoCoupon'  => '我的卡劵',
            'alipay'       => '我的支付宝',
            'card'         => '我的银行卡',
            'address'      => '收货地址',
            'changepsw'    => '修改密码',
            'goods'        => '兑换记录',
        ];
        // $this->onsubmit  = 'admin.checkUserCenterNav(this)';
        $this->displayConfig();
    }

    /**
     * 系统配置 - 统计配置
     */
    public function statis()
    {
        $this->pageTitle['statis'] = '统计配置';
        $this->pageKeyList         = array(
            'show_excel',
        );
        $this->opt['show_excel'] = ['0' => '关闭', '1' => '开启'];
        $this->displayConfig();
    }
    /**
     * 系统配置 - 课时二维码配置
     */
    public function courseQRCode()
    {
        $this->pageTitle['courseQRCode'] = '单课时扫描学习';
        $this->pageKeyList               = array(
            'is_open',
        );
        $this->opt['is_open'] = [
            '0' => '否',
            '1' => '是',
        ];
        $this->displayConfig();
    }

}
