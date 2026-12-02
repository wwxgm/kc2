<?php
namespace App\home\Lib\Action;

use App\home\Lib\Action\UserAction;

class HomeAction extends UserAction
{
    /**get
     * 初始化
     * @return void
     */
    public function _initialize()
    {
        $this->assign("user_show_type", 'user');

        parent::_initialize();
    }

    /**
     * 内容管理--问答
     * @return void
     */
    public function wenda()
    {
        $mid = $this->mid;
        if (!$_GET['tab']) {
            $map['is_del'] = array('EQ', 0);
            $map['uid']    = array('EQ', $mid);

            $wddata = M('zy_wenda')->where($map)->order('ctime DESC')->findPage(9);
            foreach ($wddata['data'] as $k => &$v) {
                if ($v['mhm_id']) {
                    $doadmin = M('school')->where(['id' => $v['mhm_id']])->getField('doadmin');
                    if (false == strstr($doadmin, '.')) {
                        $v['wd_url'] = 'http://' . $doadmin . '.' . SITE_DOMAIN . '/index.php?app=school&mod=School&act=editWenda&wid=' . $v['id'];
                    } else {
                        $v['wd_url'] = '';
                    }
                } else {
                    $v['wd_url'] = (IS_HTTPS ? 'https://' : 'http://') . SITE_DOMAIN . '/index.php?app=wenda&mod=Index&act=editWenda&wid=' . $v['id'];
                }
            }
            unset($v);
        } else if ($_GET['tab'] == 1) {
            $an_map['d.is_del'] = array('EQ', 0);
            $an_map['d.uid']    = array('EQ', $mid);

            $wddata = M("zy_wenda_comment d")->join("" . C('DB_PREFIX') . "zy_wenda w ON w.id = d.wid")
                ->field('w.id,w.mhm_id,w.uid,w.wd_description,w.wd_comment_count,w.wd_comment_count,w.wd_help_count,d.uid as duid,d.description,
                d.ctime,d.id as commentid')->where($an_map)->order('ctime DESC')->findPage(9);
        }
        $this->assign("wendadata", $wddata);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html           = $this->fetch('wenda_w3g_ajax');
            $wddata['data'] = $html;
            echo json_encode($wddata);
            exit();
        }

        $this->display();
    }

    /**
     * 会员中心问题--列表处理
     * @return void
     */
    public function wenti()
    {
        $limit           = 9;
        $zyQuestionMod   = D('ZyQuestion', 'course');
        $zyCollectionMod = D('ZyCollection', 'classroom');

        if (!$_GET['tab']) {
            $map['uid']       = intval($this->mid);
            $map['parent_id'] = 0;
            $order            = 'ctime DESC';

            $wenti_data = $zyQuestionMod->where($map)->order($order)->findPage($limit);
            foreach ($wenti_data['data'] as $key => &$val) {
                $val['qst_title']       = mStr($val['qst_title'], 15);
                $val['qst_description'] = mStr($val['qst_description'], 153);
                $val['strtime']         = friendlyDate($val['ctime']);
                $val['qcount']          = $zyQuestionMod->where(array('parent_id' => array('eq', $val['id'])))->count();
                if ($val['type'] == 1 || $val['type'] == 6) {
                    $val['course_title'] = M('zy_video')->where('id=' . $val['oid'])->getField('video_title');
                }
                if ($val['type'] == 2) {
                    $val['course_title'] = M('album')->where('id=' . $val['oid'])->getField('album_title');

                }
            }
            unset($val);
            $this->assign("wenti_data", $wenti_data);
        } else if ($_GET['tab'] == 1) {
            $huif_data = $zyQuestionMod->myAnswer($limit, intval($this->mid));
            foreach ($huif_data['data'] as $key => &$val) {
                $val['wenti']['qst_title']       = mStr($val['wenti']['qst_title'], 15);
                $val['wenti']['qst_description'] = mStr($val['wenti']['qst_description'], 149);
                $val['wenti']['strtime']         = friendlyDate($val['wenti']['ctime']);
                $val['wenti']['qcount']          = $zyQuestionMod->where(array('parent_id' => array('eq', $val['wenti']['id'])))->count();
                $val['qst_title']                = mStr($val['qst_title'], 15);
                $val['qst_description']          = mStr($val['qst_description'], 31);
                $val['qcount']                   = $zyQuestionMod->where(array('parent_id' => array('eq', $val['id'])))->count();
                if ($val['type'] == 1 || $val['type'] == 6) {
                    $val['course_title'] = M('zy_video')->where('id=' . $val['oid'])->getField('video_title');
                }
                if ($val['type'] == 2) {
                    $val['course_title'] = M('album')->where('id=' . $val['oid'])->getField('album_title');
                }
            }
            unset($val);
            $this->assign("huif_data", $huif_data);
        }
        $this->display();
        // //以前的收藏的提问 好像
        // $data = $zyCollectionMod->myCollection('zy_question', $limit, intval($this->mid));
        // foreach ($data['data'] as $key => &$val) {
        //     $val['qst_title']       = mStr($val['qst_title'], 15);
        //     $val['qst_description'] = mStr($val['qst_description'], 153);
        //     $val['strtim  e']       = friendlyDate($val['ctime']);
        //     $val['qcount']          = $zyQuestionMod->where(array('parent_id' => array('eq', $val['id'])))->count();
        // }
        // unset($val);
    }

    /**
     * 会员中心笔记--列表处理
     * @return void
     */
    public function note()
    {
        $limit = 9;

        $zyNoteMod = D('ZyNote');

        $map['uid']       = intval($this->mid);
        $map['parent_id'] = 0;
        $order            = 'ctime DESC';

        $note_data = $zyNoteMod->where($map)->order($order)->findPage($limit);

        foreach ($note_data['data'] as $key => &$val) {
            $val['note_title']       = mStr($val['note_title'], 15);
            $val['note_description'] = mStr($val['note_description'], 150);
            $val['strtime']          = friendlyDate($val['ctime']);
            $val['qcount']           = $zyNoteMod->where(array('parent_id' => array('eq', $val['id'])))->count();
        }
        unset($val);
        $this->assign("note_data", $note_data);

        if ($this->isAjax() && $this->is_wap) {
            $html              = $this->fetch('note_w3g_ajax');
            $note_data['data'] = $html;
            echo json_encode($note_data);
            exit();
        }

        $this->display();
    }

    /**
     * 会员中心订单--列表处理
     * @return void
     */
    public function order()
    {
        // H5页面
        if (!$this->is_pc) {
            $limit   = 6;
            $orderby = t($_GET['orderby']);
            if ($orderby) {
                if ($orderby != 0) {
                    $map['pay_status'] = $orderby;
                }
            }
            $map['uid']    = intval($this->mid);
            $map['is_del'] = intval(0);
            $order         = 'ctime DESC';

            $table      = 'zy_order_course';
            $ordertype  = 'course';
            $check_type = 'zy_video';

            if ($_GET['ordertype'] == 'course') {
                $table = 'zy_order_course';
            } else if ($_GET['ordertype'] == 'live') {
                $ordertype  = 'live';
                $table      = 'zy_order_live';
                $check_type = 'zy_live';
            } else if ($_GET['ordertype'] == 'teacher') {
                $ordertype  = 'teacher';
                $table      = 'zy_order_teacher';
                $check_type = 'zy_line_course';
            } else if ($_GET['ordertype'] == 'album') {
                $ordertype  = 'album';
                $table      = 'zy_order_album';
                $check_type = 'zy_album';
            } else if ($_GET['ordertype'] == 'classes') {
                $ordertype  = 'classes';
                $table      = 'zy_order_classes';
                $check_type = 'zy_classes';
            } else if ($_GET['ordertype'] == 'exams') {
                $ordertype  = 'exams';
                $table      = 'exams_paper_order';
                $check_type = 'exams';
            }

            $data = M($table)->where($map)->order($order)->findPage($limit);

            if ($data['data']) {
                $data['data'] = $this->haddleData($data['data'], $table);
            }
            $this->assign("orderby", $orderby);
            $this->assign("check_type", $check_type);
            $this->assign("ordertype", $ordertype);
            $this->assign("uid", $this->mid);
            $this->assign("data", $data);
        }

        $refundConfig = model('Xdata')->get('admin_Config:refundConfig');
        $this->assign('refund_switch', $refundConfig['refund_switch']);
        $this->display();
    }

    /**
     * 会员中心订单--异步处理
     * @return void
     */
    public function getOrderlist($return = false)
    {
        $type                          = t($_GET['type']);
        $orderby                       = t($_GET['orderby']);
        $orderby && $map['pay_status'] = $orderby;

        $map['uid']    = intval($this->mid);
        $map['is_del'] = intval(0);
        // 定义table和check_type数组
        $table_arr = [
            'course'  => ['zy_order_course', 'zy_video'],
            'live'    => ['zy_order_live', 'zy_live'],
            'classes' => ['zy_order_classes', 'zy_classes'],
            'album'   => ['zy_order_album', 'zy_album'],
            'teacher' => ['zy_order_teacher', 'zy_line_course'],
            'exams'   => ['exams_paper_order', 'exams'],
        ];

        $table = $table_arr[$type][0];
        $this->assign("check_type", $table_arr[$type][1]);

        $order = 'ctime DESC';
        $size  = $this->is_pc ? 10 : 6;

        $data = M($table)->where($map)->order($order)->findPage($size);

        $this->assign('pagecount', $data['totalPages']);

        if ($data['data']) {

            $data['data'] = $this->haddleData($data['data'], $table);

            $refundConfig = model('Xdata')->get('admin_Config:refundConfig');

            $this->assign('refund_switch', $refundConfig['refund_switch']);
            $this->assign("data", $data['data']);
            $this->assign("type", $type);

            $html = $this->is_pc ? $this->fetch('order_ajax') : $this->fetch('order_w3g_ajax');
        } else {
            $html = '<div class="no-data"><img src="' . THEME_PUBLIC_URL . '/images/no-data.png" alt=""></div>';

        }
        $data['html'] = $data['html'] == null ? ' ' : $data['html'];
        $data['data'] = $html;

        if ($return) {
            return $data;
        } else {
            echo json_encode($data);
            exit();
        }
    }

    private function haddleData($data, $table)
    {
        foreach ($data as $key => &$val) {
            //折扣类型
            $discount_type = array('', '优惠券', '折扣卡', '课程卡', '系统赠送', '免费', '会员');
            if ($table == "zy_order_course") {
                //取得课程信息
                $video = M('zy_video')->where('id =' . $val['video_id'])->field("cover,video_title,t_price")->find();

                $val['cover']       = $video['cover'];
                $val['course_id']   = $val['video_id'];
                $val['video_name']  = mStr($video['video_title'], 20);
                $val['course_type'] = 1;

                if ($val['course_hour_id']) {
                    $val['course_hour_title'] = D('VideoSection', 'course')->findVideoSectionInfo($val['course_hour_id'], 'title')['title'];
                }

                $pay_params = "{$val['video_id']},zy_video";
                $pay_params .= $val['coupon_id'] > 0 ? ",{$val['coupon_id']}" : ",00";
                $pay_params .= $val['course_hour_id'] ? ",{$val['course_hour_id']}" : ",0";
                $val['pay_url'] = jiami($pay_params);

                //如果是通过套餐购买的课程显示为0元购买
                $order_album_id = M($table)->where(['id' => $val['id']])->getField('order_album_id');
                //获取原价
                $val['old_price'] = $video['t_price'];
            }
            if ($table == "zy_order_live") {
                //取得课程信息
                $live = M('zy_video')->where('id =' . $val['live_id'])->field("video_title,cover,t_price")->find();

                $val['cover']       = $live['cover'];
                $val['course_id']   = $val['live_id'];
                $val['video_name']  = mStr($live['video_title'], 20);
                $val['course_type'] = 2;

                if ($val['course_hour_id']) {
                    $val['course_hour_title'] = D('Live', 'live')->findLiveSectionInfo($val['course_hour_id'], 'subject')['subject'];
                }

                $pay_params = "{$val['live_id']},zy_live";
                $pay_params .= $val['coupon_id'] > 0 ? ",{$val['coupon_id']}" : ",00";
                $pay_params .= $val['course_hour_id'] ? ",{$val['course_hour_id']}" : ",0";

                $val['pay_url'] = jiami($pay_params);

                //如果是通过套餐购买的课程显示为0元购买
                $order_album_id = M($table)->where(['id' => $val['id']])->getField('order_album_id');
                //获取原价
                $val['old_price'] = $live['t_price'];
            }

            if ($table == "zy_order_classes") {
                $classes           = M('zy_video')->where('id =' . $val['classes_id'])->field("cover,video_title,t_price")->find();
                $val['cover']      = $classes['cover'];
                $val['course_id']  = $val['classes_id'];
                $val['video_name'] = mStr($classes['video_title'], 20);

                if ($val['course_hour_id']) {
                    $val['course_hour_title'] = D('VideoSection', 'course')->findVideoSectionInfo($val['course_hour_id'], 'title')['title'];
                }

                $pay_params = "{$val['classes_id']},zy_classes";
                $pay_params .= $val['coupon_id'] > 0 ? ",{$val['coupon_id']}" : ",00";
                $pay_params .= $val['course_hour_id'] ? ",{$val['course_hour_id']}" : ",0";
                $val['pay_url'] = jiami($pay_params);

                //获取原价
                $val['old_price'] = $classes['t_price'];
            }

            if ($order_album_id) {
                $val['price']              = '0.00';
                $val['order_album_status'] = 1;
            }

            if ($table == "zy_order_album") {
                $val['cover']       = M('album')->where('id =' . $val['album_id'])->getField('cover');
                $val['video_name']  = getAlbumNameForID($val['album_id']);
                $val['course_id']   = $val['album_id'];
                $val['course_type'] = 3;

                $pay_params = "{$val['album_id']},zy_album";
                ($val['coupon_id'] > 0) && $pay_params .= ',' . $val['coupon_id'];
                $val['pay_url'] = jiami($pay_params);
            }
            if ($table == "zy_order_teacher") {
                $video = M('zy_teacher_course')->where('course_id =' . $val['video_id'])->find();

                $val['course_id']  = $val['video_id'];
                $val['video_name'] = mStr($video['course_name'], 20);
                $val['cover']      = $video['cover'];
                $val['old_price']  = $video['course_price'];

                $pay_params = "{$val['video_id']},zy_line_course";
                ($val['coupon_id'] > 0) && $pay_params .= ',' . $val['coupon_id'];
                $val['pay_url'] = jiami($pay_params);
            }

            //通用参数
            $val['order'] = 'order,' . jiami($val['id'] . ',' . $table);

            if ($table == "exams_paper_order") {
                $video             = D('ExamsPaper', 'exams')->where('exams_paper_id=' . $val['paper_id'])->find(); //试卷信息
                $val['course_id']  = $val['paper_id'];
                $val['video_name'] = mStr($video['exams_paper_title'], 20);
                //$val['cover']      = $video['cover'];
                $val['old_price'] = $video['price'];
                $val['price']     = $val['pay_price'];
                $val['order']     = $val['pay_url']     = jiami($val['course_id'] . ',' . $table);
            }

            $val['uname']         = getUserSpace($val['uid'], null, '_blank');
            $val['discount_type'] = $val['asb_id'] ? '拼团' : $discount_type[$val['discount_type']];

            // 拼团活动状态
            if ($val['asb_id']) {
                $val['is_now_asb'] = D('ZyCourseEvents', 'classroom')->isNowEvent($val['course_type'], $val['course_id']);
                $is_create_asb     = M('zy_assemble')->where(['id' => $val['asb_id'], 'uid' => $val['uid']])->getField('id');
                $asb_type          = $is_create_asb ? 'asb_ep' : $val['asb_id'];
                $val['asb_params'] = jiami($asb_type);
            }
            // 退款有效期
            $refundConfig = model('Xdata')->get('admin_Config:refundConfig');
            $order_ptime  = time() - $val['ptime'];
            $refund_time  = $refundConfig['refund_numday'] * 86400;
            $val['refund_ptime_over'] = $order_ptime > $refund_time ? 1 : 0;
            
        }
        unset($val);
        return $data;
    }
    /**
     * 我的分享--列表处理
     * @return void
     */
    public function share()
    {
        if (!$this->is_pc) {

            $video_share = M('zy_video_share')->where(array('uid' => $this->mid))->order('ctime desc')->findPage(9);
            foreach ($video_share['data'] as $key => &$val) {
                if ($val['type'] == 0 || $val['type'] == 2) {
                    $val['title'] = M('zy_video')->where(['id' => $val['video_id']])->getField('video_title');
                }
                if ($val['type'] == 1) {
                    $val['title'] = M('album')->where(['id' => $val['video_id']])->getField('album_title');
                }
                if ($val['type'] == 3) {
                    $val['title'] = M('zy_teacher_course')->where(['course_id' => $val['video_id']])->getField('course_name');
                }
            }
            unset($val);
            $this->assign('data', $video_share);
            $data['data'] = $this->fetch('share_list');
            $this->display();
            exit;
        }

        $tab = intval($_GET['tab']);

        $tpls = array('share', 'share_money');
        if (!isset($tpls[$tab])) {
            $tab = 0;
        }

        if ($tpls[$tab] == 'share') {
            $video_share = M('zy_video_share')->where(array('uid' => $this->mid))->order('ctime desc')->findPage(10);
            foreach ($video_share['data'] as $key => &$val) {
                if ($val['type'] == 0 || $val['type'] == 2) {
                    $val['title'] = M('zy_video')->where(array('id' => $val['video_id']))->getField('video_title');
                }
                if ($val['type'] == 1) {
                    $val['title'] = M('album')->where(array('id' => $val['video_id']))->getField('album_title');
                }
                if ($val['type'] == 3) {
                    $val['title'] = M('zy_teacher_course')->where(array('course_id' => $val['video_id']))->getField('course_name');
                }
            }
            unset($val);
            $this->assign('video_share', $video_share);
        } else if ($tpls[$tab] == 'share_money') {
            $where = "share_id = {$this->mid} AND status = 1 AND is_exchange = 0";

            $course_share_price = M('zy_split_course')->where($where)->sum('share_sum');
            $live_share_price   = M('zy_split_live')->where($where)->sum('share_sum');
            $album_share_price  = M('zy_split_album')->where($where)->sum('share_sum');

            $share_price = $course_share_price + $live_share_price + $album_share_price;

            $this->assign('share_price', $share_price);
        }

        $this->assign('tab', $tab);
        $this->display($tpls[$tab]);
    }

    public function group()
    {
        $map['uid']    = $this->mid;
        $map['is_del'] = 0;

        $data = M('group')->where($map)->order('ctime desc')->findpage(9);
        foreach ($data['data'] as $key => &$val) {
            $val['logo'] = $this->logo_path_to_url($val['logo']);
            $val['cid0'] = M('group_category')->where('id =' . $val['cid0'])->getField('title');
        }
        unset($val);
        //把数据传入模板
        $this->assign('listData', $data);
        $this->assign('group_data', $data['data']);
        $this->assign('mid', $this->mid);
        $this->display();
    }

    /**
     * 异步加载我购买的课程
     * @return void
     */
    public function getcgroup()
    {
        $map['uid']    = $this->mid;
        $map['is_del'] = 0;

        $data = M('group')->where($map)->order('ctime desc')->findpage(9);
        foreach ($data['data'] as $key => &$val) {
            $val['cid0'] = M('group_category')->where('id =' . $val['cid0'])->getField('title');
        }
        unset($val);
        //把数据传入模板
        $this->assign('data', $data['data']);
        //取得数据
        $data['data'] = $this->fetch('_mygroup');
        echo json_encode($data);
        exit;
    }

    /**
     * 异步完成我的约课
     * @return void
     */
    public function delgroup()
    {
        $res = M("group")->where("id=" . intval($_POST["id"]))->data(array("is_del" => 1))->save();

        if ($res) {
            $credit = M('credit_setting')->where(array('id' => 44, 'is_open' => 1))->field('id,name,score,count')->find();
            if ($credit['score'] < 0) {
                $dtype = 7;
                $note  = '解散小组扣除的积分';
            }
            model('Credit')->addUserCreditRule($this->mid, $dtype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

            exit(json_encode(array('status' => '1', 'info' => '删除成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '删除失败')));
        }
    }

    public function getshare()
    {

        if ($_GET['type'] != 'income') {

            $data = M('zy_video_share')->where(array('uid' => $this->mid))->order('ctime desc')->findPage(9);
            foreach ($data['data'] as $key => &$val) {
                if ($val['type'] == 0 || $val['type'] == 2) {
                    $val['title'] = M('zy_video')->where(array('id' => $val['video_id']))->getField('video_title');
                }
                if ($val['type'] == 1) {
                    $val['title'] = M('album')->where(array('id' => $val['video_id']))->getField('album_title');
                }
            }
            unset($val);
            $this->assign('data', $data);
            $data['data'] = $this->fetch('share_list');
            echo json_encode($data);
            exit();
        } else {
            $where = "share_id = {$this->mid} AND status = 1 AND is_exchange = 0";

            $course_share_price = M('zy_split_course')->where($where)->sum('share_sum');
            $live_share_price   = M('zy_split_live')->where($where)->sum('share_sum');
            $album_share_price  = M('zy_split_album')->where($where)->sum('share_sum');

            $share_price = $course_share_price + $live_share_price + $album_share_price;

            $data['share_price'] = $share_price;
            $data['income']      = 1;
            echo json_encode($data);

        }

    }

    /**
     * 会员中心我的关注--列表处理
     * @return void
     */
    public function follow()
    {
        $limit = 10;
        $order = 'ctime DESC';

        if (!$_GET['tab']) {
            $map['uid']   = intval($this->mid);
            $map['tid']   = array('gt', '0');
            $data = model('Follow')->where($map)->order($order)->findPage($limit);
            foreach ($data['data'] as $key => &$val) {
                $teacher        = D('ZyTeacher', 'classroom')->getTeacherInfo($val['tid']);
                $val['name']    = $teacher['name'];
                $val['title']   = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $teacher['title_category'])->getField('title') ?: '普通讲师';
                $val['head_id'] = $teacher['head_id'];
                $val['info']    = mStr(t($teacher['info']), 60);
                $val['strtime'] = friendlyDate($val['ctime']);
                //粉丝数
                $val['follower'] = getFollowCount(array($val['fid']))[$val['fid']]['follower'];
            }
            unset($val);
        } else if ($this->open_school && $_GET['tab'] == 1) {
            $map['uid'] = intval($this->mid);
            $map['tid'] = array('eq', '0');
            $data       = model('Follow')->where($map)->order($order)->findPage($limit);
            foreach ($data['data'] as &$rs) {
                $rs['user'] = model('User')->getUserInfo($rs['fid']);
                //粉丝数
                $rs['follower'] = getFollowCount(array($rs['fid']))[$rs['fid']]['follower'];
            }
            unset($rs); 
        }
        $this->assign("data", $data);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html         = $this->fetch('follow_w3g_ajax');
            $data['data'] = $html;
            echo json_encode($data);
            exit();
        }

        $this->display();
    }

    public function collect()
    {
        $limit = 9;

        $map['uid'] = $this->mid;
        if (!$_GET['tab']) {
            $map['source_table_name'] = "zy_topic";
            $data = M('zy_collection')->where($map)->findPage($limit);
            foreach ($data['data'] as $key => &$val) {
                $topic                = M('zy_topic')->where('id = ' . $val['source_id'])->field('title,`desc`,dateline,image')->find();
                $val['topictitle']    = mStr($topic['title'], 18);
                $val['topicdesc']     = mStr($topic['desc'], 18);
                $val['dateline']      = $topic['dateline'];
                $val['image']         = $topic['image'];
                $commentmap['row_id'] = $val['source_id'];
                $commentmap['table']  = 'zy_topic';
                $commentmap['is_del'] = '0';
                $val['commentcount']  = M('comment')->where($commentmap)->count();
            }
            unset($val);
        } else if ($this->open_school && $_GET['tab'] == 1) {
            $map['source_table_name'] = 'school';
            $data  = M('zy_collection')->where($map)->findPage($limit);
            foreach ($data['data'] as $key => &$val) {
                $school        = D('School', 'school')->where('id = ' . $val['source_id'])->field('id,title,doadmin,info,cover')->find();
                $val['title']  = $school['title'];
                $val['info']   = mStr($school['info'], 25);
                $val['cover']  = $school['cover'];
                $val['domain'] = getDomain($school['doadmin'], $school['id']);
            }
            unset($val);
        }
        $this->assign("data", $data);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html         = $this->fetch('collect_w3g_ajax');
            $data['data'] = $html;
            echo json_encode($data);
            exit();
        }

        $this->display();
    }

    /**
     * 会员中心学习次数--列表处理
     * @return void
     */
    public function learn()
    {
        $limit = 9;
        $uid   = intval($_GET['uid']) ? intval($_GET['uid']) : intval($this->mid);
        $time_type   = t($_GET['time']);

        //公共条件
        $map = array('uid' => $uid, 'is_del' => 0);
        //日期筛选处理
        //获取今天的时间
        $today = strtotime(date('Y-m-d', time()));
        switch ($time_type) {
            case 'today':
                //获取今天的数据
                $map['_string'] = "ctime >= " . $today;
                break;
            case 'week':
                //获取一周的数据
                $week_day = strtotime("-1 week",$today);
                $map['_string'] = "ctime >= " . $week_day . " AND ctime < " . $today;
                break;
            case 'month':
                //获取一个月的数据
                $month_day = strtotime("-1 month",$today);
                $map['_string'] = "ctime >= " . $month_day . " AND ctime < " . $today;
                break;
            case 'earlier':
                //获取一个月以前的数据
                $month_day = strtotime("-1 month",$today);
                $map['_string'] = "ctime < " . $month_day;
                break;
            default:
                break;
        }
        
        //自定义日期段查询
        if ($_GET['learn_time']) {
            $map['_string'] = "ctime >= " . strtotime($_GET['learn_time']) . " AND ctime <= " . (strtotime($_GET['learn_time']) + 86400);
        // }else{
        //     $map['_string'] = "ctime >= " . (time()-86400*3) . " AND ctime <= " . time();
        }
        $order = 'ctime DESC';

        $learn_data = M('learn_record')->where($map)->order($order)->findPage($limit);
        foreach ($learn_data['data'] as $key => &$val) {
            $video_section_info         = M('zy_video_section')->where(array('zy_video_section_id' => $val['sid']))->field('pid,title')->find();
            $val['video_chapter_title'] = M('zy_video_section')->where(array('zy_video_section_id' => $video_section_info['pid']))->getField('title');
            $val['video_section_title'] = $video_section_info['title'];
            $course_info                = D('ZyVideo', 'course')->where(['id' => $val['vid']])->field('video_title,cover')->find();
            $val['video_cover']         = $course_info['cover'];
            $val['video_title']         = $course_info['video_title'];
            $val['time']                = secondsToHour($val['time']);
            // $val['year_ctime']          = date('Y', $val['ctime']);
            // $val['month_day_ctime']     = date('m月d日', $val['ctime']);
            // $val['strtime']             = friendlyDate($val['ctime']);
            // $val['learntime']           = secondsToHour($val['learntime']);
            
            // 判断日期显示
            $now = strtotime(date('Y-m-d', $val['ctime']));
            if($key > 0){
                $old = strtotime(date('Y-m-d', $learn_data['data'][$key-1]['ctime']));
            }
            if($_GET['last_time']){
                $ltime = strtotime(date('Y-m-d', $_GET['last_time']));
            }
            if($now == $old || $now == $ltime){
                $learn_data['data'][$key]['ctime'] = $now;
                $learn_data['data'][$key]['notShow'] = 1;
            }
        }
        unset($val);
        /*$all_data = M('learn_record')->where($map)->order($order)->findAll();
        foreach ($all_data as $k => &$v) {
            $video_section_info       = M('zy_video_section')->where(array('zy_video_section_id' => $v['sid']))->field('pid,title')->find();
            $v['video_chapter_title'] = M('zy_video_section')->where(array('zy_video_section_id' => $video_section_info['pid']))->getField('title');
            $v['video_section_title'] = $video_section_info['title'];
            $course_info              = D('ZyVideo', 'course')->where(['id' => $v['vid']])->field('video_title,cover')->find();
            $v['video_cover']         = $course_info['cover'];
            $v['video_title']         = $course_info['video_title'];
            $v['year_ctime']          = date('Y', $v['ctime']);
            $v['month_day_ctime']     = date('m月d日', $v['ctime']);
            $v['time']                = secondsToHour($v['time']);
        }
        unset($v);*/

        //获取最后一条数据的创建时间
        $last_time = end($learn_data['data']);
        $this->assign("last_time", $last_time['ctime']);
        $this->assign("learn_data", $learn_data);

        if ($this->isAjax() && $this->is_wap) {
            $html               = $this->fetch('learn_w3g_ajax');
            $learn_data['data'] = $html;
            $learn_data['last_time'] = $last_time['ctime'];
            echo json_encode($learn_data);
            exit();
        }

        //判断是否为当前用户
        if ($uid != $this->mid) {
            $this->assign("not_mid", 1);
        }
        $this->display();
    }

    /**
     * 会员中心点评--列表处理
     * @return void
     */
   public function review()
    {
        $limit       = 9;
        $zyReviewMod = D('ZyReview','classroom');

        if (!$_GET['tab']) {
            $map['uid']       = intval($this->mid);
            $map['parent_id'] = 0;
            $order            = 'ctime DESC';
            $review_data = $zyReviewMod->where($map)->order($order)->findPage($limit);
            foreach ($review_data['data'] as $key => &$val) {
                $val['star']               = $val['star'] / 20;
                $val['review_description'] = mStr($val['review_description'], 150);
                $val['strtime']            = friendlyDate($val['ctime']);
                $val['qcount']             = $zyReviewMod->where(array('parent_id' => array('eq', $val['id'])))->count();

                $_map['id'] = array('eq', $val['oid']);
                //找到评论的内容
                if ($val['type'] == 1) {
                    $val['title']      = M('ZyVideo')->where($_map)->getField('video_title as title');
                    $val['video_type'] = M('ZyVideo')->where($_map)->getField('type');
                    if ($val['video_type'] == 1) {
                        $val['_src'] = U('course/Video/view', 'id=' . $val['oid']);
                    } else {
                        $val['_src'] = U('live/Index/view', 'id=' . $val['oid']);
                    }
                } else if ($val['type'] == 2) {
                    $val['title'] = M('Album')->where($_map)->getField('album_title as title');
                    $val['_src']  = U('course/Album/view', 'id=' . $val['oid']);
                } else if ($val['type'] == 3) {
                    $map_new['course_id'] = array('eq', $val['oid']);
                    $val['title']       = D('ZyLineClass', 'course')->where($map_new)->getField('course_name as title');
                    $val['_src']        = U('course/LineClass/view', 'id=' . $val['oid']);
                } else if ($val['type'] == 4) {
                    $val['title'] = M('ZyTeacher')->where($_map)->getField('name as title');
                    $val['_src']  = U('classroom/Teacher/view', 'id=' . $val['oid']);
                } else if ($val['type'] == 6) {
                    $val['title']      = M('ZyVideo')->where($_map)->getField('video_title as title');
                    $val['video_type'] = M('ZyVideo')->where($_map)->getField('type');
                    $val['_src']       = U('course/Classes/view', 'id=' . $val['oid']);
                }
                $val['title'] = mStr($val['title'], 18);
            }
            unset($val,$map);
        }else{
            $map['uid']           = intval($this->mid);
            $map['app_table']     = 'album';
            $map['to_comment_id'] = 0;
            $order                = 'ctime DESC';
            $review_data = M('zy_comment')->where($map)->order($order)->findpage($limit);
            foreach ($review_data['data'] as $key => &$val) {
                $val['type']                  = 2;
                $val['oid']                   = $val['app_id'];
                $val['review_description']    = mStr($val['to_comment'], 150);
                $map['to_comment_id'] = $val['id'];
                unset($map['uid']);
                $val['review_comment_count']  = M('zy_comment')->where($map)->count() ?: 0;

                //找到评论的套餐
                $album_title  = M('Album')->where($_map)->getField('album_title');
                $val['title'] = mStr($album_title, 18);
            }
            unset($val,$map);
        }
        $this->assign("review_data", $review_data);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html                = $this->fetch('review_w3g_ajax');
            $review_data['data'] = $html;
            echo json_encode($review_data);
            exit();
        }

        $this->display();
    }

    /**
     * 会员中心套餐--列表处理
     * @return void
     */
    public function album()
    {
        $limit = 9;
        $uid   = intval($this->mid);
        //拼接两个表名
        $atablename = C('DB_PREFIX') . 'album';

        if (!$_GET['tab']) {
            $otablename = C('DB_PREFIX') . 'zy_order_album';
            //拼接字段
            $fields = "o.uid,o.id as oid,a.*";
            //不是通过套餐购买的
            $where = "o.is_del=0 and o.uid={$uid}";

            $album_data = M('ZyOrderAlbum o')->join("{$atablename} a ON o.album_id=a.id")->where($where)->field($fields)->findPage($limit);
            foreach ($album_data['data'] as $key => &$val) {
                $val['mz_price'] = getAlbumPrice($val['id'], $this->mid);
                if ($this->open_school) {
                    $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                    $val['school_title'] = $school_info['title'];
                    $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
                }
                //计算营销数据
                $val['order_count_mark'] = $val['order_count_mark'] + $val['order_count'];
            }
            unset($val);
            $album_data['buy'] = 1;
        } else if ($_GET['tab'] == 1) {
            $ctablename = C('DB_PREFIX') . 'zy_collection';
            //拼接字段
            $c_fields = "c.uid,c.collection_id as cid,a.*";

            //拼接字段
            $c_where = "c.source_table_name = 'album' and c.uid={$uid}";

            $album_data = M('ZyCollection c')->join("{$atablename} a ON c.source_id=a.id")->where($c_where)->field($c_fields)->findPage($limit);
            foreach ($album_data['data'] as $key => &$val) {
                $val['mz_price'] = getAlbumPrice($val['id'], $this->mid);
                if ($this->open_school) {
                    $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                    $val['school_title'] = $school_info['title'];
                    $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
                }
                //计算营销数据
                $val['order_count_mark'] = $val['order_count_mark'] + $val['order_count'];
            }
            unset($val);
            $album_data['collect'] = 1;
        }
        $this->assign('album_data', $album_data);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html               = $this->fetch('album_w3g_ajax');
            $album_data['data'] = $html;
            echo json_encode($album_data);
            exit();
        }

        $this->display();
    }

    /**
     * 会员中心课程--列表处理
     * @return void
     */
    public function course()
    {
        $uid   = $this->mid;
        $limit = $this->is_wap ? 8 : 9;

        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';

        if (!$_GET['tab']) {
            $order_course = C('DB_PREFIX') . 'zy_order_course';
            //拼接字段
            $fields      = "o.learn_status,o.uid,o.id as oid,o.time_limit,v.*";
            $where       = "o.is_del=0 and o.pay_status=3 and o.uid={$uid}";
            $course_data = M('zy_order_course o')->join("{$vtablename} v ON o.video_id=v.id")->where($where)->field($fields)->findPage($limit);
            foreach ($course_data['data'] as &$val) {
                $val['mz_price']     = getPrice($val, $this->mid, true, true);
                $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
                if ($this->open_school) {
                    $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                    $val['school_title'] = $school_info['title'];
                    $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
                }
                $val['time_limit'] = ($val['time_limit'] == 0) ? "永久有效" : date('Y-m-d', $val['time_limit']) . "前有效";
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            }
            unset($val);
            $this->assign("course_data", $course_data);
        } else if ($_GET['tab'] == 'collection') {
            //拼接两个表名
            $ctablename = C('DB_PREFIX') . 'zy_collection';

            $fields = "c.uid,c.collection_id as cid,v.*";
            //拼接条件
            $c_where = "c.source_table_name='zy_video' and c.uid={$uid} and v.type=1";

            //取数据
            $course_data = M('ZyCollection c')->join("{$vtablename} v ON c.source_id=v.id")->where($c_where)->field($fields)->findPage($limit);

            //循环计算课程价格
            foreach ($course_data['data'] as $key => &$val) {
                $val['mz_price']     = getPrice($val, $this->mid, true, true);
                $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
                if ($this->open_school) {
                    $val['school_title'] = D('School', 'school')->where(['id' => $val['mhm_id']])->getField('title');
                }
                $val['money'] = $val['t_price'];
                if ($val['type'] == 2) {
                    unset($val);
                }
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            }
            unset($val);
            $this->assign("course_data", $course_data);
        }

        $this->assign("is_me", true);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html                = $this->fetch('../UserShow/course_w3g_ajax');
            $course_data['data'] = $html;
            echo json_encode($course_data);
            exit();
        }

        $this->display();
    }

    /**
     * 会员中心课程--列表处理
     * @return void
     */
    public function live()
    {
        $uid   = intval($this->mid);
        $limit = $this->is_wap ? 8 : 9;

        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';

        if (!$_GET['tab']) {
            $otablename = C('DB_PREFIX') . 'zy_order_live';

            //拼接字段
            $fields = "o.learn_status,v.uid,o.id as oid,o.live_id,o.time_limit,v.*";

            $where = "o.is_del=0 and o.pay_status=3 and o.uid={$uid}";

            $live_data = M('zy_order_live o')->join("{$vtablename} v ON o.live_id=v.id")->where($where)->field($fields)->findPage($limit);

            //循环计算课程价格
            foreach ($live_data['data'] as $key => &$val) {
                $val['mz_price'] = getPrice($val, $this->mid, true, true);
                if ($this->open_school) {
                    $school           = D('School', 'school')->where('id=' . $val['mhm_id'])->field('doadmin,title')->find();
                    $val['mhm_title'] = $school['title'];
                    $val['domain']    = getDomain($school['doadmin'], $val['mhm_id']);
                }
                $val['time_limit'] = ($val['time_limit'] == 0) ? "永久有效" : date('Y-m-d', $val['time_limit']) . "前有效";
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            }
            unset($val);
            $this->assign('live_data', $live_data);
        } else if ($_GET['tab'] == 'collection') {
            //拼接两个表名
            $ctablename = C('DB_PREFIX') . 'zy_collection';

            $fields = "c.uid,c.collection_id as cid,v.*";

            //拼接条件
            $c_where = "c.source_table_name='zy_video' and c.uid={$uid} and v.type=2";

            //取数据
            $live_data = M('ZyCollection c')->join("{$vtablename} v ON c.source_id=v.id")->where($c_where)->field($fields)->findPage($limit);
            //循环计算课程价格
            foreach ($live_data['data'] as $key => &$val) {
                $val['mz_price'] = getPrice($val, $this->mid, true, true);
                if ($this->open_school) {
                    $school           = D('School', 'school')->where('id=' . $val['mhm_id'])->field('doadmin,title')->find();
                    $val['mhm_title'] = $school['title'];
                    $val['domain']    = getDomain($school['doadmin'], $val['mhm_id']);
                }
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
                if ($val['type'] == 1) {
                    unset($val);
                }
            }
            unset($val);
            $this->assign('live_data', $live_data);
        }

        $this->assign("is_me", true);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html              = $this->fetch('../UserShow/live_w3g_ajax');
            $live_data['data'] = $html;
            echo json_encode($live_data);
            exit();
        }

        $this->display();
    }

    /**
     * 会员中心课程--线下课处理
     * @return void
     */
    public function courseLine()
    {
        $tab   = $_GET['tab'];
        $uid   = $this->mid;
        $limit = $this->is_wap ? 8 : 9;

        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_teacher_course';

        if (!$_GET['tab'] || $tab == 2 ) {
            //拼接字段
            $fields = "o.learn_status,o.uid,o.id as oid,v.*";
            $where  = "o.is_del=0 and o.pay_status=3 and o.uid={$uid}";
            $data   = M('zy_order_teacher o')->join("{$vtablename} v ON o.video_id=v.course_id")->where($where)->field($fields)->findPage($limit);

            foreach ($data['data'] as &$val) {
                $val['mz_price']     = getPrice($val, $this->mid, true, true);
                $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
                if ($this->open_school) {
                    $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                    $val['school_title'] = $school_info['title'];
                    $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
                }
                $val['time_limit'] = ($val['time_limit'] == 0) ? "永久有效" : date('Y-m-d', $val['time_limit']) . "前有效";
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
                $val['coid'] = $val['oid'];
            }
            unset($val);
        } else if ($_GET['tab'] == 'collection') {
            //拼接两个表名
            $ctablename = C('DB_PREFIX') . 'zy_collection';

            $fields = "c.uid,c.collection_id as cid,v.*";
            //拼接条件
            $c_where = "c.source_table_name='zy_teacher_course' and c.uid={$uid}";

            //取数据
            $data = M('ZyCollection c')->join("{$vtablename} v ON c.source_id=v.course_id")->where($c_where)->field($fields)->findPage($limit);

            //循环计算课程价格
            foreach ($data['data'] as $key => &$val) {
                $val['mz_price']     = getPrice($val, $this->mid, true, true);
                $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
                if ($this->open_school) {
                    $val['school_title'] = D('School', 'school')->where(['id' => $val['mhm_id']])->getField('title');
                }
                $val['money'] = $val['t_price'];
                if ($val['type'] == 2) {
                    unset($val);
                }
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
                $val['coid'] = $val['cid'];
            }
            unset($val);
        }

        $this->assign("data", $data);
        $this->assign("is_me", true);
        $this->assign('mid', $this->mid);
        $this->assign('tab', $tab);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html         = $this->fetch('courseLine_w3g_ajax');
            $data['data'] = $html;
            echo json_encode($data);
            exit();
        }

        $this->display();
        
    }

    /**
     * 会员中心课程--班级列表处理
     * @return void
     */
    public function classes()
    {
        $uid   = $this->mid;
        $limit = $this->is_wap ? 8 : 9;

        //拼接两个表名
        $vtablename = C('DB_PREFIX') . 'zy_video';

        if (!$_GET['tab']) {
            $order_course = C('DB_PREFIX') . 'zy_order_classes';
            //拼接字段
            $fields = "o.learn_status,o.uid,o.id as oid,o.time_limit,v.*";

            $where       = "o.is_del=0 and o.pay_status=3 and o.uid={$uid}";
            $course_data = M('zy_order_classes o')->join("{$vtablename} v on o.classes_id=v.id")->where($where)->field($fields)->findPage($limit);

            foreach ($course_data['data'] as &$val) {
                $val['mz_price']     = getPrice($val, $this->mid, true, true);
                $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
                if ($this->open_school) {
                    $school_info         = D('School', 'school')->where(['id' => $val['mhm_id']])->field('title,doadmin')->find();
                    $val['school_title'] = $school_info['title'];
                    $val['school_url']   = getDomain($school_info['doadmin'], $val['mhm_id']);
                }
                $val['time_limit'] = ($val['time_limit'] == 0) ? "永久有效" : date('Y-m-d', $val['time_limit']) . "前有效";
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            }
            unset($val);
            $this->assign("course_data", $course_data);
        } else if ($_GET['tab'] == 'collection') {
            //拼接两个表名
            $ctablename = C('DB_PREFIX') . 'zy_collection';

            $fields = "c.uid,c.collection_id as cid,v.*";
            //拼接条件
            $c_where = "c.source_table_name='zy_video' and c.uid={$uid} and v.type=6";

            //取数据
            $course_data = M('ZyCollection c')->join("{$vtablename} v ON c.source_id=v.id")->where($c_where)->field($fields)->findPage($limit);

            //循环计算课程价格
            foreach ($course_data['data'] as $key => &$val) {
                $val['mz_price']     = getPrice($val, $this->mid, true, true);
                $val['teacher_neme'] = M('zy_teacher')->where(['id' => $val['teacher_id']])->getField('name');
                if ($this->open_school) {
                    $val['school_title'] = D('School', 'school')->where(['id' => $val['mhm_id']])->getField('title');
                }
                $val['money'] = $val['t_price'];
                if ($val['type'] == 2) {
                    unset($val);
                }
                //计算营销数据
                $val['video_order_count_mark'] = $val['video_order_count_mark'] + $val['video_order_count'];
            }
            unset($val);
            $this->assign("course_data", $course_data);
        }

        $this->assign("is_me", true);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html                = $this->fetch('../UserShow/classes_w3g_ajax');
            $course_data['data'] = $html;
            echo json_encode($course_data);
            exit();
        }

        $this->display();
    }

    /**
     * 会员中心课程--约课(教师)
     * @return void
     */
    public function teacher_course()
    {
        $limit      = 9;
        $tid        = M("zy_teacher")->where("uid=" . $this->mid)->getField('id');
        $map['tid'] = $tid;
        if ($_GET['ordertype'] == 1) {
            $map['pay_status']   = 3;
            $map['learn_status'] = ['neq', 2];
        } else if ($_GET['ordertype'] == 2) {
            $map['learn_status'] = 2;
        }
        $map['is_del'] = 0;
        $data          = M('zy_order_teacher')->where($map)->findPage($limit);

        foreach ($data["data"] as $key => &$val) {
            //授课info
            $tc_data             = M('zy_teacher_course')->where('course_id =' . $val['video_id'])->field('course_name,address')->find();
            $val['course_name']  = $tc_data['course_name'];
            $val['address']      = $tc_data['address'] ?: '暂无';
            $val['student_name'] = M('user')->where('uid =' . $val['uid'])->getField('uname');
            $val['pay_status']   = "已支付";
            $u_info              = M('user')->where('uid =' . $val['uid'])->field('phone,email')->find();
            $val['phone']        = $u_info['phone'];
            $val['email']        = $u_info['email'];
        }
        unset($val);
        //把数据传入模板
        $this->assign('data', $data);

        $this->display();
    }

    /**
     * 问答中心--我的问题
     * @return void
     */
    public function getWenda()
    {
        $map           = array();
        $mid           = $this->mid;
        $map['is_del'] = array('EQ', 0);
        $map['uid']    = array('EQ', $mid);

        if ($_GET['p'] && !$_POST['type']) {
            $this->assign('p', $_GET['p']);
            $this->assign('wendatype', 'getWenda');
            $this->display('wenda');
        }

        $data = M('zy_wenda')->where($map)->order('ctime DESC')->findPage(9);
        $this->assign("data", $data['data']);
        $this->assign("wendadata", $data);
        $this->assign("type", $_POST['type']);

        if ($this->is_pc) {
            $data['data'] = $this->fetch('wenda_list');
        } else {
            $data['data'] = $this->fetch('ajax_wendaList');
        }
        echo json_encode($data);
    }

    /**
     * 问答中心--我的回答
     * @return void
     */
    public function getAnswer()
    {
        $map             = array();
        $mid             = $this->mid;
        $map['d.is_del'] = array('EQ', 0);
        $map['d.uid']    = array('EQ', $mid);

        if ($_GET['p'] && !$_POST['type']) {
            $this->assign('p', $_GET['p']);
            $this->assign('wendatype', 'getAnswer');
            $this->display('wenda');
        }

        $data = M("zy_wenda_comment d")->join("" . C('DB_PREFIX') . "zy_wenda w ON w.id = d.wid")->field('w.id,w.uid,w.wd_description,w.wd_comment_count,w.wd_help_count,d.uid as duid,d.description,d.ctime,d.id as commentid')->where($map)->findPage(9);
        $this->assign("data", $data['data']);
        $this->assign("wendadata", $data);
        $this->assign("type", $_POST['type']);

        if ($this->is_pc) {
            $data['data'] = $this->fetch('wenda_list');
        } else {
            $data['data'] = $this->fetch('ajax_wendaList');
        }
        echo json_encode($data);

    }

    /**
     * 会员中心问题--异步处理
     * @return void
     */
    public function getwentilist()
    {
        $limit           = 9;
        $type            = t($_POST['type']);
        $zyQuestionMod   = D('ZyQuestion', 'course');
        $zyCollectionMod = D('ZyCollection', 'classroom');

        if ($_GET['p'] && !$_POST['type']) {
            $this->assign('p', $_GET['p']);
            $this->display('wenti');
        }

        if ($type == 'me') {
            $map['uid']       = intval($this->mid);
            $map['parent_id'] = 0;
            $order            = 'ctime DESC';

            $data = $zyQuestionMod->where($map)->order($order)->findPage($limit);
            foreach ($data['data'] as $key => &$val) {
                $val['qst_title']       = mStr($val['qst_title'], 15);
                $val['qst_description'] = mStr($val['qst_description'], 153);
                $val['strtime']         = friendlyDate($val['ctime']);
                $val['qcount']          = $zyQuestionMod->where(array('parent_id' => $val['id']))->count();
                if ($val['type'] == 1) {
                    $val['course_title'] = M('zy_video')->where('id=' . $val['oid'])->getField('video_title');
                }
                if ($val['type'] == 2) {
                    $val['course_title'] = M('album')->where('id=' . $val['oid'])->getField('album_title');

                }
            }
            unset($val);
        } else if ($type == 'question') {
            $data = $zyQuestionMod->myAnswer($limit, intval($this->mid));

            foreach ($data['data'] as $key => &$val) {
                $val['wenti']['qst_title']       = mStr($val['wenti']['qst_title'], 15);
                $val['wenti']['qst_description'] = mStr($val['wenti']['qst_description'], 149);
                $val['wenti']['strtime']         = friendlyDate($val['wenti']['ctime']);
                $val['wenti']['qcount']          = $zyQuestionMod->where(['parent_id' => $val['wenti']['id']])->count();

                $val['qst_title']       = mStr($val['qst_title'], 15);
                $val['qst_description'] = mStr($val['qst_description'], 31);
                $val['qcount']          = $zyQuestionMod->where(array('parent_id' => $val['id']))->count();
                if ($val['type'] == 1 || $val['type'] == 6) {
                    $val['course_title'] = M('zy_video')->where('id=' . $val['oid'])->getField('video_title');
                }
                if ($val['type'] == 2) {
                    $val['course_title'] = M('album')->where('id=' . $val['oid'])->getField('album_title');
                }
            }
            unset($val);
        } else if ($type == 'collect') {
            $data = $zyCollectionMod->myCollection('zy_question', $limit, intval($this->mid));
            foreach ($data['data'] as $key => &$val) {
                $val['qst_title']       = mStr($val['qst_title'], 15);
                $val['qst_description'] = mStr($val['qst_description'], 153);
                $val['strtim  e']       = friendlyDate($val['ctime']);
                $val['qcount']          = $zyQuestionMod->where(array('parent_id' => $val['id']))->count();
            }
            unset($val);
        }
        $this->assign("data", $data['data']);
        $this->assign("wentidata", $data);
        $this->assign("type", $type);

        if ($this->is_pc) {
            $data['data'] = $this->fetch('wenti_list');
        } else {
            $data['data'] = $this->fetch('ajax_wentiList');
        }
        echo json_encode($data);
        exit;
    }

    /**
     *操作订单
     */
    public function operatOrder()
    {

        $ordertype = $_POST['ordertype'];
        if ($ordertype) {
            if ($ordertype == 'course') {
                $table = "zy_order_course";

            } elseif ($ordertype == 'album') {
                $table = "zy_order_album";

            } elseif ($ordertype == 'teacher') {
                $table = "zy_order_teacher";

            } elseif ($ordertype == 'live') {
                $table = "zy_order_live";
            } elseif ($ordertype == 'connum') {
                $table = "zy_order_concurrent";
            }
        }
        $id   = intval($_POST['order_id']);
        $type = t($_POST['type']);
        if (!$id) {
            $this->ajaxReturn(null, "参数错误", 0);
        }

        if ($type == 'cancel') {
            $data['pay_status'] = 2;
            $info               = '取消付款';
        }
        if ($type == 'del') {
            $data['is_del'] = 1;
            $info           = '删除订单';
        }
        if ($type == 'refund') {
            $data['pay_status'] = 4;
            $info               = '申请退款已提交，';
        }

        $res = M($table)->where(array('id' => $id))->save($data);
        if ($res) {
            $info = $info . "成功";
            if ($type == 'refund') {
                $info .= "请等待审核";
            }
            $this->ajaxReturn(null, $info, 1);
        } else {
            $this->ajaxReturn(null, $info . "失败", 0);
        }
    }

    /**
     * 会员中心我的关注--异步处理
     * @return void
     */
    public function getFollowlist()
    {
        $limit = 40;
        $type  = t($_POST['type']);
        if ($type == 'me') {
            $map['uid'] = intval($this->mid);
            $map['tid'] = array(gt, '0');
            $order      = 'ctime DESC';
            $data       = model('Follow')->where($map)->order($order)->findPage($limit);
            foreach ($data['data'] as $key => &$val) {
                $teacher        = D('ZyTeacher', 'classroom')->getTeacherInfo($val['tid']);
                $val['name']    = $teacher['name'];
                $val['title']   = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $teacher['title_category'])->getField('title') ?: '普通讲师';
                $val['head_id'] = $teacher['head_id'];
                $val['info']    = mStr(t($teacher['info']), 60);
                $val['strtime'] = friendlyDate($val['ctime']);
            }
            unset($val);
        } else {
            $map['uid'] = intval($this->mid);
            $order      = 'ctime DESC';
            $data       = model('Follow')->where($map)->order($order)->findPage($limit);
            foreach ($data['data'] as $key => &$val) {
                if (is_school($val['fid'])) {
                    $school        = D('School', 'school')->where('uid = ' . $val['fid'])->field('id,title,doadmin,info,logo')->find();
                    $val['title']  = $school['title'];
                    $val['info']   = mStr($school['info'], 25);
                    $val['logo']   = $school['logo'];
                    $val['domain'] = getDomain($school['doadmin'], $school['id']);
                } else {
                    unset($val);
                    ksort($data['data']);
                }
            }
            unset($val);
        }
        $this->assign("data", $data['data']);
        $this->assign("type", $type);

        $data['data'] = $this->fetch('follow_list');
        echo json_encode($data);
        exit;
    }

    public function getTopiclist()
    {

        $type  = t($_POST['type']);
        $limit = 9;
        if ($type == "me") {
            $map['uid']               = $this->mid;
            $map['source_table_name'] = "zy_topic";
            $data                     = M('zy_collection')->where($map)->findPage($limit);
            foreach ($data['data'] as $key => &$val) {
                $topic_data           = M('zy_topic')->where(['id' => $val['source_id']])->field('title,desc,dateline');
                $val['topictitle']    = mStr($topic_data['title'], 18);
                $val['topicdesc']     = mStr($topic_data['desc'], 18);
                $val['dateline']      = $topic_data['dateline'];
                $commentmap['row_id'] = $val['source_id'];
                $commentmap['table']  = 'zy_topic';
                $commentmap['is_del'] = '0';
                $val['commentcount']  = M('comment')->where($commentmap)->count();
            }
            unset($val);
        } else if ($this->open_school && $type == "school") {
            $map['uid']               = $this->mid;
            $map['source_table_name'] = 'school';
            $data                     = M('zy_collection')->where($map)->findPage($limit);

            foreach ($data['data'] as $key => &$val) {
                $school        = D('School', 'school')->where('id = ' . $val['source_id'])->field('id,title,doadmin,info,logo')->find();
                $val['title']  = $school['title'];
                $val['info']   = mStr($school['info'], 25);
                $val['logo']   = $school['logo'];
                $val['domain'] = getDomain($school['doadmin'], $school['id']);
            }
            unset($val);
        } else if ($type == "teacher") {
            $map['uid']               = $this->mid;
            $map['source_table_name'] = 'zy_teacher';
            $data                     = M('zy_collection')->where($map)->findPage($limit);

            foreach ($data['data'] as $key => &$val) {
                $teacher        = M('zy_teacher')->where('id = ' . $val['source_id'])->field('id,name,title,info,head_id')->find();
                $val['tid']     = $teacher['id'];
                $val['name']    = $teacher['name'];
                $val['title']   = M('zy_teacher_title_category')->where('zy_teacher_title_category_id=' . $teacher['title_category'])->getField('title') ?: '普通讲师';
                $val['info']    = mStr($teacher['info'], 25);
                $val['head_id'] = $teacher['head_id'];
            }
            unset($val);
        }
        $this->assign("data", $data['data']);
        $this->assign("type", $type);

        $data['data'] = $this->fetch('collect_list');
        echo json_encode($data);
        exit;
    }

    /*
     *取消收藏
     */
    public function delCollect()
    {
        $map['collection_id']     = intval($_POST['id']);
        $tableName                = $_POST['tableName'];
        $map['source_table_name'] = $tableName;
        $source_id                = M('zy_collection')->where($map)->getField('source_id');
        $res                      = M('zy_collection')->where($map)->delete();
        if ($res) {
            if ($this->open_school) {
                D('School', 'school')->where(array('id' => $source_id))->setDec('collect_num');
            }
            if ($tableName == 'zy_teacher') {
                $credit = M('credit_setting')->where(array('id' => 55, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $ctype = 7;
                    $note  = '取消收藏讲师扣除的积分';
                }
            } else if ($tableName == 'school') {
                $credit = M('credit_setting')->where(array('id' => 51, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $ctype = 7;
                    $note  = '取消收藏机构扣除的积分';
                }
            }
            model('Credit')->addUserCreditRule($this->mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            echo 200;
            exit;
        } else {
            echo 500;
            exit;
        }
    }

    /**
     * 会员中心学习记录--异步处理
     * @return void
     */
    public function getlearnlist()
    {
        $limit = 9;
        $uid   = intval($this->mid);
        $map   = array('uid' => $uid, 'is_del' => 0);
        $order = 'ctime DESC';

        $data = M('learn_record')->where($map)->order($order)->findPage($limit);

        foreach ($data['data'] as $key => &$val) {
            $video_section_info         = M('zy_video_section')->where(array('zy_video_section_id' => $val['sid']))->field('pid,title')->find();
            $val['video_chapter_title'] = M('zy_video_section')->where(array('zy_video_section_id' => $video_section_info['pid']))->getField('title');
            $val['video_section_title'] = $video_section_info['title'];
            $val['video_title']         = D('ZyVideo', 'course')->getVideoTitleById($val['vid']);
            $val['strtime']             = friendlyDate($val['ctime']);
            $val['time']                = secondsToHour($val['time']);
        }
        unset($val);
        $this->assign("data", $data);
        $data['data'] = $this->fetch('learn_list');
        echo json_encode($data);
        exit;
    }

    /**
     * 异步加载我上传的课程
     * @return void
     */
    public function getupvideoslist()
    {
        $map['uid']  = $this->mid;
        $map['type'] = 1;
        $limit       = 9;
        $data        = M('zyvideo')->where($map)->findPage($limit);
        //循环计算课程价格
        foreach ($data['data'] as $key => &$val) {
            $val['money'] = $val['t_price'];
        }
        unset($val);
        //把数据传入模板
        $this->assign('data', $data['data']);
        //取得数据
        $data['data'] = $this->fetch('_video_my_upload');
        echo json_encode($data);
        exit;
    }

    /**
     * 异步加载我购买的套餐
     * @return void
     */
    public function getbuyalbumslist()
    {
        $limit = 9;
        $uid   = intval($this->mid);
        //拼接两个表名
        $atablename = C('DB_PREFIX') . 'album';
        $otablename = C('DB_PREFIX') . 'zy_order_album';
        //拼接字段
        $fields = '';
        $fields .= "o.uid,o.id as oid,";
        $fields .= "a.id,a.album_title,a.album_category,a.album_intro,a.cover, a.price";
        //不是通过套餐购买的
        $where = "o.is_del=0 and o.uid={$uid}";

        $data = M('ZyOrderAlbum o')->join("{$atablename} a ON o.album_id=a.id")->where($where)->field($fields)->findPage($limit);
        foreach ($data['data'] as $key => &$val) {
            $maps['is_del']     = 0;
            $maps['album_id']   = $val['id'];
            $maps['pay_status'] = 3;
            $val['buy_num']     = M('zy_order_album')->where($maps)->count();
        }
        unset($val);
        //把数据传入模板
        $this->assign('data', $data['data']);

        //取得数据
        $data['data'] = $this->fetch('_album_my_buy');
        echo json_encode($data);
        exit;
    }

    /**
     * 异步加载我收藏的套餐
     * @return void
     */
    public function getcollectalbumslist()
    {
        $limit = 9;
        $uid   = intval($this->mid);
        //拼接两个表名
        $atablename = C('DB_PREFIX') . 'album';
        $ctablename = C('DB_PREFIX') . 'zy_collection';
        //拼接字段
        $fields = '';
        $fields .= "c.uid,c.collection_id as cid,";
        $fields .= "a.id,a.album_title,a.album_category,a.album_intro,a.cover, a.price";
        //拼接字段
        $where = "c.source_table_name = 'album' and c.uid={$uid}";

        $data = M('ZyCollection c')->join("{$atablename} a ON c.source_id=a.id")->where($where)->field($fields)->findPage($limit);
        foreach ($data['data'] as $key => &$val) {
            $maps['is_del']     = 0;
            $maps['album_id']   = $val['id'];
            $maps['pay_status'] = 3;
            $val['buy_num']     = M('zy_order_album')->where($maps)->count();
        }
        unset($val);
        //把数据传入模板
        $this->assign('data', $data['data']);

        //取得数据
        $data['data'] = $this->fetch('_album_my_collect');
        echo json_encode($data);
        exit;
    }

    /**
     * 异步加载我的约课
     * @return void
     */
    public function getbuycourselist()
    {

        $limit      = 9;
        $map['uid'] = $this->mid;
        if ($_POST['ordertype'] == 1) {
            $map['pay_status']   = 3;
            $map['learn_status'] = ['neq', 2];
        } else if ($_POST['ordertype'] == 2) {
            $map['learn_status'] = 2;
        }
        $map['is_del'] = 0;
        $data          = M('zy_order_teacher')->where($map)->findPage($limit);
        foreach ($data["data"] as $key => &$val) {
            $val['course_name'] = M('zy_teacher_course')->where('course_id =' . $val['video_id'])->getField('course_name');
            $t_info             = M('zy_teacher')->where('id =' . $val['tid'])->field('name,uid')->find();
            $val['tname']       = $t_info['name'];
            $val['tuid']        = $t_info['uid'];
            $t_data             = M('user')->where('uid =' . $val['tuid'])->field('phone,email');
            $val['tphone']      = $t_data['phone'];
            $val['temail']      = $t_data['email'];

            /*if ($val['pay_status'] == 1) {
            $val['pay_status'] = "未支付";
            }
            if ($val['pay_status'] == 2) {
            $val['pay_status'] = "已取消";
            }
            if ($val['pay_status'] == 3) {
            $val['pay_status'] = "已支付";
            }*/
            $val['pay_status'] = "已支付";
            $u_info            = M('user')->where('uid =' . $val['uid'])->field('phone,email');
            $val['phone']      = $u_info['phone'];
            $val['email']      = $u_info['email'];

        }
        unset($val);
        //把数据传入模板
        $this->assign('data', $data);
        //取得数据
        $data['data'] = $this->fetch('_course_my');
        echo json_encode($data);
        exit;
    }

    /**
     * 异步加载我的约课(教师)
     * @return void
     */
    public function getTeachercourselist()
    {
        $limit      = 9;
        $tid        = M("zy_teacher")->where("uid=" . $this->mid)->getField('id');
        $map['tid'] = $tid;
        if ($_POST['ordertype'] == 1) {
            $map['pay_status']   = 3;
            $map['learn_status'] = ['neq', 2];
        } else if ($_POST['ordertype'] == 2) {
            $map['learn_status'] = 2;
        }
        $map['is_del'] = 0;
        $data          = M('zy_order_teacher')->where($map)->findPage($limit);

        foreach ($data["data"] as $key => &$val) {
            //授课info
            $tc_data             = M('zy_teacher_course')->where('course_id =' . $val['video_id'])->field('course_name,address')->find();
            $val['course_name']  = $tc_data['course_name'];
            $val['address']      = $tc_data['address'] ?: '暂无';

            $val['student_name'] = M('user')->where('uid =' . $val['uid'])->getField('uname');

            /*if ($val['pay_status'] == 1) {
            $val['pay_status'] = "未支付";
            }
            if ($val['pay_status'] == 2) {
            $val['pay_status'] = "已取消";
            }
            if ($val['pay_status'] == 3) {
            $val['pay_status'] = "已支付";
            }*/
            $val['pay_status'] = "已支付";
            $u_info            = M('user')->where('uid =' . $val['uid'])->field('phone,email')->find();
            $val['phone']      = $u_info['phone'];
            $val['email']      = $u_info['email'];
        }
        unset($val);
        //把数据传入模板
        $this->assign('data', $data['data']);
        //取得数据
        $data['data'] = $this->fetch('_teacher_course');
        echo json_encode($data);
        exit;
    }

    /**
     * 异步完成我的约课
     * @return void
     */
    public function delCourse()
    {
        $res = M("zy_order_course")->where("id=" . intval($_POST["id"]))->data(array("is_del" => 1))->save();
        if ($res) {
            exit(json_encode(array('status' => '1', 'info' => '删除成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '删除失败')));
        }
    }

    public function delOrder()
    {
        $type = t($_POST['type']);

        $map['id']      = t($_POST['ids']);
        $map['uid']     = $this->mid;
        $data['is_del'] = 1;
        if ($type == 'course') {
            $table = "zy_order_course";

        } elseif ($type == 'classes') {
            $table = "zy_order_classes";

        } elseif ($type == 'album') {
            $table = "zy_order_album";

        } elseif ($type == 'teacher') {
            $table = "zy_order_teacher";

        } elseif ($type == 'live') {
            $table = "zy_order_live";
        } elseif ($type == 'connum') {
            $table = "zy_order_concurrent";
        } elseif ($type == 'exams') {
            $table = "exams_paper_order";
        }
        $data = M($table)->where($map)->save($data);
        if ($data) {
            $this->mzSuccess("删除成功");
        } else {
            $this->mzError("删除失败");
        }
    }

    public function delCancel()
    {
        $type = t($_POST['type']);

        $map['id']          = t($_POST['ids']);
        $map['uid']         = $this->mid;
        $data['pay_status'] = 2;
        if ($type == 'course') {
            $table = "zy_order_course";
            $field = 'video_id';
            $type  = 1;
        } elseif ($type == 'classes') {
            $table = "zy_order_classes";
            $field = 'classes_id';
            $type  = 6;
        } elseif ($type == 'album') {
            $table = "zy_order_album";
            $field = 'album_id';
            $type  = 3;
        } elseif ($type == 'teacher') {
            $table = "zy_order_teacher";
        } elseif ($type == 'live') {
            $table = "zy_order_live";
            $field = 'live_id';
            $type  = 2;
        } elseif ($type == 'connum') {
            $table = "zy_order_concurrent";
        } elseif ($type == 'exams') {
            $table = "exams_paper_order";
        }
        $re                        = M($table)->where($map)->save($data);
        $field && $event_course_id = M($table)->where($map)->getField($field);
        $coupon_id                 = M($table)->where($map)->getField('coupon_id');
        if ($re) {
            if ($coupon_id) {
                M('coupon_user')->where(['id' => $coupon_id])->setField('status', 0);
                M($table)->where($map)->save(['coupon_id' => 0]);
            }
            // 存在活动，减少销售额
            $event_course_id && D('ZyCourseEvents', 'classroom')->dealRestCount($event_course_id, $type, 0);
            $this->mzSuccess("取消成功");
        } else {
            $this->mzError("取消失败");
        }
    }

    public function getrejectinfo()
    {

        $id   = $_POST['id'];
        $type = $_POST['type'];

        if ($type == 'zy_video') {
            $table = "zy_order_course";

        } elseif ($type == 'zy_album') {
            $table = "zy_order_album";

        } elseif ($type == 'zy_live') {
            $table = "zy_order_live";
        } elseif ($type == 'zy_line_course') {
            $table = "zy_order_teacher";
        } elseif ($type == 'zy_classes') {
            $table = "zy_order_classes";
        } elseif ($type == 'exams') {
            $table = "exams_paper_order";
        }

        $res = M($table)->where('id =' . $id)->getField('reject_info');

        if ($res) {
            $this->ajaxReturn(null, $res, 1);
        } else {
            $this->mzError("未知错误");
        }

    }

    public function withdraw()
    {
        $type               = t($_POST['type']);
        $map['id']          = t($_POST['ids']);
        $data['pay_status'] = 3;

        if ($type == 'course') {
            $table = "zy_order_course";
        } elseif ($type == 'album') {
            $table = "zy_order_album";
        } elseif ($type == 'meeting') {
            $table = "zy_order_teacher";
        } elseif ($type == 'live') {
            $table = "zy_order_live";
        } elseif ($type == 'connum') {
            $table = "zy_order_concurrent";
        } elseif ($type == 'teacher') {
            $table = "zy_order_teacher";
        } elseif ($type == 'classes') {
            $table = "zy_order_classes";
        } elseif ($type == 'exams') {
            $table = "exams_paper_order";
        }

        $data = M($table)->where($map)->save($data);

        if ($data) {
            $this->mzSuccess("取消申请成功");
        } else {
            $this->mzError("取消申请失败");
        }
    }

    /**
     * 申请退款理由窗口
     * @return void
     */
    public function refundBox()
    {
        $id   = intval($_GET['id']);
        $from = t($_GET['from']);
        $this->assign('id', $id);
        $type  = t($_GET['type']);
        $field = ',price';

        if ($type == 'course') {
            $table = "zy_order_course";
        } elseif ($type == 'album') {
            $table = "zy_order_album";
        } elseif ($type == 'live') {
            $table = "zy_order_live";
        } elseif ($type == 'teacher') {
            $table = "zy_order_teacher";
        } elseif ($type == 'classes') {
            $table = "zy_order_classes";
        } elseif ($type == 'exams') {
            $table = "exams_paper_order";
            $field = ',pay_price';
        }
        $order_info = M($table)->where(['id' => $id])->field('rel_id' . $field)->find();
        $pay_into   = M('zy_recharge')->where(['pay_pass_num' => $order_info['rel_id']])->field('pay_type,money')->find();

        if ($pay_into['pay_type'] == 'alipay') {
            $pay_type = '支付宝';
        } else if ($pay_into['pay_type'] == 'wxpay' || $pay_into['pay_type'] == 'app_wxpay') {
            $pay_type = '微信';
        } else if ($pay_into['pay_type'] == 'unionpay') {
            $pay_type = '银联';
        } else if ($pay_into['pay_type'] == 'lcnpay') {
            $pay_type = '余额';
        }
        $this->assign('price', $pay_into['money']);
        $this->assign('pay_type', $pay_type);
        $this->assign('type', $type);
        $this->assign('refundConfig', model('Xdata')->get('admin_Config:refundConfig'));
        if ($from == 'h5') {
            $this->ajaxReturn(null, $this->fetch('refundBox_w3g'));
        }
        $this->display();
    }

    /**
     * 申请退款处理
     */
    public function doApplyFR()
    {
        $refundConfig = model('Xdata')->get('admin_Config:refundConfig');

        $map['id'] = t($_POST['id']);

        $order_type = t($_POST['order_type']); //0点播1套餐2直播
        if ($order_type == 'course') {
            $data['refund_type'] = "0";
            $table               = "zy_order_course";
            $field               = ',order_album_id';
        } elseif ($order_type == 'album') {
            $data['refund_type'] = "1";
            $table               = "zy_order_album";
        } elseif ($order_type == 'live') {
            $data['refund_type'] = "2";
            $table               = "zy_order_live";
        } elseif ($order_type == 'teacher') {
            $data['refund_type'] = "3";
            $table               = "zy_order_teacher";
        } elseif ($order_type == 'exams') {
            $data['refund_type'] = "4";
            $table               = "exams_paper_order";
        } elseif ($order_type == 'classes') {
            $data['refund_type'] = "6";
            $table               = "zy_order_classes";
        }

        if (!$refundConfig['refund_switch']) {
            $this->mzError("申请退款已关闭");
        }

        $order_info = M($table)->where($map)->field('ptime,pay_status' . $field)->find();

        if ($order_type == 'course' || $order_type == 'live') {
            if ($order_info['order_album_id']) {
                $this->mzError("课程通过套餐购买，请通过套餐退款");
            }
        }

        $order_ptime = time() - $order_info['ptime'];
        $refund_time = $refundConfig['refund_numday'] * 86400;
        if ($order_ptime > $refund_time) {
            $this->mzError("该课程已超过{$refundConfig['refund_numday']}天退款有效期");
        }

        if ($order_info['pay_status'] != 3) {
            //如果该订单状态不是已经支付的状态
            if ($order_info['pay_status'] === null) {
                $this->mzError("未能获取到该订单信息");
            } elseif ($order_info['pay_status'] == 5) {
                $this->mzError("该订单已经退款");
            } elseif ($order_info['pay_status'] == 4) {
                $this->mzError("您已经申请了该订单的退款,请耐心等待处理");
            } elseif ($order_info['pay_status'] == 1) {
                $this->mzError("该订单还未支付,无法申请退款");
            } elseif ($order_info['pay_status'] == 2) {
                $this->mzError("该订单已被取消,无法申请退款");
            }
        }

        //判断退款、重新退款成功返回状态
        if (intval($_POST['status'])) {
            $this->mzSuccess("");
        }

        $data['refund_reason'] = t($_POST['refund_reason']); //退款原因
        $data['refund_note']   = t($_POST['refund_note']); //退款说明
        $data['voucher']       = t($_POST['voucher']); //退款凭证图片
        $data['order_id']      = $map['id'];
        $data['refund_status'] = 0;
        $data['ctime']         = time();

        $refund_info = M('zy_order_refund')->where(['order_id' => $data['order_id'], 'refund_type' => $data['refund_type']])->field('id,refund_status')->find();

        if ($refund_info['id']) {
            $res = M('zy_order_refund')->where(['id' => intval($refund_info['id'])])->save($data);
        } else {
            $res = M('zy_order_refund')->add($data);
        }

        if ($res) {
            $ret = M($table)->where($map)->save(['pay_status' => 4]);
            if ($ret) {
                $this->mzSuccess("申请成功");
            } else {
                M($table)->where($map)->save(['pay_status' => 3]);
                $this->mzError("申请失败");
            }
        } else {
            $this->mzError("未知错误");
        }
    }

    /**
     * 确认约课完成方法
     * @return void
     */
    public function saveFinished()
    {
        $id                  = intval($_POST['id']);
        $map['learn_status'] = t($_POST['type']);

        $res = M('zy_order_teacher')->where('id=' . $id)->save($map);
        if ($res) {
            exit(json_encode(array('status' => '1', 'info' => '确认成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '确认失败')));
        }
    }

    /**
     * 取消预约线下课方法
     * @return void
     */
    public function cancelOrder()
    {
        $id                = intval($_POST['id']);
        $map['pay_status'] = 2;

        $res = M('zy_order_teacher')->where('id=' . $id)->save($map);
        if ($res) {
            //给讲师系统消息提醒
            $vid          = M('zy_order_teacher')->where('id=' . $id)->getField('video_id');
            $video_info   = M('zy_teacher_course')->where(array('course_id' => $vid))->field('course_name,teacher_id')->find();
            $uname        = getUserName($this->mid);
            $tea['uid']   = M('zy_teacher')->where(array('id' => $video_info['teacher_id']))->getField('uid');
            $tea['title'] = "有用户取消预约你的线下课程";
            $tea['body']  = "用户" . "<a href='" . U('home/UserShow/index', array('uid' => $this->mid)) . "' target='_blank' color='#333'>“{$uname}”</a>" . "取消预约你的线下课程：" . "<a href='" . U('classroom/LineClass/view', array('id' => $vid)) . "' target='_blank'>{$video_info['course_name']}</a>";
            $tea['ctime'] = time();
            model('Notify')->sendMessage($tea);

            exit(json_encode(array('status' => '1', 'info' => '取消预约成功')));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '取消预约失败')));
        }
    }

    /**
     * 根据群组Logo的保存路径获取Logo的URL
     *
     * @param string $save_path 群组Logo的保存路径
     * @return string 群组Logo的URL. 给定路径不存在时, 返回默认的群组Logo的URL地址.
     */
    public function logo_path_to_url($save_path, $width = 186, $height = 186)
    {
        $path = getImageUrl($save_path, $width, $height, true);
        if ($save_path != 'default.png') {
            return $path;
        } else {
            return SITE_URL . '/apps/group/_static/images/default.png';
        }

    }

    /**
     * 考试
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-19
     * @return [type] [description]
     */
    public function exams()
    {
        $map['uid'] = intval($_GET['uid']) ? intval($_GET['uid']) : intval($this->mid);
        switch ($_GET['tab']) {
            case '2':
                // 考试记录
                $map['progress']   = -1;
                $map['exams_mode'] = 2;
                $list              = D("ExamsUser", 'exams')->getExamsUserPageList($map);
                break;
            case '3':
                // 错题记录
                // 进度为100%的试卷
                $map['progress'] = 100;
                // 错题数大于0
                $map['wrong_count'] = ['gt', 0];
                $map['exams_mode']  = ['in', '1,2,3'];
                $list               = D("ExamsUser", 'exams')->getExamsUserPageList($map);
                break;
            case '4':
                // 题目收藏
                $list = D("ZyCollection", 'classroom')->where(['source_table_name' => 'exams_question', 'uid' => $map['uid']])->findpage();
                if ($list['data']) {
                    $mod = D("ExamsQuestion", 'exams');
                    foreach ($list['data'] as &$val) {
                        $val['question_info'] = $mod->getQuestionById($val['source_id']);
                    }
                }
                break;
            case '5':
                // 高频练习
                $map['is_del']     = 0;
                $paper_list        = D("ExamsUser", 'exams')->getExamsHighLogs($map);
                if($paper_list){
                    //组装满足条件的试卷ID
                    $paper_ids = getSubByKey($paper_list,'exams_paper_id');

                    //查询试卷信息
                    $list               = D("ExamsPaper", 'exams')->field('exams_paper_id,exams_paper_title')->where(['exams_paper_id'=>['in',$paper_ids]])->order('update_time DESC')->findPage($limit);
                    if($list['data']){
                        foreach ($list['data'] as $key => $val) {
                            $list['data'][$key]['update_time'] = D("ExamsUser", 'exams')->where(['uid'=>$map['uid'],'exams_paper_id'=>$val['exams_paper_id'],'is_del'=>0])->order('update_time DESC')->getField('update_time');
                        }
                    }
                }
                
                break;
            default:
                // 练习记录
                $map['progress']   = -1;
                $map['exams_mode'] = ['in', '1,3,4'];
                $list              = D("ExamsUser", 'exams')->getExamsUserPageList($map);
                break;
        }
        $this->assign('list', $list);
        if (isAjax()) {
            $html = $this->fetch('exams_w3g_ajax');
            echo json_encode(['status' => 1, 'data' => ['html' => $html]]);exit;
        }

        $this->display();
    }

    /**
     * 证书查询
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @return   [type]                         [description]
     */
    public function querycert()
    {
        //是否查看详情
        if ($_GET['cert_code']) {
            $map['e.cert_code'] = t($_GET['cert_code']);
            if (isset($_GET['uid'])) {
                $certInfo = D('ExamsCert', 'exams')->getUserCertList(intval($_GET['uid']), $map);
            } else {
                $certInfo = D('ExamsCert', 'exams')->getUserCertList($this->mid, $map);
            }

            if (!$certInfo) {
                $this->error('你未获得该证书');
            }
            $this->assign('info', $certInfo[0]);
            $this->assign('is_info', 1);

        } else {
            $list = D('ExamsCert', 'exams')->getUserCertBySearch(0, $this->mid);
            $this->assign('list', $list);
        }
        $this->display();
    }

    /**
     * 商品兑换记录
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2018-07-06
     * @return   [type]                         [description]
     */
    public function goods()
    {
        $uid   = intval($this->mid);
        $order = "ctime DESC";
        $goods = D('GoodsOrder', 'mall')->getUserGoodsList($uid, $order, 10);

        $this->assign("goods_order_data", $goods);

        //如果是ajax并且为h5访问 直接输出后边的数据
        if ($this->isAjax() && $this->is_wap) {
            $html          = $this->fetch('goods_w3g_ajax');
            $goods['data'] = $html;
            echo json_encode($goods);
            exit();
        }

        $this->display();
    }

    /**
     * 获取订单物流信息
     *
     *
     */
    public function getOrderLogistics()
    {
        $code          = t($_POST['code']);
        $order_content = D('GoodsOrder', 'mall')->getCompanyCode($code);
        if ($order_content['result'] !== false) {
            exit(json_encode(array('status' => '1', 'data' => $order_content)));
        } else {
            exit(json_encode(array('status' => '0', 'info' => '该订单暂时没有物流信息')));
        }
    }

    /**
     * 统计
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-08-21
     */
    public function statis()
    {
        $this->display();
    }
}
