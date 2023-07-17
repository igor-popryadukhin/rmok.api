<?php

namespace App\Entity;

use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Repository\AutodialerCallRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Ramsey\Uuid\Uuid;

/**
 * Список контактов для автодозвона.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'autodialers_calls')]
#[ORM\UniqueConstraint(columns: ['autodialer_id', 'contact_id'])]
#[ORM\Entity(repositoryClass: AutodialerCallRepository::class)]
class AutodialerCall
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Параметры автообзвона.
     */
    #[ORM\ManyToOne(targetEntity: 'Autodialer', inversedBy: 'calls')]
    private ?Autodialer $autodialer;

    /**
     * Результаты вызовов.
     */
    #[ORM\OneToMany(targetEntity: 'AutodialerCallResult', mappedBy: 'call')]
    private ArrayCollection|PersistentCollection $results;

    /**
     * Контакт.
     */
    #[ORM\ManyToOne(targetEntity: 'Contact')]
    private ?Contact $contact;

    /**
     * Приоритет.
     */
    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    private ?int $priority = 1;

    /**
     * Состояние процесса для одного вызова.
     *
     * * init - Начальное состояние.
     * * process - Вызов взят в работу.
     * * complete - Завершён.
     */
    #[ORM\Column(type: 'call_state_progress', options: ['default' => 0])]
    private ?string $progress = CallStateProgressType::INIT;

    /**
     * Время совершения последнего вызова.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $last_call_at = null;

    /**
     * Дата и время создания записи.
     */
    #[ORM\Column(type: 'datetime')]
    private ?DateTime $created_at;

    /**
     * Дата и время последнего вызова.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $next_call_in_at;

    /**
     * Осталось попыток.
     */
    #[ORM\Column(type: 'smallint')]
    private int $attempts_left = 0;

    /**
     * В данный момент совершается вызов.
     * True - Совершается вызов.
     * False - Вызов не совершается.
     */
    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private bool $is_calling = false;

    /**
     * Содержит информацию, которая определяет чем закончилась последняя попытка вызова для "лида".
     */
    #[ORM\Column(type: 'dial_status', nullable: true)]
    private ?string $last_external_status = null;

    /**
     * Содержит информацию, которая определяет чем закончилась последняя попытка вызова для "оператора".
     */
    #[ORM\Column(type: 'dial_status', nullable: true)]
    private ?string $last_internal_status = null;

    /**
     * Обнаружен автоответчик.
     */
    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private ?bool $detected_machine = false;

    public function __construct(Autodialer $autodialer, Contact $contact)
    {
        $this->autodialer = $autodialer;
        $this->contact = $contact;
        $this->created_at = new DateTime();
        $this->results = new ArrayCollection();
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function getPriority(): ?int
    {
        return $this->priority;
    }

    public function setPriority(?int $priority): AutodialerCall
    {
        $this->priority = $priority;

        return $this;
    }

    public function getLastCallAt(): ?DateTime
    {
        return $this->last_call_at;
    }

    public function setLastCallAt(?DateTime $last_call_at): AutodialerCall
    {
        $this->last_call_at = $last_call_at;

        return $this;
    }

    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    public function getProgress(): ?string
    {
        return $this->progress;
    }

    public function setProgress(?string $progress): void
    {
        $this->progress = $progress;
    }

    public function getAttemptsLeft(): int
    {
        return $this->attempts_left;
    }

    /**
     * Потратить попытку.
     * Уменьшает значение свойства "attempts_left" на одну единицу.
     */
    public function spendAttempt(): void
    {
        $count = $this->attempts_left - 1;
        if ($count >= 0) {
            $this->attempts_left = $count;
        }
    }

    public function isIsCalling(): bool
    {
        return $this->is_calling;
    }

    public function setIsCalling(bool $is_calling): void
    {
        $this->is_calling = $is_calling;
    }

    public function getNextCallInAt(): ?DateTime
    {
        return $this->next_call_in_at;
    }

    public function setNextCallInAt(?DateTime $next_call_in_at): void
    {
        $this->next_call_in_at = $next_call_in_at;
    }

    public function getResults(): ArrayCollection|PersistentCollection
    {
        return $this->results;
    }

    public function setAttemptsLeft(int $attempts_left): void
    {
        $this->attempts_left = $attempts_left;
    }

    public function getLastExternalStatus(): ?string
    {
        return $this->last_external_status;
    }

    public function getLastInternalStatus(): ?string
    {
        return $this->last_internal_status;
    }

    public function setLastExternalStatus(?string $last_external_status): void
    {
        $this->last_external_status = $last_external_status;
    }

    public function setLastInternalStatus(?string $last_internal_status): void
    {
        $this->last_internal_status = $last_internal_status;
    }

    public function getDetectedMachine(): ?bool
    {
        return $this->detected_machine;
    }

    public function setDetectedMachine(?bool $detected_machine): void
    {
        $this->detected_machine = $detected_machine;
    }
}
