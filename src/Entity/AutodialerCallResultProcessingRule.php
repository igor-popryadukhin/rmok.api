<?php

namespace App\Entity;

use App\Repository\AutodialerRepeatCallSettingsRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Правило обработки результатов вызова.
 */
#[ORM\Table(name: 'autodialers_calls_results_processiongs_rules')]
#[ORM\UniqueConstraint(columns: ['autodialer_id', 'system_status_code'])]
#[ORM\Entity(repositoryClass: AutodialerRepeatCallSettingsRepository::class)]
class AutodialerCallResultProcessingRule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Проект
     */
    #[ORM\ManyToOne(targetEntity: 'Autodialer', inversedBy: 'repeat_calls_settings')]
    private ?Autodialer $autodialer;

    /**
     * Системный статус.
     */
    #[ORM\ManyToOne(targetEntity: 'AutodialerSystemStatus')]
    #[ORM\JoinColumn(name: 'system_status_code', referencedColumnName: 'code')]
    private ?AutodialerSystemStatus $system_status_code;

    /**
     * Число попыток.
     */
    #[ORM\Column(type: 'integer')]
    private ?int $attempts = 4;

    /**
     * Интервал между попытками.
     */
    #[ORM\Column(name: '`interval`', type: 'integer')]
    private ?int $interval = 10;

    /**
     * Код действия.
     */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $action = null;

    public function __construct(Autodialer $autodialer, AutodialerSystemStatus $system_status)
    {
        $this->autodialer = $autodialer;
        $this->system_status_code = $system_status;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAutodialer(): Autodialer
    {
        return $this->autodialer;
    }

    public function getAttempts(): ?int
    {
        return $this->attempts;
    }

    public function setAttempts(?int $attempts): self
    {
        $this->attempts = $attempts;

        return $this;
    }

    public function getInterval(): ?int
    {
        return $this->interval;
    }

    public function setInterval(?int $interval): self
    {
        $this->interval = $interval;

        return $this;
    }

    /**
     * @return int|null
     */
    public function getAction(): ?string
    {
        return $this->action;
    }

    /**
     * @param int|null $action
     */
    public function setAction(?string $action): self
    {
        $this->action = $action;

        return $this;
    }

    /**
     * @return AutodialerSystemStatus|null
     */
    public function getSystemStatusCode()
    {
        return $this->system_status_code;
    }

    public function setSystemStatusCode(?AutodialerSystemStatus $system_status_code): void
    {
        $this->system_status_code = $system_status_code;
    }
}
