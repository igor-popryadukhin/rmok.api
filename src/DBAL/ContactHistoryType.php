<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ContactHistoryType.
 */
class ContactHistoryType extends Type
{
    public const TYPE_NAME = 'contact_history_type';

    public const COMMENT = 'comment';            // Comment
    public const CALL = 'call';                // Call
    public const MAIL = 'mail';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::CALL,
            self::COMMENT,
            self::MAIL,
        ];
    }

    /**
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'SMALLINT';
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        switch ($value) {
            case 1:return self::COMMENT;
            case 2:return self::MAIL;
            case 3: return self::CALL;
            default: return null;
        }
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): mixed
    {
        return self::convert($value);
    }

    public static function convert($value)
    {
        switch ($value) {
            case self::COMMENT:return 1;
            case self::MAIL:return 2;
            case self::CALL:return 3;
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
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
