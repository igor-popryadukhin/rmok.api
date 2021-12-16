<?php

namespace App\Component\Autodialer\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DialStatusType extends Type
{

    const TYPE_NAME = "dial_status";

    const NO_CALL = "no_call";
    const CHANUNAVAIL = "chanunavail";
    /** @var string Канал перегружен */
    const CONGESTION = "congestion";
    /** @var string На вызов не ответили */
    const NOANSWER = "noanswer";
    /** @var string Занят */
    const BUSY = "busy";
    /** @var string На вызов был получен ответ */
    const ANSWER = "answer";
    /** @var string На вызов ответил автоответчик */
    const ANSWER_MACHINE = "answer_machine";
    /** @var string Вызов отменен */
    const CANCEL = "cancel";
    /** @var string Занят */
    const DONTCALL = "dontcall";
    const TORTURE = "torture";
    const INVALIDARGS = "invalidargs";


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
            self::ANSWER_MACHINE,
            self::CANCEL,
            self::DONTCALL,
            self::TORTURE,
            self::INVALIDARGS,
        ];
    }

    /**
     * @param mixed $value
     *
     * @return string|null
     */
    public static function convertToString(mixed $value): ?string
    {
        switch ($value) {
            case 0:
                return self::NO_CALL;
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
                return self::ANSWER_MACHINE;
            case 7:
                return self::CANCEL;
            case 8:
                return self::DONTCALL;
            case 9:
                return self::TORTURE;
            case 10:
                return self::INVALIDARGS;
            default:
                return null;
        }
    }

    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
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
        return self::convertToString($value);
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        return self::convertToInt($value);
    }

    /**
     * @param $value
     *
     * @return int|null
     */
    public static function convertToInt($value): ?int
    {
        switch ($value) {
            case self::NO_CALL:
                return 0;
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
            case self::ANSWER_MACHINE:
                return 6;
            case self::CANCEL:
                return 7;
            case self::DONTCALL:
                return 8;
            case self::TORTURE:
                return 9;
            case self::INVALIDARGS:
                return 10;
            default:
                return null;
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