<?php

namespace Src\Component\CommandBus\Command\Contact;

use Exception;
use libphonenumber\PhoneNumberUtil;
use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\ConflictException;
use Src\Repository\ContactRepository;
use Src\Security\Voter\ContactVoter;
use Src\Service\LibPhoneNumber;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class ContactGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    private LibPhoneNumber $libPhoneNumber;

    /**
     * @param LibPhoneNumber $libPhoneNumber
     */
    public function __construct(LibPhoneNumber $libPhoneNumber)
    {
        $this->libPhoneNumber = $libPhoneNumber;
    }

    /**
     * @param InputInterface $input
     *
     * @return void
     * @throws ConflictException
     * @throws Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }

        if ($input->hasParameter("tag_ids")) {
            $input->setParameter("tag_ids", Functions::explode(",", $input->getParameter("tag_ids"), PHP_INT_MAX, ["trim", "intval"]));
        }

        if ($input->hasParameter("status_ids")) {
            $input->setParameter("status_ids", Functions::explode(",", $input->getParameter("status_ids"), PHP_INT_MAX, ["trim", "intval"]));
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

        if ($input->hasParameter("order_by") && $input->hasParameter("order_direction")) {
            $sort = "";
            switch ($input->getParameter("order_by")) {
                // Сортировка по имени контакта
                case "by_name":
                {
                    $sort = "full_name";
                    break;
                }
                // Сортировка по дате последнего звонка
                case "by_last_call_at": {
                    $sort = "c.last_call_at";
                    break;
                }
                // Сортировка по дате создания контакта
                case "by_created_at": {
                    $sort = "c.created_at";
                    break;
                }
                // Сортировка по проектам
                case "by_project": {
                    $sort = "project_id";
                    break;
                }
            }
            $input->setParameter("order_by", [
                $sort => $input->getParameter("order_direction")
            ]);
        }

        if (!$this->isGranted(ContactVoter::SEE_ALL_CONTACTS)) {
            $project = $this->getUser()->getProject();

            if (!$project instanceof Entity\Project) {
                throw new ConflictException("Проект не установлен");
            }

            $input->setParameter("project_ids", [$project->getId()]);
        }
    }

    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input): JsonResponse
    {
        /** @var ContactRepository $contactRepository */
        $contactRepository = $this->getRepository(Entity\Contact::class);

        $params = [];
        $params["owner_id"] = $input->getParameter("owner_id", 0);
        $params["project_id"] = $input->getParameter("project_id", 0);
        $params["group_id"] = $input->getParameter("group_id", 0);
        $params["q"] = $input->getParameter("q");
        $params["task"] = $input->getParameter("task");
        $params["calling"] = $input->getParameter("calling");
        $params["last_call_at"] = $input->getParameter("last_call_at");
        $params["created_at"] = $input->getParameter("contact_created_at");
        $params["tag_ids"] = $input->getParameter("tag_ids", []);
        $params["status_ids"] = $input->getParameter("status_ids", []);
        $params["offset"] = $input->getParameter("offset", 0);
        $params["count"] = $input->getParameter("count", 100);
        $params["order_by"] = $input->getParameter("order_by", []);

        $contacts = $contactRepository->findContacts($params);

        // Дополнительные поля в Response
        $fields = Functions::explode(",", $input->getParameter("fields", ""), PHP_INT_MAX, 'trim');
        $fields[] = 'last_status';
        $contactsNormalized = $this->normalizer->normalize($contacts->getQuery()->getResult(), null, [
            ...$fields
        ]);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contacts->count()
            ],
            "data" => $contactsNormalized
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return mixed
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "owner_id" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "group_id" => [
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
                                new Assert\Type(["string"])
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
                                new Assert\Type(["string"])
                            ])
                        ],
                        "order_direction" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                    ]
                ])
            );
    }

    /**
     *
     */
    public function finallyHandle ()
    {
        // Метод будет вызван после выполнения handle функции
    }

    /**
     * @param string $text
     * @param string $defaultRegion
     *
     * @return bool
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = "RU"): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}