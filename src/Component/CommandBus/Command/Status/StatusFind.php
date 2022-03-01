<?php

namespace App\Component\CommandBus\Command\Status;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Repository as Repository;
use Symfony\Component\Validator\Constraints as Assert;


/**
 * Выполняет поиск статусов.
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatusFind extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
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
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var Repository\StatusRepository $statusRepository */
        $statusRepository = $this->getRepository(Entity\Status::class);

        $statuses = $statusRepository->fetch(
            name: $input->getParameter("q"),
            project_id: $input->getParameter("project_id", 0)
        );

        $output->write(array_map(fn($item) => $this->normalize($item), $statuses));
    }

    /**
     * @param array $item
     *
     * @return array
     */
    private function normalize (array $item): array
    {
        return [
            "id" => $item["id"],
            "name" => $item["name"],
            "color" => $item["color"],
            "project" => [
                "id" => intval($item["project_id"]),
                "name" => $item["project_name"]
            ],
            "group" => [
                "id" => $item["group_id"],
                "name" => $item["group_name"]
            ]
        ];
    }
}