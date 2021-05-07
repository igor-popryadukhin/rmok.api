<?php


namespace Src\Listeners;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\DBAL\RoleUseType;
use Src\DBAL\StatsActivityType;
use Src\DBAL\UserStatusType;
use Src\Entity\StatsActivity;
use Src\Entity\User;

/**
 * Class StatsActivityListener
 *
 * @package Src\Listeners
 */
class StatsActivityListener
{
    private EntityManagerInterface $entityManager;

    /**
     * UserListener constructor.
     *
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * @param StatsActivity $activity
     * @throws \Doctrine\DBAL\ConnectionException
     */
    public function prePersist(StatsActivity $activity)
    {

        if ($activity instanceof StatsActivity &&
            $activity->getType() == StatsActivityType::SPEAKING_TIME) {

            $prevActivity = $this->getPreviousActivity($activity);

            if($prevActivity instanceof StatsActivity) {
                $activity->setPreviousDiff(
                    $activity->getStartActionAt() - $prevActivity->getEndActionAt()
                );
            } else {
                $activity->setPreviousDiff(0);
            }

        }

    }

    /**
     * Вернёт сущность предыдущего действия типа StatsActivityType::SPEAKING_TIME
     *
     * @param StatsActivity $activity
     * @return StatsActivity|null
     */
    private function getPreviousActivity(StatsActivity $activity)
    {

        $query = $this->entityManager->createQuery(
            'SELECT p
                FROM Src\Entity\StatsActivity p
                WHERE 
                    p.user=:user AND p.type=:type AND p.end_action_at<:start_action_at
                ORDER BY p.end_action_at DESC'
        )->setParameter('user', $activity->getUser())
            ->setParameter('start_action_at', new DateTime($activity->getStartActionAt()))
            ->setParameter('type', 1)
            ->setMaxResults(1);

        return $query->getOneOrNullResult();

    }
}