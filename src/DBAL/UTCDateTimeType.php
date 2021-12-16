<?php


namespace App\DBAL;


use DateTime;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\DateTimeType;

/**
 * Class UTCDateTimeType
 *
 * Этот тип базы данных гарантирует, что каждый экземпляр DateTime всегда сохраняется в формате UTC
 * Относительно текущего часового пояса, который имеет переданный экземпляр DateTime.
 *
 * @package App\DQL
 * @see     https://www.doctrine-project.org/projects/doctrine-orm/en/latest/cookbook/working-with-datetime.html
 */
class UTCDateTimeType extends DateTimeType
{
    /**
     * @var DateTimeZone
     */
    private static DateTimeZone $utc;

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed|string|null
     * @throws ConversionException
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        if ($value instanceof DateTime) {
            $value->setTimezone(self::getUtc());
        }

        return parent::convertToDatabaseValue($value, $platform);
    }

    private static function getUtc(): DateTimeZone
    {
        return self::$utc ?? self::$utc = new DateTimeZone('UTC');
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return DateTime|DateTimeInterface|false|mixed|null
     * @throws ConversionException
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
        if (null === $value || $value instanceof DateTime) {
            return $value;
        }

        $converted = DateTime::createFromFormat(
            $platform->getDateTimeFormatString(),
            $value,
            self::getUtc()
        );

        if (!$converted) {
            throw ConversionException::conversionFailedFormat(
                $value,
                $this->getName(),
                $platform->getDateTimeFormatString()
            );
        }

        return $converted;
    }
}