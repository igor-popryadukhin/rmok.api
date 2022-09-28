<?php

namespace App\Service;

use Closure;
use PHPAMI\Action;
use PHPAMI\Client\PHPAMIClient;
use PHPAMI\Client\PHPAMIClientException;
use PHPAMI\IncomingMessage;
use PHPAMI\OutgoingMessage;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * Сервис для взаимодействия с asterisk посредством AMI.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PHPAMIClientService
{
    private PHPAMIClient $amiClient;

    public function __construct()
    {
        $this->amiClient = new PHPAMIClient(
            host: $_ENV['PHPAMI_HOST'],
            port: $_ENV['PHPAMI_PORT'],
            username: $_ENV['PHPAMI_USERNAME'],
            password: $_ENV['PHPAMI_PASSWORD'],
            scheme: $_ENV['PHPAMI_SCHEME'],
            event_mask: $_ENV['PHPAMI_EVENT_MASK']
        );
    }

    /**
     * Открывает TCP соединение.
     *
     * @throws PHPAMIClientException
     */
    public function open(): void
    {
        $this->amiClient->open();
    }

    public function isOpen(): bool
    {
        return $this->amiClient->isOpen();
    }

    /**
     * Основной цикл обработки.
     * Вы должны вызвать его в своем приложении,
     * чтобы продолжить чтение событий и ответов от ami.
     *
     * @throws PHPAMIClientException
     */
    public function process(): void
    {
        $this->amiClient->process();
    }

    /**
     * Закрывает текущее открытое соединение.
     */
    public function close(): void
    {
        $this->amiClient->close();
    }

    /**
     * Регистрация обработчика для обработки потока данных.
     */
    public function registerEventListener(mixed $listener, Closure $predicate = null): string
    {
        return $this->amiClient->registerEventListener($listener, $predicate);
    }

    public function unregisterEventListener(string $listenerId): void
    {
        $this->amiClient->unregisterEventListener($listenerId);
    }

    /**
     * @return mixed|IncomingMessage
     *
     * @throws PHPAMIClientException
     */
    public function send(OutgoingMessage $message)
    {
        return $this->amiClient->send($message);
    }

    /**
     * @param LoggerInterface $logger
     *
     * @return void
     */
    #[Required]
    public function setLogger(?LoggerInterface $logger)
    {
        $this->amiClient->setLogger($logger);
    }

    public function getAmiClient(): PHPAMIClient
    {
        return $this->amiClient;
    }

    /**
     * Добавляет агента или устройство в список участников обрабатывающих очередь вызовов.
     *
     * @param string $queue      имя очереди для добавления участника для ее обработки
     * @param string $interface  Название канала участника обработки очереди (sip/1000, zap/1-1, и т.д.)
     * @param string $memberName наименование участника
     *
     * @throws PHPAMIClientException
     */
    public function addToQueue(
        string $queue,
        string $interface,
        string $memberName,
        int $penalty = 1,
        bool $paused = false
    ): void {
        $this->amiClient->send(new Action\ActionMessage(
            Action: 'QueueAdd',
            Queue: $queue,
            Interface: $interface,
            MemberName: $memberName,
            Penalty: $penalty,
            Paused: $paused ? 'on' : 'off'
        ));
    }

    /**
     * Удаляет интерфейс или агента из очереди вызовов.
     *
     * @throws PHPAMIClientException
     */
    public function removeFromQueue(string $queue, string $interface): void
    {
        $this->amiClient->send(new Action\ActionMessage(
            Action: 'QueueRemove',
            Queue: $queue,
            Interface: $interface
        ));
    }
}
