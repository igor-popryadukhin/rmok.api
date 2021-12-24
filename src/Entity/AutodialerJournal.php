<?php

namespace App\Entity;

use App\Repository\AutodialerLogsRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * Журнал автообзвона.
 *
 * @ORM\Entity(repositoryClass=AutodialerLogsRepository::class)
 * @ORM\Table(name="autodialers_journal")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerJournal
{
    /**
     *
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id = null;

    /**
     * Параметр автообзвона
     *
     * @var \App\Entity\Autodialer|null
     * @ORM\ManyToOne(targetEntity="Autodialer")
     */
    private ?Autodialer $autodialer;

    /**
     * Владелец (пользователь системы)
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", inversedBy="contacts")
     */
    private ?User $owner;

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
     * @param \App\Entity\Autodialer $params Параметр автообзвона
     * @param \App\Entity\User       $owner
     * @param string                 $text   Текст
     */
    public function __construct(Autodialer $params, User $owner, string $text)
    {
        $this->autodialer = $params;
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
     * @return \App\Entity\User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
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