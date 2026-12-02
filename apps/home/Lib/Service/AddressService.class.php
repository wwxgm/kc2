<?php
namespace App\home\Lib\Service;

use Eduline\Service;

/**
 * @name 收货地址API
 * @author martinsun<syh@sunyonghong.com>
 * @version v1.0
 */

class AddressService extends Service
{
    protected $mod = ''; //当前操作的模型

    /**
     * 初始化模型
     */
    public function _initialize()
    {
        $this->mod = D('Address', 'home');
    }

    /**
     * @name 获取我的收货地址列表
     */
    public function getAddressList()
    {

        $map['uid'] = $this->mid;
        if (isset($this->data['is_default'])) {
            $map['is_default'] = 1;
        }
        $data = $this->mod->getList($map, $this->count, 'ctime DESC');
        if ($data['gtLastPage'] === true) {
            return $this->parseToData([], 1, '获取成功', 200);
        }
        return $this->parseToData($data['data'] ?: [], 1, '获取成功', 200);
    }

    /**
     * @name 添加收货地址
     */
    public function addAdress()
    {
        $res = $this->checkData();
        if ($res !== true) {
            return $res;
        }
        $province = model('Area')->where(['area_id' => intval($this->province)])->getField('area_id');
        if (!$province) {
            return $this->parseToData(['error_code' => 400], 0, '请正确选择所在省份', 200);
        }
        $city = model('Area')->where(['area_id' => intval($this->city), 'pid' => $province])->getField('area_id');
        if (!$city) {
            return $this->parseToData(['error_code' => 400], 0, '请正确选择所在城市', 200);
        }
        $area = model('Area')->where(['area_id' => intval($this->area), 'pid' => $city])->getField('area_id');
        if (!$area) {
            return $this->parseToData(['error_code' => 400], 0, '请正确选择所在地区', 200);
        }
        $address = [
            'uid'        => $this->mid,
            'province'   => $province,
            'city'       => $city,
            'area'       => $area,
            'name'       => $this->name,
            'phone'      => $this->phone,
            'is_default' => $this->is_default == 1 ? 1 : 0,
            'address'    => $this->address,
            'location'   => $this->location,
        ];
        $res = $this->mod->addAddress($address);
        if (false !== $res) {
            return $this->parseToData($res, 1, '添加成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, $this->mod->getError(), 200);
    }

    /**
     * @name 修改收货地址
     */
    public function setAdress()
    {
        if (!is_numeric($this->address_id) || !$this->mod->getAddressById($this->address_id,'id')) {
            return $this->parseToData(['error_code' => 400], 0, '请选择要修改的收货地址', 200);
        }
        $res = $this->checkData();
        if ($res !== true) {
            return $res;
        }
        $province = model('Area')->where(['area_id' => intval($this->province)])->getField('area_id');
        if (!$province) {
            return $this->parseToData(['error_code' => 400], 0, '请正确选择所在省份', 200);
        }
        $city = model('Area')->where(['area_id' => intval($this->city), 'pid' => $province])->getField('area_id');
        if (!$city) {
            return $this->parseToData(['error_code' => 400], 0, '请正确选择所在城市', 200);
        }
        $area = model('Area')->where(['area_id' => intval($this->area), 'pid' => $city])->getField('area_id');
        if (!$area) {
            return $this->parseToData(['error_code' => 400], 0, '请正确选择所在地区', 200);
        }
        $address = [
            'province' => $province,
            'city'     => $city,
            'area'     => $area,
            'name'     => $this->name,
            'phone'    => $this->phone,
            'address'  => $this->address,
        ];
        if (isset($this->data['is_default'])) {
            $address['is_default'] = $this->is_default == 1 ? 1 : 0;
        }
        $res = $this->mod->updateAddress(['uid' => $this->mid, 'id' => $this->address_id], $address);
        if (false !== $res) {
            return $this->parseToData([], 1, '修改收货地址成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, $this->mod->getError(), 200);
    }

    /**
     *  检查数据完整性
     */
    protected function checkData()
    {
        if (!$this->province || !$this->city || !$this->area) {
            return $this->parseToData(['error_code' => 400], 0, '请选择所在城市', 200);
        } else if (!$this->address) {
            return $this->parseToData(['error_code' => 400], 0, '请填写详细地址', 200);
        } else if (!$this->name) {
            return $this->parseToData(['error_code' => 400], 0, '请填写姓名', 200);
        } else if (!$this->phone) {
            return $this->parseToData(['error_code' => 400], 0, '请填写联系方式', 200);
        } elseif (!$this->isTel($this->phone)) {
            return $this->parseToData(['error_code' => 400], 0, '请输入正确的手机号', 200);
        }
        return true;
    }

    /**
     * @name 验证是否为电话号码
     */
    public function isTel($tel, $type = '')
    {
        $regxArr = array(
            'sj'  => \Model\ValidateModel::get('phone'),
            'tel' => '/^(010|02\d{1}|0[3-9]\d{2})-\d{7,9}(-\d+)?$/',
            '400' => '/^400(-\d{3,4}){2}$/',
        );
        if ($type && isset($regxArr[$type])) {
            if (preg_match($regxArr[$type], $tel)) {
                return true;
            } else {
                return false;
            }
        }
        foreach ($regxArr as $regx) {
            if (preg_match($regx, $tel)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @name 设置我的默认收货地址
     */
    public function setDefault()
    {
        if (!is_numeric($this->address_id)) {
            return $this->parseToData(['error_code' => 400], 0, '请选择设置的地址', 200);
        }
        $map['uid'] = $this->mid;
        $map['id']  = $this->address_id;
        if ($this->mod->setAddress($map, 1)) {
            $this->mod->setAddress(['uid' => $this->mid, 'id' => ['neq', $this->address_id]], 0);
            return $this->parseToData([], 1, '设置成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '设置失败', 200);
    }
    /**
     * @name 删除收货地址
     */
    public function rmoveAddress()
    {
        if (!is_numeric($this->address_id)) {
            return $this->parseToData(['error_code' => 400], 0, '请选择删除的地址', 200);
        }
        if ($this->mod->where(['uid' => $this->mid, 'id' => $this->address_id])->delete()) {
            return $this->parseToData([], 1, '删除成功', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '删除失败', 200);
    }
}
