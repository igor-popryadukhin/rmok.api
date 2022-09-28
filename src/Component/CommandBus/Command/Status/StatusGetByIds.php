<?php

namespace App\Component\CommandBus\Command\Status;

use App\Component\CommandBus;
use App\Entity;
use App\Repository;

/**
 * StatusGetByIds.
 */
class StatusGetByIds extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var Repository\StatusRepository $statusRepository */
        $statusRepository = $this->getRepository(Entity\Status::class);

        $statuses = $statusRepository->findBy([
            'id' => $input->getParameter('ids'),
        ]);

        $statusesNormalized = $this->normalizer->normalize($statuses);

        return $this->json($statusesNormalized);
    }
}
