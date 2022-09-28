<?php

namespace App\Component\CommandBus\Command\Status;

use App\Component\CommandBus;
use App\Entity;
use App\Repository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Выполняет поиск статусов.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatusFind extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'q' => [
                        new Assert\Optional([
                            new Assert\Type('string'),
                        ]),
                    ],
                    'project_id' => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero(),
                        ]),
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var Repository\StatusRepository $statusRepository */
        $statusRepository = $this->getRepository(Entity\Status::class);

        $statuses = $statusRepository->fetch(
            name: $input->getParameter('q'),
            project_id: $input->getParameter('project_id')
        );

        $output->write(array_map(fn ($item) => $this->normalize($item), $statuses));
    }

    private function normalize(array $item): array
    {
        return [
            'id' => intval($item['id']),
            'name' => $item['name'],
            'color' => $item['color'],
            'project' => [
                'id' => $item['project_id'],
                'name' => $item['project_name'],
            ],
            'group' => [
                'id' => intval($item['group_id']),
                'name' => $item['group_name'],
            ],
        ];
    }
}
