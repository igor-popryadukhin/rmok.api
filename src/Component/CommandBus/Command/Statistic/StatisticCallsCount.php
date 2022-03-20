<?php

namespace App\Component\CommandBus\Command\Statistic;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Отчёт содержит информацию о количестве вызовов, обработанных менеджерами.
 * Полезен руководителям для оценки работы своих сотрудников за определённый промежуток времени.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatisticCallsCount
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "period" => [
                            new Assert\Optional([
                                new Assert\Regex([
                                    "pattern" => "/(\d{4}-\d{2}-\d{2})|(\d{4}-\d{2}-\d{2})/",
                                    "message" => "Не является допустимым форматом. Введите значение диапазона дат в следующем формате: год-месяц-день|год-месяц-день (2021-02-15|2021-02-16)"
                                ])
                            ])
                        ],
                        "user_ids" => [
                            new Assert\Optional([
                                new Assert\Type("array")
                            ])
                        ],
                        "user_group_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "call_types" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "choices" => ["all", "incoming", "outgoing", "missed"],
                                    "multiple" => true
                                ])
                            ])
                        ]
                    ]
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
    public function beforeHandle(InputInterface $input): void
    {
        if ($input->hasParameter("period")) {
            $period = explode("|", $input->getParameter("period"));

            $date1 = \DateTime::createFromFormat("Y-m-d", $period[0]);
            $date2 = \DateTime::createFromFormat("Y-m-d", $period[1]);

            $date1->setTime(0, 0, 0);
            $date2->setTime(23, 59, 59);

            $input->setParameter(
                "period",
                new \DatePeriod(
                    $date1,
                    new \DateInterval("P1D"),
                    $date2
                )
            );
        }

        // TODO: Call types
//        $callTypes = $input->getParameter("call_types", []);
//        foreach ($callTypes as $item) {
//            if ($item == "incoming") {
//                $input->setParameter("direction", "incoming");
//            }
//            if ($item == "outgoing") {
//                $input->setParameter("direction", "outgoing");
//            }
//            if ($item == "missed") {
//                $input->setParameter("missed", true);
//            }
//        }
//
//        // Если нужны входящие и исходящие
//        if (in_array("incoming", $callTypes) && in_array("outgoing", $callTypes)) {
//            $input->removeParameter("direction");
//        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Doctrine\DBAL\Exception
     */
    public function handle(InputInterface $input, OutputInterface $output): void
    {

        $result = $this->getEntityManager()
            ->getRepository(Entity\ContactHistory::class)
            ->getCallsCount(
            // По умолчанию за сегодня
                period: $input->getParameter("period", new \DatePeriod(
                        (new \DateTime())->setTime(0, 0),
                        new \DateInterval("P1D"),
                        (new \DateTime())->setTime(23, 59, 59))
                ),
                project_id: $input->getParameter("project_id", 0),
                user_ids: $input->getParameter("user_ids", []),
                user_group_id: $input->getParameter("user_group_id", 0),

                // TODO: Call types
                direction: $input->getParameter("direction"),
                missed: $input->getParameter("missed")
            );

        $output->write(array_map(fn($item) => $this->normalize($item), $result));
    }

    /**
     * @param array $item
     *
     * @return array
     */
    private function normalize(array $item): array
    {
        return [
            "name" => $item["user_name"],
            "total" => $item["total"]
        ];
    }
}