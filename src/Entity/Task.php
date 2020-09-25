<?php

namespace App\Entity;

use App\Repository\TaskRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=TaskRepository::class)
 * @ORM\Table(name="tasks")
 */
class Task
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $name;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $description;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $type;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $status;

    /**
     * Period of execution
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $period_of_execution;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * @var OperatorGroup|null
     * @ORM\ManyToOne(targetEntity="Operator", fetch="EXTRA_LAZY")
     */
    private ?OperatorGroup $operator;

    /**
     * Task constructor.
     */
    public function __construct()
    {
        $this->period_of_execution = new DateTime();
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
     * @return OperatorGroup|null
     */
    public function getOperator(): ?OperatorGroup
    {
        return $this->operator;
    }

    /**
     * @param OperatorGroup|null $operator
     */
    public function setOperator(?OperatorGroup $operator): void
    {
        $this->operator = $operator;
    }

    /**
     * @return DateTime|null
     */
    public function getPeriodOfExecution(): ?DateTime
    {
        return $this->period_of_execution;
    }

    /**
     * @param DateTime|null $period_of_execution
     */
    public function setPeriodOfExecution(?DateTime $period_of_execution): void
    {
        $this->period_of_execution = $period_of_execution;
    }
}
