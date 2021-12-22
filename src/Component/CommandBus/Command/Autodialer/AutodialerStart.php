<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Service\SSEPublisherService;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Запускает процесс "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerStart extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(
        private SSEPublisherService $SSEPublisher
    )
    {
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "id" => [
                            new Assert\Positive()
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("id"));

        if (!$autodialer->getQueueName()) {
            throw new Http\NotFoundException("Autodialer queue name not found");
        }

        $autodialer->setStatus("process");

        $this->getEntityManager()
            ->persist(
                new Entity\AutodialerJournal(
                    $autodialer,
                    $this->getUser(),
                    "Процесс автообзвона запущен"
                )
            );

        $this->SSEPublisher->emitAdministration("autodialer-journal-change", []);

        $this->getEntityManager()->flush();
    }
}
