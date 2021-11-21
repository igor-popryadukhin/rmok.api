<?php

namespace Src\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\AutodialerStatsOnlineRepository;

/**
 *
 * @ORM\Entity(repositoryClass=AutodialerStatsOnlineRepository::class)
 * @ORM\Table(name="autodialer_stats_online")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerStatsOnline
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
     * Параметр автообзвона
     *
     * @var \Src\Entity\AutodialerParams|null
     * @ORM\ManyToOne(targetEntity="AutodialerParams")
     */
    private ?AutodialerParams $autodialer;

    /**
     *
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $count = 0;

    /**
     * Дата и время создания записи
     *
     * @var \DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * @param \Src\Entity\AutodialerParams $autodialer
     * @param int                          $count
     */
    public function __construct(AutodialerParams $autodialer, int $count)
    {
        $this->autodialer = $autodialer;
        $this->created_at = new DateTime();
        $this->count = $count;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \Src\Entity\AutodialerParams|null
     */
    public function getAutodialer(): ?AutodialerParams
    {
        return $this->autodialer;
    }

    /**
     * @return \DateTime
     */
    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    /**
     * @return int|null
     */
    public function getCount(): ?int
    {
        return $this->count;
    }
}