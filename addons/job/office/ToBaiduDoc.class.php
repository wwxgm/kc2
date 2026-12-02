<?php
namespace Job\office;

use Eduline\queue\Job;
use Library\BaiduDoc\services\DocService;
use Eduline\Queue;

class ToBaiduDoc
{
    protected $ext = [
        'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'vsd', 'pot', 'pps', 'rtf', 'wps', 'et', 'dps', 'pdf', 'txt', 'epub',
    ];
    public function fire(Job $obj, $data)
    {
        try {
            // 第一步上传
            $doc = new DocService();
            $doc->upload($data);
            // 第二步创建文档
            $response = $doc->registerWithBos($data);
            if (!$response['documentId']) {
                throw new \Exception('create document failed.');
            }
            // 创建文档成功,等待转码后通知回调
            $documentId = $response['documentId'];
            // 定时查询
            $_data = array_merge($data, ['documentId' => $documentId]);
            // 加入队列任务,任务优先级调高一级
            Queue::push('Job\office\ToBaiduDocStatus', $_data, 'upload', 1);
        } catch (\Exception $e) {
            // 更新状态
            $saveData = [
                'transcoding_status' => 0,
                'duration'           => '00:00:00',
                'filesize'           => 0,
                'video_address'      => '',
            ];

            // 查询是否存在
            if (M('zy_video_data')->where(['videokey' => $data['key']])->count() < 1) {
                // 存储数据
                $transcoding_data = [
                    'transcoding_file_key' => $data['key'],
                    'transcoding_info'     => json_encode($saveData),
                ];
                M('transcoding')->add($transcoding_data);
            } else {
                M('zy_video_data')->where(['videokey' => $data['key']])->save($saveData);
            }
        }

        
        // @unlink($data['file']);
        $obj->delete();
       
    }
}
