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
                [ "label" => "Домашний", "value" => "nikolay@gmail.com" ],
                [ "label" => "Рабочий", "value" => "nikolay@yandex.ru" ],
                [ "label" => "Основной", "value" => "nikolay@mail.ru" ]
            ],
            "phone_numbers" => [
                [
                  "label" => "Домашний",
                  "value" => "+7 (925) 604 10-55",
                  "country_code" => "RU"
                ],
                [
                  "label" => "Рабочий",
                  "value" => "+79256041056",
                  "country_code" => "RU"
                ],
                [
                  "label" => "Основной",
                  "value" => "+7 (925) 604 10-51",
                  "country_code" => "RU"
                ]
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
                [ "label" => "Домашний", "value" => "alexander@gmail.com" ],
                [ "label" => "Рабочий",  "value" => "alexander@yandex.ru" ],
                [ "label" => "Основной", "value" => "alexander@mail.ru" ]
            ],
            "phone_numbers" => [
                [ 
                  "label" => "Домашний", 
                  "value" => "+7 (925) 704 10-42",
                  "country_code" => "RU"
                ],
                [ 
                  "label" => "Рабочий",  
                  "value" => "+79257041096",
                  "country_code" => "RU"
                ],
                [ 
                  "label" => "Основной", 
                  "value" => "+7 (925) 704 10-66",
                  "country_code" => "RU"
                ]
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
                [ "label" => "Домашний", "value" => "alexander1@mail.com" ]
            ],
            "phone_numbers" => [
                [ 
                  "label" => "Домашний", 
                  "value" => "+79614401882",
                  "country_code" => "RU"
                ]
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

            $contact->setUser($this->getReference("user_4"));
            $contact->setOrganization($this->getReference($item["reference_organization"]));
            $contact->setProject($this->getReference($item["reference_project"]));

            // Phones
            $phone_numbers = new ArrayCollection();
            foreach ($item["phone_numbers"] as $phone_number_item) {
                $phone_number = new ContactPhone();

                if (!$this->libPhoneNumber->validate($phone_number_item["value"], $phone_number_item["country_code"])) {
                    throw new InvalidArgumentException("Invalid phone number");
                }

                $pn = $this->libPhoneNumber->parsePhoneNumber($phone_number_item["value"], $phone_number_item["country_code"]);
                $phoneUtils = $this->libPhoneNumber->getPhoneUtil();
                $phone_number->setValue($phoneUtils->format($pn, PhoneNumberFormat::E164));
                $phone_number->setContact($contact);
                $phone_number->setlabel($phone_number_item["label"]);
                $phone_number->setCountryCode($phone_number_item["country_code"]);
                $phone_number->setCountryCallingCode($pn->getCountryCode());
                $phone_number->setInternational($phoneUtils->format($pn, PhoneNumberFormat::INTERNATIONAL));

                if (!$contact->getDefaultPhone()) {
                    $contact->setDefaultPhone($phone_number);
                }

                $phone_numbers->add($phone_number);
            }

            // Emails
            $emails = new ArrayCollection();
            foreach ($item["emails"] as $email_item) {
                $email = new ContactEmail();

                $email->setValue($email_item["value"]);
                $email->setContact($contact);
                $email->setlabel($email_item["label"]);

                $emails->add($email);
            }

            $contact->setPhones($phone_numbers);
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
            OrganizationFixtures::class,
            ProjectFixtures::class
        ];
    }
}
