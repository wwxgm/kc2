<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;

/**
 * 讲师数据模型
 * @author   Martinsun<syh@sunyonghong.com>
 * @version Eduline4.0
 */
class ZyTeacherModel extends Model
{
    public $mid = 0;

    /**根据讲师id获取讲师信息
     * @param $id讲师id
     * @return null
     */
    public function getTeacherInfo($id)
    {
        if (intval($id) == 0) {
            return null;
        }

        $teacher_info = $this->where(array('id' => $id))->find();
        return $teacher_info;
    }

    /**
     * @name 根据条件获得获取讲师的某个字段
     */
    public function getTeacherStrByMap($map, $field)
    {
        $teacher_str = $this->where($map)->getField($field);
        return $teacher_str;
    }

    /**
     * @name 搜索
     */
    public function getListBySearch($map, $limit = 6, $order = '')
    {
        $map['is_del']          = 0;
        $map['verified_status'] = 1;
        $teacher = $this->where($map)->order($order)->findPage($limit);
        if ($teacher['data']) {
            foreach ($teacher['data'] as &$teacherInfo) {
                $teacherInfo['headimg'] = getCover($teacherInfo['head_id'], 150, 150);
                $teacherInfo['follow_state'] = model('Follow')->getFollowState($this->mid, $teacherInfo['uid']);
                $time = time();
                $where = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time AND teacher_id= " . $teacherInfo['id'];
                $teacherInfo['video_count'] = D('ZyVideo','course')->where($where)->count() ?: '0';
                $count_info['video_count'] = $teacherInfo['video_count'];
                $teacherInfo['ext_info'] = model('User')->formatForApi($count_info, $teacherInfo['uid'], $this->mid);

            }
            unset($teacherInfo);
        }
        return $teacher;
    }

    /**
     * @name 获取某机构下的所有讲师
     * @$school_id  机构ID
     * @return  array  讲师ID集合
     */
    public function getSchoolAllTeacher($school_id)
    {
        $map = array('mhm_id' => $school_id, 'is_del' => 0,'verified_status'=>1);
        $tid = $this->where($map)->field('id')->findALL();
        foreach ($tid as $k => &$v) {
            $new_tid[] = implode(',', $v);
        }
        unset($v);
        return $new_tid;
    }

    /**
     * @name 获取精选讲师信息
     * @$field  所需字段
     * @$order  排序条件
     * @$limit  数据条数
     * @return  array  讲师信息集合
     */
    public function getBestTeacherInfo($field, $order = 'best_sort desc', $limit = 4 , $map = '')
    {
        $teamap = array('is_del' => 0, 'is_best' => 1,'verified_status'=>1);
        if($map){
            $map = $map + $teamap;
        }else{
            $map = $teamap;
        }

        $teacher_info = $this->where($map)->field($field)->order($order)->limit($limit)->select();

        foreach ($teacher_info as &$val){
            $val['info'] = t($val['info']);
            $teacher_title        = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $val['title_category'])->find();
            $val['teacher_title'] = $teacher_title['title'] ? : '普通讲师';
        }
        unset($val);
        return $teacher_info;
    }

    /**根据条件获取讲师信息
     * @param $map 查询条件
     * @return null
     */
    public function getTeacherInfoByMap($map, $field)
    {
        return $this->where($map)->field($field)->find();
    }
}
