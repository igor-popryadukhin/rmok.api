<?php

namespace App\Service;

use App\Entity;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerService
{
    public function __construct(
        private EntityManagerInterface $manager
    ) {
    }

    public function create(
        string $name,
        Entity\Project $project,
    ): Entity\Autodialer {
        $autodialer = new Entity\Autodialer(
            name: $name,
            project: $project
        );

        $autodialer->setDescription();

        $this->manager->persist($autodialer);
        $this->manager->flush();

        return $autodialer;
    }
}
