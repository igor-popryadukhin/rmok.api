<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus\CommandBusBeforeHandle;
use Doctrine\Common\Collections\ArrayCollection;
use App\Classes\Helper;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\Input\Input;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Repository as Repository;

/**
 *
 */
class TaskCalculateCount extends AbstractCommand implements CommandBusHandleInterface
{


    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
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