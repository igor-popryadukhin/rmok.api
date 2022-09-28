<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * Class ContactCallType.
 */
class ContactCallDirectionType extends Type
{
    public const TYPE_NAME = 'contact_call_direction_type';
    public const INCOMING = 'incoming';            // Входящий
    public const OUTGOING = 'outgoing';            // Исходящий

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::INCOMING,
            self::OUTGOING,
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
        return self::convert($value, 'php');
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        return self::convert($value, 'db');
    }

    /**
     * @param $value
     */
    public static function convert($value, string $to): int|string|null
    {
        switch ($to) {
            case 'db':
                return match ($value) {
                    self::INCOMING => 1,
                    self::OUTGOING => 2,
                    default => null
                };

            case 'php':
                return match ($value) {
                    1 => self::INCOMING,
                    2 => self::OUTGOING,
                    default => null,
                };

            default: throw new InvalidArgumentException('The "to" argument only accepts the following db|php values');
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
