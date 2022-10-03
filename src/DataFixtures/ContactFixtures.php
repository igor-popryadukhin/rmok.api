<?php

namespace App\DataFixtures;

use App\Classes\Faker;
use App\DBAL\ContactDetailsType;
use App\Entity;
use DateTimeZone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(private readonly KernelInterface $kernel)
    {
    }

    public function load(ObjectManager $manager)
    {
        $timezones = DateTimeZone::listIdentifiers();

        $operatorIndex = 1;

        for ($index = 0; $index < 50; ++$index) {
            $contact = new Entity\Contact(
                owner: $this->getReference(UserFixtures::$users[$operatorIndex]['reference'])
            );

            $contact->setFirstName(Faker::instance()->firstName());
            $contact->setLastName(Faker::instance()->lastName());
            $contact->setCity(Faker::instance()->city());
            $contact->setRegion(Faker::instance()->country());
            $contact->setAddress(Faker::instance()->address());
            $contact->setNotes(Faker::instance()->text());
            $contact->setTimezone($this->getReference($timezones[array_rand($timezones)]));
            $contact->setProject($this->getReference(ProjectFixtures::$PROJECT_REFERENCE));

            /** @var Entity\ContactTag $contactTag */
            $contactTag = $this->getReference(sprintf('9304395a-765d-40ce-8464-43b4ccdaa5b6:%s', rand(0, 9)));
            $contactTag->getContacts()->add($contact);
            $contact->getTags()->add($contactTag);

            $contactDetail = new Entity\ContactDetails(
                contact: $contact,
                type: ContactDetailsType::PHONE,
                value: Faker::instance()->e164PhoneNumber()
            );
            $contactDetail->setLabel(Faker::instance()->text(15));

            $manager->persist($contactDetail);

            $contact->setContactDetailsDefault($contactDetail);

            $this->setReference("contact-reference-$index", $contact);

            $manager->persist($contact);
        }

        $manager->flush();
    }

    /**
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            TimeZonesFixtures::class,
            UserFixtures::class,
            ContactTagsFixtures::class,
        ];
    }
}
