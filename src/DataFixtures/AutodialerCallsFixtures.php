<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCallsFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager)
    {
//        $call = new Entity\AutodialerCall(
//            autodialer: $this->getReference(AutodialerFixtures::$AUTODIALER_REFERENCE),
//            contact: $this->getReference("contact:1")
//        );
//
//        $manager->persist($call);
//        $manager->flush();
    }

    public function getDependencies()
    {
        return [
            AutodialerFixtures::class,
        ];
    }
}
