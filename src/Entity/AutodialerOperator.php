<?php

namespace App\Entity;

use App\Repository\AutodialerOperatorRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Оператор.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'autodialers_operators')]
#[ORM\UniqueConstraint(columns: ['autodialer_id', 'user_id'])]
#[ORM\Entity(repositoryClass: AutodialerOperatorRepository::class)]
class AutodialerOperator
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Параметр автообзвона.
     */
    #[ORM\ManyToOne(targetEntity: 'Autodialer', inversedBy: 'operators')]
    private ?Autodialer $autodialer;

    /**
     * Оператор.
     */
    #[ORM\ManyToOne(targetEntity: 'User')]
    #[ORM\JoinColumn(unique: true)]
    private ?User $user;

    /**
     * Оператор исключён, но в будущем может вернуться и продолжить свою работу.
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private bool $excluded = false;

    /**
     * Число вызовов совершенных текущим оператором в этом автодозвоне.
     */
    #[ORM\Column(type: 'integer')]
    private ?int $call_count;

    /**
     * Дата и время последнего совершенного вызова текущим оператором.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $last_call_at;

    public function __construct(Autodialer $autodialer, User $user)
    {
        $this->autodialer = $autodialer;
        $this->user = $user;
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    public function setAutodialer(?Autodialer $autodialer): AutodialerOperator
    {
        $this->autodialer = $autodialer;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): AutodialerOperator
    {
        $this->user = $user;

        return $this;
    }

    public function getCallCount(): ?int
    {
        return $this->call_count;
    }

    public function setCallCount(?int $call_count): AutodialerOperator
    {
        $this->call_count = $call_count;

        return $this;
    }

    public function getLastCallAt(): ?DateTime
    {
        return $this->last_call_at;
    }

    public function setLastCallAt(?DateTime $last_call_at): AutodialerOperator
    {
        $this->last_call_at = $last_call_at;

        return $this;
    }

    public function isExcluded(): bool
    {
        return $this->excluded;
    }

    public function setExcluded(bool $excluded): void
    {
        $this->excluded = $excluded;
    }

    /**
     * Возвращает внутренний номер телефона оператора.
     */
    public function getNumber(): bool|string
    {
        return $this->user?->getPbxConfig()?->getLogin() ?? false;
    }
}
