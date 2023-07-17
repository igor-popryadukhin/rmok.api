<?php

namespace App\Command;

use App\Service;
use Exception;
use PHPAMI\Action;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AMIOriginateCommand extends Command
{
    public function __construct(private Service\PHPAMIClientService $PHPAMIClientService)
    {
        parent::__construct(null);
    }

    protected function configure()
    {
        $this
            ->setName('app:ami:originate')
            ->addOption(
                'channel',
                null,
                InputOption::VALUE_REQUIRED,
                'Канал'
            )
            ->addOption(
                'exten',
                null,
                InputOption::VALUE_REQUIRED,
                'Расширение'
            )
            ->addOption(
                'context',
                null,
                InputOption::VALUE_OPTIONAL,
                'Контекст',
                null
            )
            ->addOption(
                'caller-id',
                null,
                InputOption::VALUE_OPTIONAL,
                '',
                null
            )
            ->addOption(
                'priority',
                null,
                InputOption::VALUE_OPTIONAL,
                'Приоритет',
                1
            )
            ->addOption(
                'async',
                null,
                InputOption::VALUE_OPTIONAL,
                'Асинхронный режим',
                false
            )
            ->addOption(
                'timeout',
                null,
                InputOption::VALUE_OPTIONAL,
                'Таймаут',
                30
            )
            ->setDescription('')
            ->setHidden(false);
    }

    /**
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Формирую параметры для совершения очередного вызова.
        $originateArgs = [
            'Action' => 'Originate',
            'Channel' => $input->getOption('channel'),
            'Exten' => $input->getOption('exten'),
            'Context' => $input->getOption('context'),
            'Priority' => $input->getOption('priority'),
            'Async' => (bool) $input->getOption('async') ? 'true' : 'false',
            'Timeout' => $input->getOption('timeout') * 1000,
        ];

        if ($input->hasArgument('caller-id')) {
            $originateArgs['CallerID'] = $input->getOption('caller-id');
        }

        $this->PHPAMIClientService->open();
        $response = $this->PHPAMIClientService->send(new Action\ActionMessage(...$originateArgs));

        $output->writeln($response->getRawContent());

        return 0;
    }
}
