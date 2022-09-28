<?php

namespace App\Component\CommandBus\Command\User;

use App\Assert as CustomAssert;
use App\Component\CommandBus;
use App\DBAL\UserStatusType;
use App\Entity;
use App\Entity\UserGroup;
use App\Exception\Http\ConflictException;
use App\Exception\Http\InternalServerError;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Exception\DriverException;
use Exception;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Создаёт нового пользователя.
 *
 * UserCreate
 */
class UserCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'first_name' => [
                        new Assert\Optional([
                            new Assert\NotBlank(['message' => 'Please enter your name']),
                            new Assert\Length(['max' => 255]),
                        ]),
                    ],

                    'last_name' => [
                        new Assert\Optional([
                            new Assert\NotBlank(['message' => 'Please enter your last name']),
                            new Assert\Length(['max' => 255]),
                        ]),
                    ],

                    'middle_name' => [
                        new Assert\Optional([
                            new Assert\Length(['max' => 255]),
                        ]),
                    ],

                    'login' => [
                        new Assert\Optional([
                            new Assert\NotBlank(['message' => 'Come up with a login']),
                            new Assert\Length(['max' => 255]),
                            new Assert\Regex('/^[A-z0-9-_.@]+$/'),
                        ]),
                    ],

                    'password' => [
                        new Assert\Optional([
                            new Assert\NotBlank(),
                            new Assert\NotCompromisedPassword(),
                        ]),
                    ],

                    'role' => [
                        new Assert\Required(),
                        new Assert\Choice([
                            'choices' => [
                                'ROLE_ADMIN',
                                'ROLE_CCM',
                                'ROLE_TEAM_LEADER',
                                'ROLE_OPERATOR',
                            ],
                        ]),
                    ],

                    'group_ids' => [
                        new Assert\Optional([
                            new Assert\Type('array'),
                        ]),
                    ],

                    'country_id' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],

                    'phone' => [
                        new Assert\Optional([
                            new CustomAssert\PhoneNumber(),
                        ]),
                    ],

                    'email' => [
                        new Assert\Optional([
                            new Assert\Email(),
                        ]),
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $newUser = new Entity\User(
            organization: $this->getUser()->getOrganization()
        );
        $newUser->setLogin($input->getParameter('login'));
        $newUser->setPassword(password_hash($input->getParameter('password'), PASSWORD_BCRYPT));
        $newUser->setFirstName($input->getParameter('first_name'));
        $newUser->setLastName($input->getParameter('last_name'));
        $newUser->setMiddleName($input->getParameter('middle_name'));
        $newUser->setEmail($input->getParameter('email'));
        $newUser->setPhone($this->phoneNumberNormalize($input->getParameter('phone')));
        $newUser->setStatus(UserStatusType::AWAY);

        // Расписание по умолчанию Пн-Пт с 10:00 по 19:00
        $newUser->setSchedule(json_decode('[{"day": 1, "time": "10:00"}, {"day": 1, "time": "11:00"}, {"day": 1, "time": "12:00"}, {"day": 1, "time": "13:00"}, {"day": 1, "time": "14:00"}, {"day": 1, "time": "15:00"}, {"day": 1, "time": "16:00"}, {"day": 1, "time": "17:00"}, {"day": 1, "time": "18:00"}, {"day": 1, "time": "19:00"}, {"day": 2, "time": "10:00"}, {"day": 2, "time": "11:00"}, {"day": 2, "time": "12:00"}, {"day": 2, "time": "13:00"}, {"day": 2, "time": "14:00"}, {"day": 2, "time": "15:00"}, {"day": 2, "time": "16:00"}, {"day": 2, "time": "17:00"}, {"day": 2, "time": "18:00"}, {"day": 2, "time": "19:00"}, {"day": 3, "time": "10:00"}, {"day": 3, "time": "11:00"}, {"day": 3, "time": "12:00"}, {"day": 3, "time": "13:00"}, {"day": 3, "time": "14:00"}, {"day": 3, "time": "15:00"}, {"day": 3, "time": "16:00"}, {"day": 3, "time": "17:00"}, {"day": 3, "time": "18:00"}, {"day": 3, "time": "19:00"}, {"day": 4, "time": "10:00"}, {"day": 4, "time": "11:00"}, {"day": 4, "time": "12:00"}, {"day": 4, "time": "13:00"}, {"day": 4, "time": "14:00"}, {"day": 4, "time": "15:00"}, {"day": 4, "time": "16:00"}, {"day": 4, "time": "17:00"}, {"day": 4, "time": "18:00"}, {"day": 4, "time": "19:00"}, {"day": 5, "time": "10:00"}, {"day": 5, "time": "11:00"}, {"day": 5, "time": "12:00"}, {"day": 5, "time": "13:00"}, {"day": 5, "time": "14:00"}, {"day": 5, "time": "15:00"}, {"day": 5, "time": "16:00"}, {"day": 5, "time": "17:00"}, {"day": 5, "time": "18:00"}, {"day": 5, "time": "19:00"}]'));

        // Группа
        if ($input->hasParameter('group_ids')) {
            $groupCollection = new ArrayCollection($this->getRepository(UserGroup::class)
                ->findBy([
                    'id' => $input->getParameter('group_ids'),
                ]));

            /**
             * Создаю новые связи групп с пользователем
             *
             * @var UserGroup $group
             */
            foreach ($groupCollection as $group) {
                if (!$newUser->getGroups()->contains($group)) {
                    $group->getUsers()->add($newUser);
                    $newUser->getGroups()->add($group);
                }
            }
        }

        // Страна
        if ($input->hasParameter('country_id')) {
            $country = $this->getRepository(Entity\Country::class)
                ->find($input->getParameter('country_id'));

            if (is_null($country)) {
                throw new InternalServerError('The selected country is not available');
            }

            $newUser->setCountry($country);
        }

        // Роль
        $newUser->setRoles([$input->getParameter('role')]);

        try {
            $this->getEntityManager()->persist($newUser);
            $this->getEntityManager()->flush();
        } catch (Exception $exception) {
            if ($exception instanceof DriverException) {
                if (1062 == $exception->getErrorCode()) {
                    throw new ConflictException('The user already exists.');
                }
            }

            throw $exception;
        }

        $output->write([
            'id' => $newUser->getId(),
        ]);
    }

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
