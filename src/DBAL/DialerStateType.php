<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DialerStateType extends Type
{
    public const TYPE_NAME = 'dialer_state';

    public const NOT_INUSE = 'not_inuse';
    public const INUSE = 'inuse';
    public const UNAVAILABLE = 'unavailable';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::NOT_INUSE,
            self::INUSE,
            self::UNAVAILABLE,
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
            case 0: return self::UNAVAILABLE;
            case 1: return self::NOT_INUSE;
            case 2: return self::INUSE;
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
            case self::UNAVAILABLE: return 0;
            case self::NOT_INUSE: return 1;
            case self::INUSE: return 2;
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
