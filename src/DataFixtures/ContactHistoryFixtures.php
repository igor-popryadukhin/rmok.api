<?php

namespace App\DataFixtures;

use App\Entity\ContactHistory;
use DateTime;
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
        foreach (ContactFixtures::$contacts as $contact_item) {
            for ($i = 0; $i < rand(5, 30); $i++) {
                $contactHistory = new ContactHistory();
                // This is reference on contact
                $contactHistory->setContact($this->getReference($contact_item["reference"]));

                $dt = new DateTime();
                $dt->modify(sprintf("- %d day", rand(0, 3)));
                $dt->modify(sprintf("+ %d hour", rand(1, 5)));
                $dt->modify(sprintf("+ %d minutes", rand(1, 60)));
                $dt->modify(sprintf("+ %d second", rand(1, 60)));
                $contactHistory->setCallTime($dt);
                $contactHistory->setCallDuration(rand(1, 600));
                $contactHistory->setCallDirection(rand(0, 4));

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
            ContactFixtures::class
        ];
    }
}
