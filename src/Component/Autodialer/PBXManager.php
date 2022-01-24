<?php

namespace App\Component\Autodialer;

use PHPAMI\Action as Action;
use PHPAMI\Client\PHPAMIClient;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Помощник выполнения различных команд на астериске.
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PBXManager
{

    private LoggerInterface|NullLogger $logger;

    /**
     * @param \PHPAMI\Client\PHPAMIClient $PHPAMIClient
     */
    public function __construct(private PHPAMIClient $PHPAMIClient)
    {
        $this->logger = new NullLogger();
    }

    /**
     * Совершение исходящего вызова.
     *
     * @param string      $exten
     * @param string      $channel
     * @param string      $context
     * @param string      $callerID
     * @param string|null $actionID
     * @param int         $priority
     * @param bool        $async
     * @param int         $timeout
     * @param array       $variables
     *
     * @return boolean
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
    ): bool
    {
        // Формирую параметры для совершения очередного вызова.
        $originateArgs = [
            "Action" => "Originate",
            "Channel" => $channel,
            "Exten" => $exten,
            "Context" => $context,
            "CallerID" => $callerID,
            "Priority" => $priority,
            "Async" => $async ? "true" : "false",
            "Timeout" => $timeout
        ];

        if (count($variables) > 0) {
            $vars = [];
            foreach ($variables as $key => $value) {
                $vars[] = "$key=$value";
            }
            $originateArgs["Variable"] = join(",", $vars);
        }

        $actionMessage = new Action\ActionMessage(...$originateArgs);

        if ($actionID) {
            $actionMessage->setActionID($actionID);
        }

        try {
            $this->getLogger()->debug("Originate...", $originateArgs);
            $response = $this->PHPAMIClient->send($actionMessage);
            $this->getLogger()->debug("Originate response", $response->getKeys());

            return $response->getKey("Response") === "Success";
        } finally {
            unset($originateArgs, $actionMessage, $response);
        }
    }


    /**
     * Добавляет агента в список участников обрабатывающих очередь вызовов.
     *
     * @param string $queue
     * @param string $interface
     * @param string $memberName
     * @param int    $penalty
     * @param bool   $paused
     *
     * @return mixed|\PHPAMI\IncomingMessage
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function addToQueue(string $queue, string $interface, string $memberName, int $penalty = 1, bool $paused = false)
    {
        return $this->PHPAMIClient->send(new Action\ActionMessage(
            Action: "QueueAdd",
            Queue: $queue,
            Interface: $interface,
            MemberName: $memberName,
            Penalty: $penalty,
            Paused: $paused ? "on" : "off"
        ));
    }

    /**
     * Удаляет интерфейс из очереди вызовов.
     *
     * @param string $queue
     * @param string $interface
     *
     * @return mixed|\PHPAMI\IncomingMessage
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function removeFromQueue(string $queue, string $interface)
    {
        return $this->PHPAMIClient->send(new Action\ActionMessage(
            Action: "QueueRemove",
            Queue: $queue,
            Interface: $interface
        ));
    }

    /**
     * Сбрасывает статистику очереди вызовов (на астериске).
     * Необходимые привилегии: agent, all
     *
     * @param string $queue
     *
     * @return bool
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function queueReset(string $queue): bool
    {
        try {
            $response = $this->PHPAMIClient->send(new Action\ActionMessage(
                Action: "QueueReset",
                Queue: $queue
            ));

            return $response->getKey("Response") === "Success";
        } finally {
            unset($response);
        }
    }

    /**
     * Основная информация очереди вызова. Необходимые привилегии: agent,all
     *
     * @param string $name Имя очереди для которой запрашивается сводка.
     *
     * @return void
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
     * @param string $queue
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public function queueStatus(string $queue): void
    {
        $this->PHPAMIClient->send(new Action\QueueStatusAction($queue));
    }


    /**
     * @param string $queue
     * @param string $interface
     * @param bool   $paused
     * @param string $reason
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function queuePauseMember(string $queue, string $interface, bool $paused, string $reason = ""): void
    {
        $this->PHPAMIClient->send(new Action\ActionMessage(
            Action: "QueuePause",
            Queue: $queue,
            Interface: $interface,
            Paused: $paused ? "true" : "false",
            Reason: $reason
        ));
    }


    public function setLogger(LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * @return \Psr\Log\LoggerInterface|\Psr\Log\NullLogger
     */
    public function getLogger(): NullLogger|LoggerInterface
    {
        return $this->logger ?? new NullLogger();
    }
}