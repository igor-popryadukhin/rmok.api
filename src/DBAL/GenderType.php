<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class GenderType extends Type
{
    public const TYPE_NAME = 'gender';

    public const MALE = 'male';
    public const FEMALE = 'female';
    public const INDETERMINATE = 'indeterminate';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::MALE,
            self::FEMALE,
            self::INDETERMINATE,
        ];
    }

    /**
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'SMALLINT';
    }

    /**
     * @param mixed $value
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        switch ($value) {
            case 0: return self::INDETERMINATE;
            case 1: return self::MALE;
            case 2: return self::FEMALE;
            default: return null;
        }
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        return self::convertToDBValue($value);
    }

    public static function convertToDBValue(string $value): ?int
    {
        switch ($value) {
            case self::INDETERMINATE: return 0;
            case self::MALE: return 1;
            case self::FEMALE: return 2;
            default: return null;
        }
    }

    public function getName(): string
    {
        return self::TYPE_NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
