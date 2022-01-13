<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Направление сообщений
 */
class MessageDirectionType extends Type
{

    const TYPE_NAME = "message_direction_type";

    const OUTGOING = "outgoing";
    const INCOMING = "incoming";

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::OUTGOING,
            self::INCOMING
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
            "0" => self::OUTGOING,
            "1" => self::INCOMING,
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
            self::OUTGOING => 0,
            self::INCOMING => 1,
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
