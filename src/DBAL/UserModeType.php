<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class UserModeType extends Type
{

    const TYPE_NAME = "user_mode";

    const NORMAL = "normal";
    const INCOMING_AUTODIALER = "incoming_autodialer";

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::NORMAL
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
            case 0: return self::NORMAL;
            case 1: return self::INCOMING_AUTODIALER;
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
        return self::convertToDBValue($value);
    }

    /**
     * @param string $value
     *
     * @return int|null
     */
    public static function convertToDBValue(string $value): ?int
    {
        switch ($value) {
            case self::NORMAL: return 0;
            case self::INCOMING_AUTODIALER: return 1;
            default: return null;
        }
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
