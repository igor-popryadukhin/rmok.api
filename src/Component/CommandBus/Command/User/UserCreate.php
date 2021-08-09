<?php

namespace Src\Component\CommandBus\Command\User;
use Doctrine\DBAL\Exception\DriverException;
use Exception;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\DBAL\UserStatusType;
use Src\Entity as Entity;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\InternalServerError;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Создаёт нового пользователя.
 *
 * UserCreate
 */
class UserCreate extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws InternalServerError
     * @throws ConflictException
     */
    public function handle(InputInterface $input): JsonResponse
    {
        $newUser = new Entity\User();
        $newUser->setLogin($input->getParameter("login"));
        $newUser->setPassword(password_hash($input->getParameter("password"), PASSWORD_BCRYPT));
        $newUser->setFirstName($input->getParameter("first_name"));
        $newUser->setLastName($input->getParameter("last_name"));
        $newUser->setMiddleName($input->getParameter("middle_name"));
        $newUser->setEmail($input->getParameter("email"));
        $newUser->setPhone($input->getParameter("phone"));
        $newUser->setStatus(UserStatusType::DO_NOT_DISTURB);
        $newUser->setOrganization($this->getUser()->getOrganization());

        // Расписание по умолчанию Пн-Пт с 10:00 по 19:00
        $newUser->setSchedule(json_decode('[{"day": 1, "time": "10:00"}, {"day": 1, "time": "11:00"}, {"day": 1, "time": "12:00"}, {"day": 1, "time": "13:00"}, {"day": 1, "time": "14:00"}, {"day": 1, "time": "15:00"}, {"day": 1, "time": "16:00"}, {"day": 1, "time": "17:00"}, {"day": 1, "time": "18:00"}, {"day": 1, "time": "19:00"}, {"day": 2, "time": "10:00"}, {"day": 2, "time": "11:00"}, {"day": 2, "time": "12:00"}, {"day": 2, "time": "13:00"}, {"day": 2, "time": "14:00"}, {"day": 2, "time": "15:00"}, {"day": 2, "time": "16:00"}, {"day": 2, "time": "17:00"}, {"day": 2, "time": "18:00"}, {"day": 2, "time": "19:00"}, {"day": 3, "time": "10:00"}, {"day": 3, "time": "11:00"}, {"day": 3, "time": "12:00"}, {"day": 3, "time": "13:00"}, {"day": 3, "time": "14:00"}, {"day": 3, "time": "15:00"}, {"day": 3, "time": "16:00"}, {"day": 3, "time": "17:00"}, {"day": 3, "time": "18:00"}, {"day": 3, "time": "19:00"}, {"day": 4, "time": "10:00"}, {"day": 4, "time": "11:00"}, {"day": 4, "time": "12:00"}, {"day": 4, "time": "13:00"}, {"day": 4, "time": "14:00"}, {"day": 4, "time": "15:00"}, {"day": 4, "time": "16:00"}, {"day": 4, "time": "17:00"}, {"day": 4, "time": "18:00"}, {"day": 4, "time": "19:00"}, {"day": 5, "time": "10:00"}, {"day": 5, "time": "11:00"}, {"day": 5, "time": "12:00"}, {"day": 5, "time": "13:00"}, {"day": 5, "time": "14:00"}, {"day": 5, "time": "15:00"}, {"day": 5, "time": "16:00"}, {"day": 5, "time": "17:00"}, {"day": 5, "time": "18:00"}, {"day": 5, "time": "19:00"}]'));
        
        // Группа
        if ($input->hasParameter("group_id")) {
            $userGroup = $this->getRepository(Entity\UserGroup::class)->find($input->getParameter("group_id"));

            if (!$userGroup instanceof Entity\UserGroup) {
                throw new InternalServerError("The selected group is not available");
            }

            $newUser->setGroup($userGroup);
        }

        // Роль
        if ($input->hasParameter("role")) {
            $role = $this->getRepository(Entity\UserRole::class)->findOneBy(["value" => $input->getParameter("role")]);

            if (!$role instanceof Entity\UserRole) {
                throw new InternalServerError("Role unavailable");
            }

            $newUser->setRole($role);
        }

        try {
            $this->getEntityManager()->persist($newUser);
            $this->getEntityManager()->flush();
        } catch (Exception $exception) {
            if ($exception instanceof DriverException) {
                if ($exception->getErrorCode() == 1062) {
                    throw new ConflictException("The user already exists.");
                }
            }

            throw $exception;
        }
        

        return $this->json([
            "id" => $newUser->getId()
        ], 201);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     * @return ConstraintViolationListInterface
     */
    public function validate(InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "first_name" => [
                        new Assert\Optional([
                            new Assert\NotBlank(),
                            new Assert\Length(["min" => 1, "max" => 255])
                        ])
                    ],
                    "last_name" => [
                        new Assert\Optional([
                            new Assert\NotBlank(),
                            new Assert\Length(["min" => 1, "max" => 255])
                        ])
                    ],
                    "middle_name" => [
                        new Assert\Optional([
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "login" => [
                        new Assert\Required(),
                        new Assert\Length(["max" => 255])
                    ],
                    "password" => [
                        new Assert\Required()
                    ],
                    "project_ids" => [
                        new Assert\Optional([
                            new Assert\Type("array")
                        ])
                    ],
                    "group_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "country_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "phone" => [
                        new Assert\Optional([])
                    ],
                    "email" => [
                        new Assert\Optional([
                            new Assert\Email()
                        ])
                    ],
                    "role" => [
                        new Assert\Optional([
                            new Assert\Choice(["choices" => [
                                "ROLE_ADMIN",
                                "ROLE_RCC",
                                "ROLE_TEAM_LEADER",
                                "ROLE_HEAD_OF_DEPARTMENT",
                                "ROLE_PROJECT_TEAM_LEADER",
                                "ROLE_OPERATOR",
                            ], "multiple" => false])
                        ])
                    ]
                ])
            );
    }
}