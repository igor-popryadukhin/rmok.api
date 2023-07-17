<?php

namespace App\Component\Autodialer\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DialStatusType extends Type
{
    public const TYPE_NAME = 'dial_status';

    public const NO_CALL = 'no_call';
    public const CHANUNAVAIL = 'chanunavail';
    /** @var string Канал перегружен */
    public const CONGESTION = 'congestion';
    /** @var string На вызов не ответили */
    public const NOANSWER = 'no_answer';
    /** @var string Занят */
    public const BUSY = 'busy';
    /** @var string На вызов был получен ответ */
    public const ANSWER = 'answer';
    /** @var string Вызов отменен */
    public const CANCEL = 'cancel';
    /** @var string Занят */
    public const DONTCALL = 'dont_call';
    public const TORTURE = 'torture';
    public const INVALIDARGS = 'invalid_args';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::NO_CALL,
            self::CHANUNAVAIL,
            self::CONGESTION,
            self::NOANSWER,
            self::BUSY,
            self::ANSWER,
            self::CANCEL,
            self::DONTCALL,
            self::TORTURE,
            self::INVALIDARGS,
        ];
    }

    public static function convertToString(mixed $value): ?string
    {
        switch ($value) {
            case 1:
                return self::CHANUNAVAIL;
            case 2:
                return self::CONGESTION;
            case 3:
                return self::NOANSWER;
            case 4:
                return self::BUSY;
            case 5:
                return self::ANSWER;
            case 6:
                return self::CANCEL;
            case 7:
                return self::DONTCALL;
            case 8:
                return self::TORTURE;
            case 9:
                return self::INVALIDARGS;
            case 0:
            default:
                return self::NO_CALL;
        }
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
    public static function convertToInt($value): ?int
    {
        switch ($value) {
            case self::CHANUNAVAIL:
                return 1;
            case self::CONGESTION:
                return 2;
            case self::NOANSWER:
                return 3;
            case self::BUSY:
                return 4;
            case self::ANSWER:
                return 5;
            case self::CANCEL:
                return 6;
            case self::DONTCALL:
                return 7;
            case self::TORTURE:
                return 8;
            case self::INVALIDARGS:
                return 9;
            case self::NO_CALL:
            default:
                return 0;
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
