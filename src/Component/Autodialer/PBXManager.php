<?php

namespace App\Component\Autodialer;

use PHPAMI\Action;
use PHPAMI\Client\PHPAMIClient;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Помощник выполнения различных команд на астериске.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PBXManager
{
    private LoggerInterface|NullLogger $logger;

    public function __construct(private PHPAMIClient $PHPAMIClient)
    {
        $this->logger = new NullLogger();
    }

    /**
     * Совершение исходящего вызова.
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function originate(
        string $exten,
        string $channel,
        string $context,
        string $callerID,
        string $actionID = null,
        int $priority = 1,
        bool $async = true,
        int $timeout = 30000,
        array $variables = []
    ): bool {
        // Формирую параметры для совершения очередного вызова.
        $originateArgs = [
            'Action' => 'Originate',
            'Channel' => $channel,
            'Exten' => $exten,
            'Context' => $context,
            'CallerID' => $callerID,
            'Priority' => $priority,
            'Async' => $async ? 'true' : 'false',
            'Timeout' => $timeout,
        ];

        if (count($variables) > 0) {
            $vars = [];
            foreach ($variables as $key => $value) {
                $vars[] = "$key=$value";
            }
            $originateArgs['Variable'] = join(',', $vars);
        }

        $actionMessage = new Action\ActionMessage(...$originateArgs);

        if ($actionID) {
            $actionMessage->setActionID($actionID);
        }

        try {
            $this->getLogger()->debug('Originate...', $originateArgs);
            $response = $this->PHPAMIClient->send($actionMessage);
            $this->getLogger()->debug('Originate response', $response->getKeys());

            return 'Success' === $response->getKey('Response');
        } finally {
            unset($originateArgs, $actionMessage, $response);
        }
    }

    /**
     * Добавляет агента в список участников обрабатывающих очередь вызовов.
     *
     * @return mixed|\PHPAMI\IncomingMessage
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function addToQueue(string $queue, string $interface, string $memberName, int $penalty = 1, bool $paused = false)
    {
        return $this->PHPAMIClient->send(new Action\ActionMessage(
            Action: 'QueueAdd',
            Queue: $queue,
            Interface: $interface,
            MemberName: $memberName,
            Penalty: $penalty,
            Paused: $paused ? 'on' : 'off'
        ));
    }

    /**
     * Удаляет интерфейс из очереди вызовов.
     *
     * @return mixed|\PHPAMI\IncomingMessage
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function removeFromQueue(string $queue, string $interface)
    {
        return $this->PHPAMIClient->send(new Action\ActionMessage(
            Action: 'QueueRemove',
            Queue: $queue,
            Interface: $interface
        ));
    }

    /**
     * Сбрасывает статистику очереди вызовов (на астериске).
     * Необходимые привилегии: agent, all.
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function queueReset(string $queue): bool
    {
        try {
            $response = $this->PHPAMIClient->send(new Action\ActionMessage(
                Action: 'QueueReset',
                Queue: $queue
            ));

            return 'Success' === $response->getKey('Response');
        } finally {
            unset($response);
        }
    }

    /**
     * Основная информация очереди вызова. Необходимые привилегии: agent,all.
     *
     * @param string $name имя очереди для которой запрашивается сводка
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function queueSummary(string $name): void
    {
        $this->PHPAMIClient->send(new Action\QueueSummaryAction($name));
    }

    /**
     * Запрашивает статистическую информацию о вызовах,
     * помещенных в существующие очереди вызовов,
     * а также об их позиции и статусе.
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function queueStatus(string $queue): void
    {
        $this->PHPAMIClient->send(new Action\QueueStatusAction($queue));
    }

    /**
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function queuePauseMember(string $queue, string $interface, bool $paused, string $reason = ''): void
    {
        $this->PHPAMIClient->send(new Action\ActionMessage(
            Action: 'QueuePause',
            Queue: $queue,
            Interface: $interface,
            Paused: $paused ? 'true' : 'false',
            Reason: $reason
        ));
    }

    public function setLogger(LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? new NullLogger();
    }

    public function getLogger(): NullLogger|LoggerInterface
    {
        return $this->logger ?? new NullLogger();
    }
}
