<?php
namespace App\basic\Lib\Service;

use Eduline\Service;
use Library\Http\Http;

/**
 * 附件api
 * utime : 2016-03-06
 */
class AttachService extends Service
{
    /*
     * 附件上传
     * */
    public function upload()
    {
        //附件所属类型
        $data['attach_type'] = t($this->data['attach_type']);
        //上传方式
        $data['upload_type'] = $this->data['upload_type'] ? t($this->data['upload_type']) : 'file';
        //是否启用缩略图
        $thumb = intval($this->data['thumb']);
        //缩略图宽度
        $width = intval($this->data['width']);
        //图片高度
        $height = intval($this->data['height']);
        //裁剪
        $cut                   = intval($this->data['cut']);
        $option['attach_type'] = $data['attach_type'];
        $info                  = model('Attach')->upload($data, $option, $thumb, true);
        //判断上传状态
        if ($info['status']) {
            $data = $info['info'][0];
            if ($thumb == 1) {
                $data['src'] = getImageUrl($data['save_path'] . $data['save_name'], $width, $height, $cut);
            } else {
                $data['src'] = getImageUrl($data['save_path'] . $data['save_name']);
            }
            $data['extension'] = strtolower($data['extension']);
            $data['uid']       = $this->mid;
            $data['row_id']    = intval($data['row_id']);
            return $this->parseToData($data, 1, '上传成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, $info['info'], 200);
        }
    }

    /*
     * 附件上传
     * */
    public function multipleUploads()
    {
        //附件所属类型
        $data['attach_type'] = t($this->data['attach_type']);
        //上传方式
        $data['upload_type'] = $this->data['upload_type'] ? t($this->data['upload_type']) : 'file';
        //是否启用缩略图
        $thumb = intval($this->data['thumb']);
        //缩略图宽度
        $width = intval($this->data['width']);
        //图片高度
        $height = intval($this->data['height']);
        //裁剪
        $cut                   = intval($this->data['cut']);
        $option['attach_type'] = $data['attach_type'];
        $info                  = model('Attach')->upload($data, $option, $thumb, true);
        //判断上传状态
        if ($info['status']) {
            $files = $info['info'];
            foreach ($files as &$d) {
                if ($thumb == 1) {
                    $d['src'] = getImageUrl($d['save_path'] . $d['save_name'], $width, $height, $cut);
                } else {
                    $d['src'] = getImageUrl($d['save_path'] . $d['save_name']);
                }
                $d['extension'] = strtolower($d['extension']);
                $d['uid']       = $this->mid;
                $d['row_id']    = intval($d['row_id']);
            }
            unset($d);
            return $this->parseToData($files, 1, '上传成功', 200);
        } else {
            return $this->parseToData(['error_code' => 409], 0, $info['info'], 200);
        }
    }

    /**
     * 下载接口
     */
    public function down()
    {
        $aid    = intval($_GET['attach_id']);
        $attach = model('Attach')->getAttachById($aid);
        if (!$attach) {
            return $this->parseToData(['error_code' => 404], 0, '没有找到相关文件', 200);
        }
        $filename = $attach['save_path'] . $attach['save_name'];
        $realname = auto_charset($attach['name'], "UTF-8", 'GBK//IGNORE');
        //从云端下载
        $cloud = model('CloudAttach');
        if ($cloud->isOpen()) {
            $url = $cloud->getFileUrl($filename);
            redirect($url);
        } else {
        //从本地下载
            if (is_file(UPLOAD_PATH . '/' . $filename)) {
                //清除缓存
                ob_clean();
                Http::download(UPLOAD_PATH . '/' . $filename, $realname);
            } else {
                return $this->parseToData(['error_code' => 404], 0, '没有找到相关文件', 200);
            }
        }
    }
}
