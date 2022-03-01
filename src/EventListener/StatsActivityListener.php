<?php


namespace App\EventListener;


use App\DBAL\StatsActivityType;
use App\Entity\StatisticManagerEmployment;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;

/**
 * Class StatsActivityListener
 *
 * @package App\Listeners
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
     * @param StatisticManagerEmployment $activity
     *
     * @throws NonUniqueResultException
     */
    public function prePersist(StatisticManagerEmployment $activity)
    {
//        $types = [
//            StatsActivityType::SPEAKING_TIME,
//            StatsActivityType::HEARS_BEEPS
//        ];
//
//        if ($activity instanceof StatsActivity && in_array($activity->getName(), $types)) {
//
//            $prevActivity = $this->getPreviousActivity($activity);
//
//            if($prevActivity instanceof StatsActivity) {
//                $activity->setPreviousDiff(
//                    $activity->getStartActionAt(true) - $prevActivity->getEndActionAt(true)
//                );
//            } else {
//                $activity->setPreviousDiff(0);
//            }
//        }
    }

    /**
     * Вернёт сущность предыдущего действия типа StatsActivityType::SPEAKING_TIME и StatsActivityType::HEARS_BEEPS
     *
     * @param StatisticManagerEmployment $activity
     *
     * @return StatisticManagerEmployment|null
     * @throws NonUniqueResultException
     */
    private function getPreviousActivity(StatisticManagerEmployment $activity)
    {
        return $this->entityManager->createQueryBuilder()
            ->select("sa")
            ->from(StatisticManagerEmployment::class, "sa")
            ->andWhere("sa.user = :user_id")
            ->andWhere($this->entityManager->getExpressionBuilder()->in("sa.name", ":names"))
            ->andWhere("sa.end_action_at < :start_action_at")
            ->setParameters([
                "user_id" => $activity->getUser()->getId(),
                "start_action_at" => $activity->getStartActionAt(),
                "names" => [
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