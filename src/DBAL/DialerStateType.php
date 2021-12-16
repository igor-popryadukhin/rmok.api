<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DialerStateType extends Type
{

    const TYPE_NAME = "dialer_state";

    const NOT_INUSE = "not_inuse";
    const INUSE = "inuse";
    const UNAVAILABLE = "unavailable";

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::NOT_INUSE,
            self::INUSE,
            self::UNAVAILABLE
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
            case 0: return self::UNAVAILABLE;
            case 1: return self::NOT_INUSE;
            case 2: return self::INUSE;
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
            case self::UNAVAILABLE: return 0;
            case self::NOT_INUSE: return 1;
            case self::INUSE: return 2;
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
