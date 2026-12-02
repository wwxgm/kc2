<?php
namespace Widget\SearchVideoWidget;

use Eduline\Widget;

/**
 * 搜索课程数据
 * @example W('SearchVideo', array('name'=>'video_id', 'ids'=>[10000,14983], 'max'=>10,'editable'=>0, 'type'=>1))
 * @author 亓官雨树 <lucky.max@foxmail.com> 2019.05.14
 * @version TS3.0
 */
class SearchVideoWidget extends Widget
{

    private static $rand = 1;
    /**
     * @param string    name    存储id的input名称
     * @param mixed     ids     已选择的课程id集合
     * @param integer   max     最多可选择的课程个数
     * @param integer   type    课程类型【1:点播;2:直播;3:套餐;】
     * @param integer   editable 是否可修改选择的结果，如果为0则不能选择课程，不能删除已经选择的课程
     */
    public function render($data)
    {
        $var                    = array();
        $var['max']             = 0; //最多可以选择课程个数 为0表示不限制
        $var['editable']        = 1;
        is_array($data) && $var = array_merge($var, $data);
        $var['rand']            = self::$rand;
        $var['name'] = $var['name'] ?: 'search_ids';
        $var['type'] = $var['type'] ?: 1;
        
        //默认参数
        if (isset($var['ids'])) {
            $var['ids'] = $ids = is_array($var['ids']) ? $var['ids'] : explode(',', $var['ids']);
            foreach ($ids as $v) {
                if(!empty($v)){
                    if($var['type'] == 3){
                        $video          = M('album')->where(['id'=>$v])->field('id,album_title')->find();
                        $video['title'] = mStr($video['album_title'], 15);
                    }else{
                        $video          = M('zy_video')->where(['id'=>$v])->field('id,video_title')->find();
                        $video['title'] = mStr($video['video_title'], 15);
                    }

                    $var['videoList'][] = $video;
                }
            }
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/SearchVideo.html", $var);

        self::$rand++;

        unset($var, $data);
        //输出数据
        return $content;
    }

    /**
     * 搜索课程
     * @return array 搜索状态及课程列表数据
     */
    public function search()
    {
        $key    = t($_REQUEST['key']);
        $type   = intval($_REQUEST['type']);

        if (OPEN_SCHOOL) {  //  && !$this->school_id
            $mhm_id   = is_admin($this->mid)?session('session_video_search_mhm_id'):is_school($this->mid);
            $is_agent = D('School', 'school')->isAgent($mhm_id);
            $default  = D('School', 'school')->getDefaultSchol('id');
            $is_agent && $mhm_id = $default;
        }else{
            $mhm_id = 0;
        }

        if ($type == 3) {
            $where = "status=1 AND mhm_id={$mhm_id} AND album_title LIKE '%{$key}%'";
            $is_agent && $where .= " AND id IN (SELECT aid FROM " . C("DB_PREFIX") . "zy_video_mount WHERE vid = 0 AND aid != 0 AND mhm_id={$is_agent} AND is_del=0)";
            $data  = M('album')->where($where)->field('id,album_title as title')->limit(10)->select();
        } else {
            $time  = time();
            $where = "is_del=0 AND is_activity=1 AND uctime>{$time} AND listingtime<{$time} AND type={$type} AND mhm_id={$mhm_id} AND video_title LIKE '%{$key}%'";
            $is_agent && $where .= " AND id IN (SELECT vid FROM " . C("DB_PREFIX") . "zy_video_mount WHERE vid != 0 AND aid = 0 AND mhm_id={$is_agent} AND is_del=0)";
            $data  = M('zy_video')->where($where)->field('id,video_title as title')->limit(10)->select();
        }

        $msg = array('status' => 1, 'data' => $data);
        exit(json_encode($msg));
    }

}
