<?php


namespace App\Command;

use App\Service as Service;
use Exception;
use PHPAMI\Action as Action;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AMIDBPut extends Command
{
    private Service\PHPAMIClientService $PHPAMIClient;

    protected function configure()
    {
        $this
            ->setName("app:ami:database-put")
            ->addArgument("family", InputArgument::REQUIRED)
            ->addArgument("key", InputArgument::REQUIRED)
            ->addArgument("val", InputArgument::REQUIRED)
            ->setDescription("Записать в базу данных.")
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
        $this->PHPAMIClient->open();

        $response = $this->PHPAMIClient->send(new Action\DBPutAction(
            family: $input->getArgument("family"),
            key: $input->getArgument("key"),
            val: $input->getArgument("val")
        ));

        foreach ($response->getKeys() as $value) {
            $output->writeln($value);
        }

        return 0;
    }

    /**
     * @param \App\Service\PHPAMIClientService $PHPAMIClient
     *
     * @required
     * @return void
     */
    public function setPHPAMIClient(Service\PHPAMIClientService $PHPAMIClient)
    {
        $this->PHPAMIClient = $PHPAMIClient;
    }
}
