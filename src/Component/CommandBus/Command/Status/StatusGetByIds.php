<?php

namespace App\Component\CommandBus\Command\Status;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Repository as Repository;


/**
 * StatusGetByIds
 */
class StatusGetByIds extends AbstractCommand implements CommandBusHandleInterface
{

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return mixed
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var Repository\StatusRepository $statusRepository */
        $statusRepository = $this->getRepository(Entity\Status::class);

        $statuses = $statusRepository->findBy([
            "id" => $input->getParameter("ids")
        ]);

        $statusesNormalized = $this->normalizer->normalize($statuses);

        return $this->json($statusesNormalized);
    }

}