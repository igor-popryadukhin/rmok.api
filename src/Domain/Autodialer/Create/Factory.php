<?php

namespace App\Domain\Autodialer\Create;

use App\Entity;
use Symfony\Component\HttpFoundation\Request;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class Factory
{
    public function create(
        Request $request,
        Entity\Project $project
    ): Entity\Autodialer {
        return new Entity\Autodialer(
            name: $request->get('name'),
            project: $project
        );
    }
}
