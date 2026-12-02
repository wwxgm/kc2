<?php
namespace Eduline\queue\command;

use Eduline\Cache;
use Eduline\console\Command;
use Eduline\console\Input;
use Eduline\console\Output;

class Restart extends Command
{
    public function configure()
    {
        $this->setName('queue:restart')->setDescription('Restart queue worker daemons after their current job');
    }

    public function execute(Input $input, Output $output)
    {
        Cache::getInstance()->set('eduline:queue:restart', time());
        $output->writeln("<info>Broadcasting queue restart signal.</info>");
    }
}
