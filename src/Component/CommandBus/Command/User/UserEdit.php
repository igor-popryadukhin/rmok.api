<?php

namespace Src\Component\CommandBus\Command\User;
use DateTimeZone;
use Doctrine\DBAL\Exception\DriverException;
use Exception;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\InternalServerError;
use Src\Exception\Http\NotFoundException;
use Src\Message\SSENotification;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Редактирует информацию пользователя.
 *
 * UserEdit
 */
class UserEdit extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @var \Symfony\Component\Messenger\MessageBusInterface
     */
    private MessageBusInterface $messageBus;

    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Doctrine\DBAL\Exception\DriverException
     * @throws \Src\Exception\Http\ConflictException
     * @throws \Src\Exception\Http\InternalServerError
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $userRepository = $this->getRepository(Entity\User::class);

        $targetUser = $userRepository->find($input->getParameter("user_id"));

        if (!$targetUser instanceof Entity\User) {
            throw new NotFoundException("User not found.");
        }

        $targetUser->setLogin($input->getParameter("login", $targetUser->getLogin()));

        if ($input->hasParameter("password")) {
            $targetUser->setPassword(password_hash($input->getParameter("password"), PASSWORD_BCRYPT));
        }

        $targetUser->setFirstName($input->getParameter("first_name", $targetUser->getFirstName()));
        $targetUser->setLastName($input->getParameter("last_name", $targetUser->getLastName()));
        $targetUser->setMiddleName($input->getParameter("middle_name", $targetUser->getMiddleName()));
        $targetUser->setEmail($input->getParameter("email", $targetUser->getEmail()));
        $targetUser->setPhone($input->getParameter("phone", $targetUser->getPhone()));
        $targetUser->setTimezone(new DateTimeZone($input->getParameter("tz", "Europe/Moscow")));

        // идентификатор страны пользователя.
        if ($input->hasParameter("country_id")) {
            $country = $this->getRepository(Entity\Country::class)->find(($input->getParameter("country_id")));

            if (!$country instanceof Entity\Country) {
                throw new InternalServerError("Country unavailable");
            }

            $targetUser->setCountry($country);
        }


        // Role
        if ($input->hasParameter("role_id")) {
            $role = $this->getRepository(Entity\UserRole::class)->find($input->getParameter("role_id"));

            if (!$role instanceof Entity\UserRole) {
                throw new InternalServerError("Role unavailable");
            }

            $targetUser->setRole($role);
        }

        // Группа
        if ($input->hasParameter("group_id")) {
            $group = $this->getRepository(Entity\UserGroup::class)->find($input->getParameter("group_id"));
            $targetUser->setGroup($group);
        }

        // Страна
        if ($input->hasParameter("country_id")) {
            $country = $this->getRepository(Entity\Country::class)->find($input->getParameter("country_id"));
            $targetUser->setCountry($country);
        }

        // PBX Config
        if ($input->hasParameter("pbx_config")) {
            $config = $input->getParameter("pbx_config");

            $PBXConfig = $targetUser->getPbxConfig() ?? new Entity\UserPBXConfig();
            $PBXConfig->setDisplayName($config["display_name"]);
            $PBXConfig->setLogin($config["login"]);
            $PBXConfig->setPassword($config["password"]);
            $PBXConfig->setServer($config["server"]);
            $PBXConfig->setPort($config["port"]);
            $PBXConfig->setUser($targetUser);

            $targetUser->setPbxConfig($PBXConfig);
        }

        try {
            $this->getEntityManager()->flush();

            $this->messageBus->dispatch(new SSENotification("profile-changed", [], $targetUser->getId()));
        } catch (Exception $exception) {
            if ($exception instanceof DriverException) {
                if ($exception->getErrorCode() == 1062) {
                    throw new ConflictException("The user already exists.");
                }
            }

            throw $exception;
        }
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
                    "user_id" => [
                        new Assert\Required(),
                        new Assert\Positive()
                    ],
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
                        new Assert\Optional([
                            new Assert\Length(["max" => 255])
                        ])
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
                    "role_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "pbx_config" => [
                        new Assert\Optional([
                            new Assert\Collection([
                                "display_name" => [
                                    new Assert\Optional([
                                        new Assert\Length(["max" => 10])
                                    ])
                                ],

                                "login" => [
                                    new Assert\Required(),
                                    new Assert\Length(["max" => 255])
                                ],

                                "password" => [
                                    new Assert\Optional([
                                        new Assert\Length(["max" => 255])
                                    ])
                                ],

                                "server" => [
                                    new Assert\Required()
                                ],

                                "port" => [
                                    new Assert\Required(),
                                    new Assert\Positive()
                                ]
                            ])
                        ])
                    ],
                    "tz" => [
                        new Assert\Optional([
                            new Assert\Choice([
                                "multiple" => false,
                                "choices" => DateTimeZone::listIdentifiers()
                            ])
                        ])
                    ],
                ])
            );
    }
}