<?php

namespace App\Service;

use DateTimeInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DateTimeService
{
    /**
     * @param string $value
     *
     * @return bool
     */
    public function validateISO8601(string $value): bool
    {
        $dateTime = \DateTime::createFromFormat(DateTimeInterface::ISO8601, $value);
        if ($dateTime) {
            return $dateTime->format(DateTimeInterface::ISO8601) === $value;
        }
        return false;
    }

    /**
     * @param string $value
     *
     * @return bool
     */
    public function validateATOM(string $value): bool
    {
        $dateTime = \DateTime::createFromFormat(DateTimeInterface::ATOM, $value);
        if ($dateTime) {
            return $dateTime->format(DateTimeInterface::ATOM) === $value;
        }
        return false;
    }
}