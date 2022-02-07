<?php


namespace App\EventListener;

use App\Entity as Entity;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\Security;

/**
 * Слушатель
 *
 * Class EntityContactHistoryListener
 *
 * @package App\Listeners
 */
class EntityContactHistoryListener
{

    protected Security $security;
    private ?Entity\Status $oldStatus = null;
    private EntityManagerInterface $entityManager;
    private LoggerInterface $logger;
    private MessageBusInterface $messageBus;

    /**
     * ContactHistoryListener constructor.
     *
     * @param EntityManagerInterface $entityManager
     * @param Security               $security
     * @param LoggerInterface        $logger
     * @param MessageBusInterface    $messageBus
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        Security               $security,
        LoggerInterface        $logger,
        MessageBusInterface    $messageBus
    )
    {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->logger = $logger;
        $this->messageBus = $messageBus;
    }


    /**
     * Срабатывает при вызове EntityManager::persist().
     * Так же срабатывает для всех каскадных ассоциаций.
     *
     * @param Entity\ContactHistory $contactHistory
     *
     */
    public function prePersist(Entity\ContactHistory $contactHistory)
    {
        // TODO: Срабатывает при вызове EntityManager::persist().
    }

    /**
     * @param Entity\ContactHistory $entity
     */
    public function postPersist(Entity\ContactHistory $entity)
    {
        // TODO: Реализуй обработку события!
    }

    /**
     * @param Entity\ContactHistory $entity
     */
    public function postLoad(Entity\ContactHistory $entity)
    {
        $this->oldStatus = $entity->getStatus();
    }

    /**
     * Событие postUpdate происходит после операций обновления базы данных до данных объекта.
     * @param Entity\ContactHistory $contactHistory
     */
    public function postUpdate(Entity\ContactHistory $contactHistory): void
    {
        /*
         * Данный механизм позволяет установить последний
         * установленный статус контакту на основе исторической записи.
         */

        // Нахожу последнюю историческую запись контакта в проекте.
        $contactHistoryLast = $contactHistory
            ->getContact()
            ->getHistory()
            ->matching(Criteria::create()
                ->andWhere(Criteria::expr()
                    ->eq("project", $contactHistory->getContact()->getProject()))
            )->last();

        if ($contactHistoryLast instanceof Entity\ContactHistory) {
            $lastStatus = $this->entityManager->getRepository(Entity\ContactLastStatus::class)
                ->findOneBy([
                    "contact" => $contactHistoryLast->getContact()->getId(),
                    "project" => $contactHistoryLast->getProject()->getId()
                ]);

            if (!is_null($lastStatus)) {
                // Последний статус был найден и нам остаётся лишь обновить статус
                $lastStatus->setStatus($contactHistoryLast->getStatus());
            } else {
                // Последний статус не был найден, поэтому создаю новый.
                $lastStatus = new Entity\ContactLastStatus(
                    $contactHistoryLast->getContact(),
                    $contactHistoryLast->getProject(),
                    $contactHistoryLast->getStatus()
                );
                $this->entityManager->persist($lastStatus);
                $this->entityManager->flush();
            }
        }
    }

    /**
     * PreUpdate вызывается внутри EntityManager::flush()метода, прямо перед оператором SQL UPDATE.
     *
     * @param Entity\ContactHistory $contactHistory
     */
    public function preUpdate(Entity\ContactHistory $contactHistory): void
    {
        // TODO: PreUpdate вызывается внутри EntityManager::flush()метода, прямо перед оператором SQL UPDATE.
    }

//    /**
//     * @param Entity\ContactHistory $contactHistory
//     */
//    private function callWebhook(Entity\ContactHistory $contactHistory)
//    {
//        try {
//            $contact = $contactHistory->getContact();
//            $url = $contact->getProject()->getOrganization()->getWebHookFirst();
//
//            // На случай если конечная точка не установлена
//            if (!empty($url)) {
//                $data =
//                    [
//                        'type' => $contactHistory->getType(),
//                        'lead' => [
//                            'external_id' => $contact->getExternalId()
//                        ],
//                        'call' => [
//                            'session_start_time' => $contactHistory->getSessionStartTime(), //->getTimestamp(),
//                            'session_end_time' => $contactHistory->getSessionEndTime(),   //->getTimestamp(),
//                            'start_time' => $contactHistory->getCallStartTime(),    //->getTimestamp(),
//                            'end_time' => $contactHistory->getCallEndTime(),      //->getTimestamp(),
//                            'direction' => $contactHistory->getDirection(),
//                            'status' => $contactHistory->getStatus()->getName(),
//                            'comment' => $contactHistory->getComment()
//                        ]
//                    ];
//
//                $whService = new WebHookService();
//                $whService->sendContactHistory($url, $data);
//            }
//        } catch (Exception $exception) {
//            $this->logger->critical($exception->getMessage(), $data);
//        }
//    }
//
//    /**
//     * Сохранить статистику разговора в базу данных
//     *
//     * @param Entity\ContactHistory $contactHistory
//     */
//    private function speakingTime(Entity\ContactHistory $contactHistory)
//    {
//        if (($contactHistory->getCallStartTime() instanceof DateTime) and ($contactHistory->getCallEndTime() instanceof DateTime)) {
//            $stats_activity = new Entity\StatsActivity();
//            $stats_activity->setOrganization($contactHistory->getOwner()->getOrganization());
//            $stats_activity->setUser($contactHistory->getOwner());
//            $stats_activity->setGroup($contactHistory->getOwner()->getGroup());
//            $stats_activity->setProject($contactHistory->getOwner()->getProject());
//            $stats_activity->setName(StatsActivityType::SPEAKING_TIME);
//            $stats_activity->setStartActionAt($contactHistory->getCallStartTime());
//            $stats_activity->setEndActionAt($contactHistory->getCallEndTime());
//
//            $this->entityManager->persist($stats_activity);
//        }
//    }
//
//    /**
//     * Сохранить статистику прослушивания гудков в базу данных
//     *
//     * @param Entity\ContactHistory $contactHistory
//     */
//    private function hearsBeeps(Entity\ContactHistory $contactHistory)
//    {
//        if ($contactHistory->getCallStartTime() instanceof DateTime) {
//            // Если есть время разговора, запишем его как точку завершения гудков
//            $endActionAt = $contactHistory->getCallStartTime();
//        } else {
//            // Или время завершения всей сессии будет завершающим отрезком.
//            $endActionAt = $contactHistory->getSessionEndTime();
//        }
//
//        $stats_activity = new Entity\StatsActivity();
//        $stats_activity->setOrganization($contactHistory->getOwner()->getOrganization());
//        $stats_activity->setUser($contactHistory->getOwner());
//        $stats_activity->setGroup($contactHistory->getOwner()->getGroup());
//        $stats_activity->setProject($contactHistory->getOwner()->getProject());
//        $stats_activity->setName(StatsActivityType::HEARS_BEEPS);
//        $stats_activity->setStartActionAt($contactHistory->getSessionStartTime());
//        $stats_activity->setEndActionAt($endActionAt); // Обрати внимание, что сюда нужно писать время когда клиент снял трубку!
//
//        $this->entityManager->persist($stats_activity);
//    }
}