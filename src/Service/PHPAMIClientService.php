<?php

namespace App\Service;

use Closure;
use PHPAMI\Client\PHPAMIClient;
use PHPAMI\OutgoingMessage;
use Psr\Log\LoggerInterface;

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
            host: $_ENV["PHPAMI_HOST"],
            port: $_ENV["PHPAMI_PORT"],
            username: $_ENV["PHPAMI_USERNAME"],
            password: $_ENV["PHPAMI_PASSWORD"],
            scheme: $_ENV["PHPAMI_SCHEME"],
            event_mask: $_ENV["PHPAMI_EVENT_MASK"]
        );
    }

    /**
     * Открывает TCP соединение.
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function open()
    {
        $this->amiClient->open();
    }

    /**
     * Основной цикл обработки.
     * Вы должны вызвать его в своем приложении,
     * чтобы продолжить чтение событий и ответов от ami.
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function process(): void
    {
        $this->amiClient->process();
    }

    /**
     * Закрывает текущее открытое соединение.
     *
     * @return void
     */
    public function close(): void
    {
        $this->amiClient->close();
    }

    /**
     * Регистрация обработчика для обработки потока данных.
     *
     * @param mixed         $listener
     * @param \Closure|null $predicate
     *
     * @return string
     */
    public function registerEventListener(mixed $listener, Closure $predicate = null): string
    {
        return $this->amiClient->registerEventListener($listener, $predicate);
    }

    /**
     * @param string $listenerId
     *
     * @return void
     */
    public function unregisterEventListener(string $listenerId): void
    {
        $this->amiClient->unregisterEventListener($listenerId);
    }

    /**
     * @param \PHPAMI\OutgoingMessage $message
     *
     * @return mixed|\PHPAMI\IncomingMessage
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function send(OutgoingMessage $message)
    {
        return $this->amiClient->send($message);
    }

    /**
     * @param \Psr\Log\LoggerInterface $logger
     * @required
     * @return void
     */
    public function setLogger(?LoggerInterface $logger)
    {
        $this->amiClient->setLogger($logger);
    }

    /**
     * @return \PHPAMI\Client\PHPAMIClient
     */
    public function getAmiClient(): PHPAMIClient
    {
        return $this->amiClient;
    }
}