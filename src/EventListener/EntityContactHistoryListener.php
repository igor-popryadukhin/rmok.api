<?php


namespace Src\EventListener;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Psr\Log\LoggerInterface;
use Src\DBAL\ContactHistoryType;
use Src\DBAL\StatsActivityType;
use Src\Entity as Entity;
use Src\Service\WebHookService;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\Security;

/**
 * Слушатель
 *
 * Class EntityContactHistoryListener
 *
 * @package Src\Listeners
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
     * @param Entity\ContactHistory $contactHistory
     *
     */
    public function prePersist(Entity\ContactHistory $contactHistory)
    {

        if ($contactHistory->getType() === ContactHistoryType::CALL) {
            try {
                /*
                 * Сохраняю статистику звонка.
                 *
                 */
                $this->speakingTime($contactHistory); // Время в разговоре
                $this->hearsBeeps($contactHistory); // Время прослушивания гудков
            } catch (Exception $exception) {
                $this->logger->critical($exception->getMessage(), [
                    "code" => $exception->getCode(),
                    "file" => $exception->getFile(),
                    "line" => $exception->getLine()
                ]);
            }
        }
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
     * Данный метод будет вызываться каждый раз, когда изменяется сущность.
     *
     * @param Entity\ContactHistory $contactHistory
     */
    public function postUpdate(Entity\ContactHistory $contactHistory)
    {
        // TODO: Реализуй обработку события!
    }

    /**
     * Будет выполняться каждый раз, перед обновлением сущности ContactHistory
     *
     * @param Entity\ContactHistory $contactHistory
     */
    public function preUpdate (Entity\ContactHistory $contactHistory)
    {

    }

    /**
     * @param Entity\ContactHistory $contactHistory
     */
    private function callWebhook (Entity\ContactHistory $contactHistory)
    {
        try {
            $contact = $contactHistory->getContact();
            $url = $contact->getProject()->getOrganization()->getWebHookFirst();

            // На случай если конечная точка не установлена
            if (!empty($url)) {
                $data =
                    [
                        'type' => $contactHistory->getType(),
                        'lead' => [
                            'external_id' => $contact->getExternalId()
                        ],
                        'call' => [
                            'session_start_time' => $contactHistory->getSessionStartTime(), //->getTimestamp(),
                            'session_end_time' => $contactHistory->getSessionEndTime(),   //->getTimestamp(),
                            'start_time' => $contactHistory->getCallStartTime(),    //->getTimestamp(),
                            'end_time' => $contactHistory->getCallEndTime(),      //->getTimestamp(),
                            'direction' => $contactHistory->getDirection(),
                            'status' => $contactHistory->getStatus()->getName(),
                            'comment' => $contactHistory->getComment()
                        ]
                    ];

                $whService = new WebHookService();
                $whService->sendContactHistory($url, $data);
            }
        } catch (Exception $exception) {
            $this->logger->critical($exception->getMessage(), $data);
        }
    }

    /**
     * Сохранить статистику разговора в базу данных
     *
     * @param Entity\ContactHistory $contactHistory
     */
    private function speakingTime(Entity\ContactHistory $contactHistory)
    {
        if (($contactHistory->getCallStartTime() instanceof DateTime) and ($contactHistory->getCallEndTime() instanceof DateTime)) {
            $stats_activity = new Entity\StatsActivity();
            $stats_activity->setOrganization($contactHistory->getOwner()->getOrganization());
            $stats_activity->setUser($contactHistory->getOwner());
            $stats_activity->setGroup($contactHistory->getOwner()->getGroup());
            $stats_activity->setProject($contactHistory->getOwner()->getProject());
            $stats_activity->setType(StatsActivityType::SPEAKING_TIME);
            $stats_activity->setStartActionAt($contactHistory->getCallStartTime());
            $stats_activity->setEndActionAt($contactHistory->getCallEndTime());

            $this->entityManager->persist($stats_activity);
        }
    }

    /**
     * Сохранить статистику прослушивания гудков в базу данных
     *
     * @param Entity\ContactHistory $contactHistory
     */
    private function hearsBeeps(Entity\ContactHistory $contactHistory)
    {
        if ($contactHistory->getCallStartTime() instanceof DateTime) {
            // Если есть время разговора, запишем его как точку завершения гудков
            $endActionAt = $contactHistory->getCallStartTime();
        } else {
            // Или время завершения всей сессии будет завершающим отрезком.
            $endActionAt = $contactHistory->getSessionEndTime();
        }

        $stats_activity = new Entity\StatsActivity();
        $stats_activity->setOrganization($contactHistory->getOwner()->getOrganization());
        $stats_activity->setUser($contactHistory->getOwner());
        $stats_activity->setGroup($contactHistory->getOwner()->getGroup());
        $stats_activity->setProject($contactHistory->getOwner()->getProject());
        $stats_activity->setType(StatsActivityType::HEARS_BEEPS);
        $stats_activity->setStartActionAt($contactHistory->getSessionStartTime());
        $stats_activity->setEndActionAt($endActionAt); // Обрати внимание, что сюда нужно писать время когда клиент снял трубку!

        $this->entityManager->persist($stats_activity);
    }
}