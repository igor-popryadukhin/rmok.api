<?php

namespace App\Component\CommandBus\Command\Statistic;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use Doctrine\Common\Collections\ArrayCollection;
use JetBrains\PhpStorm\ArrayShape;
use Psr\Cache\CacheItemInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Cache\CacheInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatisticManagerEmployment
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{

    public function __construct(private CacheInterface $appCache)
    {
    }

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
        $resultArray = $this->getEntityManager()
            ->getRepository(Entity\StatisticManagerEmployment::class)
            ->fetch(
                // По умолчанию за сегодня
                period: $input->getParameter("period", new \DatePeriod(
                        (new \DateTime())->setTime(0, 0),
                        new \DateInterval("P1D"),
                        (new \DateTime())->setTime(23, 59, 59))
                ),
                project_id: $input->getParameter("project_id", 0)
            );
        $resultIterator = (new ArrayCollection($resultArray))->getIterator();

        $collection = [];
        while ($resultIterator->valid()) {
            $current = $resultIterator->current();

            $found = false;
            // Попытка найти пользователя в новой коллекции
            foreach ($collection as $key => $item) {
                if ($item["user_id"] === $current["user_id"]) {
                    $collection[$key]["series"][] = [
                        "name" => $current["type_name"],
                        "color" => $current["type_color"],
                        "seconds" => (int)$current["seconds"],
                    ];
                    $found = true; // Пользователь найден и сгруппирован
                }
            }

            // Если на предыдущем не нашли, добавляем текущий элемент
            if (!$found) {
                $collection[] = array_merge(["series" => [
                    [
                        "name" => $current["type_name"],
                        "color" => $current["type_color"],
                        "seconds" => (int)$current["seconds"],
                    ]
                ]], $current);

                // Удалить ненужные ключи
                unset($current["type_name"]);
                unset($current["type_color"]);
                unset($current["seconds"]);
            }

            $resultIterator->next();
        }


        $types = $this->getTypes();

        // Заполнение пустых значений
        foreach ($collection as $keyOuter => $itemOuter) {

            // Здесь в цикле я перебираю все типы действий в массиве $newCollection
            foreach ($types as $type) {
                $found = false;
                foreach ($collection[$keyOuter]["series"] as $keyInner => $itemInner) {
                    if ($collection[$keyOuter]["series"][$keyInner]["name"] == $type["name"]) {
                        $found = true;
                    }
                }

                if (!$found) {
                    // Если найти не удалось, заполняю нулевым значением для симметрии
                    // Но только в случае если это действительно требуется
                    $collection[$keyOuter]["series"][] = [
                        "name" =>  $type["name"], // Тип действия
                        "seconds" => 0, // Что-бы график не ломался
                    ];
                }
            }
        }

        $output->write([
            "meta" => [
                "types" => $types
            ],
            "data" => array_map(fn($item) => $this->normalize($item), $collection)
        ]);
    }

    /**
     * @param array $item
     *
     * @return array
     */
    private function normalize(array $item): array
    {
        return [
            "series" => $item["series"],
            "user_id" => $item["user_id"],
            "user_full_name" => trim(join(" ", [
                $item["user_last_name"],
                $item["user_first_name"],
                $item["user_middle_name"],
            ]))
        ];
    }

    #[ArrayShape(["id" => "int", "key" => "string", "name" => "string", "color" => "string"])]
    private function getTypes ()
    {
        return $this->appCache->get("statistic-manager-employment-types", function (CacheItemInterface $cacheItem) {
            $cacheItem->expiresAfter(1800);
            return (new ArrayCollection($this->getRepository(Entity\StatisticManagerEmploymentType::class)->findAll()))
                ->map(function (Entity\StatisticManagerEmploymentType $item) {
                    return [
                        "id" => $item->getId(),
                        "key" => $item->getKey(),
                        "name" => $item->getName(),
                        "color" => $item->getColor(),
                    ];
                });
        });
    }
}