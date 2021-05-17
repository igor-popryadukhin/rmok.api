<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ContactHistoryType
 *
 * @package Src\DBAL
 */
class ContactHistoryType extends Type
{

    const TYPE_NAME = 'contact_history_type';

    const CHANGED_STATUS = 'changed_status';    // Changed status
    const COMMENT = 'comment';            // Comment
    const CALL = 'call';                // Call
    const MAIL = 'mail';                // Mail

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::CALL,
            self::COMMENT,
            self::MAIL,
            self::CHANGED_STATUS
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
        return "TINYINT(3)";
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
                return self::COMMENT;
            }
            case 2:
            {
                return self::MAIL;
            }
            case 3:
            {
                return self::CALL;
            }
            case 4:
            {
                return self::CHANGED_STATUS;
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
            case self::COMMENT:
            {
                return 1;
            }
            case self::MAIL:
            {
                return 2;
            }
            case self::CALL:
            {
                return 3;
            }
            case self::CHANGED_STATUS:
            {
                return 4;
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
