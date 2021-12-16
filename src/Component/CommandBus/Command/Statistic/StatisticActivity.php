<?php

namespace App\Component\CommandBus\Command\Statistic;

use DateInterval;
use DatePeriod;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Exception;
use JetBrains\PhpStorm\ArrayShape;
use App\Classes\Helper;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\StatsActivityType;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Статистические данные активности пользователя.
 * ============================================
 *
 */
class StatisticActivity
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusBeforeHandle, CommandBusValidator
{

    private CacheInterface $cache;
    private $translator;

    /**
     * @param \Symfony\Contracts\Cache\CacheInterface $cache
     * @param TranslatorInterface                     $translator
     */
    public function __construct(CacheInterface $cache, TranslatorInterface $translator)
    {
        $this->cache = $cache;
        $this->translator = $translator;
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
                    "fields" => [
                        "period" => [
                            new Assert\Optional([
                                new Assert\Regex("/^(\d+),(\d+)$/s")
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
                                new Assert\Regex("/^(\d+),(\d+)$/s")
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
                        ],

                        "order_by" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "multiple" => false,
                                    "choices" => [
                                        "created_at",
                                        "contact",
                                        "result",
                                        "comment",
                                        "call_duration",
                                        "session_duration",
                                        "manager"
                                    ]
                                ])
                            ])
                        ],

                        "order_direction" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "multiple" => false,
                                    "choices" => [
                                        "asc",
                                        "desc"
                                    ]
                                ])
                            ])
                        ],
                        "actions" => [
                            new Assert\Optional([
                                new Assert\Type("array")
                            ])
                        ],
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
     * @throws Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("period")) {
            $input->setParameter("period", Helper::unixtimeToDatePeriod($input->getParameter("period")));
        } else {
            $dateTimeStart = (new DateTime())->setTime(0, 0);
            $dateTimeEnd = (new DateTime())->setTime(23, 59, 59);
            $input->setParameter("period", new DatePeriod($dateTimeStart, new DateInterval("P1D"), $dateTimeEnd));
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
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {

        $statistics = $this->getRepository(Entity\StatsActivity::class)
            ->fetch($input->getParameters());

//        // Вычисляю имя ключа на основе входящих параметров.
//        $count_key_cache = hash("md5", json_encode($params));
//        $count = $this->cache->get($count_key_cache, function (ItemInterface $item) use ($paginator) {
//            $item->expiresAfter(60);
//            return $paginator->count();
//        });

        $output->write($this->prepareDataActivity($statistics));
    }

    /**
     * Преобразования данных к нужной структуре.
     * На основе StatisticsController::unauthorizedBreaks
     *
     * @param $data
     *
     * @return array
     * @throws Exception
     */
    protected function prepareDataActivity($data): array
    {
        // Приведение типа
        $collection = new ArrayCollection(array_map(function ($item) {
            // Преобразование строкового значение в тип integer
            $item["seconds"] = (integer)$item["seconds"];
            return $item;
        }, $data));

        // Итератор
        $collectionIterator = $collection->getIterator();
        // Группировка массива
        $newCollection = []; // Новая коллекция
        $translator = $this->translator;
        while (true) {
            $current = $collectionIterator->current();

            if (is_null($current)) {
                break;
            }

            $found = false;
            // Попытка найти пользователя в новой коллекции
            foreach ($newCollection as $key => $item) {
                if ($item["user_id"] === $current["user_id"]) {
                    $newCollection[$key]["activity"][] = [
                        "name" => $translator->trans($current["name"]),
                        "seconds" => $current["seconds"],
                        "count_call" => $current["count_call"]
                    ];
                    $found = true; // Пользователь найден и сгруппирован
                }
            }

            // Если на предыдущем не нашли, добавляем текущий элемент
            if (!$found) {
                $name = $translator->trans($current["name"]);
                $seconds = $current["seconds"];
                $countCall = $current["count_call"];

                // Удалить ненужные ключи
                unset($current["name"]);
                unset($current["seconds"]);
                unset($current["count_call"]);

                $newCollection[] = array_merge(["activity" => [
                    [
                        "name" => $name,
                        "seconds" => $seconds,
                        "count_call" => $countCall
                    ]
                ]], $current);


            }

            $collectionIterator->next();
        }
        $StatsActivityType = StatsActivityType::toArray();

        // Заполнение пустых значений
        foreach ($newCollection as $keyOuter => $itemOuter) {

            // Здесь в цикле я перебираю все типы действий в массиве $newCollection
            foreach ($StatsActivityType as $name) {
                $found = false;
                foreach ($newCollection[$keyOuter]["activity"] as $keyInner => $itemInner) {
                    if ($newCollection[$keyOuter]["activity"][$keyInner]["name"] == $name) {
                        $found = true;
                    }
                }

                if (!$found) {
                    // Если найти не удалось, заполняю нулевым значением для симметрии
                    // Но только в случае если это действительно требуется
                    $newCollection[$keyOuter]["activity"][] = [
                        "name" =>  $translator->trans($name), // Тип действия
                        "seconds" => 0, // Что-бы график не ломался
                    ];
                }
            }
        }

        return [
            "meta" => [
                "type" => "array",
                // Это все доступные типы действий
                "types" => array_map(function ($e) use ($translator) {
                    return [
                        "title" => $translator->trans($e),
                        "type" => $e
                    ];
                }, $StatsActivityType)
            ],
            "data" => $newCollection
        ];
    }
}
