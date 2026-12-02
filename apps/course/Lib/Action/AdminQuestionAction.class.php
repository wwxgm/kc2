<?php
namespace App\course\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 提问管理配置
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class AdminQuestionAction extends AdministratorAction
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
     * 提问列表管理
     * @return void
     */
    public function index()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('course/AdminQuestion/index'));
        // 页面具有的字段，可以移动到配置文件中！！！
        $this->pageKeyList = array(
            'id', 'uid', 'qst_title', 'qst_description', 'type', 'parent_id', 'oid',
            'qst_help_count', 'qst_comment_count', 'qst_source', 'ctime', 'DOACTION',
        );

        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.mzQuestionEdit('delquestion')");

        $this->searchKey   = array('id', 'uid', 'type', 'qst_description', array('ctime', 'ctime1'));
        $this->opt['type'] = array('0' => '不限', '1' => '课程', '2' => '套餐');

        $list = D('ZyQuestion', 'course')->getQuestionList('20', ['parent_id' => 0]);

        $type_text = [1 => '课堂', 6 => '班级'];
        foreach ($list['data'] as $key => $value) {
            $list['data'][$key]['uid'] = getUserSpace($value['uid'], null, '_blank');
            if ($value['type'] == 1) {
                $url = U('course/Video/view', array('id' => $value['oid']));
            } else if ($value['type'] == 6) {
                $url = U('course/Classes/view', array('id' => $value['oid']));
            } else {
                $url = U('course/Album/view', array('id' => $value['oid']));
            }
            $list['data'][$key]['qst_title']       = '<a href="' . $url . '" target="_bank">' . mstr($value['qst_title'], 10) . '</a>';
            $list['data'][$key]['qst_description'] = mStr($value['qst_description'], 20);

            if ($value['type'] == 1 || $value['type'] == 6) {
                $list['data'][$key]['oid'] = getVideoNameForID($value['oid']);
            } else if ($value['type'] == 2) {
                $list['data'][$key]['oid'] = getAlbumNameForID($value['oid']);
            } else {
                $list['data'][$key]['oid'] = '不存在';
            }
//            $list['data'][$key]['oid'] = '<div style="width:160px;height:30px;overflow:hidden;">'.$list['data'][$key]['oid'].'</div>';
            $video_title = D('ZyVideo', 'course')->getVideoTitleById($value['oid']);
            // $url = U('course/Video/view', array('id' => $value['oid']));
            $list['data'][$key]['oid']      = getQuickLink($url, mStr($video_title, 10), "未知课程");
            $list['data'][$key]['type']     = array_key_exists($value['type'], $type_text) ? $type_text[$value['type']] : '套餐';
            $list['data'][$key]['ctime']    = date('Y-m-d', $value['ctime']);
            $list['data'][$key]['DOACTION'] = ' <a href="javascript:admin.mzdelquest(' . $value['id'] . ',\'delquestion\',' . "'{$value['qst_description']}'" . ',' . $value['uid'] . ',' . $value['ctime'] . ');">删除</a>';
            if ($value['type'] == 1 || $value['type'] == 6) {
                $list['data'][$key]['DOACTION'] .= ' | <a href="' . U('course/AdminVideo/answerVideo', array('oid' => $value['oid'], 'id' => $value['id'], 'tabHash' => 'answerVideo', 'type' => $value['type'])) . '">查看回答</a>';
            } else {
                $list['data'][$key]['DOACTION'] .= ' | <a href="' . U('classroom/AdminAlbum/answerAlbum', array('oid' => $value['oid'], 'id' => $value['id'], 'tabHash' => 'answerAlbum')) . '">查看回答</a>';
            }
        }
        $this->assign('pageTitle', '提问管理');
        $this->_listpk     = 'id';
        $this->allSelected = true;
        $this->displayList($list);
    }

    /**
     * 删除提问
     * @return void
     */
    public function delquestion()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }

        foreach ($_POST['ids'] as $k => $v) {
            $pid = $this->where(['id' => $k])->getField('parent_id');
            $sql = "UPDATE `" . C('DB_PREFIX') . "zy_question` SET `qst_comment_count`=`qst_comment_count`-1 WHERE `id`=" . $pid;
            $this->execute($sql);
        }

        $return = D('ZyQuestion', 'course')->doDeleteQuestion($_POST['ids']);

        if ($return['status'] == 1) {
            //记录日志
            $name  = getUsername($this->mid);
            $title = '提问';
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);

            $return['data'] = "操作成功";
        } elseif ($return['status'] === false) {
            foreach ($_POST['ids'] as $k => $v) {
                $pid = $this->where(['id' => $k])->getField('parent_id');
                $sql = "UPDATE `" . C('DB_PREFIX') . "zy_question` SET `qst_comment_count`=`qst_comment_count`+1 WHERE `id`=" . $pid;
                $this->execute($sql);
            }
            $return['data'] = '删除失败';
        } elseif ($return['status'] == 100003) {
            $return['data'] = '请选择要删除的内容';
        } else {
            $return['data'] = '操作错误';
        }
        echo json_encode($return);exit();
    }

}
