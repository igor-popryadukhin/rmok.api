<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class UserStatusType
 *
 * @package Src\DBAL
 */
class UserStatusType extends Type
{

    const TYPE_NAME = 'user_status';

    const AVAILABLE = 'available';      // Доступен
    const DO_NOT_DISTURB = 'do_not_disturb'; // Не беспокоить
    const COFFEE_BREAK = 'coffee_break';   // Перерыв на кофе

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::AVAILABLE,
            self::DO_NOT_DISTURB,
            self::COFFEE_BREAK,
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
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
        switch ($value) {
            case 1:
            {
                return self::AVAILABLE;
            }
            case 2:
            {
                return self::DO_NOT_DISTURB;
            }
            case 3:
            {
                return self::COFFEE_BREAK;
            }
            default:
            {
                return null;
            }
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

    public static function convert($value)
    {
        switch ($value) {
            case self::AVAILABLE:
                return 1;
            case self::DO_NOT_DISTURB:
                return 2;
            case self::COFFEE_BREAK:
                return 3;
            default:
                return null;
        }
    }

    /**
     * @return string
     */
    public function getName()
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
