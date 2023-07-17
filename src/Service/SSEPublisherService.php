<?php

namespace App\Service;

use App\Message;
use Exception;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Server-sent-events publisher.
 *
 * SSE представляет собой технологию отправки уведомлений от сервера к веб-браузеру в виде DOM-событий.
 * Технология Server-Sent Events сейчас стандартизируется как часть HTML5
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class SSEPublisherService
{
    public function __construct(
        private readonly MessageBusInterface $messageBus,
        private readonly HubInterface $hub,
        private readonly string $subscriberDomain
    ) {
    }

    /**
     * Публикует сообщение в концентраторе.
     *
     * @param string $topic   Тема
     * @param array  $payload Полезная нагрузка (по умолчанию [])
     * @param bool   $async   Сообщение сначала помещается в очередь
     */
    public function emitToTopic(
        string $topic,
        array $payload = [],
        bool $async = false,
        bool $private = false,
        ?string $id = null,
        ?string $type = null
    ): void {
        if ($async) {
            $this->emitAsync([$topic], $payload, $private, $id, $type);
        } else {
            $this->emitSync([$topic], $payload, $private, $id, $type);
        }
    }

    /**
     * Публикует сообщение в концентраторе.
     *
     * @param string $name    Наименование сообщения
     * @param string $uuid    Идентификатор пользователя системы (по умолчанию публикуется для всех)
     * @param array  $payload Полезная нагрузка (по умолчанию [])
     * @param bool   $async   Сообщение сначала помещается в очередь
     */
    public function emit(
        string $name,
        string $uuid,
        array $payload = [],
        bool $async = false
    ): void {
        $topics = [
            "user:$uuid",
        ];

        try {
            if ($async) {
                $this->emitAsync($topics, [
                    'name' => $name,
                    'payload' => $payload,
                ], false, null, 'event');
            } else {
                $this->emitSync($topics, [
                    'name' => $name,
                    'payload' => $payload,
                ], false, null, 'event');
            }
        } catch (Exception $exception) {
        }
    }

    /**
     * Выполняет публикацию sse для административной панели.
     *
     * @param string $name    Наименование сообщения
     * @param array  $payload Полезная нагрузка (по умолчанию [])
     * @param bool   $async   Сообщение сначала помещается в очередь
     */
    public function emitAdministration(string $name, array $payload = [], bool $async = false): void
    {
        $subscriberDomain = $this->subscriberDomain;

        $topics = [
            "$subscriberDomain/administration",
        ];

        if ($async) {
            $this->emitAsync($topics, [
                'name' => $name,
                'payload' => $payload,
            ]);
        } else {
            $this->emitSync($topics, [
                'name' => $name,
                'payload' => $payload,
            ]);
        }
    }

    /**
     * Асинхронная публикация.
     */
    protected function emitAsync(
        array $topics,
        array $payload = [],
        bool $private = false,
        ?string $id = null,
        ?string $type = null
    ): void {
        $message = new Message\SSEPublisher($topics, $payload);
        $message->setPrivate($private);
        $message->setId($id);
        $message->setType($type);

        $this->messageBus->dispatch($message);

        unset($message);
    }

    /**
     * Синхронная публикация.
     */
    protected function emitSync(
        array $topics,
        array $payload = [],
        bool $private = false,
        ?string $id = null,
        ?string $type = null
    ): void {
        $update = new Update($topics, json_encode($payload), $private, $id, $type);
        $this->hub->publish($update);
        unset($update);
    }
}
