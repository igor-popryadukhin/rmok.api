<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Тип действия пользователя.
 *
 * Class StatsActivityType
 */
class StatsActivityType extends Type
{
    public const TYPE_NAME = 'stats_activity_type';

    /** @var string Время разговора (1) */
    public const SPEAKING_TIME = 'speaking_time';

    /** @var string Слушает гудки (2) */
    public const HEARS_BEEPS = 'hears_beeps';

    /** @var string Заполняет карточку (3) */
    public const CARD_FILLING = 'card_filling';

    /** @var string На перерыве (4) */
    public const COFFEE_BREAK = 'coffee_break';

    /** @var string Несанкционированные перерывы (5) */
    public const UNAUTHORIZED_INTERRUPTIONS = 'unauthorized_interruptions';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::SPEAKING_TIME,
            self::HEARS_BEEPS,
            self::CARD_FILLING,
            self::COFFEE_BREAK,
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
        switch ($value) {
            case 1:
                return self::SPEAKING_TIME;
            case 2:
                return self::HEARS_BEEPS;
            case 3:
                return self::CARD_FILLING;
            case 4:
                return self::COFFEE_BREAK;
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
        return self::convert($value);
    }

    /**
     * @param $value
     *
     * @return int|null
     */
    public static function convert($value)
    {
        switch ($value) {
            case self::SPEAKING_TIME:
                return 1;
            case self::HEARS_BEEPS:
                return 2;
            case self::CARD_FILLING:
                return 3;
            case self::COFFEE_BREAK:
                return 4;
            default:
                return null;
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
