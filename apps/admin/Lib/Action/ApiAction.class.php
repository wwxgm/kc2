<?php
namespace App\admin\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台-API接口管理
 * @Author   Martinsun<syh@sunyonghong.com>
 * @version 1.0
 */
class ApiAction extends AdministratorAction
{
    protected $mod;
    /**
     * 初始化
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     */
    public function _initialize()
    {

        $this->pageTab[] = ['title' => '接口列表', 'tabHash' => 'index', 'url' => U('admin/Api/index')];
        $this->pageTab[] = ['title' => '添加接口', 'tabHash' => 'add', 'url' => U('admin/Api/add')];
        $this->mod       = model('Api');
        parent::_initialize();
    }

    /**
     * 接口列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @return   [type]                         [description]
     */
    public function index()
    {
        $this->pageTitle['index'] = '接口列表';
        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        // 搜索选项的key值
        $this->searchKey                                                                  = array('title', 'service_name', 'service_route', 'is_auth', 'is_encrypt', 'method', 'status');
        $this->searchPostUrl                                                              = U('admin/Api/index');
        $this->pageButton[]                                                               = array('title' => '导入接口列表', 'onclick' => "javascript:window.location.href='" . U('admin/Api/importApi', ['tabHash' => 'importApi']) . "'");
        $this->pageButton[]                                                               = array('title' => '导出接口信息列表', 'onclick' => "javascript:window.location.href='" . U('admin/Api/exportApi') . "'");
        $this->pageButton[]                                                               = array('title' => '导出接口数据列表', 'onclick' => "javascript:window.location.href='" . U('admin/Api/exportDataApi') . "'");
        $this->allSelected                                                                = false;
        $this->pageKeyList                                                                = ['api_id', 'title', 'service_name', 'service_route', 'is_auth_text', 'is_encrypt_text', 'method_text', 'status_text', 'create_time_text', 'update_time_text', 'DOACTION'];
        $map                                                = [];
        $_POST['title'] && $map['title']                    = ['like', '%' . t($_POST['title']) . '%'];
        $_POST['service_name'] && $map['service_name']      = ['like', '%' . t($_POST['service_name']) . '%'];
        $_POST['service_route'] && $map['service_route']    = ['like', '%' . t($_POST['service_route']) . '%'];

        (isset($_POST['method']) && $_POST['method'] != 'any') && $map['method']          = t($_POST['method']);
        (isset($_POST['is_auth']) && $_POST['is_auth'] != -1) && $map['is_auth']          = intval($_POST['is_auth']);
        (isset($_POST['is_encrypt']) && $_POST['is_encrypt'] != -1) && $map['is_encrypt'] = intval($_POST['is_encrypt']);
        (isset($_POST['status']) && $_POST['status'] != -1) && $map['status']             = intval($_POST['status']);

        $list = $this->mod->getList($map);
        if ($list['data']) {
            foreach ($list['data'] as $key => $value) {
                $list['data'][$key]['DOACTION'] = "<a href=" . U('admin/Api/edit', ['api_id' => $value['api_id'], 'tabHash' => 'edit']) . ">编辑</a>";
                $list['data'][$key]['DOACTION'] .= " | <a href='javascript:admin.deleteApi({$value['api_id']});'>删除</a>";
            }
        }

        $this->opt['is_auth']    = [-1 => '不限制', 0 => '不需要', 1 => '需要'];
        $this->opt['is_encrypt'] = [-1 => '不限制', 0 => '不需要', 1 => '需要'];
        $this->opt['status']     = [-1 => '不限制', 0 => '已废弃', 1 => '正常', 2 => '维护中', 3 => '暂停使用'];
        $this->opt['method']     = ['any' => '不限制', 'post' => 'POST', 'get' => 'GET'];
        if(!$_POST['method']){
            $_POST['is_auth'] = $_POST['is_encrypt'] = $_POST['status'] = -1;
            $_POST['method']  =  'any';
        }
        $this->displayList($list);
    }

    /**
     * 添加接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     */
    public function add()
    {
        $this->pageTitle['add']  = '添加接口';
        $this->pageKeyList       = ['title', 'service_name', 'service_route', 'is_auth', 'is_encrypt', 'method', 'status'];
        $this->notEmpty          = ['title', 'service_name', 'service_route', 'is_auth', 'is_encrypt', 'method', 'status'];
        $this->savePostUrl       = U('admin/Api/doSaveApi');
        $this->opt['is_auth']    = [0 => '不需要', 1 => '需要'];
        $this->opt['is_encrypt'] = [0 => '不需要', 1 => '需要'];
        $this->opt['method']     = ['any' => '不限制', 'post' => 'POST', 'get' => 'GET'];
        $this->opt['status']     = [0 => '废弃', 1 => '正常', 2 => '维护中', 3 => '暂停使用'];
        $default                 = [
            'status'     => 1,
            'is_auth'    => 1,
            'is_encrypt' => 1,
            'method'     => 'any',
        ];
        $this->displayConfig($default);
    }

    /**
     * 编辑接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     */
    public function edit()
    {
        $this->pageTitle['edit'] = '编辑接口';
        $api_id                  = intval($_GET['api_id']);
        $info                    = $this->mod->getApiById($api_id);
        if (!$info) {
            $this->error('未查询到该Api信息');exit;
        }
        $this->pageTab[]         = ['title' => '编辑接口', 'tabHash' => 'edit', 'url' => U('admin/Api/edit', ['api_id' => $api_id])];
        $this->pageKeyList       = ['api_id', 'title', 'service_name', 'service_route', 'is_auth', 'is_encrypt', 'method', 'status'];
        $this->notEmpty          = ['title', 'service_name', 'service_route', 'is_auth', 'is_encrypt', 'method', 'status'];
        $this->savePostUrl       = U('admin/Api/doSaveApi');
        $this->opt['is_auth']    = [0 => '不需要', 1 => '需要'];
        $this->opt['is_encrypt'] = [0 => '不需要', 1 => '需要'];
        $this->opt['method']     = ['any' => '不限制', 'post' => 'POST', 'get' => 'GET'];
        $this->opt['status']     = [0 => '废弃', 1 => '正常', 2 => '维护中', 3 => '暂停使用'];
        $this->displayConfig($info);
    }

    /**
     * 处理提交的请求
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     */
    public function doSaveApi()
    {
        $data = $_POST;
        if (isset($data['api_id'])) {
            $api_id = intval($data['api_id']);
            $res    = $this->mod->isApiId($api_id);
            if (!$res) {
                $this->error('未查询到该API信息');exit;
            }
        }

        if (isset($data['api_id'])) {
            $res = $this->mod->updateApi($data);
        } else {
            $res = $this->mod->createApi($data);
        }
        if ($res) {
            $this->jumpUrl = U('admin/Api/index');
            $this->success('操作成功');
        } elseif ($res === false) {
            $this->error($this->mod->getError());
        } else {
            $this->error('操作失败,请重试');
        }
    }

    /**
     * 删除API
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @return   json
     */
    public function deleteApi()
    {
        $api_id = intval($_POST['api_id']);
        $res    = $this->mod->isApiId($api_id);
        if (!$res) {
            $this->exitJson([], 0, '未查询到该Api信息');
        }
        // 处理
        $res = $this->mod->deleteApi($api_id);
        if ($res) {
            $this->exitJson(['api_id' => $api_id], 1, '删除成功', U('admin/Config/index'));
        }
        $this->exitJson([], 0, $this->mod->getError());
    }

    /**
     * 导出接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-09
     * @return   [type]                         [description]
     */
    public function exportApi()
    {
        $data = $this->mod->getList([], 'api_id DESC', -1);
        if (!$data) {
            $this->error('暂无接口可导出');exit;
        }
        $xlsCell = [
            ['api_id', 'API编号'],
            ['title', '名称'],
            ['service_name', '接口服务名'],
            ['service_route', '接口路由地址'],
            ['is_auth_text', '是否需要授权'],
            ['is_encrypt_text', '是否需要加密'],
            ['method_text', '请求方式'],
            ['status_text', '状态'],
            ['create_time_text', '创建时间'],
            ['update_time_text', '最后维护时间'],
        ];
        model('Excel')->export('接口列表', $xlsCell, $data);
    }

    /**
     * 导出数据接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-09
     * @return   [type]                         [description]
     */
    public function exportDataApi()
    {
        $data = $this->mod->getList([], 'api_id ASC', -1);
        if (!$data) {
            $this->error('暂无接口可导出');exit;
        }
        $xlsCell = [
            ['title', '接口名称'],
            ['service_name', '接口服务名'],
            ['service_route', '接口路由地址'],
            ['is_auth', '是否需要授权'],
            ['is_encrypt', '是否需要加密'],
            ['method', '请求方式'],
            ['status', '接口状态'],
        ];
        model('Excel')->export('接口数据列表', $xlsCell, $data);
    }

    /**
     * 导入接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-09
     * @return   [type]                         [description]
     */
    public function importApi()
    {
        $this->pageTab[]              = ['title' => '导入接口', 'tabHash' => 'importApi', 'url' => U('admin/Api/importApi')];
        $this->pageTitle['importApi'] = '导入接口';

        $this->pageKeyList = array('file');

        // 表单URL设置
        $this->savePostUrl = U('admin/Api/doImportApi');

        $this->displayConfig();
    }

    /**
     * 处理导入接口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-09
     * @return   [type]                         [description]
     */
    public function doImportApi()
    {
        $attach_id = trim($_POST['file_ids'], '|') ?: 0;
        if ($attach_id) {
            $attach = model('Attach')->getAttachById($attach_id);
            if (!in_array($attach['extension'], ['xls', 'xlsx'])) {
                $this->error('请重新上传导入附件');
            } else {
                //检测文件是否存在
                $file_path = implode(DIRECTORY_SEPARATOR, array(SITE_PATH, 'data', 'upload', $attach['save_path'] . $attach['save_name']));
                $excel     = model('Excel')->import($file_path, false);
                $sheet     = $excel->getActiveSheet(0);
                $data      = $sheet->toArray();
                //循环获取excel中的值
                $add_count   = 0;
                $total_count = 0;
                if (!empty($data)) {
                    $api_mod = model('Api');
                    $time    = time();
                    foreach ($data as $key => $value) {
                        if ($key > 0 && $value[0]) {
                            $total_count++;

                            $createApiData = array(
                                'title'         => $value[0],
                                'service_name'  => $value[1],
                                'service_route' => $value[2],
                                'is_auth'       => $value[3],
                                'is_encrypt'    => $value[4],
                                'method'        => $value[5],
                                'status'        => $value[6],
                                'create_time'   => $time,
                                'update_time'   => $time,
                            );

                            if ($uid = $api_mod->createApi($createApiData)) {
                                $add_count++;
                            }
                        }
                    }
                }
                if ($add_count > 0) {
                    $this->jumpUrl = U('admin/Api/index');
                    $this->success('共计' . $total_count . '条数据,本次成功导入' . $add_count . '条数据');
                } else {
                    $this->error('导入失败,请检查数据格式或是否重复导入');
                }
            }

        }
        $this->error('请重新上传导入附件');
    }
}
