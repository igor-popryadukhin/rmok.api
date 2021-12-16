<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class TaskType
 *
 * @package App\DBAL
 */
class TaskType extends Type
{

    const TYPE_NAME = 'task_type';

    const CALL = 'call';           // Вызов
    const TASK = 'task';                // Задача
    const MEETING = 'meeting';        // Встреча
    const LETTER = 'letter';            // Письмо
    const OTHER = 'other';            // Другое

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::CALL,
            self::TASK,
            self::MEETING,
            self::LETTER,
            self::OTHER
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
                return self::CALL;
            }
            case 2:
            {
                return self::TASK;
            }
            case 3:
            {
                return self::MEETING;
            }
            case 4:
            {
                return self::LETTER;
            }
            case 5:
            {
                return self::OTHER;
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
            case self::CALL:
            {
                return 1;
            }
            case self::TASK:
            {
                return 2;
            }
            case self::MEETING:
            {
                return 3;
            }
            case self::LETTER:
            {
                return 4;
            }
            case self::OTHER:
            {
                return 5;
            }
            default:
            {
                return null;
            }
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
