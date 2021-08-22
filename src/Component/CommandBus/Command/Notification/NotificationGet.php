<?php

namespace Src\Component\CommandBus\Command\Notification;

use Exception;
use libphonenumber\PhoneNumberUtil;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Repository\NotificationRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Возвращает список оповещений текущего пользователя.
 */
class NotificationGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle
{

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     */
    public function beforeHandle(InputInterface $input)
    {
        // Только свои нотификации.
        $this->getEntityManager()->getFilters()
            ->enable("owner")
            ->setParameter("owner_id", $this->getUser()->getId());
    }


    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input): JsonResponse
    {
        /** @var NotificationRepository $notificationRepository */
        $notificationRepository = $this->getRepository(Entity\Notification::class);

        $notifications = $notificationRepository
            ->findBy(
                [],
                null,
                $input->getParameter("count", 50),
                $input->getParameter("offset", 0));

        $notificationsNormalized = $this->normalizer->normalize($notifications);

        return $this->json([
            "meta" => [
                "count" => $notificationRepository->count([])
            ],

            "data" => $notificationsNormalized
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
                        "call_up" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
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