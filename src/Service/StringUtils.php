<?php

namespace App\Service;

/**
 *
 */
class StringUtils
{
    /**
     * Преобразование строки в стиль PascalCase
     *
     * @param string $str
     *
     * @return string
     */
    public function stringToPascalCase(string $str): string
    {
        $pattern = "/[-_]/s";

        if (preg_match($pattern, $str)) {
            $collection = preg_split($pattern, $str);
            $collection = array_map(function (string $s) {
                return ucfirst($s);
            }, $collection);

            return join("", $collection);
        }

        return ucfirst($str);
    }
}