<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;

/**
 * 点评管理模型
 * @author MissZhou <misszhou@renrenlo.com>
 * @version GJW2.0
 */
class ZyReviewModel extends Model
{
    var $tableName = 'zy_review'; //映射到点评表

    /**
     * 点评关联搜索
     * @param int    $limit 分页数据
     * @param array  $map 分页条件
     * @param string $order 排序
     * @return array 相关数据
     */
    public function getReviewList($limit, $map = array(), $order = "id DESC")
    {
        if (isset ($_POST)) {
            $_POST ['id'] && $map ['id'] = intval($_POST ['id']);
            $_POST ['uid'] && $map ['uid'] = array('in', (string)$_POST ['uid']);
            $_POST ['type'] && $map ['type'] = intval($_POST ['type']);
            $_POST ['star'] && $map ['star'] = intval($_POST ['star'] * 20);
            $_POST ['review_description'] && $map ['review_description'] = array('LIKE', '%' . t($_POST['review_description']) . '%');
            // 注册时间判断，ctime为数组格式
            if (!empty ($_POST ['ctime'])) {
                if (!empty ($_POST ['ctime'] [0]) && !empty ($_POST ['ctime'] [1])) {
                    // 时间区间条件
                    $map ['ctime'] = array(
                        'BETWEEN',
                        array(
                            strtotime($_POST ['ctime'] [0]),
                            strtotime($_POST ['ctime'] [1])
                        )
                    );
                } else if (!empty ($_POST ['ctime'] [0])) {
                    // 时间大于条件
                    $map ['ctime'] = array(
                        'GT',
                        strtotime($_POST ['ctime'] [0])
                    );
                } elseif (!empty ($_POST ['ctime'] [1])) {
                    // 时间小于条件
                    $map ['ctime'] = array(
                        'LT',
                        strtotime($_POST ['ctime'] [1])
                    );
                }
            }
        }
        // 查询数据
        $list = $this->where($map)->order($order)->findPage($limit);

        return $list;
    }

    /**
     * 更具课程或者套餐ID来取点评
     * @param array  $map 分页条件
     * @param int    $limit 分页数据
     * @param string $field 分页数据
     * @param string $order 排序
     * @return array|bool 点评列表
     */
    public function getListForId($map = array(), $limit = 20, $field = "*", $order = "id DESC")
    {
        // 查询数据
        $list = $this->where($map)->order($order)->field($field)->findPage($limit);
        return $list ? $list : false;
    }

    /**
     * 删除点评
     * @param array|int $ids 点评ID
     * @return array 操作状态【1:删除成功;100003:要删除的ID不合法;false:删除失败】
     */
    public function doDeleteReview($ids)
    {
        $myIds = array();
        if (is_array($ids)) {
            $_ids = implode(',', $ids);
            $myIds = array_merge($myIds, $ids);
        } else {
            $_ids = intval($ids);
            $myIds[] = $_ids;
        }
        if (!trim($_ids)) {
            return array('status' => 100003);
        }
        //先找到问题和评论和回复的所有ID
        $this->_getPids($_ids, $myIds);
        $myIds = $myIds ? implode(',', $myIds) : 0;
        //开始删除提问
        $i = $this->where(array('id' => array('in', (string)$myIds)))->delete();
        if ($i === false) {
            return false;
        } else {
            return array('status' => 1);
        }
    }


    /**
     * 返回课程或者套餐的  点评个数
     * @param int $type 1:课程;2:套餐;
     * @param int $oid 套餐ID/课程ID
     * @return int 个数
     */
    public function getReviewCount($type, $oid)
    {
        $type = intval($type);
        $oid = intval($oid);

        $map['parent_id'] = array('eq', 0);
        $map['type'] = array('eq', $type);
        $map['oid'] = array('eq', $oid);

        return $this->where($map)->count();
    }


    //先找到这个提问下面的所有子项
    private function _getPids($_ids, &$myIds = array())
    {
        $ids = array();
        $pids = $this->where(array('parent_id' => array('in', (string)$_ids)))->field('id')->select();

        foreach ($pids as $value) {
            $ids[] = $value['id'];
            $myIds[] = $value['id'];
        }
        $ids = $ids ? implode(',', $ids) : 0;
        if (count($pids)) {
            $this->_getPids($ids, $myIds);
        }
        return null;
    }

    /**
     * @name 计算好评率
     */
    public function getCommentRate($type = 1, $oid = 0)
    {
        $map['parent_id'] = array('eq', 0);
        $map['type'] = array('eq', $type);
        $map['oid'] = array('eq', $oid);
        $count = $this->where($map)->count();
        if ($count == 0) {
            return '100%';
        } else {
            $star_all = $this->where($map)->sum('star');
            return round(($star_all / ($count * 100)) * 100) . '%';
        }

    }
}

?>