<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ContactCallOriginatorType
 *
 * @package Src\DBAL
 */
class ContactCallOriginatorType extends Type
{

    const TYPE_NAME = 'contact_call_originator_type';

    const REMOTE = 'remote';  // Удалённый
    const LOCAL = 'local';   // Локальный
    const UNDEFINED = 'undefined';   // Неопределенный

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::UNDEFINED,
            self::REMOTE,
            self::LOCAL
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
                return self::REMOTE;
            case 2:
                return self::LOCAL;
            default:
                return self::UNDEFINED;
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
        switch ($value) {
            case self::REMOTE:
                return 1;
            case self::LOCAL:
                return 2;
            default:
                return 0;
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
