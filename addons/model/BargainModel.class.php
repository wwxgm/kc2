<?php
namespace Model;

use Eduline\Model;

class BargainModel extends Model
{

    /**
     * 获取随机金额
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-09-24
     * @param $remainSize   int     剩余次数
     * @param $remainMoney  float   剩余金额[第一次为后台配置的砍价金额]
     * @param $min          float   
     * @return array    [随机金额, 剩余金额]
     */
    public function getBargainMoney($remainSize, $remainMoney, $min = 0.01)
    {
        if ($remainSize == 1) {//只剩一次，直接返回剩余金额
            return [$remainMoney, 0];
        }
        $max   = $remainMoney / $remainSize * 2;            //最大金额为：（剩余金额/剩余次数）* 2
        $money = $this->_randomFloat() * $max;                     //产生随机的金额
        $money = $money <= $min ? $min : round($money, 2);  //如果比要求的最小的金额还小，则取最小金额
        $money = floor($money * 100) / 100;
        $remainMoney = $remainMoney - $money;
        return [$money, $remainMoney];
    }

    /**
     * 获取一个随机的两位小数
     * @return float
     */
    private function _randomFloat()
    {
        return round(mt_rand(1, 100) / 100, 2);
    }

}
