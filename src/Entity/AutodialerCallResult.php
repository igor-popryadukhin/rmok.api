<?php

namespace App\Entity;

use App\Repository\AutodialerCallResultRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * Результат вызова.
 *
 * @ORM\Entity(repositoryClass=AutodialerCallResultRepository::class)
 * @ORM\Table(name="autodialers_calls_results")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCallResult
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
     * Вызов
     *
     * @var Autodialer|null
     * @ORM\ManyToOne(targetEntity="Autodialer")
     */
    private ?Autodialer $autodialer;

    /**
     * Вызов
     *
     * @var AutodialerCall|null
     * @ORM\ManyToOne(targetEntity="AutodialerCall", inversedBy="results")
     */
    private ?AutodialerCall $call;

    /**
     * Содержит информацию, которая определяет чем закончилась последняя попытка вызова для "лида".
     * 
     * @var string|null
     * @ORM\Column(type="dial_status", nullable=true)
     */
    private ?string $external_status = null;

    /**
     * Содержит информацию, которая определяет чем закончилась последняя попытка вызова для "оператора".
     *
     * @var string|null
     * @ORM\Column(type="dial_status", nullable=true)
     */
    private ?string $internal_status = null;

    /**
     * 1 = Состояние выполненного расчёта статистики соотношения.
     *
     * @var bool|null
     * @ORM\Column(type="boolean", options={"default": "0"})
     */
    private ?bool $ratio_calculated = false;

    /**
     * Обнаружен автоответчик.
     *
     * @var bool|null
     * @ORM\Column(type="boolean", options={"default": "0"})
     */
    private ?bool $detected_machine = false;


    /**
     * Дата и время создания записи
     *
     * @var \DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * @param \App\Entity\AutodialerCall $call
     * @param string                     $reason
     */
    public function __construct(AutodialerCall $call)
    {
        $this->call = $call;
        $this->autodialer = $call->getAutodialer();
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
     * @return \App\Entity\AutodialerCall|null
     */
    public function getCall(): ?AutodialerCall
    {
        return $this->call;
    }

    /**
     * @return \DateTime
     */
    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    /**
     * @return bool|null
     */
    public function getRatioCalculated(): ?bool
    {
        return $this->ratio_calculated;
    }

    /**
     * @param bool|null $ratio_calculated
     */
    public function setRatioCalculated(?bool $ratio_calculated): void
    {
        $this->ratio_calculated = $ratio_calculated;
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
    public function getExternalStatus(): ?string
    {
        return $this->external_status;
    }

    /**
     * @param string|null $external_status
     *
     * @return AutodialerCallResult
     */
    public function setExternalStatus(?string $external_status): AutodialerCallResult
    {
        $this->external_status = $external_status;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getInternalStatus(): ?string
    {
        return $this->internal_status;
    }

    /**
     * @param string|null $internal_status
     *
     * @return AutodialerCallResult
     */
    public function setInternalStatus(?string $internal_status): AutodialerCallResult
    {
        $this->internal_status = $internal_status;
        return $this;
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