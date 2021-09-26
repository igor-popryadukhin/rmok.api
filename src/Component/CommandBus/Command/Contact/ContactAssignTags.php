<?php


namespace Src\Component\CommandBus\Command\Contact;


use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Exception\Http\BadRequestException;
use Src\Message\AssignTagsForContacts;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;


/**
 *
 */
class ContactAssignTags
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{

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
                                            new Assert\Type(["string"])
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
                                    "timezone" => [
                                        new Assert\Optional([
                                            new Assert\Type(["string"])
                                        ])
                                    ]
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
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        $params = $input->getParameter("params");

        if (isset($params["q"])) {
            // Before "БЕЛИКОВ ДЕН" after "+БЕЛИКОВ* +ДЕН*"
            $worlds = preg_split("/\s+/s", $params["q"]);
            $worlds = array_map(function (string $s) {
                return "+" . trim($s) . "*";
            }, $worlds);

            $params["q"] = join(" ", $worlds);
        }

        if (isset($params["contact_created_at"])) {
            $params["contact_created_at"] = Helper::unixtimeToDatePeriod($params["contact_created_at"]);
        }

        if (isset($params["tag_ids"])) {
            $params["tag_ids"] = Functions::explode(",", $params["tag_ids"], PHP_INT_MAX, ["trim", "intval"]);
        }

        if (isset($params["status_ids"])) {
            $params["status_ids"] = Functions::explode(",", $params["status_ids"], PHP_INT_MAX, ["trim", "intval"]);
        }

        if (isset($params["timezone"])) {
            // TODO: Нахуя
            $params["timezone"] = Functions::explode(",", $params["timezone"], PHP_INT_MAX, ["trim"]);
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
