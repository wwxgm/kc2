<?php
namespace App\classroom\Lib\Model;

use Eduline\Model;

class IndexModel extends Model
{
    protected $tableName = 'User';
    public function getUser($uid = 0)
    {
        return $this->find($uid);
    }
}
