<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ContactCallOriginatorType.
 */
class ContactCallOriginatorType extends Type
{
    public const TYPE_NAME = 'contact_call_originator_type';

    public const REMOTE = 'remote';  // Удалённый
    public const LOCAL = 'local';   // Локальный
    public const UNDEFINED = 'undefined';   // Неопределенный

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::UNDEFINED,
            self::REMOTE,
            self::LOCAL,
        ];
    }

    /**
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'SMALLINT';
    }

    /**
     * @param mixed $value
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
     * @param mixed $value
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
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
