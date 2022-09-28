<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ReportType.
 */
class ReportType extends Type
{
    public const TYPE_NAME = 'report_type';

    public const RECENT_CALLS = 'recent_calls';      // Последние звонки.
    public const ALL_CALLS = 'all_calls';            // Все звонки.

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::RECENT_CALLS,
            self::ALL_CALLS,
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
            case 1:
                return self::RECENT_CALLS;
            case 2:
                return self::ALL_CALLS;
            default:
                return null;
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
            case self::RECENT_CALLS:
                return 1;
            case self::ALL_CALLS:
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

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
