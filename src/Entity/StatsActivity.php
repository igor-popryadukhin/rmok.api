<?php

namespace Src\Entity;

use DateTime;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\StatsActivityRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Статистика деятельности пользователя
 *
 * @ORM\Entity(repositoryClass=StatsActivityRepository::class)
 * @ORM\Table(name="stats_activities", indexes={
 *      @ORM\Index(name="search_index_type", columns={"type"}),
 *      @ORM\Index(name="search_index_start_action_at", columns={"start_action_at"}),
 *      @ORM\Index(name="search_index_end_action_at", columns={"end_action_at"}),
 *      @ORM\Index(name="search_index_previous_diff", columns={"previous_diff"})
 * })
 */
class StatsActivity
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * Организация, в которой произошло действие.
     *
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="Organization")
     */
    private ?Organization $organization;

    /**
     * Группа, в которой произошло действие.
     *
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="UserGroup")
     */
    private ?UserGroup $group;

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
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?User $user;

    /**
     * Тип действия
     *
     * @Assert\NotBlank()
     * @ORM\Column(name="`type`", type="stats_activity_type")
     */
    private ?string $type;

    /**
     * Дата и время завершения действия
     *
     *
     * @see https://www.nikolaposa.in.rs/blog/2019/07/01/stop-using-datetime/
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $start_action_at;

    /**
     * Дата и время завершения действия
     *
     * @see https://www.nikolaposa.in.rs/blog/2019/07/01/stop-using-datetime/
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $end_action_at;

    /**
     * Разница в секундах от предыдущего действия
     *
     * @see https://www.nikolaposa.in.rs/blog/2019/07/01/stop-using-datetime/
     * @ORM\Column(type="integer", nullable=true, options={"default": 0})
     */
    private int $previous_diff = 0;

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @param Organization|null $organization
     *
     * @return $this
     */
    public function setOrganization(?Organization $organization): self
    {
        $this->organization = $organization;
        return $this;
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
     * @return StatsActivity
     */
    public function setProject(?Project $project)
    {
        $this->project = $project;
        return $this;
    }

    /**
     * @return UserGroup|null
     */
    public function getGroup(): ?UserGroup
    {
        return $this->group;
    }

    /**
     * @param UserGroup|null $group
     *
     * @return $this
     */
    public function setGroup(?UserGroup $group): self
    {
        $this->group = $group;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * @param string|null $type
     *
     * @return StatsActivity
     */
    public function setType(?string $type): self
    {
        $this->type = $type;
        return $this;
    }

    /**
     * @param bool $timestamp
     *
     * @return DateTime|int|null
     */
    public function getStartActionAt(bool $timestamp = false)
    {
        if ($timestamp && $this->start_action_at instanceof DateTimeInterface) {
            return $this->start_action_at->getTimestamp();
        }
        return $this->start_action_at;
    }

    /**
     * @param DateTime|null $start_action_at
     *
     * @return StatsActivity
     */
    public function setStartActionAt(?DateTime $start_action_at): self
    {
        $this->start_action_at = $start_action_at;
        return $this;
    }

    /**
     * @param bool $timestamp
     *
     * @return DateTime|int|null
     */
    public function getEndActionAt(bool $timestamp = false)
    {
        if ($timestamp && $this->end_action_at instanceof DateTimeInterface) {
            return $this->end_action_at->getTimestamp();
        }
        return $this->end_action_at;
    }

    /**
     * @param DateTime|null $end_action_at
     *
     * @return StatsActivity
     */
    public function setEndActionAt(?DateTime $end_action_at)
    {
        $this->end_action_at = $end_action_at;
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
     * @return StatsActivity
     */
    public function setUser(?User $user)
    {
        $this->user = $user;
        return $this;
    }

    public function getPreviousDiff(): ?int
    {
        return $this->previous_diff;
    }

    public function setPreviousDiff(int $previous_diff): self
    {
        $this->previous_diff = $previous_diff;

        return $this;
    }
}
