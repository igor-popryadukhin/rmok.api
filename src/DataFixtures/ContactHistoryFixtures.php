<?php

namespace App\DataFixtures;

use App\Entity\ContactHistory;
use DateTime;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Exception;

/**
 * Class ContactHistoryFixtures
 * @package App\DataFixtures
 */
class ContactHistoryFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * @param ObjectManager $manager
     * @throws Exception
     */
    public function load(ObjectManager $manager)
    {
        foreach (ContactFixtures::$contacts as $contact_item) {
            for ($i = 0; $i < rand(5, 30); $i++) {
                $contactHistory = new ContactHistory();
                // This is reference on contact
                $contactHistory->setContact($this->getReference($contact_item["reference"]));

                $startTime = new DateTime();
                $startTime = $startTime->modify(sprintf("- %d day", rand(0, 3)));
                $startTime = $startTime->modify(sprintf("+ %d hour", rand(1, 5)));
                $startTime = $startTime->modify(sprintf("+ %d minutes", rand(1, 60)));
                $startTime = $startTime->modify(sprintf("+ %d seconds", rand(1, 60)));

                $endTime = new DateTime();
                $endTime = $endTime->setTimestamp($startTime->getTimestamp());
                $endTime = $endTime->modify(sprintf("+ %d seconds", rand(30, 300)));

                $contactHistory->setStartTime($startTime);
                $contactHistory->setEndTime($endTime);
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
