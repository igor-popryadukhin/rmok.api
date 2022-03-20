<?php

namespace App\Component\CommandBus\Command\Statistic;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Service as Service;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Статистические данные всех звонков.
 * ============================================
 *
 */
class StatisticAllCalls
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusBeforeHandle, CommandBusValidator
{

    /**
     * @param \App\Service\StringTruncate $stringTruncate
     */
    public function __construct(
        private Service\StringTruncate $stringTruncate
    )
    {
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
                                new Assert\Regex([
                                    "pattern" => "/\d{4}-\d{2}-\d{2}\|\d{4}-\d{2}-\d{2}/s",
                                    "message" => "Не верный формат даты",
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
                                new Assert\Regex([
                                    "pattern" => "/^\d{4}\-\d{2}\-\d{2}\|\d{4}\-\d{2}\-\d{2}$/s",
                                    "message" => "Не верный формат даты",
                                ])
                            ])
                        ],

                        "timezone_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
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
        } else {
            $input->setParameter("period", $input->getParameter("period", new \DatePeriod(
                    (new \DateTime())->setTime(0, 0),
                    new \DateInterval("P1D"),
                    (new \DateTime())->setTime(23, 59, 59))
            ));
        }

        $input->setParameter("order_by", match ($input->getParameter("order_by")) {
            "created_at" => ["ch.id" => $input->getParameter("order_direction")], // По дате совершения вызова
            "contact" => ["contact_full_name" => $input->getParameter("order_direction")], // По контакту
            "result" => ["status.id" => $input->getParameter("order_direction")], // По результату
            "comment" => ["ch.comment" => $input->getParameter("order_direction")], // По комментарию
            "call_duration" => ["call_duration" => $input->getParameter("order_direction")], // По длительности вызова
            "session_duration" => ["session_duration" => $input->getParameter("order_direction")], // По длительности сессии
            "manager" => ["owner.id" => $input->getParameter("order_direction")], // По менеджеру
            default => ["ch.id" => "DESC"]
        });

        if ($input->hasParameter("contact_created_at")) {
            $createdAtInput = explode("|", $input->getParameter("contact_created_at"));

            $date1 = \DateTime::createFromFormat("Y-m-d", $createdAtInput[0]);
            $date2 = \DateTime::createFromFormat("Y-m-d", $createdAtInput[1]);

            $date1->setTime(0, 0, 0);
            $date2->setTime(23, 59, 59);

            $input->setParameter(
                "contact_created_at",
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
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output): void
    {

        $qb = $this->getEntityManager()
            ->createQueryBuilder()
            ->select("ch.id as id")
            ->from(Entity\ContactHistory::class, "ch")
            ->addSelect("ch.comment")
            ->addSelect("ch.audio_recording_id as audio_record_id")
            ->addSelect("ch.call_start_time")
            ->addSelect("ch.call_end_time")
            ->addSelect("ch.session_start_time")
            ->addSelect("ch.session_end_time")
            ->addSelect("TIMEDIFF(ch.call_end_time, ch.call_start_time) as call_duration")
            ->addSelect("TIMEDIFF(ch.session_end_time, ch.session_start_time) as session_duration")
            ->addSelect("ch.created_at");

        $qb = $qb->leftJoin("ch.project", "project")
            ->addSelect("project.id as project_id")
            ->addSelect("project.name as project_name")
            ->addSelect("project.created_at as project_created_at");

        $qb = $qb->leftJoin("ch.owner", "owner")
            ->addSelect("owner.id as owner_id")
            ->addSelect("TRIM(CONCAT_WS(' ', owner.last_name, owner.first_name, owner.middle_name)) as owner_full_name");

        $qb = $qb->leftJoin("ch.contact", "contact")
            ->addSelect("contact.id as contact_id")
            ->addSelect("TRIM(CONCAT_WS(' ', contact.last_name, contact.first_name, contact.middle_name)) as contact_full_name");

        $qb = $qb->leftJoin("ch.status", "status")
            ->addSelect("status.id as status_id")
            ->addSelect("status.name as status_name");

        $qb = $qb->leftJoin("status.group", "status_group")
            ->addSelect("status_group.color as status_color");

        // Период
        $qb = $qb->andWhere($qb->expr()->between("ch.created_at", ":period_begin", ":period_end"))
            ->setParameter("period_begin", $input->getParameter("period")->getStartDate())
            ->setParameter("period_end", $input->getParameter("period")->getEndDate());

        // Проект
        if ($input->getParameter("project_id", 0) > 0) {
            $qb = $qb->andWhere("ch.project = :project_id")
                ->setParameter("project_id", $input->getParameter("project_id"));
        }

        // Ответственный
        if ($input->getParameter("owner_id", 0) > 0) {
            $qb = $qb->andWhere("ch.owner = :owner_id")
                ->setParameter("owner_id", $input->getParameter("owner_id"));
        }

        // Группа
        if ($input->getParameter("user_group_id", 0) > 0) {
            $qbGroups = $this->getEntityManager()->createQueryBuilder();
            $qbGroups = $qbGroups
                ->select("ug_users.id")
                ->from(Entity\UserGroup::class, "ug")
                ->leftJoin("ug.users", "ug_users")
                ->andWhere("ug.id = :user_group_id");

            $qb = $qb->andWhere($qb->expr()->in("ch.owner", $qbGroups->getDQL()))
                ->setParameter("user_group_id", $input->getParameter("user_group_id"));
        }

        // Теги
        if (count($input->getParameter("tag_ids", [])) > 0) {
            $tag_ids = $input->getParameter("tag_ids");

            $qbCSSTags = $this->getEntityManager()->createQueryBuilder();
            $qbCSSTags = $qbCSSTags
                ->select("css.id")
                ->from(Entity\Contact::class, "css")
                ->leftJoin("css.tags", "css_tags");

            if (in_array(0, $tag_ids)) {
                // Удалить элемент с нулевым значением.
                unset($tag_ids[array_search(0, $tag_ids)]);

                if (count($tag_ids) > 0) {
                    $qbCSSTags = $qbCSSTags
                        ->andWhere($qbCSSTags->expr()->in("css_tags.id", ":tag_ids"))
                        ->orWhere($qbCSSTags->expr()->isNull("css.id"));

                    $qb = $qb->andWhere($qb->expr()->in("ch.contact", $qbCSSTags->getDQL()))
                        ->setParameter("tag_ids", $tag_ids);
                } else {
                    $qbCSSTags = $qbCSSTags
                        ->andWhere($qbCSSTags->expr()->isNull("css_tags.id"));
                    $qb = $qb->andWhere($qb->expr()->in("ch.contact", $qbCSSTags->getDQL()));
                }
            } else {
                $qbCSSTags = $qbCSSTags
                    ->andWhere($qbCSSTags->expr()->in("css_tags.id", ":tag_ids"));

                $qb = $qb->andWhere($qb->expr()->in("ch.contact", $qbCSSTags->getDQL()))
                    ->setParameter("tag_ids", $tag_ids);
            }

        }

        // Статус
        if (count($input->getParameter("status_ids", [])) > 0) {
            $status_ids = $input->getParameter("status_ids", []);

            if (in_array(0, $status_ids)) {
                unset($status_ids[array_search(0, $status_ids)]);
                if (count($status_ids) > 0) {
                    // Со статусами и без статусов
                    $qb = $qb
                        ->andWhere($qb->expr()->in("ch.status", ":status_ids"))
                        ->orWhere($qb->expr()->isNull("ch.status"))
                        ->setParameter("status_ids", $status_ids);
                } else {
                    // Без статусов
                    $qb = $qb->andWhere($qb->expr()->isNull("ch.status"));
                }
            } else {
                // Со статусами
                $qb = $qb
                    ->andWhere($qb->expr()->in("ch.status", ":status_ids"))
                    ->setParameter("status_ids", $status_ids);
            }
        }

        // Временная зона
        if ($input->getParameter("timezone_id", 0) > 0) {
            $qb = $qb->andWhere("contact.timezone = :timezone_id or contact.timezone is null")
                ->setParameter("timezone_id", $input->getParameter("timezone_id"));
        }

        // Период времени в который был создан контакт.ы
        if ($input->getParameter("contact_created_at") instanceof \DatePeriod) {
            /** @var \DatePeriod $contactCreatedAtPeriod */
            $contactCreatedAtPeriod = $input->getParameter("contact_created_at");
            $qb = $qb->andWhere($qb->expr()
                ->between("contact.created_at", ":begin_contact_created_at", ":end_contact_created_at"))
                ->setParameter("begin_contact_created_at", $contactCreatedAtPeriod->getStartDate())
                ->setParameter("end_contact_created_at", $contactCreatedAtPeriod->getEndDate());
        }

        $qb = $qb->setFirstResult($input->getParameter("offset", 0));
        $qb = $qb->setMaxResults($input->getParameter("count", 50));

        foreach ($input->getParameter("order_by", []) as $name => $item) {
            $qb = $qb->addOrderBy($name, $item);
        }

        $paginator = new Paginator($qb->getQuery());
        $paginator->setUseOutputWalkers(false);

        $output->write([
            "meta" => [
                "count" => $paginator->count(),
            ],
            "data" => array_map(fn(array $item) => $this->normalize($item), $paginator->getQuery()->getResult())
        ]);
    }


    /**
     * @param array $item
     *
     * @return array
     * @throws \Exception
     */
    private function normalize(array $item): array
    {
        $normalized = [
            "id" => $item["id"],
            "contact" => [
                "id" => intval($item["contact_id"]),
                "name" => mb_strtoupper(!empty($item["contact_full_name"]) ? $item["contact_full_name"] : "БЕЗ ИМЕНИ"),
            ],
            "project" => [
                "id" => $item["project_id"],
                "name" => $item["project_name"],
            ],
            "audio_record_id" => $item["audio_record_id"],
            "comment" => [
                "short" => $this->stringTruncate->truncate($item["comment"] ?? "", 25),
                "long" => $item["comment"] ?? "",
            ],
            "created_at" => $item["created_at"]
        ];

        $normalized["call_duration"] = "00:00:00";
        if ($item["call_start_time"] && $item["call_end_time"]) {
            $cst = $item["call_start_time"];
            $cet = $item["call_end_time"];

            $normalized["call_start_time"] = $cst;
            $normalized["call_end_time"] = $cet;

            $seconds = $cet->getTimestamp() - $cst->getTimestamp();
            $normalized["call_duration"] = sprintf(
                "%02d:%02d:%02d",
                ($seconds / 3600), ($seconds / 60 % 60), $seconds % 60
            );
        }

        if (isset($item["owner_id"])) {
            $normalized["manager"] = [
                "id" => $item["owner_id"],
                "name" => mb_strtoupper($item["owner_full_name"])
            ];
        } else {
            $normalized["manager"] = [
                "id" => 0,
                "name" => "Робот обзвонщик"
            ];
        }

        if ($item["session_start_time"] && $item["session_end_time"]) {
            $normalized["session_start_time"] = $item["session_start_time"];
            $normalized["session_end_time"] = $item["session_end_time"];
        }

        $normalized["status"] = null;
        if ($item["status_id"]) {
            $normalized["status"] = [
                "id" => $item["status_id"],
                "name" => $item["status_name"],
                "color" => $item["status_color"],
            ];
        }

        return $normalized;
    }
}