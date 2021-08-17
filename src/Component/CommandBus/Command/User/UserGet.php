<?php

namespace Src\Component\CommandBus\Command\User;
use Src\Classes\Functions;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\DTO\ParamsGetUsers;
use Src\Entity as Entity;
use Src\Repository\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 *
 * UserCreate
 */
class UserGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle, CommandBusValidator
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

        if ($input->hasParameter("fields")) {
            $input->setParameter("fields", Functions::explode(",", $input->getParameter("fields"), 1000, ["trim"]));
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
        /** @var UserRepository $userRepository */
        $userRepository = $this->getRepository(Entity\User::class);

        if ($input->hasParameter("target_users")) {
            // Если хотим загрузить только выбранных пользователей
            $usersResult = $userRepository->findUsersByIds($input->getParameter("target_users"));
        } else {

            $usersResult = $userRepository->getUsers(new ParamsGetUsers([
                "q" => $input->getParameter("q", ""),
                "user_group_id" => $input->getParameter("user_group_id", 0),
                "project_id" => $input->getParameter("project_id", 0)
            ]));
        }

        $usersResult->getQuery()->setFirstResult($input->getParameter("offset", 0));
        $usersResult->getQuery()->setMaxResults($input->getParameter("count", 100));

        $usersNormalized = $this->normalizer->normalize($usersResult->getQuery()->getResult());

        return $this->json([
            "meta" => [
                "type" => gettype($usersNormalized),
                "count" => $usersResult->count()
            ],
            "data" => $usersNormalized
        ]);
    }


    /**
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
                        "q" => [
                            new Assert\Optional([
                                new Assert\Type("string"),
                            ])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ])
                        ],
                        "user_group_id" => [
                            new Assert\Optional([
                                new Assert\Positive(),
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
                    ]
                ])
            );
    }
}