<?php


namespace Src\Service;

use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;
use Src\Classes\RegionTimezone;
use Src\Entity\PhoneNumbersPlan;

/**
 * Class TimeZoneByPhone
 *
 * @package Src\Service
 */
class TimeZoneByPhone
{

    private PhoneNumberUtil $phone_util;

    private EntityManagerInterface $entityManager;

    /**
     * LibPhoneNumber constructor.
     */
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->phone_util = PhoneNumberUtil::getInstance();
        $this->entityManager = $entityManager;
    }


    /**
     * @param string $phone
     *
     * @return string
     * @throws NumberParseException
     */
    public function getTimeZoneByPhone(string $phone): string
    {

        $phone = $this->phone_util->parse($phone);

        $onlyNumber = (integer)$phone->getNationalNumber();
        $zoneNumber = (integer)substr($onlyNumber, -10, -7);

        $region = $this->entityManager->getRepository(PhoneNumbersPlan::class)->getTimeZoneByPhones($zoneNumber, $onlyNumber);

        return RegionTimezone::getIATA($region);

    }

}