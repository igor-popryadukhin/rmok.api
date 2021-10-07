<?php

namespace Src\Component\CommandBus\Command\Statistic;

use DateInterval;
use DatePeriod;
use DateTime;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Cache\CacheInterface;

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

    /**
     * @param \Symfony\Contracts\Cache\CacheInterface $cache
     */
    public function __construct(CacheInterface $cache)
    {
        $this->cache = $cache;
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations =  $this->validator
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
                    ]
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
        } else {
            $dateTimeStart = (new DateTime())->setTime(0, 0);
            $dateTimeEnd = (new DateTime())->setTime(23, 59,59);
            $input->setParameter("period", new DatePeriod($dateTimeStart, new DateInterval("P1D"), $dateTimeEnd));
        }

        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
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

        $output->write($statistics);
    }
}