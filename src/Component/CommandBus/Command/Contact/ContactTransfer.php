<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\TaskStateType;
use App\Entity as Entity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Передача контактов пользователям.
 */
class ContactTransfer
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    use MatchAgainst;

    private MessageBusInterface $messageBus;

    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(
        private EntityManagerInterface $entityManager
    )
    {}

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "contact_ids" => [
                            new Assert\Required()
                        ],
                        "destination_user_ids" => [
                            new Assert\Required()
                        ],
                        "destination_project_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        // Идентификаторы пользователей
        $destinationUserIds = $input->getParameter("destination_user_ids");
        // Идентификаторы контактов
        $contactIdsCount = count($input->getParameter("contact_ids"));


        // Разделяю идентификаторы контактов на равные части
        $contactIdsChunks = array_chunk(
            $input->getParameter("contact_ids"),
            (int)round($contactIdsCount / count($destinationUserIds))
        );

        $this->getEntityManager()->beginTransaction();
        try {
            foreach ($contactIdsChunks as $contactIds) {
                $userId = array_shift($destinationUserIds);

                $this->transferContacts($contactIds, $userId, $input->getParameter("destination_project_id"));
                $this->transferOpenTasks($contactIds, $userId, $input->getParameter("destination_project_id"));
            }

            $this->getEntityManager()->commit();
        } catch (\Exception $exception) {
            $this->getEntityManager()->rollback();
            throw $exception;
        }
    }

    /**
     * Передача контактов.
     *
     * @param array    $contactIds
     * @param int      $userId
     * @param int|null $projectId
     *
     * @return void
     */
    private function transferContacts(array $contactIds, int $userId, int|null $projectId = null)
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->update(Entity\Contact::class, "c");

        $qb = $qb->set("c.owner", $userId);

        if ($projectId) {
            $qb = $qb->set("c.project", $projectId);
        }

        return $qb->andWhere($qb->expr()->in("c.id", ":ids"))
            ->setParameter("ids", $contactIds)
            ->getQuery()
            ->execute();
    }

    /**
     * Передача открытых задач.
     *
     * @param array    $contactIds
     * @param int      $userId
     * @param int|null $projectId
     *
     * @return float|int|mixed|string
     */
    private function transferOpenTasks(array $contactIds, int $userId, int|null $projectId = null): mixed
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->update(Entity\Task::class, "t");

        $qb = $qb->set("t.owner", $userId);

        if ($projectId) {
            $qb = $qb->set("t.project", $projectId);
        }

        return $qb
            ->andWhere("t.state = :state")
            // Только открытые задачи
            ->setParameter("state", TaskStateType::convertToDBValue(TaskStateType::PENDING))
            ->andWhere($qb->expr()->in("t.contact", ":ids"))
            ->setParameter("ids", $contactIds)
            ->getQuery()
            ->execute();
    }
}
