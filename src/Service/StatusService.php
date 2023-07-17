<?php

namespace App\Service;

use App\Repository\StatusRepository;

class StatusService
{
    public function __construct(private readonly StatusRepository $statusRepository)
    {
    }

    public function find()
    {
        $this->statusRepository->fetch();
    }
}
