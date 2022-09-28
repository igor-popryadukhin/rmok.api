<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\InternalServerError;
use App\Exception\Http\NotFoundException;
use App\Service\SSEPublisherService;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Создаёт задачу.
 */
class TaskCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    use ComputePendingCountTrait;

    public function __construct(
        private SSEPublisherService $SSEPublisherServices
    ) {
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'planned_for' => [
                            new Assert\Required(),
                        ],
                        'contact_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'performer_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'type' => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    'choices' => ['call', 'task', 'meeting', 'letter', 'other'],
                                    'multiple' => false,
                                ]),
                            ]),
                        ],
                        'description' => [
                            new Assert\Optional(),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $contact = null;
        if ($input->hasParameter('contact_id')) {
            $contact = $this->getRepository(Entity\Contact::class)
                ->find($input->getParameter('contact_id'));

            if (!$contact instanceof Entity\Contact) {
                throw new InternalServerError('Contact unavailable');
            }
        }

        // Если не передать performer_id, то задача будет создана для текущего пользователя
        if ($input->hasParameter('performer_id')) {
            $performer = $this->getRepository(Entity\User::class)
                ->find($input->getParameter('performer_id'));

            if (!$performer instanceof Entity\User) {
                throw new NotFoundException('Performer not found', 'performer_not_found');
            }
        } elseif ($contact instanceof Entity\Contact) {
            // Исполнитель
            $performer = $contact->getOwner();
        } else {
            $performer = $this->getUser();
        }

        $task = new Entity\Task(
            $performer,         // Исполнитель
            $this->getUser()    // Автор
        );

        $task->setPlannedFor(new \DateTime($input->getParameter('planned_for')));

        if ($task->getOwner() instanceof Entity\User) {
            $task->setTimezone($task->getOwner()->getTimezone());
        }

        $task->setDescription($input->getParameter('description', ''));
        $task->setType($input->getParameter('type', 'task'));
        $task->setContact($contact);
        $task->setProject($contact->getProject());

        $this->getEntityManager()->persist($task);
        $this->getEntityManager()->flush();

        // Вычисляет количество открытых задач и записывает значение
        $this->compute($task);

        $this->getEntityManager()->flush();

        $output->write([
            'id' => $task->getId(),
        ]);
    }
}
