<?php

namespace Src\Component\CommandBus\Command\Status;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;
use Symfony\Component\Validator\Constraints as Assert;


/**
 * Выполняет поиск статусов.
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatusFind extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "q" => [
                        new Assert\Optional([
                            new Assert\Type("string")
                        ])
                    ],
                    "project_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }


    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var Repository\StatusRepository $statusRepository */
        $statusRepository = $this->getRepository(Entity\Status::class);

        $args = [];
        if ($input->hasParameter("project_id")) {
            $args["project_id"] = $input->getParameter("project_id");
        }

        if ($input->hasParameter("q")) {
            $args["name"] = $input->getParameter("q");
        }

        $statuses = $statusRepository->search(...$args);

        $output->write(array_map([$this, "normalize"], $statuses));
    }

    /**
     * @param \Src\Entity\Status $status
     *
     * @return array
     */
    public function normalize (Entity\Status $status): array
    {
        return [
            "id" => $status->getId(),
            "name" => $status->getName(),
            "color" => $status->getGroup()->getColor(),
            "project" => [
                "id" => $status->getProject()->getId(),
                "name" => $status->getProject()->getName()
            ],
            "group" => [
                "id" => $status->getGroup()->getId(),
                "name" => $status->getGroup()->getName(),
                "color" => $status->getGroup()->getColor()
            ]
        ];
    }
}