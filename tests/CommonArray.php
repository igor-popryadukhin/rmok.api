<?php

namespace App\Tests;

use RecursiveArrayIterator;
use RecursiveIteratorIterator;

class CommonArray
{
    public static function arraysAreIsEqual(array $a, array $b): bool
    {
        if (self::arrayRecursiveDiffKeys($a, $a)) {
            return false;
        }

        foreach ($a as $k => $v) {
            if ($v !== $b[$k]) {
                return false;
            }
        }

        return true;
    }

    public static function arrayRecursiveDiffKeys(array $a, array $b): array
    {
        $aReturn = [];

        foreach ($a as $mKey => $mValue) {
            if (array_key_exists($mKey, $b)) {
                if (is_array($mValue)) {
                    $aRecursiveDiff = self::arrayRecursiveDiffKeys($mValue, $b[$mKey]);
                    if (count($aRecursiveDiff)) {
                        $aReturn[$mKey] = $aRecursiveDiff;
                    }
                }
            } else {
                $aReturn[$mKey] = $mValue;
            }
        }

        return $aReturn;
    }

    public static function arrayRecursiveKeyExists(array $array, $key): bool
    {
        $iterator = new RecursiveArrayIterator($array);
        $recursive = new RecursiveIteratorIterator($iterator, RecursiveIteratorIterator::SELF_FIRST);
        foreach ($recursive as $k => $item) {
            if (is_array($item)) {
                if ($k === $key) {
                    return true;
                }
            } else {
                if ($item === $key) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function arrayRecursiveCallFunction(array $array, callable $callback): void
    {
        $iterator = new RecursiveArrayIterator($array);
        $recursive = new RecursiveIteratorIterator($iterator, RecursiveIteratorIterator::SELF_FIRST);
        foreach ($recursive as $ak => $va) {
            $callback($ak, $va);
        }
    }
}
