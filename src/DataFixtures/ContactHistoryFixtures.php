<?php

namespace App\DataFixtures;

use App\Classes\Faker;
use App\DBAL\ContactCallDirectionType;
use App\DBAL\ContactCallOriginatorType;
use App\DBAL\ContactDetailsType;
use App\Entity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactHistoryFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager)
    {
        $operatorIndex = 1;

        $criteria = Criteria::create()
            ->andWhere(Criteria::expr()->eq('type', ContactDetailsType::PHONE));

        for ($index = 0; $index < 50; ++$index) {
            /** @var Entity\Contact $contact */
            $contact = $this->getReference("contact-reference-$index");
            /** @var Entity\ContactDetails $contactDetails */
            $contactDetails = $contact->getContactDetails()->matching($criteria)->first();

            $contactHistory = new Entity\ContactHistory(
                contact: $contact
            );
            $contactHistory->setProject($contact->getProject());
            $contactHistory->setType('call');
            $contactHistory->setCause(null);
            $contactHistory->setTarget($contactDetails->getValue());
            $contactHistory->setOriginator(ContactCallOriginatorType::REMOTE);
            $contactHistory->setDirection(ContactCallDirectionType::toArray()[array_rand(ContactCallDirectionType::toArray())]);
            $contactHistory->setComment(Faker::instance()->text(50));
            $contactHistory->setOwner($contact->getOwner());
            $contactHistory->setCallStartTime(Faker::instance()->dateTimeBetween('+2 minutes', '+4 minutes'));
            $contactHistory->setCallEndTime(Faker::instance()->dateTimeBetween('+4 minutes', '+6 minutes'));
            $contactHistory->setAudioRecordingId(Faker::instance()->uuid());

            $manager->persist($contactHistory);
        }

        $manager->flush();
    }

    /**
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            ContactFixtures::class,
        ];
    }
}
