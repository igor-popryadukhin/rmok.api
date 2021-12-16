<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class NotificationPriorityType
 *
 * @package App\DBAL
 */
class NotificationPriorityType extends Type
{

    const TYPE_NAME = 'notification_priority_type';

    const CRITICAL = 'critical';
    const HIGH = 'high';
    const NORMAL = 'normal';
    const MEDIUM = 'medium';
    const LOW = 'low';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::CRITICAL,
            self::HIGH,
            self::NORMAL,
            self::MEDIUM,
            self::LOW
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
                return self::LOW;
            case 2:
                return self::MEDIUM;
            case 3:
                return self::NORMAL;
            case 4:
                return self::HIGH;
            case 5:
                return self::CRITICAL;
            default:
                return null;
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
     * @param $value
     *
     * @return int|null
     */
    public static function convert($value)
    {
        switch ($value) {
            case self::LOW:
                return 1;
            case self::MEDIUM:
                return 2;
            case self::NORMAL:
                return 3;
            case self::HIGH:
                return 4;
            case self::CRITICAL:
                return 5;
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
