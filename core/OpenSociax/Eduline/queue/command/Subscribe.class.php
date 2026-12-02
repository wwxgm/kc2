<?php
namespace Eduline\queue\command;

use Eduline\console\Command;
use Eduline\console\Input;
use Eduline\console\input\Argument;
use Eduline\console\input\Option;
use Eduline\console\Output;
use Eduline\Queue;
use Eduline\Url;

class Subscribe extends Command
{
    public function configure()
    {
        $this->setName('queue:subscribe')
            ->setDescription('Subscribe a URL to an push queue')
            ->addArgument('name', Argument::REQUIRED, 'name')
            ->addArgument('url', Argument::REQUIRED, 'The URL to be subscribed.')
            ->addArgument('queue', Argument::OPTIONAL, 'The URL to be subscribed.')
            ->addOption('option', null, Option::VALUE_IS_ARRAY | Option::VALUE_OPTIONAL, 'the options');
    }

    public function execute(Input $input, Output $output)
    {

        $url = $input->getArgument('url');
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = Url::build($url);
        }

        Queue::subscribe($input->getArgument('name'), $url, $input->getArgument('queue'), $input->getOption('option'));

        $output->write('<info>Queue subscriber added:</info> <comment>' . $input->getArgument('url') . '</comment>');
    }
}
