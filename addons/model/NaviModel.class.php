<?php
namespace Model;

use Eduline\Model;

/**
 * 导航模型 - 数据对象模型
 * @author jason <renjianchao@zhishisoft.com>
 * @version TS3.0
 */
class NaviModel extends Model
{

    protected static $host;
    protected static $school_id;
    protected $tableName = 'navi';
    protected $fields    = array(0 => 'navi_id', 1 => 'navi_name', 2 => 'app_name', 3 => 'url', 4 => 'target', 5 => 'status', 6 => 'position', 7 => 'guest', 8 => 'is_app_navi', 9 => 'parent_id', 10 => 'order_sort');
    protected $is_agent = 0;

    protected function _initialize()
    {
        parent::_initialize();
        //处理泛域名
        if (isset($_SERVER['HTTP_X_HOST'])) {
            // 拼接地址
            $config = model('Xdata')->get("school_AdminDomaiName:domainConfig");
            if (!$config) {
                // 默认
                $config = ['openHttps' => 0, 'domainConfig' => 1];
            }
            self::$host      = ($config['openHttps'] ? 'https://' : 'http://') . $_SERVER['HTTP_X_HOST'];
            $domain          = substr($_SERVER['HTTP_X_HOST'], 0, stripos($_SERVER['HTTP_X_HOST'], '.'));
            self::$school_id = $this->open_school ? D('School', 'school')->where(array('doadmin' => t($domain), 'status' => 1, 'is_del' => 0))->getField('id') : $this->school_id;
            if($this->open_school && self::$school_id){
                $this->is_agent = D('School', 'school')->isAgent(self::$school_id);
            }

        } else {
            self::$host      = SITE_URL;
            self::$school_id = $_GET['school_id'];
        }
    }

    /**
     * 获取头部导航
     * @return array 头部导航
     */
    public function getTopNav()
    {
        // 如果是主站,加载缓存,如果不是,加载机构导航
        //$is_school = (strtolower(APP_NAME) == 'school' && strtolower(MODULE_NAME) != 'index') ? true : false;
        if (self::$host == SITE_URL) {
            // && !$is_school && !self::$school_id
            $topNav = model('Cache')->get('topNav');
            if (!$topNav) {
                $map['status']   = 1;
                $map['position'] = 0;
                $list            = $this->where($map)->order('order_sort desc')->findAll();
                foreach ($list as $v) {
                    $v['url'] = empty($v['url']) ? 'javascript:;' : str_replace('{website}', self::$host, $v['url']);
                    if ($v['parent_id'] == 0) {
                        $navlist[$v['navi_id']] = $v;
                    }
                }
                foreach ($list as $v) {
                    if ($v['parent_id'] > 0) {
                        $v['url']                            = empty($v['url']) ? 'javascript:;' : str_replace('{website}', self::$host, $v['url']);
                        $navlist[$v['parent_id']]['child'][] = $v;
                    }
                }
                $topNav                   = $navlist;
                empty($topNav) && $topNav = array();
                // 主站缓存
                model('Cache')->set('topNav', $topNav);
            }
        } else {
            $topNav   = [];
            $topNav[] = [
                'navi_name' => '首页',
                'navi_key'  => 'index',
                'url'       => (self::$host == SITE_URL) ? U('school/school/index', ['id' => self::$school_id]) : self::$host,
            ];
            $topNav[] = [
                'navi_name' => '点播',
                'navi_key'  => 'video',
                'url'       => U('school/school/course', ['id' => self::$school_id]),
            ];
            $topNav[] = [
                'navi_name' => '直播',
                'navi_key'  => 'live',
                'url'       => U('school/school/live', ['id' => self::$school_id]),
            ];
            $topNav[] = [
                'navi_name' => '班级',
                'navi_key'  => 'classes',
                'url'       => U('school/school/classes', ['id' => self::$school_id]),
            ];
            $topNav[] = [
                'navi_name' => '套餐',
                'navi_key'  => 'album',
                'url'       => U('school/school/album', ['id' => self::$school_id]),
            ];
            if($this->is_agent){
                $topNav[] = [
                    'navi_name' => '卡券',
                    'navi_key'  => 'coupon',
                    'url'       => U('classroom/CardReceipt/index', ['id' => self::$school_id, 'tab'=>'coupon']),
                ];
            }else{
                $topNav[] = [
                    'navi_name' => '线下课',
                    'navi_key'  => 'lineclass',
                    'url'       => U('school/school/courseline', ['id' => self::$school_id]),
                ];
                $topNav[] = [
                    'navi_name' => '更多',
                    'navi_key'  => 'more',
                    'child'     => [
                        [
                            'navi_name' => '讲师',
                            'navi_key'  => 'teacher',
                            'url'       => U('school/school/teacher', ['id' => self::$school_id]),
                        ],
                        [
                            'navi_name' => '文库',
                            'navi_key'  => 'library',
                            'url'       => U('school/school/library', ['id' => self::$school_id]),
                        ],
                        [
                            'navi_name' => '问答',
                            'navi_key'  => 'wenda',
                            'url'       => U('school/school/wenda', ['id' => self::$school_id]),
                        ],
                        [
                            'navi_name' => '考试',
                            'navi_key'  => 'exam',
                            // 'url'       => U('school/school/exams', ['id' => self::$school_id]),
                            'url'       => U('exams/Index/index', ['id' => self::$school_id]),
                        ],
                        [
                            'navi_name' => '资讯',
                            'navi_key'  => 'topic',
                            // 'url'       => U('school/school/topic', ['id' => self::$school_id]),
                            'url'       => U('news/Topic/index', ['id' => self::$school_id]),
                        ],
                        [
                            'navi_name' => '商城',
                            'navi_key'  => 'mall',
                            // 'url'       => U('school/school/goods', ['id' => self::$school_id]),
                            'url'       => U('mall/Goods/index', ['id' => self::$school_id]),
                        ],
                        [
                            'navi_name' => '卡券',
                            'navi_key'  => 'coupon',
                            // 'url'       => U('school/school/coupon', ['id' => self::$school_id]),
                            'url'       => U('classroom/CardReceipt/index', ['id' => self::$school_id, 'tab'=>'coupon']),
                        ],
                    ],
                ];
            }
                
        }

        return $topNav;
    }

    /**
     * 游客导航
     * @return multitype:
     */
    public function getGuestNav()
    {
        $guestNav = model('Cache')->get('guestNav');
        $cache    = (self::$host != SITE_URL) || ((self::$host == SITE_URL) && !$guestNav);
        // 如果是主站,加载缓存,如果不是,不论是否有缓存,都重新加载数据
        if ($cache) {
            $map['status']   = 1;
            $map['position'] = 2;
            $list            = $this->where($map)->order('order_sort desc')->findAll();
            foreach ($list as $v) {
                $v['url'] = empty($v['url']) ? 'javascript:;' : str_replace('{website}', self::$host, $v['url']);
                if ($v['parent_id'] == 0) {
                    $navlist[$v['navi_id']] = $v;
                }
            }
            foreach ($list as $v) {
                if ($v['parent_id'] > 0) {
                    $navlist[$v['parent_id']]['child'][] = $v;
                }
            }
            $guestNav                     = $navlist;
            empty($guestNav) && $guestNav = array();
            model('Cache')->set('guestNav', $guestNav);
        }

        return $guestNav;
    }

    /**
     * 获取底部导航
     * @return array 底部导航
     */
    public function getBottomNav()
    {
        $bottomNav = model('Cache')->get('bottomNav');
        $cache     = (self::$host != SITE_URL) || ((self::$host == SITE_URL) && !$bottomNav);
        // 如果是主站,加载缓存,如果不是,不论是否有缓存,都重新加载数据
        if ($cache) {
            $map['status']   = 1;
            $map['position'] = 1;
            $list            = $this->where($map)->order('order_sort desc')->findAll();
            foreach ($list as $v) {
                //$v['url'] = empty($v['url']) ? 'javascript:;' : str_replace('{website}', self::$host, $v['url']);
                $v['url'] = $v['url'] ?: 'javascript:;';
                if ($v['parent_id'] == 0) {
                    $navlist[$v['navi_id']] = $v;
                }
            }
            foreach ($list as $v) {
                if ($v['parent_id'] > 0) {
                    $navlist[$v['parent_id']]['child'][] = $v;
                }
            }
            $bottomNav                      = $navlist;
            empty($bottomNav) && $bottomNav = array();
            model('Cache')->set('bottomNav', $bottomNav);
        }

        return $bottomNav;
    }

    public function getBottomChildNav($bottomNav)
    {
        foreach ($bottomNav as $v) {
            if (isset($v['child']) && !empty($bottomNav)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 清除导航缓存
     * @return void
     */
    public function cleanCache()
    {
        model('Cache')->rm('topNav');
        model('Cache')->rm('guestNav');
        model('Cache')->rm('bottomNav');
    }
}
