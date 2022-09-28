<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\NotFoundException;
use App\Validator\Constraints\Unixtime;
use DateTime;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Редактирует задачу.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskEdit extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        'planned_for' => [
                            new Assert\Optional([
                                new Unixtime(),
                            ]),
                        ],
                        'contact_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'performer_id' => [
                            new Assert\Optional(),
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
        $task = $this->getRepository(Entity\Task::class)->find($input->getParameter('id'));

        if (!$task instanceof Entity\Task) {
            throw new NotFoundException('Task not found');
        }

        $task->setPlannedFor(new DateTime($input->getParameter('planned_for')));

        if ($task->getOwner() instanceof Entity\User) {
            $task->setTimezone($task->getOwner()->getTimezone());
        }

        $task->setDescription($input->getParameter('description', ''));
        $task->setType($input->getParameter('type', 'task'));

        $this->getEntityManager()->flush();
    }
}
