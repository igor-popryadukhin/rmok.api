<?php

namespace Src\Component\CommandBus\Command\Autodialer;

use Exception;
use Src\Component\{CommandBus as CommandBus, CommandBus\AbstractCommand, CommandBus\Input\InputInterface};
use Src\Entity as Entity;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractExec extends AbstractCommand implements CommandBus\CommandBusBeforeHandle
{
    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        $entity = $this->getRepository(Entity\AutodialerParams::class)
            ->find($input->getParameter("id"));

        if (!$entity instanceof Entity\AutodialerParams) {
            throw new Exception("Параметр не найден!");
        }
    }
}