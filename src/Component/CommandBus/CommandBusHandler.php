<?php

namespace Src\Component\CommandBus;


use Exception;
use Src\Component\CommandBus\Input\Input;
use Src\Exception\Http\BadRequestException;

/**
 * CommandBusHandler
 */
class CommandBusHandler
{
    private CommandBusHandleInterface $busHandle;

    /**
     * @param CommandBusHandleInterface $busHandle
     */
    public function __construct(CommandBusHandleInterface $busHandle)
    {
        $this->busHandle = $busHandle;
    }

    /**
     * @param Input|null $input
     *
     * @return mixed
     * @throws BadRequestException
     * @throws Exception
     */
    public function handle(?Input $input = null)
    {
        // Validate
        if (method_exists($this->busHandle, "validate")) {
            $violations = $this->busHandle->validate($input ?? new Input());

            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = [
                        "property_name" => $violation->getPropertyPath(),
                        "value" => $violation->getInvalidValue(),
                        "message" => $violation->getMessage(),
                        "code" => $violation->getCode()
                    ];
                }

                throw new BadRequestException("Bad Request", "bad_request", $errors);
            }
        }

        // Before handle
        if (method_exists($this->busHandle, "beforeHandle")) {
            $this->busHandle->beforeHandle($input ?? new Input());
        }

        try {
            return $this->busHandle->handle($input ?? new Input());
        } finally {
            if (method_exists($this->busHandle, "finallyHandle")) {
                $this->busHandle->finallyHandle();
            }
        }
    }
}