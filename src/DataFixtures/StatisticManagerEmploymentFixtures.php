<?php

namespace App\DataFixtures;

use App\Classes\Faker;
use App\Entity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatisticManagerEmploymentFixtures extends Fixture implements DependentFixtureInterface
{
    public static array $types = [
        [
            'name' => 'В режиме ожиданий',
            'key' => 'idle',
        ],
        [
            'name' => '',
            'key' => 'away',
        ],
        [
            'name' => 'Недоступен',
            'key' => 'dnd',
        ],
        [
            'name' => 'В разговоре',
            'key' => 'speaks',
        ],
        [
            'name' => 'Входящий вызов',
            'key' => 'incoming_ringing',
        ],
        [
            'name' => 'Исходящий вызов',
            'key' => 'outgoing_ringing',
        ],
        [
            'name' => 'Заполняет карточку',
            'key' => 'wrap_up',
        ],
    ];

    public function load(ObjectManager $manager)
    {
        $types = $this->getEmploymentTypes();

        $users = [
            $this->getReference(UserFixtures::$USER_OPERATOR_REFERENCE),
            $this->getReference(UserFixtures::$USER_ADMIN_REFERENCE),
        ];

        for ($index = 0; $index < 500; ++$index) {
            $statisticManagerEmployment = new Entity\StatisticManagerEmployment(
                user: $users[array_rand($users)],
                type: $types[array_rand($types)],
                seconds: Faker::instance()->numberBetween(3, 25)
            );

            $manager->persist($statisticManagerEmployment);
        }

        $manager->flush();
    }

    private function getEmploymentTypes(): array
    {
        return array_map(fn ($e) => $this->getReference($e['reference']), StatisticManagerEmploymentFixturesTypes::$types);
    }

    /**
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
            StatisticManagerEmploymentFixturesTypes::class,
        ];
    }
}
