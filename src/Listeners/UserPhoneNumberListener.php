<?php


namespace App\Listeners;


use App\Entity\User;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Class UserPhoneNumberListener
 * @package App\Listeners
 */
class UserPhoneNumberListener
{
    /**
     * @param $entity
     * @throws NumberParseException
     */
    public function prePersist ($entity) {
        if ($entity instanceof User) {
            $util = PhoneNumberUtil::getInstance();
            $phoneNumber = $util->parse($entity->getPhone());
            $entity->setPhone($util->format($phoneNumber, PhoneNumberFormat::E164));
        }
    }

	public function preFlush ($entity) {
		if ($entity instanceof User) {
			$util = PhoneNumberUtil::getInstance();
			$phoneNumber = $util->parse($entity->getPhone());
			$entity->setPhone($util->format($phoneNumber, PhoneNumberFormat::E164));
		}
	}
}