<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 分成列表信息管理控制器
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminSplitAction extends AdministratorAction
{
    /**
     * 初始化，访问控制及配置
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();

        $this->pageTab[] = array('title' => '点播分成', 'tabHash' => 'splitVideo', 'url' => U('classroom/AdminSplit/splitVideo'));
        $this->pageTab[] = array('title' => '直播分成', 'tabHash' => 'splitLive', 'url' => U('classroom/AdminSplit/splitLive'));
        $this->pageTab[] = array('title' => '班级分成', 'tabHash' => 'splitVClasses', 'url' => U('classroom/AdminSplit/splitClasses'));
        $this->pageTab[] = array('title' => '套餐分成', 'tabHash' => 'splitAlbum', 'url' => U('classroom/AdminSplit/splitAlbum'));
        $this->pageTab[] = array('title' => '线下课分成', 'tabHash' => 'splitLineClass', 'url' => U('classroom/AdminSplit/splitLineClass'));
        $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('classroom/AdminSplit/export'));
    }

    public function splitVideo()
    {
        // 页面具有的字段，可以移动到配置文件中！
        $this->pageKeyList = array( 'id', 'uid', 'vid', 'video_title', 'sum', 'platform_sum', 'school_teacher_sum', 'share_sum', 'ctime', 'ltime', 'note');
        $this->pageTitle['splitVideo'] = '点播分成';
        //按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");

        //搜索项 搜索条件：课程ID、课程名称、课程价格、平台、平台机构、课程机构、购买机构、分享者、日期筛选
        $this->searchKey     = array('uid', 'vid', 'video_title', 'sum', 'share_id', ['ltime1', 'ltime2']);
        $this->searchPostUrl = U('classroom/AdminSplit/splitVideo', array('tabHash' => 'splitVideo'));

        if (OPEN_SCHOOL && !$this->school_id) {//管理员&运营人员
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
            array_splice($this->pageKeyList, 6, 0, ['school_sum', 'mount_sum']);
            array_splice($this->searchKey, 5, 0, ['pid', 'sid']);
            $school           = D('School', 'school')->where(['status'=>['in','1,2'], 'is_del'=>0])->getField('id,title')?:[];
            $this->opt['pid'] = [1 => '只看平台'];
            $this->opt['sid'] = [0 => '请选择'] + $school;
        } else if ($this->school_id ){//机构管理员
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
            array_splice($this->pageKeyList, 6, 0, ['school_sum', 'mount_sum']);
        } else {//单机构
            array_splice($this->pageKeyList, 6, 0, ['distribution_sum']);
        }

        $order = 'ltime desc';
        $list  = $this->_list('zy_split_course', $map = [], $order, 20);

        // $this->pageButton[] = array('title' => '导出', 'onclick' => "admin.exportResult('{$list['list_ids']}','zy_split_course')");

        $this->displayList($list);
    }

    public function splitAlbum()
    {
        // 页面具有的字段，可以移动到配置文件中！
        $this->pageKeyList = array( 'id', 'uid', 'video_title', 'sum', 'platform_sum', 'ctime', 'ltime', 'note' );
        $this->pageTitle['splitAlbum'] = '套餐分成';
        //按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");

        //搜索项 搜索条件：课程ID、课程名称、课程价格、平台、平台机构、课程机构、购买机构、分享者、日期筛选
        $this->searchKey = array('uid', 'aid', 'video_title', 'sum', 'share_id', ['ltime1', 'ltime2']);

        $this->searchPostUrl = U('classroom/AdminSplit/splitAlbum', array('tabHash' => 'splitAlbum'));

        if (OPEN_SCHOOL && !$this->school_id) {//管理员&运营人员
            array_splice($this->pageKeyList, 5, 0, ['school_sum', 'mount_sum', 'distribution_sum']);
            array_splice($this->searchKey, 5, 0, ['pid', 'sid']);
            $school = D('School', 'school')->where(['status'=>['in','1,2'], 'is_del'=>0])->getField('id,title')?:[];
            $this->opt['pid']  = [1 => '只看平台'];
            $this->opt['sid']  = [0 => '请选择'] + $school;
        } else if ($this->school_id ){//机构管理员
            array_splice($this->pageKeyList, 5, 0, ['school_sum', 'mount_sum', 'distribution_sum']);
        } else {//单机构
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
        }

        $order = 'id desc';
        $list  = $this->_list('zy_split_album', $map = [], $order, 20);
        // $this->pageButton[] = array('title' => '导出', 'onclick' => "admin.exportResult('{$list['list_ids']}','zy_split_album')");

        $this->displayList($list);
    }

    public function splitLive()
    {
        // 页面具有的字段，可以移动到配置文件中！
        $this->pageKeyList = array( 'id', 'uid', 'lid', 'video_title', 'sum', 'platform_sum', 'school_teacher_sum', 'share_sum', 'ctime', 'ltime', 'note' );
        $this->pageTitle['splitLive'] = '直播课程分成';
        //按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");

        //搜索项 搜索条件：课程ID、课程名称、课程价格、平台、平台机构、课程机构、购买机构、分享者、日期筛选
        $this->searchKey = array('uid', 'vid', 'video_title', 'sum', 'share_id', ['ltime1', 'ltime2']);

        $this->searchPostUrl = U('classroom/AdminSplit/splitLive', array('tabHash' => 'splitLive'));

        if (OPEN_SCHOOL && !$this->school_id) {//管理员&运营人员
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
            array_splice($this->pageKeyList, 6, 0, ['school_sum', 'mount_sum']);
            array_splice($this->searchKey, 5, 0, ['pid', 'sid']);
            $school = D('School', 'school')->where(['status'=>['in','1,2'], 'is_del'=>0])->getField('id,title')?:[];
            $this->opt['pid']  = [1 => '只看平台'];
            $this->opt['sid']  = [0 => '请选择'] + $school;
        } else if ($this->school_id ){//机构管理员
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
            array_splice($this->pageKeyList, 6, 0, ['school_sum', 'mount_sum']);
        } else {//单机构
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
        }

        $order = 'id desc';
        $list  = $this->_list('zy_split_live', $map = [], $order, 20);
        // $this->pageButton[] = array('title' => '导出', 'onclick' => "admin.exportResult('{$list['list_ids']}','zy_split_live')");

        $this->displayList($list);
    }

    public function splitClasses()
    {
        // 页面具有的字段，可以移动到配置文件中！
        $this->pageKeyList = array( 'id', 'uid', 'vid', 'video_title', 'sum', 'platform_sum', 'school_teacher_sum', 'share_sum', 'ctime', 'ltime', 'note');
        $this->pageTitle['splitClasses'] = '班级分成';
        //按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");

        //搜索项 搜索条件：课程ID、课程名称、课程价格、平台、平台机构、课程机构、购买机构、分享者、日期筛选
        $this->searchKey     = array('uid', 'vid', 'video_title', 'sum', 'share_id', ['ltime1', 'ltime2']);
        $this->searchPostUrl = U('classroom/AdminSplit/splitClasses', array('tabHash' => 'splitClasses'));

        if (OPEN_SCHOOL && !$this->school_id) {//管理员&运营人员
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
            array_splice($this->pageKeyList, 6, 0, ['school_sum', 'mount_sum']);
            array_splice($this->searchKey, 5, 0, ['pid', 'sid']);
            $school           = D('School', 'school')->where(['status'=>['in','1,2'], 'is_del'=>0])->getField('id,title')?:[];
            $this->opt['pid'] = [1 => '只看平台'];
            $this->opt['sid'] = [0 => '请选择'] + $school;
        } else if ($this->school_id ){//机构管理员
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
            array_splice($this->pageKeyList, 6, 0, ['school_sum', 'mount_sum']);
        } else {//单机构
            array_splice($this->pageKeyList, 6, 0, ['distribution_sum']);
        }

        $order = 'ltime desc';
        $list  = $this->_list('zy_split_classes', $map = [], $order, 20);

        $this->displayList($list);
    }

    //线下课分成明细
    public function splitLineClass()
    {
        // 页面具有的字段，可以移动到配置文件中！
        $this->pageKeyList = array( 'id', 'uid', 'vid', 'video_title', 'sum', 'platform_sum', 'school_teacher_sum', 'share_sum', 'ctime', 'ltime', 'note');
        $this->pageTitle['splitLineClass'] = '线下课程分成';
        //按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");

        //搜索项 搜索条件：课程ID、课程名称、课程价格、平台、平台机构、课程机构、购买机构、分享者、日期筛选
        $this->searchKey     = array('uid', 'vid', 'video_title', 'sum', 'share_id', ['ltime1', 'ltime2']);
        $this->searchPostUrl = U('classroom/AdminSplit/splitLineClass', array('tabHash' => 'splitLineClass'));

        if (OPEN_SCHOOL && !$this->school_id) {//管理员&运营人员
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
            array_splice($this->pageKeyList, 6, 0, ['school_sum']);
            array_splice($this->searchKey, 5, 0, ['pid', 'sid']);
            $school = D('School', 'school')->where(['status'=>['in','1,2'], 'is_del'=>0])->getField('id,title')?:[];
            $this->opt['pid']  = [1 => '只看平台'];
            $this->opt['sid']  = [0 => '请选择'] + $school;
        } else if ($this->school_id ){//机构管理员
            array_splice($this->pageKeyList, 8, 0, ['distribution_sum']);
            array_splice($this->pageKeyList, 6, 0, ['school_sum']);
        } else {//单机构
            array_splice($this->pageKeyList, 6, 0, ['distribution_sum']);
        }

        $order = 'id desc';
        $list  = $this->_list('zy_split_teacher', $map = [], $order, 20);

        // $this->pageButton[] = array('title' => '导出', 'onclick' => "admin.exportResult('{$list['list_ids']}','zy_split_course')");

        $this->displayList($list);
    }

    public function splitExport($map = [])
    {
        if (!$map) {
            $ids  = $_GET['id'];
            $type = $_GET['type'];
            $listData = M($type)->where(['id' => ['in', $ids]])->order('id desc')->select();
        } else {
            $type  = 'zy_' . $map['type'];
            $where = [];
            $map['mhm_id'] && $where['mhm_id'] = $map['mhm_id'];
            $map['id'] && $where['id'] = $map['id'];
            $where['status'] = 1;
            $where['is_del'] = 0;
            $listData        = M($type)->where($where)->order('id desc')->select();
        }

        /* sheet标题 */
        if ($type == 'zy_split_course') {
            $sheet_title = "课程";
        } elseif ($type == 'zy_split_live') {
            $sheet_title = "直播";
        } elseif ($type == 'zy_split_album') {
            $sheet_title = "套餐";
        } elseif ($type == 'zy_split_teacher') {
            $sheet_title = "线下课";
        }

        // 配置显示字段名称
        $xlsCell = [
            1   => ["id",              "id"],
            2   => ['uid',             '购买用户'],
            3   => ['osid',            "{$sheet_title}ID"],
            4   => ['info_title',      "{$sheet_title}名称"],
            5   => ['sum',             '购买金额'],
            6   => ['platform_sum',    '平台分成'],
            7   => ['school_name',     "{$sheet_title}所属机构"],
            8   => ['school_sum',      "{$sheet_title}所属机构分成"],
            9   => ['teacher',         '讲师名称'],
            10  => ['teacher_sum',     '讲师分成'],
            11  => ['mount_id',        '挂载机构ID'],
            12  => ['mount_sum',       '挂载机构分成'],
            13  => ['share_uname',     '分享者名称'],
            14  => ['share_sum',       '分享者分成'],
            15  => ['distribution_sum','分销明细'],
            16  => ['ctime',           '生成时间'],
            17  => ['ltime',           '最后操作时间'],
            18  => ['note',            '备注'],
            19  => ['mhm_id',          '订单所属机构ID'],
        ];
        if ($type == 'zy_split_album') {
            unset($xlsCell[9], $xlsCell[10], $xlsCell[11], $xlsCell[12], $xlsCell[13], $xlsCell[14]);
        } elseif ($type == 'zy_split_teacher') {
            unset($xlsCell[11], $xlsCell[12]);
        }

        if (OPEN_SCHOOL) {// 多机构
            $school_sum = number_format(array_sum(array_column($listData, 'school_sum')), 2);
            $mount_sum  = number_format(array_sum(array_column($listData, 'mount_sum')), 2);
        } else {//单机构
            unset($xlsCell['school_sum'], $xlsCell['school_name']);
        }

        $platform_sum = floatval(array_sum(array_column($listData, 'platform_sum')));
        $relation_sum = floatval(array_sum(array_column($listData, 'relation_sum')));
        //计算平台分成结果
        $platform_sum = number_format(($platform_sum*100 - $relation_sum*100)/100, 2);
        $relation_sum = number_format($relation_sum, 2);

        $sum         = number_format(array_sum(array_column($listData, 'sum')), 2);
        $teacher_sum = number_format(array_sum(array_column($listData, 'school_teacher_sum')), 2);
        $share_sum   = number_format(array_sum(array_column($listData, 'share_sum')), 2);
        $xlsData     = [];
        $xlsData     = [];
        foreach ($listData as $val) {
            if ($type == 'zy_split_course') {
                $info_title = M('zy_video')->where('id = ' . $val['vid'])->getField('video_title');
                $osid       = $val['vid'];
            } elseif ($type == 'zy_split_live') {
                $info_title = M('zy_video')->where('id = ' . $val['lid'])->getField('video_title');
                $osid       = $val['lid'];
            } elseif ($type == 'zy_split_album') {
                $info_title = M('album')->where('id = ' . $val['aid'])->getField('album_title');
                $osid       = $val['aid'];
            } elseif ($type == 'zy_split_teacher') {
                $info_title = M('zy_teacher_course')->where('course_id = ' . $val['vid'])->getField('course_name');
                $osid       = $val['vid'];
            }

            //显示用户分销明细
            if($val['relation_percent']){
                $balance_flow = $this->getPlatform($val['uid'],$val['relation_sum'],$val['relation_percent']);
                if($balance_flow){
                    $notes = '';
                    foreach ($balance_flow as $value) {
                        $uid = getUserName($value['uid']);
                        $notes .= $uid.'(￥'.$value['num'].')<br/>';
                    }
                    $val['distribution_sum'] = $notes;
                }
            }

            $item = [
                "id"                 => $val['id'],
                'uid'                => getUserName($val['uid']),
                'osid'               => $osid,
                'info_title'         => $info_title,
                'sum'                => '￥' . $val['sum'],
                'platform_sum'       => '￥' . ($val['platform_sum'] - $val['relation_sum']),
                'school_name'        => D('School', 'school')->getSchooldTitleByUid($val['sid']),
                'school_sum'         => '￥' . $val['school_sum'],
                'teacher'            => getUserName($val['st_id']),
                'teacher_sum'        => '￥' . $val['school_teacher_sum'],
                'mount_id'           => $val['mount_id'],
                'mount_sum'          => '￥' . $val['mount_sum'],
                'share_uname'        => getUserName($val['share_id']),
                'share_sum'          => '￥' . $val['share_sum'],
                'distribution_sum'   => $val['distribution_sum'],
                'ctime'              => date('Y-m-d H:i', $val["ctime"]),
                'ltime'              => date('Y-m-d H:i', $val["ltime"]),
                'note'               => $val['note'],
                'mhm_id'             => $val['mhm_id'],
            ];

            if ($type == 'zy_split_album') {
                unset($item['teacher'], $item['teacher_sum'], $item['mount_id'], $item['mount_sum'], $item['share_uname'], $item['share_sum']);
            } elseif ($type == 'zy_split_teacher') {
                unset($item['mount_id'], $item['mount_sum']);
            }

            array_push($xlsData, $item);
        }
        unset($listData);
        // 追加统计
        $count_sum = [
            "id"                 => '总计',
            'uid'                => null,
            'osid'               => null,
            'info_title'         => null,
            'sum'                => '￥' . $sum,
            'platform_sum'       => '￥' . $platform_sum,
            'school_name'        => null,
            'school_sum'         => '￥' . $school_sum,
            'teacher'            => null,
            'teacher_sum'        => '￥' . $teacher_sum,
            'mount_id'           => null,
            'mount_sum'          => '￥' . $mount_sum,
            'share_uname'        => null,
            'share_sum'          => '￥' . $share_sum,
            'distribution_sum'   => '￥' . $relation_sum,
            'ctime'              => null,
            'ltime'              => null,
            'note'               => null,
            'mhm_id'             => null,
        ];
        if ($type == 'zy_split_album') {
                unset($count_sum['teacher'], $count_sum['teacher_sum'], $count_sum['mount_id'], $count_sum['mount_sum'], $count_sum['share_uname'], $count_sum['share_sum']);
            } elseif ($type == 'zy_split_teacher') {
                unset($count_sum['mount_id'], $count_sum['mount_sum']);
            }
        array_push($xlsData, $count_sum);
        model('Excel')->export("{$sheet_title}分成明细导出", array_values($xlsCell), $xlsData);

    }

    public function _list($type, $map, $order, $limit)
    {
        $map['status'] = 1;
        $map['is_del'] = 0;

        //根据用户查找
        if (!empty($_POST['uid'])) {
            $_POST['uid'] = t($_POST['uid']);
            $map['uid']   = array('in', $_POST['uid']);
        }
        if (!empty($_POST['share_id'])) {
            $_POST['share_id'] = t($_POST['share_id']);
            $map['share_id']   = array('in', $_POST['share_id']);
        }
        if (isset($_POST)) {
            $_POST['sum'] && $map['sum'] = intval($_POST['sum']);
            $_POST['pid'] && $map['pid'] = intval($_POST['pid']);
            $_POST['sid'] && $map['mhm_id'] = intval($_POST['sid']);
            if (!empty($_POST['ltime1'][0]) && !empty($_POST['ltime1'][1])) {
                // 时间区间条件
                $map['ltime'] = array(
                    'BETWEEN', array(
                        strtotime($_POST['ltime1'][0]),
                        strtotime($_POST['ltime1'][1]),
                    ),
                );
            } else if (!empty($_POST['ltime1'][0])) {// 时间大于条件
                $map['ltime'] = array('GT', strtotime($_POST['ltime1'][0]));
            } elseif (!empty($_POST['ltime1'][1])) {// 时间小于条件
                $map['ltime'] = array('LT', strtotime($_POST['ltime1'][1]));
            }
            if (t($_POST['video_title'])) {
                $map['note'] = ['like', "%{$_POST['video_title']}%"];
            }
        }

        if($this->school_id){
            $map['mhm_id'] = $this->school_id;
        }

        if ($type == 'zy_split_course') {
            $_POST['vid'] && $map['vid'] = intval($_POST['vid']);
        } elseif ($type == 'zy_split_live') {
            $_POST['vid'] && $map['lid'] = intval($_POST['vid']);
        } elseif ($type == 'zy_split_classes') {
            $_POST['vid'] && $map['vid'] = intval($_POST['vid']);
        } elseif ($type == 'zy_split_album') {
            $_POST['aid'] && $map['aid'] = intval($_POST['aid']);
        } elseif ($type == 'zy_split_teacher') {
            $_POST['vid'] && $map['vid'] = intval($_POST['vid']);
        }

        $list     = M($type)->where($map)->order($order)->findPage($limit);
        $list_ids = M($type)->where($map)->order($order)->getField('id,id');
        $list_ids = implode(',', array_filter($list_ids));

        foreach ($list['data'] as $key => &$val) {
            if ($type == 'zy_split_course') {
                $url        = U('course/Video/view', array('id' => $val['vid']));
                $title_info = "未知课程";
                $info_title = M('zy_video')->where('id = ' . $val['vid'])->getField('video_title');
            } elseif ($type == 'zy_split_live') {
                $url        = U('live/Index/view', array('id' => $val['lid']));
                $title_info = "未知直播";
                $info_title = M('zy_video')->where('id = ' . $val['lid'])->getField('video_title');
            } elseif ($type == 'zy_split_classes') {
                $url        = U('course/Classes/view', array('id' => $val['vid']));
                $title_info = "未知班级";
                $info_title = M('zy_video')->where('id = ' . $val['vid'])->getField('video_title');
            } elseif ($type == 'zy_split_album') {
                $url        = U('course/Album/view', array('id' => $val['aid']));
                $title_info = "未知套餐";
                $info_title = M('album')->where('id = ' . $val['aid'])->getField('album_title');
            } elseif ($type == 'zy_split_teacher') {
                $url        = U('course/LineClass/view', array('id' => $val['vid']));
                $title_info = "未知线下课程";
                $info_title = M('zy_teacher_course')->where('course_id = ' . $val['vid'])->getField('course_name');
            }

            $info_title = mStr($info_title,7);
            $val['video_title'] = getQuickLink($url, $info_title, $title_info);
            $uid             = $val['uid'];
            $val['uid']      = getUserSpace($val['uid'], null, '_blank');
            $val['ctime']    = date('y/m/d H:i', $val["ctime"]);
            $val['ltime']    = date('y/m/d H:i', $val["ltime"]);
            $val['pid']      = getUserSpace($val['pid'], null, '_blank');
            $val['sid']      = getUserSpace($val['sid'], null, '_blank');
            $val['share_id'] = getUserSpace($val['share_id'], null, '_blank');
            $val['st_id']    = getUserSpace($val['st_id'], null, '_blank');
            $mount_sch_uid   = M('school')->where(['id'=>$val['mount_id']])->getField('uid');
            $val['mount_id'] = getUserSpace($mount_sch_uid, null, '_blank');

            if($val['relation_sum'] > 0){//判断是否有用户参与分成
                $val['platform_sum'] = ($val['platform_sum']*100 - $val['relation_sum']*100)/100;
            }

            $val['platform_sum']       = "<span style='color: red;'>￥" . (float) $val['platform_sum'] ."</span>";
            $val['ouats_ouschool_sum'] = "<span style='color: red;'>￥" . (float) $val['ouats_ouschool_sum'] . "</span>";
            $val['school_sum']         = $val['sid'] . "(<span style='color: red;'>￥" . (float) $val['school_sum'] . "</span>)";
            $val['share_sum']          = (float) $val['share_sum'] ? $val['share_id'] . "(<span style='color: red;'>￥" . (float) $val['share_sum'] . "</span>)":'';
            $val['mount_sum']          = (float) $val['mount_sum'] ? $val['mount_id'] . "(<span style='color: red;'>￥" . (float) $val['mount_sum'] . "</span>)":'';
            //显示用户分销明细
            if($val['relation_percent']){
                $balance_flow = $this->getPlatform($uid,$val['relation_sum'],$val['relation_percent']);
                if($balance_flow){
                    $notes = '';
                    foreach ($balance_flow as $value) {
                        $uid = getUserSpace($value['uid'], null, '_blank');
                        $notes .= $uid.'(<span style="color: red;">￥'.$value['num'].'</span>)<br/>';
                    }
                    $val['distribution_sum'] = $notes;
                }
            }

            $val['school_teacher_sum'] = $val['st_id'] . "(<span style='color: red;'>￥" . (float) $val['school_teacher_sum'] . "</span>)";
            $val['note'] = "<span title='".$val['note']."'>".mStr($val['note'],10)."</span>";
        }
        unset($val);
        $list['list_ids'] = $list_ids;
        return $list;
    }

    //分销金额计算
    public function getPlatform($uid,$relation_sum,$relation_percent)
    {
        //判断是否有用户参与分成
        $user = model('User')->findSubordinateInfo($uid, 'uid', 'up');
        if(!$user){
            return [];
        }

        //判断是否有分成记录
        $balance_flow = [];
        if($user[0]['child'][0]['uid']){
            $balance_flow[0]['uid'] = $user[0]['uid'];
            $balance_flow[1]['uid'] = $user[0]['child'][0]['uid'];
        }else{
            $balance_flow[0]['uid'] = $user[0]['uid'];
        }

        if(count($balance_flow[1]) == 1){
            list($a,$b)=explode(':',$relation_percent);
            $first = $relation_sum*($a/($a+$b));
            foreach ($balance_flow as $key => $value) {
                if($key == 0){
                    $balance_flow[$key]['num'] = $first;
                }else{
                    $balance_flow[$key]['num'] = $relation_sum-$first;
                }
            }
        }else{
            $balance_flow[0]['num'] = $relation_sum;
        }

        return $balance_flow ?: [];

    }

    /**
     * 编辑操作
     */
    public function edit()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $_POST['balance'] = floatval($_POST['balance']);
            $_POST['frozen']  = floatval($_POST['frozen']);
            $set              = array(
                'id'      => intval($_POST['id']),
                'balance' => $_POST['balance'],
                'frozen'  => $_POST['frozen'],
            );
            $name = getUserName(M('zy_split_balance')->where('id=' . intval($_POST['id']))->getField('uid'));
            if (false !== M('zy_split_balance')->save($set)) {
                LogRecord('admin_classroom', 'editBalance', array('uname' => $name, 'balance' => $_POST['balance']), true);
                $this->success('保存成功！');
            } else {
                $this->error('保存失败！');
            }
            exit;
        }
        $_GET['id']              = intval($_GET['id']);
        $this->pageTab[]         = array('title' => '查看/修改', 'tabHash' => 'edit', 'url' => U(APP_NAME . '/' . MODULE_NAME . '/edit', array('id' => $_GET['id'], 'tabHash' => 'edit')));
        $this->pageTitle['edit'] = '用户信息查看/修改';
        $this->savePostUrl       = U(APP_NAME . '/' . MODULE_NAME . '/edit');
        $this->submitAlias       = '确 定';
        $this->pageKeyList       = array('id', 'uid', 'balance', 'frozen');
        $data                    = M('zy_split_balance')->find($_GET['id']);
        $data['uid']             = getUserSpace($data['uid'], null, '_blank');
        $this->displayConfig($data);
    }

    /**
     * 流水列表
     */
    public function flow()
    {
        $this->_flow(false);
    }

    /**
     * 用户流水列表
     */
    public function uflow()
    {
        $this->_flow(intval($_GET['uid']));
    }

    public function _flow($uid)
    {
        $this->pageKeyList            = array('id', 'uname', 'realname', 'idcard', 'catagroy', 'type', 'num', 'balance', 'rel_id', 'note', 'ctime');
        $this->pageButton[]           = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageTitle[ACTION_NAME] = $uid ? '账户流水-' . getUserName($uid) : '所有流水记录';
        if ($uid) {
            $this->pageTab[]    = array('title' => '账户流水-' . getUserName($_GET['uid']), 'tabHash' => ACTION_NAME, 'url' => U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME, array('uid' => $uid)));
            $this->pageButton[] = array('title' => '&lt;&lt;&nbsp;返回来源页', 'onclick' => "admin.pageBack()");
            $this->searchKey    = array('type', 'note', 'startTime', 'endTime');
        } else {
            $this->searchKey = array('uid', 'type', 'note', 'startTime', 'endTime');
        }

        $this->opt['type']   = array('全部', '消费', '充值', '冻结', '解冻', '冻结扣除', '分成收入');
        $this->searchPostUrl = U(APP_NAME . '/' . MODULE_NAME . '/' . ACTION_NAME, array('uid' => $uid, 'tabHash' => ACTION_NAME));

        $map = array();
        if ($uid) {
            $map['uid'] = $uid;
        } elseif (!empty($_POST['uid'])) {
            $_POST['uid'] = t($_POST['uid']);
            $map['uid']   = array('in', $_POST['uid']);
        }

        if (!empty($_POST['type']) && $_POST['type'] > 0) {
            $map['type'] = $_POST['type'] - 1;
        }
        if (!empty($_POST['note'])) {
            $map['note'] = array('like', '%' . t($_POST['note']) . '%');
        }
        //时间范围内进行查找
        if (!empty($_POST['startTime'])) {
            $map['ctime'] = array('gt', strtotime($_POST['startTime']));
        }
        if (!empty($_POST['endTime'])) {
            $map['ctime'] = array('lt', strtotime($_POST['endTime']));
        }

        $list     = D('ZySplit','classroom')->flowModel()->where($map)->order('ctime DESC,id DESC')->findPage();
        $relTypes = D('ZySplit','classroom')->getRelTypes();
        foreach ($list['data'] as $key => &$value) {
            $user        = D('user_verified')->where("uid=" . $value["uid"])->find();
            $user_group  = model('UserGroupLink')->getUserGroup($value['uid']);
            $user_group  = model('UserGroup')->getUserGroup($user_group[$value['uid']]);
            $user_groups = '';
            foreach ($user_group as &$val) {
                $user_groups .= $val['user_group_name'] . '<br/>';
            }
            unset($val);
            $value['realname'] = $user["realname"];
            $value['idcard']   = $user["idcard"];
            $value['catagroy'] = $user_groups;
            $value['uname']    = getUserSpace($value['uid'], null, '_blank');
            switch ($value['type']) {
                case 0:
                    $value['type'] = "扣除";
                    break;
                case 1:
                    $value['type'] = "增加";
                    break;
                case 2:
                    $value['type'] = "冻结";
                    break;
                case 3:
                    $value['type'] = "解冻";
                    break;
                case 4:
                    $value['type'] = "冻结扣除";
                    break;
                case 5:
                    $value['type'] = "分成收入";
                    break;
            }
            if ($value['ctime'] == 0) {
                $value['ctime'] = '-';
            } else {
                $value['ctime'] = date('Y-m-d H:i:s', $value['ctime']);
            }

            $value['num']     = '<span style=color:red>￥' . $value['num'] . '</span>';
            $value['balance'] = '<span style=color:green>￥' . $value['balance'] . '</span>';
            $value['rel_id']  = $value['rel_id'] > 0 ? $value['rel_id'] : '-';
            if (isset($relTypes[$value['rel_type']]) && $value['rel_id'] > 0) {
                $value['rel_id'] = $relTypes[$value['rel_type']] . '-ID:' . $value['rel_id'];
            }
        }
        unset($value);
        $this->displayList($list);
    }

    /**
     * 导出
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function export()
    {
        $this->pageKeyList = ['type','id_section'];
        if ($this->open_school) {
            array_splice($this->pageKeyList, 0, 0, ['sid']);
            $school    = D('School', 'school')->getAllSchol('', 'id,title');
            $school[0] = '全部';
            ksort($school);
            $this->opt['sid'] = $school;
        }
        $this->opt['type'] = ['split_course' => '点播分成', 'split_album' => '套餐分成', 'split_live' => '直播分成', 'split_teacher' => '线下课分成'];
        $this->savePostUrl = U('classroom/AdminSplit/doExport');
        $this->submitAlias = '导出';
        $this->displayConfig(['status' => -1]);
    }

    /**
     * 处理导出
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-07-10
     * @return   [type]                         [description]
     */
    public function doExport()
    {
        if (!$_POST) {
            header('HTTP/1.1 401 Unauthorized');
            header('status: 401 Unauthorized');
        }

        $map = [];
        (isset($_POST['sid']) && $_POST['sid'] != 0) && $map['sid'] = intval($_POST['sid']);
        if (OPEN_SCHOOL && $this->school_id > 0) {
            $map['mhm_id'] = $this->school_id;
        }
        //id区间
        (isset($_POST['id_section']) && $_POST['id_section'] != 0) && $id  = t($_POST['id_section']);
        $ids = explode(',',$id);
        if(count($ids) == 2 && $ids[1] - $ids[0] <= 5000){
            $map['id'] = ['between',[$ids[0],$ids[1]]];
        }else if(count($ids) == 1 || $ids[1] - $ids[0] > 5000){
            $map['id'] = ['between',[$ids[0],$ids[0]+5000]];
        }

        $map['type'] = $_POST['type'];

        $this->splitExport($map);

    }

}
