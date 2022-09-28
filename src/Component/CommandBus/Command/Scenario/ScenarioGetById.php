<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus;
use App\Entity;
use App\Entity\Scenario;
use App\Exception\Http;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Извлекает расширенную информацию об одном сценарий.
 */
class ScenarioGetById extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $scenario = $this->getRepository(Entity\Scenario::class)
            ->find($input->getParameter('id'));

        if (!$scenario instanceof Scenario) {
            throw new Http\NotFoundException('Scenario not found');
        }

        $output->write([
            'id' => $scenario->getId(),
            'name' => $scenario->getName(),
            'description' => $scenario->getDescription(),
            'created_at' => $scenario->getCreatedAt()->format(\DateTime::ATOM),
            'scenario' => $scenario->getContent(),
        ]);
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                    ],
                ])
            );
    }
}
