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
        return self::convert($value, "php");
    }


    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return int
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): int
    {
        return self::convert($value, "db");
    }

    /**
     * @param        $value
     * @param string $to
     *
     * @return int|string|null
     */
    public static function convert($value, string $to): int|string|null
    {
        switch ($to) {
            case "db": {
                return match ($value) {
                    self::OUTGOING => 0,
                    self::INCOMING => 1,
                    default => null
                };
            }

            case "php": {
                return match ($value) {
                    0 => self::OUTGOING,
                    1 => self::INCOMING,
                    default => null,
                };
            }
            default: throw new \InvalidArgumentException("The \"to\" argument only accepts the following db|php values");
        }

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
