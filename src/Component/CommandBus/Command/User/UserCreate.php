<?php

namespace App\Component\CommandBus\Command\User;

use Doctrine\DBAL\Exception\DriverException;
use Exception;
use libphonenumber\{PhoneNumberFormat, PhoneNumberUtil};
use App\Assert as CustomAssert;
use App\Component\CommandBus\{AbstractCommand,
    CommandBusHandleInterface,
    CommandBusValidator,
    Input\InputInterface,
    Output\OutputInterface};
use App\DBAL\UserStatusType;
use App\Entity as Entity;
use App\Exception\Http\{ConflictException, InternalServerError};
use Symfony\Component\Validator\{Constraints as Assert,
    ConstraintViolationListInterface,
    Context\ExecutionContextInterface};

/**
 * Создаёт нового пользователя.
 *
 * UserCreate
 */
class UserCreate extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Doctrine\DBAL\Exception\DriverException
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $newUser = new Entity\User();
        $newUser->setLogin($input->getParameter("login"));
        $newUser->setPassword(password_hash($input->getParameter("password"), PASSWORD_BCRYPT));
        $newUser->setFirstName($input->getParameter("first_name"));
        $newUser->setLastName($input->getParameter("last_name"));
        $newUser->setMiddleName($input->getParameter("middle_name"));
        $newUser->setEmail($input->getParameter("email"));
        $newUser->setPhone($this->phoneNumberNormalize($input->getParameter("phone")));
        $newUser->setStatus(UserStatusType::COFFEE_BREAK);
        $newUser->setOrganization($this->getUser()->getOrganization());

        // Расписание по умолчанию Пн-Пт с 10:00 по 19:00
        $newUser->setSchedule(json_decode('[{"day": 1, "time": "10:00"}, {"day": 1, "time": "11:00"}, {"day": 1, "time": "12:00"}, {"day": 1, "time": "13:00"}, {"day": 1, "time": "14:00"}, {"day": 1, "time": "15:00"}, {"day": 1, "time": "16:00"}, {"day": 1, "time": "17:00"}, {"day": 1, "time": "18:00"}, {"day": 1, "time": "19:00"}, {"day": 2, "time": "10:00"}, {"day": 2, "time": "11:00"}, {"day": 2, "time": "12:00"}, {"day": 2, "time": "13:00"}, {"day": 2, "time": "14:00"}, {"day": 2, "time": "15:00"}, {"day": 2, "time": "16:00"}, {"day": 2, "time": "17:00"}, {"day": 2, "time": "18:00"}, {"day": 2, "time": "19:00"}, {"day": 3, "time": "10:00"}, {"day": 3, "time": "11:00"}, {"day": 3, "time": "12:00"}, {"day": 3, "time": "13:00"}, {"day": 3, "time": "14:00"}, {"day": 3, "time": "15:00"}, {"day": 3, "time": "16:00"}, {"day": 3, "time": "17:00"}, {"day": 3, "time": "18:00"}, {"day": 3, "time": "19:00"}, {"day": 4, "time": "10:00"}, {"day": 4, "time": "11:00"}, {"day": 4, "time": "12:00"}, {"day": 4, "time": "13:00"}, {"day": 4, "time": "14:00"}, {"day": 4, "time": "15:00"}, {"day": 4, "time": "16:00"}, {"day": 4, "time": "17:00"}, {"day": 4, "time": "18:00"}, {"day": 4, "time": "19:00"}, {"day": 5, "time": "10:00"}, {"day": 5, "time": "11:00"}, {"day": 5, "time": "12:00"}, {"day": 5, "time": "13:00"}, {"day": 5, "time": "14:00"}, {"day": 5, "time": "15:00"}, {"day": 5, "time": "16:00"}, {"day": 5, "time": "17:00"}, {"day": 5, "time": "18:00"}, {"day": 5, "time": "19:00"}]'));
        
        // Группа
        if ($input->hasParameter("group_id")) {
            $userGroup = $this->getRepository(Entity\UserGroup::class)
                ->find($input->getParameter("group_id"));

            if (!$userGroup instanceof Entity\UserGroup) {
                throw new InternalServerError("The selected group is not available");
            }

            $newUser->setGroup($userGroup);
        }

        // Страна
        if ($input->hasParameter("country_id")) {
            $country = $this->getRepository(Entity\Country::class)
                ->find($input->getParameter("country_id"));

            if (!$country instanceof Entity\Country) {
                throw new InternalServerError("The selected country is not available");
            }

            $newUser->setCountry($country);
        }

        // Роль
        $role = $this->getRepository(Entity\UserRole::class)
            ->find($input->getParameter("role_id"));

        if (!$role instanceof Entity\UserRole) {
            throw new InternalServerError("Role unavailable");
        }

        $newUser->setRole($role);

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

        $output->write([
            "id" => $newUser->getId()
        ]);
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
                            new Assert\NotBlank(["message" => "Please enter your name"]),
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "last_name" => [
                        new Assert\Optional([
                            new Assert\NotBlank(["message" => "Please enter your last name"]),
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "middle_name" => [
                        new Assert\Optional([
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "login" => [
                        new Assert\Optional([
                            new Assert\NotBlank(["message" => "Come up with a username"]),
                            new Assert\Length(["max" => 255]),
                            new Assert\Regex("/^[A-z0-9-_.@]+$/"),
                            new Assert\Callback([
                                "callback" => [$this, "uniqueLogin"]
                            ])
                        ])
                    ],
                    "password" => [
                        new Assert\Optional([
                            new Assert\NotBlank(),
                            new Assert\NotCompromisedPassword()
                        ])
                    ],
                    "role_id" => [
                        new Assert\NotBlank(),
                        new Assert\Positive()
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
                        new Assert\Optional([
                            new CustomAssert\PhoneNumber(),
                            new Assert\Callback([
                                "callback" => [$this, "uniquePhone"]
                            ])
                        ])
                    ],
                    "email" => [
                        new Assert\Optional([
                            new Assert\Email(),
                            new Assert\Callback([
                                "callback" => [$this, "uniqueEmail"]
                            ])
                        ])
                    ],
                ])
            );
    }

    /**
     * @param                                                                $value
     * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
     */
    public function uniqueLogin($value, ExecutionContextInterface $context)
    {

        $found = $this->getEntityManager()
                ->getRepository(Entity\User::class)
                ->count([
                    "login" => $value
                ]) > 0;

        if ($found) {
            $context
                ->buildViolation("Sorry, but this login is already taken")
                ->addViolation();
        }
    }

    /**
     * @param                                                                $value
     * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
     *
     * @return void
     */
    public function uniqueEmail($value, ExecutionContextInterface $context)
    {
        $found = $this->getEntityManager()
                ->getRepository(Entity\User::class)
                ->count([
                    "email" => $value
                ]) > 0;

        if ($found) {
            $context
                ->buildViolation("Sorry, but this email is already taken")
                ->addViolation();
        }
    }

    /**
     * @param                                                                $value
     * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
     *
     * @return void
     */
    public function uniquePhone($value, ExecutionContextInterface $context)
    {

        $found = $this->getEntityManager()
                ->getRepository(Entity\User::class)
                ->count([
                    "phone" => $value
                ]) > 0;

        if ($found) {
            $context
                ->buildViolation("Sorry, but this phone number is already taken")
                ->addViolation();
        }
    }

    /**
     * @param string|null $number
     *
     * @return string|null
     * @throws \libphonenumber\NumberParseException
     */
    private function phoneNumberNormalize(string|null $number): string|null
    {
        if (is_null($number)) {
            return null;
        }

        $phoneNumberUtil = PhoneNumberUtil::getInstance();
        $phoneNumber = $phoneNumberUtil->parse($number);
        return $phoneNumberUtil->format($phoneNumber, PhoneNumberFormat::E164);
    }
}