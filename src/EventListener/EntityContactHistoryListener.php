<?php


namespace App\EventListener;

use App\Entity as Entity;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Слушатель
 *
 * Class EntityContactHistoryListener
 *
 * @package App\Listeners
 */
class EntityContactHistoryListener
{

    private EntityManagerInterface $entityManager;

    /**
     * ContactHistoryListener constructor.
     *
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(
        EntityManagerInterface $entityManager
    )
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Событие postPersist происходит для сущности после того, как сущность стала постоянной.
     * Оно будет вызываться после операций вставки в базу данных.
     * Сгенерированные значения первичного ключа доступны в событии postPersist.
     *
     * @param \App\Entity\ContactHistory $contactHistory
     */
    public function postPersist(Entity\ContactHistory $contactHistory): void
    {
        $this->contactHistorySynchronize($contactHistory);
    }

    /**
     * Событие postUpdate происходит после операций обновления базы данных до данных объекта.
     * @param Entity\ContactHistory $contactHistory
     */
    public function postUpdate(Entity\ContactHistory $contactHistory): void
    {
        $this->contactHistorySynchronize($contactHistory);
    }

    /**
     *
     * @param \App\Entity\ContactHistory $contactHistory
     *
     * @return void
     */
    private function contactHistorySynchronize (Entity\ContactHistory $contactHistory): void
    {
        // Для дальнейшей работы требуется проект.
        if (is_null($contactHistory->getContact()->getProject())) {
            return;
        }

        // Нахожу последнюю историческую запись контакта в проекте.
        $contactHistoryLast = $contactHistory
            ->getContact()
            ->getHistory()
            ->matching(Criteria::create()
                ->andWhere(Criteria::expr()
                    ->eq("project", $contactHistory->getContact()->getProject()))
            )->last();

        if ($contactHistoryLast instanceof Entity\ContactHistory) {
            $recentCall = $this->entityManager->getRepository(Entity\ContactHistoryRecentCall::class)
                ->findOneBy([
                    "contact" => $contactHistoryLast->getContact()->getId(),
                    "project" => $contactHistoryLast->getProject()->getId()
                ]);

            if (is_null($recentCall)) {
                $recentCall = new Entity\ContactHistoryRecentCall(
                    project: $contactHistoryLast->getProject(),
                    contact: $contactHistoryLast->getContact()
                );
            }

            $recentCall->setOwner($contactHistoryLast->getOwner());
            $recentCall->setStatus($contactHistoryLast->getStatus());
            $recentCall->setAudioRecordId($contactHistoryLast->getAudioRecordingId());
            $recentCall->setSessionStartTime($contactHistoryLast->getSessionStartTime());
            $recentCall->setSessionEndTime($contactHistoryLast->getSessionEndTime());
            $recentCall->setCallStartTime($contactHistoryLast->getCallStartTime());
            $recentCall->setCallEndTime($contactHistoryLast->getCallEndTime());
            $recentCall->setComment($contactHistoryLast->getComment());
            $recentCall->setCreatedAt($contactHistoryLast->getCreatedAt());
            $recentCall->setUpdatedAt(new \DateTime());

            if (!$this->entityManager->contains($recentCall)) {
                $this->entityManager->persist($recentCall);
            }

            $this->entityManager->flush();
        }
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