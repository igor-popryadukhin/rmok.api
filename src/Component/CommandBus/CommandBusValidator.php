<?php

namespace Src\Component\CommandBus;

use Src\Component\CommandBus\Input\InputInterface;

/**
 * CommandBusValidator
 */
interface CommandBusValidator
{
    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     * @return mixed
     */
    public function validate(InputInterface $input);
}