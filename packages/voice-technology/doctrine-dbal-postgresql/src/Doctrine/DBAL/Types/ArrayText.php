<?php

namespace DDBALPostgres\Doctrine\DBAL\Types;

use function addcslashes;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use function explode;
use function implode;
use function ltrim;
use function rtrim;
use function stripcslashes;

class ArrayText extends Type
{
    public function getName(): string
    {
        return Types::ARRAY_TEXT;
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getDoctrineTypeMapping(Types::ARRAY_TEXT);
    }

    /**
     * @param array|null $value
     *
     * @psalm-suppress all
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        $convertArray = [];
        foreach ($value as $valueItem) {
            if (null === $valueItem) {
                $valueItem = 'NULL';
            }
            if ('' === $valueItem) {
                $valueItem = '""';
            }

            $convertArray[] = '"'.addcslashes($valueItem, '"').'"';
        }

        return '{'.implode(',', $convertArray).'}';
    }

    /**
     * @param string|null $value
     *
     * @psalm-suppress all
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?array
    {
        if (null === $value) {
            return null;
        }

        $value = ltrim(rtrim($value, '}'), '{');
        if ('' === $value) {
            return [];
        }

        $result = explode(',', $value);
        foreach ($result as $key => $item) {
            $result[$key] = rtrim(ltrim(stripcslashes($item), '"'), '"');

            if ('NULL' === $result[$key]) {
                $result[$key] = null;
            }
        }

        return $result;
    }
}
