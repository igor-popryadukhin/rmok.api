<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'users_pbx_configurations')]
#[ORM\UniqueConstraint(name: 'PBX_CONFIG_UNIQUE', columns: ['server', 'login'])]
#[ORM\Entity]
#[UniqueEntity(fields: ['server', 'login'], errorPath: 'login', message: 'Telephony parameters are already in use.')]
class UserPBXConfig
{
    #[Assert\NotBlank]
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: 'User', inversedBy: 'pbx_config', cascade: ['persist'], fetch: 'EXTRA_LAZY')]
    private ?User $user;

    #[ORM\Column(name: '`schema`', type: 'string', length: 15, options: ['default' => 'wss'])]
    private ?string $schema = 'wss';

    #[Assert\NotBlank]
    #[ORM\Column(type: 'string')]
    private ?string $server = '';

    #[ORM\Column(type: 'integer')]
    private int $port = 443;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $display_name = '';

    #[Assert\NotBlank]
    #[ORM\Column(type: 'string')]
    private ?string $login = '';

    #[Assert\NotBlank]
    #[ORM\Column(type: 'string')]
    private ?string $password = '';

    #[ORM\Column(type: 'json', nullable: true)]
    private $rtc_configuration = null;

    /**
     * @param \App\Entity\User $user
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    public function getServer(): ?string
    {
        return $this->server;
    }

    public function setServer(?string $server): void
    {
        $this->server = $server;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function setLogin(?string $login): void
    {
        $this->login = $login;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): void
    {
        $this->password = $password;
    }

    public function getDisplayName(): ?string
    {
        return $this->display_name;
    }

    public function setDisplayName(?string $display_name): void
    {
        $this->display_name = $display_name;
    }

    public function getPort(): int
    {
        return $this->port;
    }

    public function setPort(int $port): void
    {
        $this->port = $port;
    }

    public function getSchema(): ?string
    {
        return $this->schema;
    }

    public function setSchema(?string $schema): void
    {
        $this->schema = $schema;
    }

    /**
     * @return object|null
     */
    public function getRtcConfiguration()
    {
        return $this->rtc_configuration;
    }

    /**
     * @param \stdClass|null $rtc_configuration
     */
    public function setRtcConfiguration($rtc_configuration): void
    {
        $this->rtc_configuration = $rtc_configuration;
    }
}
