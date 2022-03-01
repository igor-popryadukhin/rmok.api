<?php

namespace App\Entity;

use App\Repository\StatisticManagerEmploymentRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Статистика деятельности пользователя
 *
 * @ORM\Entity(repositoryClass=StatisticManagerEmploymentRepository::class)
 * @ORM\Table(name="statistics_managers_employments", indexes={
 *     @ORM\Index(columns={"created_at"})
 *    })
 */
class StatisticManagerEmployment
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * Проект, в котором произошло действие.
     *
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $project;

    /**
     * Пользователь совершивший действие.
     *
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?User $user;

    /**
     * Тип действия
     *
     * @ORM\ManyToOne (targetEntity="StatisticManagerEmploymentType")
     */
    private ?StatisticManagerEmploymentType $type;

    /**
     * Затраченное время (сек.) прибывания в данном состоянии.
     *
     * @ORM\Column(type="integer", nullable=true, options={"default": 0})
     */
    private int $seconds;

    /**
     * @var DateTime
     * @ORM\Column(type="datetime", nullable=true)
     */
    private DateTime $created_at;

    public function __construct(User $user, StatisticManagerEmploymentType $type, int $seconds)
    {
        $this->user = $user;
        $this->project = $user->getProject();
        $this->type = $type;
        $this->seconds = $seconds;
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
     * @return Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @param Project|null $project
     *
     * @return StatisticManagerEmployment
     */
    public function setProject(?Project $project)
    {
        $this->project = $project;
        return $this;
    }

    /**
     * @return \App\Entity\StatisticManagerEmploymentType|null
     */
    public function getType()
    {
        return $this->type;
    }

    /**
     * @param string|null $type
     *
     * @return StatisticManagerEmployment
     */
    public function setType(?string $type): self
    {
        $this->type = $type;
        return $this;
    }

    /**
     * @return User|null
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param User|null $user
     *
     * @return StatisticManagerEmployment
     */
    public function setUser(?User $user)
    {
        $this->user = $user;
        return $this;
    }

    /**
     * @return int
     */
    public function getSeconds(): int
    {
        return $this->seconds;
    }

    /**
     * @return \DateTime
     */
    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }
}
