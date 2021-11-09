<?php

namespace Src\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\AutodialerLogsRepository;

/**
 * Журнал автообзвона.
 *
 * @ORM\Entity(repositoryClass=AutodialerLogsRepository::class)
 * @ORM\Table(name="autodialer_logs")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerLogs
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
     * Организация
     *
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     */
    private ?Organization $organization;

    /**
     * Проект
     *
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $project;

    /**
     * Владелец (пользователь системы)
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", inversedBy="contacts")
     */
    private ?User $owner;

    /**
     * Параметр автообзвона
     *
     * @var \Src\Entity\AutodialerParams|null
     * @ORM\ManyToOne(targetEntity="AutodialerParams")
     */
    private ?AutodialerParams $params;

    /**
     * Некий текст
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $text;

    /**
     * Дата и время создания записи
     *
     * @var \DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * @param \Src\Entity\AutodialerParams $params Параметр автообзвона
     * @param \Src\Entity\User             $owner
     * @param string                       $text Текст
     */
    public function __construct(AutodialerParams $params, User $owner, string $text)
    {
        $this->params = $params;
        $this->organization = $owner->getOrganization();
        $this->project = $owner->getProject();
        $this->owner = $owner;
        $this->text = $text;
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
     * @return \Src\Entity\Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @return \Src\Entity\Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @return \Src\Entity\User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @return \Src\Entity\AutodialerParams|null
     */
    public function getParams(): ?AutodialerParams
    {
        return $this->params;
    }

    /**
     * @return string|null
     */
    public function getText(): ?string
    {
        return $this->text;
    }

    /**
     * @return \DateTime
     */
    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }
}