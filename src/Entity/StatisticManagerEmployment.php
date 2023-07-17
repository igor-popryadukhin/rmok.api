<?php

namespace App\Entity;

use App\Repository\StatisticManagerEmploymentRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Статистика деятельности пользователя.
 */
#[ORM\Table(name: 'statistics_managers_employments')]
#[ORM\Index(columns: ['created_at'])]
#[ORM\Entity(repositoryClass: StatisticManagerEmploymentRepository::class)]
class StatisticManagerEmployment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Проект, в котором произошло действие.
     */
    #[Assert\NotBlank]
    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $project;

    /**
     * Пользователь совершивший действие.
     */
    #[ORM\ManyToOne(targetEntity: 'User')]
    private ?User $user;

    /**
     * Тип действия.
     */
    #[ORM\ManyToOne(targetEntity: 'StatisticManagerEmploymentType')]
    private ?StatisticManagerEmploymentType $type;

    /**
     * Затраченное время (сек.) прибывания в данном состоянии.
     */
    #[ORM\Column(type: 'integer', nullable: true, options: ['default' => 0])]
    private int $seconds;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private DateTime $created_at;

    public function __construct(User $user, StatisticManagerEmploymentType $type, int $seconds)
    {
        $this->user = $user;
        $this->project = $user->getProject();
        $this->type = $type;
        $this->seconds = $seconds;
        $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @return StatisticManagerEmployment
     */
    public function setProject(?Project $project)
    {
        $this->project = $project;

        return $this;
    }

    /**
     * @return StatisticManagerEmploymentType|null
     */
    public function getType()
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @return StatisticManagerEmployment
     */
    public function setUser(?User $user)
    {
        $this->user = $user;

        return $this;
    }

    public function getSeconds(): int
    {
        return $this->seconds;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }
}
