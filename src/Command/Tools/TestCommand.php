<?php

namespace App\Command\Tools;

use App\Service\PHPAMIClientService;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TestCommand extends Command
{
    public function __construct(private readonly KernelInterface $kernel)
    {
        parent::__construct();
    }

    protected function configure()
    {
        $this
            ->setName('tools:test')
            ->setHidden(false);
    }

    /**
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $process = new Process([
            'php',
            'bin/phpunit',
            'tests',
        ], $this->kernel->getProjectDir());
        $process->run();

        // executes after the command finishes
        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        echo $process->getOutput();

        return $process->getExitCode();
    }

    /**
     * @return void
     */
    #[Required]
    public function setPHPAMIClient(PHPAMIClientService $PHPAMIClient)
    {
        $this->PHPAMIClient = $PHPAMIClient;
    }
}
