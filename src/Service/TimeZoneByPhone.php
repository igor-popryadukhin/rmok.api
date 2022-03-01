<?php


namespace App\Service;

use App\Classes\RegionTimezone;
use App\Entity\PhoneNumbersPlan;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

/**
 * Class TimeZoneByPhone
 *
 * @package App\Service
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

        $onlyNumber = $phone->getNationalNumber();
        $zoneNumber = substr($onlyNumber, -10, -7);

        $region = $this->entityManager->getRepository(PhoneNumbersPlan::class)->getPlanByPhoneNumber($zoneNumber, $onlyNumber);

        return RegionTimezone::getIATA($region);

    }

}