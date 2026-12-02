<?php
namespace App\exams\Lib\Model;

use Eduline\Model;

/**
 * 考试管理--模板模型
 * @author  亓官雨树<lucky.max@foxmail.com>
 * @date    2018-11-05
 */
class ExamsModuleModel extends Model
{

    protected $tableName = 'exams_module';

    /**
     * 获取模板ids
     * @param  [type]   [description]
     * @return [type]   [description]
     */
    public function getModuleIds()
    {
        $ids = $this->getField('exams_module_id,exams_module_id');
        return $ids;
    }

}
