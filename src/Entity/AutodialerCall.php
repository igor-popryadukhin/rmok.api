<?php

namespace App\Entity;

use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Repository\AutodialerCallRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

/**
 * Список контактов для автообзвона.
 *
 * @ORM\Entity(repositoryClass=AutodialerCallRepository::class)
 * @ORM\Table(name="autodialers_calls", uniqueConstraints={
 *        @ORM\UniqueConstraint(columns={"autodialer_id", "contact_id"})
 *    })
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCall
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
     * Параметры автообзвона.
     *
     * @var \App\Entity\Autodialer|null
     * @ORM\ManyToOne(targetEntity="Autodialer", inversedBy="calls")
     */
    private ?Autodialer $autodialer;

    /**
     * Результаты вызовов.
     *
     * @var \Doctrine\Common\Collections\ArrayCollection|\Doctrine\ORM\PersistentCollection
     * @ORM\OneToMany (targetEntity="AutodialerCallResult", mappedBy="call")
     */
    private ArrayCollection|PersistentCollection $results;

    /**
     * Контакт.
     *
     * @var \App\Entity\Contact|null
     * @ORM\ManyToOne(targetEntity="Contact")
     */
    private ?Contact $contact;

    /**
     * Приоритет.
     *
     * @ORM\Column(type="integer", options={"default": "1"})
     */
    private ?int $priority = 1;

    /**
     * Состояние процесса для одного вызова.
     *
     * * init - Начальное состояние.
     * * process - Вызов взят в работу.
     * * complete - Завершён.
     *
     * @ORM\Column(type="call_state_progress", options={"default": 0})
     */
    private ?string $progress = CallStateProgressType::INIT;

    /**
     * Время совершения последнего вызова.
     *
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $last_call_at = null;

    /**
     * Дата и время создания записи.
     *
     * @var \DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * Дата и время последнего вызова.
     *
     * @var \DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $next_call_in_at;

    /**
     * Осталось попыток.
     *
     * @var int
     * @ORM\Column(type="smallint")
     */
    private int $attempts_left = 0;

    /**
     * В данный момент совершается вызов.
     * True - Совершается вызов.
     * False - Вызов не совершается.
     *
     * @var bool
     * @ORM\Column(type="boolean", options={"default": "0"})
     */
    private bool $is_calling = false;

    /**
     * Новый
     *
     * @var bool
     * @ORM\Column(type="boolean", options={"default": "1"})
     */
    private bool $new = true;

    /**
     * Содержит информацию, которая определяет чем закончилась последняя попытка вызова для "лида".
     *
     * @var string|null
     * @ORM\Column(type="dial_status", nullable=true)
     */
    private ?string $last_external_status = null;

    /**
     * Содержит информацию, которая определяет чем закончилась последняя попытка вызова для "оператора".
     *
     * @var string|null
     * @ORM\Column(type="dial_status", nullable=true)
     */
    private ?string $last_internal_status = null;

    /**
     * Обнаружен автоответчик.
     *
     * @var bool|null
     * @ORM\Column(type="boolean", options={"default": "0"})
     */
    private ?bool $detected_machine = false;

    /**
     * @param \App\Entity\Autodialer $autodialer
     * @param \App\Entity\Contact    $contact
     */
    public function __construct(Autodialer $autodialer, Contact $contact)
    {
        $this->autodialer = $autodialer;
        $this->contact = $contact;
        $this->created_at = new DateTime();
        $this->results = new ArrayCollection();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @param \App\Entity\Contact|null $contact
     *
     * @return AutodialerCall
     */
    public function setContact(?Contact $contact): AutodialerCall
    {
        $this->contact = $contact;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getPriority(): ?int
    {
        return $this->priority;
    }

    /**
     * @param int|null $priority
     *
     * @return AutodialerCall
     */
    public function setPriority(?int $priority): AutodialerCall
    {
        $this->priority = $priority;
        return $this;
    }

    /**
     * @return \DateTime|null
     */
    public function getLastCallAt(): ?DateTime
    {
        return $this->last_call_at;
    }

    /**
     * @param \DateTime|null $last_call_at
     *
     * @return AutodialerCall
     */
    public function setLastCallAt(?DateTime $last_call_at): AutodialerCall
    {
        $this->last_call_at = $last_call_at;
        return $this;
    }

    /**
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    /**
     * @return \App\Entity\Autodialer|null
     */
    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    /**
     * @return string|null
     */
    public function getProgress(): ?string
    {
        return $this->progress;
    }

    /**
     * @param string|null $progress
     */
    public function setProgress(?string $progress): void
    {
        $this->progress = $progress;
    }

    /**
     * @return int
     */
    public function getAttemptsLeft(): int
    {
        return $this->attempts_left;
    }

    /**
     * Потратить попытку.
     * Уменьшает значение свойства "attempts_left" на одну единицу.
     *
     * @return void
     */
    public function spendAttempt(): void
    {
        $count = $this->attempts_left - 1;
        if ($count >= 0) {
            $this->attempts_left = $count;
        }
    }

    /**
     * @return bool
     */
    public function isIsCalling(): bool
    {
        return $this->is_calling;
    }

    /**
     * @param bool $is_calling
     */
    public function setIsCalling(bool $is_calling): void
    {
        $this->is_calling = $is_calling;
    }

    /**
     * @return \DateTime|null
     */
    public function getNextCallInAt(): ?DateTime
    {
        return $this->next_call_in_at;
    }

    /**
     * @param \DateTime|null $next_call_in_at
     */
    public function setNextCallInAt(?DateTime $next_call_in_at): void
    {
        $this->next_call_in_at = $next_call_in_at;
    }

    /**
     * @return \Doctrine\Common\Collections\ArrayCollection|\Doctrine\ORM\PersistentCollection
     */
    public function getResults(): ArrayCollection|PersistentCollection
    {
        return $this->results;
    }

    /**
     * @param int $attempts_left
     */
    public function setAttemptsLeft(int $attempts_left): void
    {
        $this->attempts_left = $attempts_left;
    }

    /**
     * @return bool
     */
    public function isNew(): bool
    {
        return $this->new;
    }

    /**
     * @param bool $new
     */
    public function setNew(bool $new): void
    {
        $this->new = $new;
    }

    /**
     * @return string|null
     */
    public function getLastExternalStatus(): ?string
    {
        return $this->last_external_status;
    }

    /**
     * @return string|null
     */
    public function getLastInternalStatus(): ?string
    {
        return $this->last_internal_status;
    }

    /**
     * @param string|null $last_external_status
     */
    public function setLastExternalStatus(?string $last_external_status): void
    {
        $this->last_external_status = $last_external_status;
    }

    /**
     * @param string|null $last_internal_status
     */
    public function setLastInternalStatus(?string $last_internal_status): void
    {
        $this->last_internal_status = $last_internal_status;
    }

    /**
     * @return bool|null
     */
    public function getDetectedMachine(): ?bool
    {
        return $this->detected_machine;
    }

    /**
     * @param bool|null $detected_machine
     */
    public function setDetectedMachine(?bool $detected_machine): void
    {
        $this->detected_machine = $detected_machine;
    }


}
