<?php

namespace App\Entity;

use App\Repository\AutodialerLogsRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Журнал автообзвона.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'autodialers_journal')]
#[ORM\Entity(repositoryClass: AutodialerLogsRepository::class)]
class AutodialerJournal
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
     * Владелец (пользователь системы).
     */
    #[ORM\ManyToOne(targetEntity: 'User', inversedBy: 'contacts')]
    private ?User $owner;

    /**
     * Некий текст
     */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $text;

    /**
     * Дата и время создания записи.
     */
    #[ORM\Column(type: 'datetime')]
    private DateTime $created_at;

    /**
     * @param Autodialer $params Параметр автообзвона
     * @param string     $text   Текст
     */
    public function __construct(Autodialer $params, User $owner, string $text)
    {
        $this->autodialer = $params;
        $this->owner = $owner;
        $this->text = $text;
        $this->created_at = new DateTime();
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }
}
