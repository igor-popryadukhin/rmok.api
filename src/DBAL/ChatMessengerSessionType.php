<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

class ChatMessengerSessionType extends Type
{
    public const TYPE_NAME = 'chat_session_status_type';

    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::ACTIVE,
            self::INACTIVE,
        ];
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'SMALLINT';
    }

    /**
     * @param mixed $value
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        switch ($value) {
            case 1: return self::ACTIVE;
            case 0:
            default: return self::INACTIVE;
        }
    }

    /**
     * @param mixed $value
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): int
    {
        switch ($value) {
            case self::ACTIVE: return 1;
            case self::INACTIVE:
            default: return 0;
        }
    }

    public function getName(): string
    {
        return self::TYPE_NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
