<?php

namespace App\Domain\Autodialer\Find;

use App\Entity\Autodialer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\HttpFoundation\Request;

final class FindItems
{
    public function __construct(
        private EntityManagerInterface $manager
    ) {
    }

    final public function find(Request $request): Paginator
    {
        return $this->manager->getRepository(Autodialer::class)
            ->fetch(
                q: $request->get('q', ''),
                offset: $request->get('offset', 0),
                count: $request->get('count', 30),
            );
    }
}
