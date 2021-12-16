<?php

namespace App\Entity;

use App\Repository\AutodialerRepeatCallSettingsRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Парамеры повторных вызовов.
 *
 *
 * @ORM\Entity(repositoryClass=AutodialerRepeatCallSettingsRepository::class)
 * @ORM\Table(name="autodialers_repeat_calls_settings",
 *      uniqueConstraints={@ORM\UniqueConstraint(columns={"autodialer_id", "system_status_code"})}
 * )
 */
class AutodialerRepeatCallSettings
{

    /**
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * Проект
     *
     * @var \App\Entity\Autodialer|null
     * @ORM\ManyToOne(targetEntity="Autodialer", inversedBy="repeat_calls_settings")
     */
    private ?Autodialer $autodialer;

    /**
     * Системный статус.
     *
     * @var \App\Entity\AutodialerSystemStatus|null
     * @ORM\ManyToOne(targetEntity="AutodialerSystemStatus")
     * @ORM\JoinColumn(name="system_status_code", referencedColumnName="code")
     */
    private ?AutodialerSystemStatus $system_status_code;


    /**
     * Число попыток.
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $attempts = 4;

    /**
     * Интервал между попытками.
     *
     * @var int|null
     * @ORM\Column(name="`interval`", type="integer")
     */
    private ?int $interval = 10;

    /**
     * Код действия.
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $action = null;

    /**
     * @param \App\Entity\Autodialer             $autodialer
     * @param \App\Entity\AutodialerSystemStatus $system_status
     */
    public function __construct(Autodialer $autodialer, AutodialerSystemStatus $system_status)
    {
        $this->autodialer = $autodialer;
        $this->system_status_code = $system_status;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\Autodialer
     */
    public function getAutodialer(): Autodialer
    {
        return $this->autodialer;
    }

    /**
     * @return int|null
     */
    public function getAttempts(): ?int
    {
        return $this->attempts;
    }

    /**
     * @param int|null $attempts
     *
     * @return AutodialerRepeatCallSettings
     */
    public function setAttempts(?int $attempts): AutodialerRepeatCallSettings
    {
        $this->attempts = $attempts;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getInterval(): ?int
    {
        return $this->interval;
    }

    /**
     * @param int|null $interval
     *
     * @return AutodialerRepeatCallSettings
     */
    public function setInterval(?int $interval): AutodialerRepeatCallSettings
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
     *
     * @return AutodialerRepeatCallSettings
     */
    public function setAction(?string $action): AutodialerRepeatCallSettings
    {
        $this->action = $action;
        return $this;
    }

    /**
     * @return \App\Entity\AutodialerSystemStatus|null
     */
    public function getSystemStatusCode(): ?AutodialerSystemStatus
    {
        return $this->system_status_code;
    }

    /**
     * @param \App\Entity\AutodialerSystemStatus|null $system_status_code
     */
    public function setSystemStatusCode(?AutodialerSystemStatus $system_status_code): void
    {
        $this->system_status_code = $system_status_code;
    }
}
