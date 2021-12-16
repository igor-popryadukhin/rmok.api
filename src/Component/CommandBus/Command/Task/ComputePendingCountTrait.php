<?php

namespace App\Component\CommandBus\Command\Task;

use App\Entity\Contact;
use App\Entity\Task;
use Doctrine\Common\Collections\Criteria;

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