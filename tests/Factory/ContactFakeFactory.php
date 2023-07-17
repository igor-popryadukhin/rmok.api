<?php

namespace App\Tests\Factory;

use App\Entity;
use Faker;

final class ContactFakeFactory
{
    public static function create(): Entity\Contact
    {
        $faker = Faker\Factory::create();

        $organization = new Entity\Organization('ООО Голосовые технологии');

        $project = new Entity\Project(
            name: 'Project name',
            organization: $organization
        );

        for ($i = 0; $i < 3; ++$i) {
            $statusGroup = new Entity\StatusGroup(
                name: $faker->text(8),
                color: $faker->rgbCssColor(),
                project: $project
            );

            for ($j = 0; $j < 3; ++$j) {
                $statusGroup->getStatuses()->add(new Entity\Status(
                    name: $faker->text(8),
                    group: $statusGroup
                ));
            }
            $project->getStatuses()->add($statusGroup);
        }

        $owner = new Entity\User(
            organization: $organization
        );

        $owner->setFirstName($faker->firstName());
        $owner->setLastName($faker->lastName());
        $owner->setMiddleName($faker->lastName());

        $contact = new Entity\Contact(
            owner: $owner
        );

        $contact->setFirstName($faker->firstName());
        $contact->setLastName($faker->lastName());
        $contact->setAddress($faker->address());
        $contact->setNotes($faker->randomLetter());
        $contact->setCity($faker->city());
        $contact->setRegion($faker->country());
        $contact->getTags()->add(new Entity\ContactTag($faker->text('10'), $faker->rgbCssColor(), $organization));
        $contact->getTags()->add(new Entity\ContactTag($faker->text('10'), $faker->rgbCssColor(), $organization));
        $contact->getTags()->add(new Entity\ContactTag($faker->text('10'), $faker->rgbCssColor(), $organization));
        $contact->setProject($project);

        $contactDetail = new Entity\ContactDetails(
            contact: $contact,
            type: 'phone',
            value: $faker->e164PhoneNumber()
        );

        $contact->getContactDetails()->add($contactDetail);
        $contact->setContactDetailsDefault($contactDetail);

        return $contact;
    }
}
