<?php

namespace App\DataFixtures;

use App\Entity\Contact;
use App\Entity\ContactEmail;
use App\Entity\ContactPhone;
use App\Service\LibPhoneNumber;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use InvalidArgumentException;
use libphonenumber\PhoneNumberFormat;

/**
 * Class ContactFixtures
 * @package App\DataFixtures
 */
class ContactFixtures extends Fixture implements DependentFixtureInterface
{
    static public array $contacts = [
        [
            "reference" => "contact_1",
            "first_name" => "Николай",
            "last_name" => "Ивушкин",
            "middle_name" => "Петрович",
            "address" => "9 Января дом 277/43 кв 199",
            "city" => "Воронеж",
            "field_of_activity" => "Программирование",
            "emails" => [
                [ "type" => "Домашний", "value" => "nikolay@gmail.com" ],
                [ "type" => "Рабочий", "value" => "nikolay@yandex.ru" ],
                [ "type" => "Основной", "value" => "nikolay@mail.ru" ]
            ],
            "phone_numbers" => [
                [ "type" => "Домашний", "value" => "+7 (925) 604 10-55" ],
                [ "type" => "Рабочий", "value" => "+79256041056" ],
                [ "type" => "Основной", "value" => "+7 (925) 604 10-51" ]
            ],
            "reference_organization" => "organization_1",
            "reference_project" => "project_2"
        ],
        [
            "reference" => "contact_2",
            "first_name" => "Александр",
            "last_name" => "Федин",
            "middle_name" => "Вячеславович",
            "address" => "Проспект Ленина 95, кв 100",
            "city" => "Москва",
            "field_of_activity" => "Игрушки",
            "emails" => [
                [ "type" => "Домашний", "value" => "alexander@gmail.com" ],
                [ "type" => "Рабочий",  "value" => "alexander@yandex.ru" ],
                [ "type" => "Основной", "value" => "alexander@mail.ru" ]
            ],
            "phone_numbers" => [
                [ "type" => "Домашний", "value" => "+7 (925) 704 10-42" ],
                [ "type" => "Рабочий",  "value" => "+79257041096" ],
                [ "type" => "Основной", "value" => "+7 (925) 704 10-66" ]
            ],
            "reference_organization" => "organization_1",
            "reference_project" => "project_1"
        ],
        [
            "reference" => "contact_3",
            "first_name" => "Александр",
            "last_name" => "Янушковский",
            "middle_name" => "",
            "address" => "Воронеж улица Генерала Лизюкова",
            "city" => "Воронеж",
            "field_of_activity" => "IT",
            "emails" => [
                [ "type" => "Домашний", "value" => "alexander1@mail.com" ]
            ],
            "phone_numbers" => [
                [ "type" => "Домашний", "value" => "+79614401882" ]
            ],
            "reference_organization" => "organization_2",
            "reference_project" => "project_1"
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
            $contact->setNotes($item["field_of_activity"]);

            $contact->setOwner($this->getReference("user_1"));
            $contact->setOrganization($this->getReference($item["reference_organization"]));
            $contact->setProject($this->getReference($item["reference_project"]));

            // Phones
            $phone_numbers = new ArrayCollection();
            foreach ($item["phone_numbers"] as $phone_number_item) {
                $phone_number = new ContactPhone();

                if (!$this->libPhoneNumber->validate($phone_number_item["value"], "RU")) {
                    throw new InvalidArgumentException("Invalid phone number");
                }

                $pn = $this->libPhoneNumber->parsePhoneNumber($phone_number_item["value"], "RU");
                $phoneUtils = $this->libPhoneNumber->getPhoneUtil();
                $phone_number->setValue($phoneUtils->format($pn, PhoneNumberFormat::E164));
                $phone_number->setContact($contact);
                $phone_number->setType($this->getReference($phone_number_item["type"]));

                $phone_numbers->add($phone_number);
            }

            // Emails
            $emails = new ArrayCollection();
            foreach ($item["emails"] as $email_item) {
                $email = new ContactEmail();

                $email->setValue($email_item["value"]);
                $email->setContact($contact);
                $email->setType($this->getReference($email_item["type"]));

                $emails->add($email);
            }

            $contact->setPhoneNumbers($phone_numbers);
            $contact->setEmails($emails);

            $this->addReference($item["reference"], $contact);

            $manager->persist($contact);
        }
        $manager->flush();
    }

    public function getDependencies()
    {
        return [
            UserFixtures::class,
            ContactTypeFixtures::class,
            OrganizationFixtures::class,
            ProjectFixtures::class
        ];
    }
}
