<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Process\Process;

/**
 * Генерирует документацию для текущего проекта.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PhpDocumentorCommand extends Command
{
    public function __construct(
        private KernelInterface $kernel,
        private Filesystem $filesystem
    )
    {
        parent::__construct();
    }

    /**
     *
     */
    protected function configure()
    {
        $this
            ->setName("app:php:documentor")
            ->setDescription("Генерирует документацию для текущего проекта.")
            ->setHidden(false);
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @return int
     * @throws \Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->checkPhpDocumentor();

        $process = new Process([
            "php",
            "./bin/phpDocumentor.phar",
            "-d",
            "./src",
            "-t",
            "./docs/this",
        ], $this->kernel->getProjectDir(), null, null, 0);

        $process->start(function ($type, $buffer) use ($output) {
            $output->writeln($buffer);
        });

        $process->wait();

        return 0;
    }

    /**
     * @return void
     */
    private function checkPhpDocumentor()
    {
        $phpDocumentorPath = sprintf("%s/%s", $this->kernel->getProjectDir(), "bin");
        $phpDocumentorFileName = sprintf("%s/%s", $phpDocumentorPath, "phpDocumentor.phar");

        if (!$this->filesystem->exists($phpDocumentorFileName)) {

            if (!$this->filesystem->exists($phpDocumentorPath)) {
                $this->filesystem->mkdir($phpDocumentorPath);
            }

            $options = [
                "ssl" => [
                    "verify_peer" => false,
                    "verify_peer_name" => false,
                ],
            ];

            set_time_limit(600);
            file_put_contents(
                $phpDocumentorFileName,
                file_get_contents(
                    "https://phpdoc.org/phpDocumentor.phar",
                    false,
                    stream_context_create($options)));
        }
    }

}