<?php
namespace Model;

use Eduline\Model;

/**
 * Api模型
 * @author martinsun<syh@sunyonghong.com>
 * @version v1.0
 */
class ApiModel extends Model
{
    protected $tableName = 'api';

    /**
     * 加载Api列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-08
     * @return   [type]                         [description]
     */
    public function loadApiList($is_reload = false)
    {
        $apiList = S('api_list') ?: [];
        if ($is_reload == true || !$apiList) {
            // 清空缓存,防止重置不成功
            S('api_list', null);
            // 获取Api列表
            $list = $this->select();
            foreach ($list as $k => $api) {
                $apiList[$api['service_name']] = $api;
            }

            S('api_list', $apiList);
        }

        return $apiList;
    }
    /**
     * 获取列表
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @param    [type]                         $map   [description]
     * @param    string                         $order [description]
     * @param    integer                        $limit [description]
     * @return   [type]                                [description]
     */
    public function getList($map = [], $order = 'update_time DESC', $limit = null)
    {
        if ($limit == -1) {
            $list = $this->where($map)->order($order)->select();
            $list = $this->haddleData($list);
        } else {
            $list = $this->where($map)->order($order)->findPage($limit);
            if ($list['data']) {
                $list['data'] = $this->haddleData($list['data']);
            }
        }

        return $list;
    }

    /**
     * 根据ID获取API信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @param    [type]                         $api_id [description]
     * @return   [type]                                        [description]
     */
    public function getApiById($api_id)
    {
        $info = $this->where(['api_id' => $api_id])->find();
        if ($info) {
            $info = $this->haddleData([$info]);
            $info = $info[0];
        }

        return $info;
    }

    /**
     * 处理返回数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    public function haddleData($data)
    {
        if (is_array($data) && !empty($data)) {
            foreach ($data as &$v) {
                $v['create_time_text'] = date('Y-m-d H:i', $v['create_time']);
                $v['update_time_text'] = date('Y-m-d H:i', $v['update_time']);

                switch ($v['status']) {
                    case '0':
                        $v['status_text'] = '<font color="red">已废弃</font>';
                        break;
                    case '2':
                        $v['status_text'] = '维护中';
                        break;
                    case '3':
                        $v['status_text'] = '<font color="red">暂停使用</font>';
                        break;
                    default:
                        $v['status_text'] = '<font color="green">正常</font>';
                        break;
                }
                $v['method_text']     = $v['method'] == 'any' ? '不限制' : strtoupper($v['method']);
                $v['is_auth_text']    = $v['is_auth'] ? '<font color="green">需要</font>' : '<font color="red">不需要</font>';
                $v['is_encrypt_text'] = $v['is_encrypt'] ? '<font color="green">需要</font>' : '<font color="red">不需要</font>';
            }
            unset($v);
        }

        return $data;
    }

    /**
     * 创建招生信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @return   [type]                         [description]
     */
    public function createApi($data = [])
    {
        $isVoid = $this->validate($data, true);
        if (!$isVoid) {
            return false;
        }
        $create = [
            'title'         => t($data['title']),
            'service_name'  => t($data['service_name']),
            'service_route' => t($data['service_route']),
            'is_auth'       => intval($data['is_auth']),
            'is_encrypt'    => intval($data['is_encrypt']),
            'method'        => t($data['method']),
            'status'        => intval($data['status']),
            'create_time'   => isset($data['create_time']) ? $data['create_time'] : time(),
            'update_time'   => isset($data['update_time']) ? $data['update_time'] : time(),

        ];
        $res = $this->add($create);
        $res && $this->loadApiList(true);
        return $res;
    }

    /**
     * 验证数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    protected function validate($data, $is_add = true)
    {
        if (!$data['title']) {
            $this->error = '请填写中文名称';
            return false;
        } elseif (!$data['service_name']) {
            $this->error = '请填写服务名';
            return false;
        } elseif ($this->isExistServiceName($data, $is_add)) {
            $this->error = '已存在该服务名';
            return false;
        } elseif (!$data['service_route']) {
            $this->error = '请填写路由映射地址';
            return false;
        } elseif (!is_numeric($data['is_auth'])) {
            $this->error = '请选择是否需要授权';
            return false;
        } elseif (!is_numeric($data['is_encrypt'])) {
            $this->error = '请选择是否需要加密返回数据';
            return false;
        } elseif (!$data['method']) {
            $this->error = '请选择接口请求方式';
            return false;
        } elseif (!is_numeric($data['status'])) {
            $this->error = '请设置接口状态';
            return false;
        }

        return true;
    }

    /**
     * 检测服务名称是否已经存在
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-10
     * @param    [type]                         $data   [description]
     * @param    boolean                        $is_add [description]
     * @return   boolean                                [description]
     */
    public function isExistServiceName($data, $is_add = true)
    {
        $map                       = ['service_name' => $data['service_name']];
        !$is_add && $map['api_id'] = ['neq', $data['api_id']];
        if ($this->where($map)->count() > 0) {
            return true;
        }
        return false;
    }

    /**
     * 验证api_id参数合法性
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @param    [type]                         $api_id [description]
     * @return   boolean                                   [description]
     */
    public function isApiId($api_id = null)
    {
        if (!is_numeric($api_id)) {
            return false;
        }
        $map = [
            'api_id' => $api_id,
        ];
        if ($this->where($map)->count() < 1) {
            return false;
        }

        return true;
    }

    /**
     * 删除API
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @param    integer                        $api_id [description]
     * @return   [type]                                     [description]
     */
    public function deleteApi($api_id)
    {
        $res = $this->where('api_id=' . $api_id)->delete();
        $res && $this->loadApiList(true);
        return $res;
    }

    /**
     * 更新API
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    public function updateApi($data)
    {
        if (!$this->isApiId($data['api_id'])) {
            $this->error = '未查询到该API信息';
            return false;
        }

        $isVoid = $this->validate($data, false);
        if (!$isVoid) {
            return false;
        }
        $save = [
            'api_id'        => intval($data['api_id']),
            'title'         => t($data['title']),
            'service_name'  => t($data['service_name']),
            'service_route' => t($data['service_route']),
            'is_auth'       => intval($data['is_auth']),
            'is_encrypt'    => intval($data['is_encrypt']),
            'method'        => t($data['method']),
            'status'        => intval($data['status']),
            'update_time'   => time(),
        ];

        $res = $this->save($save);
        $res && $this->loadApiList(true);

        return $res;

    }

    /**
     * 根据service_name获取接口信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-05-04
     * @return   [type]                         [description]
     */
    public function getApiByServiceName($service_name = '')
    {
        $info = $this->where(['service_name' => $service_name])->find();
        if ($info) {
            $info = $this->haddleData([$info]);
            $info = $info[0];
        }
        return $info;
    }
}
