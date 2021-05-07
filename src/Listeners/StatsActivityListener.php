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
        /* if ($activity instanceof StatsActivity) {

            if ($activity->getType() == StatsActivityType::SPEAKING_TIME) {

                
                $prevActivity = $this->getPreviousActivity($activity);

                if($prevActivity instanceof StatsActivity) {
                    $activity->setType(StatsActivityType::SPEAKING_TIME);
                    //$time =
                    $activity->setPreviousDiff(1000);
                    //$activity->setPreviousDiff(
                        //$activity->getStartActionAt()->getTimestamp() - $prevActivity->getEndActionAt()->getTimestamp()
                    //);
                    $this->entityManager->persist($activity);
                } else {
                    $activity->setPreviousDiff(3);
                    //$this->entityManager->persist($activity);
                }

            }

        } */

    }

    /**
     * Вернёт сущность предыдущего действия типа StatsActivityType::SPEAKING_TIME
     *
     * @param StatsActivity $activity
     * @return StatsActivity|null
     */
    private function getPreviousActivity(StatsActivity $activity)
    {

        return $this->entityManager
            ->getRepository(StatsActivity::class)
            ->findOneBy([
                "type" => StatsActivityType::SPEAKING_TIME,
                "user" => $activity->getUser()->getId(),
                "organization" => $activity->getUser()->getOrganization(),
            ]);
        /*
        return $this->entityManager
            ->getRepository(StatsActivity::class)
            ->findOneBy([
                "type" => StatsActivityType::SPEAKING_TIME,
                "user" => $activity->getUser(),
                "end_action_at" => '<' . $activity->getStartActionAt()->getTimestamp()
            ],['end_action_at' => 'DESC']); */

    }
}