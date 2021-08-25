<?php

namespace Src\Component\CommandBus;


use Src\Component\CommandBus\Input\Input;
use Src\Component\CommandBus\Output\Output;

/**
 * CommandBusHandler
 */
class CommandBusHandler
{
    private CommandBusHandleInterface $busHandle;
    private Input $input;
    private Output $output;

    /**
     * @param CommandBusHandleInterface $busHandle
     */
    public function __construct(CommandBusHandleInterface $busHandle)
    {
        $this->busHandle = $busHandle;
        $this->output = new Output();
    }

    /**
     * @param \Src\Component\CommandBus\Input\Input|null $input
     *
     * @return \Src\Component\CommandBus\CommandBusHandler
     */
    public function setup (?Input $input = null): CommandBusHandler
    {
        $this->input = $input;

        return $this;
    }

    /**
     * @return \Src\Component\CommandBus\CommandBusHandler
     */
    public function validate (): CommandBusHandler
    {
        if ($this->busHandle instanceof CommandBusValidator) {
            $this->busHandle->validate($this->input ?? $this->input = new Input());
        }

        return $this;
    }

    /**
     * @return \Src\Component\CommandBus\CommandBusReader
     */
    public function handle(): CommandBusReader
    {
        // Before handle
        if (method_exists($this->busHandle, "beforeHandle")) {
            $this->busHandle->beforeHandle($this->input ?? $this->input = new Input());
        }

        try {
            $this->busHandle->handle($this->input ?? $this->input = new Input(), $this->output);
            return new CommandBusReader($this->output->getData());
        } finally {
            if (method_exists($this->busHandle, "finallyHandle")) {
                $this->busHandle->finallyHandle();
            }
        }
    }
}