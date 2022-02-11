<?php

namespace App\Component\CommandBus\Command\Contact;

/**
 *
 */
trait MatchAgainst
{
    /**
     * @param string $q
     *
     * @return string
     */
    protected function maEq(string $q): string
    {
        // Before "БЕЛИКОВ ДЕН" after "+БЕЛИКОВ* +ДЕН*"
        $worlds = preg_split("/\s+/s", $q);
        $worlds = array_map(function (string $s) {
            return "+*" . trim($s) . "*";
        }, $worlds);

        return join(" ", $worlds);
    }
}