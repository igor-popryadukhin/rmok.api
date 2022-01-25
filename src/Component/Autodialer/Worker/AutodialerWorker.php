<?php

namespace App\Component\Autodialer\Worker;

use App\Component\Autodialer\{AbstractDaemonCommand,
    DBAL\CallStateProgressType,
    DBAL\DialStatusType,
    Message\AMIOriginateEvent,
    PBXManager};
use App\Entity as Entity;
use App\Service as Service;
use DateTime;
use DateTimeZone;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;
use LogicException;
use PHPAMI\Action as Action;
use PHPAMI\Client\PHPAMIClientException;
use PHPAMI\Event as AMIEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\{Console\Helper\Table,
    Console\Input\InputInterface,
    Console\Input\InputOption,
    Console\Output\OutputInterface,
    HttpKernel\KernelInterface,
    Messenger\MessageBusInterface,
    Process\Process
};

/**
 * Рабочий для совершения автообзвона по списку.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerWorker extends AbstractDaemonCommand
{
    /**
     * Код состояния критической ошибки
     */
    public const RETURN_CODE_CRITICAL_ERROR = 1;

    protected static $defaultName = "autodialer:worker";
    /** @var \App\Entity\Autodialer|null */
    private Entity\Autodialer|null $autodialer = null;
    private Table $table;
    private array $tableHeaders = [];
    private array $tableRows = [
        "available" => [
            "title" => "Свободные операторы",
            "value" => 0
        ],
        "callers" => [
            "title" => "Совершают вызов",
            "value" => 0
        ],
        "holdtime" => [
            "title" => "Общее время ожидания",
            "value" => 0
        ],
        "talktime" => [
            "title" => "Общее время разговора",
            "value" => 0
        ],
        "longestholdtime" => [
            "title" => "Самое долгое время удержания",
            "value" => 0
        ],
    ];
    private int $lastTimeOriginateCall = 0;
    /** @var array Не обработанные сообщения AMI */
    private array $eventStack = [];
    /**
     * Сводка очереди.
     * Данные предоставляет Asterisk.
     *
     * @var array|string[]
     */
    private array $queueSummary = [
        "queue" => null, // Наименование очереди
        "available" => 0, // Доступно в очереди
        "callers" => 0, // Выполняют вызов
        "holdtime" => 0, // Время ожидания
        "talktime" => 0, // Время разговора
        "longestholdtime" => 0,
    ];
    /** @var array Агенты */
    private array $agents = [];
    /**
     * Количество доступных линий.
     */
    private int $originateCount = 0;
    private PBXManager $PBXManager;
    private InputInterface $input;
    private OutputInterface $output;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface             $entityManager
     * @param \App\Service\PHPAMIClientService                 $PHPAMIClient
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \Symfony\Component\HttpKernel\KernelInterface    $kernel
     * @param \App\Service\SSEPublisherService                 $SSEPublisherService
     * @param string                                           $sseSubscriberDomain
     * @param \Psr\Log\LoggerInterface                         $autodialerLogger
     */
    public function __construct(
        private EntityManagerInterface      $entityManager,
        private Service\PHPAMIClientService $PHPAMIClient,
        private MessageBusInterface         $messageBus,
        private KernelInterface             $kernel,
        private Service\SSEPublisherService $SSEPublisherService,
        private string                      $sseSubscriberDomain,
        private LoggerInterface             $autodialerLogger
    )
    {
        $this->PBXManager = new PBXManager($PHPAMIClient->getAmiClient());
        parent::__construct();
    }

    /**
     * @return void
     * @ignore
     */
    protected function configure()
    {
        $this->setName("autodialer:worker")
            ->setDescription("Запускает процесс авто дозвона.")
            ->addArgument(
                "id",
                InputOption::VALUE_REQUIRED,
                "Идентификатор параметра авто обзвона."
            )->addOption(
                "originate-channel-format",
                null,
                InputOption::VALUE_OPTIONAL,
                "Формат строки канала, по которому должен исходить вызов (%s = номер)",
                "Local/%s@from-ami/n"
            )->addOption(
                "originate-context",
                null,
                InputOption::VALUE_OPTIONAL, "Контекст",
                "to-operator"
            )->addOption(
                "queue-time",
                null,
                InputOption::VALUE_OPTIONAL,
                "Агент будет недоступен в течении (N сек.) времени после завершения диалога (по умолчания 30 сек.)",
                30
            )->addOption(
                "show-stats",
                null,
                InputOption::VALUE_NONE,
                "Отобразить статистику в виде таблицы."
            )->setHidden(true);
    }

    /**
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @ignore
     */
    protected function starting(InputInterface $input, OutputInterface $output): void
    {
        $this->autodialer = $this->getAutodialer($input->getArgument("id"));

        if (!$this->autodialer instanceof Entity\Autodialer) {
            throw new LogicException("Autodialer not found");
        }

        $this->input = $input;
        $this->output = $output;
        $this->table = new Table($output);
        $this->table->setStyle("box");

        // Открываю новое соединение AMI
        try {
            $this->autodialerLogger->info("Подключение к AMI...");
            $this->PHPAMIClient->setLogger(null);
            $this->PHPAMIClient->open();
        } catch (PHPAMIClientException $e) {
            $output->writeln([
                "<error>",
                "                                 ",
                "  Не удалось подключиться к AMI  ",
                "                                 ",
                "</error>",
            ]);
            exit();
        }

        // Белый список
        $this->PHPAMIClient->send(new Action\EventsAction("on"));
        $this->PHPAMIClient->send(new Action\FilterAction("AMDSTATUS|CALL_ID|OPERATOR_ID|DialBegin|DialEnd|OriginateResponse|Hangup|QueueSummary|QueueParams|QueueMember|QueueEntry|QueueStatusComplete|AgentCalled"));

        // Чёрный список
        $this->PHPAMIClient->send(new Action\FilterAction("!Event: TestEvent"));

        // Регистрация обработчиков
        $this->PHPAMIClient->registerEventListener([
            $this,
            "onAMIClientEvent"
        ], fn(AMIEvent\EventMessage $event) => !in_array($event->getName(), [
            // События которые не должны обрабатываться этим обработчиком.
            "QueueSummary",
            "QueueParams",
            "QueueMember",
            "QueueMemberStatus",
            "QueueMemberAdded",
            "QueueEntry",
            "QueueStatusComplete",
            "QueueSummaryComplete"
        ]));

        // Обработчик сводки очереди.
        $this->PHPAMIClient->registerEventListener([
            $this,
            "onAMIClientQueueSummaryHandler",
        ], fn(AMIEvent\EventMessage $event) => $event->getName() === "QueueSummary");

        // Обработчик статусов очереди
        $this->PHPAMIClient->registerEventListener([
            $this,
            "onAMIClientQueueStatusHandler",
        ], fn(AMIEvent\EventMessage $event) => in_array($event->getName(), [
            // Обрабатывает перечисленные события.
            "QueueParams",
            "QueueMember",
            "QueueMemberStatus",
            "QueueEntry",
            "QueueMemberAdded",
            "QueueMemberRemoved",
            "QueueCallerLeave",
            "QueueCallerJoin"
        ]));

        $this->setTimeout(1);

        $this->calculateStats($input);

        parent::starting($input, $output); // TODO: Change the autogenerated stub
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    protected function startIteration(InputInterface $input, OutputInterface $output): void
    {
        $this->PBXManager->queueSummary($this->autodialer->getQueueName());
        // Запрашивает статус очереди. SEE: https://wiki.asterisk.org/wiki/display/AST/Asterisk+13+ManagerAction_QueueStatus
        $this->PBXManager->queueStatus($this->autodialer->getQueueName());

        $this->agentsProcess();

        parent::startIteration($input, $output); // TODO: Change the autogenerated stub
    }

    /**
     * Execute будет вызываться в бесконечном цикле.
     *
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return int
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @throws \PHPAMI\Exception\PHPAMIException
     * @ignore
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->writeToCell("originate_count", "Совершение вызова", $this->originateCount);

        // Читаем AMI каждую секунду.
        $this->PHPAMIClient->process();

        // Каждые 10 секунд запускается обзвон согласно параметрам автодозвона.
        if (!(time() > $this->lastTimeOriginateCall + 10)) {
            return 0;
        }
        $this->lastTimeOriginateCall = time();

        // Проверить соединение с базой данных.
        $this->pingConnection($this->entityManager);

        // Извлекаю актуальные параметры автообзвона.
        $this->autodialer = $this->getAutodialer($input->getArgument("id"));

        // Получаю число свободных операторов.
        $limit = $this->freeOperatorsCount();

        if ($limit > 0 && $this->originateCount < $limit) {
            $this->originateCalls($this->autodialer, $limit);
        }

        return 0;
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     * @ignore
     */
    protected function finishIteration(InputInterface $input, OutputInterface $output): void
    {
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->renderTable();
        $this->sendStatistic();

        parent::finishIteration($input, $output);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @ignore
     */
    protected function finalize(InputInterface $input, OutputInterface $output): void
    {
        $this->calculateStats($input);

        // Дочитываем сообщения
        while ($this->originateCount > 0) {
            $this->PHPAMIClient->process();
            $this->sendStatistic();
            sleep(1);
        }

        $topic = sprintf("%s/autodialer/%d/messages", $this->sseSubscriberDomain, $this->autodialer->getId());
        $this->SSEPublisherService
            ->emitToTopic(
                topic: $topic,
                payload: [],
                async: false,
                private: false,
                type: "autodialer-worker-stats"
            );
        $this->SSEPublisherService
            ->emitToTopic(
                topic: $topic,
                payload: [],
                async: false,
                private: false,
                type: "autodialer-worker-agents"
            );

        $this->autodialerLogger->info("Отключение от AMI");
        $this->PHPAMIClient->close();

        $this->autodialerLogger->info("Отключение от базы данных");
        $this->entityManager->flush();
        $this->entityManager->close();

        parent::finalize($input, $output); // TODO: Change the autogenerated stub
    }

    /**
     * Совершает серию вызовов.
     *
     * @param \App\Entity\Autodialer $autodialer
     * @param int                    $limit
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    private function originateCalls(Entity\Autodialer $autodialer, int $limit)
    {
        // Вернёт необходимое количество элементов для совершения вызова.
        $callIterator = $this->getCallIterator(
            autodialerId: $autodialer->getId()
        );

        $i = 0;
        while ($callIterator->valid()) {
            if ($i >= $limit) { break; }

            /** @var Entity\AutodialerCall $call */
            $call = $callIterator->current();

            $youCanCall = false;
            if (!is_null($call->getContact()->getTimezone())) {
                $timeZoneName = $call->getContact()->getTimezone()->getName();

                // Позднее время клиента!
                $eveningContactDateTime = (new \DateTime("", new \DateTimeZone($timeZoneName)))
                    ->setTime(20, 0);
                // Раннее время клиента
                $morningContactDateTime = (new \DateTime("", new \DateTimeZone($timeZoneName)))
                    ->setTime(8, 0);

                // Текущее время клиента!
                $contactDateTime = new \DateTime("now", new \DateTimeZone($timeZoneName));

                if ($contactDateTime <= $eveningContactDateTime && $contactDateTime >= $morningContactDateTime) {
                    $youCanCall = true;
                }

                unset(
                    $morningContactDateTime,
                    $eveningContactDateTime,
                    $lateContactDateTime,
                    $contactDateTime,
                    $timeZoneName
                );
            }

            // Назначаю проект контакту.
            $call->getContact()->setProject($autodialer->getProject());

            if ($youCanCall) {
                if ($this->originateCall($call, $autodialer->getQueueName())) {
                    $i++;
                    $this->originateCount++;

                    $call->setProgress(CallStateProgressType::PROCESS);
                    $call->setIsCalling(true);
                    $call->setNew(false); // Уже не новый.
                    $call->spendAttempt(); // Потратил попытку.
                    $call->setLastCallAt(new DateTime()); // Дата и время последнего вызова.
                    $call->setNextCallInAt(null); // Обнуляю дату и время следующего вызова.
                }
            }

            $callIterator->next();

            // Что бы не было коллизий при генерации UniqueID на астериске.
            usleep(5000);
        }

        unset($callIterator);
    }

    /**
     * Извлекает параметр для текущего воркера.
     *
     * @param int $id
     *
     * @return \App\Entity\Autodialer|null
     */
    private function getAutodialer(int $id): ?Entity\Autodialer
    {
        return $this->entityManager->getRepository(Entity\Autodialer::class)->find($id);
    }

    /**
     * Возвращает итератор сущностей "AutodialerCall"
     *
     * @param int $autodialerId Идентификатор автодозвона.
     *
     * @return iterable<Entity\AutodialerCall>
     * @throws \Exception
     */
    private function getCallIterator(
        int $autodialerId
    ): iterable
    {
        return $this->entityManager
            ->getRepository(Entity\AutodialerCall::class)
            ->contactIterator(
                autodialerId: $autodialerId,
                next_call_in_at: new DateTime("now", new DateTimeZone("Europe/Moscow"))
            );
    }

    /**
     * Асинхронная обработка результата вызова.
     * Обработка команды ```new Action\ActionMessage(...$originateArgs)```
     *
     * @param \PHPAMI\Event\EventMessage $event
     *
     * @return void
     * @ignore
     */
    public function onAMIClientEvent(AMIEvent\EventMessage $event)
    {
        // Ловлю сообщение маркер начала сбора данных вызова.
        if ($event->getKey("Variable") === "CALL_ID" && is_int($event->getKey("Value"))) {
            $this->eventStack[$event->getKey("UniqueID")]["call_id"] = $event->getKey("Value");
            $this->eventStack[$event->getKey("UniqueID")]["external"] = DialStatusType::NO_CALL;
            $this->eventStack[$event->getKey("UniqueID")]["internal"] = DialStatusType::NO_CALL;
            $this->eventStack[$event->getKey("UniqueID")]["detected_machine"] = false;
        }

        $linkedId = $event->getKey("Linkedid"); // Идентификатор для группировки сообщений.

        // Если обрабатываемое сообщение относится к списку не обработанных сообщений.
        if (key_exists($linkedId, $this->eventStack)) {
            $this->getLogger()->debug("\n\n".$event->getRawContent() );

            // Если набор номера завершён.
            if ($event->getName() === "AgentCalled") {
                $this->eventStack[$linkedId]["operator"] = $event->getKey("MemberName");
            }

            // Если набор номера завершён.
            if ($event->getName() === "DialEnd" && $event->hasKey("Exten")) {
                // Определяю тип номера.
                if ($this->validateNumber($event->getKey("Exten"))) {
                    // Внешний абонент
                    $this->eventStack[$linkedId]["external"] = mb_strtolower($event->getKey("DialStatus"));
                } else {
                    // Внутренний абонент
                    $this->eventStack[$linkedId]["internal"] = mb_strtolower($event->getKey("DialStatus"));
                }
            }

            // Проверяю наличие признака автоответчика
            if ($event->getName() === "VarSet"
                && $event->hasKey("Variable")
                && $event->getKey("Variable") === "AMDSTATUS"
                && $event->getKey("Value") === "MACHINE"
            ) {
                $this->eventStack[$linkedId]["detected_machine"] =  true;
            }

            // Любой Hangup признак завершения сбора данных и отправка в очередь для обработки.
            if ($event->getName() === "Hangup") {
                $this->autodialerLogger->debug("Package complete.", $this->eventStack[$linkedId]);
                $this->originateCount--;

                $this->messageBus->dispatch(new AMIOriginateEvent($this->eventStack[$linkedId]));


                // Удаляю
                unset($this->eventStack[$linkedId]);
            }

        }
    }

    /**
     * Обработчик события "QueueSummary"
     * Эт основная информация очереди вызова.
     * Необходимые привилегии: agent,all
     *
     * @see https://wiki.asterisk.org/wiki/display/AST/Asterisk+16+ManagerAction_QueueSummary
     * @see https://wiki.telefon1c.ru/kb:asterisk:ami:queuesummary
     *
     * @param \PHPAMI\Event\QueueSummaryEvent $event
     *
     * @return void
     */
    public function onAMIClientQueueSummaryHandler(AMIEvent\QueueSummaryEvent $event)
    {
        foreach ($this->queueSummary as $key => $item) {

            $this->queueSummary[$key] = $event->getKey($key);

            if (key_exists($key, $this->tableRows)) {
                switch ($key) {
                    case "holdtime":
                    case "talktime":
                    case "longestholdtime": {
                        if ($event->getKey($key) > 86400) {
                            $this->tableRows[$key]["value"] = gmdate("z д. H:i:s", $event->getKey($key));
                        } else {
                            $this->tableRows[$key]["value"] = gmdate("H:i:s", $event->getKey($key));
                        }
                        break;
                    }
                    default: {
                        $this->tableRows[$key]["value"] = $event->getKey($key);
                    }
                }
            }
        }
    }

    /**
     * Обрабатывает события действия "QueueStatus"
     *
     * @see https://wiki.asterisk.org/wiki/display/AST/Asterisk+16+ManagerAction_QueueStatus
     * @param \PHPAMI\Event\QueueSummaryEvent $event
     *
     * @return void
     */
    public function onAMIClientQueueStatusHandler(AMIEvent\EventMessage $event)
    {
        /*
         * Задача состоит в том, что периодически приходят сообщения со статусами агента.
         * Мы должны сохранить статусы каждого агента очереди в массив.
         * В качестве ключа в массиве используется имя агента (оно уникальное).
         *
         * На основе этих и других данных будем принимать решения сколько линий занимать.
         */
        if ($event instanceof AMIEvent\QueueMemberEvent) {

            $memberName = $event->getKey("name");
            if (!key_exists($memberName, $this->agents)) {
                $member = $this->findUserByLogin($memberName);
                $this->agents[$memberName] = [];

                if ($member instanceof Entity\User) {
                    $this->agents[$memberName]["user_name"] = $member->getFullName();
                }

                unset($member);

            }

            // Логин/имя участника (фактически это логин в системе RMOK)
            $this->agents[$memberName]["login"] = $memberName;

            $this->agents[$memberName]["status"] = $event->getStatus();
            $this->agents[$memberName]["location"] = $event->getKey("location");
            $this->agents[$memberName]["in_call"] = $event->inCall();

            if (!key_exists("paused", $this->agents[$memberName])) {
                $this->agents[$memberName]["paused"] = $event->isPaused();
            }

            $this->agents[$memberName]["wrap_up_time"] = $event->getKey("WrapUpTime");
            $this->agents[$memberName]["abandoned"] = $event->getKey("Abandoned");
            $this->agents[$memberName]["login_time_at"] = $event->getKey("LoginTime");
            $this->agents[$memberName]["last_call_at"] = $event->getKey("LastCall");
            $this->agents[$memberName]["last_pause"] = $event->getKey("LastPause");
        } else if ($event->getName() === "QueueMemberRemoved") {
            $memberName = $event->getKey("MemberName");
            if (key_exists($memberName, $this->agents)) {
                unset($this->agents[$memberName]);
            }
        }
    }

    /**
     * Совершает вызов посредством AMI.
     *
     * @param \App\Entity\AutodialerCall $call Параметры для совершения вызова.
     *
     * @return bool Вернёт true при успешном завершении.
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    private function originateCall(Entity\AutodialerCall $call, string $exten): bool
    {
        $this->autodialerLogger->info(sprintf("Совершение вызова абоненту %s", $call->getContact()->getFullName()), [
            "call_id" => $call->getId(),
            "autodialer_id" => $call->getAutodialer()->getId(),
            "attempts_left" => $call->getAttemptsLeft(),
            "contact_id" => $call->getContact()->getId(),
            "contact_name" => $call->getContact()->getFullName()
        ]);

        // TODO: Сделать проверки
        $criteria = Criteria::create()
            ->andWhere(Criteria::expr()->eq("type", "phone"));
        $number = $call->getContact()
            ->getContactDetails()
            ->matching($criteria)
            ->first()?->getValue();

        unset($criteria);

        return $this->PBXManager->originate(
            exten: $exten,
            channel: sprintf($this->input->getOption("originate-channel-format"), $number),
            context: $this->input->getOption("originate-context"),
            callerID: $number,
            priority: $call->getPriority() ?? 1,
            timeout: $call->getAutodialer()->getPickupTimeout() * 1000,
            variables: [
                "CALL_ID" => $call->getId()
            ]
        );
    }

    /**
     * Вернёт количество свободных операторов в данный момент.
     *
     * @return int
     */
    private function freeOperatorsCount(): int
    {
        $total = 0;
        foreach ($this->agents as $agent) {
            // N секунд ещё занят
            if ($agent["status"] === "not_inuse" && time() > ((int)$agent["last_call_at"] + (int)$this->input->getOption("queue-time"))) {
                $total++;
            }
        }
        return $total;
    }

    /**
     *
     * @return void
     */
    private function sendStatistic()
    {
        $topic = sprintf("%s/autodialer/%d/messages", $this->sseSubscriberDomain, $this->autodialer->getId());
        $payload[] = [
            "icon" => "mdi-glass-cocktail",
            "title" => "Свободные операторы",
            "color" => "#4caf50",
            "value" => $this->freeOperatorsCount()
        ];

        // Горячая сводка
        $this->SSEPublisherService
            ->emitToTopic(
                topic: $topic,
                payload: $payload,
                async: false,
                private: false,
                type: "autodialer-worker-stats"
            );

        // Информация о состоянии агентов.
        $this->SSEPublisherService
            ->emitToTopic(
                topic: $topic,
                payload: array_values($this->agents),
                async: false,
                private: false,
                type: "autodialer-worker-agents"
            );
        unset($topic, $stats);
    }


    /**
     * @param string $number
     *
     * @return bool
     */
    private function validateNumber(string $number): bool
    {
        try {
            return PhoneNumberUtil::getInstance()->isValidNumber(PhoneNumberUtil::getInstance()->parse($number, "RU"));
        } catch (NumberParseException $ignore) {
            return false;
        }
    }

    /**
     * @param string     $key
     * @param string     $title
     * @param string|int $value
     *
     * @return void
     */
    private function writeToCell(string $key, string $title, string|int $value)
    {
        if (key_exists($key, $this->tableRows)) {
            $this->tableRows[$key]["title"] = $title;
            $this->tableRows[$key]["value"] = $value;
        } else {
            $this->tableRows[$key] = [
                "title" => $title,
                "value" => $value,
            ];
        }
    }

    /**
     * @return void
     */
    private function renderTable (): void
    {
        if ($this->input->getOption("show-stats")) {
            $this->table->setHeaders($this->tableHeaders);

            $rows = [];
            foreach ($this->tableRows as $row) {
                $rows[] = [$row["title"], $row["value"]];
            }
            $this->table->setRows($rows);
            $this->clearConsole();
            $this->table->render();
        }
    }

    /**
     * @return void
     */
    private function clearConsole(): void
    {
        $this->output->write(sprintf("\033\143"));
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface $input
     *
     * @return void
     */
    private function calculateStats(InputInterface $input)
    {
        $process = new Process([
            "php",
            "bin/console",
            "autodialer:calculation",
            $input->getArgument("id")
        ], $this->kernel->getProjectDir(), null, null, 0);
        $process->start();

        unset($process);
    }

    /**
     * @param string $login
     *
     * @return \App\Entity\User
     */
    private function findUserByLogin(string $login)
    {
        return $this->entityManager->getRepository(Entity\User::class)->findOneBy(["login" => $login]);
    }

    /**
     * Данный метод отслеживает состояние агентов, а так же изменяет состояние в зависимости от параметров.
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    private function agentsProcess()
    {
        foreach ($this->agents as $key => $agent) {
            if ($agent["status"] === "in_use" && $agent["paused"] === false) {
                // Если агент разговаривает

                $this->getLogger()->debug(sprintf("Агент \"%s\" уходит на паузу", $agent["user_name"]), $agent);

                $this->agents[$key]["paused"] = true;
                $this->PBXManager
                    ->queuePauseMember($this
                        ->autodialer->getQueueName(), $agent["location"], true);

            } else if ($agent["status"] === "not_inuse" && $agent["paused"] === true && time() > ((int)$agent["last_call_at"] + (int)$this->input->getOption("queue-time"))) {
                // Если агент не разговаривает и на паузе и последний вызов N секунд назад.

                $this->getLogger()->debug(sprintf("Агент \"%s\" возвращается", $agent["user_name"]), $agent);

                $this->agents[$key]["paused"] = false;
                $this->PBXManager
                    ->queuePauseMember($this
                        ->autodialer->getQueueName(), $agent["location"], false);

            }
        }
    }
}