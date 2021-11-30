<?php


namespace Src\Command;

use Exception;
use PHPAMI\Action as Action;
use PHPAMI\Client\PHPAMIClient;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AMICommand extends Command
{

    /**
     *
     */
    protected function configure()
    {
        $this
            ->setName("app:ami:command")
            ->addArgument("arg", InputArgument::REQUIRED)
            ->setDescription("Выполнить CLI команду на Asterisk.")
            ->setHidden(false);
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
        $amiClient = new PHPAMIClient(
            host: $_ENV["PHPAMI_HOST"],
            port: $_ENV["PHPAMI_PORT"],
            username: $_ENV["PHPAMI_USERNAME"],
            password: $_ENV["PHPAMI_PASSWORD"],
            scheme: $_ENV["PHPAMI_SCHEME"],

        );
        $amiClient->open();
        $response = $amiClient->send(new Action\CommandAction($input->getArgument("arg")));
        $output->writeln($response->getRawContent());
        return 0;
    }
}
