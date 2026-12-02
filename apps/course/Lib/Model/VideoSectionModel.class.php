<?php
namespace App\course\Lib\Model;

use Eduline\Model;

/**
 * Pid型的树形结构的分类模型 - 数据对象模型
 * @author zivss <guolee226@gmail.com>
 * @version TS3.0
 */
class VideoSectionModel extends Model
{
    private $_app; // 分类对应的应用名称
    private $_talbe; // 分类对应的数据表名称
    private $_model; // 分类对应的模型操作对象
    private $_message; // 提示信息

    /**
     * 设置分类应用名称
     * @param string $app 分类应用名称
     * @return void
     */
    public function setApp($app)
    {
        $this->_app = strtolower($app);
        return $this;
    }

    /**
     * 获取分类应用名称
     * @return string 分类应用名称
     */
    public function getApp()
    {
        return $this->_app;
    }

    /**
     * 设置分类表名
     * @param string $table 分类数据表名
     * @return void
     */
    public function setTable($table)
    {
        $this->_talbe = strtolower($table);
        $this->_model = D($this->_talbe);
        return $this;
    }

    /**
     * 获取分类表名
     * @return string 分类表名
     */
    public function getTable()
    {
        return $this->_talbe;
    }

    /**
     * 设置提示信息
     * @return void
     */
    public function setMessage($msg)
    {
        $this->_message = $msg;
    }

    /**
     * 获取提示信息
     * @return string 提示信息
     */
    public function getMessage()
    {
        return $this->_message;
    }

    /**
     * 当指定pid时，查询该父分类的所有子分类；否则查询所有分类
     * @param integer $pid 父分类ID
     * @param string $field 显示的字段，默认为空
     * @return array 相应的分类列表
     */
    public function getCategoryList($pid = -1, $field = '')
    {
        $map                      = array();
        $pid != -1 && $map['pid'] = $pid;
        empty($field) && $field   = $this->_talbe . '_id, title, pid';
        $data                     = $this->_model->field($field)->where($map)->order('`sort` ASC')->findAll();

        return $data;
    }

    /**
     * 获取指定分类ID下的分类信息
     * @param integer $id 分类ID
     * @return array 指定分类ID下的分类信息
     */
    public function getCategoryById($id)
    {
        $result = array();
        if (!empty($id)) {
            $map[$this->_talbe . '_id'] = $id;
            $result                     = $this->_model->where($map)->find();
            $result['id']               = $result[$this->_talbe . '_id'];
            unset($result[$this->_talbe . '_id']);
        }

        return $result;
    }

    /**
     * 获取指定父分类的树形结构
     * @return integer $pid 父分类ID
     * @return array 指定父分类的树形结构
     */
    public function getNetworkList($pid = 0, $vid = '', $activity = -1, $is_order = 0, $mount_data, $type = 'zy_video')
    {
        // 子分类树形结构`
        if ($pid != 0) {
            return $this->_MakeTree($pid, $vid, 0, $activity, $is_order, $mount_data, $type);
        }
        // 全部分类树形结构
        $list = $this->_MakeTree($pid, $vid, 0, $activity, $is_order, $mount_data, $type);
        return $list;
    }

    /**
     * 递归形成树形结构
     * @param integer $pid 父分类ID
     * @param integer $level 等级
     * @return array 树形结构
     */
    private function _MakeTree($pid, $vid, $level = 0, $activity, $is_order, $mount_data, $type, $is_lock = 0)
    {
        $map['pid'] = $pid;
        $map['vid'] = $vid;
        if ($activity > -1) {
            $map['is_activity'] = $activity;
        }
        $result = $this->_model->where($map)->order('sort ASC')->findAll();
        if ($result) {
            foreach ($result as $key => $value) {
                $id                      = $value[$this->_talbe . '_id'];
                $list[$id]['id']         = $value[$this->_talbe . '_id'];
                $list[$id]['pid']        = $value['pid'];
                $list[$id]['vid']        = $value['vid'];
                $list[$id]['cid']        = $value['cid'];
                $list[$id]['qid']        = $value['qid'];
                $list[$id]['eid']        = $value['eid'];
                $list[$id]['wid']        = $value['wid'];
                $list[$id]['title']      = $value['title'];
                $list[$id]['popup_time'] = $value['popup_problem_time'];
                if ($is_order == 1) {
                    $list[$id]['sort']      = $value['sort'];
                    $list[$id]['pass_line'] = $value['pass_line'];
                }
                if ($value['pid'] >= 1 && $value['is_free'] != 1 && $value['course_hour_price'] != 0 && $type != 'zy_classes') {
                    // && $value['course_hour_price'] != 0 为零表示不单独购买
                    $is_buy              = D('ZyOrderCourse', 'course')->isBuyVideoHour($this->mid, $value['vid'], $id);
                    $list[$id]['is_buy'] = $is_buy ?: false;
                    if (!$is_buy) {
                        $list[$id]['pay_url'] = jiami("{$value['vid']}," . $type . ",00,{$id}," . $mount_data[0] . ',' . $mount_data[1]);
                    }
                } elseif ($type == 'zy_classes') {
                    $is_buy              = D('ZyOrderCourse', 'course')->isBuyClassesHour($this->mid, $value['vid'], $id);
                    $list[$id]['is_buy'] = $is_buy ?: false;
                    if (!$is_buy) {
                        $list[$id]['pay_url'] = jiami("{$value['vid']}," . $type . ",00,{$id}," . $mount_data[0] . ',' . $mount_data[1]);
                    }
                }

                $list[$id]['course_hour_price'] = $value['course_hour_price'];
                $list[$id]['content_type']      = $value['content_type'];
                $list[$id]['allow_buy']         = $value['allow_buy'];
                if ($value['eid']) {
                    $list[$id]['v_title']    = "考试：" . M('exams_paper')->where('exams_paper_id=' . $value['eid'])->getField('exams_paper_title');
                    $list[$id]['video_type'] = 6;
                } else if ($value['cid']) {
                    $video_data              = M('zy_video_data')->where('status=1 and is_del=0 and id=' . $value['cid'])->field('title,duration,type')->find();
                    $list[$id]['v_title']    = "课件库：" . $video_data['title'];
                    $list[$id]['duration']   = $video_data['duration'];
                    $list[$id]['video_type'] = $video_data['type'];
                }
                $list[$id]['level']       = $level;
                $list[$id]['is_free']     = (int) $value['is_free'];
                $list[$id]['is_activity'] = (int) $value['is_activity'];
                //附件信息
                $list[$id]['file_ids']    = (int) $value['file_ids'];
                //获取学习记录
                $list[$id]['learn_record'] = M('learn_record')->where('is_del=0 and uid=' . $this->mid . ' and sid=' . $value['zy_video_section_id'])->find();
                // if ($activity > -1) {
                //     $child = $this->_MakeTree($value[$this->_talbe . '_id'], $vid, $level + 1, $activity + 1, $is_order, $mount_data, $type);
                // } else {

                // }
                $list[$id]['is_lock'] = intval($is_lock);
                // 是否存在子级
                if ($is_order && $type == 'zy_classes' && !$is_lock && !$this->_model->where(['pid' => $id])->count() > 0) {
                    // 查询上一个课时
                    $last_section_id = $this->getPrevSectionId($value['vid'], $value);
                    $last_info       = $this->_model->where(['zy_video_section_id' => $last_section_id])->find();
                    $last_info['id'] = $last_section_id;
                    //  返回1表示加锁,返回0表示不加锁
                    if ($this->doSectionType($this->mid, $last_info)) {
                        $list[$id]['is_lock'] = 1;
                        $is_lock              = 1;
                    }
                    $list[$id]['lock'] = $is_lock ? 0 : 1;  // 解释：此处lock为1表示解锁（ps:请不要在意细节^_^）
                }

                $child                        = $this->_MakeTree($value[$this->_talbe . '_id'], $vid, $level + 1, $activity, $is_order, $mount_data, $type, $is_lock);
                $child && $list[$id]['child'] = $child;
            }
        }

        return $list;
    }

    /**
     * 清除分类数据PHP文件
     * @return void
     */
    public function remakeTreeCache()
    {
        S('category_cache_' . $this->_talbe, null);
    }

    /**
     * 移动分类操作
     * @param integer $id 移动分类ID
     * @param string $type 移动类型：上移(up)，下移(down)
     * @return boolean 是否移动成功
     */
    public function moveTreeCategory($id, $type)
    {
        // 判断数据的正确性
        if (!is_numeric($id) || !in_array($type, array('up', 'down'))) {
            return false;
        }
        // 移动数据
        $pid  = $this->_model->where($this->_talbe . '_id=' . $id)->getField('pid');
        $data = $this->_model->field($this->_talbe . '_id, sort')->where('pid=' . $pid)->order('sort ASC')->findAll();
        // 存储前后值
        $before = $in = $after = array();
        $keys   = getSubByKey($data, $this->_talbe . '_id');
        $key    = array_search($id, $keys);
        $in     = $data[$key];
        if ($key == 0) {
            $after = $data[$key + 1];
        } else if ($key == count($data)) {
            $before = $data[$key - 1];
        } else {
            $before = $data[$key - 1];
            $after  = $data[$key + 1];
        }
        // 判断类型
        $result = false;
        switch ($type) {
            case 'up':
                if (!empty($before)) {
                    $this->_model->where($this->_talbe . '_id=' . $id)->setField('sort', $before['sort']);
                    $this->_model->where($this->_talbe . '_id=' . $before[$this->_talbe . '_id'])->setField('sort', $in['sort']);
                    $result = true;
                }
                break;
            case 'down':
                if (!empty($after)) {
                    $this->_model->where($this->_talbe . '_id=' . $id)->setField('sort', $after['sort']);
                    $this->_model->where($this->_talbe . '_id=' . $after[$this->_talbe . '_id'])->setField('sort', $in['sort']);
                    $result = true;
                }
                break;
        }

        $result && $this->remakeTreeCache();
        $result && model('Cache')->rm('UserCategoryTree');
        return $result;
    }

    /**
     * 更新排序字段，仅仅用于刷新历史数据
     * @return void
     */
    public function updateSort()
    {
        set_time_limit(0);
        $pids = $this->_model->field('DISTINCT pid')->findAll();
        $pids = getSubByKey($pids, 'pid');
        foreach ($pids as $pid) {
            $map['pid'] = $pid;
            $data       = $this->_model->where($map)->order($this->_talbe . '_id ASC')->findAll();
            $sort       = 1;
            foreach ($data as $value) {
                $smap[$this->_talbe . '_id'] = $value[$this->_talbe . '_id'];
                $save['sort']                = $sort;
                $this->_model->where($smap)->save($save);
                $sort++;
            }
        }
    }

    /**
     * 添加子分类操作
     * @param integer $pid 父级分类ID
     * @param string $title 分类名称
     * @param array $extra 插入数据时，带入的相关信息
     * @return boolean 添加分类是否成功
     */
    public function addTreeCategory($pid, $title, $extra = array())
    {
        // 判断是否有重复的值
        $isExist = $this->_model->where("pid={$pid} AND title='{$title}' AND vid='{$extra['vid']}'")->count();
        if ($isExist != 0) {
            return false;
        }
        // 添加分类操作
        $data['title'] = $title;
        $data['pid']   = $pid;
        // 获取排序值
        $map['pid']   = $pid;
        $map['vid']   = $extra['vid'];
        $maxSort      = $this->_model->where($map)->order('sort DESC')->getField('sort');
        $data['sort'] = $maxSort + 1;
        // 添加额外信息
        if (!empty($extra)) {
            $data = array_merge($data, $extra);
        }
        $result = $this->_model->add($data);

        // 清除缓存
        $result && $this->remakeTreeCache();
        $result && model('Cache')->rm('UserCategoryTree');
        // 删除city.php 文件
        $result && model('Area')->remakeCityCache();

        return (boolean) $result;
    }

    /**
     * 更新分类信息操作
     * @param integer $cid 分类ID
     * @param string $title 分类名称
     * @param array $extra 插入数据时，带入的相关信息
     * @return boolean 更新分类是否成功
     */
    public function upTreeCategory($cid, $title, $extra = array())
    {
        // 判断名称是否重复
        $pid     = $this->_model->where($this->_talbe . '_id=' . $cid)->getField('pid');
        $isExist = $this->_model->where("pid={$pid} AND title='{$title}'")->count();
        if ($isExist != 0 && empty($extra)) {
            return false;
        }
        // 更新分类操作
        $map[$this->_talbe . '_id'] = $cid;
        $data['title']              = $title;
        // 添加额外信息
        if (!empty($extra)) {
            $data = array_merge($data, $extra);
        }
        $result = $this->_model->where($map)->save($data);
        // 清除缓存
        $result && $this->remakeTreeCache();
        $result && model('Cache')->rm('UserCategoryTree');
        // 删除city.php 文件
        $result && model('Area')->remakeCityCache();
        return (boolean) $result;
    }

    /**
     * 删除分类信息操作
     * @param integer $cid 分类ID
     * @param string $_module 模型名称，默认为null
     * @param string $_method 方法名称，默认为null
     * @return boolean 删除分类信息是否成功
     */
    public function rmTreeCategory($cid, $_module = null, $_method = null)
    {
        if (empty($cid)) {
            return false;
        }
        // 判断是否是包含子分类
        $isExist = $this->_model->where('pid=' . $cid)->count();
        if ($isExist != 0) {
            $this->setMessage('该分类下存在子分类，删除分类失败');
            return false;
        }
        // 删除分类操作
        $map[$this->_talbe . '_id'] = $cid;
        $result                     = $this->_model->where($map)->delete();
        // 执行删除后的关联操作
        if (!empty($_module) && !empty($_method)) {
            if (empty($this->_app)) {
                model($_module)->$_method($cid);
            } else {
                D($_module, $this->_app)->$_method($cid);
            }
        }
        // 清除缓存
        if ($result) {
            $this->setMessage('删除分类成功');
            $this->remakeTreeCache();
        } else {
            $this->setMessage('删除分类失败');
        }

        return (boolean) $result;
    }

    /**
     * 获取全部分类Hash数组
     * @param integer $pid 父级分类ID
     * @return array 全部分类Hash数组
     */
    public function getCategoryHash($pid = -1)
    {
        $map                      = array();
        $pid != -1 && $map['pid'] = $pid;
        $data                     = $this->_model->where($map)->order('sort ASC')->getHashList($this->_talbe . '_id', 'title');

        return $data;
    }

    /**
     * 获取指定分类的信息
     * @param integer $cid 分类ID
     * @return array 分类信息
     */
    public function getCategoryInfo($cid)
    {
        $map[$this->_talbe . '_id'] = $cid;
        $data                       = $this->_model->where($map)->find();

        return $data;
    }

    /**
     * 存储分类配置项操作
     * @param integer $cid 分类ID
     * @param array $extra 分类配置数据数组
     * @return boolean 是否存储成功
     */
    public function doSetCategoryConf($cid, $ext)
    {
        if (empty($cid) || !is_array($ext)) {
            return false;
        }
        $map[$this->_talbe . '_id'] = $cid;
        $data['ext']                = serialize($ext);
        $result                     = $this->_model->where($map)->save($data);

        return (boolean) $result;
    }

    /**
     * 获取指定分类的相关配置信息
     * @param integer $cid 分类ID
     * @return array 指定分类的相关配置信息
     */
    public function getCatgoryConf($cid)
    {
        if (empty($cid)) {
            return array();
        }
        $category = $this->getCategoryById($cid);
        $extra    = unserialize($category['ext']);

        return $extra;
    }

    /**
     * 判断分类名称是否重复
     * @param string $title 分类名称
     * @return boolean 分类名称是否重复
     */
    public function isTitleExist($title)
    {
        $map['title'] = t($title);
        $count        = $this->_model->where($map)->count();
        $result       = ($count == 0) ? false : true;
        return $result;
    }

    /**
     * 获取详细的分类Hash数组 - 主要为了显示ext中的内容
     * @param integer $pid 父级分类ID
     * @return array 详细的分类Hash数组 - 主要为了显示ext中的内容
     */
    public function getCategoryAllHash($pid = -1, $order = 'sort ASC')
    {
        $map                      = array();
        $pid != -1 && $map['pid'] = $pid;
        $list                     = $this->_model->where($map)->order($order)->getHashList($this->_talbe . '_id', '*');
        $data                     = array();
        foreach ($list as $key => $value) {
            if (!empty($value['ext'])) {
                $ext   = unserialize($value['ext']);
                $value = array_merge($value, $ext);
            }
            $data[$key] = $value;
        }

        return $data;
    }

    /**
     * 获取单个课程的课时信息
     * @param        $course_hour_id
     * @param string $field
     * @return mixed
     */
    public function findVideoSectionInfo($course_hour_id, $field = 'zy_video_section_id,title,course_hour_price')
    {

        $map['zy_video_section_id'] = $course_hour_id;
        $map['is_activity']         = 1;

        $course_hour_info = M('zy_video_section')->where($map)->field($field)->find();

        return $course_hour_info ?: false;

    }

    /**
     * 处理顺序解锁课时---购买或者免费
     * @return integer $data 需要处理的数据
     * @return array 处理后的数据
     */
    public function doSectionFreeLock($data, $uid)
    {
        if ($this->mid) {
            $uid = $this->mid;
        }
        if ($data) {
            foreach ($data as $key => &$value) {
                //判断第一章节
                $pid = $this->_model->where(['vid' => $value['vid'], 'pid' => 0])->order('sort asc')->getField('zy_video_section_id');
                //有序解锁模式处理
                foreach ($value['child'] as $k => &$val) {
                    //判断本课时是否完成
                    $lock = $this->doSectionType($uid, $val) == 1 ? 0 : 1;
                    if ($lock == 1) {
                        $val['lock'] = $lock;
                    }

                    //判断下一课时是否解锁
                    $section_id = $this->_model->where(['pid' => $val['pid'], 'vid' => $val['vid'], 'sort' => ['lt', $val['sort']]])->order('sort DESC')->getField('zy_video_section_id');

                    if (!$section_id && $val['pid'] == $pid) {
                        $val['lock'] = 1;
                    } else {
                        //判断课时类型
                        $section       = $this->_model->where(['zy_video_section_id' => $section_id])->field('vid,content_type,eid,pass_line')->find();
                        $section['id'] = $section_id;

                        $lock = $this->doSectionType($uid, $section) == 1 ? 0 : 1;
                        if ($lock == 1) {
                            $val['lock'] = $lock;
                        }
                    }
                }
                unset($val);
                //跨章节解锁
                unset($pid);
                $pid = $this->_model->where(['vid' => $value['vid'], 'pid' => 0, 'sort' => ['lt', $value['sort']]])->order('sort DESC')->getField('zy_video_section_id');

                if ($pid) {
                    unset($section);
                    $section        = $this->_model->where(['pid' => $pid])->order('sort desc')->field('zy_video_section_id,content_type,eid,pass_line')->find();
                    $section['id']  = $section['zy_video_section_id'];
                    $section['vid'] = $value['vid'];

                    //判断课时类型
                    $lock = $this->doSectionType($uid, $section) == 1 ? 0 : 1;
                    if ($lock == 1) {
                        foreach ($data[$key]['child'] as $k => &$v) {
                            //处理跨章节学习--默认第一节课时可以学习
                            $section_id = M('zy_video_section')->where(['pid' => $v['pid'], 'vid' => $v['vid'], 'sort' => ['lt', $v['sort']]])->order('sort DESC')->getField('zy_video_section_id');
                            if ($v['sort'] == 1 || !$section_id) {
                                $data[$key]['child'][$k]['lock'] = 1;
                                break;
                            }
                        }
                        unset($v);
                    }
                }
            }
            unset($value);
        }
        return $data;
    }

    /**
     * 处理顺序解锁课时---未购买或者已过期
     * @return integer $data 需要处理的数据
     * @return array 处理后的数据
     */
    public function doSectionLock($data, $uid)
    {
        if ($this->mid) {
            $uid = $this->mid;
        }
        if ($data) {
            //获取购买的课时
            $pids_arr = [];
            foreach ($data as $key => $val) {
                $arr = [];
                //判断第一章节
                $pid = $this->_model->where(['vid' => $val['vid'], 'pid' => 0])->order('sort asc')->getField('zy_video_section_id');
                foreach ($val['child'] as $k => $v) {
                    if (($v['course_hour_price'] > 0 && $v['is_buy']) || $v['is_free'] == 1) {
                        //判断是否可以观看
                        $lock = $this->doSectionType($uid, $v) == 1 ? 0 : 1;
                        /*if(!$lock){
                        $section_id = $this->_model->where(['pid'=>$v['pid'],'sort'=>$v['sort']-1])->getField('zy_video_section_id');
                        if(!$section_id && $v['pid'] == $pid){
                        $lock = 1;
                        }
                        }*/
                        $new_arr = ['id' => $v['id'], 'lock' => $lock];
                        array_push($arr, $new_arr);
                    } else {
                        continue;
                    }
                }

                $arr && $data[$key]['buy_section_id'] = $arr;
                //记录不满足条件的章节
                if (!$arr) {
                    array_push($pids_arr, $val['id']);
                }
                unset($lock);
            }
            foreach ($data as $key => &$val) {
                //判断第一章节
                $pid = $this->_model->where(['vid' => $val['vid'], 'pid' => 0])->order('sort asc')->getField('zy_video_section_id');
                if (count($val['buy_section_id']) > 0 && !in_array($val['id'], $pids_arr)) {
                    //获取可以学习的课时
                    $sids     = array_merge($pids_arr, ['0' => $val['id']]);
                    $next_map = ['vid' => $val['vid'], 'pid' => 0, 'zy_video_section_id' => ['NOT IN', $sids]];
                    $next_pid = $this->_model->where($next_map)->order('sort asc')->field('zy_video_section_id,sort')->find();
                    //判断前面是否有满足条件的课时
                    if (($next_pid && $next_pid['sort'] > $val['sort']) || !$next_pid) {
                        $pid = $val['id'];
                    }
                    unset($next_map);
                }
                //有序解锁模式处理
                foreach ($val['buy_section_id'] as $k => $v) {
                    $lock = 0;
                    if ($v['lock'] == 1) {
                        $lock = $v['lock'];
                    } else {
                        if ($k - 1 >= 0) {
                            $lock = $val['buy_section_id'][$k - 1]['lock'];
                        } else if ($k == 0) {
                            $buy_pid = $this->_model->where(['zy_video_section_id' => $v['id']])->getField('pid');
                            if ($buy_pid == $pid) {
                                $lock = 1;
                            }
                        }
                    }
                    /*if($k-1 >= 0){
                    $lock = $val['buy_section_id'][$k-1]['lock'];
                    }else{
                    $lock = $v['lock'];
                    }
                    if($lock != 1){
                    unset($val['buy_section_id'][$k]);
                    }else{
                    $val['child'][$v['id']]['lock'] = 1;
                    }*/
                    if ($lock == 1) {
                        $val['child'][$v['id']]['lock'] = 1;
                    }
                }

                //跨章节解锁
                unset($pid);
                //处理不满足条件的章节
                if (count($val['buy_section_id']) > 0) {
                    if ($pids_arr) {
                        $pids = $this->_model->where(['vid' => $val['vid'], 'pid' => 0, 'sort' => ['lt', $val['sort']]])->field('zy_video_section_id')->findAll();
                        foreach ($pids as $k => $v) {
                            if (in_array($v['zy_video_section_id'], $pids_arr)) {
                                unset($pids[$k]);
                            }
                        }
                        $pids = array_values($pids);
                        $pid  = $pids[count($pids) - 1]['zy_video_section_id'];
                    } else {
                        $pid = $this->_model->where(['vid' => $val['vid'], 'pid' => 0, 'sort' => ['lt', $val['sort']]])->order('sort DESC')->getField('zy_video_section_id');
                    }

                }
                if ($pid && count($data[$pid]['buy_section_id']) > 0) {
                    $count = count($data[$pid]['buy_section_id']);
                    $lock  = $data[$pid]['buy_section_id'][$count - 1]['lock'];

                    if ($lock == 1) {
                        // foreach ($data[$key]['child'] as $k => &$v) {
                        //     //处理跨章节学习--默认第一节课时可以学习
                        //     $section_id = M('zy_video_section')->where(['pid'=>$v['pid'],'sort'=>$v['sort']-1])->getField('zy_video_section_id');
                        //     if($v['sort'] == 1 || !$section_id){
                        //         $data[$key]['child'][$k]['lock'] = 1;
                        //         break;
                        //     }
                        // }
                        // unset($v);
                        $section_id                        = $val['buy_section_id'][0]['id'];
                        $val['child'][$section_id]['lock'] = 1;
                        //break;
                    }
                }
            }
            unset($val);
        }

        return $data;
    }

    /**
     * 顺序模式下，当前课时是否允许学习。免费标记不能绕过上一课完成检查。
     */
    public function isOrderUnlocked($uid, $sectionId)
    {
        $sectionId = intval($sectionId);
        $uid       = intval($uid);
        if (!$sectionId) {
            return true;
        }
        $section = $this->_model->where(['zy_video_section_id' => $sectionId])->field('zy_video_section_id,vid,pid,sort,content_type,eid,pass_line')->find();
        if (!$section) {
            return true;
        }
        $course = M('zy_video')->where(['id' => $section['vid']])->field('uid,teacher_id,is_order,mhm_id')->find();
        if (!$course || $course['is_order'] != 1 || is_admin($uid) || $course['uid'] == $uid) {
            return true;
        }
        $teacherUid = M('zy_teacher')->where(['id' => $course['teacher_id']])->getField('uid');
        if ($teacherUid && ($teacherUid == $uid || is_teacher($uid) == $teacherUid)) {
            return true;
        }
        $prev = $this->_model->where([
            'pid'  => $section['pid'],
            'vid'  => $section['vid'],
            'sort' => ['lt', $section['sort']],
        ])->order('sort DESC')->field('zy_video_section_id,vid,content_type,eid,pass_line')->find();
        if (!$prev && $section['pid']) {
            $chapter = $this->_model->where(['zy_video_section_id' => $section['pid']])->field('vid,pid,sort')->find();
            if ($chapter) {
                $prevChapter = $this->_model->where([
                    'pid'  => $chapter['pid'],
                    'vid'  => $section['vid'],
                    'sort' => ['lt', $chapter['sort']],
                ])->order('sort DESC')->getField('zy_video_section_id');
                if ($prevChapter) {
                    $prev = $this->_model->where(['pid' => $prevChapter])->order('sort DESC')->field('zy_video_section_id,vid,content_type,eid,pass_line')->find();
                }
            }
        }
        if (!$prev) {
            return true;
        }
        $prev['id'] = $prev['zy_video_section_id'];
        return $this->doSectionType($uid, $prev) == 0;
    }

    /**
     * 判断课时类型
     * @return integer $uid 用户ID
     * @return integer $data 数据
     * @return array 处理后的数据
     */
    private function doSectionType($uid, $data)
    {
        $is_lock = 1;
        if ($data['content_type'] == 1 || empty($data['eid'])) {
            $map = [
                'uid' => $uid,
                'vid' => $data['vid'],
                'sid' => $data['id'] ? $data['id'] : $data['zy_video_section_id'],
            ];
            $record = D('LearnRecord', 'classroom')->where($map)->field('finish,learnfinish')->find();
            if ($record && ($record['finish'] == 1 || $record['learnfinish'] == 1)) {
                $is_lock = 0;
            }
        } else {
            $map = [
                'uid'            => $uid,
                'exams_paper_id' => $data['eid'],
                'status'         => 1,
                'is_del'         => 0,
            ];
            $score = D('ExamsUser', 'exams')->where($map)->order('create_time DESC')->getField('score');
            if ($score !== null && $score !== false && floatval($score) >= floatval($data['pass_line'])) {
                $is_lock = 0;
            }
        }

        return $is_lock;
    }

    /**
     * 通过课程\课时ID获取课程最后一个课时ID
     * @return integer  $vid    课程\课时ID
     * @return integer  $pid    父级ID
     * @return boolen   $is_sid 是否通过课时ID查询
     * @return array 最后一个课时ID
     */
    public function getLastSectionId($vid, $pid = 0, $is_sid = false)
    {
        $map['pid'] = $pid;
        if ($is_sid) {
            $map['vid'] = $vid = $this->_model->where(['zy_video_section_id' => $vid])->getField('vid');
        } else {
            $map['vid'] = $vid;
        }
        $sid = $this->_model->where($map)->order('sort DESC')->getField('zy_video_section_id');
        if ($sid) {
            $next = $this->getLastSectionId($vid, $sid);
            return $next ?: $sid;
        }
        return $sid;
    }

    /**
     * 获取分类的顶级分类ID
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-25
     * @param    [type]                         $vid        [description]
     * @param    [type]                         $section_id [description]
     */
    public function getTopSectionId($vid, $section_id)
    {
        $info = $this->_model->where(['zy_video_section_id' => $section_id, 'vid' => $vid])->field(['zy_video_section_id', 'pid'])->find();

        if ($info['pid'] != 0) {
            return $this->getTopSectionId($vid, $info['pid']);
        }

        return $info['zy_video_section_id'];
    }

    /**
     * 获取分类下的倒数第二级ID -- 用于课程播放右侧课时显示数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-25
     * @param    [type]                         $vid        [description]
     * @param    [type]                         $section_id [description]
     */
    public function getPenultimateSectionId($vid, $section_id)
    {
        // 查询下级
        $section = $this->_model->where(['pid' => $section_id, 'vid' => $vid])->field('zy_video_section_id,pid')->find();
        if ($section) {
            return $this->getPenultimateSectionId($vid, $section['zy_video_section_id']);
        }

        return $this->_model->where(['zy_video_section_id' => $section_id, 'vid' => $vid])->getField('pid');

    }

    /**
     * 获取第一个可播放的分类ID -- 用于直接点击播放课程,未传递播放课时ID时获取播放的课时ID
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-25
     * @return   [type]                         [description]
     */
    public function getFirstCanPlaySectionId($vid, $section_id, $order = "sort ASC")
    {
        $section = $this->_model->where(['pid' => $section_id, 'vid' => $vid])->field('zy_video_section_id,pid')->order($order)->find();
        if ($section) {
            return $this->getFirstCanPlaySectionId($vid, $section['zy_video_section_id'], $order);
        }

        return $section_id;
    }

    public function getPrevSectionId($vid, $section_info)
    {
        // 同级
        $_section = $this->_model->where([
            'vid'                 => $vid,
            'zy_video_section_id' => ['neq', $section_info['zy_video_section_id']],
            'pid'                 => $section_info['pid'],
            'sort'                => ['elt', $section_info['sort']],
        ])->order('sort DESC')->find();

        // 如果有子级,查询最后一个子级
        if ($_section) {
            return $this->getFirstCanPlaySectionId($vid, $_section['zy_video_section_id'], 'sort DESC');
        }
        // 查询当前的父级
        $_section = $this->_model->where([
            'vid'                 => $vid,
            'zy_video_section_id' => $section_info['pid'],
        ])->find();
        // 查询父级的同级
        $_section = $this->_model->where([
            'vid'                 => $vid,
            'zy_video_section_id' => ['neq', $_section['zy_video_section_id']],
            'pid'                 => $_section['pid'],
            'sort'                => ['elt', $_section['sort']],
        ])->order('sort DESC')->find();

        if ($_section) {
            return $this->getFirstCanPlaySectionId($vid, $_section['zy_video_section_id'], 'sort DESC');
        }

        return $section_info['zy_video_section_id'];
    }
}
