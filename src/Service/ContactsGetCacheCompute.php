<?php

namespace App\Service;

use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\InputInterface;
use Symfony\Contracts\Cache\ItemInterface;

class ContactsGetCacheCompute
{
    private CommandBus $commandBus;
    private InputInterface $input;

    public function __construct(CommandBus $commandBus)
    {
        $this->commandBus = $commandBus;
    }

    /**
     * @return void
     */
    public function setInput(InputInterface $input)
    {
        $this->input = $input;
    }

    /**
     * @return mixed
     */
    public function compute(ItemInterface $item)
    {
        $item->expiresAfter(120);

        return $this->commandBus->get('ContactGet')->setup($this->input)->handle()->getData();
    }
}
