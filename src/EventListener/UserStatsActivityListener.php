<?php


namespace Src\EventListener;


use Doctrine\ORM\EntityManagerInterface;
use Src\DBAL\StatsActivityType;
use Src\Entity\StatsActivity;
use Src\Entity\User;

/**
 * Class UserListener
 *
 * @package Src\Listeners
 */
class UserStatsActivityListener
{
    private $oldStatus;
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
     * @param $entity
     */
    public function postLoad(User $entity)
    {
        $this->oldStatus = $entity->getStatus(); // Сохранить значение статуса до того как оно будет изменено !!!
    }

    /**
     * @param $entity
     */
    public function postUpdate(User $entity)
    {

        // @TODO Разобраться и справить
        // Если условие выполнится значит статус изменился.
//        if ($this->oldStatus !== $entity->getStatus()) {
//
//            // Если статус изменили и статус означает факт перерыва то создаём соответствующую запись в базе данных.
//            // Только оператор может измерять прибывание на перерыве
//            // TODO: ROLE_FIX
//            if ($entity->getStatus() === UserStatusType::COFFEE_BREAK and $entity->getRole()->getUse() === RoleUseType::FOR_CALLS) {
//
//                // Начался перерыв
//                $statsActivity = new StatsActivity();
//                $statsActivity->setProject($entity->getProject());
//                $statsActivity->setGroup($entity->getGroup());
//                $statsActivity->setOrganization($entity->getOrganization());
//                $statsActivity->setUser($entity);
//                $statsActivity->setType(StatsActivityType::COFFEE_BREAK);
//                $statsActivity->setStartActionAt(new DateTime());
//
//                $this->entityManager->persist($statsActivity);
//                $this->entityManager->flush();
//
//                                                                                        // TODO: ROLE_FIX
//            } else if ($entity->getStatus() === UserStatusType::AVAILABLE and $entity->getRole()->getUse() === RoleUseType::FOR_CALLS) {
//                // Если это условие выполнено то это означает что пользователь установил статус UserStatusType::AVAILABLE
//                // Перерыв закончился
//                $statsActivity = $this->getLastActivity($entity);
//
//                if ($statsActivity instanceof StatsActivity) {
//                    $statsActivity->setEndActionAt(new DateTime());
//                    $this->entityManager->flush();
//                }
//            }
//        }

    }

    /**
     * Вернёт сущность последнего действия текущего типа StatsActivityType::COFFEE_BREAK
     *
     * @return StatsActivity|null
     */
    private function getLastActivity(User $user): ?StatsActivity
    {
        return $this->entityManager
            ->getRepository(StatsActivity::class)
            ->findOneBy([
                "type" => StatsActivityType::COFFEE_BREAK,
                "user" => $user->getId(),
                "organization" => $user->getOrganization(),
                "end_action_at" => null //
            ]);
    }
}
