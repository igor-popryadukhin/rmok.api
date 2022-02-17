<?php

namespace App\Entity;

use App\Repository\ChatMessengerIntegrationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ChatMessengerIntegrationRepository::class)
 * @ORM\Table(name="chat_messengers_integrations")
 *
 * @author Ruslan Saipov <saipov.r@robotkarl.com>
 */
class ChatMessengerIntegration
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * Проект
     *
     * @ORM\ManyToOne(targetEntity="ChatMessenger")
     */
    private ?ChatMessenger $messenger;

    /**
     * Номер владельца контакта в мессенджерах
     *
     * @ORM\Column(type="string", length=100)
     */
    private ?string $account_phone;

    /**
     * Значения внешних API например для Telegram, Instagram
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $api_id;

    /**
     * Значения внешних API например для Telegram, Instagram
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $api_hash;

    /**
     * Имя текущей сессии
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $session_name;

    /**
     * Лимит кол-ва отправки в минуту (Задаем в секундах)
     *
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $limit_time;

    /**
     * Лимит кол-ва отправки сообщений во времени $limit_time
     *
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $limit_send;

    /**
     * Общий лимит отправки в сутки
     *
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $limit_send_day;

    /**
     * Статус текущей сессии.
     * Возможные варианты active или inactive
     *
     * @var string|null
     * @ORM\Column(type="chat_session_status_type")
     */
    private ?string $session_status = "inactive";

    /**
     * @param ChatMessenger $messenger
     */
    public function __construct(ChatMessenger $messenger)
    {
        $this->messenger = $messenger;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAccountPhone(): ?string
    {
        return $this->account_phone;
    }

    public function setAccountPhone(string $account_phone): void
    {
        $this->account_phone = $account_phone;
    }

    public function getApiId(): ?string
    {
        return $this->api_id;
    }

    /**
     * @param string|null $api_id
     */
    public function setApiId(?string $api_id): void
    {
        $this->api_id = $api_id;
    }

    /**
     * @return string|null
     */
    public function getApiHash(): ?string
    {
        return $this->api_hash;
    }

    /**
     * @param string|null $api_hash
     */
    public function setApiHash(?string $api_hash): void
    {
        $this->api_hash = $api_hash;
    }

    /**
     * @return string|null
     */
    public function getSessionName(): ?string
    {
        return $this->session_name;
    }

    /**
     * @param string|null $session_name
     */
    public function setSessionName(?string $session_name): void
    {
        $this->session_name = $session_name;
    }

    /**
     * @return string|null
     */
    public function getSessionStatus(): ?string
    {
        return $this->session_status;
    }

    /**
     * @param string|null $session_status
     */
    public function setSessionStatus(?string $session_status): void
    {
        $this->session_status = $session_status;
    }

    /**
     * @return int|null
     */
    public function getLimitTime(): ?int
    {
        return $this->limit_time;
    }

    /**
     * @param $limit_time
     */
    public function setLimitTime($limit_time): void
    {
        $this->limit_time = $limit_time;
    }

    /**
     * @return int|null
     */
    public function getLimitSend(): ?int
    {
        return $this->limit_send;
    }

    /**
     * @param $limit_send
     */
    public function setLimitSend($limit_send): void
    {
        $this->limit_send = $limit_send;
    }

    /**
     * @return int|null
     */
    public function getLimitSendDay(): ?int
    {
        return $this->limit_send_day;
    }

    /**
     * @param $limit_send_day
     */
    public function setLimitSendDay($limit_send_day): void
    {
        $this->limit_send_day = $limit_send_day;
    }

    /**
     * @return ChatMessenger|null
     */
    public function getMessenger(): ?ChatMessenger
    {
        return $this->messenger;
    }

    /**
     * @param ChatMessenger|null $messenger
     */
    public function setMessenger(?ChatMessenger $messenger): void
    {
        $this->messenger = $messenger;
    }
}
