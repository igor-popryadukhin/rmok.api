<?php

namespace App\Entity;

use App\Repository\AutodialerOperatorRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * Оператор.
 *
 * @ORM\Entity(repositoryClass=AutodialerOperatorRepository::class)
 * @ORM\Table(name="autodialers_operators",
 *     uniqueConstraints={@ORM\UniqueConstraint(columns={"autodialer_id", "user_id"})}
 *     )
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerOperator
{
    /**
     *
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * Параметр автообзвона
     *
     * @var \App\Entity\Autodialer|null
     * @ORM\ManyToOne(targetEntity="Autodialer")
     */
    private ?Autodialer $autodialer;

    /**
     * Оператор.
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", inversedBy="contacts")
     * @ORM\JoinColumn (unique=true)
     */
    private ?User $user;

    /**
     * Состояние занятости оператора.
     *
     * @var bool
     * @ORM\Column (type="boolean", nullable=true, options={"default": 0})
     */
    private bool $busy = false;

    /**
     * Оператор исключён, но в будущем может вернуться и продолжить свою работу.
     *
     * @var bool
     * @ORM\Column (type="boolean", nullable=true, options={"default": 0})
     */
    private bool $excluded = false;

    /**
     * Число вызовов совершенных текущим оператором в этом автодозвоне.
     *
     * @var int|null
     * @ORM\Column (type="integer")
     */
    private ?int $call_count;

    /**
     * Дата и время последнего совершенного вызова текущим оператором.
     *
     * @var \Datetime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $last_call_at;


    /**
     * @param \App\Entity\Autodialer $autodialer
     * @param \App\Entity\User       $user
     */
    public function __construct(Autodialer $autodialer, User $user)
    {
        $this->autodialer = $autodialer;
        $this->user = $user;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\Autodialer|null
     */
    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    /**
     * @param \App\Entity\Autodialer|null $autodialer
     *
     * @return AutodialerOperator
     */
    public function setAutodialer(?Autodialer $autodialer): AutodialerOperator
    {
        $this->autodialer = $autodialer;
        return $this;
    }

    /**
     * @return \App\Entity\User|null
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param \App\Entity\User|null $user
     *
     * @return AutodialerOperator
     */
    public function setUser(?User $user): AutodialerOperator
    {
        $this->user = $user;
        return $this;
    }

    /**
     * @return bool
     */
    public function getBusy(): bool
    {
        return $this->busy;
    }

    /**
     * @param bool $busy
     *
     * @return AutodialerOperator
     */
    public function setBusy(bool $busy): AutodialerOperator
    {
        $this->busy = $busy;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getCallCount(): ?int
    {
        return $this->call_count;
    }

    /**
     * @param int|null $call_count
     *
     * @return AutodialerOperator
     */
    public function setCallCount(?int $call_count): AutodialerOperator
    {
        $this->call_count = $call_count;
        return $this;
    }

    /**
     * @return \Datetime|null
     */
    public function getLastCallAt(): ?DateTime
    {
        return $this->last_call_at;
    }

    /**
     * @param \Datetime|null $last_call_at
     *
     * @return AutodialerOperator
     */
    public function setLastCallAt(?DateTime $last_call_at): AutodialerOperator
    {
        $this->last_call_at = $last_call_at;
        return $this;
    }

    /**
     * @return bool
     */
    public function isExcluded(): bool
    {
        return $this->excluded;
    }

    /**
     * @param bool $excluded
     */
    public function setExcluded(bool $excluded): void
    {
        $this->excluded = $excluded;
    }

    /**
     * Возвращает внутренний номер телефона оператора.
     *
     * @return bool|string
     */
    public function getNumber(): bool|string
    {
        return $this?->user?->getPbxConfig()?->getLogin() ?? false;
    }
}