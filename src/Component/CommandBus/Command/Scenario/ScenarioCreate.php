<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus;
use App\Entity\Scenario;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Создаёт сценарий.
 */
class ScenarioCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $scenario = new Scenario(
            $this->getUser()->getOrganization()
        );

        $scenario->setName($input->getParameter('name'));

        if ($input->hasParameter('scenario')) {
            $scenario->setContent($input->getParameter('scenario'));
        }

        $this->getEntityManager()->persist($scenario);
        $this->getEntityManager()->flush();

        $output->write([
            'id' => $scenario->getId(),
        ]);
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'name' => [
                        new Assert\NotBlank(),
                        new Assert\Length(['min' => 1, 'max' => 100]),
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
