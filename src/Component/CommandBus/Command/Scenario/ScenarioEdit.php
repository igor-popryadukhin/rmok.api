<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus;
use App\Entity\Scenario;
use App\Exception\Http;
use DateTime;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Редактирует сценарий.
 */
class ScenarioEdit extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $scenario = $this->getEntityManager()->getRepository(Scenario::class)
            ->find($input->getParameter('id'));

        if (!$scenario instanceof Scenario) {
            throw new Http\NotFoundException('Scenario not found');
        }

        $scenario->setName($input->getParameter('name'));

        if ($input->hasParameter('scenario')) {
            $scenario->setContent($input->getParameter('scenario'));
        }

        if ($input->hasParameter('description')) {
            $scenario->setContent($input->getParameter('description'));
        }

        $scenario->setUpdatedAt(new DateTime());

        $this->getEntityManager()->flush();
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'id' => [
                        new Assert\Required(),
                        new Assert\Positive(),
                    ],

                    'name' => [
                        new Assert\Optional([
                            new Assert\Length(['min' => 1, 'max' => 100]),
                        ]),
                    ],

                    'description' => [
                        new Assert\Type(['type' => 'string']),
                    ],

                    'scenario' => [
                        new Assert\Optional([
                            new Assert\Type(['type' => 'string']),
                        ]),
                    ],
                ])
            );
    }
}
