<?php

namespace App\Entity;

use App\Repository\ChatMessengerIntegrationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @author Ruslan Saipov <saipov.r@robotkarl.com>
 */
#[ORM\Table(name: 'chat_messengers_integrations')]
#[ORM\Entity(repositoryClass: ChatMessengerIntegrationRepository::class)]
class ChatMessengerIntegration
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;
    /**
     * Проект
     */
    #[ORM\ManyToOne(targetEntity: 'ChatMessenger')]
    private ?ChatMessenger $messenger;

    /**
     * Номер владельца контакта в мессенджерах.
     */
    #[ORM\Column(type: 'string', length: 100)]
    private ?string $account_phone;

    /**
     * Значения внешних API например для Telegram, Instagram.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $api_id;

    /**
     * Значения внешних API например для Telegram, Instagram.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $api_hash;

    /**
     * Имя текущей сессии.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $session_name;

    /**
     * Лимит кол-ва отправки в минуту (Задаем в секундах).
     */
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $limit_time;

    /**
     * Лимит кол-ва отправки сообщений во времени $limit_time.
     */
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $limit_send;

    /**
     * Общий лимит отправки в сутки.
     */
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $limit_send_day;

    /**
     * Статус текущей сессии.
     * Возможные варианты active или inactive.
     */
    #[ORM\Column(type: 'chat_session_status_type')]
    private ?string $session_status = 'inactive';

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

    public function setApiId(?string $api_id): void
    {
        $this->api_id = $api_id;
    }

    public function getApiHash(): ?string
    {
        return $this->api_hash;
    }

    public function setApiHash(?string $api_hash): void
    {
        $this->api_hash = $api_hash;
    }

    public function getSessionName(): ?string
    {
        return $this->session_name;
    }

    public function setSessionName(?string $session_name): void
    {
        $this->session_name = $session_name;
    }

    public function getSessionStatus(): ?string
    {
        return $this->session_status;
    }

    public function setSessionStatus(?string $session_status): void
    {
        $this->session_status = $session_status;
    }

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

    public function getMessenger(): ?ChatMessenger
    {
        return $this->messenger;
    }

    public function setMessenger(?ChatMessenger $messenger): void
    {
        $this->messenger = $messenger;
    }
}
