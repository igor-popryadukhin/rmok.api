<?php

namespace App\Command;

use App\Service;
use Exception;
use PHPAMI\Action;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AMIActionSendTextCommand extends Command
{
    public function __construct(private Service\PHPAMIClientService $PHPAMIClientService)
    {
        parent::__construct(null);
    }

    protected function configure()
    {
        $this
            ->setName('app:ami:action:send-text')
            ->addArgument(
                'channel',
                InputArgument::REQUIRED,
                'Канал'
            )
            ->addArgument(
                'message',
                InputArgument::REQUIRED,
                'Сообщение'
            )
            ->setDescription('Отправляет текстовое сообщение на канал. 
            Тип содержимого может быть указан дополнительно. 
            Если он не установлен, он устанавливается в пустую строку, 
            позволяя пользовательскому обработчику использовать его по умолчанию 
            по своему усмотрению.')
            ->setHidden(false);
    }

    /**
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->PHPAMIClientService->open();
        $response = $this->PHPAMIClientService->send(new Action\SendTextAction(
            channel: $input->getArgument('channel'),
            message: $input->getArgument('message'),
            contentType: 'Text'
        ));

        $output->writeln($response->getRawContent());

        return 0;
    }
}
