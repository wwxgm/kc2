<?php
namespace App\classroom\Lib\Service;

use Eduline\Service;

/**
 * 笔记Api
 * @author   Martinsun<syh@sunyonghong.com>
 * @version 4.0
 */

class NotesService extends Service
{
    //获取笔记评论列表
    public function getList()
    {
        $pid   = intval($this->data['pid']); //获取笔记ID
        $ntype = intval($this->data['ntype']); //获取笔记类型
        $where = array(
            'parent_id' => $pid,
            'type'      => $ntype,
        );
        $data = M("zy_note")->where($where)->select();
        foreach ($data as &$val) {
            $val['userinfo'] = model('User')->getUserInfo($val['uid']);
            $val['userface'] = getUserFace($val['uid'], 'm');
        }
        unset($val);
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }
    //加载我的笔记
    public function getNoteList()
    {
        // $type            = 'me';
        $zyNoteMod       = D('ZyNote', 'classroom');
        $zyCollectionMod = D('ZyCollection', 'classroom');
        // if ($type == 'me') {
        $map['uid']       = intval($_REQUEST['uid']) ? intval($_REQUEST['uid']) : $this->mid;
        $map['parent_id'] = 0;
        $order            = 'ctime DESC';
        $data             = $zyNoteMod->where($map)->order($order)->limit($this->_limit())->select();
        foreach ($data as &$value) {
            $value['userface']         = getUserFace($value['uid']);
            $value['uname']            = getUserName($value['uid']);
            $value['note_title']       = mStr($value['note_title'], 15);
            $value['note_description'] = mStr($value['note_description'], 150);
            $value['strtime']          = friendlyDate($value['ctime']);
            $value['qcount']           = $zyNoteMod->where(array('parent_id' => array('eq', $value['id'])))->count();
            if ($value['type'] == 1) {
                //是课程
                $value['video_title'] = M('zy_video')->where('id=' . $value['oid'] . ' and is_del=0')->getField('video_title');
            } else {
                $value['video_title'] = M('album')->where('id=' . $value['oid'] . ' and is_del=0')->getField('album_title');
            }
        }
        unset($value);
        // }
        return $this->parseToData($data ?: [], 1, '获取成功', 200);
    }
    //添加课程/套餐笔记
    public function addNote()
    {
        $data['parent_id']        = intval($this->data['pid']);
        $data['type']             = intval($this->data['kztype']); //
        $data['uid']              = intval($this->mid);
        $data['oid']              = intval($this->data['kzid']); //对应的ID【套餐ID/课程ID】
        $data['is_open']          = intval($this->data['is_open']);
        $data['note_source']      = '手机端';
        $data['note_title']       = filter_keyword(t($this->data['title']));
        $data['note_description'] = filter_keyword(t($this->data['content']));
        $data['ctime']            = time();
        if (!trim($data['note_title'])) {
            $data['note_title'] = mStr($data['note_description'], 14);
        }
        if (!$data['uid']) {
            return $this->parseToData(['error_code' => 401], 0, '添加笔记需要先登录', 200);
        }
        if (!$data['oid']) {
            return $this->parseToData(['error_code' => 400], 0, '请选择课程或套餐', 200);
        }
        if ($data['note_title'] == '') {
            return $this->parseToData(['error_code' => 400], 0, '请输入笔记标题', 200);
        }
        if ($data['note_description'] == '') {
            return $this->parseToData(['error_code' => 400], 0, '请输入笔记内容', 200);
        }
        $i = M('ZyNote')->add($data);
        if ($i) {
            //更改套餐或课程的总提问数
            if (intval($_POST['kztype']) == 1 || intval($_POST['kztype']) == 6) {
                $_data['video_note_count'] = array('exp', '`video_note_count` + 1');
                //课程
                M('ZyVideo')->where(array('id' => array('eq', $data['oid'])))->save($_data);
            } else {
                $_data['album_note_count'] = array('exp', '`album_note_count` + 1');
                //套餐
                M('Album')->where(array('id' => array('eq', $data['oid'])))->save($_data);
            }
            $_data['note_comment_count'] = array('exp', '`note_comment_count` + 1');
            M('zy_note')->where(array('id' => array('eq', $data['parent_id'])))->save($_data);
            return $this->parseToData(['note_id' => $i], 1, '添加笔记成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, '添加失败', 200);
        }
    }
    //编辑笔记接口
    public function editNote()
    {
        $data['id']               = intval($this->data['id']);
        $data['note_description'] = t($this->data['title']);
        $data['note_title']       = t($this->data['content']);
        if (!$this->mid) {
            return $this->parseToData(['error_code' => 401], 0, '编辑笔记需要先登录', 200);
        }

        if (!trim($data['id'])) {
            return $this->parseToData(['error_code' => 404], 0, '笔记不存在', 200);
        }
        if (!trim($data['note_description'])) {
            return $this->parseToData(['error_code' => 400], 0, '笔记内容不能为空', 200);
        }

        $i = M('ZyNote')->save($data);
        if ($i === false) {
            return $this->parseToData(['error_code' => 409], 0, '修改失败', 200);
        }
        return $this->parseToData(['note_id' => $i], 1, '修改成功', 200);
    }
}
