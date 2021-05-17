<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Тип действия пользователя
 *
 * Class StatsActivityType
 *
 * @package Src\DBAL
 */
class StatsActivityType extends Type
{

    const TYPE_NAME = 'stats_activity_type';

    /** @var string Время разговора (1) */
    const SPEAKING_TIME = 'speaking_time';

    /** @var string Слушает гудки (2) */
    const HEARS_BEEPS = 'hears_beeps';

    /** @var string Заполняет карточку (3) */
    const CARD_FILLING = 'card_filling';

    /** @var string На перерыве (4) */
    const COFFEE_BREAK = 'coffee_break';

    /** @var string Несанкционированные перерывы (5) */
    const UNAUTHORIZED_INTERRUPTIONS = 'unauthorized_interruptions';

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
     * @param mixed            $value
     * @param AbstractPlatform $platform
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
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
