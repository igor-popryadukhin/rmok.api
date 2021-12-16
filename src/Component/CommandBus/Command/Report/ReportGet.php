<?php

namespace App\Component\CommandBus\Command\Report;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\ReportType;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Список все отчётов
 *
 * ReportGet
 */
class ReportGet
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     */
    public function beforeHandle(InputInterface $input)
    {
        $criteria = [
            "owner" => $input->getParameter("owner_id")
        ];

        if ($input->hasParameter("type")) {
            $criteria["type"] = $input->getParameter("type");
        }

        $input->setParameter("criteria", $criteria);
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var \App\Repository\ReportRepository $repository */
        $repository =  $this->getRepository(Entity\Report::class);

        $reports = $repository
            ->findBy($input->getParameter("criteria"), [
                "is_new" => "DESC"
            ],
                $input->getParameter("count", 50),
                $input->getParameter("offset", 0)
            );

        $numberOfNewReports = $repository->count(array_merge($input->getParameter("criteria"), [
            "is_new" => true
        ]));

        $output->write([
            "meta" => [
                "number_new_reports" => $numberOfNewReports
            ],
            "data" => $this->normalizer->normalize($reports)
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
                    "owner_id" => [
                        new Assert\Positive()
                    ],

                    "type" => [
                        new Assert\Required(),
                        new Assert\Choice([
                            "choices" => array_merge(ReportType::toArray(), ["all"]),
                            "multiple" => false
                        ])
                    ],

                    "offset" => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero()
                        ])
                    ],

                    "count" => [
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
}