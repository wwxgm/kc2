<?php
namespace App\course\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 班级课分销
 */
class AdminClassesMountAction extends AdministratorAction
{
    /**
     * 激活分销
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-30
     * @return   [type]                         [description]
     */
    public function enableMount()
    {
        // 支持批量设置
        $ids = $_POST['vids'];
        if (!$ids) {
            $this->response(['status' => 0, 'data' => '请选择要操作的课程']);
        }
        D('ZyVideo', 'course')->where(['type' => 6, 'id' => ['in', $ids]])->save(['is_mount' => 1]);
        $this->response(['status' => 1, 'data' => '操作成功']);
    }

    /**
     * 禁用分销
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-30
     * @return   [type]                         [description]
     */
    public function disableMount()
    {
        // 支持批量设置
        $ids = $_POST['vids'];
        if (!$ids) {
            $this->response(['status' => 0, 'data' => '请选择要操作的课程']);
        }

        D('ZyVideo', 'course')->where(['type' => 6, 'id' => ['in', $ids]])->save(['is_mount' => 0]);
        M('zy_video_mount')->where(['vid' => ['in', $ids]])->delete();
        $this->response(['status' => 1, 'data' => '操作成功']);
    }

}
