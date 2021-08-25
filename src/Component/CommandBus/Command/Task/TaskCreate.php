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
use Src\Exception\Http\InternalServerError;
use Src\Exception\Http\NotFoundException;
use Src\Validator\Constraints\Unixtime;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class TaskCreate extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle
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
     * @throws \Src\Exception\Http\InternalServerError
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output): JsonResponse
    {
        $contact = null;
        if ($input->hasParameter("contact_id")) {
            $contact = $this->getRepository(Entity\Contact::class)
                ->find($input->getParameter("contact_id"));

            if (!$contact instanceof Entity\Contact) {
                throw new InternalServerError("Contact unavailable");
            }
        }

        // Если не передать performer_id, то задача будет создана для текущего пользователя
        if ($input->hasParameter("performer_id")) {
            $performer = $this->getRepository(Entity\User::class)
                ->find($input->getParameter("performer_id"));

            if (!$performer instanceof Entity\User) {
                throw new NotFoundException("Performer not found", "performer_not_found");
            }
        } else if ($contact instanceof Entity\Contact) {
            // Исполнитель
            $performer = $contact->getOwner();
        }else {
            $performer = $this->getUser();
        }

        $task = new Entity\Task(
            $performer,         // Исполнитель
            $this->getUser()    // Автор
        );

        $plannedFor = new DateTime("now", $performer->getTz() ?? new DateTimeZone("Europe/Moscow"));
        $plannedFor->setTimestamp($input->getParameter("planned_for"));
        $task->setPlannedFor($plannedFor);

        $task->setDescription($this->purifier->purify($input->getParameter("description", "")));
        $task->setType($input->getParameter("type", "task"));
        $task->setContact($contact);
        $task->setProject($contact->getProject());

        $this->getEntityManager()->persist($task);
        $this->getEntityManager()->flush();

        return $this->json([
            "id" => $task->getId()
        ], Response::HTTP_CREATED);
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
                        "planned_for" => [
                            new Unixtime()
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