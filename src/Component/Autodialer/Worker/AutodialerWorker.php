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
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;
use PHPAMI\Action as Action;
use PHPAMI\Client\PHPAMIClientException;
use PHPAMI\Event as AMIEvent;
use Predis as Predis;
use Symfony\Component\{Console\Input\InputInterface,
    Console\Input\InputOption,
    Console\Output\OutputInterface,
    HttpKernel\KernelInterface,
    Messenger\MessageBusInterface,
    Process\Process};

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

    /**
     * Список состояний устройств
     *
     * @var array|mixed
     */
    private array $deviceStateList = [];
    private Process $autodialerCalculationCallsRatio;
    private int $lastTimeOriginateCall = 0;
    private int $lastTimeQueueSummary = 0;
    private int $lastTimeQueueStatus = 0;
    /** @var int Максимальное количество неуспешных попыток позвонить. */
    private int $callErrorCountMax = 10;
    /** @var int Количество неуспешных попыток позвонить. */
    private int $callErrorCount = 0;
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
    private array $queueStats = [];
    /**
     * Количество доступных линий.
     */
    private int $availableLines = 0;
    private array $operators = [];

    /**
     * Число активных линий.
     *
     * @var int
     */
    private int $activeLines = 0;
    private int $lastTimeSSEEmit = 0;
    private PBXManager $PBXManager;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface             $entityManager
     * @param \App\Service\PHPAMIClientService                 $PHPAMIClient
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \Symfony\Component\HttpKernel\KernelInterface    $kernel
     * @param \Predis\Client                                   $redisClient
     * @param \App\Service\SSEPublisherService                 $SSEPublisherService
     */
    public function __construct(
        private EntityManagerInterface      $entityManager,
        private Service\PHPAMIClientService $PHPAMIClient,
        private MessageBusInterface         $messageBus,
        private KernelInterface             $kernel,
        private Predis\Client               $redisClient,
        private Service\SSEPublisherService $SSEPublisherService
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
            ->addArgument("id", InputOption::VALUE_REQUIRED, "Идентификатор параметра авто обзвона.")
            ->setHidden(true);
    }

    /**
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @ignore
     */
    protected function starting(InputInterface $input, OutputInterface $output): void
    {
        // Открываю новое соединение AMI

        try {
            $this->getLogger()->info("Подключение к AMI...");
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
        $this->PBXManager->setLogger($this->getLogger());

        // Белый список
        $this->PHPAMIClient->send(new Action\EventsAction("on"));
        $this->PHPAMIClient->send(new Action\FilterAction("AMDSTATUS-MACHINE|CALL_ID|OPERATOR_ID|DialBegin|DialEnd|OriginateResponse|Hangup|QueueSummary|QueueParams|QueueMember|QueueEntry|QueueStatusComplete"));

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
        ], fn($event) => $event instanceof AMIEvent\QueueSummaryEvent);

        // Обработчик статусов очереди
        $this->PHPAMIClient->registerEventListener([
            $this,
            "onAMIClientQueueStatusHandler",
        ], fn(AMIEvent\EventMessage $event) => in_array($event->getName(), [
            // Обработчик обрабатывает перечисленные события.
            "QueueParams",
            "QueueMember",
            "QueueMemberStatus",
            "QueueEntry"
        ]));

        $this->setTimeout(1);

        $this->getLogger()->info("Запуск службы учёта статистики соотношения успешных и неуспешных вызовов.");
        $this->autodialerCalculationCallsRatio = new Process([
            "php",
            "bin/console",
            "autodialer:calculation-calls-ratio",
            $input->getArgument("id")
        ], $this->kernel->getProjectDir(), null, null, 0);
        $this->autodialerCalculationCallsRatio->start();

        $this->autodialer = $this->getAutodialer($input->getArgument("id"));

        // Добавление операторов в очередь астериска.
        foreach ($this->getOperators($this->autodialer) as $operator) {
            $this->PBXManager->addToQueue(
                queue: $this->autodialer->getQueueName(),
                interface: sprintf("PJSIP/%s", $operator->getNumber()),
                memberName: $operator->getUser()->getLogin()
            );
            $this->getLogger()->info(sprintf("Добавление PJSIP/%s в очередь", $operator->getNumber()));
        }

        parent::starting($input, $output); // TODO: Change the autogenerated stub
    }

    protected function startIteration(InputInterface $input, OutputInterface $output): void
    {
        // Каждые 5 секунды запрашиваю сводку очереди с астериска.
        if (time() > $this->lastTimeQueueSummary + 5) {
            $this->queueStats = [];
            $this->PBXManager->queueSummary($this->autodialer->getQueueName());
            $this->lastTimeQueueSummary = time();
        }

        // Каждые 5 секунды запрашиваю сводку очереди с астериска.
        if (time() > $this->lastTimeQueueStatus + 5) {
            $this->queueStats = [];
             $this->PBXManager->queueStatus($this->autodialer->getQueueName());
            $this->lastTimeQueueStatus = time();
        }

        parent::startIteration($input, $output); // TODO: Change the autogenerated stub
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
        // 30 на то что бы дочитать AMI
//        $seconds = 30;
//        while (--$seconds > 0) {
//            $this->PHPAMIClient->process();
//            sleep(1);
//        }

        $this->getLogger()->info("Удаление агенов из очереди");
        foreach ($this->getOperators($this->autodialer) as $operator) {
            $this->PBXManager->removeFromQueue(
                queue: $this->autodialer->getQueueName(),
                interface: sprintf("PJSIP/%s", $operator->getNumber())
            );
            $this->getLogger()->info("Удаление " . sprintf("PJSIP/%s", $operator->getNumber()));
        }

        $this->getLogger()->info("Отключение от AMI");
        $this->PHPAMIClient->close();

        $this->getLogger()->info("Отключение от базы данных");
        $this->entityManager->flush();
        $this->entityManager->close();

        if ($this->autodialerCalculationCallsRatio->isRunning()) {
            $this->autodialerCalculationCallsRatio->stop();
        }

        parent::finalize($input, $output); // TODO: Change the autogenerated stub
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
        // Читаем AMI каждую секунду.
        $this->PHPAMIClient->process();

        // Каждые 10 секунд запускается обзвон согласно параметрам автодозвона.
        if (!(time() > $this->lastTimeOriginateCall + 10)) {
            return 0;
        }
        $this->lastTimeOriginateCall = time();

        /*
         * Далее код выполняется с интервалом 10 секунд.
         */

        // Проверить соединение с базой данных.
        $this->pingConnection($this->entityManager);

        // Извлекаю актуальные параметры автообзвона.
        $this->autodialer = $this->getAutodialer($input->getArgument("id"));

        if ($this->autodialer instanceof Entity\Autodialer) {
            $this->availableLines = $this->autodialer->getMaxCallsNumber();

            if ($this->getAvailableLines() > 0) {
                // Выполнение процедуры авто обзвона.
                $this->originateCalls($this->autodialer);
            }
        } else {
            $this->setReturnCode(self::RETURN_CODE_CRITICAL_ERROR);
            $this->shutdown(); // Корректно завершаем работу.
        }

        return 0;
    }

    /**
     * Совершает серию вызовов.
     *
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    private function originateCalls(Entity\Autodialer $autodialer)
    {
        // Вернёт необходимое количество элементов для совершения вызова.
        $callIterator = $this->getCallIterator($autodialer);

        while ($callIterator->valid()) {
            /** @var Entity\AutodialerCall $call */
            $call = $callIterator->current();

            if ($this->originateCall($call, $autodialer->getQueueName())) {
                $this->availableLines--;
                $call->setProgress(CallStateProgressType::PROCESS);
                $call->setIsCalling(true);
                $call->spendAttempt(); // Потратил попытку.
                $call->setLastCallAt(new DateTime());
                $call->setNextCallInAt(null);
            } else {
                $this->callErrorCount++;
            }

            $callIterator->next();

            // Что бы не было коллизий при генерации UniqueID на астериске.
            usleep(5000);
        }

        unset($callIterator);

        if ($this->callErrorCount > $this->callErrorCountMax) {
            $this->setReturnCode(1); // Возвращаем код ошибки
            $this->shutdown(); // Завешаем работу.
        }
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
     * @param \App\Entity\Autodialer $params
     *
     * @return iterable<Entity\AutodialerCall>
     * @throws \Exception
     * @ignore
     */
    private function getCallIterator(Entity\Autodialer $params): iterable
    {
        return $this->entityManager
            ->getRepository(Entity\AutodialerCall::class)
            ->contactIterator(
                autodialerId: $params->getId(),
                limit: $this->getAvailableLines(),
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
         $this->getLogger()->debug("", $event->getKeys());
//          $this->getLogger()->debug("eventStack", $this->eventStack);

        // Ловлю сообщение маркер начала сбора данных вызова.
        if ($event->getKey("Variable") === "CALL_ID" && is_int($event->getKey("Value"))) {
            $this->eventStack[$event->getKey("UniqueID")]["call_id"] = $event->getKey("Value");
            $this->eventStack[$event->getKey("UniqueID")]["external"] = DialStatusType::NO_CALL;
            $this->eventStack[$event->getKey("UniqueID")]["internal"] = DialStatusType::NO_CALL;
        }

        $linkedid = $event->getKey("linkedid"); // Идентификатор для группировки сообщений.

        // Если обрабатываемое сообщение относится к списку не обработанных сообщений.
        if (key_exists($linkedid, $this->eventStack)) {

            // Если набор номера завершён.
            if ($event->getName() === "DialEnd" && $event->hasKey("Exten")) {
                // Определяю тип номера.
                if ($this->validateNumber($event->getKey("Exten"))) {
                    // Внешний абонент
                    $this->eventStack[$linkedid]["external"] = mb_strtolower($event->getKey("DialStatus"));
                } else {
                    // Внутренний абонент
                    $this->eventStack[$linkedid]["internal"] = mb_strtolower($event->getKey("DialStatus"));
                }
            }

            // Проверяю наличие признака автоответчика
            if ($event->getName() === "Newexten" && $event->hasKey("AppData") && $event->getKey("AppData") === "AMDSTATUS-MACHINE") {
                $this->eventStack[$linkedid]["external"] = "answer_machine";
            }

            // Любой Hangup признак завершения сбора данных и отправка в очередь для обработки.
            if ($event->getName() === "Hangup") {

                if ($this->eventStack[$linkedid]["external"] === DialStatusType::NO_CALL) {
                    // Если внешний абонент не поднял трубку, будем считать что не отвечает на вызов.
                    $this->eventStack[$linkedid]["external"] = DialStatusType::NOANSWER;
                }

                $this->getLogger()->debug("Package complete.", $this->eventStack[$linkedid]);
                $this->messageBus->dispatch(new AMIOriginateEvent($this->eventStack[$linkedid]));

                // Здесь увеличиваю ранее вычтенное значение.
                // Это позволит совершить ещё один вызов
                $this->availableLines++;
                // Удаляю
                unset($this->eventStack[$linkedid]);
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
        }

        $this->availableLines = (int)$this->queueSummary["available"];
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
        if ($event->getName() === "QueueMember") {
            $memberName = $event->getKey("name");
            if (!key_exists($memberName, $this->queueStats)) {
                $this->queueStats[$memberName] = [];
            }

            // Логин/имя участника (фактически это логин в системе RMOK)
            $this->queueStats[$memberName]["login"] = $memberName;

            // Преобразую числовые константы в удобочитаемые.
            switch ($event->getKey("Status")) {
                case 1: {
                    // Ожидает/готов
                    $this->queueStats[$memberName]["status"] = "idle";
                    break;
                }
                case 2: {
                    // Набирает номер/разговаривает
                    $this->queueStats[$memberName]["status"] = "calling";
                    break;
                }
                case 4: {
                    // Не известный (нет экстеншена)
                    $this->queueStats[$memberName]["status"] = "unknown";
                    break;
                }
                case 5: {
                    // Недоступен/но является полноправным участником.
                    $this->queueStats[$memberName]["status"] = "unavailable";
                    break;
                }
                default: {
                    // Не понятно что.
                    $this->queueStats[$memberName]["status"] = null;
                }
            }

            $this->queueStats[$memberName]["in_call"] = $event->getKey("InCall");
            $this->queueStats[$memberName]["paused"] = $event->getKey("Paused");
            $this->queueStats[$memberName]["wrap_up_time"] = $event->getKey("WrapUpTime");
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
        return $this->PBXManager->originate(
            exten: $exten,
            channel: sprintf("Local/%s@to-mts/n", $call->getContact()->getPhones()->first()->getRaw()),
            context: "to-operator", // TODO: Опционально
            priority: $call->getPriority() ?? 1,
            timeout: "30000", // TODO: Опционально
            variables: [
                "CALL_ID" => $call->getId()
            ]
        );
    }

    /**
     * Возвращает всех операторов относящихся к данному автодозвону.
     *
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return \App\Entity\AutodialerOperator[]|array|object[]
     */
    private function getOperators(Entity\Autodialer $autodialer)
    {
        return $this->entityManager->getRepository(Entity\AutodialerOperator::class)
            ->findBy([
                "excluded" => false,
                "autodialer" => $autodialer->getId(),
            ]);
    }

    /**
     * Количество доступных линий.
     *
     * @return int
     */
    private function getAvailableLines(): int
    {
        return $this->availableLines;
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
}