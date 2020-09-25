<?php

namespace App\DataFixtures;

use App\Entity\Contact;
use App\Entity\ContactEmail;
use App\Entity\ContactPhone;
use App\Service\LibPhoneNumber;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ObjectManager;
use InvalidArgumentException;
use libphonenumber\PhoneNumberFormat;

/**
 * Class ContactsFixtures
 * @package App\DataFixtures
 */
class ContactsFixtures extends Fixture
{
    static public array $contacts = [
        [
            "reference" => "contact_1",
            "first_name" => "Игорь",
            "last_name" => "Попрядухин",
            "middle_name" => "Игоревич",
            "address" => "9 Января дом 233/26 кв 196",
            "city" => "Воронеж",
            "field_of_activity" => "Программирование",
            "emails" => [
                "igor@gmail.com",
                "igor@yandex.ru",
                "igor@mail.ru",
            ],
            "phone_numbers" => [
                "+7 (925) 604 10-55",
                "+79256041056",
                "+79256041057",
                "89256041050",
            ]
        ],
        [
            "reference" => "contact_2",
            "first_name" => "Матвей",
            "last_name" => "Попрядухин",
            "middle_name" => "Игоревич",
            "address" => "9 Января дом 233/26 кв 196",
            "city" => "Воронеж",
            "field_of_activity" => "Игрушки",
            "emails" => [
                "matvey@gmail.com",
                "matvey@yandex.ru",
                "matvey@mail.ru",
            ],
            "phone_numbers" => [
                "+7 (926) 604 10-55",
                "+79266041056",
                "+79266041057",
                "89256041050",
            ]
        ],
    ];
    private LibPhoneNumber $libPhoneNumber;

    /**
     * ContactsFixtures constructor.
     * @param LibPhoneNumber $phoneNumber
     */
    public function __construct(LibPhoneNumber $phoneNumber)
    {
        $this->libPhoneNumber = $phoneNumber;
    }

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$contacts as $item) {
            $contact = new Contact();
            $contact->setFirstName($item["first_name"]);
            $contact->setLastName($item["last_name"]);
            $contact->setMiddleName($item["middle_name"]);
            $contact->setAddress($item["address"]);
            $contact->setCity($item["city"]);
            $contact->setFieldOfActivity($item["field_of_activity"]);

            // Emails
            $emails = new ArrayCollection();
            foreach ($item["emails"] as $email_item) {
                $email = new ContactEmail();
                $email->setValue($email_item);
                $email->setContact($contact);

                $emails->add($email);
            }
            $contact->setEmails($emails);

            // Contacts
            $phone_numbers = new ArrayCollection();
            foreach ($item["phone_numbers"] as $phone_number_item) {
                $phone_number = new ContactPhone();

                if (!$this->libPhoneNumber->validate($phone_number_item, "RU")) {
                    throw new InvalidArgumentException("Invalid phone number");
                }

                $pn = $this->libPhoneNumber->parsePhoneNumber($phone_number_item, "RU");
                $phoneUtils = $this->libPhoneNumber->getPhoneUtil();
                $phone_number->setValue($phoneUtils->format($pn, PhoneNumberFormat::E164));
                $phone_number->setContact($contact);

                $phone_numbers->add($phone_number);
            }
            $contact->setPhoneNumbers($phone_numbers);

            $this->addReference($item["reference"], $contact);

            $manager->persist($contact);
        }
        $manager->flush();
    }
}
