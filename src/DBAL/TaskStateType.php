<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskStateType extends Type
{
    public const TYPE_NAME = 'task_state_type';

    /** @var string Выполнено */
    public const DONE = 'done';

    /** @var string В ожидании выполнения */
    public const PENDING = 'pending';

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
    public function convertToPHPValue($value, AbstractPlatform $platform): string|null
    {
        return self::convert($value, 'php');
    }

    /**
     * @param mixed $value
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?int
    {
        return self::convert($value, 'db');
    }

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::DONE,
            self::PENDING,
        ];
    }

    public function getName(): string
    {
        return self::TYPE_NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }

    /**
     * @param $value
     */
    public static function convert($value, string $to): int|string|null
    {
        switch ($to) {
            case 'db':
                return match ($value) {
                    self::PENDING => 0,
                    self::DONE => 1
                };

            case 'php':
                switch ($value) {
                    case 0: return self::PENDING;
                    case 1: return self::DONE;
                }

                // no break
            default: throw new InvalidArgumentException('The "to" argument only accepts the following db|php values');
        }
    }
}
