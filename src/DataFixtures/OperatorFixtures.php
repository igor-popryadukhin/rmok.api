<?php

namespace App\DataFixtures;

use App\Entity\Operator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class OperatorFixtures extends Fixture implements DependentFixtureInterface
{
    static public array $operators = [
        [
            "reference" => "operator_1",
            "login" => "operator",
            "password" => "demo",
            "first_name" => "Игорь",
            "last_name" => "Попрядухин",
            "middle_name" => "Игоревич",
            "email" => "support@rmok.ru",
            "phone_number" => "+79256041055",
            "reference_group" => "group_administrators",
        ]
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
       foreach (self::$operators as $operator_item) {
           $operator = new Operator();

           $operator->setLogin($operator_item["login"]);
           $operator->setPassword(password_hash($operator_item["password"], PASSWORD_BCRYPT));
           $operator->setFirstName($operator_item["first_name"]);
           $operator->setLastName($operator_item["last_name"]);
           $operator->setMiddleName($operator_item["middle_name"]);
           $operator->setEmail($operator_item["email"]);
           $operator->setPhoneNumber($operator_item["phone_number"]);
           $operator->setAttributes([]);

           $operator->setGroup($this->getReference($operator_item["reference_group"]));
           $this->setReference($operator_item["reference"], $operator);

           $manager->persist($operator);
       }
        $manager->flush();
    }

    /**
     * @inheritDoc
     */
    public function getDependencies()
    {
        return [
            OperatorGroupFixtures::class
        ];
    }
}
