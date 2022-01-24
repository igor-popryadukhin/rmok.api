<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class UserStatusType
 *
 * @package App\DBAL
 */
class UserStatusType extends Type
{

    const TYPE_NAME = "user_status";

    const NORMAL = "normal";
    const DND = "dnd";
    const AWAY = "away";

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::NORMAL,
            self::DND,
            self::AWAY
        ];
    }

    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
    {
        return "TINYINT(1)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return string|null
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
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        return self::convert($value);
    }

    /**
     * @param string $value
     *
     * @return int|null
     */
    public static function convert(string $value): ?int
    {
        return match ($value) {
            self::NORMAL => 1,
            self::DND => 2,
            self::AWAY => 3,
            default => null,
        };
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
