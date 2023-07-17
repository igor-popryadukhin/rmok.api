<?php

namespace App\Component\Autodialer\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Состояние процесса обзвона.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class CallStateProgressType extends Type
{
    public const TYPE_NAME = 'call_state_progress';

    /** @var string Начальное состояние */
    public const INIT = 'init';
    /** @var string В процессе */
    public const PROCESS = 'process';
    /** @var string Завершён */
    public const COMPLETE = 'complete';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::INIT,
            self::PROCESS,
            self::COMPLETE,
        ];
    }

    /**
     * @param mixed $value
     */
    public static function convertToString(int $value): ?string
    {
        switch ($value) {
            case 0:  return self::INIT;
            case 1:  return self::PROCESS;
            case 2:  return self::COMPLETE;
            default: return null;
        }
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
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        return self::convertToString($value);
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        return self::convertToInt($value);
    }

    /**
     * @param $value
     */
    public static function convertToInt(string $value): ?int
    {
        switch ($value) {
            case self::INIT: return 0;
            case self::PROCESS: return 1;
            case self::COMPLETE: return 2;
            default: return null;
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
