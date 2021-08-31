<?php

namespace Src\Component\CommandBus\Command\Status;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;


/**
 * StatusFind
 */
class StatusFind extends AbstractCommand implements CommandBusHandleInterface
{



    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var Repository\StatusRepository $statusRepository */
        $statusRepository = $this->getRepository(Entity\Status::class);

        $criteria = [];

        if ($input->hasParameter("project_id")) {
            $criteria["project"] = $input->getParameter("project_id");
        }

        $statuses = $statusRepository->findBy($criteria);

        $output->write($statuses);
    }

}