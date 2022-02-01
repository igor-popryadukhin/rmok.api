<?php

namespace App\Entity;

use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Repository\AutodialerCallRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

/**
 * Сводка
 *
 * @ORM\Entity
 * @ORM\Table(name="autodialers_summary", uniqueConstraints={
 *        @ORM\UniqueConstraint(columns={"autodialer_id", "key"})
 *    }))
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerSummary
{
    /**
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @var \App\Entity\Autodialer|null
     * @ORM\ManyToOne(targetEntity="Autodialer")
     */
    private ?Autodialer $autodialer;

    /**
     *
     * @ORM\Column(type="string")
     */
    private ?string $key;

    /**
     *
     * @ORM\Column(type="string")
     */
    private ?string $title = null;

    /**
     *
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $icon = null;

    /**
     *
     * @ORM\Column(type="string")
     */
    private ?string $value = null;


    /**
     * @param \App\Entity\Autodialer $autodialer
     * @param string                 $title
     */
    public function __construct(
        Autodialer $autodialer,
        string $title
    )
    {
        $this->autodialer = $autodialer;
        $this->title = $title;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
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
    public function getTitle(): ?string
    {
        return $this->title;
    }
}
