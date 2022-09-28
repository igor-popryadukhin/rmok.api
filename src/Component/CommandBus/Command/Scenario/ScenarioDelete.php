<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus;
use App\Entity\Scenario;
use App\Exception\Http\ForbiddenException;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Удаляет сценарий.
 */
class ScenarioDelete extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $scenario = $this->getEntityManager()->getRepository(Scenario::class)
            ->find($input->getParameter('id'));

        if (!$scenario instanceof Scenario) {
            throw new NotFoundException('Scenario not found');
        }

        if ($scenario->getOrganization() !== $this->getUser()->getOrganization()) {
            throw new ForbiddenException('Вы не имеете доступ к сценарию', 'not_current_scenario');
        }

        $scenario->delete();

        $this->getEntityManager()->flush();
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'id' => [
                        new Assert\NotBlank(),
                        new Assert\Positive(),
                    ],
                ])
            );
    }
}
