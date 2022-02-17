<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ContactHistoryType
 *
 * @package App\DBAL
 */
class ContactHistoryType extends Type
{

    const TYPE_NAME = 'contact_history_type';


    const COMMENT = 'comment';            // Comment
    const CALL = 'call';                // Call
    const MAIL = 'mail';
    const DIALOG_CLOSE = 'dialog_close'; // Тип истории "диалог закрыли"
    const DIALOG_OPEN = 'dialog_open';   // Тип истории "диалог открыли"
    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::CALL,
            self::COMMENT,
            self::MAIL,
            self::DIALOG_CLOSE,
            self::DIALOG_OPEN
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
            case 1:return self::COMMENT;
            case 2:return self::MAIL;
            case 3: return self::CALL;
            case 4: return self::DIALOG_CLOSE;
            case 5: return self::DIALOG_OPEN;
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

    public static function convert($value)
    {
        switch ($value) {
            case self::COMMENT:return 1;
            case self::MAIL:return 2;
            case self::CALL:return 3;
            case self::DIALOG_CLOSE:return 4;
            case self::DIALOG_OPEN:return 5;
            default:return null;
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
