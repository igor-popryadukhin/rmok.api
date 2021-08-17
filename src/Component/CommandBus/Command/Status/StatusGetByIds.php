<?php

namespace Src\Component\CommandBus\Command\Status;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;
use Symfony\Component\Serializer\Exception\ExceptionInterface;


/**
 * StatusGetByIds
 */
class StatusGetByIds extends AbstractCommand implements CommandBusHandleInterface
{

    /**
     * @param InputInterface $input
     *
     * @return mixed
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input)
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