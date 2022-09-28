<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\InternalServerError;
use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

class ContactGetQueueList extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'owner_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        'project_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        'offset' => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero(),
                            ]),
                        ],
                        'count' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var \App\Repository\ContactsQueueRepository $contactQueRepository */
        $contactQueRepository = $this->getRepository(Entity\ContactsQueue::class);

        try {
            // Получить список контактов очереди.
            $paginator = $contactQueRepository
                ->fetch(
                    project_id: (int) $input->getParameter('project_id', 0),
                    owner_id: (int) $input->getParameter('owner_id', 0),
                    offset: (int) $input->getParameter('offset', 0),
                    count: (int) $input->getParameter('count', 0)
                );
        } catch (Exception $e) {
            $this->logger->critical($e->getMessage(), [
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTrace(),
            ]);
            throw new InternalServerError('При получении списка произошла ошибка!');
        }

        $output->write([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => $this->normalizer->normalize($paginator->getQuery()->getResult()),
        ]);
    }
}
