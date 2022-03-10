<?php

namespace App\Service;

use App\Message as Message;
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

    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \Symfony\Component\Mercure\HubInterface          $hub
     * @param string                                   $subscriberDomain
     */
    public function __construct(
        private MessageBusInterface $messageBus,
        private HubInterface        $hub,
        private string $subscriberDomain
    )
    {}

    /**
     * Публикует сообщение в концентраторе.
     *
     * @param string $topic   Тема
     * @param array          $payload Полезная нагрузка (по умолчанию []).
     * @param bool           $async   Сообщение сначала помещается в очередь.
     */
    public function emitToTopic(
        string  $topic,
        array           $payload = [],
        bool            $async = false,
        bool            $private = false,
        ?string $id = null,
        ?string $type = null
    )
    {
        if ($async) {
            $this->emitAsync([$topic], $payload, $private, $id, $type);
        } else {
            $this->emitSync([$topic], $payload, $private, $id, $type);
        }
    }

    /**
     * Публикует сообщение в концентраторе.
     *
     * @param string      $name    Наименование сообщения.
     * @param array               $payload Полезная нагрузка (по умолчанию []).
     * @param int                 $userId  Идентификатор пользователя системы (по умолчанию публикуется для всех).
     * @param bool                $async   Сообщение сначала помещается в очередь.
     * @param string|null $tabID   Уникальный идентификатор вкладки.
     */
    public function emit(
        string  $name,
        array           $payload = [],
        int             $userId = 0, bool
                        $async = false,
        ?string $tabID = null
    )
    {
        $subscriberDomain = $this->subscriberDomain;

        if ($userId > 0) {
            if ($tabID) {
                $topics = [
                    "$subscriberDomain/users/$userId/$tabID/event"
                ];
            } else {
                $topics = [
                    "$subscriberDomain/users/$userId/event"
                ];
            }
        } else {
            $topics = [
                "$subscriberDomain/users/event"
            ];
        }

        if ($async) {
            $this->emitAsync($topics, [
                "name" => $name,
                "payload" => $payload
            ], false, null, "event");
        } else {
            $this->emitSync($topics, [
                "name" => $name,
                "payload" => $payload
            ], false, null, "event");
        }
    }

    /**
     * Выполняет публикацию sse для административной панели.
     *
     * @param string $name    Наименование сообщения.
     * @param array          $payload Полезная нагрузка (по умолчанию []).
     * @param bool           $async   Сообщение сначала помещается в очередь.
     *
     * @return void
     */
    public function emitAdministration(string $name, array $payload = [], bool $async = false)
    {
        $subscriberDomain = $this->subscriberDomain;

        $topics = [
            "$subscriberDomain/administration"
        ];

        if ($async) {
            $this->emitAsync($topics, [
                "name" => $name,
                "payload" => $payload
            ]);
        } else {
            $this->emitSync($topics, [
                "name" => $name,
                "payload" => $payload
            ]);
        }
    }

    /**
     * Асинхронная публикация.
     *
     * @param array               $topics
     * @param array               $payload
     * @param bool                $private
     * @param string|null $id
     * @param string|null $type
     *
     * @return void
     */
    private function emitAsync(
        array           $topics,
        array           $payload = [],
        bool            $private = false,
        ?string $id = null,
        ?string $type = null
    )
    {
        $message = new Message\SSEPublisher($topics, $payload);
        $message->setPrivate($private);
        $message->setId($id);
        $message->setType($type);

        $this->messageBus->dispatch($message);

        unset($message);
    }

    /**
     * Синхронная публикация.
     *
     * @param array               $topics
     * @param array               $payload
     * @param bool                $private
     * @param string|null $id
     * @param string|null $type
     *
     * @return void
     */
    private function emitSync(
        array           $topics,
        array           $payload = [],
        bool            $private = false,
        ?string $id = null,
        ?string $type = null
    )
    {
        $update = new Update($topics, json_encode($payload), $private, $id, $type);
        $this->hub->publish($update);
        unset($update);
    }
}