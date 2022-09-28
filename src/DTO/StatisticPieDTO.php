<?php

namespace App\DTO;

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
    ) {
        $this->status_id = $status_id;
        $this->status_result = $status_result;
        $this->color = $status_color;
        $this->project_name = $project_name;
        $this->total = $total;
    }

    public function getStatusId(): ?int
    {
        return $this->status_id;
    }

    public function getStatusResult(): ?string
    {
        return $this->status_result;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function getProjectName(): ?string
    {
        return $this->project_name;
    }

    public function getTotal(): ?int
    {
        return $this->total;
    }
}
