<?php
namespace Widget\CategoryLevelWidget;

use Eduline\Widget;

/**
 * 分类选择 widget
 * @example W('VideoLevel',array('type'=>1,'template'=>'admin_level','default'=>'1,5,7'))
 * @author MissZhou
 * @version TS3.0
 */
class CategoryLevelWidget extends Widget
{
    /**
     * @param integer type 分类类型
     * @param string template 模板名称
     * @param integer default 【1,5,7】
     */
    protected $_table = '';

    public function render($data)
    {
        $var             = array();
        $var['template'] = 'default';//模板名称
        $var['default']  = '';//默认选择

        is_array($data) && $var = array_merge($var, $data);

        $template = $var['template'] . '.html';
        $this->_table = $data['table'];

        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . $template, $var);
        unset($var, $data);
        //输出数据
        return $content;
    }


    /**
     * 获取所有的顶级分类
     */
    public function getParentLevelAll()
    {
        //预先取第一级分类
        $map['pid'] = 0;
        $table      = t($_POST['table']);
        $table_arr  = [
            'doc_category',
            'exams_subject',
            'zy_teacher_category',
            'goods_category',
        ];
        // 新增机构2019.07.10 
        if( in_array($table, $table_arr) ){
            OPEN_SCHOOL && $map['mhm_id'] = isset($_POST['mhm_id'])?$_POST['mhm_id']:(is_school($this->mid)?:0);
            // 平台讲师和默认机构讲师分类同步
            if(OPEN_SCHOOL && isset($_POST['mhm_id']) && $table == 'zy_teacher_category'){
                $default = D('School', 'school')->getDefaultSchol('id');
                if($default == $_POST['mhm_id'] || $_POST['mhm_id'] == 0){
                    unset($map['mhm_id']);
                    $map['_string'] = 'mhm_id=0 OR mhm_id=' . $default;
                }
            }
        }
        $_parentLevelAll = M($table)->where($map)->order('`sort` DESC')->select();
        $parentLevelAll  = array();
        foreach ((array)$_parentLevelAll as &$v) {
            $v['title']                         = mStr($v['title'], 15);
            $parentLevelAll[$v[$table . '_id']] = $v;
        }
        unset($v);
        exit(json_encode($parentLevelAll ? $parentLevelAll : []));
    }

    /**
     * 获取所有的子集
     * @param integer type 分类类型 1:课程分类，2:点播分类
     * @param integer pid 父级ID
     */
    public function getChildrenAll($pid)
    {
        $pid    = intval($pid) ? intval($pid) : intval($_POST['pid']);
        $table  = t($_POST['table']);

        //预先取第一级分类
        $map['pid'] = array('eq', $pid);
        // 新增机构2019.07.10
        // $map['mhm_id'] = is_school($this->mid)?:0;

        $_parentLevelAll = M($table)->where($map)->order('`sort` DESC')->select();

        $parentLevelAll = array();
        foreach ((array)$_parentLevelAll as &$v) {
            $v['title']                         = mStr($v['title'], 15);
            $parentLevelAll[$v[$table . '_id']] = $v;
        }
        unset($v);
        exit(json_encode($parentLevelAll ? $parentLevelAll : null));
    }


}