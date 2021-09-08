<?php

namespace Src\DTO;

class StatisticPieDTO
{
    private ?int $status_id;
    private ?string $status_result;
    private ?string $color;
    private ?string $project_name;
    private ?int $total;

    public function __construct(
        ?int $status_id,
        ?string $status_result,
        ?string $status_color,
        ?string $project_name,
        ?int $total
    )
    {
        $this->status_id = $status_id;
        $this->status_result = $status_result;
        $this->color = $status_color;
        $this->project_name = $project_name;
        $this->total = $total;
    }

    /**
     * @return int|null
     */
    public function getStatusId(): ?int
    {
        return $this->status_id;
    }

    /**
     * @return string|null
     */
    public function getStatusResult(): ?string
    {
        return $this->status_result;
    }

    /**
     * @return string|null
     */
    public function getColor(): ?string
    {
        return $this->color;
    }

    /**
     * @return string|null
     */
    public function getProjectName(): ?string
    {
        return $this->project_name;
    }

    /**
     * @return int|null
     */
    public function getTotal(): ?int
    {
        return $this->total;
    }
}