<?php

namespace App\Component\CommandBus\Command\Report;

use App\Component\CommandBus;
use App\DBAL\ReportType;
use App\Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Список все отчётов.
 *
 * ReportGet
 */
class ReportGet extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator, CommandBus\CommandBusBeforeHandle
{
    public function beforeHandle(CommandBus\Input\InputInterface $input): void
    {
        $criteria = [
            'owner' => $input->getParameter('owner_id'),
        ];

        if ($input->hasParameter('type')) {
            $criteria['type'] = $input->getParameter('type');
        }

        $input->setParameter('criteria', $criteria);
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var \App\Repository\ReportRepository $repository */
        $repository = $this->getRepository(Entity\Report::class);

        $reports = $repository
            ->findBy(
                $input->getParameter('criteria'),
                [
                    'is_new' => 'DESC',
                ],
                $input->getParameter('count', 50),
                $input->getParameter('offset', 0)
            );

        $numberOfNewReports = $repository->count(array_merge($input->getParameter('criteria'), [
            'is_new' => true,
        ]));

        $output->write([
            'meta' => [
                'number_new_reports' => $numberOfNewReports,
            ],
            'data' => $this->normalizer->normalize($reports),
        ]);
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'owner_id' => [
                        new Assert\Positive(),
                    ],

                    'type' => [
                        new Assert\Required(),
                        new Assert\Choice([
                            'choices' => array_merge(ReportType::toArray(), ['all']),
                            'multiple' => false,
                        ]),
                    ],

                    'offset' => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero(),
                        ]),
                    ],

                    'count' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],
                ])
            );
    }
}
