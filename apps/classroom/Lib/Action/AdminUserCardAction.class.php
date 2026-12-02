<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 卡券领取管理
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminUserCardAction extends AdministratorAction
{

    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
    }

    /**
     * 初始化专题配置
     * @return void
     */
    private function _initTabSpecial()
    {
        // Tab选项
        $this->pageTab[] = array( 'title'   => '列表', 'tabHash' => 'index', 'url' => U('classroom/AdminUserCard/index'));
        // $this->pageTab[] = array( 'title'   => '添加', 'tabHash' => 'addCard', 'url' => U('classroom/AdminUserCard/addCard'));
        $this->pageTab[] = array( 'title'   => '导出', 'tabHash' => 'export', 'url'     => U('classroom/AdminUserCard/export'));
    }

    public function index()
    {
        $this->_initTabSpecial();
        $this->assign('pageTitle', '列表');
        //页面配置
        $id                 = intval($_POST['id']);
        $uid                = intval($_POST['uid']);
        $code               = intval($_POST['code']);
        $this->pageKeyList  = array('id', 'uname', 'code', 'type', 'exp_date', 'status', 'stime', 'etime', 'is_del', 'DOACTION');
        $this->searchKey    = array('id', 'uid', 'code');
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delUserCardAll('delUserCard')");
        if (!empty($id)) {
            $map['id'] = $id;
        }

        if (!empty($uid)) {
            $map['uid'] = $uid;
        }

        if (!empty($code)) {
            $cid = D('Coupon', 'classroom')->where(['code'=>$code])->getField('id');
            $map['cid'] = $cid;
        }

        $this->school_id && $map['mhm_id'] = $this->school_id;
        //数据列表
        $listData = M('coupon_user')->where($map)->order('stime DESC,id DESC')->findPage();
        $nowTime  = strtotime(date('Y-m-d'));
        foreach ($listData['data'] as $key => $val) {

            $val['uname'] = getUserName($val['uid']);
            if ($nowTime < $val['etime']) {
                if ($val['status'] == 0) {
                    $val['status'] = "<span style='color: green;'>未使用</span>";
                } else if ($val['status'] == 1) {
                    $val['status'] = "<span style='color: blue;'>已使用</span>";
                } else if ($val['status'] == 2) {
                    $val['status'] = "<span style='color: red;'>已被使用到订单</span>";
                }
            } else {
                $val['status'] = "<span style='color: gray;'>已过期</span>";
            }
            $coupon = D('Coupon', 'classroom')->where(['id'=>$val['cid']])->field('code,type,coupon_type,exp_date')->find();
            $val['code']        = $coupon['code'];
            $val['type']        = $coupon['type'];
            $val['coupon_type'] = $coupon['coupon_type'];
            if ($val['coupon_type'] == 1) {
                $val['type'] = "<span>实体卡</span>";
            } else {
                if ($val['type'] == 1) {
                    $val['type'] = "<span>优惠券</span>";
                } else if ($val['type'] == 2) {
                    $val['type'] = "<span>打折卡</span>";
                } else if ($val['type'] == 3) {
                    $val['type'] = "<span>会员卡</span>";
                } else if ($val['type'] == 4) {
                    $val['type'] = "<span>充值卡</span>";
                } else if ($val['type'] == 5) {
                    $val['type'] = "<span>课程卡</span>";
                }
            }
            $val['exp_date'] = $coupon['exp_date'];
            $val['stime']    = date("Y-m-d H:i:s", $val['stime']);
            $val['etime']    = date("Y-m-d H:i:s", $val['etime']);

            if ($val['is_del'] == 1) {
                $val['is_del']   = "<span style='color: red;'>删除</span>";
                $val['DOACTION'] = '<a href="javascript:admin.mzUserCardEdit(' . $val['id'] . ',\'closeUserCard\',\'恢复\',\'用户卡券\');">恢复</a>';
            } else {
                $val['is_del']   = "<span style='color: green;'>正常</span>";
                $val['DOACTION'] = '<a href="javascript:admin.mzUserCardEdit(' . $val['id'] . ',\'closeUserCard\',\'删除\',\'用户卡券\');">删除</a>';
            }

            $val['uname'] = getUserSpace($val['uid'],'','_blank');
            /*if($val['coupon_type'] == 0){
            $val['DOACTION'].=" | <a href=".U('classroom/AdminUserCard/addCard',array('id'=>$val['id'],'tabHash'=>'revise')).";>编辑</a>";
            }*/
            $listData['data'][$key] = $val;
        }
        $this->displayList($listData);
    }

    /**
     * 发放卡券
     */
    public function addCard()
    {
        $id = intval($_GET['id']);
        if ($id) {
            $userCard            = M('coupon_user')->where('id=' . $id)->find();
            $userCard['uname']   = getUserName($userCard['uid']);
            $coupon              = M('coupon')->where('id=' . $userCard['cid'])->find();
            $coupon['vip_grade'] = M('user_vip')->where('id=' . $coupon['vip_grade'])->getField('title');
            //$this->assign('pageTitle','编辑优惠券');
            $this->assign('userCard', $userCard);
            $this->assign('coupon', $coupon);
        } else {
            $this->assign('pageTitle', '添加');
        }
        $this->display();
    }

    public function getSubCategory()
    {
        $type   = $_POST['type'];
        $coupon = $_POST['coupon'];
        $time   = time();
        $map    = "status=1 AND is_del=0 AND end_time>$time AND coupon_type=0 ";
        if ($type > 0) {
            switch ($type) {
                case 1:
                    $field = "price";
                    break;
                case 2:
                    $field = "discount";
                    break;
                case 3:
                    $field = "vip_grade";
                    break;
                case 4:
                    $field = "recharge_price";
                    break;
                case 5:
                    $field = "video_type";
                    break;
                default;
            }
            $map .= " AND type=" . $type;
            if (!$coupon) {
                $mhm_id = OPEN_SCHOOL ? ($this->school_id ? $this->school_id : 0) : 0;

                if($mhm_id){
                    $map    .= " AND sid={$mhm_id} ";
                }
                $couponList = M('coupon')->where($map)->field($field)->select();
                if ($couponList) {
                    foreach ($couponList as $v) {
                        $v      = implode(",", $v);
                        $temp[] = $v;
                    }
                    $list = array_unique($temp);
                    if ($type == 3) {
                        foreach ($list as $v) {
                            $v = M('user_vip')->where('id=' . $v)->field('id,title')->find();
                            if ($v) {
                                $vip_title[] = $v;
                            }
                        }
                        if ($vip_title) {
                            $list = array_column($vip_title, 'title', 'id');
                        }
                    }
                    if ($type == 5) {
                        foreach ($list as $k => $v) {
                            if ($v == 1) {
                                $list[$k] = '点播';
                            } else if ($v == 2) {
                                $list[$k] = '直播';
                            } else {
                                $list[$k] = '套餐';
                            }
                        }
                    }
                }
            } else {
                if ($type == 5) {
                    switch ($coupon) {
                        case '点播':
                            $coupon = 1;
                            break;
                        case '直播':
                            $coupon = 2;
                            break;
                        case '套餐':
                            $coupon = 3;
                            break;
                        default;
                    }
                }
                if ($type == 3) {
                    $vip_grade = M('user_vip')->where(array('title' => $coupon))->getField('id');
                    $map .= " AND $field=" . $vip_grade;
                } else {
                    $map .= " AND $field=" . $coupon;
                }
                if ($type == 5) {
                    $list = M('coupon')->where($map)->field('id,code,video_id')->select();
                    if ($coupon == 3) {
                        $where = "is_del=0 AND status=1";
                        foreach ($list as $key => $val) {
                            $new_where          = $where . " AND id = " . $val['video_id'];
                            $list[$key]['code'] = D('Album', 'course')->where($new_where)->getField('album_title');
                        }
                    } else {
                        $where = "is_del=0 AND is_activity IN (1,5,6,7) AND uctime>$time AND listingtime<$time";
                        foreach ($list as $key => $val) {
                            $new_where          = $where . " AND id = " . $val['video_id'];
                            $list[$key]['code'] = D('ZyVideo', 'course')->where($new_where)->getField('video_title');
                        }
                    }
                } else {
                    $list = M('coupon')->where($map)->field('id,code')->select();
                }
            }
        }
        if ($list) {
            $res = [
                'status' => 1,
                'data'   => $list,
            ];
        } else {
            $res = [
                'status'  => 0,
                'message' => '暂无子分类',
            ];
        }
        echo json_encode($res);
        exit;
    }

    /**
     * 处理添加/修改 用户卡券
     */
    public function doUserCard()
    {

        // $id  = intval($_POST['id']);
        $cid = intval($_POST['cid']);
        if (!$cid) {
            echo json_encode(array('status' => 0, 'info' => '添加失败！'));
            exit;
        }
        //$type    =     t($_GET['type']);

        $info = D('Coupon', 'classroom')->where('id=' . $_POST['cid'])->getField('exp_date');
        $sid  = D('Coupon', 'classroom')->where('id=' . $_POST['cid'])->getField('sid');

        $data = array(
            'uid'    => intval($_POST['uid']),
            'cid'    => intval($_POST['cid']),
            'stime'  => time(),
            'etime'  => time() + (int) $info * 86400,
            'mhm_id' => $sid,
        );
        // if (!$id) {
        $user_coupon = M('coupon_user')->where(['is_del' => 0, 'uid' => $data['uid'], 'cid' => $data['cid']])->count();
        if (!$user_coupon) {
            $res = M('coupon_user')->add($data);
        }
        if (!$res) {
            echo json_encode(array('status' => 0, 'info' => '卡券发放失败,该用户已有此卡券'));
            exit;
        } else {
            D('Coupon', 'classroom')->checkCouponCount($data['cid']);
            echo json_encode(array('status' => 1, 'info' => '发放成功'));
            exit;
        }
        // }
        // else {
        //     $res = M('coupon_user')->where("id=$id")->save($data);
        //     if (!$res) {
        //         echo json_encode(array('status' => 0, 'info' => '编辑失败'));
        //         exit;
        //     } else {
        //         echo json_encode(array('status' => 1, 'info' => '编辑成功'));
        //         exit;
        //     }
        // }
    }

    /**
     * 删除/恢复 卡券领取
     */
    public function closeUserCard()
    {
        $id = implode(",", $_POST['id']);
        $id = trim(t($id), ",");
        if ($id == "") {
            $id = intval($_POST['id']);
        }
        $msg   = array();
        $where['id'] = array('in', $id);
        $is_del = M('coupon_user')->where($where)->getField('is_del');
        if ($is_del == 1) {
            $data['is_del'] = 0;
        } else {
            $data['is_del'] = 1;
        }
        $res = M('coupon_user')->where($where)->save($data);

        if ($res !== false) {
            //记录日志
            if($data['is_del'] == 1){
                $name = getUsername($this->mid);
                $title = '卡券';
                LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $id), true);
            }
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
     * 批量删除 卡券领取
     * @return void
     */
    public function delUserCard()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg   = array();
        $where['id'] = array('in', $ids);
        $is_del = M('coupon_user')->where($where)->getField('is_del');
        if ($is_del == 1) {
            $data['is_del'] = 0;
        } else {
            $data['is_del'] = 1;
        }
        $res = M('coupon_user')->where($where)->save($data);

        if ($res !== false) {
            //记录日志
            if($data['is_del'] == 1){
                $name = getUsername($this->mid);
                $title = '卡券';
                LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            }
            $msg['data']   = "操作成功";
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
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
        $where['id'] = array('in', $id);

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
        $where['id'] = array('in', $ids);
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

    /**
     * 导出
     */
    public function export()
    {   
        $_REQUEST['tabHash'] = 'export';
        $this->_initTabSpecial();
        $this->assign('pageTitle', '导出');
        $this->pageKeyList = ['id_section'];
        $this->savePostUrl   = U('classroom/AdminUserCard/doExport');
        $this->submitAlias   = '导出';
        $this->displayConfig();
    }

    /**
     * 导出
     */
    public function doExport()
    {   
        if (!$_POST) {
            header('HTTP/1.1 401 Unauthorized');
            header('status: 401 Unauthorized');
        }

        $map = [];
        //uid区间
        (isset($_POST['id_section']) && $_POST['id_section'] != 0) && $id  = t($_POST['id_section']);
        $ids = explode(',',$id);
        if(count($ids) == 2 && $ids[1] - $ids[0] <= 1000 && $ids[0] > 0){
            $map['id'] = ['between',[$ids[0],$ids[1]]];
        }else if((count($ids) == 1 || $ids[1] - $ids[0] > 1000) && $ids[0] > 0){
            $map['id'] = ['between',[$ids[0],$ids[0]+1000]];
        }
        //机构筛选
        if (OPEN_SCHOOL && $this->school_id > 0) {
            $map['mhm_id'] = $this->school_id;
        }

        $listData = M('coupon_user')->where($map)->order('stime DESC,id DESC')->findAll();
        $nowTime  = strtotime(date('Y-m-d'));
        foreach ($listData as &$val) {

            $val['uname'] = getUserName($val['uid']);
            if ($nowTime < $val['etime']) {
                if ($val['status'] == 0) {
                    $val['status'] = "未使用";
                } else if ($val['status'] == 1) {
                    $val['status'] = "已使用";
                } else if ($val['status'] == 2) {
                    $val['status'] = "已被使用到订单";
                }
            } else {
                $val['status'] = "已过期";
            }
            $val['type']        = M('coupon')->where('id=' . $val['cid'])->getField('type');
            $val['coupon_type'] = M('coupon')->where('id=' . $val['cid'])->getField('coupon_type');
            if ($val['coupon_type'] == 1) {
                $val['type'] = "实体卡";
            } else {
                if ($val['type'] == 1) {
                    $val['type'] = "优惠券";
                } else if ($val['type'] == 2) {
                    $val['type'] = "打折卡";
                } else if ($val['type'] == 3) {
                    $val['type'] = "会员卡";
                } else if ($val['type'] == 4) {
                    $val['type'] = "充值卡";
                } else if ($val['type'] == 5) {
                    $val['type'] = "课程卡";
                }
            }
            $val['exp_date'] = M('coupon')->where('id=' . $val['cid'])->getField('exp_date');
            $val['stime']    = date("Y-m-d H:i:s", $val['stime']);
            $val['etime']    = date("Y-m-d H:i:s", $val['etime']);

            if ($val['is_del'] == 1) {
                $val['is_del']   = "删除";
            } else {
                $val['is_del']   = "正常";
            }
            unset($val['uid'], $val['mhm_id'], $val['coupon_type']);
        }
        unset($val);
        if (!$listData) {
            $this->error("暂无数据可导出");
        }
        $xlsCell = [
            ['id', '编号'],
            ['uname', '用户昵称'],
            ['cid', '卡卷ID'],
            ['type', '卡卷类型'],
            ['exp_date', '有效天数'],
            ['status', '状态'],
            ['stime', '领取时间'],
            ['etime', '结束时间'],
            ['is_del', '是否删除'],
        ];
        model('Excel')->export('卡卷发放', $xlsCell, $listData);
    }

}
