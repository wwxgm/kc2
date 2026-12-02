<?php
namespace Widget\SearchUserWidget;

use Eduline\Widget;

/**
 * 搜索用户数据
 * @example W('SearchUser', array('name' => 'selectUser', 'uids' => array(10000,14983),'follow'=>0,'max'=>10,'editable'=>0))
 * @author jason
 * @version TS3.0
 */
class SearchUserWidget extends Widget
{

    private static $rand = 1;
    /**
     * @param string name 存储uid的input名称
     * @param mixed uids 已选择的用户id集合
     * @param integer follow 是否只能选择已关注的人（0表示可以选择全部用户，1表示只能选择已关注的人）
     * @param integer max 最多可选择的用户个数
     * @param integer editable 是否可修改选择的结果，如果为0则不能选择用户，不能删除已经选择的用户
     */
    public function render($data)
    {
        $var                    = array();
        $var['follow']          = 0;
        $var['max']             = 0; //最多可以选择用户个数 为0表示不限制
        $var['editable']        = 1;
        $var['noself']          = 1; //默认不包括自己
        is_array($data) && $var = array_merge($var, $data);
        $var['rand']            = self::$rand;

        $var['name']   = $data['name'] ? : 'search_uids';

        //默认参数
        if (isset($var['uids'])) {
            $var['uids'] = $uids = is_array($var['uids']) ? $var['uids'] : explode(',', $var['uids']);
            foreach ($uids as $v) {
                if(!empty($v)){
                    if($data['teacher']){
                        $teacher        = M('zy_teacher')->where(['id'=>$v])->field('uid,name')->find();
                        $user           = model('User')->getUserInfo($teacher['uid']);
                        $user['uname']  = $teacher['name'];
                        $user['uid']    = $v;
                    }else{
                        $user = model('User')->getUserInfo($v);
                    }
                    $var['userList'][] = $user;
                }
            }
        }
        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/SearchUser.html", $var);

        self::$rand++;

        unset($var, $data);
        //输出数据
        return $content;
    }

    /**
     * 搜索用户
     * @return array 搜索状态及用户列表数据
     */
    public function search()
    {
        $key    = t($_REQUEST['key']);
        $follow = intval($_REQUEST['follow']);
        $noself = intval($_REQUEST['noself']);
        // @Me添加
        $type = t($_REQUEST['type']);
        if ($type == 'at') {
            $feedConf = model('Xdata')->get('admin_Config:feed');
            $follow   = $feedConf['weibo_at_me'];
            $noself   = 1;
        }
        $searchType   = $_REQUEST['teacher']?'teacher':'user';
        $mhm_id       = $searchType == 'user' ? $_REQUEST['mhm_id'] : ( $_REQUEST['mhm_id']?:is_school($this->mid) );
        $list = model('User')->searchUser($key, $follow, 10, '', $searchType, $noself, '', $type, $mhm_id);
        $user = [];
        if($mhm_id){
            $user = $list['data'];
        }else{
            foreach ($list['data'] as $k => $v) {
                $item                 = array();
                $item['uid']          = $v['uid'];
                $item['uname']        = $v['uname'];
                $item['avatar_small'] = $v['avatar_small'];
                $item['search_key']   = $v['search_key'];
                array_push($user, $item);
            }
        }
        $msg = array('status' => 1, 'data' => $user);
        exit(json_encode($msg));
    }
    /**
     * 搜索最近@的人
     * @return array 搜索状态及用户列表数据
     */
    public function searchAt()
    {
        $users = model('UserData')->where("`key`='user_recentat' and uid=" . $GLOBALS['ts']['mid'])->getField('value');
        $data  = unserialize($users);
        $msg   = array('data' => $data);
        exit(json_encode($msg));
    }
}
