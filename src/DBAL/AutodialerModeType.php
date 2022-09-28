<?php

namespace App\DBAL;

use DDBALPostgres\Doctrine\DBAL\Types\TsVector;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerModeType extends Type
{
    public const TYPE_NAME = 'autodialer_mode_type';

    public const PREDICTIVE = 'predictive';
    public const PROGRESSIVE = 'progressive';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::PREDICTIVE,
            self::PROGRESSIVE,
        ];
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        $x = TsVector::class;

        return 'SMALLINT';
    }

    /**
     * @param mixed $value
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        switch ($value) {
            case 1: return self::PREDICTIVE;
            case 0:
            default: return self::PROGRESSIVE;
        }
    }

    /**
     * @param mixed $value
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): int
    {
        switch ($value) {
            case self::PREDICTIVE: return 1;
            case self::PROGRESSIVE:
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
