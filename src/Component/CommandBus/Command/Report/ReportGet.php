<?php

namespace Src\Component\CommandBus\Command\Report;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\DBAL\ReportType;
use Src\Entity as Entity;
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
     * @param \Src\Component\CommandBus\Input\InputInterface $input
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
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var \Src\Repository\ReportRepository $repository */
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
     * @throws \Src\Exception\Http\BadRequestException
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