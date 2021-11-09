<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\DTO\RTC\RTCConfiguration;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity
 * @ORM\Table(name="users_pbx_configurations",
 *     uniqueConstraints={
 * 				@ORM\UniqueConstraint(name="PBX_CONFIG_UNIQUE", columns={"server", "login"})
 * })
 * @UniqueEntity(
 *     fields={"server", "login"},
 *     errorPath="login", message="Telephony parameters are already in use."
 * )
 */
class UserPBXConfig
{
    /**
     * @Assert\NotBlank
     * @ORM\Id
     * @ORM\OneToOne (targetEntity="User", inversedBy="pbx_config", fetch="EXTRA_LAZY")
     */
    private ?User $user;

    /**
     * @var string|null
     * @ORM\Column(type="string", length=15, options={"default": "wss"})
     */
    private ?string $schema = "wss";

    /**
     * @Assert\NotBlank
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $server = "";

    /**
     * @var int
     * @ORM\Column(type="integer")
     */
    private int $port = 443;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $display_name = "";

    /**
     * @Assert\NotBlank()
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $login = "";

    /**
     * @Assert\NotBlank
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $password = "";

    /**
     * @var \Src\DTO\RTC\RTCConfiguration|null
     * @ORM\Column(type="object", nullable=true)
     */
    private ?RTCConfiguration $rtc_configuration = null;

    /**
     * @param \Src\Entity\User $user
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * @return User|null
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param User|null $user
     */
    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    /**
     * @return string|null
     */
    public function getServer(): ?string
    {
        return $this->server;
    }

    /**
     * @param string|null $server
     */
    public function setServer(?string $server): void
    {
        $this->server = $server;
    }

    /**
     * @return string|null
     */
    public function getLogin(): ?string
    {
        return $this->login;
    }

    /**
     * @param string|null $login
     */
    public function setLogin(?string $login): void
    {
        $this->login = $login;
    }

    /**
     * @return string|null
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    /**
     * @param string|null $password
     */
    public function setPassword(?string $password): void
    {
        $this->password = $password;
    }

    /**
     * @return string|null
     */
    public function getDisplayName(): ?string
    {
        return $this->display_name;
    }

    /**
     * @param string|null $display_name
     */
    public function setDisplayName(?string $display_name): void
    {
        $this->display_name = $display_name;
    }

    /**
     * @return int
     */
    public function getPort(): int
    {
        return $this->port;
    }

    /**
     * @param int $port
     */
    public function setPort(int $port): void
    {
        $this->port = $port;
    }

    /**
     * @return string|null
     */
    public function getSchema(): ?string
    {
        return $this->schema;
    }

    /**
     * @param string|null $schema
     */
    public function setSchema(?string $schema): void
    {
        $this->schema = $schema;
    }

    /**
     * @return \Src\DTO\RTC\RTCConfiguration|null
     */
    public function getRtcConfiguration(): ?RTCConfiguration
    {
        return $this->rtc_configuration ?? new RTCConfiguration();
    }

    /**
     * @param \Src\DTO\RTC\RTCConfiguration|null $rtc_configuration
     */
    public function setRtcConfiguration(?RTCConfiguration $rtc_configuration): void
    {
        $this->rtc_configuration = $rtc_configuration;
    }
}
