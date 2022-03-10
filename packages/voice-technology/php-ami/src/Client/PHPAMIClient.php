<?php

namespace PHPAMI\Client;

use Closure;
use EventListenerInterface;
use PHPAMI\Action\ActionMessage;
use PHPAMI\EventFactory;
use PHPAMI\IncomingMessage;
use PHPAMI\Message;
use PHPAMI\OutgoingMessage;
use PHPAMI\ResponseFactory;
use PHPAMI\ResponseMessage;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PHPAMIClient
{
    /**
     * PSR-3 logger.
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Hostname
     * @var string
     */
    private $host;

    /**
     * TCP Port.
     * @var integer
     */
    private $port;

    /**
     * Username
     * @var string
     */
    private $username;

    /**
     * Password
     * @var string
     */
    private $password;

    /**
     * Connection timeout, in seconds.
     * @var integer
     */
    private $cTimeout;

    /**
     * Connection scheme, like tcp:// or tls://
     * @var string
     */
    private $scheme;

    /**
     * Event factory.
     * @var EventFactory
     */
    private $eventFactory;

    private $responseFactory;

    /**
     * R/W timeout, in milliseconds.
     * @var integer
     */
    private $rTimeout;

    /**
     * Our stream socket resource.
     * @var resource
     */
    private $socket;

    /**
     * Our stream context resource.
     * @var resource
     */
    private $context;

    /**
     * Our event listeners
     * @var EventListenerInterface[]
     */
    private array $eventListeners;

    /**
     * The receiving queue.
     * @var IncomingMessage[]
     */
    private $incomingQueue;

    /**
     * Our current received message. May be incomplete, will be completed
     * eventually with an EOM.
     * @var string
     */
    private $currentProcessingMessage;

    /**
     * This should not happen. Asterisk may send responses without a
     * corresponding ActionId.
     * @var string
     */
    private $lastActionId;

    /**
     * Event mask to apply on login action.
     * @var string|null
     */
    private $eventMask;
    private OutgoingMessage $lastActionClass;

    /**
     * Constructor.
     *
     * @param string[] $options Опции для ami client.
     */
    public function __construct(...$options)
    {
        $this->logger = new NullLogger;
        $this->host = $options["host"];
        $this->port = (int) $options["port"];
        $this->username = $options["username"];
        $this->password = $options["password"];
        $this->cTimeout = $options["connect_timeout"] ?? 5;
        $this->rTimeout = $options["read_timeout"] ?? 1000;
        $this->scheme = ($options["scheme"] ?? "tcp") . "://";
        $this->eventMask = $options["event_mask"] ?? null;
        $this->eventListeners = [];
        $this->eventFactory = new EventFactory();
        $this->responseFactory = new ResponseFactory();
        $this->incomingQueue = [];
        $this->lastActionId = false;
    }

    /**
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function open()
    {
        $cString = $this->scheme . $this->host . ":" . $this->port;
        // TODO: Draft
        $this->context = stream_context_create([
            "ssl" => [
                "verify_peer" => false,
                "verify_peer_name" => false
            ]
        ]);
        $errno = 0;
        $errstr = "";
        $this->socket = @stream_socket_client(
            $cString,
            $errno,
            $errstr,
            $this->cTimeout,
            STREAM_CLIENT_CONNECT,
            $this->context
        );
        if ($this->socket === false) {
            throw new PHPAMIClientException("Error connecting to ami: " . $errstr, $errno);
        }

        $msg = new ActionMessage(...[
                "Action" => "Login",
                "Username" => $this->username,
                "Secret" => $this->password,
                "Events" => $this->eventMask
            ]);

        $asteriskId = @stream_get_line($this->socket, 1024, Message::EOL);
        if (strstr($asteriskId, "Asterisk") === false) {
            throw new PHPAMIClientException(
                "Unknown peer. Is this an ami?: $asteriskId"
            );
        }
        $response = $this->send($msg);
        if (!$response->isSuccess()) {
            throw new PHPAMIClientException(
                "Could not connect: " . $response->getMessage()
            );
        }
        @stream_set_blocking($this->socket, 0);
        $this->currentProcessingMessage = "";
        $this->logger->debug("Logged in successfully to ami.");
    }

    /**
     * @return bool
     */
    public function isOpen(): bool
    {
        return !!$this->socket;
    }

    /**
     * Регистрирует заданного слушателя, чтобы он мог получать события.
     * Возвращает сгенерированный идентификатор для этого нового слушателя.
     * Вы можете передать EventListenerInterface, Closure и массив,
     * содержащий объект и имя вызываемого метода.
     * Можно указать необязательный предикат для вызова перед вызовом обратного вызова.
     *
     * @param mixed         $listener
     * @param \Closure|null $predicate
     *
     * @return string
     */
    public function registerEventListener(mixed $listener, Closure $predicate = null): string
    {
        $listenerId = uniqid("phpami-listener-");
        $this->eventListeners[$listenerId] = array($listener, $predicate);
        return $listenerId;
    }

    /**
     * Unregisters an event listener.
     *
     * @param string $listenerId The id returned by registerEventListener.
     *
     * @return void
     */
    public function unregisterEventListener(string $listenerId)
    {
        if (isset($this->eventListeners[$listenerId])) {
            unset($this->eventListeners[$listenerId]);
        }
    }

    /**
     * Читает полное сообщение в потоке до EOM.
     *
     * @throws PHPAMIClientException
     * @return \string[]
     */
    protected function getMessages(): array
    {
        $msgs = [];
        // Read something.
        $read = @fread($this->socket, 8192);
        if ($read === false || @feof($this->socket)) {
            throw new PHPAMIClientException("Error reading");
        }
        $this->currentProcessingMessage .= $read;

        // Если у нас есть полное сообщение, верните его. Остальное прибереги на потом.
        while (($marker = strpos($this->currentProcessingMessage, Message::EOM))) {
            $msg = substr($this->currentProcessingMessage, 0, $marker);
            $this->currentProcessingMessage = substr(
                $this->currentProcessingMessage,
                $marker + strlen(Message::EOM)
            );
            $msgs[] = $msg;
        }
        return $msgs;
    }

    /**
     * Основной цикл обработки. Также вызывается из send (),
     * вы должны вызвать это в своем собственном приложении,
     * чтобы продолжить чтение событий и ответов от ami.
     *
     *
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function process()
    {
        $msgs = $this->getMessages();
        foreach ($msgs as $aMsg) {
            $this->logger->debug(
                "------ Received: ------ " . "\n" . $aMsg . "\n\n"
            );
            $resPos = strpos($aMsg, "Response:");
            $evePos = strpos($aMsg, "Event:");
            if (($resPos !== false) && (($resPos < $evePos) || $evePos === false)) {
                $response = $this->messageToResponse($aMsg);
                $this->incomingQueue[$response->getActionId()] = $response;
            } elseif ($evePos !== false) {

                $event = $this->messageToEvent($aMsg);
                $response = $this->findResponse($event);

                if (gettype($response) == "boolean" && $response === false) {
                    $this->dispatch($event);
                } else if ($response instanceof ResponseMessage) {
                    $this->dispatch($event);
                } else if ($response->isComplete()) {
                    $this->dispatch($event);
                } else {
                    $response->addEvent($event);
                }
            } else {
                // broken ami.. sending a response with events without
                // Event and ActionId
                $bMsg = "Event: ResponseEvent" . "\r\n";
                $bMsg .= "ActionId: " . $this->lastActionId . "\r\n" . $aMsg;
                $event = $this->messageToEvent($bMsg);
                $response = $this->findResponse($event);
                $response->addEvent($event);
            }
            $this->logger->debug("----------------");
        }
    }

    /**
     * Tries to find an associated response for the given message.
     *
     * @param \PHPAMI\IncomingMessage $message
     * @return false|mixed|\PHPAMI\IncomingMessage
     */
    protected function findResponse(IncomingMessage $message): mixed
    {
        $actionId = $message->getActionId();
        if (isset($this->incomingQueue[$actionId])) {
            return $this->incomingQueue[$actionId];
        }
        return false;
    }

    /**
     * Отправляет входящее сообщение обработчику.
     *
     * @param \PHPAMI\IncomingMessage $message
     *
     * @return void
     */
    protected function dispatch(IncomingMessage $message): void
    {
        foreach ($this->eventListeners as $data) {
            $listener = $data[0];
            $predicate = $data[1];
            if (is_callable($predicate) && !call_user_func($predicate, $message)) {
                continue;
            }
            if ($listener instanceof Closure) {
                $listener($message);
            } elseif (is_array($listener)) {
                $listener[0]->{$listener[1]}($message);
            } else {
                $listener->handle($message);
            }
        }
    }

    /**
     * Returns a ResponseMessage from a raw string that came from asterisk.
     *
     * @param string $msg Raw string.
     *
     * @return \PHPAMI\ResponseMessage
     */
    private function messageToResponse(string $msg): ResponseMessage
    {
        $response = $this->responseFactory->createFromRaw($msg, $this->lastActionClass);
        $actionId = $response->getActionId();
        if (is_null($actionId)) {
            $response->setActionId($this->lastActionId);
        }
        return $response;
    }

    /**
     * Returns a EventMessage from a raw string that came from asterisk.
     *
     * @param $msg
     *
     * @return mixed
     */
    private function messageToEvent($msg)
    {
        return $this->eventFactory->createFromRaw($msg);
    }

    /**
     * Returns a message (response) related to the given message. This uses
     * the ActionID tag (key).
     *
     * @todo not suitable for multithreaded applications.
     * @param \PHPAMI\OutgoingMessage $message
     *
     * @return false|mixed|\PHPAMI\IncomingMessage
     */
    protected function getRelated(OutgoingMessage $message)
    {
        $ret = false;
        $id = $message->getActionID();
        if (isset($this->incomingQueue[$id])) {
            $response = $this->incomingQueue[$id];
            if ($response->isComplete()) {
                unset($this->incomingQueue[$id]);
                $ret = $response;
            }
        }
        return $ret;
    }

    /**
     * Sends a message to ami.
     *
     * @param \PHPAMI\OutgoingMessage $message
     *
     * @return mixed|\PHPAMI\IncomingMessage
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function send(OutgoingMessage $message)
    {
        $actionId = $message->getActionId();
        if (null === $actionId) {
            $actionId = bin2hex(random_bytes(8));
            $message->setActionId($actionId);
            $this->logger->debug(
                sprintf('set actionId: "%s" on message of class "%s"', $actionId, get_class($message))
            );
        }
        $messageToSend = $message->serialize();
        $length = strlen($messageToSend);
        $this->logger->debug(
            '------ Sending: ------ ' . "\n" . $messageToSend . '----------'
        );
        $this->lastActionId = $message->getActionId();
        $this->lastActionClass = $message;
        if (@fwrite($this->socket, $messageToSend) < $length) {
            throw new PHPAMIClientException("Could not send message");
        }
        $waituntil = time() + $this->rTimeout;
        while (time() <= $waituntil) {
            stream_set_timeout($this->socket, $this->rTimeout);
            $this->process();
            $info = stream_get_meta_data($this->socket);
            if ($info['timed_out']) {
                break;
            }
            $response = $this->getRelated($message);
            if ($response != false) {
                $this->_lastActionId = false;
                return $response;
            }
        }
        throw new PHPAMIClientException("Read timeout");
    }

    /**
     * Закрывает соединение с ami.
     *
     * @return void
     */
    public function close()
    {
        $this->logger->debug("Closing connection to asterisk.");
        @stream_socket_shutdown($this->socket, STREAM_SHUT_RDWR);
    }

    /**
     * @param \Psr\Log\LoggerInterface|null $logger
     *
     * @return void
     */
    public function setLogger(?LoggerInterface $logger)
    {
        $this->logger = $logger ?? new NullLogger;
    }
}