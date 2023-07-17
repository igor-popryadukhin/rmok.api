<?php

namespace App\Service;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StringTruncate
{
    public function truncate(string $string, int $limit): string
    {
        try {
            if (!empty($string) && mb_strlen($string) > $limit) {
                $new_text = mb_substr($string, 0, $limit);
                $new_text = trim($new_text);

                return $new_text.'...';
            }

            return $string;
        } catch (\Exception $exception) {
            return $string;
        }
    }
}
