<?php

namespace App\Entity;

use App\Repository\ReportRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'reports')]
#[ORM\Entity(repositoryClass: ReportRepository::class)]
class Report
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Владелец отчёта.
     */
    #[ORM\ManyToOne(targetEntity: 'User', inversedBy: 'contacts')]
    private ?User $owner;

    /**
     * Документ (файл).
     */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $file_name;

    /**
     * Тип отчёта.
     */
    #[ORM\Column(type: 'report_type', options: ['default' => 0])]
    private ?string $type;

    #[ORM\Column(type: 'boolean', options: ['default' => 1])]
    private ?bool $is_new = true;

    #[ORM\Column(type: 'datetime')]
    private DateTime $created_at;

    public function __construct(
        User $owner,
        string $file_name,
        string $type
    ) {
        $this->owner = $owner;
        $this->file_name = $file_name;
        $this->type = $type;
        $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
    }

    public function getFileName(): ?string
    {
        return $this->file_name;
    }

    public function setFileName(?string $file_name): void
    {
        $this->file_name = $file_name;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    /**
     * @return bool
     */
    public function isIsNew(): ?bool
    {
        return $this->is_new;
    }

    public function setIsNew(bool $is_new): void
    {
        $this->is_new = $is_new;
    }
}
