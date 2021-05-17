<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ContactCallType
 *
 * @package Src\DBAL
 */
class ContactCallDirectionType extends Type
{

    const TYPE_NAME = 'contact_call_direction_type';
    const INCOMING = 'incoming';            // Входящий
    const OUTGOING = 'outgoing';            // Исходящий

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::INCOMING,
            self::OUTGOING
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
                return self::INCOMING;
            }
            case 2:
            {
                return self::OUTGOING;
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
        switch ($value) {
            case self::INCOMING:
            {
                return 1;
            }
            case self::OUTGOING:
            {
                return 2;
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
