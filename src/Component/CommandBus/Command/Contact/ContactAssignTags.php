<?php


namespace App\Component\CommandBus\Command\Contact;


use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Exception\Http\BadRequestException;
use App\Message\AssignTagsForContacts;
use DateInterval;
use DatePeriod;
use DateTime;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;


/**
 *
 */
class ContactAssignTags
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    use MatchAgainst;

    private MessageBusInterface $messageBus;

    /**
     * @param MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     *
     * @param InputInterface $input
     * @return void
     * @throws BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "params" => [
                            new Assert\Required(),
                            new Assert\Collection([
                                "fields" => [
                                    "ids" => [
                                        new Assert\Optional()
                                    ],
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
                                    "task" => [
                                        new Assert\Optional([
                                            new Assert\Choice([
                                                "multiple" => false,
                                                "choices" => ["available", "unavailable", "overdue", "not_overdue"]
                                            ])
                                        ])
                                    ],
                                    "calling" => [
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
                                            new Assert\Type([
                                                "message" => "Требуется массив дат в формате",
                                                "type" => "array"
                                            ]),
                                        ])
                                    ],
                                    "tag_ids" => [
                                        new Assert\Optional([
                                            new Assert\Type("string")
                                        ])
                                    ],
                                    "status_ids" => [
                                        new Assert\Optional([
                                            new Assert\Type(["string"])
                                        ])
                                    ],
                                    "fields" => [
                                        new Assert\Optional([
                                            new Assert\Type(["string"])
                                        ])
                                    ],
                                    "utc_offset" => [
                                        new Assert\Optional([
                                            new Assert\Range([
                                                "min" => -12,
                                                "max" => 12
                                            ])
                                        ])
                                    ],
                                ]
                            ])
                        ],
                        "tag_ids" => [
                            new Assert\Required(),
                            new Assert\Type("array"),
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
        $params = $input->getParameter("params");

        if (isset($params["q"])) {
            if (preg_match("/^[0-9+]+/s", $params["q"])) {
                // Если номер телефона
                $params["q_by_phone"] = $params["q"];
                unset($params["q"]);
            } else {
                $params["q_by_phone"] = $this->maEq($params["q"]);
            }
        }

        if ($input->hasParameter("contact_created_at")) {
            $createdAtInput = $input->getParameter("contact_created_at");
            if (is_array($createdAtInput) && count($createdAtInput) > 1) {
                $date1 = new DateTime($createdAtInput[0]);
                $date2 = new DateTime($createdAtInput[1]);

                if ($date1 > $date2) {
                    $date2->setTime(0,0);
                    $date1->setTime(23,59,59);
                    $input->setParameter("contact_created_at",new DatePeriod($date2, new DateInterval("P1D"), $date1));
                } else {
                    $date1->setTime(0,0);
                    $date2->setTime(23,59,59);
                    $input->setParameter("contact_created_at",new DatePeriod($date1, new DateInterval("P1D"), $date2));
                }
            } elseif (is_array($createdAtInput) && count($createdAtInput) === 1) {
                $date1 = new DateTime($createdAtInput[0]);
                $date2 = new DateTime($createdAtInput[0]);

                $date1->setTime(0,0);
                $date2->setTime(23,59,59);
                $input->setParameter("contact_created_at",new DatePeriod($date1, new DateInterval("P1D"), $date2));
            }
        }

        if (isset($params["calling"])) {
            switch ($params["calling"]) {
                case "yes":
                    $params["calling"] = true;
                    break;
                case "no":
                    $params["calling"] = false;
            }
        }

        $input->setParameter("params", $params);
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $message = new AssignTagsForContacts(
            $input->getParameter("params"),
            $input->getParameter("tag_ids"),
            $this->getUser()->getId(),
        );

        $this->messageBus->dispatch($message);
    }
}
