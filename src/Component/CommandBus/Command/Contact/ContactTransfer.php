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
use Src\Message\TransferContacts;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Передача контактов пользователям.
 */
class ContactTransfer
    extends AbstractCommand
    implements CommandBusBeforeHandle, CommandBusHandleInterface, CommandBusValidator
{
    private MessageBusInterface $messageBus;

    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "params" => [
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
                                    "timezone" => [
                                        new Assert\Optional([
                                            new Assert\Type(["string"])
                                        ])
                                    ]
                                ]
                            ])
                        ],
                        "user_ids" => [
                            new Assert\Type(["array"])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero()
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
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        // Передача контакта(ов) пользователю(ям).
        $message = new TransferContacts(
            $input->getParameter("params"),
            $input->getParameter("user_ids"),
            $this->getUser()->getId()
        );

        // Опционально установить новую дату создания контакта.
        $message->setProjectId($input->getParameter("project_id", 0));

        $this->messageBus->dispatch($message);
    }
}
