<?php

namespace App\Entity;

use App\Repository\AutodialerCallResultRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Результат вызова.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'autodialers_calls_results')]
#[ORM\Entity(repositoryClass: AutodialerCallResultRepository::class)]
class AutodialerCallResult
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Вызов.
     */
    #[ORM\ManyToOne(targetEntity: 'Autodialer')]
    private ?Autodialer $autodialer;

    /**
     * Вызов.
     */
    #[ORM\ManyToOne(targetEntity: 'AutodialerCall', inversedBy: 'results')]
    private ?AutodialerCall $call;

    /**
     * Содержит информацию, которая определяет чем закончилась последняя попытка вызова для "лида".
     */
    #[ORM\Column(type: 'dial_status', nullable: true)]
    private ?string $external_status = null;

    /**
     * Содержит информацию, которая определяет чем закончилась последняя попытка вызова для "оператора".
     */
    #[ORM\Column(type: 'dial_status', nullable: true)]
    private ?string $internal_status = null;

    /**
     * 1 = Состояние выполненного расчёта статистики соотношения.
     */
    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private ?bool $ratio_calculated = false;

    /**
     * Обнаружен автоответчик.
     */
    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private ?bool $detected_machine = false;

    /**
     * Дата и время создания записи.
     */
    #[ORM\Column(type: 'datetime')]
    private DateTime $created_at;

    public function __construct(AutodialerCall $call)
    {
        $this->call = $call;
        $this->autodialer = $call->getAutodialer();
        $this->created_at = new DateTime();
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCall(): ?AutodialerCall
    {
        return $this->call;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    public function getRatioCalculated(): ?bool
    {
        return $this->ratio_calculated;
    }

    public function setRatioCalculated(?bool $ratio_calculated): void
    {
        $this->ratio_calculated = $ratio_calculated;
    }

    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    public function getExternalStatus(): ?string
    {
        return $this->external_status;
    }

    public function setExternalStatus(?string $external_status): AutodialerCallResult
    {
        $this->external_status = $external_status;

        return $this;
    }

    public function getInternalStatus(): ?string
    {
        return $this->internal_status;
    }

    public function setInternalStatus(?string $internal_status): AutodialerCallResult
    {
        $this->internal_status = $internal_status;

        return $this;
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
