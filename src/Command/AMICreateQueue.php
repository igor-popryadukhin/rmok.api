<?php


namespace App\Command;

use App\Service as Service;
use Exception;
use PHPAMI\Action as Action;
use PHPAMI\Event\EventMessage;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AMICreateQueue extends Command
{
    private Service\PHPAMIClientService $PHPAMIClient;
    private OutputInterface $output;
    private InputInterface $input;

    protected function configure()
    {
        $this
            ->setName("app:ami:create-queue")
            ->setDescription("")
            ->setHidden(false);
    }

    protected function starting(InputInterface $input, OutputInterface $output): void
    {
        $this->input = $input;
        $this->output = $output;

        $this->PHPAMIClient->registerEventListener([$this, "onAMIEventHandler"]);
        $this->PHPAMIClient->open();
    }

    protected function finalize(InputInterface $input, OutputInterface $output): void
    {
        $this->PHPAMIClient->close();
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
//        $response = $this->PHPAMIClient->send(new Action\ActionMessage(
//            Action: "CreateConfig",
//            Filename: "/usr/asterisk/queue.conf"
//        ));

        $response = $this->PHPAMIClient->send(new Action\ActionMessage(
            Action: "GetConfig",
            Filename: "/etc/asterisk/http.conf"
        ));

        $this->output->writeln([
            "",
            $response->getRawContent(),
            ""
        ]);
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

    public function onAMIEventHandler(EventMessage $event)
    {
        $this->output->writeln([
            "",
            $event->getRawContent(),
            ""
        ]);
    }
}
