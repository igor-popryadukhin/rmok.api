<?php

namespace App\Entity;

use App\Repository\AutodialerStatsOnlineRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'autodialers_stats_online')]
#[ORM\Entity(repositoryClass: AutodialerStatsOnlineRepository::class)]
class AutodialerStatsOnline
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

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $count = 0;

    /**
     * Дата и время создания записи.
     */
    #[ORM\Column(type: 'datetime')]
    private DateTime $created_at;

    public function __construct(Autodialer $autodialer, int $count)
    {
        $this->autodialer = $autodialer;
        $this->created_at = new DateTime();
        $this->count = $count;
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    public function getCount(): ?int
    {
        return $this->count;
    }
}
