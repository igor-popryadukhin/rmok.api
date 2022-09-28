<?php

namespace App\Component\CommandBus;

use App\Component\CommandBus\Input\Input;
use App\Component\CommandBus\Output\Output;
use App\Exception\Http\BadRequestException;

/**
 * CommandBusHandler.
 */
class CommandBusHandler
{
    private Input $input;
    private Output $output;

    public function __construct(private readonly CommandBusHandleInterface $busHandle)
    {
        $this->output = new Output();
    }

    /**
     * @return $this
     */
    public function setup(Input $input): CommandBusHandler
    {
        $this->input = $input;

        return $this;
    }

    /**
     * @throws BadRequestException
     */
    public function validate(): CommandBusHandler
    {
        if ($this->busHandle instanceof CommandBusValidator) {
            $violations = $this->busHandle->validate($this->input ?? $this->input = new Input());

            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = [
                        'property_name' => $violation->getPropertyPath(),
                        'value' => $violation->getInvalidValue(),
                        'message' => $violation->getMessage(),
                        'code' => $violation->getCode(),
                    ];
                }

                throw new BadRequestException('Bad Request', 'bad_request', $errors);
            }
        }

        return $this;
    }

    /**
     * @throws \Exception
     */
    public function handle(): CommandBusReader
    {
        // Before handle
        if (method_exists($this->busHandle, 'beforeHandle')) {
            $this->busHandle->beforeHandle($this->input ?? $this->input = new Input());
        }

        try {
            $this->busHandle->handle($this->input ?? $this->input = new Input(), $this->output);

            return new CommandBusReader($this->output->getData());
        } finally {
            if (method_exists($this->busHandle, 'finallyHandle')) {
                $this->busHandle->finallyHandle();
            }
        }
    }
}
