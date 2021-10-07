<?php

namespace Src\Service;

use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\InputInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 *
 */
class ContactsGetCacheCompute
{
    private CommandBus $commandBus;
    private InputInterface $input;

    /**
     * @param \Src\Component\CommandBus\CommandBus $commandBus
     */
    public function __construct(CommandBus $commandBus)
    {
        $this->commandBus = $commandBus;
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     */
    public function setInput(InputInterface $input)
    {
        $this->input = $input;
    }


    /**
     * @param \Symfony\Contracts\Cache\ItemInterface $item
     *
     * @return mixed
     */
    public function compute(ItemInterface $item)
    {
        $item->expiresAfter(120);
        return $this->commandBus->get("ContactGet")->setup($this->input)->handle()->getData();
    }
}