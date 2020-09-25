<?php

namespace App\DataFixtures;

use App\Entity\ContactHistory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Class ContactHistoryFixtures
 * @package App\DataFixtures
 */
class ContactHistoryFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (ContactsFixtures::$contacts as $contact_item) {
            for ($i = 0; $i < rand(3, 7); $i++) {
                $contactHistory = new ContactHistory();
                // This is reference on contact
                $contactHistory->setContact($this->getReference($contact_item["reference"]));
                $contactHistory->setCallDuration(rand(10000, 100000));
                $contactHistory->setCallTime(rand(10000, 100000));
                $contactHistory->setCallDirection(rand(0, 1));

                $manager->persist($contactHistory);
            }
        }

        $manager->flush();
    }

    /**
     * @inheritDoc
     */
    public function getDependencies()
    {
        return [
            ContactsFixtures::class
        ];
    }
}
