<?php


namespace Src\Command;

use Exception;
use Src\Bridge\AbstractionExecutor;
use Src\Bridge\ConcreteImplementationA;
use Src\Bridge\ConcreteImplementationB;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class MakeUser
 *
 * @package App\Command
 */
class Bridge extends Command
{
    /**
     *
     */
    protected function configure()
    {
        $this
            ->setName("bridge:exec");
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @return int
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {

        $abstraction = new AbstractionExecutor(new ConcreteImplementationA());
        $output->writeln($abstraction->exec());

        $abstraction = new AbstractionExecutor(new ConcreteImplementationB());
        $output->writeln($abstraction->exec());

        return 0;
    }
}
