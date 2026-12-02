<?php
namespace Job\office;

use Eduline\queue\Job;
use Library\BaiduDoc\services\DocService;

class ToBaiduDocStatus
{
    public function fire(Job $obj, $data)
    {
        try {
            $doc  = new DocService();
            $info = $doc->get($data['documentId']);
            if (!$info || !in_array($info['status'], ['PUBLISHED', 'FAILED'])) {
                throw new \Exception('document status is ' . $info['status']);
            }
            // 是否转码成功了
            $status = $info['status'] == 'PUBLISHED' ? 1 : 0;
            // 更新状态
            $saveData = [
                'transcoding_status' => $status,
                'videokey'           => $data['documentId'],
                'video_type'         => 5,
                'video_address'      => $data['documentId'].'.'.$info['format'],
            ];
            // 查询是否存在
            if (M('zy_video_data')->where(['videokey' => $data['key']])->count() < 1) {
                $transcoding_data = [
                    'transcoding_file_key' => $data['key'],
                    'transcoding_info'     => json_encode($saveData),
                ];
                if (M('transcoding')->where(['transcoding_file_key' => $data['key']])->count() < 1) {
                    // 存储数据
                    M('transcoding')->add($transcoding_data);
                } else {
                    // 修改数据
                    M('transcoding')->where(['transcoding_file_key' => $data['key']])->save($transcoding_data);
                }
            } else {
                M('zy_video_data')->where(['videokey' => $data['key']])->save($saveData);
            }
            $obj->delete();
        } catch (\Exception $e) {
            // 重新发布
            $obj->release(60);
        }

    }
}
