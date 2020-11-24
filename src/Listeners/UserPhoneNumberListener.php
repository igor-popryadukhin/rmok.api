<?php


namespace Src\Listeners;


use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Src\Entity\User;

/**
 * Class UserPhoneNumberListener
 * @package Src\Listeners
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