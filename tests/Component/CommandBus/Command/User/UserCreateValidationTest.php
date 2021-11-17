<?php

namespace Src\Tests\Component\CommandBus\Command\User;

use PHPUnit\Framework\TestCase;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\Tests\AppBase;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class UserCreateValidationTest extends AppBase
{

    public function testHandle()
    {
        $container = self::getContainer();

//        $commandBus = new CommandBus($container);
        /** @var CommandBus $commandBus */
        $commandBus = $container->get("Src\Component\CommandBus\CommandBus");

        $userCreateValidation = $commandBus->get("UserCreateValidation");
        $data = $userCreateValidation
            ->setup(new Input([]))
            ->handle()
            ->getData();

        print_r($data);

        $this->assertEquals([], $data);
    }
}
