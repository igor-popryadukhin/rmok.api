<?php

namespace Src\Component\CommandBus\Command\User;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Security\Voter\UserVoter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;

/**
 *
 *
 * UserCreate
 */
class UserGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle
{
    /**
     * @param InputInterface $input
     *
     * @return void
     */
    public function beforeHandle(InputInterface $input)
    {
        // TODO: Проверить и изменить входящие параметры в зависимости от разрешений
//        if (!$this->isGranted("role.edit")) {
//            $input->getParameter("group_id", -1);
//        }

//        if ($this->getUser()->getGroup() instanceof UserGroup) {
//            $input->getParameter("group_id", $this->getUser()->getGroup()->getId());
//        }
    }

    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input): JsonResponse
    {

        $userRepository = $this->getRepository(Entity\User::class);

        if ($input->hasParameter("target_users")) {
            // Если хотим загрузить только выбранных пользователей
            $users = $userRepository->findUsersByIds($input->getParameter("target_users"));
        } else {

            $order_by = [];
            // параметры сортировки
            if ($input->hasParameter("order_by")) {
                foreach ((array)$input->getParameter("order_by", []) as $orderBy => $value) {
                    switch ($orderBy) {
                        // Сортировка по имени пользователя.
                        case "name":
                        {
                            $order_by["u.last_name"] = strtoupper($value);
                            $order_by["u.first_name"] = strtoupper($value);
                            break;
                        }
                        // Сортировка по названию проекта.
                        case "project":
                        {
                            $order_by["project.name"] = strtoupper($value);
                            break;
                        }
                        // Сортировка по названию группы.
                        case "group":
                        {
                            $order_by["group.name"] = strtoupper($value);
                            break;
                        }
                        // Сортировка по названию роли.
                        case "role":
                        {
                            $order_by["role.name"] = strtoupper($value);
                            break;
                        }
                        // Сортировка по дате регистрации.
                        case "registration_date":
                        {
                            $order_by["u.created_at"] = strtoupper($value);
                            break;
                        }
                    }
                }
            }

            $users = $userRepository->findUsers([
                "q" => $input->getParameter("q", ""),
                "group_id" => $input->getParameter("group_id", 0),
                "project_id" => $input->getParameter("project_id", 0),
                "roles" => [],
                "order_by" => $order_by,
                "offset" => $input->getParameter("offset", 0),
                "count" => $input->getParameter("count", 100),
            ]);
        }

        $fields = $input->getParameter("props", []);
        $fields[] = "role";

        $usersNormalized = $this->normalizer->normalize($users->getQuery()->getResult(), "json", [
            ...$fields
        ]);

        return $this->json([
            "meta" => [
                "type" => gettype($usersNormalized),
                "count" => $users->count()
            ],
            "data" => $usersNormalized
        ]);
    }

//    /**
//     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
//     *
//     * @param InputInterface $input
//     * @return ConstraintViolationListInterface
//     */
//    public function validate(InputInterface $input): ConstraintViolationListInterface
//    {
//        return $this->validator->validate($input->getParameters(), new Assert\Collection());
//    }

}