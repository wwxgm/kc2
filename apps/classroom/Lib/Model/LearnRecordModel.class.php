<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;

/**
 * 学习记录管理模型
 * @author Ashang <Ashang@phpzsm.com>
 * @version CY1.0
 */
class LearnRecordModel extends Model
{

    public $tableName   = 'learn_record';
    protected $error = '';
    public $mid      = 0;

    /**
     * 获取学习记录列表
     * @param array  $map
     * @param $type 类型  1:课程 2: 学员
     * @param string $order
     * @param $limit 记录数量
     * @param $sort 排序规则
     *
     * @return array
     */
    public function getList($map = array(), $type = 1, $limit = 20, $order = 'ctime desc', $sort = 0)
    {

        if ($type == 1) {
            //处理筛选条件
            $new_k = [];
            $new_where = 'v.is_del=0 and v.type=1 and v.is_activity=1';
            foreach ($map as $key => $val) {
                $key = 'v.'.$key;
                $new_k[] = $key;
                //处理查询条数的条件
                if($key == 'v.video_title'){
                    $new_where .= " and ".$key." like '".$val[1]."' ";
                }else if($key == 'v.mhm_id'){
                    $new_where .= ' and '.$key.'='.$val;
                }
            }
            unset($val);
            $map = array_combine($new_k, array_values($map));

            // 查询条数
            $atablename = C('DB_PREFIX') . 'learn_record';
            $sql = "SELECT count(1) as count FROM (select a.vid FROM ".C('DB_PREFIX')."zy_video v LEFT JOIN ".$atablename." a ON v.id=a.vid WHERE ( ".$new_where." ) GROUP BY a.vid) as resource limit 1";
            $count = M()->query($sql);
            $count = $count[0]['count'];

            if($sort){
                //课程订单数排序
                //$list = M('zy_video v')->join("LEFT JOIN {$atablename} a ON v.id=a.video_id")->field(['video_id as vid','count(a.video_id) as orderCount'])->where($map)->group('a.video_id')->order('orderCount DESC')->findPage($limit,$count);
                //联表查询
                $sql = " (SELECT v.id FROM ".C('DB_PREFIX')."zy_video v LEFT JOIN ".$atablename." a ON v.id=a.vid WHERE ( ".$new_where." ) GROUP BY a.vid ORDER BY a.vid DESC) ";
                $list = M('zy_order_course b')->join("RIGHT JOIN {$sql} as a2 ON a2.id=b.video_id")->field(['a2.id as vid','count(b.video_id) as orderCount'])->group('a2.id')->order('orderCount DESC')->findPage($limit,$count);
            }else{
                //学习时长排序
                $list = M('zy_video v')->join("LEFT JOIN {$atablename} a ON v.id=a.vid")->field(['v.id as vid','SUM(a.learntime) as totaltime'])->where($map)->group('a.vid')->order('totaltime DESC')->findPage($limit,$count);
            }

        } else {
            //处理筛选条件
            $new_k = [];
            foreach ($map as $key => $val) {
                $key = 'u.'.$key;
                $new_k[] = $key;
            }
            unset($val);
            $map = array_combine($new_k, array_values($map));
            $prefix = C('DB_PREFIX');
            // 查询条数
            $sql = "SELECT count(1) as count FROM (select a.uid FROM ".$prefix."user u LEFT JOIN ".$prefix."learn_record a ON u.uid=a.uid WHERE ( u.is_del = 0 ) GROUP BY a.uid) as resource limit 1";

            $count = M()->query($sql);
            $count = $count[0]['count'];

            //联表查询
            $atablename =  $prefix. 'learn_record';
            $list = M('user u')->join("LEFT JOIN {$atablename} a ON u.uid=a.uid")->field(['u.uid','SUM(a.learntime) as totaltime'])->where($map)->group('a.uid')->order('totaltime DESC')->findPage($limit,$count);
        }
        if($list['data']){
            $list['data'] = $this->_handdleData($list['data'], $type, false, $list['nowPage'], $limit);
            $list['count']= count($list['data']);
        }
        return $list;
    }

    /**
     * 获取学习记录列表-无分页
     * @param array  $map
     * @param $type 类型
     * @param string $order
     *
     * @return array
     */
    public function getAllByMap($map = array(), $type = 1, $limit, $order = 'ctime desc')
    {

        if ($type == 1) {
            $field = 'id,video_title,video_question_count,is_activity';
            $list  = D('ZyVideo','course')->where($map)->field($field)->order($order)->limit($limit)->findAll();
        } else {
            $list = model('User')->where($map)->field('uid,uname')->order($order)->limit($limit)->findAll();
        }
        $list = $this->_handdleData($list, $type, true);
        return $list;
    }

    public function _handdleData($list, $type, $export = false, $nowPage = 1, $limit){
        foreach ($list as $key => &$val) {
            if ($type == 1) {
                $val['video_order_count'] = M('zy_order_course')->where('video_id=' . $val['vid'])->count();
                $val['video_section']     = M('zy_video_section')->where(array('vid' => $val['vid'], 'pid' => ['gt', 0], 'cid' => ['gt', 0]))->count();
                $val['learn_nums']        = $this->where(array('vid' => $val['vid']))->field('uid')->count();
                
                if($val['totaltime']){
                    $val['learn_time']    = secondsToHour($val['totaltime'] ,1);
                }else{
                    $val['learn_time']    = $this->where(array('vid' => $val['vid']))->sum('learntime') ?: 0;
                    $val['learn_time']    = secondsToHour($val['learn_time'] ,1);
                }

                if($export){
                    unset($val['is_activity']);
                }else{
                    $val['order']          = ($nowPage-1)*$limit+$key+1;
                    $val['video_order']    = $val['video_order_count'];
                    $val['video_question'] = D('ZyVideo','course')->where(['id' => $val['vid']])->getField('video_question_count');
                    $url                   = U('course/Video/view', array('id' => $val['vid']));
                    $val['video_title']    = D('ZyVideo','course')->where(['id' => $val['vid']])->getField('video_title');
                    $val['video_title']    = getQuickLink(U('course/Video/view', array('id' => $val['vid'])), $val['video_title'], "未知课程");

                    $val['DOACTION']      .= '<a href=" ' . U('classroom/AdminLearnRecord/learn', array('vid' => $val['vid'])) . ' ">学习详情</a> | ';
                    $val['DOACTION']      .= '<a href=" ' . U('classroom/AdminLearnRecord/question', array('oid' => $val['vid'])) . ' ">提问详情</a>';
                    // $val['DOACTION']      .= '<a href=" ' . U('classroom/AdminLearnRecord/answer', array('uid' => $val['id'])) . ' ">回答详情</a> | ';
                    // $val['DOACTION']      .= '<a href=" ' . U('classroom/AdminLearnRecord/topic', array('uid' => $val['id'])) . ' ">发帖详情</a> | ';
                    // $val['DOACTION']      .= '<a href=" ' . U('classroom/AdminLearnRecord/userExam', array('uid' => $val['id'])) . ' ">考试详情</a>';
                }
            } else {
                if(!$export){
                    $val['uname']        = getUserSpace($val['uid']);
                }
                $val['course_order'] = M('zy_order_course')->where(array('is_del' => 0, 'pay_status' => 3, 'uid' => $val['uid']))->count();
                if($val['totaltime']){
                    $val['learn_time']   = $val['totaltime'];
                }else{
                    $val['learn_time']   = $this->where(array('uid' => $val['uid']))->sum('learntime') ?: 0;
                }
                $val['question']     = M('zy_question')->where(array('uid' => $val['uid']))->count();
                $val['answers']      = M('zy_wenda_comment')->where(array('is_del' => 0, 'uid' => $val['uid']))->count();
                $val['topics']       = M('group_topic')->where(array('is_del' => 0, 'uid' => $val['uid']))->count();
                $val['exams']        = M('exams_users')->where(array('is_del' => 0, 'uid' => $val['uid'], 'progress' => 100, 'exams_mode' => 2))->count();
            }
        }
        unset($val);
        return $list = array_values($list);
    }

}
