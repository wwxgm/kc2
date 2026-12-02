<?php
namespace App\classroom\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 点评管理配置
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminReviewAction extends AdministratorAction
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
     * 点评列表管理
     * @return void
     */
    public function index()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('classroom/AdminReview/index'));
        // 页面具有的字段，可以移动到配置文件中！！！
        $this->pageKeyList = array(
            'id', 'uid', 'review_description', 'type', 'parent_id', 'oid', 'star',
            'review_vote_count', 'review_comment_count', 'review_source', 'ctime', 'DOACTION',
        );

        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delReviewAll('delReview')");

        $this->searchKey   = array('id', 'uid', 'type', 'star', 'review_description', 'oid', array('ctime', 'ctime1'));
        $this->opt['type'] = array('0' => '不限', '1' => '课程', '2' => '套餐', '3' => '线下课', '4' => '讲师', '6' => '班级');
        $this->opt['star'] = array('0' => '不限', '1' => '1星', '2' => '2星', '3' => '3星', '4' => '4星', '5' => '5星');

        $list = D('ZyReview', 'classroom')->getReviewList('20', array('parent_id' => array('eq', 0)));

        foreach ($list['data'] as $key => &$value) {
            $value['uid']   = getUserSpace($value['uid'], null, '_blank');
            $value['star']  = intval($value['star'] / 20);
            $video_type     = D('ZyVideo', 'course')->where('id=' . $value['oid'])->getField('type');
            $value['f_oid'] = $value['oid'];
            if ($value['type'] == 1) {
                $video_title = D('ZyVideo', 'course')->getVideoTitleById($value['oid']);
                if ($video_type == 1) {
                    $url  = U('course/Video/view', array('id' => $value['oid']));
                    $type = "未知课程";
                } else {
                    $url  = U('live/Index/view', array('id' => $value['oid']));
                    $type = "未知直播";
                }
                $value['oid'] = getQuickLink($url, $video_title, $type);
            } else if ($value['type'] == 2) {
                $url          = U('course/Album/view', array('id' => $value['oid']));
                $type         = "未知套餐";
                $value['oid'] = getQuickLink($url, getAlbumNameForID($value['oid']), $type);
            } else if ($value['type'] == 3) {
                $title        = M('zy_teacher_course')->where('course_id=' . $value['oid'])->getField('course_name');
                $url          = U('course/LineClass/view', array('id' => $value['oid']));
                $type         = "未知线下课";
                $value['oid'] = getQuickLink($url, $title, $type);
            } else if ($value['type'] == 4) {
                $name         = M('zy_teacher')->where('id=' . $value['oid'])->getField('name');
                $url          = U('classroom/Teacher/view', array('id' => $value['oid']));
                $type         = "未知讲师";
                $value['oid'] = getQuickLink($url, $name, $type);
            } else if ($value['type'] == 6) {
                $video_title  = D('ZyVideo', 'course')->getVideoTitleById($value['oid']);
                $url          = U('course/Classes/view', array('id' => $value['oid']));
                $value['oid'] = getQuickLink($url, $video_title, '未知班级');
            }
            $value['review_description'] = '<a href="' . $url . '" target="_bank">' . mStr($value['review_description'], 30) . '</a>';

            if ($value['type'] == 1) {
                $value['type'] = '课程';
            } else if ($value['type'] == 2) {
                $value['type'] = '套餐';
            } else if ($value['type'] == 3) {
                $value['type'] = '线下课';
            } else if ($value['type'] == 4) {
                $value['type'] = '讲师';
            } else if ($value['type'] == 6) {
                $value['type'] = '班级';
            }
            $value['ctime'] = date('Y-m-d', $value['ctime']);
            if ($value['is_del'] == 1) {
                $value['DOACTION'] = '  <a href="javascript:admin.mzReviewEdit(' . $value['id'] . ',\'closereview\');">显示</a>';
            } else {
                $value['DOACTION'] .= ' <a href="javascript:admin.mzReviewEdit(' . $value['id'] . ',\'closereview\');">隐藏</a>';
            }
            $value['DOACTION'] .= ' | <a href="javascript:admin.delReview(' . $value['id'] . ',\'delreview\');">删除</a>';
            if ($value['type'] == '课程') {
                $value['DOACTION'] .= ' | <a href="' . U('course/AdminVideo/reviewCommentVideo', array('oid' => $value['f_oid'], 'id' => $value['id'], 'tabHash' => 'reviewCommentVideo')) . '">查看回复</a>';
            } else if ($value['type'] == '套餐') {
                $value['DOACTION'] .= ' | <a href="' . U('course/AdminAlbum/reviewCommentAlbum', array('oid' => $value['f_oid'], 'id' => $value['id'], 'tabHash' => 'reviewCommentAlbum')) . '">查看回复</a>';
            } else if ($value['type'] == '线下课') {
                $value['DOACTION'] .= ' | <a href="' . U('course/AdminLineClass/reviewCommentAlbum', array('oid' => $value['f_oid'], 'id' => $value['id'], 'tabHash' => 'reviewCommentAlbum')) . '">查看回复</a>';
            } else if ($value['type'] == '班级') {
                $value['DOACTION'] .= ' | <a href="' . U('course/AdminVideo/reviewCommentVideo', array('oid' => $value['f_oid'], 'id' => $value['id'], 'tabHash' => 'reviewCommentVideo','type'=>6)) . '">查看回复</a>';
            }
            // else if ($value['type'] == '讲师'){
            //     $value['DOACTION'] .= ' | <a href="' . U('classroom/AdminTeacher/reviewCommentAlbum', array('oid' => $value['oid'], 'id' => $value['id'], 'tabHash' => 'reviewCommentAlbum')) . '">查看回复</a>';
            // }
            if (!empty($_POST['oid'])) {
                if (!strstr($value['oid'], $_POST['oid'])) {
                    unset($value);
                }
            }
        }
        unset($value);
        $this->assign('pageTitle', '点评管理');
        $this->_listpk     = 'id';
        $this->allSelected = true;
        array_values($list);
        $this->displayList($list);
    }

    /**
     * 删除点评
     * @return void
     */
    public function delreview()
    {

        $ids = implode(",", $_POST['ids']);

        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $return = D('ZyReview', 'classroom')->doDeleteReview($_POST['ids']);

        if ($return['status'] == 1) {
            //记录日志
            $name  = getUsername($this->mid);
            $title = '点评';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);

            $return['data'] = "操作成功";
        } elseif ($return['status'] === false) {
            $return['data'] = '删除失败';
        } elseif ($return['status'] == 100003) {
            $return['data'] = '请选择要删除的内容';
        } else {
            $return['data'] = '操作错误';
        }
        echo json_encode($return);exit();
    }

    /**
     * 显示/隐藏笔记
     */
    public function closereview()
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
        $is_del = M('zy_review')->where($where)->getField('is_del');
        if ($is_del == 1) {
            $data['is_del'] = 0;
        } else {
            $data['is_del'] = 1;
        }
        $res = M('zy_review')->where($where)->save($data);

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
}
