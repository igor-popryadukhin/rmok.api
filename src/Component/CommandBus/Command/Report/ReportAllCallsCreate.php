<?php

namespace Src\Component\CommandBus\Command\Report;

use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Message\MakeReportAllCall;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * ReportAllCallsCreate
 */
class ReportAllCallsCreate
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    private MessageBusInterface $messageBus;

    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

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
                    "owner_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],

                    "project_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],

                    "user_group_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],

                    "format" => [
                        new Assert\Required(),
                        new Assert\Choice([
                            "choices" => ["xls", "xlsx", "ods", "csv", "html", "tcpdf", "dompdf", "mpdf"],
                            "multiple" => false
                        ])
                    ],

                    "period" => [
                        new Assert\Required()
                    ],

                    "contact_created_at" => [
                        new Assert\Optional()
                    ],

                    "status_ids" => [
                        new Assert\Optional([
                            new Assert\Type("array")
                        ])
                    ],

                    "tag_ids" => [
                        new Assert\Optional([
                            new Assert\Type("array")
                        ])
                    ],

                    "order_by" => [
                        new Assert\Optional([
                            new Assert\Choice([
                                "choices" => [
                                    "created_at",
                                    "contact",
                                    "result",
                                    "comment",
                                    "call_duration",
                                    "session_duration",
                                    "manager"
                                ],
                                "multiple" => false
                            ])
                        ])
                    ],

                    "order_direction" => [
                        new Assert\Optional([
                            new Assert\Choice([
                                "choices" => ["asc", "desc"],
                                "multiple" => false
                            ])
                        ])
                    ],
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("period")) {
            $input->setParameter("period", Helper::unixtimeToDatePeriod($input->getParameter("period")));
        }

        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }

        if ($input->hasParameter("status_ids")) {
            $input->setParameter("status_ids", join(",", $input->getParameter("status_ids")));
        }

        if ($input->hasParameter("tag_ids")) {
            $input->setParameter("tag_ids", join(",", $input->getParameter("tag_ids")));
        }
    }


    /**
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        // Формирует отчёт по последним вызовам.
        $this->messageBus->dispatch(new MakeReportAllCall($input->getParameters(), $this->getUser()->getId()));
    }
}