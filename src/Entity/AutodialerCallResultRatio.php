<?php

namespace App\Entity;

use App\Repository\AutodialerCallResultRatioRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * Соотношение результатов вызова.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'autodialers_calls_result_ratio')]
#[ORM\Entity(repositoryClass: AutodialerCallResultRatioRepository::class)]
class AutodialerCallResultRatio
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Параметр автообзвона.
     */
    #[ORM\ManyToOne(targetEntity: 'Autodialer')]
    private ?Autodialer $autodialer;

    /**
     * Другой конец повесил трубку.
     *
     * AST_CONTROL_HANGUP = 1
     */
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private ?int $number_of_hangup = 0;

    /**
     * Количество в процессе вызова.
     *
     * AST_CONTROL_RINGING = 3
     */
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private ?int $number_of_ringing = 0;

    /**
     * Количество принятых вызовов.
     *
     * AST_CONTROL_ANSWER = 4
     */
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private ?int $number_of_answer = 0;

    /**
     * Количество занятых.
     *
     * AST_CONTROL_BUSY  = 5
     */
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private ?int $number_of_busy = 0;

    /**
     * Количество занятых (каналы заняты).
     *
     * AST_CONTROL_CONGESTION = 8
     */
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private ?int $number_of_congestion = 0;

    /**
     * Дата и время создания записи.
     */
    #[ORM\Column(type: 'datetime')]
    private DateTime $created_at;

    public function __construct(Autodialer $params)
    {
        $this->autodialer = $params;
        $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    public function setAutodialer(?Autodialer $autodialer): AutodialerCallResultRatio
    {
        $this->autodialer = $autodialer;

        return $this;
    }

    public function getNumberOfHangup(): ?int
    {
        return $this->number_of_hangup;
    }

    public function setNumberOfHangup(?int $number_of_hangup): AutodialerCallResultRatio
    {
        $this->number_of_hangup = $number_of_hangup;

        return $this;
    }

    public function getNumberOfRinging(): ?int
    {
        return $this->number_of_ringing;
    }

    public function setNumberOfRinging(?int $number_of_ringing): AutodialerCallResultRatio
    {
        $this->number_of_ringing = $number_of_ringing;

        return $this;
    }

    public function getNumberOfAnswer(): ?int
    {
        return $this->number_of_answer;
    }

    public function setNumberOfAnswer(?int $number_of_answer): AutodialerCallResultRatio
    {
        $this->number_of_answer = $number_of_answer;

        return $this;
    }

    public function getNumberOfBusy(): ?int
    {
        return $this->number_of_busy;
    }

    public function setNumberOfBusy(?int $number_of_busy): AutodialerCallResultRatio
    {
        $this->number_of_busy = $number_of_busy;

        return $this;
    }

    public function getNumberOfCongestion(): ?int
    {
        return $this->number_of_congestion;
    }

    public function setNumberOfCongestion(?int $number_of_congestion): AutodialerCallResultRatio
    {
        $this->number_of_congestion = $number_of_congestion;

        return $this;
    }
}
