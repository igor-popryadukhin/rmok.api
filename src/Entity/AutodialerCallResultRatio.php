<?php

namespace App\Entity;

use App\Repository\AutodialerCallResultRatioRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * Соотношение результатов вызова.
 *
 * @ORM\Entity(repositoryClass=AutodialerCallResultRatioRepository::class)
 * @ORM\Table(name="autodialers_calls_result_ratio")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCallResultRatio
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
     * Параметр автообзвона.
     *
     * @var \App\Entity\Autodialer|null
     * @ORM\ManyToOne(targetEntity="Autodialer")
     */
    private ?Autodialer $autodialer;

    /**
     * Другой конец повесил трубку.
     *
     * AST_CONTROL_HANGUP = 1
     *
     * @ORM\Column(type="integer", options={"default": "0"})
     */
    private ?int $number_of_hangup = 0;

    /**
     * Количество в процессе вызова.
     *
     * AST_CONTROL_RINGING = 3
     *
     * @ORM\Column(type="integer", options={"default": "0"})
     */
    private ?int $number_of_ringing = 0;

    /**
     * Количество принятых вызовов.
     *
     * AST_CONTROL_ANSWER = 4
     *
     * @var int|null
     * @ORM\Column(type="integer", options={"default": "0"})
     */
    private ?int $number_of_answer = 0;

    /**
     * Количество занятых.
     *
     * AST_CONTROL_BUSY  = 5
     *
     * @var int|null
     * @ORM\Column(type="integer", options={"default": "0"})
     */
    private ?int $number_of_busy = 0;

    /**
     * Количество занятых (каналы заняты)
     *
     * AST_CONTROL_CONGESTION = 8
     *
     * @var int|null
     * @ORM\Column(type="integer", options={"default": "0"})
     */
    private ?int $number_of_congestion = 0;

    /**
     * Дата и время создания записи
     *
     * @var \DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * @param \App\Entity\Autodialer $params
     */
    public function __construct(Autodialer $params)
    {
        $this->autodialer = $params;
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
     * @return \App\Entity\Autodialer|null
     */
    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    /**
     * @param \App\Entity\Autodialer|null $autodialer
     *
     * @return AutodialerCallResultRatio
     */
    public function setAutodialer(?Autodialer $autodialer): AutodialerCallResultRatio
    {
        $this->autodialer = $autodialer;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getNumberOfHangup(): ?int
    {
        return $this->number_of_hangup;
    }

    /**
     * @param int|null $number_of_hangup
     *
     * @return AutodialerCallResultRatio
     */
    public function setNumberOfHangup(?int $number_of_hangup): AutodialerCallResultRatio
    {
        $this->number_of_hangup = $number_of_hangup;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getNumberOfRinging(): ?int
    {
        return $this->number_of_ringing;
    }

    /**
     * @param int|null $number_of_ringing
     *
     * @return AutodialerCallResultRatio
     */
    public function setNumberOfRinging(?int $number_of_ringing): AutodialerCallResultRatio
    {
        $this->number_of_ringing = $number_of_ringing;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getNumberOfAnswer(): ?int
    {
        return $this->number_of_answer;
    }

    /**
     * @param int|null $number_of_answer
     *
     * @return AutodialerCallResultRatio
     */
    public function setNumberOfAnswer(?int $number_of_answer): AutodialerCallResultRatio
    {
        $this->number_of_answer = $number_of_answer;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getNumberOfBusy(): ?int
    {
        return $this->number_of_busy;
    }

    /**
     * @param int|null $number_of_busy
     *
     * @return AutodialerCallResultRatio
     */
    public function setNumberOfBusy(?int $number_of_busy): AutodialerCallResultRatio
    {
        $this->number_of_busy = $number_of_busy;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getNumberOfCongestion(): ?int
    {
        return $this->number_of_congestion;
    }

    /**
     * @param int|null $number_of_congestion
     *
     * @return AutodialerCallResultRatio
     */
    public function setNumberOfCongestion(?int $number_of_congestion): AutodialerCallResultRatio
    {
        $this->number_of_congestion = $number_of_congestion;
        return $this;
    }
}