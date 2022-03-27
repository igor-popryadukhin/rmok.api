<?php

namespace App\Service;

use App\DBAL\TaskStateType;
use App\Entity as Entity;
use Doctrine\ORM\EntityManagerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TasksService
{
    public function __construct(
        private EntityManagerInterface $manager
    )
    {
    }

    /**
     * Считает количество здач.
     *
     * @param int    $user_id
     * @param int    $project_id
     * @param string $state
     *
     * @return int
     */
    public function count(int $user_id  = 0, int $project_id = 0, string $state = "pending"): int
    {
        $criteria = [
            "state" => $state
        ];

        if ($user_id) { $criteria["owner"] = $user_id; }
        if ($project_id) { $criteria["project"] = $project_id; }

        return $this->manager
            ->getRepository(Entity\Task::class)
            ->count($criteria);
    }

    /**
     * Закроет все задачи принадлежащие контакту $id
     *
     * @param int  $id Идентификатор контакта.
     * @param bool $flush
     */
    public function closeAllByContactId(int $id, bool $flush = true): void
    {
        $tqb = $this->manager->getRepository(Entity\Task::class)
            ->createQueryBuilder("t")
            ->update();

        $tqb = $tqb->set("t.state", "1");

        $tqb = $tqb->andWhere("t.contact = :contact_id")
            ->setParameter("contact_id", $id);

        $tqb = $tqb->andWhere("t.state = :state")
            ->setParameter("state", TaskStateType::convert(TaskStateType::PENDING, "db"));

        $tqb->getQuery()->execute();

        if ($flush) {
            $this->manager->flush();
        }
    }
}