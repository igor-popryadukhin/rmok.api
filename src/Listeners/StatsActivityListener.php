<?php


namespace Src\Listeners;


use DateTime;
use Doctrine\DBAL\ConnectionException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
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
     *
     * @throws NonUniqueResultException
     */
    public function prePersist(StatsActivity $activity)
    {
        $types = [
            StatsActivityType::SPEAKING_TIME,
            StatsActivityType::HEARS_BEEPS
        ];

        if ($activity instanceof StatsActivity && in_array($activity->getType(), $types)) {

            $prevActivity = $this->getPreviousActivity($activity);

            if($prevActivity instanceof StatsActivity) {
                $activity->setPreviousDiff(
                    $activity->getStartActionAt(true) - $prevActivity->getEndActionAt(true)
                );
            } else {
                $activity->setPreviousDiff(0);
            }
        }
    }

    /**
     * Вернёт сущность предыдущего действия типа StatsActivityType::SPEAKING_TIME и StatsActivityType::HEARS_BEEPS
     *
     * @param StatsActivity $activity
     *
     * @return StatsActivity|null
     * @throws NonUniqueResultException
     */
    private function getPreviousActivity(StatsActivity $activity)
    {
        return $this->entityManager->createQueryBuilder()
            ->select("sa")
            ->from(StatsActivity::class, "sa")
            ->andWhere("sa.user = :user_id")
            ->andWhere($this->entityManager->getExpressionBuilder()->in("sa.type", ":types"))
            ->andWhere("sa.end_action_at < :start_action_at")
            ->setParameters([
                "user_id" => $activity->getUser()->getId(),
                "start_action_at" => $activity->getStartActionAt(),
                "types" => [
                    //StatsActivityType::convert(StatsActivityType::SPEAKING_TIME),
                    StatsActivityType::convert(StatsActivityType::HEARS_BEEPS)
                ]
            ])
            ->addOrderBy("sa.start_action_at", "DESC")
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}