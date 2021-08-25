<?php

namespace Src\Component\CommandBus\Command\Status;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;


/**
 * StatusGetByIds
 */
class StatusGetByIds extends AbstractCommand implements CommandBusHandleInterface
{

    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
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