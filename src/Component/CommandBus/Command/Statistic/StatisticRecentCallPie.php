<?php

namespace App\Component\CommandBus\Command\Statistic;

use App\Classes\Helper;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Validator\Constraints\Unixtime;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Статистические данные по последним звонкам.
 * ============================================
 * Данные для круговой диаграммы.
 *
 * Результат работы - ассоциативный массив.
 * --------------------------------------------
 * labels - Значения текстовых наименований.
 * series - Значения для построения графика.
 * colors - Значения цветов.
 */
class StatisticRecentCallPie extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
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
                        "owner_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "user_group_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "status_ids" => [
                            new Assert\Optional([
                                new Assert\Type("array")
                            ])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "tag_ids" => [
                            new Assert\Optional([
                                new Assert\Type("array")
                            ])
                        ],
                        "contact_created_at" => [
                            new Assert\Optional([
                                new Unixtime()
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
    public function beforeHandle(InputInterface $input)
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

        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }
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
        $pie = $this->getEntityManager()
            ->getRepository(Entity\ContactHistoryRecentCall::class)
            ->fetchPie(
            // По умолчанию за сегодня
                period: $input->getParameter("period", new \DatePeriod(
                        (new \DateTime())->setTime(0, 0),
                        new \DateInterval("P1D"),
                        (new \DateTime())->setTime(23, 59, 59))
                ),
                project_id: $input->getParameter("project_id", 0),
                owner_id: $input->getParameter("owner_id", 0),
                user_group_id: $input->getParameter("user_group_id", 0),
                status_ids: $input->getParameter("status_ids", []),
                tag_ids: $input->getParameter("tag_ids", [])
            );

        $pieLabels = [];
        $pieSeries = [];
        $pieColors = [];

        foreach ($pie as $item) {
            $pieLabels[] = sprintf("%s - %d (%s)", $item["status_name"] ?? "Без результата", $item["total"], $item["project_name"]);
            $pieSeries[] = (integer)$item["total"];
            $pieColors[] = $item["status_color"] ?? "#eceff1";
        }

        $output->write([
            "labels" => $pieLabels,
            "series" => $pieSeries,
            "colors" => $pieColors
        ]);
    }
}