<?php

namespace App\Classes;

use Faker as Fak;

final class Faker
{
    private static Fak\Generator|null $instance = null;

    public static function instance(string $locale = 'ru_RU'): Fak\Generator
    {
        if (is_null(self::$instance)) {
            self::$instance = Fak\Factory::create($locale);
        }

        return self::$instance;
    }
}
