<?php

namespace Src\Component\CommandBus\Command\Task;

use Doctrine\Common\Collections\ArrayCollection;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\Input;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;

/**
 *
 */
class TaskCalculateCount extends AbstractCommand implements CommandBusHandleInterface
{


    /**
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $responseArray = new ArrayCollection();
        foreach ($input->getParameters() as $parameter) {
            $param = new Input($parameter["params"]);

            if ($param->hasParameter("planned_for")) {
                $param->setParameter("planned_for", Helper::unixtimeToDatePeriod($param->getParameter("planned_for")));
            }

            $count = $taskRepository->calcCount([
                "owner_id" => $param->getParameter("owner_id"),
                "planned_for" => $param->getParameter("planned_for"),
                "status_id" => $param->getParameter("status_id", 0),
                "state" => "pending"
            ]);

            $responseArray->add([
               "id" =>  $parameter["id"],
               "count" =>  $count
            ]);


            unset($param);
        }

        $output->write($responseArray->toArray());
    }

}