<?php

namespace App\Component\CommandBus\Command\Report;

use App\Classes\Helper;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Message\MakeReportRecentCall;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * ReportRecentCallsGet
 */
class ReportRecentCallsCreate
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    private MessageBusInterface $messageBus;

    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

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
     * @param \App\Component\CommandBus\Input\InputInterface $input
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
    }


    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        // Формирует отчёт по последним вызовам.
        $this->messageBus->dispatch(new MakeReportRecentCall($input->getParameters(), $this->getUser()->getId()));
    }
}