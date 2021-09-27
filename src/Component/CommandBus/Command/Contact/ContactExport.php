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
use Src\Message\ExportContact;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;


/**
 *
 */
class ContactExport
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
                        "order_by" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "order_direction" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "timezone" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "format" => [
                            new Assert\Required(),
                            new Assert\Choice([
                                "choices" => ["xls", "xlsx", "ods", "csv", "html", "tcpdf", "dompdf", "mpdf"],
                                "multiple" => false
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
        if ($input->hasParameter("q")) {
            // Before "БЕЛИКОВ ДЕН" after "+БЕЛИКОВ* +ДЕН*"
            $worlds = preg_split("/\s+/s", $input->getParameter("q"));
            $worlds = array_map(function (string $s) {
                return "+" . trim($s) . "*";
            }, $worlds);
            $input->setParameter("q", join(" ", $worlds));
        }

        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }

        if ($input->hasParameter("tag_ids")) {
            $input->setParameter("tag_ids", Functions::explode(",", $input->getParameter("tag_ids"), PHP_INT_MAX, ["trim", "intval"]));
        }

        if ($input->hasParameter("status_ids")) {
            $input->setParameter("status_ids", Functions::explode(",", $input->getParameter("status_ids"), PHP_INT_MAX, ["trim", "intval"]));
        }

        if ($input->hasParameter("timezone")) {
            $input->setParameter("timezone", Functions::explode(",", $input->getParameter("timezone"), PHP_INT_MAX, ["trim"]));
        }

        if ($input->hasParameter("calling")) {
            switch ($input->getParameter("calling")) {
                case "yes":
                    $input->setParameter("calling", true);
                    break;
                case "no":
                    $input->setParameter("calling", false);
            }
        }
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $message = new ExportContact(
            $this->paramsCasting($input),                       // параметры запроса в базу данных.
            $this->getUser()->getId(),                          // Пользователь от имени которого запускается задача.
            $input->getParameter("format", "xlsx")  // Формат
        );

        $this->messageBus->dispatch($message);
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return array
     */
    private function paramsCasting(InputInterface $input): array
    {
        $params = [];

        if ($input->hasParameter("ids")) {
            return $params["ids"] = $input->getParameter("ids");
        }

        if ($input->hasParameter("owner_id")) {
            $params["owner_id"] = $input->getParameter("owner_id");
        }

        if ($input->hasParameter("project_id")) {
            $params["project_id"] = $input->getParameter("project_id");
        }

        if ($input->hasParameter("user_group_id")) {
            $params["user_group_id"] = $input->getParameter("user_group_id");
        }

        if ($input->hasParameter("q")) {
            $params["q"] = $input->getParameter("q");
        }

        if ($input->hasParameter("task")) {
            $params["task"] = $input->getParameter("task");
        }

        if ($input->hasParameter("calling")) {
            $params["calling"] = $input->getParameter("calling");
        }

        if ($input->hasParameter("last_call_at")) {
            $params["last_call_at"] = $input->getParameter("last_call_at");
        }

        if ($input->hasParameter("contact_created_at")) {
            $params["contact_created_at"] = $input->getParameter("contact_created_at");
        }

        if ($input->hasParameter("tag_ids")) {
            $params["tag_ids"] = $input->getParameter("tag_ids");
        }

        if ($input->hasParameter("status_ids")) {
            $params["status_ids"] = $input->getParameter("status_ids");
        }

        if ($input->hasParameter("timezone")) {
            $params["timezone"] = $input->getParameter("timezone");
        }

        if ($input->hasParameter("order_by")) {
            $params["order_by"] = $input->getParameter("order_by");
        }

        if ($input->hasParameter("order_direction")) {
            $params["order_direction"] = $input->getParameter("order_direction");
        }

        return $params;
    }
}
