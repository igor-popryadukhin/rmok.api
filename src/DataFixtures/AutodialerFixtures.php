<?php

namespace App\DataFixtures;

use App\Entity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerFixtures extends Fixture implements DependentFixtureInterface
{
    public static string $AUTODIALER_REFERENCE = 'autodialer_reference';

    public function load(ObjectManager $manager)
    {
        $autodialer = new Entity\Autodialer(
            name: 'Тестовый автодозвон',
            project: $this->getReference(ProjectFixtures::$PROJECT_REFERENCE)
        );
        $autodialer->setDescription('Описание тестового автодозвона');
        $autodialer->setQueueName('455'); // TODO: Номер очереди на Asterisk

        $this->setReference(self::$AUTODIALER_REFERENCE, $autodialer);

        $manager->persist($autodialer);
        $manager->flush();
    }

    public function getDependencies()
    {
        return [
            ContactFixtures::class,
        ];
    }
}
