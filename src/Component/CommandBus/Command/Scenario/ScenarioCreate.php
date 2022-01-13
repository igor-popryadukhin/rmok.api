<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity\Scenario;
use HTMLPurifier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаёт сценарий.
 *
 */
class ScenarioCreate extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    private HTMLPurifier $purifier;

    /**
     * @param \HTMLPurifier $purifier
     */
    public function __construct(HTMLPurifier $purifier)
    {
        $this->purifier = $purifier;
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $scenario = new Scenario(
            $this->getUser()->getOrganization()
        );

        $scenario->setName($input->getParameter("name"));

        if ($input->hasParameter("scenario")) {
            $scenario->setContent($this->purifier->purify($input->getParameter("scenario")));
        }

        $this->getEntityManager()->persist($scenario);
        $this->getEntityManager()->flush();

        $output->write([
            "id" => $scenario->getId()
        ]);
    }

    /**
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
                    "name" => [
                        new Assert\NotBlank(),
                        new Assert\Length(["min" => 1, "max" => 100])
                    ],

                    "scenario" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"])
                        ])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}
