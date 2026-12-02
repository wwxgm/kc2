<?php

/**
 * 根据套餐ID获取名称
 */
function getAlbumNameForID($vid) {
    static $names = array();
    if (!isset($names[$vid])) {
        $names[$vid] = D('Album','course')->where(array('id' => $vid))->getField('album_title');
    }
    return $names[$vid];
}

/**
 * 查询资源是否存在
 * @param int $type 2:套餐;1:课程;
 * @param int $resid 资源ID
 * @param array $resource 需要判断的资源数组
 * video    //高清视频课程
 * upload   //上传附件
 * note     //笔记
 * question //提问
 * @return mixed 返回判定结果
 */
function isGetResource($type, $resid, $resource = array()) {
    $_resource = array();
    foreach ($resource as $value) {
        switch ($value) {
            case 'video':
                if ($type == 1) {
                    $album_video = M('Album')->where(array('id' => intval($resid)))->getField('album_video');
                    $count = M('ZyVideo')->where(array('video_id' => array('NEQ', ''), 'id' => array('in', (string) $album_video)))->count();
                    $_resource[$value] = $count ? true : false;
                } else {
                    $count = M('ZyVideo')->where(array('video_id' => array('NEQ', ''), 'id' => array('eq', $resid)))->count();
                    $_resource[$value] = $count ? true : false;
                }
                break;
            case 'upload':
                if ($type == 1) {
                    $album_video = M('Album')->where(array('id' => intval($resid)))->getField('album_video');
                    $count = M('ZyVideo')->where(array('videofile_ids' => array('NEQ', ''), 'id' => array('in', (string) $album_video)))->count();
                    $_resource[$value] = $count ? true : false;
                } else {
                    $count = M('ZyVideo')->where(array('videofile_ids' => array('NEQ', ''), 'id' => array('eq', $resid)))->count();
                    $_resource[$value] = $count ? true : false;
                }
                break;
            case 'note':
                $count = M('ZyNote')->where(array('oid' => array('eq', $resid), 'type' => array('eq', $type)))->count();
                $_resource[$value] = $count ? true : false;
                break;
            case 'question':
                $count = M('ZyQuestion')->where(array('oid' => array('eq', $resid), 'type' => array('eq', $type)))->count();
                $_resource[$value] = $count ? true : false;
                break;
            default:
                return null;
                break;
        }
    }
    return $_resource;
}
