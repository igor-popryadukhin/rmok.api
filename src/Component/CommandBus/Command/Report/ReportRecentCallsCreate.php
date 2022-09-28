<?php

namespace App\Component\CommandBus\Command\Report;

use App\Classes\Helper;
use App\Component\CommandBus;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * ReportRecentCallsGet.
 */
class ReportRecentCallsCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    private MessageBusInterface $messageBus;

    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'owner_id' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],

                    'project_id' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],

                    'user_group_id' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],

                    'format' => [
                        new Assert\Required(),
                        new Assert\Choice([
                            'choices' => ['xls', 'xlsx', 'ods', 'csv', 'html', 'tcpdf', 'dompdf', 'mpdf'],
                            'multiple' => false,
                        ]),
                    ],

                    'period' => [
                        new Assert\Required(),
                    ],

                    'contact_created_at' => [
                        new Assert\Optional(),
                    ],

                    'status_ids' => [
                        new Assert\Optional([
                            new Assert\Type('array'),
                        ]),
                    ],

                    'tag_ids' => [
                        new Assert\Optional([
                            new Assert\Type('array'),
                        ]),
                    ],

                    'order_by' => [
                        new Assert\Optional([
                            new Assert\Choice([
                                'choices' => [
                                    'created_at',
                                    'contact',
                                    'result',
                                    'comment',
                                    'call_duration',
                                    'manager',
                                ],
                                'multiple' => false,
                            ]),
                        ]),
                    ],

                    'order_direction' => [
                        new Assert\Optional([
                            new Assert\Choice([
                                'choices' => ['asc', 'desc'],
                                'multiple' => false,
                            ]),
                        ]),
                    ],
                ])
            );
    }

    public function beforeHandle(CommandBus\Input\InputInterface $input)
    {
        if ($input->hasParameter('period')) {
            $input->setParameter('period', Helper::unixtimeToDatePeriod($input->getParameter('period')));
        }

        if ($input->hasParameter('contact_created_at')) {
            $input->setParameter('contact_created_at', Helper::unixtimeToDatePeriod($input->getParameter('contact_created_at')));
        }
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        // Формирует отчёт по последним вызовам. TODO: Fix
        $this->messageBus->dispatch(new MakeReportRecentCall($input->getParameters(), $this->getUser()->getId()));
    }
}
