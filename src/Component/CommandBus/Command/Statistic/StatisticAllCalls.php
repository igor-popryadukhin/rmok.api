<?php

namespace App\Component\CommandBus\Command\Statistic;

use DatePeriod;
use Doctrine\ORM\Tools\Pagination\Paginator;
use App\Classes\Helper;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\ContactHistoryType;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Статистические данные всех звонков.
 * ============================================
 *
 */
class StatisticAllCalls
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
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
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
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {

        $qb = $this->getEntityManager()
            ->createQueryBuilder()
            ->select("NEW App\DTO\StatisticContactHistoryDTO(
                ch.id,
                contact.id,
                contact.first_name,
                contact.last_name,
                contact.middle_name,
                owner.id,
                owner.first_name,
                owner.last_name,
                owner.middle_name,
                status.id,
                status.name,
                status_group.color,
                ch.comment,
                ch.audio_recording_id,
                TIMEDIFF(ch.call_end_time, ch.call_start_time),
                TIMEDIFF(ch.session_end_time, ch.session_start_time),
                TIMEDIFF(TIMEDIFF(ch.session_end_time, ch.session_start_time), TIMEDIFF(ch.call_end_time, ch.call_start_time)),
                ch.created_at
            )")
            ->from(Entity\ContactHistory::class, "ch");

        // Для сортировки
        $qb = $qb->addSelect("TIMEDIFF(ch.call_end_time, ch.call_start_time) AS HIDDEN call_duration");
        $qb = $qb->addSelect("TIMEDIFF(ch.session_end_time, ch.session_start_time) AS HIDDEN session_duration");
        $qb = $qb->addSelect("TRIM(BOTH ' ' FROM CONCAT(contact.last_name,  ' ', contact.first_name, ' ', contact.middle_name)) AS HIDDEN contact_full_name");
        $qb = $qb->addSelect("TRIM(BOTH ' ' FROM CONCAT(owner.last_name,  ' ', owner.first_name, ' ', owner.middle_name)) AS HIDDEN manager_full_name");

        $qb = $qb->leftJoin("ch.contact", "contact");
        $qb = $qb->leftJoin("contact.tags", "contact_tags");
        $qb = $qb->leftJoin("ch.owner", "owner");
        $qb = $qb->leftJoin("ch.status", "status");
        $qb = $qb->leftJoin("status.group", "status_group");

        // Группа
        if ($input->hasParameter("user_group_id")) {
            $qb = $qb
                ->andWhere("ch.user_group = :user_group_id");
            $qb = $qb->setParameter("user_group_id", $input->getParameter("user_group_id"));
        }

        // Владелец (менеджер/оператор)
        if ($input->hasParameter("owner_id")) {
            $qb = $qb
                ->andWhere("owner.id = :owner_id")
                ->setParameter("owner_id", $input->getParameter("owner_id"));
        }

        // Проект
        if ($input->hasParameter("project_id")) {
            $qb = $qb
                ->andWhere("ch.project = :project_id")
                ->setParameter("project_id", $input->getParameter("project_id"));
        }

        // Статус
        if ($input->hasParameter("status_ids")) {
            $qb = $qb
                ->andWhere($qb->expr()->in("ch.status", ":status_ids"))
                ->setParameter("status_ids", $input->getParameter("status_ids"));
        }

        // Теги
        if ($input->hasParameter("tag_ids")) {
            $qb = $qb
                ->andWhere($qb->expr()->in("contact_tags.id", ":tag_ids"))
                ->setParameter("tag_ids", $input->getParameter("tag_ids"));
        }

        // Только звонки
        $qb = $qb
            ->andWhere("ch.type = :type")
            ->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

        if ($input->getParameter("period") instanceof DatePeriod) {
            $period = $input->getParameter("period");
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"))
                ->setParameter("start_created_at", $period->getStartDate())
                ->setParameter("end_created_at", $period->getEndDate());
        }

        // Когда контакт был создан
        if ($input->getParameter("contact_created_at") instanceof DatePeriod) {
            $period = $input->getParameter("contact_created_at");
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("contact.created_at", ":start_contact_created_at", ":end_contact_created_at"))
                ->setParameter("start_contact_created_at", $period->getStartDate())
                ->setParameter("end_contact_created_at", $period->getEndDate());
        }


        $qb = $qb->setFirstResult($input->getParameter("offset", 0));
        $qb = $qb->setMaxResults($input->getParameter("count", 50));

        // Сортировка
        $orderBy = "ch.id";
        if ($input->hasParameter("order_by")) {
            switch ($input->getParameter("order_by")) {
                case "contact":
                    $orderBy = "contact_full_name";
                    break;
                case "result":
                    $orderBy = "ch.status_result";
                    break;
                case "comment":
                    $orderBy = "ch.comment";
                    break;
                case "call_duration":
                    $orderBy = "call_duration";
                    break;
                case "session_duration":
                    $orderBy = "session_duration";
                    break;
                case "manager":
                    $orderBy = "manager_full_name";
                    break;
                default:
                    $orderBy = "ch.created_at";
                    break;
            }
        }

        $qb = $qb->orderBy($orderBy, strtoupper($input->getParameter("order_direction", "asc")));

        $paginator = new Paginator($qb->getQuery());
        $paginator->setUseOutputWalkers(false);

        // Удаляю параметр смещения, при увеличении параметра, $count_key_cache не должен меняться.
        $params = $input->getParameters();
        if (isset($params["offset"])) {
            unset($params["offset"]);
        }

        // Вычисляю имя ключа на основе входящих параметров.
        $count_key_cache = hash("md5", json_encode($params));
        $count = $this->cache->get($count_key_cache, function (ItemInterface $item) use ($paginator) {
            $item->expiresAfter(60);
            return $paginator->count();
        });

        $output->write([
            "meta" => [
                "count" => $count,
            ],
            "data" => $this->normalizer->normalize($paginator->getQuery()->getResult())
        ]);
    }
}