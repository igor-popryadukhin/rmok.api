<?php

namespace App\Classes;

use DateTime;

/**
 * Class DateRange.
 */
class DateRange
{
    private DateTime $start;
    private DateTime $end;

    /**
     * DateRange constructor.
     */
    public function __construct(DateTime $start = null, DateTime $end = null)
    {
        $this->start = $start ?? new DateTime();
        $this->end = $end ?? new DateTime();
    }

    public function getStart(): DateTime
    {
        return $this->start;
    }

    public function setStart(DateTime $start): void
    {
        $this->start = $start;
    }

    public function getEnd(): DateTime
    {
        return $this->end;
    }

    public function setEnd(DateTime $end): void
    {
        $this->end = $end;
    }
}
