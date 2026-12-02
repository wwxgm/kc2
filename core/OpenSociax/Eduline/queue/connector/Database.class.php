<?php
namespace Eduline\queue\connector;

use Eduline\queue\Connector;
use Eduline\queue\job\Database as DatabaseJob;

class Database extends Connector
{
    protected $db;

    protected $options = [
        'expire'  => 60,
        'default' => 'default',
        'table'   => 'queue_jobs',
        // 'dsn'     => [],
    ];

    public function __construct($options)
    {
        if (!empty($options)) {
            $this->options = array_merge($this->options, $options);
        }

        // $db = new Db($this->options['dsn']);
        $this->db = M($this->options['table']);
    }

    public function push($job, $data = '', $queue = null, $level = 0)
    {
        return $this->pushToDatabase(0, $queue, $this->createPayload($job, $data), 0, $level);
    }

    public function later($delay, $job, $data = '', $queue = null, $level = 0)
    {
        return $this->pushToDatabase($delay, $queue, $this->createPayload($job, $data), 0, $level);
    }

    public function pop($queue = null)
    {
        $queue = $this->getQueue($queue);

        if (!is_null($this->options['expire'])) {
            $this->releaseJobsThatHaveBeenReservedTooLong($queue);
        }

        if ($job = $this->getNextAvailableJob($queue)) {
            $this->markJobAsReserved($job->id);

            $this->db->commit();

            return new DatabaseJob($this, $job, $queue);
        }

        $this->db->commit();
    }

    /**
     * 重新发布任务
     * @param  string    $queue
     * @param  \StdClass $job
     * @param  int       $delay
     * @return mixed
     */
    public function release($queue, $job, $delay, $level = 0)
    {
        return $this->pushToDatabase($delay, $queue, $job->payload, $job->attempts, $level);
    }

    /**
     * Push a raw payload to the database with a given delay.
     *
     * @param  \DateTime|int $delay
     * @param  string|null   $queue
     * @param  string        $payload
     * @param  int           $attempts
     * @return mixed
     */
    protected function pushToDatabase($delay, $queue, $payload, $attempts = 0, $level = 0)
    {
        return $this->db->add([
            'queue'        => $this->getQueue($queue),
            'payload'      => $payload,
            'attempts'     => $attempts,
            'level'        => $level,
            'reserved'     => 0,
            'reserved_at'  => null,
            'available_at' => time() + $delay,
            'created_at'   => time(),
        ]);
    }

    /**
     * 获取下个有效任务
     *
     * @param  string|null $queue
     * @return \StdClass|null
     */
    protected function getNextAvailableJob($queue)
    {
        $this->db->startTrans();
        $where = [
            'queue'        => $this->getQueue($queue),
            'reserved'     => 0,
            'available_at' => ['elt', time()],
        ];
        $job = $this->db->lock(true)->where($where)->order('level DESC,id ASC')->find();

        return $job ? (object) $job : null;
    }

    /**
     * 标记任务正在执行.
     *
     * @param  string $id
     * @return void
     */
    protected function markJobAsReserved($id)
    {
        $this->db->where('id=' . $id)->save([
            'reserved'    => 1,
            'reserved_at' => time(),
        ]);
    }

    /**
     * 重新发布超时的任务
     *
     * @param  string $queue
     * @return void
     */
    protected function releaseJobsThatHaveBeenReservedTooLong($queue)
    {
        $expired = time() - $this->options['expire'];
        $where   = [
            'queue'       => $this->getQueue($queue),
            'reserved'    => 1,
            'reserved_at' => ['elt', $expired],
        ];
        $this->db->where($where)->save([
            'reserved'    => 0,
            'reserved_at' => null,
            'attempts'    => ['exp', '`attempts`+1'],
        ]);
    }

    /**
     * 删除任务
     * @param  string $id
     * @return void
     */
    public function deleteReserved($id)
    {
        $this->db->where(['id' => $id])->delete();
    }

    protected function getQueue($queue)
    {
        return $queue ?: $this->options['default'];
    }

    /**
     * 检测某个队列中是否还有任务
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-10-15
     * @param    [type]                         $queue [description]
     * @return   boolean                               [description]
     */
    public function hasJob($queue){
        return $this->db->where(['queue'=>$queue,'reserved'=>0])->field('id')->find() ? true : false;
    }
}
