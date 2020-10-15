<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Security\Voter\ContactVoter;
use App\Security\Voter\UserVoter;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Class UserFixtures
 * @package App\DataFixtures
 */
class UserFixtures extends Fixture implements DependentFixtureInterface
{
    static public array $users = [
        [
            "reference" => "user_1",
            "login" => "admin",
            "password" => "Q1d0Ks27x7Gl",
            "first_name" => "Игорь",
            "last_name" => "Попрядухин",
            "middle_name" => "Игоревич",
            "email" => "support@rmok.ru",
            "phone_number" => "+79256041055",
            "attributes" => [
                UserVoter::CREATE,
                UserVoter::DELETE,
                ContactVoter::CREATE,
                ContactVoter::READ,
                ContactVoter::UPDATE,
                ContactVoter::DELETE,
            ],
            "reference_group" => "group_administrators",
        ]
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$users as $user_item) {
            $user = new User();

            $user->setLogin($user_item["login"]);
            $user->setPassword(password_hash($user_item["password"], PASSWORD_BCRYPT));
            $user->setFirstName($user_item["first_name"]);
            $user->setLastName($user_item["last_name"]);
            $user->setMiddleName($user_item["middle_name"]);
            $user->setEmail($user_item["email"]);
            $user->setPhoneNumber($user_item["phone_number"]);
            $user->setAttributes($user_item["attributes"]);

            $user->setGroup($this->getReference($user_item["reference_group"]));
            $this->setReference($user_item["reference"], $user);

            $manager->persist($user);
        }
        $manager->flush();
    }

    /**
     * @inheritDoc
     */
    public function getDependencies()
    {
        return [
            UserGroupFixtures::class
        ];
    }
}
