<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Exception\Http\ForbiddenException;
use App\Entity\Scenario;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Извлекает расширенную информацию об одном сценарий.
 *
 */
class ScenarioGetById extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws Http\NotFoundException
     * @throws ForbiddenException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $scenario = $this->getRepository(Entity\Scenario::class)
            ->find($input->getParameter("id"));

        if (!$scenario instanceof Scenario) {
            throw new Http\NotFoundException("Scenario not found");
        }

        if ($scenario->getOrganization() !== $this->getUser()->getOrganization()) {
            throw new ForbiddenException(
                "Вы не имеете доступ к сценарию",
                "not_current_scenario"
            );
        }

        $output->write([
            "id" => $scenario->getId(),
            "name" => $scenario->getName(),
            "created_at" => $scenario->getCreatedAt()->format(\DateTime::ATOM),
            "scenario" => $scenario->getScenario()
        ]);
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}
