<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台首页
 * @package App\admin\Lib\Action
 * @author zivss <in_link@yeah.net>
 * @version Eduline1.0
 */
class IndexAction extends AdministratorAction
{

    public function _initialize()
    {
        parent::_initialize();
    }

    //首页
    public function index()
    {
        $this->setTitle("后台管理");

        $channel = C('admin_channel');
        $menu    = C('admin_menu');

        if ($sid = is_school($this->mid)) {
            $menu = $this->checkMenuAuth($menu,true);
            if( M('school')->where(['id'=>$sid])->getField('is_agent') ){
                $menu = ['school' => $menu['agent']];
            }else{
                $menu = ['school' => $menu['school']];
                // 机构管理员展示
                unset($menu['school']['我的机构']['独立域名']);
                // 试卷推送推送机构判断
                $exams_config = model('Xdata')->get("exams_AdminPaper:config")['push_school'];
                if($exams_config == 1){
                    unset($menu['school']['考试管理']['分类管理'],$menu['school']['考试管理']['考点管理'],$menu['school']['考试管理']['试题管理']);
                }
            }
            $channel = ['school' => $channel['school']];
        } else if (isset($menu['school']) && (is_admin($this->mid) || CheckPermission('top_school' )) ) {
            // 顶级菜单
            foreach ($channel as $k => $v) {
                if (!CheckPermission('top_' . $k)) {
                    unset($channel[$k]);
                    unset($menu[$k]);
                }
            }
            $menu = $this->checkMenuAuth($menu);
            unset($menu['agent']);
            // 系统管理员不需要管理机构其他菜单
            $school_menu = $menu['school']['我的机构'];
            // $mount_menu = $menu['school']['挂载管理'];
            unset($menu['school'], $school_menu['首页配置']);
            $menu['school']['机构'] = $school_menu;
            // $menu['school']['机构挂载']= $mount_menu;
        } else {
            foreach ($channel as $k => $v) {
                if (!CheckPermission('top_' . $k)) {
                    unset($channel[$k]);
                    unset($menu[$k]);
                }
            }
            $menu = $this->checkMenuAuth($menu);
            if(!is_admin($this->mid)){
                unset($channel['apps']);
                unset($channel['extends']);
                unset($menu['task']);
                unset($menu['extends']);
                unset($menu['apps']);
            }
        }
        if(!OPEN_SCHOOL){
            unset($channel['school']);
            unset($menu['school'],$menu['agent'],$menu['system']['系统配置']['机构独立app开关']);
        }
        //后台主题色
        $theme_color = model('Xdata')->get('admin_Config:sysConfig');

        $this->assign('channel', $channel);
        $this->assign('menu', $menu);
        $this->assign('theme_color', $theme_color['theme_color']);
        $this->display();
    }

    //检查权限
    protected function checkMenuAuth($menu = [],$is_school = false)
    {
        foreach ($menu as $k => $v) {
            if (is_array($v)) {
                $menu[$k] = $this->checkMenuAuth($v,$is_school);
                if (empty($menu[$k])) {
                    unset($menu[$k]);
                }
            } else {
                $params = '';
                if (strpos($v, '?') !== false) {
                    list($v, $params) = explode('?', $v);
                }
                if (!$is_school && !CheckPermission($v)) {
                    unset($menu[$k]);
                    continue;
                }
                $menu[$k] = U($v) . '&' . $params;
            }
        }

        return $menu;
    }
}
