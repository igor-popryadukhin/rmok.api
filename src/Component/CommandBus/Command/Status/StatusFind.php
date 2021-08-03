<?php

namespace Src\Component\CommandBus\Command\Status;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;
use Symfony\Component\Serializer\Exception\ExceptionInterface;


/**
 * StatusFind
 */
class StatusFind extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle
{

    /**
     * @param InputInterface $input
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($this->getUser()->getProject() instanceof Entity\Project) {
            $input->setParameter("project_id", $this->getUser()->getProject()->getId());
        }
    }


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

        $criteria = [];

        if ($input->hasParameter("project_id")) {
            $criteria["project"] = $input->getParameter("project_id");
        }

        $statuses = $statusRepository->findBy($criteria);

        $statusesNormalized = $this->normalizer->normalize($statuses);

        return $this->json($statusesNormalized);
    }

}