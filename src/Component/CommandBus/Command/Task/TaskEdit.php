<?php

namespace Src\Component\CommandBus\Command\Task;

use DateTime;
use DateTimeZone;
use Exception;
use HTMLPurifier;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Validator\Constraints\Unixtime;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class TaskEdit extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle
{

    private HTMLPurifier $purifier;

    public function __construct(HTMLPurifier $purifier)
    {
        $this->purifier = $purifier;
    }

    /**
     * @param InputInterface $input
     *
     * @return void
     * @throws Exception
     */
    public function beforeHandle(InputInterface $input)
    {
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return \Symfony\Component\HttpFoundation\JsonResponse
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output): JsonResponse
    {
        $task = $this->getRepository(Entity\Task::class)->find($input->getParameter("id"));

        if (!$task instanceof Entity\Task) {
            throw new NotFoundException("Task not found");
        }

        $plannedFor = new DateTime("now", $task->getOwner()->getTz() ?? new DateTimeZone("Europe/Moscow"));
        $plannedFor->setTimestamp($input->getParameter("planned_for"));
        $task->setPlannedFor($plannedFor);

        $task->setDescription($this->purifier->purify($input->getParameter("description", "")));
        $task->setType($input->getParameter("type", "task"));

        $this->getEntityManager()->flush();

        return $this->json([]);
    }

    /**
     * @param InputInterface $input
     *
     * @return mixed
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "planned_for" => [
                            new Assert\Optional([
                                new Unixtime()
                            ])
                        ],
                        "contact_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "performer_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "type" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "choices" => ["call", "task", "meeting", "letter", "other"],
                                    "multiple" => false
                                ])
                            ])
                        ],
                        "description" => [
                            new Assert\Optional()
                        ],
                    ]
                ])
            );
    }

}