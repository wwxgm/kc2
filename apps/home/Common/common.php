<?php

/**
 * 取得用户的关注数和粉丝数
 * @param array $uids array(1)
 * @return array
 */
function getFollowCount($uids) {
    return model('Follow')->getFollowCount($uids);
}

/**
 * 获取用户积分
 *
 * 返回积分值的数据结构
 * <code>
 * array(
 * 'score' =>array(
 * 'credit'=>'1',
 * 'alias' =>'积分',
 * ),
 * 'experience'=>array(
 * 'credit'=>'2',
 * 'alias' =>'经验',
 * ),
 * '类型' =>array(
 * 'credit'=>'值',
 * 'alias' =>'名称',
 * ),
 * )
 * </code>
 *
 * @param int $uid
 * @return boolean array
 */
function getUserCredit($uid) {
    return model('Credit')->getUserCredit($uid);
}

function unLast0($decimal) {
    $parts = explode('.', $decimal);
    $decimal = $parts[0];
    if (isset($parts[1])) {
        $parts[1] = rtrim($parts[1], '0');
        if ($parts[1] && $parts[1] > 0) {
            $decimal .= '.' . $parts[1];
        }
    }
    return $decimal;
}

/**
 * 根据班级ID获取名称
 */
function getAlbumNameForID($vid) {
    static $names = array();
    if (!isset($names[$vid])) {
        $names[$vid] = D('Album','course')->where(array('id' => $vid))->getField('album_title');
    }
    return $names[$vid];
}