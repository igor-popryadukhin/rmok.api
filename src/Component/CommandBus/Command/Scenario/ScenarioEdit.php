<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity\Scenario;
use App\Exception\Http as Http;
use App\Exception\Http\ForbiddenException;
use DateTime;
use HTMLPurifier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Редактирует сценарий.
 *
 */
class ScenarioEdit extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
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
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $scenario = $this->getEntityManager()->getRepository(Scenario::class)
            ->find($input->getParameter("id"));

        if (!$scenario instanceof Scenario) {
            throw new Http\NotFoundException("Scenario not found");
        }

        $scenario->setName($input->getParameter("name"));

        if ($input->hasParameter("scenario")) {
            $scenario->setContent($this->purifier->purify($input->getParameter("scenario")));
        }

        if ($input->hasParameter("description")) {
            $scenario->setContent($input->getParameter("description"));
        }

        $scenario->setUpdatedAt(new DateTime());

        $this->getEntityManager()->flush();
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
                    "id" => [
                        new Assert\Required(),
                        new Assert\Positive()
                    ],

                    "name" => [
                        new Assert\Optional([
                            new Assert\Length(["min" => 1, "max" => 100])
                        ])
                    ],

                    "description" => [
                        new Assert\Type(["type" => "string"])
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
