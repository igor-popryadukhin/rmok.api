<?php

namespace Src\Component\CommandBus\Command\Task;

use Doctrine\Common\Collections\Criteria;
use Src\Entity\Contact;
use Src\Entity\Task;

/**
 *
 */
trait ComputePendingCountTrait
{
    public function compute(Task $task)
    {
       if ($task->getContact() instanceof Contact) {
           $criteria = Criteria::create()
               ->andWhere(Criteria::expr()->eq("state", "pending"));

           $task->getContact()
               ->setTasksPendingCount($task->getContact()->getTasks()->matching($criteria)->count());
       }
    }
}