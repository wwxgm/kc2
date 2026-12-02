<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 线上卡券管理
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminOnlineCardAction extends AdministratorAction
{

    protected $sid = 1;
    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->sid = $this->open_school ? D('School', 'school')->getDefaultSchol('id') : $this->school_id;
    }

/**
 * 初始化专题配置
 *
 * @return void
 */
    private function _initTabSpecial()
    {
        // Tab选项
        $this->pageTab[] = array(
            'title'   => '优惠券',
            'tabHash' => 'index',
            'url'     => U('classroom/AdminOnlineCard/index'),
        );
        $this->pageTab[] = array(
            'title'   => '打折卡',
            'tabHash' => 'discount',
            'url'     => U('classroom/AdminOnlineCard/discount'),
        );
        $this->pageTab[] = array(
            'title'   => '课程卡',
            'tabHash' => 'course',
            'url'     => U('classroom/AdminOnlineCard/course'),
        );
        !is_school($this->mid) && $this->pageTab[] = array(
            'title'   => '充值卡',
            'tabHash' => 'recharge',
            'url'     => U('classroom/AdminOnlineCard/recharge'),
        );
        !is_school($this->mid) && $this->pageTab[] = array(
            'title'   => '会员卡',
            'tabHash' => 'vipCard',
            'url'     => U('classroom/AdminOnlineCard/vipCard'),
        );
        $this->pageTab[] = array(
            'title'   => '导出',
            'tabHash' => 'export',
            'url'     => U('classroom/AdminOnlineCard/export'),
        );
    }
    /**
     * 优惠券列表
     */
    public function index()
    {
        $this->_initTabSpecial();
        $this->assign('pageTitle', '优惠券');
        //页面配置
        $id                = intval($_POST['id']);
        $sid               = intval($_POST['sid']);
        $code              = intval($_POST['code']);
        $this->pageKeyList = array('id',  'code', 'maxprice', 'price', 'exp_date', 'count', 'end_time', 'ctime', 'is_del', 'DOACTION');
        $this->searchKey   = array('id', 'code');
        if ($this->open_school && !$this->school_id) {
            array_splice($this->pageKeyList, 1, 0, ['school_title',]);
            array_splice($this->searchKey, 1, 0, ['sid']);
            $school           = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['sid'] = $school;
        }
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '禁用', 'onclick' => "admin.delCouponAll('delCoupon')");
        $this->pageButton[] = array("title" => "添加", "onclick" => "admin.addCoupon('OnlineCard','addCoupon')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delCouponCard()");

        $map = array('type' => 1, 'coupon_type' => 0);
        if (!empty($id)) {
            $map['id'] = $id;
        }

        if (!empty($sid)) {
            $map['sid'] = $sid;
        }

        if (!empty($code)) {
            $map['code'] = $code;
        }

        ($this->school_id > 0) && $map['sid'] = $this->school_id;
        $coupon                               = D('Coupon', 'classroom');
        //数据列表
        $listData = $coupon->where($map)->order('ctime DESC,id DESC')->findPage();
        $time     = time();
        foreach ($listData['data'] as $key => $val) {
            if ($val['is_del'] == 1) {
                $val['status'] = 3;
            }
            if ($val['status'] != 3 && $val['end_time'] < $time) {
                $val['status'] = 0;
                $coupon->setStatus($val['id'], 0);
            }
            if ($this->open_school) {
                $school = D('School', 'school')->where(array('id' => $val['sid']))->field('id,doadmin,title')->find();
                $url    = getDomain($school['doadmin'], $val['sid']);
                $val['school_title'] = getQuickLink($url, $school['title'], "未知机构");
            }
            //兑换人数统计
            $user_count = M('coupon_user')->where(['cid'=>$val['id']])->count();
            $remain_count = $val['count'] - $user_count;
            $val['count']  = "已发放<span style='color: red;'> ".$user_count." </span>张|未发放<span style='color: red;'> ".$remain_count." </span>张";

            $val['ctime']    = date("Y-m-d H:i:s", $val['ctime']);
            $val['end_time'] = $val['status'] == 0 ? "<span style='color: red;'>已过期</span>" : date("Y-m-d H:i:s", $val['end_time']);

            // if ($val['status'] == 3) {
            //     $val['status'] = "<span style='color: grey;'>已作废</span>";
            // } else if ($val['status'] == 1) {
            //     $val['status'] = "<span style='color: green;'>未使用</span>";
            // } else if ($val['status'] == 2) {
            //     $val['status'] = "<span style='color: blue;'>已使用</span>";
            // } else if ($val['status'] == 0) {
            //     $val['status'] = "<span style='color: red;'>已过期</span>";
            // }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'启用\',\'优惠券\');">启用</a>';
            } else {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'禁用\',\'优惠券\');">禁用</a>';
            }

            if ($val['is_del'] == 0) {
                $val['is_del'] = "<span style='color: green;'>正常</span>";
            } else if ($val['is_del'] == 1) {
                $val['is_del'] = "<span style='color: red;'>禁用</span>";
            }
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addCoupon', array('id' => $val['id'], 'tabHash' => 'revise')) . ";>修改</a>";
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addCard', array('id' => $val['id'], 'tabHash' => 'addCard')) . ";>发放</a>";
            $val['DOACTION'] .= ' | <a href="javascript:admin.delCouponCard(' . $val['id'] . ');">删除</a>';
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 添加优惠券
     * Enter description here ...
     */
    public function addCoupon()
    {
        $id = intval($_GET['id']);

        $this->_initTabSpecial();
        $_REQUEST['tabHash'] = 'addCoupon';

        if ($this->open_school) {
            $this->pageKeyList = array('sid', 'maxprice', 'price', 'exp_date', 'end_time', 'count');
            $this->notEmpty    = array('sid', 'maxprice', 'price', 'exp_date', 'end_time', 'count');
            $school            = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['sid']  = $school;
        } else {
            $this->pageKeyList = array('maxprice', 'price', 'exp_date', 'end_time', 'count');
            $this->notEmpty    = array('maxprice', 'price', 'exp_date', 'end_time', 'count');
        }

        if ($id) {
            $this->savePostUrl  = U('classroom/AdminOnlineCard/doAddCoupon', 'type=save&id=' . $id);
            $coupon             = D('Coupon', 'classroom')->where('id=' . $id)->find();
            $coupon['end_time'] = date('Y-m-d H:i:s', $coupon['end_time']);
            $this->assign('pageTitle', '修改');
            //说明是编辑
            $this->displayConfig($coupon);
        } else {
            $this->assign('pageTitle', '添加');
            $this->savePostUrl = U('classroom/AdminOnlineCard/doAddCoupon', 'type=add');
            //说明是添加
            $this->displayConfig();
        }
    }

    /**
     * 处理添加优惠券
     */
    public function doAddCoupon()
    {
        $id   = intval($_GET['id']);
        $type = t($_GET['type']);

        //要添加的数据
        //数据验证
        if ($this->open_school && empty($_POST['sid'])) {
            $this->error("请选择机构");}
        //if(empty($_POST['maxprice'])){$this->error("优惠条件不能为空");}
        if ($_POST['maxprice'] == '') {
            $this->error("优惠条件不能为空");}
        if (!is_numeric($_POST['price'])) {
            $this->error('优惠条件必须为数字');}
        if ($_POST['price'] == '') {
            $this->error("价格不能为空");}
        if (!is_numeric($_POST['price'])) {
            $this->error('价格必须为数字');}
        if ($_POST['price'] >= $_POST['maxprice']) {
            $this->error("立减价格必须小于优惠条件");}
        if ($_POST['exp_date'] == '') {
            $this->error("有效期不能为空");}
        if ($_POST['exp_date'] <= 0) {
            $this->error("有效期必须大于0");}
        if (!is_numeric($_POST['exp_date'])) {
            $this->error('有效期必须为数字');}
        if ($_POST['end_time'] == '') {
            $this->error("终止时间不能为空");}
        if (!$_POST['count']) {
            $this->error('兑换次数不能为空');}
        if (preg_match("/^[0-9]+$/", $_POST['count']) == 0) {
            $this->error('兑换次数必须为正整数');}
        if ($id) {
            $user_count = M('coupon_user')->where(['cid'=>$id])->count();
            if ($_POST['count'] < $user_count) {
                $this->error('兑换次数不能小于领取人数');
            }
        } 
        $params = array(
            'type'     => 1,
            'sid'      => $this->open_school ? intval($_POST['sid']) : $this->school_id,
            'maxprice' => t($_POST['maxprice']),
            'price'    => t($_POST['price']),
            'exp_date' => intval($_POST['exp_date']),
            'end_time' => strtotime($_POST['end_time']),
            'count'    => intval($_POST['count']),
            'ctime'    => time(),
        );

        if ($type == 'add') {
            $params['code'] = $this->create_code();
            $res            = D('Coupon', 'classroom')->add($params);
            if (!$res) {
                $this->error("添加失败！");
            }
            $this->success("添加优惠券成功!");
        } else if ($type == 'save' && $id) {
            $params['status'] = ($_POST['count'] == $user_count) ? 2 : 1;
            $res = D('Coupon', 'classroom')->where("id=$id")->save($params);
            if (!$res) {
                $this->error("修改失败！");
            }
            $this->success("修改优惠券成功!");
        }
    }

    /**
     * 打折卡列表
     */
    public function discount()
    {
        $this->_initTabSpecial();
        $this->assign('pageTitle', '打折卡');
        //页面配置
        $id                = intval($_POST['id']);
        $sid               = intval($_POST['sid']);
        $code              = intval($_POST['code']);
        $this->pageKeyList = array('id', 'code', 'discount', 'exp_date', 'count', 'end_time', 'ctime', 'is_del', 'DOACTION');
        $this->searchKey   = array('id', 'code');

        if ($this->open_school && !$this->school_id) {
            array_splice($this->pageKeyList, 1, 0, ['school_title',]);
            array_splice($this->searchKey, 1, 0, ['sid']);
            $school           = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['sid'] = $school;
        }

        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '禁用', 'onclick' => "admin.delCouponAll('delcoupon')");
        $this->pageButton[] = array("title" => "添加", "onclick" => "admin.addCoupon('OnlineCard','addDiscount')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delCouponCard()");

        $map = array('type' => 2, 'coupon_type' => 0);
        if (!empty($id)) {
            $map['id'] = $id;
        }

        if (!empty($sid)) {
            $map['sid'] = $sid;
        }

        if (!empty($code)) {
            $map['code'] = $code;
        }

        $this->school_id && $map['sid'] = $this->school_id;
        $coupon                         = D('Coupon', 'classroom');
        //数据列表
        $listData = $coupon->where($map)->order('ctime DESC,id DESC')->findPage();
        $time     = time();
        foreach ($listData['data'] as $key => $val) {
            if ($val['is_del'] == 1) {
                $val['status'] = 3;
            }
            if ($val['status'] != 3 && $val['end_time'] < $time) {
                $val['status'] = 0;
                $coupon->setStatus($val['id'], 0);
            }
            if ($this->open_school) {
                $school = D('School', 'school')->where(array('id' => $val['sid']))->field('id,doadmin,title')->find();
                $url    = getDomain($school['doadmin'], $val['sid']);
                $val['school_title'] = getQuickLink($url, $school['title'], "未知机构");
            }
            //兑换人数统计
            $user_count = M('coupon_user')->where(['cid'=>$val['id']])->count();
            $remain_count = $val['count'] - $user_count;
            $val['count']  = "已发放<span style='color: red;'> ".$user_count." </span>张|未发放<span style='color: red;'> ".$remain_count." </span>张";

            $val['ctime']    = date("Y-m-d H:i:s", $val['ctime']);
            $val['end_time'] = $val['status'] == 0 ? "<span style='color: red;'>已过期</span>" : date("Y-m-d H:i:s", $val['end_time']);

            // if ($val['status'] == 3) {
            //     $val['status'] = "<span style='color: grey;'>已作废</span>";
            // } else if ($val['status'] == 1) {
            //     $val['status'] = "<span style='color: green;'>未使用</span>";
            // } else if ($val['status'] == 2) {
            //     $val['status'] = "<span style='color: blue;'>已使用</span>";
            // } else if ($val['status'] == 0) {
            //     $val['status'] = "<span style='color: red;'>已过期</span>";
            // }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'启用\',\'打折卡\');">启用</a>';
            } else {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'禁用\',\'打折卡\');">禁用</a>';
            }

            if ($val['is_del'] == 0) {
                $val['is_del'] = "<span style='color: green;'>正常</span>";
            } else if ($val['is_del'] == 1) {
                $val['is_del'] = "<span style='color: red;'>禁用</span>";
            }
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addDiscount', array('id' => $val['id'], 'tabHash' => 'revise')) . ";>修改</a>";
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addCard', array('id' => $val['id'], 'tabHash' => 'addCard')) . ";>发放</a>";
            $val['DOACTION'] .= ' | <a href="javascript:admin.delCouponCard(' . $val['id'] . ');">删除</a>';
            $listData['data'][$key] = $val;
        }

        $this->displayList($listData);
    }

    /**
     * 添加打折卡
     * Enter description here ...
     */
    public function addDiscount()
    {
        $id = intval($_GET['id']);

        $this->_initTabSpecial();
        if ($this->open_school) {
            $this->pageKeyList = array('sid', 'discount', 'exp_date', 'end_time', 'count');
            $this->notEmpty    = array('sid', 'discount', 'exp_date', 'end_time', 'count');
            $school            = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['sid']  = $school;
        } else {
            $this->pageKeyList = array('discount', 'exp_date', 'end_time', 'count');
            $this->notEmpty    = array('discount', 'exp_date', 'end_time', 'count');
        }
        if ($id) {
            $this->savePostUrl    = U('classroom/AdminOnlineCard/doAddDiscount', 'type=save&id=' . $id);
            $discount             = D('Coupon', 'classroom')->where('id=' . $id)->find();
            $discount['end_time'] = date('Y-m-d H:i:s', $discount['end_time']);
            $this->assign('pageTitle', '修改');
            //说明是编辑
            $this->displayConfig($discount);
        } else {
            $this->savePostUrl = U('classroom/AdminOnlineCard/doAddDiscount', 'type=add');
            $this->assign('pageTitle', '添加');
            //说明是添加
            $this->displayConfig();
        }

    }

    /**
     * 处理添加打折卡
     * Enter description here ...
     */
    public function doAddDiscount()
    {
        $id   = intval($_GET['id']);
        $type = t($_GET['type']);
        //要添加的数据
        //数据验证
        if ($this->open_school && empty($_POST['sid'])) {$this->error("请选择机构");}
        if ($_POST['discount'] == '') {$this->error("折扣不能为空");}
        if ($_POST['discount'] == 0) {$this->error('折扣数不能为0');}
        $reg = '/^(([\d])(\.\d{1,2}|\.{0}))$/';
        if (!preg_match($reg, $_POST['discount'])) {
            $this->error('折扣数必须小于10');
        }
        if ($_POST['exp_date'] == '') {$this->error("有效期不能为空");}
        if ($_POST['exp_date'] <= 0) {$this->error("有效期必须大于0");}
        if (!is_numeric($_POST['exp_date'])) {$this->error('有效期必须为数字');}
        if ($_POST['end_time'] == '') {$this->error("终止时间不能为空");}
        if (!$_POST['count']) {
            $this->error('兑换次数不能为空');
        }
        if ($id) {
            $user_count = M('coupon_user')->where(['cid'=>$id])->count();
            if ($_POST['count'] < $user_count) {
                $this->error('兑换次数不能小于领取人数');
            }
        }
        
        if (preg_match("/^[0-9]+$/", $_POST['count']) == 0) {$this->error('兑换次数必须为正整数');}

        $params = array(
            'type'     => 2,
            'sid'      => $this->open_school ? intval($_POST['sid']) : $this->school_id,
            'discount' => number_format($_POST['discount'], 2, '.', ''),
            'exp_date' => intval($_POST['exp_date']),
            'end_time' => strtotime($_POST['end_time']),
            'count'    => intval($_POST['count']),
            'ctime'    => time(),
        );
        if ($type == 'add') {
            $params['code'] = $this->create_code();
            $res            = D('Coupon', 'classroom')->add($params);
            if (!$res) {
                $this->error("添加失败！");
            }

            $this->success("添加打折卡成功!");
        } else if ($type == 'save' && $id) {
            $params['status'] = ($_POST['count'] == $user_count) ? 2 : 1;
            $res = D('Coupon', 'classroom')->where("id=$id")->save($params);
            if (!$res) {
                $this->error("修改失败！");
            }

            $this->success("修改打折卡成功!");
        }
    }

    /**
     * 课程卡列表
     */
    public function course()
    {
        $this->_initTabSpecial();
        $this->assign('pageTitle', '课程卡');
        //页面配置
        $id                = intval($_POST['id']);
        $sid               = intval($_POST['sid']);
        $code              = intval($_POST['code']);
        $video_type        = intval($_POST['video_type']);
        $this->pageKeyList = array('id', 'code', 'video_type', 'video_title', 'exp_date', 'count', 'end_time', 'ctime', 'is_del', 'DOACTION');
        $this->searchKey   = array('id', 'code', 'video_type');

        if ($this->open_school && !$this->school_id) {
            array_splice($this->pageKeyList, 1, 0, ['school_title',]);
            array_splice($this->searchKey, 1, 0, ['sid']);
            $school           = D('School', 'school')->getAllSchol('', 'id,title');
            $this->opt['sid'] = $school;
        }
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '禁用', 'onclick' => "admin.delCouponAll('delCoupon')");
        $this->pageButton[] = array("title" => "添加", "onclick" => "admin.addCoupon('OnlineCard','addCourse')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delCouponCard()");

        $this->opt['video_type'] = array('1' => '点播', '2' => '直播', '3' => '套餐', '6' => '班级');
        $map                     = array('type' => 5, 'coupon_type' => 0);
        if (!empty($id)) {
            $map['id'] = $id;
        }

        if (!empty($sid)) {
            $map['sid'] = $sid;
        }

        if (!empty($code)) {
            $map['code'] = $code;
        }

        if (!empty($video_type)) {
            $map['video_type'] = $video_type;
        }

        $this->school_id && $map['sid'] = $this->school_id;
        $coupon                         = D('Coupon', 'classroom');
        //数据列表
        $listData = $coupon->where($map)->order('ctime DESC,id DESC')->findPage();
        $time     = time();
        foreach ($listData['data'] as $key => $val) {
            if ($val['is_del'] == 1) {
                $val['status'] = 3;
            }
            if ($val['status'] != 3 && $val['end_time'] < $time) {
                $val['status'] = 0;
                $coupon->setStatus($val['id'], 0);
            }
            if ($this->open_school) {
                $school = D('School', 'school')->where(array('id' => $val['sid']))->field('id,doadmin,title')->find();
                $url    = getDomain($school['doadmin'], $val['sid']);
                $val['school_title'] = getQuickLink($url, $school['title'], "未知机构");
            }
            if ($val['video_type'] == 1) {
                $val['video_title'] = M('zy_video')->where(array('id' => $val['video_id']))->getField('video_title');
                $url                = U('course/Video/view', array('id' => $val['video_id']));
            } else if ($val['video_type'] == 2) {
                $val['video_title'] = M('zy_video')->where(array('id' => $val['video_id']))->getField('video_title');
                $url                = U('live/Index/view', array('id' => $val['video_id']));
            } else if ($val['video_type'] == 3) {
                $val['video_title'] = M('album')->where(array('id' => $val['video_id']))->getField('album_title');
                $url                = U('course/Album/view', array('id' => $val['video_id']));
            } else if ($val['video_type'] == 6) {
                $val['video_title'] = M('zy_video')->where(array('id' => $val['video_id']))->getField('video_title');
                $url                = U('course/Classes/view', array('id' => $val['video_id']));
            }
            $val['video_title'] = getQuickLink($url, $val['video_title'], "未知课程");

            //兑换人数统计
            $user_count = M('coupon_user')->where(['cid'=>$val['id']])->count();
            $remain_count = $val['count'] - $user_count;
            $val['count']  = "已发放<span style='color: red;'> ".$user_count." </span>张|未发放<span style='color: red;'> ".$remain_count." </span>张";

            $val['ctime']    = date("Y-m-d H:i:s", $val['ctime']);
            $val['end_time'] = $val['status'] == 0 ? "<span style='color: red;'>已过期</span>" : date("Y-m-d H:i:s", $val['end_time']);

            $video_type_arr     = [1=>'点播', 2=>"直播", 3=>"套餐", 6=>"班级"];
            $val['video_type']  = $video_type_arr[$val['video_type']];

            // if ($val['status'] == 3) {
            //     $val['status'] = "<span style='color: grey;'>已作废</span>";
            // } else if ($val['status'] == 1) {
            //     $val['status'] = "<span style='color: green;'>未使用</span>";
            // } else if ($val['status'] == 2) {
            //     $val['status'] = "<span style='color: blue;'>已使用</span>";
            // } else if ($val['status'] == 0) {
            //     $val['status'] = "<span style='color: red;'>已过期</span>";
            // }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'启用\',\'课程卡\');">启用</a>';
            } else {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'禁用\',\'课程卡\');">禁用</a>';
            }

            if ($val['is_del'] == 0) {
                $val['is_del'] = "<span style='color: green;'>正常</span>";
            } else if ($val['is_del'] == 1) {
                $val['is_del'] = "<span style='color: red;'>禁用</span>";
            }
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addCourse', array('id' => $val['id'], 'tabHash' => 'revise')) . ";>修改</a>";
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addCard', array('id' => $val['id'], 'tabHash' => 'addCard')) . ";>发放</a>";
            $val['DOACTION'] .= ' | <a href="javascript:admin.delCouponCard(' . $val['id'] . ');">删除</a>';
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 添加课程卡
     * Enter description here ...
     */
    public function addCourse()
    {
        $id = intval($_GET['id']);

        $this->_initTabSpecial();
        if ($this->open_school) {
            $map['is_del'] = 0;
            $map['status'] = 1;
            $field         = 'id,title';
            $school        = D('School', 'school')->getAllSchol($map, $field);
            session('session_video_search_mhm_id', key($school));
            $this->assign('school', $school);
            $this->assign('mhm_id', array_keys($school)[0]);
        }
        if ($id) {
            $coupon = D('Coupon', 'classroom')->where('id=' . $id)->find();
            $coupon['end_time'] = date("Y-m-d H:i:s", $coupon['end_time']);
            session('session_video_search_mhm_id', $coupon['sid']);
            $this->assign('id', $id);
            $this->assign('pageTitle', '修改');
            $this->assign('coupon', $coupon);
            $this->assign('video', $video);
        } else {
            $this->assign('pageTitle', '添加');
        }
        $this->display();
    }

    /**
     * 添加课程卡切换机构
     * Enter description here ...
     */
    public function addCourseWidget()
    {
        // 切换机构时渲染 20190812 亓官雨树
        if( $this->isAjax() ){
            $mhm_id = $_POST['mhm_id'];
            session('session_video_search_mhm_id', $mhm_id);
        }
    }

    /**
     * 加载点播/直播/套餐数据
     */
    public function getVideoInfoList()
    {
        $video_type = intval($_POST['video_type']);
        $mhm_id     = $this->open_school ? intval($_POST['mhm_id']) : $this->school_id;

        if ($video_type == 3) {
            $where = "status=1 AND mhm_id=$mhm_id";
            $table = 'album';
        } else {
            $time  = time();
            $where = "is_del=0 AND is_activity=1 AND uctime>$time AND listingtime<$time AND type=$video_type AND mhm_id=$mhm_id";
            $table = 'zy_video';
        }
        if ($table == 'zy_video') {
            $video        = M($table)->where($where)->field('id,video_title')->findALL();
            $data['data'] = array_column($video, 'video_title', 'id');
        } else {
            $album        = M($table)->where($where)->field('id,album_title')->findALL();
            $data['data'] = array_column($album, 'album_title', 'id');
        }
        if ($data['data']) {
            $data['status'] = 1;
        } else {
            $data['status'] = 0;
        }
        echo json_encode($data);
        exit;
    }

    /**
     * 处理添加课程卡
     */
    public function doAddCourse()
    {
        $id = intval($_POST['id']);

        $params = array(
            'type'       => 5,
            'sid'        => $this->open_school ? intval($_POST['mhm_id']) : $this->school_id,
            'video_type' => intval($_POST['video_type']),
            'video_id'   => intval($_POST['video_id']),
            'exp_date'   => intval($_POST['exp_date']),
            'end_time'   => strtotime($_POST['end_time']),
            'count'      => intval($_POST['count']),
            'ctime'      => time(),
        );
        //要添加的数据

        if (!$id) {
            $params['code'] = $this->create_code();
            $res            = D('Coupon', 'classroom')->add($params);
            if (!$res) {
                $this->error("添加失败！");
            }

            $this->success("添加课程卡成功!");
        } else {
            $user_count = M('coupon_user')->where(['cid'=>$id])->count();
            if ($_POST['count'] < $user_count) {
                $this->error('兑换次数不能小于领取人数');
            }
            $params['status'] = ($_POST['count'] == $user_count) ? 2 : 1;

            $res = D('Coupon', 'classroom')->where("id=$id")->save($params);
            if (!$res) {
                $this->error("修改失败！");
            }

            $this->success("修改课程卡成功!");
        }
    }

    /**
     * 充值卡列表
     */
    public function recharge()
    {
        $this->_initTabSpecial();
        $this->assign('pageTitle', '充值卡');
        //页面配置
        $id                 = intval($_POST['id']);
        $code               = intval($_POST['code']);
        $recharge_price     = intval($_POST['recharge_price']);
        $this->pageKeyList  = array('id', 'code', 'recharge_price', 'exp_date', 'count', 'end_time', 'ctime', 'is_del', 'DOACTION');
        $this->searchKey    = array('id', 'code', 'recharge_price');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '禁用', 'onclick' => "admin.delCouponAll('delcoupon')");
        $this->pageButton[] = array("title" => "添加", "onclick" => "admin.addCoupon('OnlineCard','addRecharge')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delCouponCard()");

        $map = array('type' => 4, 'coupon_type' => 0);
        if (!empty($id)) {
            $map['id'] = $id;
        }

        if (!empty($code)) {
            $map['code'] = $code;
        }

        if (!empty($recharge_price)) {
            $map['recharge_price'] = $recharge_price;
        }

        $this->school_id && $map['sid'] = $this->school_id;
        $coupon                         = D('Coupon', 'classroom');
        //数据列表
        $listData = $coupon->where($map)->order('ctime DESC,id DESC')->findPage();
        $time     = time();
        foreach ($listData['data'] as $key => $val) {
            if ($val['is_del'] == 1) {
                $val['status'] = 3;
            }
            if ($val['status'] != 3 && $val['end_time'] < $time) {
                $val['status'] = 0;
                $coupon->setStatus($val['id'], 0);
            }
            //兑换人数统计
            $user_count = M('coupon_user')->where(['cid'=>$val['id']])->count();
            $remain_count = $val['count'] - $user_count;
            $val['count']  = "已发放<span style='color: red;'> ".$user_count." </span>张|未发放<span style='color: red;'> ".$remain_count." </span>张";

            $val['ctime']    = date("Y-m-d H:i:s", $val['ctime']);
            $val['end_time'] = $val['status'] == 0 ? "<span style='color: red;'>已过期</span>" : date("Y-m-d H:i:s", $val['end_time']);

            // if ($val['status'] == 3) {
            //     $val['status'] = "<span style='color: grey;'>已作废</span>";
            // } else if ($val['status'] == 1) {
            //     $val['status'] = "<span style='color: green;'>未使用</span>";
            // } else if ($val['status'] == 2) {
            //     $val['status'] = "<span style='color: blue;'>已使用</span>";
            // } else if ($val['status'] == 0) {
            //     $val['status'] = "<span style='color: red;'>已过期</span>";
            // }

            if ($val['is_del'] == 1) {
                $coupon->setStatus($val['id'], 3);
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'启用\',\'充值卡\');">启用</a>';
            } else {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'禁用\',\'充值卡\');">禁用</a>';
            }

            if ($val['is_del'] == 0) {
                $val['is_del'] = "<span style='color: green;'>正常</span>";
            } else if ($val['is_del'] == 1) {
                $val['is_del'] = "<span style='color: red;'>禁用</span>";
            }
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addRecharge', array('id' => $val['id'], 'tabHash' => 'revise')) . ";>修改</a>";
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addCard', array('id' => $val['id'], 'tabHash' => 'addCard')) . ";>发放</a>";
            $val['DOACTION'] .= ' | <a href="javascript:admin.delCouponCard(' . $val['id'] . ');">删除</a>';
            $listData['data'][$key] = $val;
        }

        $this->displayList($listData);
    }

    /**
     * 添加充值卡
     * Enter description here ...
     */
    public function addRecharge()
    {
        $id = intval($_GET['id']);

        $this->_initTabSpecial();
        $this->pageKeyList = array('recharge_price', 'exp_date', 'end_time', 'count');
        $this->notEmpty    = array('recharge_price', 'exp_date', 'end_time', 'count');
        if ($id) {
            $this->savePostUrl    = U('classroom/AdminOnlineCard/doAddRecharge', 'type=save&id=' . $id);
            $recharge             = D('Coupon', 'classroom')->where('id=' . $id)->find();
            $recharge['end_time'] = date('Y-m-d H:i:s', $recharge['end_time']);
            $this->assign('pageTitle', '修改');
            //说明是编辑
            $this->displayConfig($recharge);
        } else {
            $this->savePostUrl = U('classroom/AdminOnlineCard/doAddRecharge', 'type=add');
            $this->assign('pageTitle', '添加');
            //说明是添加
            $this->displayConfig();
        }
    }

    /**
     * 处理添加充值卡
     * Enter description here ...
     */
    public function doAddRecharge()
    {
        $id   = intval($_GET['id']);
        $type = t($_GET['type']);
        //要添加的数据
        //数据验证
        if ($_POST['recharge_price'] == '') {$this->error("充值面额不能为空");}
        if (!is_numeric($_POST['recharge_price'])) {$this->error('充值面额必须为数字');}
        if ($_POST['exp_date'] == '') {$this->error("有效期不能为空");}
        if ($_POST['exp_date'] <= 0) {$this->error("有效期必须大于0");}
        if (!is_numeric($_POST['exp_date'])) {$this->error('有效期必须为数字');}
        if ($_POST['end_time'] == '') {$this->error("终止时间不能为空");}
        if (!$_POST['count']) {
            $this->error('兑换次数不能为空');
        }
        if ($id) {
            $user_count = M('coupon_user')->where(['cid'=>$id])->count();
            if ($_POST['count'] < $user_count) {
                $this->error('兑换次数不能小于领取人数');
            }
        }
        if (preg_match("/^[0-9]+$/", $_POST['count']) == 0) {$this->error('兑换次数必须为正整数');}

        $params = array(
            'type'           => 4,
            'recharge_price' => t($_POST['recharge_price']),
            'exp_date'       => intval($_POST['exp_date']),
            'end_time'       => strtotime($_POST['end_time']),
            'count'          => intval($_POST['count']),
            'ctime'          => time(),
            'sid'            => 0,
        );
        if ($type == 'add') {
            $params['code'] = $this->create_code();
            $res            = D('Coupon', 'classroom')->add($params);
            if (!$res) {
                $this->error("添加失败！");
            }

            $this->success("添加充值卡成功!");
        } else if ($type == 'save' && $id) {
            $params['status'] = ($_POST['count'] == $user_count) ? 2 : 1;

            $res = D('Coupon', 'classroom')->where("id=$id")->save($params);
            if (!$res) {
                $this->error("修改失败！");
            }

            $this->success("修改充值卡成功!");
        }
    }

    /**
     * 会员卡列表
     */
    public function vipCard()
    {
        $this->_initTabSpecial();
        $this->assign('pageTitle', '会员卡');
        //页面配置
        $id                 = intval($_POST['id']);
        $code               = intval($_POST['code']);
        $vip_grade          = intval($_POST['vip_grade']);
        $this->pageKeyList  = array('id', 'code', 'vip_title', 'vip_date', 'exp_date', 'count', 'end_time', 'ctime', 'is_del', 'DOACTION');
        $this->searchKey    = array('id', 'code', 'vip_grade');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '禁用', 'onclick' => "admin.delCouponAll('delcoupon')");
        $this->pageButton[] = array("title" => "添加", "onclick" => "admin.addCoupon('OnlineCard','addVipCard')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delCouponCard()");

        $vip_title              = M('user_vip')->where('is_del=0')->field('id,title')->findAll();
        $this->opt['vip_grade'] = array_column($vip_title, 'title', 'id');

        $map = array('type' => 3, 'coupon_type' => 0);
        if (!empty($id)) {
            $map['id'] = $id;
        }

        if (!empty($code)) {
            $map['code'] = $code;
        }

        if (!empty($vip_grade)) {
            $map['vip_grade'] = $vip_grade;
        }

        $this->school_id && $map['sid'] = $this->school_id;

        $coupon = D('Coupon', 'classroom');
        //数据列表
        $listData = $coupon->where($map)->order('ctime DESC,id DESC')->findPage();
        $time     = time();
        foreach ($listData['data'] as $key => $val) {
            if ($val['is_del'] == 1) {
                $val['status'] = 3;
            }
            if ($val['status'] != 3 && $val['end_time'] < $time) {
                $val['status'] = 0;
                $coupon->setStatus($val['id'], 0);
            }
            $val['vip_title'] = M('user_vip')->where(array('id' => $val['vip_grade']))->getField('title');
            //兑换人数统计
            $user_count = M('coupon_user')->where(['cid'=>$val['id']])->count();
            $remain_count = $val['count'] - $user_count;
            $val['count']  = "已发放<span style='color: red;'> ".$user_count." </span>张|未发放<span style='color: red;'> ".$remain_count." </span>张";

            $val['ctime']     = date("Y-m-d H:i:s", $val['ctime']);
            $val['end_time']  = $val['status'] == 0 ? "<span style='color: red;'>已过期</span>" : date("Y-m-d H:i:s", $val['end_time']);

            // if ($val['status'] == 3) {
            //     $val['status'] = "<span style='color: grey;'>已作废</span>";
            // } else if ($val['status'] == 1) {
            //     $val['status'] = "<span style='color: green;'>未领取</span>";
            // } else if ($val['status'] == 2) {
            //     $val['status'] = "<span style='color: blue;'>已领取</span>";
            // } else if ($val['status'] == 0) {
            //     $val['status'] = "<span style='color: red;'>已过期</span>";
            // }

            if ($val['is_del'] == 1) {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'启用\',\'会员卡\');">启用</a>';
            } else {
                $val['DOACTION'] = '<a href="javascript:admin.mzCouponCardEdit(' . $val['id'] . ',\'closeCoupon\',\'禁用\',\'会员卡\');">禁用</a>';
            }

            if ($val['is_del'] == 0) {
                $val['is_del'] = "<span style='color: green;'>正常</span>";
            } else if ($val['is_del'] == 1) {
                $val['is_del'] = "<span style='color: red;'>禁用</span>";
            }
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addVipCard', array('id' => $val['id'], 'tabHash' => 'revise')) . ";>修改</a>";
            $val['DOACTION'] .= " | <a href=" . U('classroom/AdminOnlineCard/addCard', array('id' => $val['id'], 'tabHash' => 'addCard')) . ";>发放</a>";
            $val['DOACTION'] .= ' | <a href="javascript:admin.delCouponCard(' . $val['id'] . ');">删除</a>';
            $listData['data'][$key] = $val;
        }

        $this->displayList($listData);
    }

    /**
     * 添加会员卡
     * Enter description here ...
     */
    public function addVipCard()
    {
        $id = intval($_GET['id']);

        $this->_initTabSpecial();
        $this->pageKeyList      = array('vip_grade', 'vip_date', 'exp_date', 'end_time', 'count');
        $this->notEmpty         = array('vip_grade', 'vip_date', 'exp_date', 'end_time', 'count');
        $vipCardData            = M('user_vip')->where('is_del=0')->findAll();
        $this->opt['vip_grade'] = array_column($vipCardData, 'title', 'id');
        if ($id) {
            $this->savePostUrl = U('classroom/AdminOnlineCard/doAddVipCard', 'type=save&id=' . $id);
            $card              = D('Coupon', 'classroom')->where('id=' . $id)->find();
            $card['end_time']  = date('Y-m-d H:i:s', $card['end_time']);
            $this->assign('pageTitle', '修改');
            //说明是编辑
            $this->displayConfig($card);
        } else {
            $this->savePostUrl = U('classroom/AdminOnlineCard/doAddVipCard', 'type=add');
            $this->assign('pageTitle', '添加');
            //说明是添加
            $this->displayConfig();
        }
    }

    /**
     * 处理添加会员卡
     * Enter description here ...
     */
    public function doAddVipCard()
    {
        $id   = intval($_GET['id']);
        $type = t($_GET['type']);
        //要添加的数据
        //数据验证
        if (empty($_POST['vip_grade'])) {$this->error("请选择vip等级");}
        if ($_POST['vip_date'] == '') {$this->error("会员时限不能为空");}
        if ($_POST['exp_date'] == '') {$this->error("有效期不能为空");}
        if ($_POST['exp_date'] <= 0) {$this->error("有效期必须大于0");}
        if (!is_numeric($_POST['exp_date'])) {$this->error('有效期必须为数字');}
        if ($_POST['end_time'] == '') {$this->error("终止时间不能为空");}
        if (!$_POST['count']) {
            $this->error('兑换次数不能为空');
        }
        if ($id) {
            $user_count = M('coupon_user')->where(['cid'=>$id])->count();
            if ($_POST['count'] < $user_count) {
                $this->error('兑换次数不能小于领取人数');
            }
        }
        if (preg_match("/^[0-9]+$/", $_POST['count']) == 0) {$this->error('兑换次数必须为正整数');}

        $params = array(
            'type'      => 3,
            'sid'       => 0,
            'vip_grade' => t($_POST['vip_grade']),
            'vip_date'  => t($_POST['vip_date']),
            'exp_date'  => intval($_POST['exp_date']),
            'end_time'  => strtotime($_POST['end_time']),
            'count'     => intval($_POST['count']),
            'ctime'     => time(),
        );
        if ($type == 'add') {
            $params['code'] = $this->create_code();
            $res            = D('Coupon', 'classroom')->add($params);
            if (!$res) {
                $this->error("添加失败！");
            }

            $this->success("添加会员卡成功!");
        } else if ($type == 'save' && $id) {
            $params['status'] = ($_POST['count'] == $user_count) ? 2 : 1;
            $res = D('Coupon', 'classroom')->where("id=$id")->save($params);
            if (!$res) {
                $this->error("修改失败！");
            }

            $this->success("修改会员卡成功!");
        }
    }

    /**
     * @name 生成code方法
     *
     */
    private function create_code()
    {
        static $codeList;
        $code = date('ydis', time()) . substr(time(), -3) . mt_rand(10000, 99999);
        //检测code是否已经存在
        if (in_array($code, $codeList)) {
            return $this->create_code();
        }
        $codeList[] = $code;
        return $code;
    }
    /**
     * 禁用/启用 课程卡
     */
    public function closeCoupon()
    {
        $id = implode(",", $_POST['id']);
        $id = trim(t($id), ",");
        if ($id == "") {
            $id = intval($_POST['id']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $id),
        );
        $is_del = M('coupon')->where($where)->getField('is_del');
        if ($is_del == 1) {
            $data['is_del'] = 0;
        } else {
            $data['is_del'] = 1;
        }
        $res = M('coupon')->where($where)->save($data);

        if ($res !== false) {
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    /**
     * 批量禁用优惠券
     * @return void
     */
    public function delCoupon()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $ids),
        );
        $is_del = M('coupon')->where($where)->getField('is_del');
        if ($is_del == 1) {
            $data['is_del'] = 0;
        } else {
            $data['is_del'] = 1;
        }
        $res = M('coupon')->where($where)->save($data);

        if ($res !== false) {
            $msg['data']   = "操作成功";
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }
    /*
     *
     *彻底删除优惠券
     */
    public function delCouponCard(){
        $ids = implode(",",$_POST['ids']);
        $ids = trim(t($ids),",");
        if($ids==""){
            $ids=intval($_POST['ids']);
        }
        $msg = array();
        $where = array(
        'id'=>array('in',$ids)
        );
        $res = M('coupon')->where($where)->delete();

        if( $res !== false){
            M('coupon_user')->where(['cid'=>['in',$ids]])->delete();
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        }else{
            $msg['data'] = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    /**
     * 导出
     */
    public function export()
    {
        $this->_initTabSpecial();
        $this->pageKeyList = ['type', 'status', 'id_section'];
        if ($this->open_school) {
            array_splice($this->pageKeyList, 0, 0, ['mhm_id']);
            $school    = D('School', 'school')->getAllSchol('', 'id,title');
            $school[0] = '全部';
            ksort($school);
            $this->opt['mhm_id'] = $school;
        }

        if(!is_school($this->mid)){
            $this->opt['type']   = [1 => '优惠券', 2 => '打折卡', 4 => '充值卡', 5 => '课程卡'];// 3 => '会员卡',
        }else{
            $this->opt['type']   = [1 => '优惠券', 2 => '打折卡', 5 => '课程卡'];
        }
        
        $this->opt['status'] = [-1 => '全部', 0 => '已过期', 1 => '未使用', 2 => '已使用', 3 => '已作废'];
        $this->savePostUrl   = U('classroom/AdminOnlineCard/doExport');
        $this->submitAlias = '导出';
        $this->displayConfig(['type' => 1, 'status' => -1]);

    }

    /**
     * 处理导出
     */
    public function doExport()
    {   
        if (!$_POST) {
            header('HTTP/1.1 401 Unauthorized');
            header('status: 401 Unauthorized');
        }

        $xlsCell = [
            ['id', 'ID'],
            ['code', '卡券编码'],
            ['coupon_type', '卡券类型'],
            ['start_time', '开始时间'],
            ['end_time', '终止时间'],
        ];
        $map = [
            'type' => intval($_POST['type']),
            'coupon_type' => 0,
        ];
        (isset($_POST['status']) && $_POST['status'] != -1) && $map['status'] = $_POST['status'];
        (isset($_POST['mhm_id']) && $_POST['mhm_id'] != '0') && $map['sid']   = $_POST['mhm_id'];
        if (OPEN_SCHOOL && $this->school_id > 0) {
            $map['sid'] = $this->school_id;
        }
        //id区间
        (isset($_POST['id_section']) && $_POST['id_section'] != 0) && $id  = t($_POST['id_section']);
        $ids = explode(',',$id);
        if(count($ids) == 2 && $ids[1] - $ids[0] <= 5000){
            $map['id'] = ['between',[$ids[0],$ids[1]]];
        }else if(count($ids) == 1 || $ids[1] - $ids[0] > 5000){
            $map['id'] = ['between',[$ids[0],$ids[0]+5000]];
        }

        $xlsData = $this->xlsData($map, '', true);
        if (!$xlsData['data']) {
            $this->error('暂无线上卡可导出');exit;
        }
        $xlsCell = array_merge($xlsCell, $xlsData['xlsCell']);
        model('Excel')->export('线上卡', $xlsCell, $xlsData['data']);
    }

    protected function xlsData($explod, $id, $islocal = false)
    {
        if (!$islocal) {
            $explod                   = json_decode(jiemi(urldecode($explod)));
            $listData['explod_title'] = $explod->title;
            $type                     = $explod->map->type;
        } else {
            $type = $explod['type'];
        }
        $field = 'id,code,type,start_time,end_time,ctime,';
        switch ($type) {
            case 1:
                $field .= 'maxprice,price';
                $type                = '优惠券';
                $listData['xlsCell'] = [
                    ['maxprice', '优惠条件'],
                    ['price', '优惠价格'],
                ];
                break;
            case 2:
                $field .= 'discount';
                $type                = '打折卡';
                $listData['xlsCell'] = [
                    ['discount', '折扣'],
                ];
                break;
            case 4:
                $field .= 'recharge_price';
                $type                = '充值卡';
                $listData['xlsCell'] = [
                    ['recharge_price', '充值卡面额'],
                ];
                break;
            case 5:
                $field .= 'video_type,video_id';
                $type                = '课程卡';
                $listData['xlsCell'] = [
                    ['video_type', '课程类型'],
                    ['video_title', '关联课程'],
                ];
                break;
            default:
        }
        if (!$islocal) {
            $explod->map = is_array($explod->map) ? $explod->map : (array) $explod->map;
            $where       = array_merge($explod->map, ['status' => ['in', '1,2']]);
            //拼接选择条件
            if ($id) {
                $where = array_merge($where, ['id' => ['in', $id]]);
            }
        } else {
            $where = $explod;
        }
        $listData['data'] = D('Coupon', 'classroom')->where($where)->field($field)->order('ctime DESC,id DESC')->select();
        //整理数据列表
        foreach ($listData['data'] as $key => $val) {
            $val['coupon_type'] = $type;
            $val['start_time']  = $val['start_time'] == 0 ? date("Y-m-d H:i", $val['ctime']) : date("Y-m-d H:i", $val['start_time']);
            $val['end_time']    = date("Y-m-d H:i", $val['end_time']);
            if ($val['type'] == 3) {
                $val['vip_grade'] = M('user_vip')->where(array('id' => $val['vip_grade']))->getField('title');
            }
            if ($val['type'] == 5) {
                switch ($val['video_type']) {
                    case 1:
                        $val['video_type']  = '点播';
                        $val['video_title'] = D('ZyVideo', 'course')->getVideoTitleById($val['video_id']);
                        break;
                    case 2:
                        $val['video_type']  = '直播';
                        $val['video_title'] = D('ZyVideo', 'course')->getVideoTitleById($val['video_id']);
                        break;
                    case 3:
                        $val['video_type']  = '套餐';
                        $val['video_title'] = D('Album', 'course')->getAlbumTitleById($val['video_id']);
                        break;
                    default:
                }
            }
            $val['code']            = (string) $val['code'] . '　';
            unset($val['type'],$val['ctime']);
            $listData['data'][$key] = $val;
        }
        return $listData;
    }


    /**
     * 发放卡券
     */
    public function addCard()
    {
        $id = intval($_GET['id']);

        $this->_initTabSpecial();
        $_REQUEST['tabHash'] = 'addCoupon';

        $this->pageKeyList = array('type', 'user', 'user_group');

        $this->opt['type'] = ['0'=>'用户','1'=>'用户组'];
        // $userGroup = model('UserGroup')->getAllGroup();
        $userGroup = M('user_group')->where(['mhm_id'=>$this->school_id])->getField('user_group_id,user_group_name');
        unset($userGroup[1]);
        $this->opt['user_group'] = $userGroup;

        $this->onload[]    = 'admin.hideCoupon()';

        $this->savePostUrl = U('classroom/AdminOnlineCard/doUserCard',['id'=>$id]);
        $this->displayConfig();
    }

    /**
     * 处理发放卡券
     */
    public function doUserCard()
    {
        $id = intval($_GET['id']);
        $type       = intval($_POST['type']);
        $user       = t($_POST['user']);
        $user_group = intval($_POST['user_group']);

        //判断用户类型
        if($type == 1){
            if(!intval($user_group)){
                $this->error('请选择用户组');
            }
            $uids = getSubByKey ( D('user_group_link')->where ( ['user_group_id' => $user_group] )->findAll(), 'uid' );
        }else{
            if(!t($user)){
                $this->error('请选择用户');
            }
            $uids = explode(',',$user);
        }

        //判断卡券数量
        $user_coupon = M('coupon_user')->where(['is_del' => 0, 'cid' => $id])->count();
        $coupon = D('Coupon', 'classroom')->where(['id' => $id])->field('sid,exp_date,count')->find();

        if(count($uids) > ($coupon['count'] - $user_coupon)){
            $this->error('卡券剩余数小于用户数，请先修改卡券数量');
        }

        $data = array(
            'cid'    => $id,
            'stime'  => time(),
            'etime'  => time() + (int) $coupon['exp_date'] * 86400,
            'mhm_id' => $coupon['sid'],
        );

        $add_count   = 0;
        foreach ($uids as $key => $val) {
            $data['uid'] = $val;
            $user_coupon = M('coupon_user')->where(['is_del' => 0, 'uid' => $val, 'cid' => $id])->count();
            if(!$user_coupon){
                $res = M('coupon_user')->add($data);
                if($res){
                    D('Coupon', 'classroom')->checkCouponCount($data['cid']);
                    $add_count++;
                }
            }

        }
        unset($val);

        if ($add_count == 0) {
            $this->error('发放失败');
        } else {
            $this->success('成功发放' . $add_count . '个用户');
        }
    }
    
}
