<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class UserStatusType.
 */
class UserStatusType extends Type
{
    public const TYPE_NAME = 'user_status';

    public const NORMAL = 'normal';
    public const DND = 'dnd';
    public const AWAY = 'away';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::NORMAL,
            self::DND,
            self::AWAY,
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
            case 1: return self::NORMAL;
            case 2: return self::DND;
            case 3: return self::AWAY;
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
        return self::convert($value);
    }

    public static function convert(string $value): ?int
    {
        return match ($value) {
            self::NORMAL => 1,
            self::DND => 2,
            self::AWAY => 3,
            default => null,
        };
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
