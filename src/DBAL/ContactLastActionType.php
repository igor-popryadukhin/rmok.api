<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ReportType
 *
 * @package App\DBAL
 */
class ContactLastActionType extends Type
{

    const TYPE_NAME = 'contact_last_action_type';

    const ACTION_CALL = 'action_call';      // Звонок.
    const ACTION_MESSAGE = 'action_message';      // Отправили или получили сообщение.

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::ACTION_CALL,
            self::ACTION_MESSAGE
        ];
    }

    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return "TINYINT(3)";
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
            case 1:
                return self::ACTION_CALL;
            case 2:
                return self::ACTION_MESSAGE;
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
    public
    function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        switch ($value) {
            case self::ACTION_CALL:
                return 1;
            case self::ACTION_MESSAGE:
                return 2;
            default:
                return 0;
        }
    }

    /**
     * @return string
     */
    public
    function getName()
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public
    function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
