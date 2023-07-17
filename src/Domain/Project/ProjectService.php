<?php

namespace App\Domain\Project;

use Doctrine\ORM\EntityManagerInterface;

class ProjectService
{
    public function __construct(
        private EntityManagerInterface $manager
    ) {
    }
}
