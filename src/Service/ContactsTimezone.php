<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberUtil;
use App\Entity as Entity;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactsTimezone
{
    public function __construct(private EntityManagerInterface $entityManager)
    {}

    /**
     * @param \App\Entity\Contact $contact
     *
     * @return void
     * @throws \libphonenumber\NumberParseException
     * @throws \Exception
     */
    public function setTimeZone(Entity\Contact $contact): void
    {
        if (is_null($contact->getContactDetailsDefault())) {
            throw new \Exception("Contact information is not set by default!");
        }

        // Номер по дефолту
        $number = $contact->getContactDetailsDefault()->getValue();

        $phoneNumber = PhoneNumberUtil::getInstance()->parse($number, "RU");

        $plan = $this->entityManager
            ->getRepository(Entity\PhoneNumbersPlan::class)
            ->getPlanByPhoneNumber($phoneNumber->getNationalNumber());

        if (!is_null($plan) && !is_null($plan->getTimezone())) {
            $contact->setTimeZone($plan->getTimezone());

            if (is_null($contact->getRegion())) {
                $contact->setRegion($plan->getRegion());
            }
        }
    }
}