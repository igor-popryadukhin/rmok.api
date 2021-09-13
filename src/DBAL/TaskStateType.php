<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * Class TaskStateType
 *
 * @package Src\DBAL
 */
class TaskStateType extends Type
{

    const TYPE_NAME = 'task_state_type';

    const DONE = 'done';           // Вызов
    const PENDING = 'pending';          // Задача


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
            case 0:
                return self::PENDING;
            case 1:
                return self::DONE;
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
    public static function convert(string $value)
    {
        switch ($value) {
            case self::DONE:
                return 1;
            case self::PENDING:
                return 0;
            default:
                throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available values [%s]", self::toArray(), implode(", ", self::toArray())));
        }
    }

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::DONE,
            self::PENDING,
        ];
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
