<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="users_ate_configurations")
 */
class UserATEConfig
{
    /**
     * @ORM\Id
     * @ORM\OneToOne (targetEntity="User", inversedBy="ate_config", fetch="EXTRA_LAZY")
     */
    private ?User $user;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $server;

    /**
     * @var int
     * @ORM\Column(type="integer")
     */
    private int $port;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $display_name;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $login;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $password;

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
}
