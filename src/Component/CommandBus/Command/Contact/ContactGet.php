<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Repository\ContactRepository;
use DateInterval;
use DatePeriod;
use DateTime;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Вернёт список контактов
 */
class ContactGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    use MatchAgainst;
    protected DateTime $to_day;

    public function __construct()
    {
        $this->to_day = new DateTime();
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
                        "q" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "only_new" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "multiple" => false,
                                    "choices" => ["true", "false"]
                                ])
                            ])
                        ],
                        "task" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "multiple" => false,
                                    "choices" => ["available", "unavailable", "overdue", "not_overdue"]
                                ])
                            ])
                        ],
                        "called" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "choices" => ["yes", "no"],
                                    "multiple" => false
                                ])
                            ])
                        ],
                        "last_call_at" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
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
                        "tag_ids" => [
                            new Assert\Optional([
                                new Assert\Type("array")
                            ])
                        ],
                        "status_ids" => [
                            new Assert\Optional([
                                new Assert\Type(["array"])
                            ])
                        ],
                        "offset" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "order_by" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "choices" => [
                                        "contact_name", "project", "created_at", "last_call_at"
                                    ],
                                    "multiple" => false
                                ])
                            ])
                        ],
                        "order_direction" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "choices" => [
                                        "asc", "desc", "ASC", "DESC"
                                    ],
                                    "multiple" => false
                                ])
                            ])
                        ],
                        "timezone_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "is_open" => [
                            new Assert\Optional([
                                new Assert\Type("string"),
                                new Assert\Choice([
                                    "choices" => [
                                        "true", "false"
                                    ],
                                    "multiple" => false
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
     * @param InputInterface $input
     *
     * @return void
     * @throws \Exception
     */
    public function beforeHandle(InputInterface $input): void
    {
        if ($input->hasParameter("q")) {
            $input->setParameter("q", $this->maEq($input->getParameter("q")));
        }

        if ($input->hasParameter("contact_created_at")) {
            $createdAtInput = explode("|", $input->getParameter("contact_created_at"));

            $date1 = DateTime::createFromFormat("Y-m-d", $createdAtInput[0]);
            $date2 = DateTime::createFromFormat("Y-m-d", $createdAtInput[1]);

            $date1->setTime(0, 0, 0);
            $date2->setTime(23, 59, 59);

            $input->setParameter(
                "contact_created_at",
                new DatePeriod(
                    $date1,
                    new DateInterval("P1D"),
                    $date2
                )
            );
        }

        if ($input->hasParameter("called")) {
            switch ($input->getParameter("called")) {
                case "yes":
                    $input->setParameter("called", true);
                    break;
                case "no":
                    $input->setParameter("called", false);
            }
        }

        if (!$input->hasParameter("count")) {
            $input->setParameter("count", 50);
        }

        if ($input->hasParameter("is_open")) {
            $input->setParameter("is_open", filter_var($input->getParameter("is_open"), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        }

        if ($input->hasParameter("only_new")) {
            $input->setParameter("only_new", filter_var($input->getParameter("only_new"), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE));
        }
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var ContactRepository $contactRepository */
        $contactRepository = $this->getRepository(Entity\Contact::class);

        $order_by = match ($input->getParameter("order_by")) {
            // По имени контакта
            "contact_name" => [
                "c.first_name" => $input->getParameter("order_direction"),
                "c.last_name" => $input->getParameter("order_direction"),
                "c.middle_name" => $input->getParameter("order_direction"),
            ],
            // По проекту
            "project" => ["project.id" => $input->getParameter("order_direction")],
            // По дате последнего вызова
            "last_call_at" => ["c.last_call_at" => $input->getParameter("order_direction")],
            // По дате создания
            "created_at" => ["c.id" => $input->getParameter("order_direction")],
            default => ["c.id" => "DESC"]
        };

        $paginator = $contactRepository->fetch(
            q: $input->getParameter("q"),
            project_id: $input->getParameter("project_id", 0),
            group_id: $input->getParameter("user_group_id", 0),
            owner_id: $input->getParameter("owner_id", 0),
            status_ids: $input->getParameter("status_ids", []),
            tag_ids: $input->getParameter("tag_ids", []),
            timezone_id: $input->getParameter("timezone_id", 0),
            created_at: $input->getParameter("contact_created_at"),
            called: $input->getParameter("called"),
            task: $input->getParameter("task"),
            is_open: $input->getParameter("is_open"),
            only_new: $input->getParameter("only_new"),
            offset: $input->getParameter("offset", 0),
            count: $input->getParameter("count", 100),
            order_by: $order_by,
        );

        $output->write([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => array_map(fn($item) => $this->normalize($item), $paginator->getQuery()->getArrayResult())
        ]);
    }

    /**
     * @param array $item
     *
     * @return array
     */
    private function normalize(array $item): array
    {
        $normalized = [
            "id" => (integer)$item["id"],
            "first_name" => $item["first_name"],
            "last_name" => $item["last_name"],
            "middle_name" => $item["middle_name"],
            "last_call_at" => $item["last_call_at"],
            "created_at" => $item["created_at"],
        ];

        $normalized["is_new"] = true;
        if ($item["last_call_at"] instanceof \DateTimeInterface) {
            $normalized["is_new"] = false;
        }

        $normalized["full_name"] = trim(join(" ", [
                $item["last_name"],
                $item["first_name"],
                $item["middle_name"],
            ]));
        if (empty($normalized["full_name"])) {
            $normalized["full_name"] = "БЕЗ ИМЕНИ";
        }

        $normalized["status"] = null;
        if ($item["status_id"]) {
            $normalized["status"] = [
                "id" => $item["status_id"],
                "name" => $item["status_name"],
                "color" => $item["status_color"],
            ];
        }

        $normalized["project"] = null;
        if ($item["project_id"]) {
            $normalized["project"] = [
                "id" => $item["project_id"],
                "name" => $item["project_name"],
            ];
        }

        $normalized["owner"] = null;
        if ($item["owner_id"]) {
            $normalized["owner"] = [
                "id" => (integer)$item["owner_id"],
                "first_name" => $item["owner_first_name"],
                "last_name" => $item["owner_last_name"],
                "middle_name" => $item["owner_middle_name"],
                "full_name" => join(" ", [
                    $item["owner_last_name"],
                    $item["owner_first_name"],
                    $item["owner_middle_name"],
                ])
            ];
        }

        return $normalized;
    }
}
