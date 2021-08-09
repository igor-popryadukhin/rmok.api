<?php


namespace Src\Listeners;

use DateInterval;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Src\DBAL\ContactHistoryType;
use Src\DBAL\StatsActivityType;
use Src\DBAL\TaskStateType;
use Src\Entity as Entity;
use Src\Service\WebHookService;
use Symfony\Component\Security\Core\Security;

/**
 * Слушатель
 *
 * Class ContactHistoryListener
 *
 * @package Src\Listeners
 */
class ContactHistoryListener
{

    protected Security $security;
    private ?Entity\Status $oldStatus = null;
    private EntityManagerInterface $entityManager;
    private LoggerInterface $logger;

    /**
     * ContactHistoryListener constructor.
     *
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(EntityManagerInterface $entityManager, Security $security, LoggerInterface $logger)
    {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->logger = $logger;
    }


    /**
     * @param Entity\ContactHistory $contactHistory
     *
     */
    public function prePersist(Entity\ContactHistory $contactHistory)
    {
        $this->statusProcessing($contactHistory);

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
     * @param $entity
     */
    public function postPersist(Entity\ContactHistory $entity)
    {
        // TODO: Implement logic
    }

    /**
     * @param $entity
     */
    public function postLoad(Entity\ContactHistory $entity)
    {
        $this->oldStatus = $entity->getStatus();
    }

    /**
     * Данный метод будет вызываться каждый раз, когда изменяется сущность.
     *
     * @param $contactHistory
     */
    public function postUpdate(Entity\ContactHistory $contactHistory)
    {
        // Установить последний статус
        if ($contactHistory->getContact() instanceof Entity\Contact) {
            $contactHistory->getContact()->setLastStatus($contactHistory->getStatus());
        }

        $this->statusProcessing($contactHistory);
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
    private function statusProcessing (Entity\ContactHistory $contactHistory)
    {
        // Все дальнейшие действия при наличии статуса
        if ($contactHistory->getStatus() instanceof Entity\Status) {

            if (!$contactHistory->isExecutiveWebhook()) {
                // Выполни вызов конечной точки
                $this->callWebhook($contactHistory);
            }

            // Выполнение действий (единожды)
            if ($contactHistory->isExecutiveAction() === false) {
                // Флаг выставленный в true не позволит повторно выполнить действия.
                $contactHistory->setExecutiveAction(true);
                $this->entityManager->persist($contactHistory);

                // Коллекция действий для выполнения.
                foreach ($contactHistory->getStatus()->getActions() as $action) {
                    try {
                        $this->executeAction($action, $contactHistory);
                    } catch (Exception $exception) {
                        $this->logger->critical($exception->getMessage());
                    }
                }
            }

            $this->entityManager->flush();
        }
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
     * @param                $action
     * @param Entity\ContactHistory $contactHistory
     *
     * @throws Exception
     */
    private function executeAction($action, Entity\ContactHistory $contactHistory)
    {
        if (!key_exists("type", $action)) {
            throw new InvalidArgumentException("Не задан тип действия.");
        }
        if (!key_exists("data", $action)) {
            throw new InvalidArgumentException("Данные действия недействительны.");
        }

        switch ($action["type"]) {
            case "create_task":
                $this->createTask($action["data"], $contactHistory);
                break;
            case "send_email":
                $this->sendEmail($action["data"], $contactHistory);
                break;
        }
    }

    /**
     * @param                $data
     * @param Entity\ContactHistory $contactHistory
     *
     * @throws Exception
     */
    private function createTask($data, Entity\ContactHistory $contactHistory)
    {
        if (!key_exists("type", $data)) {
            throw new InvalidArgumentException("Не задан тип действия.");
        }

        if (!key_exists("unit", $data)) {
            throw new InvalidArgumentException("Не задана единица измерения.");
        }

        if (!key_exists("value", $data)) {
            throw new InvalidArgumentException("Не задано значение.");
        }

        if (!key_exists("description", $data)) {
            throw new InvalidArgumentException("Не задано описание.");
        }

        $task = new Entity\Task();
        $task->setType($data["type"]);
        $task->setDescription($data["description"]);
        $task->setAuthor($contactHistory->getOwner());
        $task->setPerformer($contactHistory->getOwner());
        $task->setContact($contactHistory->getContact());
        $task->setOrganization($contactHistory->getOwner()->getOrganization());
        $task->setProject($contactHistory->getContact()->getProject());
        $task->setState(TaskStateType::PENDING);

        $dts = "";
        if ($data["unit"] === "day") {
            $dts = sprintf("P%sD", $data["value"]);
        } elseif ($data["unit"] === "hour") {
            $dts = sprintf("PT%sH", $data["value"]);
        } elseif ($data["unit"] === "minute") {
            $dts = sprintf("PT%sS", $data["value"] * 60);
        } elseif ($data["unit"] === "second") {
            $dts = sprintf("PT%sS", $data["value"]);
        } else {
            $dts = sprintf("P%sH", 1);
        }

        $plannedFor = new DateTime();
        $plannedFor->add(new DateInterval($dts));
        $task->setPlannedFor($plannedFor);

        $this->entityManager->persist($task);
    }

    /**
     * @param                $data
     * @param Entity\ContactHistory $contactHistory
     */
    private function sendEmail($data, Entity\ContactHistory $contactHistory)
    {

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