<?php


namespace Src\DBAL;


use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\DateTimeType;
use Exception;

/**
 * Class DateTimeZoneType
 *
 * @package Src\DBAL
 */
class DateTimeZoneType extends DateTimeType
{
    const TYPE_NAME = 'tz';

    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return "VARCHAR(100)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed|string|null
     * @throws ConversionException
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        if ($value instanceof DateTimeZone) {
            return $value->getName();
        }

        return null;
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return \DateTimeZone|null
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?DateTimeZone
    {
        if (empty($value)) {
            return null;
        }

        try {
            return new DateTimeZone($value);
        } catch (Exception $exception) {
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