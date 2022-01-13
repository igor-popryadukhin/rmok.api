<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Статусы сообщений
 */
class MessageStatusType extends Type
{

    const TYPE_NAME = "message_status_type";

    const SENT = "sent"; // отправлено
    const DELIVERED = "delivered"; // доставлено
    const READ = "read"; // прочитано

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::SENT,
            self::DELIVERED,
            self::READ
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
        return "TINYINT(1)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return string|null
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        return match ($value) {
            "0" => self::SENT,
            "1" => self::DELIVERED,
            "2" => self::READ,
            default => null,
        };
    }


    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return int
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): int
    {
        return match ($value) {
            self::SENT => 0,
            self::DELIVERED => 1,
            self::READ => 2,
            default => 0
        };
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
