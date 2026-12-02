<?php
namespace Console;

use eduline\Console;
use eduline\console\Command;
use eduline\console\Input;
use eduline\console\input\Option;
use eduline\console\Output;
use Eduline\Process;

class Crond extends Command
{
    /**
     * 配置命令信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-08-15
     * @return   [type]                         [description]
     */
    protected function configure()
    {
        $this->setName('crond')
            ->addOption('name', null, Option::VALUE_OPTIONAL, 'set command name,call console', null)
            ->setDescription('crond');
    }

    /**
     * 执行命令入口
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-08-15
     * @param    Input                          $input  [description]
     * @param    Output                         $output [description]
     * @return   [type]                                 [description]
     */
    protected function execute(Input $input, Output $output)
    {

        /* 永不超时 */
        ini_set('max_execution_time', 0);
        $name = $input->getOption('name');
        if ($name !== null) {
            return $this->executeCmd($name);
        }
        $time       = time();
        $exe_method = [];
        // 直接引入配置文件
        $config          = require_once CONF_PATH . '/' . 'crond.inc.php';
        $crond_list      = $config['crond'];
        $sys_crond_timer = $config['crond_time'];
        foreach ($sys_crond_timer as $format) {
            $key = date($format, ceil($time));
            if (is_array(@$crond_list[$key])) {
                $exe_method = array_merge($exe_method, $crond_list[$key]);
            }
        }
        // 存在方法时
        if (!empty($exe_method)) {
            foreach ($exe_method as $method) {
                // 是否执行命令
                if (strpos($method, "cmd::") !== false) {
                    @list($action, $cmd) = explode("::", $method);
                    // // 获取参数
                    // preg_match_all('/(--\w+([\s+=]\w+)?)/', $cmd, $matches);
                    // $params = [];
                    // if ($matches[1]) {
                    //     $params = $matches[1];
                    //     $cmd   = stristr($cmd, ' ', true);
                    // }
                    // 执行命令
                    // $this->executeCmd($cmd, $params);
                    $this->executeCmd($cmd);
                    continue;
                } else if (strpos($method, '::') !== false) {
                    @list($className, $function) = explode("::", $method);
                    $class                       = new $className;
                } else {
                    $class    = new $method;
                    $function = 'fire';
                }

                if (!is_callable([$class, $function])) {
                    //方法不存在的话就跳过不执行
                    $output->writeln("<error>" . $method . " not exists.</error>");
                    continue;
                }
                call_user_func([$class, $function]);
            }
        }
    }

    // *
    //  * 执行CMD命令
    //  * @Author   Martinsun<syh@sunyonghong.com>
    //  * @DateTime 2018-08-15
    //  * @param    [type]                         $cmd   [description]
    //  * @param    [type]                         $params [description]
    //  * @return   [type]                                 [description]

    // protected function executeCmd($cmd, $params = [])
    // {
    //     return Console::call($cmd, $params);
    // }
    protected function executeCmd($cmd)
    {
        $workerCommand   = '"' . PHP_BINARY . '" eduline ' . $cmd;
        $commandRootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname($_SERVER['argv'][0]);
        $process         = new Process($workerCommand . '', $commandRootPath, null, null, 60);
        $process->run();
    }
}
