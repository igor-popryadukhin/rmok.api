<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity\Scenario;
use App\Exception\Http\ForbiddenException;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Удаляет сценарий.
 *
 */
class ScenarioDelete extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $scenario =  $this->getEntityManager()->getRepository(Scenario::class)
            ->find($input->getParameter("id"));

        if (!$scenario instanceof Scenario) {
            throw new NotFoundException("Scenario not found");
        }

        if ($scenario->getOrganization() !== $this->getUser()->getOrganization()) {
            throw new ForbiddenException(
                "Вы не имеете доступ к сценарию",
                "not_current_scenario"
            );
        }

        $scenario->delete();

        $this->getEntityManager()->flush();
    }

    /**
     *
     * @param InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "id" => [
                        new Assert\NotBlank(),
                        new Assert\Positive()
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}
