<?php

namespace Src\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\UserSessionRepository;

/**
 * @ORM\Entity(repositoryClass=UserSessionRepository::class)
 * @ORM\Table(name="users_sessions")
 */
class UserSession
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private int $id;

    /**
     * Пользователь системы.
     *
     * @ORM\ManyToOne (targetEntity="User", inversedBy="sessions", fetch="EXTRA_LAZY")
     */
    private ?User $user;

    /**
     * Наименование браузера.
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $browser_name = null;

    /**
     * Версия браузера.
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $browser_version = null;

    /**
     * Наименование операционной системы под которой запущен браузер.
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $os_name = null;

    /**
     * Версия операционной системы.
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $os_version = null;

    /**
     * Идентификационная строка клиентского приложения, использующая определённый сетевой протокол.
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $user_agent = null;

    /**
     * IP адрес.
     *
     * @var string|null
     * @ORM\Column(type="string", length=32, nullable=true)
     */
    private ?string $ip = null;

    /**
     * Токен обновления - это особый вид токена, используемый для получения обновленного токена доступа.
     *
     * @var string|null
     * @ORM\Column(type="string", length=40, nullable=true, unique=true)
     */
    private ?string $refresh_token;

    /**
     * Дата и время обновления refresh token.
     *
     * @var DateTime
     * @ORM\Column(type="datetime", nullable=true)
     */
    private DateTime $refresh_token_at;

    /**
     * Дата и время создания текущей записи.
     *
     * @var DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * User constructor.
     */
    public function __construct(User $user, string $refresh_token, string $ip, ?string $user_agent = null)
    {
        $this->user = $user;
        $this->refresh_token = $refresh_token;
        $this->ip = $ip;
        $this->user_agent = $user_agent;
        $this->created_at = new DateTime();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string|null
     */
    public function getUserAgent(): ?string
    {
        return $this->user_agent;
    }

    /**
     * @return string|null
     */
    public function getIp(): ?string
    {
        return $this->ip;
    }

    /**
     * @return string|null
     */
    public function getRefreshToken(): ?string
    {
        return $this->refresh_token;
    }

    /**
     * @return \DateTime
     */
    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    /**
     * @return \Src\Entity\User|null
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param string|null $refresh_token
     */
    public function setRefreshToken(?string $refresh_token): void
    {
        $this->refresh_token = $refresh_token;
    }

    /**
     * @return string|null
     */
    public function getBrowserName(): ?string
    {
        return $this->browser_name;
    }

    /**
     * @param string|null $browser_name
     */
    public function setBrowserName(?string $browser_name): void
    {
        $this->browser_name = $browser_name;
    }

    /**
     * @return string|null
     */
    public function getBrowserVersion(): ?string
    {
        return $this->browser_version;
    }

    /**
     * @param string|null $browser_version
     */
    public function setBrowserVersion(?string $browser_version): void
    {
        $this->browser_version = $browser_version;
    }

    /**
     * @return string|null
     */
    public function getOsName(): ?string
    {
        return $this->os_name;
    }

    /**
     * @param string|null $os_name
     */
    public function setOsName(?string $os_name): void
    {
        $this->os_name = $os_name;
    }

    /**
     * @return string|null
     */
    public function getOsVersion(): ?string
    {
        return $this->os_version;
    }

    /**
     * @param string|null $os_version
     */
    public function setOsVersion(?string $os_version): void
    {
        $this->os_version = $os_version;
    }

    /**
     * @return \DateTime
     */
    public function getRefreshTokenAt(): DateTime
    {
        return $this->refresh_token_at;
    }

    /**
     * @param \DateTime $refresh_token_at
     */
    public function setRefreshTokenAt(DateTime $refresh_token_at): void
    {
        $this->refresh_token_at = $refresh_token_at;
    }
}
