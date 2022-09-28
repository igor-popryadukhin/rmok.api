<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerProcessStatusType extends Type
{
    public const TYPE_NAME = 'autodialer_process_status_type';

    public const PROCESS = 'process';      // Последние звонки.
    public const READY = 'ready';            // Все звонки.

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::PROCESS,
            self::READY,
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
            case 0: return self::READY;
            case 1: return self::PROCESS;
            default: return null;
        }
    }

    /**
     * @param mixed $value
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): int
    {
        switch ($value) {
            case self::PROCESS: return 1;
            case self::READY:
            default: return 0;
        }
    }

    /**
     * @param $value
     */
    public static function convertToDBValue($value): int
    {
        return match ($value) {
            self::READY => 0,
            self::PROCESS => 1,
            default => 0
        };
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
